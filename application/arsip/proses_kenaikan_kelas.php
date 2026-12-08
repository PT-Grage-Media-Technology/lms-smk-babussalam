<?php
// application/arsip/proses_kenaikan_kelas.php
// Dipanggil saat proses kenaikan kelas / pindah sekolah dari master_siswa.php

function hitungNilaiAkhir($nilai_harian, $nilai_sts, $nilai_sas, $bobot_list) {
    $rata_rata = ($nilai_harian + $nilai_sts + $nilai_sas) / 3;
    return round($rata_rata, 2);
}

function tentukanPredikat($nilai) {
    if ($nilai >= 90) return 'A';
    if ($nilai >= 80) return 'B';
    if ($nilai >= 70) return 'C';
    return 'D';
}

/**
 * Mengarsipkan data siswa saat naik kelas atau pindah sekolah.
 *
 * @param string $nisn         NISN siswa
 * @param string $user_akses   User yang melakukan proses
 * @param string $status_arsip Status arsip: 'Naik Kelas' atau 'Pindah'
 *                             (harus sesuai ENUM di rb_riwayat_kelas_siswa)
 *
 * @return array [
 *   'sukses'  => bool,
 *   'status'  => string  ('berhasil' | 'skip' | 'error'),
 *   'detail'  => string  (pesan lengkap untuk log/alert),
 *   'step'    => int     (step terakhir yang dijalankan)
 * ]
 */
function arsipkan_siswa($nisn, $user_akses = 'System', $status_arsip = 'Naik Kelas', $kelas_tujuan = '') {

    // Validasi status agar pasti sesuai ENUM DB
    $valid_status = array('Naik Kelas', 'Pindah', 'Lulus', 'Tinggal Kelas', 'Aktif Berjalan');
    if (!in_array($status_arsip, $valid_status)) {
        $status_arsip = 'Naik Kelas';
    }
    $status_kenaikan = $status_arsip;

    $log = array();

    // =========================================================
    // STEP 1: Ambil data siswa
    // =========================================================
    $q_siswa = mysql_query("SELECT kode_kelas, tingkat, angkatan FROM rb_siswa WHERE nisn = '$nisn'");
    $siswa = mysql_fetch_array($q_siswa);

    if (!$siswa || empty($siswa['kode_kelas'])) {
        return array('sukses' => false, 'status' => 'skip', 'detail' => "NISN $nisn: data siswa tidak ditemukan atau kode_kelas kosong.", 'step' => 1);
    }

    $kode_kelas_lama = $siswa['kode_kelas'];
    $tingkat         = $siswa['tingkat'];
    $angkatan        = $siswa['angkatan'];
    $log[] = "Step 1 OK: Siswa $nisn, kelas=$kode_kelas_lama, tingkat=$tingkat, angkatan=$angkatan";

    // =========================================================
    // STEP 2: Cari tahun akademik berdasarkan nilai siswa di kelas lama
    // =========================================================
    $q_tahun_nilai = mysql_query("
        SELECT jp.id_tahun_akademik, COUNT(*) as jml
        FROM rb_nilai_pengetahuan np
        JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl
        WHERE np.nisn = '$nisn' AND jp.kode_kelas = '$kode_kelas_lama'
        GROUP BY jp.id_tahun_akademik
        ORDER BY COUNT(*) DESC
        LIMIT 1
    ");
    $tahun_nilai = mysql_fetch_array($q_tahun_nilai);

    if ($tahun_nilai && $tahun_nilai['id_tahun_akademik']) {
        $id_tahun_akademik_lama = $tahun_nilai['id_tahun_akademik'];
        $log[] = "Step 2 OK: Tahun akademik dari nilai = $id_tahun_akademik_lama (" . $tahun_nilai['jml'] . " nilai)";
    } else {
        $q_tahun = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
        $tahun_arr = mysql_fetch_array($q_tahun);
        $id_tahun_akademik_lama = $tahun_arr['id_tahun_akademik'];
        $log[] = "Step 2 FALLBACK: Pakai tahun terbaru = $id_tahun_akademik_lama";
    }

    // =========================================================
    // STEP 3: Cek Idempotency & Penanganan Koreksi / Batal Pindah
    // =========================================================
    // Cek apakah siswa sudah punya arsip di tahun akademik ini
    $cek = mysql_query("
        SELECT id_riwayat, kode_kelas FROM rb_riwayat_kelas_siswa 
        WHERE nisn = '$nisn' 
          AND id_tahun_akademik = '$id_tahun_akademik_lama'
    ");
    if (mysql_num_rows($cek) > 0) {
        $row_cek = mysql_fetch_array($cek);
        $id_riwayat = $row_cek['id_riwayat'];
        $kode_kelas_arsip = $row_cek['kode_kelas'];

        // KASUS 1: Siswa dikembalikan ke kelas asalnya (Pembatalan / Koreksi Salah Pindah)
        // Jika kelas tujuan sama dengan kelas asal yang diarsipkan, maka arsip salah pindah dibatalkan
        if (!empty($kelas_tujuan) && $kelas_tujuan == $kode_kelas_arsip) {
            mysql_query("DELETE FROM rb_arsip_rapot_detail WHERE id_arsip_rapot IN (SELECT id_arsip_rapot FROM rb_arsip_rapot WHERE id_riwayat = '$id_riwayat')");
            mysql_query("DELETE FROM rb_arsip_rapot WHERE id_riwayat = '$id_riwayat'");
            mysql_query("DELETE FROM rb_riwayat_kelas_siswa WHERE id_riwayat = '$id_riwayat'");
            return array('sukses' => true, 'status' => 'berhasil', 'detail' => "NISN $nisn: Siswa dikembalikan ke kelas asal ($kode_kelas_arsip), arsip riwayat pindah otomatis dibatalkan/dibersihkan.", 'step' => 3);
        }

        // KASUS 2: Siswa dikoreksi pindah ke rombel lain di tahun yang sama (X TKJ 1 -> X TKJ 2 -> X TKJ 3)
        // Arsip kelas aslinya tetap dipertahankan (Wali kelas X TKJ 2 TIDAK mendapat arsip), dan status diupdate
        mysql_query("UPDATE rb_riwayat_kelas_siswa SET status = '$status_kenaikan' WHERE id_riwayat = '$id_riwayat'");
        mysql_query("UPDATE rb_arsip_rapot SET status_kenaikan = '$status_kenaikan' WHERE id_riwayat = '$id_riwayat'");
        return array('sukses' => true, 'status' => 'berhasil', 'detail' => "NISN $nisn: Arsip lama kelas asal ($kode_kelas_arsip) diperbarui statusnya menjadi '$status_kenaikan'.", 'step' => 3);
    }
    $log[] = "Step 3 OK: Belum ada arsip untuk tahun=$id_tahun_akademik_lama";

    // =========================================================
    // STEP 4: Ambil info kelas lama (snapshot)
    // =========================================================
    $q_kelas = mysql_query("SELECT nama_kelas, nip AS wali_kelas, kode_jurusan FROM rb_kelas WHERE kode_kelas = '$kode_kelas_lama'");
    $kelas_info = mysql_fetch_array($q_kelas);
    if (!$kelas_info) {
        return array('sukses' => false, 'status' => 'error', 'detail' => "NISN $nisn: kelas '$kode_kelas_lama' tidak ditemukan di rb_kelas. Error: " . mysql_error(), 'step' => 4);
    }

    $q_jurusan = mysql_query("SELECT nama_jurusan FROM rb_jurusan WHERE kode_jurusan = '{$kelas_info['kode_jurusan']}'");
    $jurusan_info = mysql_fetch_array($q_jurusan);
    $nama_jurusan = $jurusan_info ? $jurusan_info['nama_jurusan'] : '';

    $q_guru = mysql_query("SELECT nama_guru FROM rb_guru WHERE nip = '{$kelas_info['wali_kelas']}'");
    $guru_wali = mysql_fetch_array($q_guru);
    $nama_wali_kelas = $guru_wali ? $guru_wali['nama_guru'] : '';

    $log[] = "Step 4 OK: Kelas={$kelas_info['nama_kelas']}, Jurusan=$nama_jurusan, Wali=$nama_wali_kelas, Status=$status_arsip";

    // Bobot Rapot (JSON snapshot)
    $q_bobot = mysql_query("SELECT * FROM rb_bobot_raport");
    $bobot_arr = array();
    while ($b = mysql_fetch_assoc($q_bobot)) {
        $bobot_arr[] = $b;
    }
    $bobot_snapshot = mysql_real_escape_string(json_encode($bobot_arr));

    // =========================================================
    // STEP 5: INSERT Riwayat Kelas Siswa
    // PENTING: $status_arsip sudah divalidasi sesuai ENUM:
    // ('Aktif Berjalan','Naik Kelas','Tinggal Kelas','Lulus','Pindah')
    // =========================================================
    $status_kenaikan = $status_arsip;
    $q_riwayat = "INSERT INTO rb_riwayat_kelas_siswa
                  (nisn, id_tahun_akademik, kode_kelas, kode_jurusan, tingkat, nip_wali_kelas, status, tanggal_proses, user_akses)
                  VALUES
                  ('$nisn', '$id_tahun_akademik_lama', '$kode_kelas_lama', '{$kelas_info['kode_jurusan']}', '$tingkat', '{$kelas_info['wali_kelas']}', '$status_kenaikan', NOW(), '$user_akses')";
    if (!mysql_query($q_riwayat)) {
        $err = mysql_error();
        return array('sukses' => false, 'status' => 'error', 'detail' => "NISN $nisn Step 5 GAGAL rb_riwayat_kelas_siswa: $err", 'step' => 5);
    }
    $id_riwayat = mysql_insert_id();
    $log[] = "Step 5 OK: id_riwayat=$id_riwayat";

    // =========================================================
    // STEP 6: INSERT Header Arsip Rapot
    // =========================================================
    $q_rapot = "INSERT INTO rb_arsip_rapot
                (nisn, id_riwayat, id_tahun_akademik, kode_kelas, nama_kelas_snapshot, kode_jurusan, nama_jurusan_snapshot, tingkat, nama_wali_kelas_snapshot, bobot_snapshot, status_kenaikan, created_at)
                VALUES
                ('$nisn', '$id_riwayat', '$id_tahun_akademik_lama', '$kode_kelas_lama', '{$kelas_info['nama_kelas']}', '{$kelas_info['kode_jurusan']}', '$nama_jurusan', '$tingkat', '$nama_wali_kelas', '$bobot_snapshot', '$status_kenaikan', NOW())";
    if (!mysql_query($q_rapot)) {
        $err = mysql_error();
        return array('sukses' => false, 'status' => 'error', 'detail' => "NISN $nisn Step 6 GAGAL rb_arsip_rapot: $err", 'step' => 6);
    }
    $id_arsip_rapot = mysql_insert_id();
    $log[] = "Step 6 OK: id_arsip_rapot=$id_arsip_rapot";

    // =========================================================
    // STEP 7: INSERT Nilai Pengetahuan
    // =========================================================
    $jadwal_list = mysql_query("
        SELECT jp.kodejdwl, jp.kode_pelajaran, jp.nip, jp.kktp
        FROM rb_jadwal_pelajaran jp
        WHERE jp.id_tahun_akademik = '$id_tahun_akademik_lama'
          AND jp.kode_kelas = '$kode_kelas_lama'
          AND jp.aktif = 'Ya'
    ");

    $jml_nilai = 0;
    while ($jadwal = mysql_fetch_array($jadwal_list)) {
        $q_nilai_p = mysql_query("
            SELECT * FROM rb_nilai_pengetahuan
            WHERE kodejdwl = '{$jadwal['kodejdwl']}' AND nisn = '$nisn'
        ");
        $nilai_p = mysql_fetch_array($q_nilai_p);

        $q_mapel = mysql_query("SELECT namamatapelajaran FROM rb_mata_pelajaran WHERE kode_pelajaran = '{$jadwal['kode_pelajaran']}'");
        $mapel = mysql_fetch_array($q_mapel);
        $nama_mapel_esc = mysql_real_escape_string($mapel['namamatapelajaran']);

        if ($nilai_p) {
            $nilai_akhir_arsip = $nilai_p['nilai_akhir'];
            $desk_t = mysql_real_escape_string($nilai_p['deskripsi_tertinggi']);
            $desk_r = mysql_real_escape_string($nilai_p['deskripsi_terendah']);
            $q_insert_p = "INSERT INTO rb_arsip_nilai_pengetahuan
                           (id_arsip_rapot, nisn, kodejdwl, kode_pelajaran, nama_mapel_snapshot, nip_guru_snapshot, kktp_snapshot, nilai_ulangan_harian, nilai_sts, nilai_sas, nilai_akhir, deskripsi_tertinggi, deskripsi_terendah)
                           VALUES
                           ('$id_arsip_rapot', '$nisn', '{$jadwal['kodejdwl']}', '{$jadwal['kode_pelajaran']}', '$nama_mapel_esc', '{$jadwal['nip']}', '{$jadwal['kktp']}', '{$nilai_p['nilai_ulangan_harian']}', '{$nilai_p['nilai_sts']}', '{$nilai_p['nilai_sas']}', '$nilai_akhir_arsip', '$desk_t', '$desk_r')";
        } else {
            $q_insert_p = "INSERT INTO rb_arsip_nilai_pengetahuan
                           (id_arsip_rapot, nisn, kodejdwl, kode_pelajaran, nama_mapel_snapshot, nip_guru_snapshot, kktp_snapshot, nilai_ulangan_harian, nilai_sts, nilai_sas, nilai_akhir, deskripsi_tertinggi, deskripsi_terendah)
                           VALUES
                           ('$id_arsip_rapot', '$nisn', '{$jadwal['kodejdwl']}', '{$jadwal['kode_pelajaran']}', '$nama_mapel_esc', '{$jadwal['nip']}', '{$jadwal['kktp']}', '0', '0', '0', '0', '', '')";
        }
        mysql_query($q_insert_p);
        $jml_nilai++;
    }
    $log[] = "Step 7 OK: $jml_nilai mata pelajaran diarsipkan";

    // =========================================================
    // STEP 8: INSERT Nilai Ekskul
    // =========================================================
    $eskul_list = mysql_query("
        SELECT * FROM rb_nilai_extrakulikuler
        WHERE id_tahun_akademik = '$id_tahun_akademik_lama'
          AND kode_kelas = '$kode_kelas_lama'
          AND nisn = '$nisn'
    ");
    $jml_eskul = 0;
    while ($eskul = mysql_fetch_array($eskul_list)) {
        $q_insert_e = "INSERT INTO rb_arsip_nilai_eskul
                       (id_arsip_rapot, nisn, kegiatan, deskripsi)
                       VALUES ('$id_arsip_rapot', '$nisn', '{$eskul['kegiatan']}', '{$eskul['deskripsi']}')";
        mysql_query($q_insert_e);
        $jml_eskul++;
    }
    $log[] = "Step 8 OK: $jml_eskul eskul diarsipkan";

    return array(
        'sukses' => true,
        'status' => 'berhasil',
        'detail' => implode(" | ", $log),
        'step'   => 8
    );
}
?>
