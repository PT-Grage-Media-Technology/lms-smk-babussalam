<?php
// =====================================================================
// FITUR PEMBERIAN TUGAS REMEDIAL (Guru, Kurikulum/Admin, dan Siswa)
// - Otomatis mengidentifikasi siswa bernilai < KKTP (Quiz CBT / SRL)
// - Guru dapat memilih kelas, mapel, sumber nilai, bentuk tugas/soal
// - Siswa menerima & mengerjakan tugas remedial melalui sistem
// - Kompatibel PHP 5.6 & PHP 8.3 (Babussalam polyfill)
// =====================================================================

$sess_level = isset($_SESSION['level']) ? (string)$_SESSION['level'] : '';
$sess_id    = isset($_SESSION['id']) ? trim((string)$_SESSION['id']) : '';

$is_siswa = ($sess_level === 'siswa');
$is_supervisor = (
    !empty($_SESSION['is_kurikulum']) ||
    !empty($_SESSION['is_penjamin_mutu']) ||
    $sess_level === 'superuser' ||
    $sess_level === 'admin' ||
    $sess_level === 'kepala'
);
$is_guru = ($sess_level === 'guru');

if (!$is_siswa && !$is_guru && !$is_supervisor) {
    show_sweetalert_error('Akses Ditolak', 'Anda tidak memiliki akses ke menu Remedial.');
    exit;
}

function rem_clean_nisn($n) {
    return trim(str_replace(array("\r", "\n"), '', (string)$n));
}

function rem_bentuk_label($b) {
    if ($b === 'essay') return 'Soal Essay';
    if ($b === 'pg') return 'Soal Pilihan Ganda / Lembar Soal';
    return 'Tugas Tertulis / Upload File';
}

function rem_bentuk_badge($b) {
    if ($b === 'essay') return "<span class='label label-warning'><i class='fa fa-pencil'></i> Essay</span>";
    if ($b === 'pg') return "<span class='label label-primary'><i class='fa fa-list-ol'></i> Pilihan Ganda</span>";
    return "<span class='label label-info'><i class='fa fa-file-text-o'></i> Tugas</span>";
}

function rem_status_badge($st, $nilai = null) {
    if ($st === 'selesai') {
        $n_txt = ($nilai !== null && $nilai !== '') ? ' (' . (float)$nilai . ')' : '';
        return "<span class='label label-success'><i class='fa fa-check-circle'></i> Selesai Dinilai$n_txt</span>";
    }
    if ($st === 'dikumpulkan') {
        return "<span class='label label-primary'><i class='fa fa-paper-plane'></i> Sudah Dikumpulkan</span>";
    }
    return "<span class='label label-danger'><i class='fa fa-clock-o'></i> Belum Dikerjakan</span>";
}

function rem_komponen_label($k) {
    if ($k === 'keterampilan') return 'Keterampilan';
    if ($k === 'keduanya') return 'Pengetahuan & Keterampilan';
    if ($k === 'total') return 'Total Pertemuan';
    return 'Pengetahuan';
}

function rem_recalc_absen_total($sk, $pn, $kt) {
    $parts = array();
    foreach (array($sk, $pn, $kt) as $v) {
        $vt = trim((string)$v);
        if ($vt !== '' && is_numeric($vt) && (float)$vt > 0) {
            $parts[] = (float)$vt;
        } elseif ($vt === '0') {
            $parts[] = 0;
        }
    }
    if (count($parts) === 0) return 0;
    return (int)round(array_sum($parts) / count($parts));
}

function rem_apply_badge($row) {
    if (empty($row['is_applied'])) {
        if ($row['nilai_remedial'] !== null && $row['nilai_remedial'] !== '') {
            return "<span class='label label-warning'><i class='fa fa-hourglass-half'></i> Siap Diperbaiki ke SRL</span>";
        }
        return "<span class='label label-default'>Belum Dinilai</span>";
    }
    $s_old = (float)$row['srl_sebelum'];
    $s_new = (float)$row['srl_sesudah'];
    $a_old = (float)$row['absen_sebelum'];
    $a_new = (float)$row['absen_sesudah'];
    $tgl_s = !empty($row['tanggal_target']) ? htmlspecialchars($row['tanggal_target']) : '-';
    $html = "<div><span class='label label-success'><i class='fa fa-check'></i> Sudah Diperbaiki</span></div>";
    $html .= "<div style='font-size:11.5px; margin-top:3px; color:#1e293b;'><b>SRL:</b> <span class='text-danger'>{$s_old}</span> &rarr; <span class='text-success'><b>{$s_new}</b></span></div>";
    $html .= "<div style='font-size:11px; color:#64748b;'>Absen ({$tgl_s}): {$a_old} &rarr; {$a_new}</div>";
    return $html;
}

function rem_apply_single_to_srl($rh, $p, $aturan, $tgl_mode, $komponen, $nip_apply) {
    $jdwl = (int)$rh['kodejdwl'];
    $kode_kelas = trim((string)$rh['kode_kelas']);
    $kktp = ((int)$rh['kktp_acuan'] > 0) ? (int)$rh['kktp_acuan'] : 75;
    $thn_id = (int)$rh['id_tahun_akademik'];
    $nisn = rem_clean_nisn($p['nisn']);
    $nisn_esc = mysql_real_escape_string($nisn);
    $pid = (int)$p['id_peserta'];
    $id_rem = (int)$rh['id_remedial'];

    if ($p['nilai_remedial'] === null || $p['nilai_remedial'] === '' || !is_numeric($p['nilai_remedial'])) {
        return array('ok' => false, 'msg' => 'Nilai remedial kosong');
    }

    $nilai_asli = max(0, min(100, (float)$p['nilai_remedial']));
    $nilai_diterapkan = ($aturan === 'kktp') ? min($nilai_asli, (float)$kktp) : $nilai_asli;
    $nilai_diterapkan = (int)round(max(0, min(100, $nilai_diterapkan)));

    // 1. Ambil nilai SRL sebelum perbaikan
    $srl_sebelum = 0;
    $q_srl_old = mysql_query("SELECT nilai FROM rb_nilai_srl WHERE kodejdwl='$jdwl' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_esc' LIMIT 1");
    if ($q_srl_old && ($rso = mysql_fetch_assoc($q_srl_old))) {
        $srl_sebelum = (float)$rso['nilai'];
    } elseif (function_exists('hitung_dan_sync_nilai_srl') && $kode_kelas !== '') {
        $tmp_srl = hitung_dan_sync_nilai_srl($jdwl, $kode_kelas);
        if (isset($tmp_srl[$nisn])) $srl_sebelum = (float)$tmp_srl[$nisn]['nilai'];
    }

    // 2. Tentukan tanggal pertemuan target di rb_absensi_siswa
    $tgl_list = array();
    $q_jls = mysql_query("SELECT tanggal, id_quiz_ujian, jenis_nilai_quiz FROM rb_journal_list WHERE kodejdwl='$jdwl' AND id_parent_journal IS NULL ORDER BY tanggal ASC");
    $quiz_tgl = '';
    if ($q_jls) {
        while ($jl = mysql_fetch_assoc($q_jls)) {
            $tg = trim((string)$jl['tanggal']);
            if ($tg === '' || $tg === '0000-00-00') continue;
            $tgl_list[] = $tg;
            if (!empty($rh['id_quiz_ujian']) && (int)$jl['id_quiz_ujian'] === (int)$rh['id_quiz_ujian'] && $quiz_tgl === '') {
                $quiz_tgl = $tg;
            }
        }
    }

    $tgl_target = '';
    if ($tgl_mode !== 'auto' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mode)) {
        $tgl_target = $tgl_mode;
    } elseif ($quiz_tgl !== '') {
        $tgl_target = $quiz_tgl;
    } elseif (count($tgl_list) > 0) {
        // Ambil nilai total per tanggal untuk siswa ini, pilih yang terendah
        $ab_map = array();
        $q_abm = mysql_query("SELECT tanggal, total FROM rb_absensi_siswa WHERE kodejdwl='$jdwl' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_esc'");
        if ($q_abm) {
            while ($am = mysql_fetch_assoc($q_abm)) {
                $ab_map[$am['tanggal']] = is_numeric($am['total']) ? (float)$am['total'] : 0;
            }
        }
        $min_val = null;
        foreach ($tgl_list as $tg) {
            $v_cur = isset($ab_map[$tg]) ? $ab_map[$tg] : 0;
            if ($min_val === null || $v_cur < $min_val) {
                $min_val = $v_cur;
                $tgl_target = $tg;
            }
        }
    }

    if ($tgl_target === '') {
        return array('ok' => false, 'msg' => 'Belum ada pertemuan agenda mengajar untuk jadwal ini.');
    }

    $tgl_esc = mysql_real_escape_string($tgl_target);

    // 3. Update atau Insert baris rb_absensi_siswa pada tanggal_target
    $q_ab_ex = mysql_query("SELECT id_absensi_siswa, nilai_sikap, nilai_pengetahuan, nilai_keterampilan, total
                            FROM rb_absensi_siswa
                            WHERE kodejdwl='$jdwl' AND tanggal='$tgl_esc'
                              AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_esc'
                            LIMIT 1");
    $ab_ex = $q_ab_ex ? mysql_fetch_assoc($q_ab_ex) : null;
    $absen_sebelum = $ab_ex ? (float)$ab_ex['total'] : 0;

    if ($ab_ex) {
        $ab_id = (int)$ab_ex['id_absensi_siswa'];
        $sk = $ab_ex['nilai_sikap'];
        $pn = $ab_ex['nilai_pengetahuan'];
        $kt = $ab_ex['nilai_keterampilan'];

        if ($komponen === 'keterampilan') {
            $kt = (string)$nilai_diterapkan;
            $absen_sesudah = rem_recalc_absen_total($sk, $pn, $kt);
        } elseif ($komponen === 'keduanya') {
            $pn = (string)$nilai_diterapkan;
            $kt = (string)$nilai_diterapkan;
            $absen_sesudah = rem_recalc_absen_total($sk, $pn, $kt);
        } elseif ($komponen === 'total') {
            $absen_sesudah = $nilai_diterapkan;
        } else {
            $pn = (string)$nilai_diterapkan;
            $absen_sesudah = rem_recalc_absen_total($sk, $pn, $kt);
        }

        $sk_esc = mysql_real_escape_string((string)$sk);
        $pn_esc = mysql_real_escape_string((string)$pn);
        $kt_esc = mysql_real_escape_string((string)$kt);
        mysql_query("UPDATE rb_absensi_siswa
                     SET nilai_sikap='$sk_esc',
                         nilai_pengetahuan='$pn_esc',
                         nilai_keterampilan='$kt_esc',
                         total='$absen_sesudah',
                         waktu_input=NOW()
                     WHERE id_absensi_siswa='$ab_id'");
    } else {
        $pn_ins = ($komponen === 'pengetahuan' || $komponen === 'keduanya') ? (string)$nilai_diterapkan : '';
        $kt_ins = ($komponen === 'keterampilan' || $komponen === 'keduanya') ? (string)$nilai_diterapkan : '';
        $absen_sesudah = $nilai_diterapkan;
        $thn_ins = ($thn_id > 0) ? $thn_id : 0;
        mysql_query("INSERT INTO rb_absensi_siswa
                     (kodejdwl, nisn, kode_kehadiran, nilai_sikap, nilai_pengetahuan, nilai_keterampilan, total, tanggal, id_tahun_akademik, waktu_input)
                     VALUES
                     ('$jdwl', '$nisn_esc', 'H', '', '$pn_ins', '$kt_ins', '$absen_sesudah', '$tgl_esc', '$thn_ins', NOW())");
    }

    // 4. Sinkronkan ulang rb_nilai_srl agar Menu Sumatif Ruang Lingkup & Raport langsung ter-update
    $srl_sesudah = $srl_sebelum;
    if (function_exists('hitung_dan_sync_nilai_srl') && $kode_kelas !== '') {
        $srl_after = hitung_dan_sync_nilai_srl($jdwl, $kode_kelas);
        if (isset($srl_after[$nisn])) {
            $srl_sesudah = (float)$srl_after[$nisn]['nilai'];
        } else {
            // Fallback bila siswa baru/trim berbeda
            $q_srl_new = mysql_query("SELECT nilai FROM rb_nilai_srl WHERE kodejdwl='$jdwl' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_esc' LIMIT 1");
            if ($q_srl_new && ($rsn = mysql_fetch_assoc($q_srl_new))) {
                $srl_sesudah = (float)$rsn['nilai'];
            }
        }
    }

    // 5. Simpan log riwayat permanen ke rb_remedial_riwayat
    $nip_esc = mysql_real_escape_string($nip_apply);
    $thn_esc = mysql_real_escape_string((string)$rh['id_tahun_akademik']);
    $komp_esc = mysql_real_escape_string($komponen);
    $atr_esc = mysql_real_escape_string($aturan);
    $cat_esc = mysql_real_escape_string('Perbaikan dari remedial: ' . $rh['judul']);

    mysql_query("INSERT INTO rb_remedial_riwayat
                 (id_remedial, id_peserta, kodejdwl, id_tahun_akademik, nisn, tanggal_target, komponen_target, aturan_nilai, nilai_remedial_asli, nilai_diterapkan, kktp_acuan, absen_sebelum, absen_sesudah, srl_sebelum, srl_sesudah, nip_guru, catatan, created_at)
                 VALUES
                 ('$id_rem', '$pid', '$jdwl', '$thn_esc', '$nisn_esc', '$tgl_esc', '$komp_esc', '$atr_esc', '$nilai_asli', '$nilai_diterapkan', '$kktp', '$absen_sebelum', '$absen_sesudah', '$srl_sebelum', '$srl_sesudah', '$nip_esc', '$cat_esc', NOW())");

    // 6. Tandai status perbaikan di rb_remedial_peserta
    mysql_query("UPDATE rb_remedial_peserta
                 SET is_applied=1,
                     nilai_diterapkan='$nilai_diterapkan',
                     aturan_nilai='$atr_esc',
                     tanggal_target='$tgl_esc',
                     komponen_target='$komp_esc',
                     absen_sebelum='$absen_sebelum',
                     absen_sesudah='$absen_sesudah',
                     srl_sebelum='$srl_sebelum',
                     srl_sesudah='$srl_sesudah',
                     waktu_apply=NOW(),
                     nip_apply='$nip_esc'
                 WHERE id_peserta='$pid'");

    return array(
        'ok' => true,
        'tgl' => $tgl_target,
        'absen_sebelum' => $absen_sebelum,
        'absen_sesudah' => $absen_sesudah,
        'srl_sebelum' => $srl_sebelum,
        'srl_sesudah' => $srl_sesudah
    );
}

$act_rem = isset($_GET['act']) ? $_GET['act'] : '';

// CSS responsif bersama (desktop tabel klasik, mobile kartu rapi)
echo "
<style>
  .rem-filter-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin-bottom:14px; }
  .rem-filter-bar .rem-fg { display:flex; flex-direction:column; gap:3px; min-width:155px; flex:1 1 160px; }
  .rem-filter-bar label { font-size:12px; margin:0; color:#475569; }
  .rem-badges { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
  .rem-badges .label { font-size:12.5px; padding:6px 10px; }
  @media (max-width: 767px) {
    .rem-table { border:0 !important; background:transparent !important; }
    .rem-table thead { display:none; }
    .rem-table tbody { display:block; width:100%; }
    .rem-table tr.rem-row {
      display:block;
      background:#fff !important;
      border:1px solid #dce4ec;
      border-radius:8px;
      padding:10px 12px;
      margin-bottom:10px;
      box-shadow:0 1px 3px rgba(0,0,0,0.05);
    }
    .rem-table tr.rem-row > td {
      display:block;
      width:100% !important;
      border:0 !important;
      padding:3px 0 !important;
      text-align:left !important;
      white-space:normal !important;
    }
    .rem-table tr.rem-row > td.rem-hide-xs { display:none; }
    .rem-table tr.rem-row > td[data-label]::before {
      content:attr(data-label) ': ';
      font-weight:600;
      font-size:11px;
      color:#64748b;
      text-transform:uppercase;
    }
    .rem-table tr.rem-row > td.rem-aksi {
      display:flex;
      flex-wrap:wrap;
      gap:6px;
      margin-top:6px;
      padding-top:6px !important;
      border-top:1px dashed #e2e8ee !important;
    }
    .rem-table tr.rem-row > td.rem-aksi .btn { flex:1 1 auto; }
  }
</style>";

// =====================================================================
// MODE SISWA
// =====================================================================
if ($is_siswa) {
    $sess_esc = mysql_real_escape_string($sess_id);
    $q_sw = mysql_query("SELECT nisn, nama, kode_kelas FROM rb_siswa WHERE (nisn='$sess_esc' OR id_siswa='$sess_esc') LIMIT 1");
    $sw = $q_sw ? mysql_fetch_assoc($q_sw) : null;
    $nisn_sw = $sw ? rem_clean_nisn($sw['nisn']) : rem_clean_nisn($sess_id);
    $nisn_sw_esc = mysql_real_escape_string($nisn_sw);

    // Proses kumpulkan jawaban remedial oleh siswa
    if (isset($_POST['kumpul_remedial'])) {
        $id_rem_p = isset($_POST['id_remedial']) ? (int)$_POST['id_remedial'] : 0;
        $jwb_txt  = isset($_POST['jawaban_teks']) ? trim((string)$_POST['jawaban_teks']) : '';

        $q_ps = mysql_query("SELECT rp.*, r.batas_waktu
                             FROM rb_remedial_peserta rp
                             JOIN rb_remedial r ON rp.id_remedial = r.id_remedial
                             WHERE rp.id_remedial='$id_rem_p'
                               AND REPLACE(REPLACE(TRIM(rp.nisn), '\\r', ''), '\\n', '')='$nisn_sw_esc'
                             LIMIT 1");
        $ps = $q_ps ? mysql_fetch_assoc($q_ps) : null;
        if (!$ps) {
            show_sweetalert_error('Tidak Ditemukan', 'Tugas remedial ini tidak terdaftar untuk Anda.');
            exit;
        }
        if ($ps['status'] === 'selesai') {
            show_sweetalert_warning('Sudah Dinilai', 'Jawaban remedial Anda sudah dinilai guru dan tidak dapat diubah.', 'index.php?view=remedial');
            exit;
        }
        if (!empty($ps['batas_waktu']) && $ps['batas_waktu'] !== '0000-00-00 00:00:00' && time() > strtotime($ps['batas_waktu'])) {
            show_sweetalert_warning('Batas Waktu Berakhir', 'Batas waktu pengumpulan tugas remedial ini sudah berakhir sehingga jawaban tidak dapat dikumpulkan atau diperbarui.', 'index.php?view=remedial');
            exit;
        }

        $file_jwb_path = !empty($ps['file_jawaban']) ? $ps['file_jawaban'] : '';
        if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] !== UPLOAD_ERR_NO_FILE && !empty($_FILES['file_jawaban']['name'])) {
            if ($_FILES['file_jawaban']['error'] !== UPLOAD_ERR_OK) {
                show_sweetalert_error('Gagal Upload', 'Terjadi kesalahan saat mengunggah file jawaban.');
                exit;
            }
            $ext_j = strtolower(pathinfo($_FILES['file_jawaban']['name'], PATHINFO_EXTENSION));
            $allowed_j = array('png', 'jpg', 'jpeg', 'pdf', 'doc', 'docx');
            if (!in_array($ext_j, $allowed_j)) {
                show_sweetalert_warning('Format Tidak Didukung', 'File jawaban hanya mendukung PNG, JPG, PDF, DOC, atau DOCX.');
                exit;
            }
            if ((int)$_FILES['file_jawaban']['size'] > 2 * 1024 * 1024) {
                show_sweetalert_warning('File Terlalu Besar', 'Ukuran file jawaban maksimal 2MB.');
                exit;
            }
            $dir_j = 'files/remedial_jawaban';
            if (!is_dir($dir_j)) @mkdir($dir_j, 0775, true);
            $dest_j = $dir_j . '/jwb_' . $id_rem_p . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $nisn_sw) . '_' . time() . '.' . $ext_j;
            if (move_uploaded_file($_FILES['file_jawaban']['tmp_name'], $dest_j)) {
                $file_jwb_path = $dest_j;
            }
        }

        if ($jwb_txt === '' && $file_jwb_path === '') {
            show_sweetalert_warning('Jawaban Kosong', 'Silakan tuliskan jawaban atau unggah file jawaban terlebih dahulu.');
            exit;
        }

        $jwb_esc = mysql_real_escape_string($jwb_txt);
        $fj_esc  = mysql_real_escape_string($file_jwb_path);
        $pid     = (int)$ps['id_peserta'];
        mysql_query("UPDATE rb_remedial_peserta
                     SET jawaban_teks='$jwb_esc',
                         file_jawaban='$fj_esc',
                         status='dikumpulkan',
                         waktu_kumpul=NOW()
                     WHERE id_peserta='$pid'");
        show_sweetalert_success('Terkirim!', 'Jawaban tugas remedial berhasil dikumpulkan dan menunggu penilaian guru.', 'index.php?view=remedial');
        exit;
    }

    // Halaman kerjakan remedial
    if ($act_rem === 'kerjakan') {
        $id_rem_k = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $q_dt = mysql_query("SELECT rp.*, r.judul, r.bentuk_tugas, r.instruksi, r.file_lampiran, r.kktp_acuan, r.batas_waktu, r.created_at,
                                    mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                             FROM rb_remedial_peserta rp
                             JOIN rb_remedial r ON rp.id_remedial = r.id_remedial
                             LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                             LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                             LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                             LEFT JOIN rb_guru g ON r.nip_guru = g.nip
                             WHERE rp.id_remedial='$id_rem_k'
                               AND REPLACE(REPLACE(TRIM(rp.nisn), '\\r', ''), '\\n', '')='$nisn_sw_esc'
                             LIMIT 1");
        $dt = $q_dt ? mysql_fetch_assoc($q_dt) : null;
        if (!$dt) {
            show_sweetalert_error('Tidak Ditemukan', 'Tugas remedial tidak ditemukan.');
            exit;
        }
        $is_expired_dt = (!empty($dt['batas_waktu']) && $dt['batas_waktu'] !== '0000-00-00 00:00:00' && time() > strtotime($dt['batas_waktu']));
        $locked = ($dt['status'] === 'selesai' || $is_expired_dt);
        ?>
        <div class="col-xs-12">
          <div class="box box-warning">
            <div class="box-header with-border">
              <h3 class="box-title"><i class="fa fa-edit"></i> Kerjakan Tugas Remedial</h3>
              <a href="index.php?view=remedial" class="btn btn-default btn-sm pull-right"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
            <div class="box-body">
              <div style="background:#fff9ec; border:1px solid #f0dca6; border-radius:8px; padding:12px 15px; margin-bottom:14px;">
                <h4 style="margin:0 0 6px; font-weight:700; color:#92400e;"><?php echo htmlspecialchars($dt['judul']); ?></h4>
                <div style="font-size:13px; color:#475569;">
                  <b>Mapel:</b> <?php echo htmlspecialchars($dt['namamatapelajaran']); ?> &nbsp;|&nbsp;
                  <b>Guru:</b> <?php echo htmlspecialchars($dt['nama_guru']); ?> &nbsp;|&nbsp;
                  <b>Bentuk:</b> <?php echo rem_bentuk_badge($dt['bentuk_tugas']); ?>
                </div>
                <div style="font-size:13px; color:#475569; margin-top:4px;">
                  <b>Nilai Awal:</b> <span class="text-danger"><b><?php echo (float)$dt['nilai_awal']; ?></b></span> (KKTP: <?php echo (int)$dt['kktp_acuan']; ?>)
                  <?php if (!empty($dt['batas_waktu'])): ?>
                    &nbsp;|&nbsp; <b>Batas Waktu:</b> <?php echo htmlspecialchars(tgl_indo(substr($dt['batas_waktu'], 0, 10))); ?>
                  <?php endif; ?>
                </div>
                <div style="margin-top:6px;"><?php echo rem_status_badge($dt['status'], $dt['nilai_remedial']); ?></div>
              </div>

              <div class="panel panel-info">
                <div class="panel-heading"><b><i class="fa fa-file-text-o"></i> Instruksi / Soal Remedial</b></div>
                <div class="panel-body" style="white-space:pre-line; font-size:14px; line-height:1.6;">
                  <?php echo htmlspecialchars($dt['instruksi']); ?>
                  <?php if (!empty($dt['file_lampiran']) && file_exists($dt['file_lampiran'])): ?>
                    <div style="margin-top:12px;">
                      <a href="<?php echo htmlspecialchars($dt['file_lampiran'], ENT_QUOTES); ?>" target="_blank" class="btn btn-primary btn-sm">
                        <i class="fa fa-download"></i> Unduh Lampiran Soal / Lembar Kerja
                      </a>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <?php if ($locked && !empty($dt['catatan_guru'])): ?>
                <div class="alert alert-success">
                  <b><i class="fa fa-comment"></i> Catatan Guru:</b><br>
                  <?php echo nl2br(htmlspecialchars($dt['catatan_guru'])); ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($dt['is_applied'])): ?>
                <div class="alert alert-info" style="background:#ecfdf5; border-color:#86efac; color:#14532d;">
                  <b><i class="fa fa-check-circle"></i> Perbaikan Nilai Sumatif Ruang Lingkup (SRL) Telah Diterapkan</b><br>
                  Nilai Pertemuan (<?php echo htmlspecialchars($dt['tanggal_target']); ?>): <b><?php echo (float)$dt['absen_sebelum']; ?> &rarr; <?php echo (float)$dt['absen_sesudah']; ?></b>
                  &nbsp;|&nbsp;
                  Nilai Rata-rata SRL: <b><?php echo (float)$dt['srl_sebelum']; ?> &rarr; <?php echo (float)$dt['srl_sesudah']; ?></b>
                </div>
              <?php endif; ?>

              <form method="POST" action="index.php?view=remedial" enctype="multipart/form-data">
                <input type="hidden" name="id_remedial" value="<?php echo (int)$dt['id_remedial']; ?>">
                <div class="form-group">
                  <label>Jawaban Anda</label>
                  <textarea name="jawaban_teks" class="form-control" rows="6" placeholder="Tuliskan jawaban Anda di sini..." <?php echo $locked ? 'readonly' : ''; ?>><?php echo htmlspecialchars((string)$dt['jawaban_teks']); ?></textarea>
                </div>
                <?php if (!$locked): ?>
                  <div class="form-group">
                    <label>Upload File Jawaban <small class="text-muted">(opsional — PNG/JPG/PDF/DOC/DOCX, maks 2MB)</small></label>
                    <input type="file" name="file_jawaban" class="form-control input-sm" accept=".png,.jpg,.jpeg,.pdf,.doc,.docx">
                  </div>
                <?php endif; ?>
                <?php if (!empty($dt['file_jawaban']) && file_exists($dt['file_jawaban'])): ?>
                  <div style="margin-bottom:12px;">
                    <a href="<?php echo htmlspecialchars($dt['file_jawaban'], ENT_QUOTES); ?>" target="_blank" class="btn btn-default btn-xs">
                      <i class="fa fa-paperclip"></i> Lihat File Jawaban Terunggah
                    </a>
                  </div>
                <?php endif; ?>
                <?php if (!$locked): ?>
                  <button type="submit" name="kumpul_remedial" class="btn btn-success">
                    <i class="fa fa-paper-plane"></i> <?php echo ($dt['status'] === 'dikumpulkan') ? 'Perbarui Jawaban' : 'Kumpulkan Jawaban Remedial'; ?>
                  </button>
                <?php endif; ?>
              </form>
          <form method="POST" action="index.php?view=remedial" id="formToggleCbtBlock" style="display:none;">
            <input type="hidden" name="toggle_cbt_block" value="1">
            <input type="hidden" name="tb_id_quiz" value="<?php echo (int)$jq_quiz_id; ?>">
            <input type="hidden" name="tb_kodejdwl" value="<?php echo (int)$filter_jdwl; ?>">
            <input type="hidden" name="tb_tahun" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="tb_id_journal" value="<?php echo (int)$filter_id_journal; ?>">
            <input type="hidden" name="tb_nisn" value="">
            <input type="hidden" name="tb_mode" value="blokir">
          </form>
            </div>
          </div>
        </div>
        <?php
        return;
    }

    // Daftar tugas remedial siswa
    $q_my = mysql_query("SELECT rp.*, r.judul, r.bentuk_tugas, r.kktp_acuan, r.batas_waktu, r.created_at,
                                mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                         FROM rb_remedial_peserta rp
                         JOIN rb_remedial r ON rp.id_remedial = r.id_remedial
                         LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                         LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                         LEFT JOIN rb_guru g ON r.nip_guru = g.nip
                         WHERE REPLACE(REPLACE(TRIM(rp.nisn), '\\r', ''), '\\n', '')='$nisn_sw_esc'
                         ORDER BY FIELD(rp.status, 'belum', 'dikumpulkan', 'selesai'), r.created_at DESC");
    $my_rows = array();
    $c_belum = 0; $c_kumpul = 0; $c_selesai = 0;
    if ($q_my) {
        while ($rr = mysql_fetch_assoc($q_my)) {
            if ($rr['status'] === 'belum') $c_belum++;
            elseif ($rr['status'] === 'dikumpulkan') $c_kumpul++;
            else $c_selesai++;
            $my_rows[] = $rr;
        }
    }
    ?>
    <div class="col-xs-12">
      <div class="box box-warning">
        <div class="box-header with-border">
          <h3 class="box-title"><i class="fa fa-repeat"></i> Daftar Tugas Remedial Saya</h3>
        </div>
        <div class="box-body">
          <div class="rem-badges">
            <span class="label label-danger">Belum Dikerjakan: <?php echo $c_belum; ?></span>
            <span class="label label-primary">Menunggu Penilaian: <?php echo $c_kumpul; ?></span>
            <span class="label label-success">Selesai Dinilai: <?php echo $c_selesai; ?></span>
          </div>
          <div class="table-responsive">
            <table class="table table-bordered table-striped rem-table">
              <thead>
                <tr>
                  <th style="width:35px;">No</th>
                  <th>Judul Remedial</th>
                  <th>Mapel &amp; Guru</th>
                  <th style="width:120px;">Bentuk</th>
                  <th style="width:95px;">Nilai Awal</th>
                  <th style="width:155px;">Status</th>
                  <th style="width:130px; text-align:center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($my_rows) === 0): ?>
                  <tr><td colspan="7" style="text-align:center; padding:24px; color:#64748b;">Tidak ada tugas remedial saat ini. Pertahankan nilaimu!</td></tr>
                <?php else: $no = 1; foreach ($my_rows as $rm): ?>
                  <tr class="rem-row">
                    <td class="rem-hide-xs"><?php echo $no++; ?></td>
                    <td data-label="Judul"><b><?php echo htmlspecialchars($rm['judul']); ?></b>
                      <?php if (!empty($rm['batas_waktu'])): ?>
                        <div style="font-size:11px; color:#777;">Batas: <?php echo htmlspecialchars(tgl_indo(substr($rm['batas_waktu'], 0, 10))); ?></div>
                      <?php endif; ?>
                    </td>
                    <td data-label="Mapel"><?php echo htmlspecialchars($rm['namamatapelajaran']); ?><div style="font-size:11.5px; color:#777;"><?php echo htmlspecialchars($rm['nama_guru']); ?></div></td>
                    <td data-label="Bentuk"><?php echo rem_bentuk_badge($rm['bentuk_tugas']); ?></td>
                    <td data-label="Nilai Awal"><b class="text-danger"><?php echo (float)$rm['nilai_awal']; ?></b> <small class="text-muted">/ KKTP <?php echo (int)$rm['kktp_acuan']; ?></small></td>
                    <td data-label="Status">
                      <?php echo rem_status_badge($rm['status'], $rm['nilai_remedial']); ?>
                      <?php if (!empty($rm['is_applied'])): ?>
                        <div style="font-size:11px; color:#15803d; margin-top:3px;">
                          <i class="fa fa-arrow-up"></i> SRL: <?php echo (float)$rm['srl_sebelum']; ?> &rarr; <b><?php echo (float)$rm['srl_sesudah']; ?></b>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="rem-aksi" style="text-align:center;">
                      <a href="index.php?view=remedial&act=kerjakan&id=<?php echo (int)$rm['id_remedial']; ?>" class="btn <?php echo ($rm['status'] === 'belum') ? 'btn-danger' : 'btn-info'; ?> btn-xs">
                        <i class="fa <?php echo ($rm['status'] === 'selesai') ? 'fa-eye' : 'fa-edit'; ?>"></i>
                        <?php echo ($rm['status'] === 'selesai') ? 'Lihat Hasil' : (($rm['status'] === 'dikumpulkan') ? 'Lihat / Edit' : 'Kerjakan'); ?>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <?php
    return;
}

// =====================================================================
// MODE GURU / KURIKULUM / ADMIN
// =====================================================================

// 1. Proses Buat Tugas Remedial Baru
if (isset($_POST['simpan_remedial'])) {
    $jdwl_p     = isset($_POST['kodejdwl']) ? (int)$_POST['kodejdwl'] : 0;
    $thn_p      = isset($_POST['id_tahun_akademik']) ? trim((string)$_POST['id_tahun_akademik']) : '';
    $idq_p      = isset($_POST['id_quiz_ujian']) && $_POST['id_quiz_ujian'] !== '' ? (int)$_POST['id_quiz_ujian'] : 0;
    $judul_p    = isset($_POST['judul']) ? trim((string)$_POST['judul']) : '';
    $bentuk_p   = isset($_POST['bentuk_tugas']) ? trim((string)$_POST['bentuk_tugas']) : 'tugas';
    $instruksi_p = isset($_POST['instruksi']) ? trim((string)$_POST['instruksi']) : '';
    $kktp_p     = isset($_POST['kktp_acuan']) ? (int)$_POST['kktp_acuan'] : 75;
    $mulai_p    = isset($_POST['tanggal_mulai']) ? trim((string)$_POST['tanggal_mulai']) : date('Y-m-d');
    $batas_p    = isset($_POST['batas_waktu']) ? trim((string)$_POST['batas_waktu']) : '';
    $nisn_list  = (isset($_POST['peserta_nisn']) && is_array($_POST['peserta_nisn'])) ? $_POST['peserta_nisn'] : array();
    $nilai_map  = (isset($_POST['peserta_nilai']) && is_array($_POST['peserta_nilai'])) ? $_POST['peserta_nilai'] : array();

    if (!in_array($bentuk_p, array('tugas', 'essay', 'pg'))) $bentuk_p = 'tugas';
    $redir_back = 'index.php?view=remedial&tahun=' . urlencode($thn_p) . '&jdwl=' . $jdwl_p;

    if ($jdwl_p <= 0 || $judul_p === '' || $instruksi_p === '' || $batas_p === '') {
        show_sweetalert_warning('Data Belum Lengkap', 'Pilih jadwal, isi Judul Remedial, Batas Waktu, dan Instruksi / Soal Remedial.', $redir_back);
        exit;
    }
    if (count($nisn_list) === 0) {
        show_sweetalert_warning('Belum Ada Siswa Dipilih', 'Pilih minimal 1 siswa yang belum mencapai nilai ketuntasan.', $redir_back);
        exit;
    }

    $file_lamp = '';
    if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] !== UPLOAD_ERR_NO_FILE && !empty($_FILES['file_lampiran']['name'])) {
        if ($_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
            $ext_l = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
            $allowed_l = array('png', 'jpg', 'jpeg', 'pdf', 'doc', 'docx', 'xlsx');
            if (!in_array($ext_l, $allowed_l)) {
                show_sweetalert_warning('Format Tidak Didukung', 'Lampiran hanya mendukung PNG, JPG, PDF, DOC, DOCX, atau XLSX.', $redir_back);
                exit;
            }
            if ((int)$_FILES['file_lampiran']['size'] > 2 * 1024 * 1024) {
                show_sweetalert_warning('File Terlalu Besar', 'Ukuran lampiran maksimal 2MB.', $redir_back);
                exit;
            }
            $dir_l = 'files/remedial';
            if (!is_dir($dir_l)) @mkdir($dir_l, 0775, true);
            $dest_l = $dir_l . '/rem_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext_l;
            if (move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $dest_l)) {
                $file_lamp = $dest_l;
            }
        }
    }

    $thn_esc = mysql_real_escape_string($thn_p);
    $judul_esc = mysql_real_escape_string($judul_p);
    $bentuk_esc = mysql_real_escape_string($bentuk_p);
    $ins_esc = mysql_real_escape_string($instruksi_p);
    $fl_esc = mysql_real_escape_string($file_lamp);
    $nip_esc = mysql_real_escape_string($sess_id);
    $idq_sql = ($idq_p > 0) ? "'$idq_p'" : "NULL";
    $batas_sql = ($batas_p !== '') ? "'" . mysql_real_escape_string($batas_p) . " 23:59:59'" : "NULL";

    $ok = mysql_query("INSERT INTO rb_remedial
                       (kodejdwl, id_tahun_akademik, id_quiz_ujian, judul, bentuk_tugas, instruksi, file_lampiran, kktp_acuan, batas_waktu, nip_guru, created_at)
                       VALUES
                       ('$jdwl_p', '$thn_esc', $idq_sql, '$judul_esc', '$bentuk_esc', '$ins_esc', '$fl_esc', '$kktp_p', $batas_sql, '$nip_esc', NOW())");
    if ($ok) {
        $new_rem_id = (int)mysql_insert_id();
        $jml_pes = 0;
        foreach ($nisn_list as $n_raw) {
            $nc = rem_clean_nisn($n_raw);
            if ($nc === '') continue;
            $n_awal = isset($nilai_map[$nc]) ? (float)$nilai_map[$nc] : 0;
            $nc_esc = mysql_real_escape_string($nc);
            mysql_query("INSERT IGNORE INTO rb_remedial_peserta (id_remedial, nisn, nilai_awal, status) VALUES ('$new_rem_id', '$nc_esc', '$n_awal', 'belum')");
            $jml_pes++;
        }
        show_sweetalert_success('Remedial Terkirim!', "Tugas remedial \"$judul_p\" berhasil dikirim ke $jml_pes siswa.", 'index.php?view=remedial&act=detail&id=' . $new_rem_id);
    } else {
        show_sweetalert_error('Gagal', 'Gagal membuat remedial: ' . mysql_error());
    }
    exit;
}

// 2. Proses Simpan Penilaian Remedial oleh Guru
if (isset($_POST['simpan_nilai_remedial'])) {
    $id_rem_n = isset($_POST['id_remedial']) ? (int)$_POST['id_remedial'] : 0;
    $nilai_arr = (isset($_POST['nilai_rem']) && is_array($_POST['nilai_rem'])) ? $_POST['nilai_rem'] : array();
    $cat_arr   = (isset($_POST['catatan_rem']) && is_array($_POST['catatan_rem'])) ? $_POST['catatan_rem'] : array();

    $updated = 0;
    foreach ($nilai_arr as $pid_raw => $n_raw) {
        $pid = (int)$pid_raw;
        $nt = trim((string)$n_raw);
        if ($pid <= 0 || $nt === '' || !is_numeric($nt)) continue;
        $nv = max(0, min(100, (float)$nt));
        $ct = isset($cat_arr[$pid_raw]) ? mysql_real_escape_string(trim((string)$cat_arr[$pid_raw])) : '';
        mysql_query("UPDATE rb_remedial_peserta
                     SET nilai_remedial='$nv',
                         catatan_guru='$ct',
                         status='selesai',
                         waktu_nilai=NOW()
                     WHERE id_peserta='$pid' AND id_remedial='$id_rem_n' AND status != 'belum'");
        $updated++;
    }
    show_sweetalert_success('Nilai Tersimpan!', "$updated nilai remedial siswa berhasil disimpan. Anda dapat melanjutkan klik 'Konfirmasi & Perbaiki Nilai SRL' untuk memperbarui nilai di Sumatif Ruang Lingkup.", 'index.php?view=remedial&act=detail&id=' . $id_rem_n);
    exit;
}

// 2b. Proses Konfirmasi & Otomatisasi Perbaikan Nilai ke Absensi & Sumatif Ruang Lingkup (SRL)
if (isset($_POST['konfirmasi_perbaiki_srl'])) {
    $id_rem_a   = isset($_POST['id_remedial']) ? (int)$_POST['id_remedial'] : 0;
    $aturan_a   = (isset($_POST['aturan_nilai']) && $_POST['aturan_nilai'] === 'kktp') ? 'kktp' : 'penuh';
    $tgl_mode_a = isset($_POST['tanggal_target']) ? trim((string)$_POST['tanggal_target']) : 'auto';
    $komp_a     = isset($_POST['komponen_target']) ? trim((string)$_POST['komponen_target']) : 'pengetahuan';
    if (!in_array($komp_a, array('pengetahuan', 'keterampilan', 'keduanya', 'total'))) $komp_a = 'pengetahuan';

    // Simpan dulu nilai_rem / catatan_rem yang mungkin baru diisi guru
    $nilai_arr = (isset($_POST['nilai_rem']) && is_array($_POST['nilai_rem'])) ? $_POST['nilai_rem'] : array();
    $cat_arr   = (isset($_POST['catatan_rem']) && is_array($_POST['catatan_rem'])) ? $_POST['catatan_rem'] : array();
    foreach ($nilai_arr as $pid_raw => $n_raw) {
        $pid = (int)$pid_raw;
        $nt = trim((string)$n_raw);
        if ($pid <= 0 || $nt === '' || !is_numeric($nt)) continue;
        $nv = max(0, min(100, (float)$nt));
        $ct = isset($cat_arr[$pid_raw]) ? mysql_real_escape_string(trim((string)$cat_arr[$pid_raw])) : '';
        mysql_query("UPDATE rb_remedial_peserta
                     SET nilai_remedial='$nv',
                         catatan_guru='$ct',
                         status='selesai',
                         waktu_nilai=NOW()
                     WHERE id_peserta='$pid' AND id_remedial='$id_rem_a' AND status != 'belum'");
    }

    $sel_ids = (isset($_POST['terapkan_ids']) && is_array($_POST['terapkan_ids'])) ? array_map('intval', $_POST['terapkan_ids']) : array();
    if (count($sel_ids) === 0) {
        show_sweetalert_warning('Belum Ada Siswa Dipilih', 'Centang minimal 1 siswa yang sudah diberi nilai remedial untuk diperbaiki ke SRL.', 'index.php?view=remedial&act=detail&id=' . $id_rem_a);
        exit;
    }

    $q_rha = mysql_query("SELECT r.*, jp.kode_kelas
                          FROM rb_remedial r
                          LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                          WHERE r.id_remedial='$id_rem_a' LIMIT 1");
    $rha = $q_rha ? mysql_fetch_assoc($q_rha) : null;
    if (!$rha) {
        show_sweetalert_error('Tidak Ditemukan', 'Data remedial tidak ditemukan.');
        exit;
    }

    $id_in = implode(',', $sel_ids);
    $q_targets = mysql_query("SELECT * FROM rb_remedial_peserta WHERE id_remedial='$id_rem_a' AND id_peserta IN ($id_in) AND status != 'belum'");
    $applied_cnt = 0;
    $skip_cnt = 0;
    $last_err = '';
    if ($q_targets) {
        while ($tp = mysql_fetch_assoc($q_targets)) {
            $res = rem_apply_single_to_srl($rha, $tp, $aturan_a, $tgl_mode_a, $komp_a, $sess_id);
            if ($res['ok']) {
                $applied_cnt++;
            } else {
                $skip_cnt++;
                $last_err = $res['msg'];
            }
        }
    }

    if ($applied_cnt > 0) {
        $msg_ok = "$applied_cnt siswa berhasil diperbaiki nilainya pada Absensi Pertemuan dan Sumatif Ruang Lingkup (SRL). Riwayat nilai sebelum & sesudah sudah tersimpan.";
        if ($skip_cnt > 0) $msg_ok .= " ($skip_cnt siswa dilewati: $last_err)";
        show_sweetalert_success('Nilai SRL Diperbarui!', $msg_ok, 'index.php?view=remedial&act=detail&id=' . $id_rem_a);
    } else {
        show_sweetalert_warning('Tidak Ada yang Diperbarui', $last_err !== '' ? $last_err : 'Pastikan siswa yang dicentang sudah memiliki nilai remedial (0-100).', 'index.php?view=remedial&act=detail&id=' . $id_rem_a);
    }
    exit;
}

// 3b. Proses Blokir / Unblokir Siswa CBT oleh Guru
if (isset($_POST['toggle_cbt_block'])) {
    $tb_quiz = isset($_POST['tb_id_quiz']) ? (int)$_POST['tb_id_quiz'] : 0;
    $tb_jdwl = isset($_POST['tb_kodejdwl']) ? (int)$_POST['tb_kodejdwl'] : 0;
    $tb_nisn = isset($_POST['tb_nisn']) ? mysql_real_escape_string(rem_clean_nisn($_POST['tb_nisn'])) : '';
    $tb_mode = (isset($_POST['tb_mode']) && $_POST['tb_mode'] === 'unblokir') ? 'unblokir' : 'blokir';
    $tb_thn  = isset($_POST['tb_tahun']) ? urlencode($_POST['tb_tahun']) : '';
    $tb_jid  = isset($_POST['tb_id_journal']) ? (int)$_POST['tb_id_journal'] : 0;
    $redir_tb = "index.php?view=remedial&tab=jawaban_quiz&tahun=$tb_thn&jdwl=$tb_jdwl" . ($tb_jid > 0 ? "&id_journal=$tb_jid" : "&id_quiz=$tb_quiz");

    if ($tb_quiz > 0 && $tb_nisn !== '') {
        if ($tb_mode === 'unblokir') {
            mysql_query("UPDATE rb_cbt_pelanggaran SET is_blocked=0, jumlah_pelanggaran=0, alasan_terakhir=NULL, updated_at=NOW() WHERE id_quiz='$tb_quiz' AND nisn='$tb_nisn'");
            show_sweetalert_success('Blokir Dibuka', 'Siswa sudah di-unblokir dan dapat mengerjakan quiz kembali.', $redir_tb);
        } else {
            $q_tbex = mysql_query("SELECT id_log FROM rb_cbt_pelanggaran WHERE id_quiz='$tb_quiz' AND nisn='$tb_nisn' LIMIT 1");
            if ($q_tbex && mysql_num_rows($q_tbex) > 0) {
                mysql_query("UPDATE rb_cbt_pelanggaran SET is_blocked=1, alasan_terakhir='Diblokir manual oleh guru', updated_at=NOW() WHERE id_quiz='$tb_quiz' AND nisn='$tb_nisn'");
            } else {
                mysql_query("INSERT INTO rb_cbt_pelanggaran (id_quiz, kodejdwl, nisn, jumlah_pelanggaran, is_blocked, alasan_terakhir, updated_at) VALUES ('$tb_quiz', '$tb_jdwl', '$tb_nisn', 3, 1, 'Diblokir manual oleh guru', NOW())");
            }
            show_sweetalert_warning('Siswa Diblokir', 'Akses quiz siswa ini telah diblokir.', $redir_tb);
        }
        exit;
    }
}

// 3. Proses Hapus Remedial
if (isset($_POST['hapus_remedial'])) {
    $id_del = isset($_POST['id_remedial_hapus']) ? (int)$_POST['id_remedial_hapus'] : 0;
    if ($id_del > 0) {
        mysql_query("DELETE FROM rb_remedial_peserta WHERE id_remedial='$id_del'");
        mysql_query("DELETE FROM rb_remedial WHERE id_remedial='$id_del'");
    }
    show_sweetalert_success('Dihapus', 'Tugas remedial berhasil dihapus.', 'index.php?view=remedial&tab=riwayat');
    exit;
}

// 4. Halaman Detail & Penilaian Peserta Remedial
if ($act_rem === 'detail') {
    $id_rd = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $q_rh = mysql_query("SELECT r.*, jp.kode_kelas, mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                         FROM rb_remedial r
                         LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                         LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                         LEFT JOIN rb_guru g ON r.nip_guru = g.nip
                         WHERE r.id_remedial='$id_rd' LIMIT 1");
    $rh = $q_rh ? mysql_fetch_assoc($q_rh) : null;
    if (!$rh) {
        show_sweetalert_error('Tidak Ditemukan', 'Data remedial tidak ditemukan.');
        exit;
    }

    // Ambil daftar pertemuan (rb_journal_list induk) untuk dropdown target tanggal absensi
    $jdwl_rh = (int)$rh['kodejdwl'];
    $tgl_opts = array();
    $default_komponen = 'pengetahuan';
    $quiz_linked_tgl = '';
    $q_tg_list = mysql_query("SELECT tanggal, id_quiz_ujian, jenis_nilai_quiz FROM rb_journal_list WHERE kodejdwl='$jdwl_rh' AND id_parent_journal IS NULL ORDER BY tanggal ASC");
    if ($q_tg_list) {
        $pt_no = 1;
        while ($tg_r = mysql_fetch_assoc($q_tg_list)) {
            $tg_val = trim((string)$tg_r['tanggal']);
            if ($tg_val === '' || $tg_val === '0000-00-00') continue;
            $is_q_match = (!empty($rh['id_quiz_ujian']) && (int)$tg_r['id_quiz_ujian'] === (int)$rh['id_quiz_ujian']);
            if ($is_q_match) {
                $quiz_linked_tgl = $tg_val;
                if ($tg_r['jenis_nilai_quiz'] === 'keterampilan') $default_komponen = 'keterampilan';
            }
            $tgl_opts[] = array('no' => $pt_no++, 'tanggal' => $tg_val, 'is_quiz' => $is_q_match);
        }
    }

    $q_ps = mysql_query("SELECT rp.*, s.nama
                         FROM rb_remedial_peserta rp
                         LEFT JOIN rb_siswa s ON REPLACE(REPLACE(TRIM(s.nisn), '\\r', ''), '\\n', '') = REPLACE(REPLACE(TRIM(rp.nisn), '\\r', ''), '\\n', '')
                         WHERE rp.id_remedial='$id_rd'
                         ORDER BY s.nama ASC");
    $ps_rows = array();
    if ($q_ps) {
        while ($pr = mysql_fetch_assoc($q_ps)) $ps_rows[] = $pr;
    }

    // Ambil riwayat perbaikan nilai pada tugas remedial ini
    $rw_detail = array();
    $q_rwd = mysql_query("SELECT rr.*, s.nama, g.nama_guru
                          FROM rb_remedial_riwayat rr
                          LEFT JOIN rb_siswa s ON REPLACE(REPLACE(TRIM(s.nisn), '\\r', ''), '\\n', '') = REPLACE(REPLACE(TRIM(rr.nisn), '\\r', ''), '\\n', '')
                          LEFT JOIN rb_guru g ON rr.nip_guru = g.nip
                          WHERE rr.id_remedial='$id_rd'
                          ORDER BY rr.created_at DESC, rr.id_riwayat DESC");
    if ($q_rwd) {
        while ($rdw = mysql_fetch_assoc($q_rwd)) $rw_detail[] = $rdw;
    }
    ?>
    <div class="col-xs-12">
      <div class="box box-info">
        <div class="box-header with-border">
          <h3 class="box-title"><i class="fa fa-check-square-o"></i> Detail &amp; Penilaian Remedial: <?php echo htmlspecialchars($rh['judul']); ?></h3>
          <div class="pull-right" style="display:flex; gap:6px;">
            <a href="export_remedial.php?id=<?php echo (int)$id_rd; ?>" target="_blank" class="btn btn-danger btn-sm"><i class="fa fa-file-pdf-o"></i> Download PDF</a>
            <a href="index.php?view=remedial&tab=riwayat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
          </div>
        </div>
        <div class="box-body">
          <div style="background:#f4f8fb; border:1px solid #d6e4ee; border-radius:8px; padding:12px 14px; margin-bottom:14px; font-size:13px;">
            <div><b>Mapel / Kelas:</b> <?php echo htmlspecialchars($rh['namamatapelajaran'] . ' — ' . $rh['nama_kelas']); ?> &nbsp;|&nbsp; <b>Bentuk:</b> <?php echo rem_bentuk_badge($rh['bentuk_tugas']); ?> &nbsp;|&nbsp; <b>KKTP:</b> <?php echo (int)$rh['kktp_acuan']; ?></div>
            <div style="margin-top:4px; white-space:pre-line;"><b>Instruksi / Soal:</b> <?php echo htmlspecialchars($rh['instruksi']); ?></div>
            <?php if (!empty($rh['file_lampiran']) && file_exists($rh['file_lampiran'])): ?>
              <div style="margin-top:8px;">
                <a href="<?php echo htmlspecialchars($rh['file_lampiran'], ENT_QUOTES); ?>" target="_blank" class="btn btn-primary btn-xs"><i class="fa fa-download"></i> Unduh Lampiran Soal</a>
              </div>
            <?php endif; ?>
          </div>

          <form method="POST" action="index.php?view=remedial" id="formDetailRemedial">
            <input type="hidden" name="id_remedial" value="<?php echo $id_rd; ?>">
            <div class="table-responsive">
              <table class="table table-bordered table-striped rem-table">
                <thead>
                  <tr>
                    <th style="width:36px; text-align:center;"><input type="checkbox" id="remApplyAll" title="Pilih semua untuk perbaikan SRL"></th>
                    <th style="width:35px;">No</th>
                    <th>Nama Siswa &amp; NISN</th>
                    <th style="width:80px;">Nilai Awal</th>
                    <th style="width:135px;">Status</th>
                    <th>Jawaban Siswa</th>
                    <th style="width:98px;">Nilai Remedial</th>
                    <th style="width:165px;">Catatan Guru</th>
                    <th style="width:170px;">Perbaikan SRL</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $no = 1; foreach ($ps_rows as $p):
                    $has_nilai = ($p['nilai_remedial'] !== null && $p['nilai_remedial'] !== '');
                    $sudah_kumpul = ($p['status'] !== 'belum');
                    $auto_chk = ($sudah_kumpul && $has_nilai && empty($p['is_applied'])) ? 'checked' : '';
                  ?>
                    <tr class="rem-row">
                      <td style="text-align:center;">
                        <input type="checkbox" class="rem-apply-cb" name="terapkan_ids[]" value="<?php echo (int)$p['id_peserta']; ?>" <?php echo $auto_chk; ?> <?php echo !$sudah_kumpul ? 'disabled title="Siswa belum mengumpulkan jawaban"' : ''; ?>>
                      </td>
                      <td class="rem-hide-xs"><?php echo $no++; ?></td>
                      <td data-label="Siswa"><b><?php echo htmlspecialchars($p['nama'] ? $p['nama'] : $p['nisn']); ?></b><div style="font-size:11px; color:#777;"><?php echo htmlspecialchars($p['nisn']); ?></div></td>
                      <td data-label="Nilai Awal"><b class="text-danger"><?php echo (float)$p['nilai_awal']; ?></b></td>
                      <td data-label="Status"><?php echo rem_status_badge($p['status'], $p['nilai_remedial']); ?></td>
                      <td data-label="Jawaban">
                        <?php if (!empty($p['jawaban_teks'])): ?>
                          <div style="white-space:pre-line; font-size:12.5px; max-height:110px; overflow-y:auto;"><?php echo htmlspecialchars($p['jawaban_teks']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($p['file_jawaban']) && file_exists($p['file_jawaban'])): ?>
                          <a href="<?php echo htmlspecialchars($p['file_jawaban'], ENT_QUOTES); ?>" target="_blank" class="btn btn-default btn-xs" style="margin-top:4px;"><i class="fa fa-paperclip"></i> File Jawaban</a>
                        <?php endif; ?>
                        <?php if (empty($p['jawaban_teks']) && empty($p['file_jawaban'])): ?>
                          <span class="text-muted">Belum ada jawaban</span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Nilai Remedial">
                        <input type="number" name="nilai_rem[<?php echo (int)$p['id_peserta']; ?>]" class="form-control input-sm" min="<?php echo (float)$p['nilai_awal']; ?>" max="100" step="0.01" value="<?php echo $has_nilai ? htmlspecialchars($p['nilai_remedial']) : ''; ?>" placeholder="<?php echo !$sudah_kumpul ? 'Belum kirim' : (float)$p['nilai_awal'] . '-100'; ?>" <?php echo !$sudah_kumpul ? 'disabled' : ''; ?> oninput="if(this.value !== '' && parseFloat(this.value) > 100) this.value = 100;" onblur="var mn=<?php echo (float)$p['nilai_awal']; ?>; if(this.value !== '' && parseFloat(this.value) < mn) { this.value = mn; if (typeof Swal !== 'undefined') Swal.fire({icon:'warning', title:'Nilai Tidak Boleh Kurang', text:'Nilai remedial minimal ' + mn + ' (tidak boleh di bawah nilai awal).', timer:2500, showConfirmButton:false}); }">
                      </td>
                      <td data-label="Catatan">
                        <input type="text" name="catatan_rem[<?php echo (int)$p['id_peserta']; ?>]" class="form-control input-sm" value="<?php echo htmlspecialchars((string)$p['catatan_guru']); ?>" placeholder="<?php echo !$sudah_kumpul ? 'Menunggu jawaban...' : 'Catatan/umpan balik...'; ?>" <?php echo !$sudah_kumpul ? 'disabled' : ''; ?>>
                      </td>
                      <td data-label="Perbaikan SRL"><?php echo rem_apply_badge($p); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div style="margin-top:12px; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
              <button type="submit" name="simpan_nilai_remedial" class="btn btn-primary">
                <i class="fa fa-save"></i> Simpan Nilai Remedial
              </button>
            </div>

            <!-- Panel Konfirmasi & Otomatisasi Perbaikan Nilai ke Absensi & SRL -->
            <div style="margin-top:16px; background:#f0fdf4; border:1px solid #86efac; border-radius:8px; padding:14px 16px;">
              <h4 style="margin:0 0 8px; font-weight:700; color:#166534;">
                <i class="fa fa-refresh"></i> Konfirmasi &amp; Perbaiki Nilai ke Sumatif Ruang Lingkup (SRL)
              </h4>
              <p style="font-size:12.5px; color:#14532d; margin:0 0 12px;">
                Saat dikonfirmasi, sistem akan otomatis memperbarui nilai siswa pada <b>Absensi Pertemuan</b> serta menghitung ulang <b>Rekap Sumatif Ruang Lingkup</b>. Nilai sebelum dan sesudah remedial tetap tersimpan pada riwayat perbaikan.
              </p>
              <input type="hidden" name="aturan_nilai" value="penuh">
              <input type="hidden" name="tanggal_target" value="auto">
              <input type="hidden" name="komponen_target" value="<?php echo htmlspecialchars($default_komponen); ?>">
              <input type="hidden" name="konfirmasi_perbaiki_srl" id="remFlagApplySrl" value="">
              <button type="button" class="btn btn-success" id="btnKonfirmasiSrl">
                <i class="fa fa-check-circle"></i> Konfirmasi &amp; Perbaiki Nilai SRL (<span id="remApplyCount">0</span> siswa dipilih)
              </button>
              <a href="index.php?view=rekapsrl&id=<?php echo urlencode($rh['kode_kelas']); ?>&idjr=<?php echo $jdwl_rh; ?>" target="_blank" class="btn btn-default btn-sm" style="margin-left:6px;">
                <i class="fa fa-external-link"></i> Buka Rekap SRL
              </a>
            </div>
          </form>
          <form method="POST" action="index.php?view=remedial" id="formToggleCbtBlock" style="display:none;">
            <input type="hidden" name="toggle_cbt_block" value="1">
            <input type="hidden" name="tb_id_quiz" value="<?php echo (int)$jq_quiz_id; ?>">
            <input type="hidden" name="tb_kodejdwl" value="<?php echo (int)$filter_jdwl; ?>">
            <input type="hidden" name="tb_tahun" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="tb_id_journal" value="<?php echo (int)$filter_id_journal; ?>">
            <input type="hidden" name="tb_nisn" value="">
            <input type="hidden" name="tb_mode" value="blokir">
          </form>

          <?php if (count($rw_detail) > 0): ?>
            <div style="margin-top:18px;">
              <h4 style="font-weight:700; color:#334155; margin-bottom:10px;"><i class="fa fa-history"></i> Riwayat Perbaikan Nilai pada Tugas Ini</h4>
              <div class="table-responsive">
                <table class="table table-bordered table-striped rem-table">
                  <thead>
                    <tr>
                      <th style="width:35px;">No</th>
                      <th>Waktu</th>
                      <th>Siswa</th>
                      <th>Pertemuan &amp; Komponen</th>
                      <th>Nilai Remedial</th>
                      <th>Absensi (Sebelum &rarr; Sesudah)</th>
                      <th>SRL (Sebelum &rarr; Sesudah)</th>
                      <th>Dikonfirmasi Oleh</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $nr = 1; foreach ($rw_detail as $rd): ?>
                      <tr class="rem-row">
                        <td class="rem-hide-xs"><?php echo $nr++; ?></td>
                        <td data-label="Waktu" style="font-size:12px;"><?php echo htmlspecialchars($rd['created_at']); ?></td>
                        <td data-label="Siswa"><b><?php echo htmlspecialchars($rd['nama'] ? $rd['nama'] : $rd['nisn']); ?></b></td>
                        <td data-label="Pertemuan" style="font-size:12px;">
                          <?php echo htmlspecialchars(tgl_indo($rd['tanggal_target'])); ?>
                          <div class="text-muted"><?php echo htmlspecialchars(rem_komponen_label($rd['komponen_target'])); ?> (<?php echo ($rd['aturan_nilai'] === 'kktp') ? 'Maks KKTP ' . (int)$rd['kktp_acuan'] : 'Apa Adanya'; ?>)</div>
                        </td>
                        <td data-label="Nilai Remedial"><b><?php echo (float)$rd['nilai_remedial_asli']; ?></b> &rarr; diterapk.: <b><?php echo (float)$rd['nilai_diterapkan']; ?></b></td>
                        <td data-label="Absensi"><span class="text-danger"><?php echo (float)$rd['absen_sebelum']; ?></span> &rarr; <span class="text-success"><b><?php echo (float)$rd['absen_sesudah']; ?></b></span></td>
                        <td data-label="SRL"><span class="text-danger"><?php echo (float)$rd['srl_sebelum']; ?></span> &rarr; <span class="text-success"><b><?php echo (float)$rd['srl_sesudah']; ?></b></span></td>
                        <td data-label="Guru" style="font-size:12px;"><?php echo htmlspecialchars($rd['nama_guru'] ? $rd['nama_guru'] : $rd['nip_guru']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <script>
      (function() {
        var cbAll = document.getElementById('remApplyAll');
        var cntEl = document.getElementById('remApplyCount');
        var btn = document.getElementById('btnKonfirmasiSrl');
        var form = document.getElementById('formDetailRemedial');
        var flag = document.getElementById('remFlagApplySrl');
        function upd() {
          var ch = document.querySelectorAll('.rem-apply-cb:checked');
          if (cntEl) cntEl.textContent = ch.length;
        }
        if (cbAll) {
          cbAll.addEventListener('change', function() {
            var all = document.querySelectorAll('.rem-apply-cb');
            for (var i = 0; i < all.length; i++) all[i].checked = cbAll.checked;
            upd();
          });
        }
        var items = document.querySelectorAll('.rem-apply-cb');
        for (var j = 0; j < items.length; j++) items[j].addEventListener('change', upd);
        upd();

        if (btn && form && flag) {
          btn.addEventListener('click', function() {
            var ch = document.querySelectorAll('.rem-apply-cb:checked');
            if (ch.length === 0) {
              if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'Belum Ada Siswa Dipilih', text: 'Centang minimal 1 siswa terlebih dahulu.' });
              } else {
                alert('Centang minimal 1 siswa terlebih dahulu.');
              }
              return;
            }
            var go = function() {
              flag.value = '1';
              form.submit();
            };
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'question',
                title: 'Konfirmasi Perbaikan Nilai SRL?',
                text: ch.length + ' siswa akan diperbarui nilainya pada Absensi Pertemuan dan Sumatif Ruang Lingkup (SRL). Nilai lama tetap disimpan di riwayat perbaikan.',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Perbaiki Sekarang',
                cancelButtonText: 'Batal'
              }).then(function(r) {
                if (r.isConfirmed) go();
              });
            } else if (confirm('Konfirmasi perbaikan nilai SRL untuk ' + ch.length + ' siswa?')) {
              go();
            }
          });
        }
      })();
    </script>
    <?php
    return;
}

// 5. Halaman Utama Guru / Kurikulum (Tab: Identifikasi & Berikan | Riwayat Remedial)
$q_thn = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
$thn_opts = array();
$thn_default = '';
if ($q_thn) {
    while ($t = mysql_fetch_assoc($q_thn)) {
        if ($thn_default === '') $thn_default = $t['id_tahun_akademik'];
        $thn_opts[] = $t;
    }
}

$tab_aktif = 'jawaban_quiz';
if (isset($_GET['tab']) && $_GET['tab'] === 'riwayat') $tab_aktif = 'riwayat';
elseif (isset($_GET['tab']) && $_GET['tab'] === 'riwayat_srl') $tab_aktif = 'riwayat_srl';
elseif (isset($_GET['tab']) && $_GET['tab'] === 'jawaban_quiz') $tab_aktif = 'jawaban_quiz';
$filter_thn = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? trim((string)$_GET['tahun']) : $thn_default;
$filter_jdwl = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
$filter_quiz = isset($_GET['id_quiz']) ? (int)$_GET['id_quiz'] : 0;
$filter_id_journal = isset($_GET['id_journal']) ? (int)$_GET['id_journal'] : 0;

$thn_esc_f = mysql_real_escape_string($filter_thn);
$where_guru_j = $is_supervisor ? '1=1' : "jp.nip='" . mysql_real_escape_string($sess_id) . "'";
$q_jdwl_list = mysql_query("SELECT jp.kodejdwl, jp.kode_kelas, jp.kode_pelajaran, jp.kktp, mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                            FROM rb_jadwal_pelajaran jp
                            JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                            JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                            LEFT JOIN rb_guru g ON jp.nip = g.nip
                            WHERE $where_guru_j AND jp.id_tahun_akademik = '$thn_esc_f'
                            ORDER BY kl.nama_kelas ASC, mp.namamatapelajaran ASC");
$jdwl_opts = array();
$cur_jdwl = null;
if ($q_jdwl_list) {
    while ($jw = mysql_fetch_assoc($q_jdwl_list)) {
        $jdwl_opts[] = $jw;
        if ((int)$jw['kodejdwl'] === $filter_jdwl) {
            $cur_jdwl = $jw;
        }
    }
}
if ($filter_jdwl === 0 && count($jdwl_opts) > 0) {
    $cur_jdwl = $jdwl_opts[0];
    $filter_jdwl = (int)$cur_jdwl['kodejdwl'];
}

$kktp_val = ($cur_jdwl && (int)$cur_jdwl['kktp'] > 0) ? (int)$cur_jdwl['kktp'] : 75;

// Ambil daftar quiz untuk jadwal terpilih (terikat dengan id_journal masing-masing pertemuan)
$quiz_opts = array();
if ($filter_jdwl > 0) {
    $qq = mysql_query("SELECT jl.id_journal, jl.tanggal, q.id_quiz_ujian, q.keterangan
                       FROM rb_journal_list jl
                       JOIN rb_quiz_ujian q ON jl.id_quiz_ujian = q.id_quiz_ujian
                       WHERE jl.kodejdwl='$filter_jdwl' AND jl.id_quiz_ujian IS NOT NULL AND jl.id_quiz_ujian > 0
                       ORDER BY jl.id_journal DESC");
    if ($qq) {
        while ($qr = mysql_fetch_assoc($qq)) {
            $quiz_opts[] = $qr;
            if ($filter_id_journal > 0 && (int)$qr['id_journal'] === $filter_id_journal) {
                $filter_quiz = (int)$qr['id_quiz_ujian'];
            }
        }
    }
    if (count($quiz_opts) === 0) {
        $qq_fb = mysql_query("SELECT 0 AS id_journal, '' AS tanggal, id_quiz_ujian, keterangan FROM rb_quiz_ujian WHERE kodejdwl='$filter_jdwl' ORDER BY id_quiz_ujian DESC");
        if ($qq_fb) {
            while ($qr = mysql_fetch_assoc($qq_fb)) $quiz_opts[] = $qr;
        }
    }
}

// Auto-identifikasi siswa belum tuntas (< KKTP)
$siswa_remedial = array();
$cnt_all_sw = 0; $cnt_tuntas = 0; $cnt_kurang = 0;
if ($tab_aktif === 'beri' && $cur_jdwl) {
    $kls_esc = mysql_real_escape_string($cur_jdwl['kode_kelas']);
    $score_map = array();

    if ($filter_sumber === 'quiz' && $filter_quiz === 0) {
        // Menunggu guru memilih Quiz CBT terlebih dahulu
    } else {
        if ($filter_sumber === 'quiz' && $filter_quiz > 0) {
            $qs_m = mysql_query("SELECT nisn, nilai FROM rb_nilai_quiz WHERE id_quiz='$filter_quiz'");
            if ($qs_m) {
                while ($sm = mysql_fetch_assoc($qs_m)) {
                    $score_map[rem_clean_nisn($sm['nisn'])] = (float)$sm['nilai'];
                }
            }
        } else {
            if (function_exists('hitung_dan_sync_nilai_srl')) {
                $srl_m = hitung_dan_sync_nilai_srl($filter_jdwl, $cur_jdwl['kode_kelas']);
                foreach ($srl_m as $nk => $nv) {
                    $score_map[rem_clean_nisn($nk)] = (float)$nv['nilai'];
                }
            } else {
                $qs_m = mysql_query("SELECT nisn, nilai FROM rb_nilai_srl WHERE kodejdwl='$filter_jdwl'");
                if ($qs_m) {
                    while ($sm = mysql_fetch_assoc($qs_m)) {
                        $score_map[rem_clean_nisn($sm['nisn'])] = (float)$sm['nilai'];
                    }
                }
            }
        }

        $q_sw_all = mysql_query("SELECT nisn, nama FROM rb_siswa WHERE kode_kelas='$kls_esc' AND status_siswa='Aktif' ORDER BY nama ASC");
        if ($q_sw_all) {
            while ($sa = mysql_fetch_assoc($q_sw_all)) {
                $nc = rem_clean_nisn($sa['nisn']);
                $nilai_cur = isset($score_map[$nc]) ? $score_map[$nc] : 0;
                $cnt_all_sw++;
                if ($nilai_cur < $kktp_val) {
                    $cnt_kurang++;
                    $siswa_remedial[] = array('nisn' => $nc, 'nama' => $sa['nama'], 'nilai' => $nilai_cur);
                } else {
                    $cnt_tuntas++;
                }
            }
        }
    }
}

// Ambil riwayat remedial untuk tab riwayat
$riwayat_rows = array();
if ($tab_aktif === 'riwayat') {
    $where_rem_g = $is_supervisor ? '1=1' : "r.nip_guru='" . mysql_real_escape_string($sess_id) . "'";
    $q_rw = mysql_query("SELECT r.*, mp.namamatapelajaran, kl.nama_kelas, g.nama_guru,
                                (SELECT COUNT(*) FROM rb_remedial_peserta rp WHERE rp.id_remedial=r.id_remedial) AS jml_peserta,
                                (SELECT COUNT(*) FROM rb_remedial_peserta rp WHERE rp.id_remedial=r.id_remedial AND rp.status='dikumpulkan') AS jml_kumpul,
                                (SELECT COUNT(*) FROM rb_remedial_peserta rp WHERE rp.id_remedial=r.id_remedial AND rp.status='selesai') AS jml_selesai,
                                (SELECT COUNT(*) FROM rb_remedial_peserta rp WHERE rp.id_remedial=r.id_remedial AND rp.is_applied=1) AS jml_applied
                         FROM rb_remedial r
                         LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                         LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                         LEFT JOIN rb_guru g ON r.nip_guru = g.nip
                         WHERE $where_rem_g AND r.id_tahun_akademik='$thn_esc_f'
                         ORDER BY r.created_at DESC");
    if ($q_rw) {
        while ($rw = mysql_fetch_assoc($q_rw)) $riwayat_rows[] = $rw;
    }
}

// Ambil riwayat perbaikan nilai SRL untuk tab riwayat_srl
$riwayat_srl_rows = array();
if ($tab_aktif === 'riwayat_srl') {
    $where_rws = $is_supervisor ? '1=1' : "rr.nip_guru='" . mysql_real_escape_string($sess_id) . "'";
    if ($filter_jdwl > 0 && isset($_GET['jdwl']) && $_GET['jdwl'] !== '' && $_GET['jdwl'] !== '0') {
        $where_rws .= " AND rr.kodejdwl='$filter_jdwl'";
    }
    $q_rws = mysql_query("SELECT rr.*, s.nama, mp.namamatapelajaran, kl.nama_kelas, r.judul, g.nama_guru
                          FROM rb_remedial_riwayat rr
                          LEFT JOIN rb_siswa s ON REPLACE(REPLACE(TRIM(s.nisn), '\\r', ''), '\\n', '') = REPLACE(REPLACE(TRIM(rr.nisn), '\\r', ''), '\\n', '')
                          LEFT JOIN rb_jadwal_pelajaran jp ON rr.kodejdwl = jp.kodejdwl
                          LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                          LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                          LEFT JOIN rb_remedial r ON rr.id_remedial = r.id_remedial
                          LEFT JOIN rb_guru g ON rr.nip_guru = g.nip
                          WHERE $where_rws AND rr.id_tahun_akademik='$thn_esc_f'
                          ORDER BY rr.created_at DESC, rr.id_riwayat DESC");
    if ($q_rws) {
        while ($rsr = mysql_fetch_assoc($q_rws)) $riwayat_srl_rows[] = $rsr;
    }
}

// Ambil data jawaban Quiz / Ujian Online untuk tab jawaban_quiz (dipindah dari view=soal&act=semuajawaban)
$jq_rows = array();
$jq_meta = null;
$jq_jml_pg_soal = 0;
$jq_jml_es_soal = 0;
$jq_sudah = 0;
$jq_remedial = 0;
$jq_belum = 0;
$jq_quiz_id = $filter_quiz;
if ($tab_aktif === 'jawaban_quiz' && $cur_jdwl) {
    if ($jq_quiz_id === 0 && count($quiz_opts) > 0) {
        $jq_quiz_id = (int)$quiz_opts[0]['id_quiz_ujian'];
    }
    if ($jq_quiz_id > 0) {
        $q_qm = mysql_query("SELECT q.id_quiz_ujian, q.keterangan, q.kodejdwl, k.kategori_quiz_ujian AS kategori,
                                    jp.kode_kelas, jp.kode_pelajaran, kl.nama_kelas, mp.namamatapelajaran, g.nama_guru
                             FROM rb_quiz_ujian q
                             LEFT JOIN rb_kategori_quiz_ujian k ON q.id_kategori_quiz_ujian = k.id_kategori_quiz_ujian
                             LEFT JOIN rb_jadwal_pelajaran jp ON q.kodejdwl = jp.kodejdwl
                             LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                             LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                             LEFT JOIN rb_guru g ON jp.nip = g.nip
                             WHERE q.id_quiz_ujian='$jq_quiz_id' LIMIT 1");
        $jq_meta = $q_qm ? mysql_fetch_assoc($q_qm) : null;

        $r_cpg = mysql_fetch_row(mysql_query("SELECT COUNT(*) FROM rb_pertanyaan_objektif WHERE id_quiz_ujian='$jq_quiz_id'"));
        $jq_jml_pg_soal = $r_cpg ? (int)$r_cpg[0] : 0;
        $r_ces = mysql_fetch_row(mysql_query("SELECT COUNT(*) FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$jq_quiz_id'"));
        $jq_jml_es_soal = $r_ces ? (int)$r_ces[0] : 0;

        // Batch hitung jawaban PG per siswa
        $pg_cnt_map = array();
        $q_pgc = mysql_query("SELECT a.nisn, COUNT(*) AS jml
                              FROM rb_jawaban_objektif a
                              JOIN rb_pertanyaan_objektif b ON a.id_pertanyaan_objektif = b.id_pertanyaan_objektif
                              WHERE b.id_quiz_ujian='$jq_quiz_id'
                              GROUP BY a.nisn");
        if ($q_pgc) {
            while ($pc = mysql_fetch_assoc($q_pgc)) {
                $pg_cnt_map[rem_clean_nisn($pc['nisn'])] = (int)$pc['jml'];
            }
        }

        // Batch hitung jawaban Essay per siswa
        $es_cnt_map = array();
        $q_esc = mysql_query("SELECT a.nisn, COUNT(*) AS jml
                              FROM rb_jawaban_essai a
                              JOIN rb_pertanyaan_essai b ON a.id_pertanyaan_essai = b.id_pertanyaan_essai
                              WHERE b.id_quiz_ujian='$jq_quiz_id'
                              GROUP BY a.nisn");
        if ($q_esc) {
            while ($ec = mysql_fetch_assoc($q_esc)) {
                $es_cnt_map[rem_clean_nisn($ec['nisn'])] = (int)$ec['jml'];
            }
        }

        // Batch ambil nilai PG (rb_nilai_quiz)
        $nilai_pg_map = array();
        $q_npg = mysql_query("SELECT nisn, nilai FROM rb_nilai_quiz WHERE id_quiz='$jq_quiz_id'");
        if ($q_npg) {
            while ($np = mysql_fetch_assoc($q_npg)) {
                $nilai_pg_map[rem_clean_nisn($np['nisn'])] = (float)$np['nilai'];
            }
        }

        // Batch ambil nilai Essay (rb_nilai_pertanyaan_essai)
        $nilai_es_map = array();
        $q_nes = mysql_query("SELECT nisn, nilai_essai FROM rb_nilai_pertanyaan_essai WHERE id_quiz_ujian='$jq_quiz_id'");
        if ($q_nes) {
            while ($ne = mysql_fetch_assoc($q_nes)) {
                $nilai_es_map[rem_clean_nisn($ne['nisn'])] = (float)$ne['nilai_essai'];
            }
        }

        // Batch ambil log pelanggaran / status blokir CBT
        $pelanggaran_map = array();
        $q_pel = @mysql_query("SELECT nisn, jumlah_pelanggaran, is_blocked, alasan_terakhir FROM rb_cbt_pelanggaran WHERE id_quiz='$jq_quiz_id'");
        if ($q_pel) {
            while ($pl = mysql_fetch_assoc($q_pel)) {
                $pelanggaran_map[rem_clean_nisn($pl['nisn'])] = $pl;
            }
        }

        // Batch ambil status remedial siswa untuk quiz ini
        $remedial_done_map = array();
        $q_rdm = @mysql_query("SELECT rp.nisn, rp.status, rp.nilai_remedial, rp.is_applied, rp.absen_sebelum, rp.absen_sesudah
                               FROM rb_remedial_peserta rp
                               JOIN rb_remedial r ON rp.id_remedial = r.id_remedial
                               WHERE r.id_quiz_ujian='$jq_quiz_id'
                               ORDER BY rp.id_peserta DESC");
        if ($q_rdm) {
            while ($rdm = mysql_fetch_assoc($q_rdm)) {
                $nk_rm = rem_clean_nisn($rdm['nisn']);
                if (!isset($remedial_done_map[$nk_rm])) {
                    $remedial_done_map[$nk_rm] = $rdm;
                }
            }
        }

        $kls_jq_esc = mysql_real_escape_string($cur_jdwl['kode_kelas']);
        $q_sw_jq = mysql_query("SELECT a.nisn, a.nama, b.jenis_kelamin
                                FROM rb_siswa a
                                LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin = b.id_jenis_kelamin
                                WHERE a.kode_kelas='$kls_jq_esc' AND a.status_siswa='Aktif'
                                ORDER BY a.nama ASC");
        if ($q_sw_jq) {
            while ($sw = mysql_fetch_assoc($q_sw_jq)) {
                $nk = rem_clean_nisn($sw['nisn']);
                $jp_c = isset($pg_cnt_map[$nk]) ? $pg_cnt_map[$nk] : 0;
                $je_c = isset($es_cnt_map[$nk]) ? $es_cnt_map[$nk] : 0;

                // Hitung Nilai Akhir per quiz
                $n_pg = isset($nilai_pg_map[$nk]) ? $nilai_pg_map[$nk] : null;
                $n_es = isset($nilai_es_map[$nk]) ? $nilai_es_map[$nk] : null;
                $n_akhir = null;
                if ($n_pg !== null && $n_es !== null) {
                    $n_akhir = round(($n_pg + $n_es) / 2, 1);
                } elseif ($n_pg !== null) {
                    $n_akhir = $n_pg;
                } elseif ($n_es !== null) {
                    $n_akhir = $n_es;
                }

                $sudah_jawab = ($jp_c > 0 || $je_c > 0 || $n_akhir !== null);
                $rm_info = isset($remedial_done_map[$nk]) ? $remedial_done_map[$nk] : null;
                $rm_done = ($rm_info && (!empty($rm_info['is_applied']) || $rm_info['status'] === 'selesai'));
                if (!$sudah_jawab) {
                    $st_code = 'belum';
                    $st_label = 'Belum Dijawab';
                    $jq_belum++;
                } elseif ($rm_done) {
                    $st_code = 'sudah_remedial';
                    $st_label = 'Sudah Remedial';
                    $jq_sudah++;
                } elseif ($n_akhir !== null && $n_akhir >= $kktp_val) {
                    $st_code = 'tuntas';
                    $st_label = 'Tuntas';
                    $jq_sudah++;
                } else {
                    $st_code = 'remedial';
                    $st_label = 'Remedial';
                    $jq_remedial++;
                }

                $jq_rows[] = array(
                    'nisn' => $nk,
                    'nama' => $sw['nama'],
                    'jk' => $sw['jenis_kelamin'],
                    'pg_cnt' => $jp_c,
                    'es_cnt' => $je_c,
                    'nilai_pg' => $n_pg,
                    'nilai_es' => $n_es,
                    'nilai_akhir' => $n_akhir,
                    'st_code' => $st_code,
                    'st_label' => $st_label
                );
            }
        }
    }
}
?>
<div class="col-xs-12">
  <div class="box box-warning">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-repeat"></i> Pemberian Tugas Remedial</h3>
    </div>
    <div class="box-body">
      <ul class="nav nav-tabs" style="margin-bottom:14px;">
        <li class="<?php echo ($tab_aktif === 'jawaban_quiz') ? 'active' : ''; ?>">
          <a href="index.php?view=remedial&tab=jawaban_quiz&tahun=<?php echo urlencode($filter_thn); ?>&jdwl=<?php echo $filter_jdwl; ?><?php echo ($filter_id_journal > 0) ? '&id_journal=' . $filter_id_journal : ''; ?><?php echo ($filter_quiz > 0) ? '&id_quiz=' . $filter_quiz : ''; ?>"><i class="fa fa-list-alt"></i> Hasil Quiz / Ujian</a>
        </li>
        <li class="<?php echo ($tab_aktif === 'riwayat') ? 'active' : ''; ?>">
          <a href="index.php?view=remedial&tab=riwayat&tahun=<?php echo urlencode($filter_thn); ?>&jdwl=<?php echo $filter_jdwl; ?>"><i class="fa fa-list"></i> Daftar Remedial &amp; Penilaian</a>
        </li>
        <li class="<?php echo ($tab_aktif === 'riwayat_srl') ? 'active' : ''; ?>">
          <a href="index.php?view=remedial&tab=riwayat_srl&tahun=<?php echo urlencode($filter_thn); ?>&jdwl=<?php echo $filter_jdwl; ?>"><i class="fa fa-history"></i> Riwayat Perbaikan SRL</a>
        </li>
      </ul>

      <?php if ($tab_aktif === 'beri'): ?>
        <form method="GET" action="" class="rem-filter-bar">
          <input type="hidden" name="view" value="remedial">
          <input type="hidden" name="tab" value="beri">
          <div class="rem-fg" style="max-width:210px;">
            <label>Tahun Akademik</label>
            <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
              <?php foreach ($thn_opts as $tl): ?>
                <option value="<?php echo htmlspecialchars($tl['id_tahun_akademik']); ?>" <?php echo ($filter_thn == $tl['id_tahun_akademik']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($tl['nama_tahun']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="rem-fg" style="min-width:230px;">
            <label>Kelas &amp; Mata Pelajaran</label>
            <select name="jdwl" class="form-control input-sm" onchange="this.form.submit()">
              <?php if (count($jdwl_opts) === 0): ?>
                <option value="0">- Tidak ada jadwal -</option>
              <?php else: foreach ($jdwl_opts as $jw): ?>
                <option value="<?php echo (int)$jw['kodejdwl']; ?>" <?php echo ((int)$jw['kodejdwl'] === $filter_jdwl) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($jw['nama_kelas'] . ' — ' . $jw['namamatapelajaran'] . ($is_supervisor && !empty($jw['nama_guru']) ? ' (' . $jw['nama_guru'] . ')' : '')); ?>
                </option>
              <?php endforeach; endif; ?>
            </select>
          </div>
          <div class="rem-fg" style="max-width:200px;">
            <label>Sumber Nilai</label>
            <select name="sumber" class="form-control input-sm" onchange="this.form.submit()">
              <option value="quiz" <?php echo ($filter_sumber === 'quiz') ? 'selected' : ''; ?>>Quiz / Tes CBT</option>
              <option value="srl" <?php echo ($filter_sumber === 'srl') ? 'selected' : ''; ?>>Nilai Harian / SRL</option>
            </select>
          </div>
          <?php if ($filter_sumber === 'quiz'): ?>
            <div class="rem-fg" style="min-width:210px;">
              <label>Pilih Quiz CBT</label>
              <select name="id_quiz" class="form-control input-sm" onchange="this.form.submit()">
                <option value="0">- Pilih Quiz -</option>
                <?php foreach ($quiz_opts as $qo): ?>
                  <option value="<?php echo (int)$qo['id_quiz_ujian']; ?>" <?php echo ((int)$qo['id_quiz_ujian'] === $filter_quiz) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($qo['keterangan']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
        </form>

        <div class="rem-badges">
          <span class="label label-default">KKTP: <?php echo $kktp_val; ?></span>
          <span class="label label-primary">Total Siswa: <?php echo $cnt_all_sw; ?></span>
          <span class="label label-danger"><i class="fa fa-exclamation-triangle"></i> Perlu Remedial (&lt; <?php echo $kktp_val; ?>): <?php echo $cnt_kurang; ?></span>
          <span class="label label-success"><i class="fa fa-check-circle"></i> Sudah Tuntas: <?php echo $cnt_tuntas; ?></span>
        </div>

        <?php if ($cur_jdwl && count($siswa_remedial) > 0): ?>
          <form method="POST" action="index.php?view=remedial" enctype="multipart/form-data" id="formBeriRemedial">
            <input type="hidden" name="kodejdwl" value="<?php echo $filter_jdwl; ?>">
            <input type="hidden" name="id_tahun_akademik" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="id_quiz_ujian" value="<?php echo ($filter_sumber === 'quiz' && $filter_quiz > 0) ? $filter_quiz : ''; ?>">
            <input type="hidden" name="kktp_acuan" value="<?php echo $kktp_val; ?>">

            <div class="table-responsive" style="margin-bottom:14px;">
              <table class="table table-bordered table-striped rem-table">
                <thead>
                  <tr>
                    <th style="width:40px; text-align:center;"><input type="checkbox" id="remCheckAll" checked></th>
                    <th style="width:35px;">No</th>
                    <th>Nama Siswa</th>
                    <th style="width:130px;">NISN</th>
                    <th style="width:110px; text-align:center;">Nilai</th>
                    <th style="width:120px; text-align:center;">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $no = 1; foreach ($siswa_remedial as $sr): ?>
                    <tr class="rem-row">
                      <td style="text-align:center;">
                        <input type="checkbox" class="rem-cb" name="peserta_nisn[]" value="<?php echo htmlspecialchars($sr['nisn']); ?>" checked>
                        <input type="hidden" name="peserta_nilai[<?php echo htmlspecialchars($sr['nisn']); ?>]" value="<?php echo (float)$sr['nilai']; ?>">
                      </td>
                      <td class="rem-hide-xs"><?php echo $no++; ?></td>
                      <td data-label="Nama"><b><?php echo htmlspecialchars($sr['nama']); ?></b></td>
                      <td data-label="NISN"><?php echo htmlspecialchars($sr['nisn']); ?></td>
                      <td data-label="Nilai" style="text-align:center;"><b class="text-danger"><?php echo (float)$sr['nilai']; ?></b></td>
                      <td data-label="Status" style="text-align:center;"><span class="label label-danger">Belum Tuntas</span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:14px 16px;">
              <h4 style="margin:0 0 12px; font-weight:700; color:#1e3a8a;"><i class="fa fa-paper-plane"></i> Form Tugas / Soal Remedial</h4>
              <div class="row">
                <div class="col-sm-6 col-xs-12" style="margin-bottom:10px;">
                  <label>Judul Remedial <span style="color:red;">*</span></label>
                  <input type="text" name="judul" class="form-control input-sm" required placeholder="Contoh: Remedial Ulangan Harian Bab 1">
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Bentuk Tugas / Soal <span style="color:red;">*</span></label>
                  <select name="bentuk_tugas" class="form-control input-sm">
                    <option value="tugas">Tugas Tertulis / Upload File</option>
                    <option value="essay">Soal Essay</option>
                    <option value="pg">Soal Pilihan Ganda / Lembar Soal</option>
                  </select>
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Mulai Dari Tanggal <span style="color:red;">*</span></label>
                  <input type="date" name="tanggal_mulai" class="form-control input-sm" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Batas Waktu <span style="color:red;">*</span></label>
                  <input type="date" name="batas_waktu" class="form-control input-sm" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
              </div>
              <div class="form-group" style="margin-bottom:10px;">
                <label>Instruksi / Soal Remedial <span style="color:red;">*</span></label>
                <textarea name="instruksi" class="form-control" rows="4" required placeholder="Tuliskan soal remedial atau petunjuk pengerjaan tugas dengan jelas..."></textarea>
              </div>
              <div class="form-group" style="margin-bottom:12px;">
                <label>Lampiran Soal / Lembar Kerja <small class="text-muted">(opsional — PNG/JPG/PDF/DOC/DOCX/XLSX, maks 2MB)</small></label>
                <input type="file" name="file_lampiran" class="form-control input-sm" accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.xlsx">
              </div>
              <button type="submit" name="simpan_remedial" class="btn btn-warning">
                <i class="fa fa-send"></i> Kirim Remedial ke <span id="remSelectedCount"><?php echo count($siswa_remedial); ?></span> Siswa
              </button>
            </div>
          </form>
          <form method="POST" action="index.php?view=remedial" id="formToggleCbtBlock" style="display:none;">
            <input type="hidden" name="toggle_cbt_block" value="1">
            <input type="hidden" name="tb_id_quiz" value="<?php echo (int)$jq_quiz_id; ?>">
            <input type="hidden" name="tb_kodejdwl" value="<?php echo (int)$filter_jdwl; ?>">
            <input type="hidden" name="tb_tahun" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="tb_id_journal" value="<?php echo (int)$filter_id_journal; ?>">
            <input type="hidden" name="tb_nisn" value="">
            <input type="hidden" name="tb_mode" value="blokir">
          </form>
        <?php else: ?>
          <div class="alert alert-success" style="margin-bottom:0;">
            <i class="fa fa-check-circle"></i>
            <?php echo ($filter_sumber === 'quiz' && $filter_quiz === 0) ? 'Silakan pilih Quiz CBT terlebih dahulu untuk melihat daftar siswa yang belum tuntas.' : 'Seluruh siswa sudah mencapai nilai ketuntasan (KKTP ' . $kktp_val . ')!'; ?>
          </div>
        <?php endif; ?>

      <?php elseif ($tab_aktif === 'riwayat'): ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped rem-table">
            <thead>
              <tr>
                <th style="width:35px;">No</th>
                <th>Judul Remedial</th>
                <th>Kelas &amp; Mapel</th>
                <th style="width:120px;">Bentuk</th>
                <th style="width:165px;">Progres Siswa</th>
                <th style="width:160px; text-align:center;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($riwayat_rows) === 0): ?>
                <tr><td colspan="6" style="text-align:center; padding:24px; color:#64748b;">Belum ada tugas remedial yang dibuat pada semester ini.</td></tr>
              <?php else: $no = 1; foreach ($riwayat_rows as $rw): ?>
                <tr class="rem-row">
                  <td class="rem-hide-xs"><?php echo $no++; ?></td>
                  <td data-label="Judul"><b><?php echo htmlspecialchars($rw['judul']); ?></b>
                    <div style="font-size:11px; color:#777;">Dibuat: <?php echo htmlspecialchars(tgl_indo(substr($rw['created_at'], 0, 10))); ?><?php echo !empty($rw['batas_waktu']) ? ' · Batas: ' . htmlspecialchars(tgl_indo(substr($rw['batas_waktu'], 0, 10))) : ''; ?></div>
                  </td>
                  <td data-label="Kelas &amp; Mapel"><b><?php echo htmlspecialchars($rw['nama_kelas']); ?></b><div style="font-size:12px; color:#555;"><?php echo htmlspecialchars($rw['namamatapelajaran']); ?></div></td>
                  <td data-label="Bentuk"><?php echo rem_bentuk_badge($rw['bentuk_tugas']); ?></td>
                  <td data-label="Progres" style="font-size:12px;">
                    <div>Total: <b><?php echo (int)$rw['jml_peserta']; ?></b> siswa</div>
                    <span class="label label-primary">Kumpul: <?php echo (int)$rw['jml_kumpul']; ?></span>
                    <span class="label label-success">Dinilai: <?php echo (int)$rw['jml_selesai']; ?></span>
                    <span class="label label-info">Ke SRL: <?php echo (int)$rw['jml_applied']; ?></span>
                  </td>
                  <td class="rem-aksi" style="text-align:center; white-space:nowrap;">
                    <a href="index.php?view=remedial&act=detail&id=<?php echo (int)$rw['id_remedial']; ?>" class="btn btn-info btn-xs"><i class="fa fa-eye"></i> Lihat &amp; Nilai</a>
                    <button type="button" class="btn btn-danger btn-xs btn-hapus-rem" data-id="<?php echo (int)$rw['id_remedial']; ?>"><i class="fa fa-trash"></i></button>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <form method="POST" action="index.php?view=remedial" id="formHapusRem" style="display:none;">
          <input type="hidden" name="id_remedial_hapus" id="rem_del_id" value="">
          <input type="hidden" name="hapus_remedial" value="1">
        </form>
      <?php elseif ($tab_aktif === 'riwayat_srl'): ?>
        <form method="GET" action="" class="rem-filter-bar">
          <input type="hidden" name="view" value="remedial">
          <input type="hidden" name="tab" value="riwayat_srl">
          <div class="rem-fg" style="max-width:210px;">
            <label>Tahun Akademik</label>
            <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
              <?php foreach ($thn_opts as $tl): ?>
                <option value="<?php echo htmlspecialchars($tl['id_tahun_akademik']); ?>" <?php echo ($filter_thn == $tl['id_tahun_akademik']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($tl['nama_tahun']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="rem-fg" style="min-width:230px;">
            <label>Filter Kelas &amp; Mapel</label>
            <select name="jdwl" class="form-control input-sm" onchange="this.form.submit()">
              <option value="0">-- Semua Kelas &amp; Mapel --</option>
              <?php foreach ($jdwl_opts as $jw): ?>
                <option value="<?php echo (int)$jw['kodejdwl']; ?>" <?php echo (isset($_GET['jdwl']) && (int)$_GET['jdwl'] === (int)$jw['kodejdwl']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($jw['nama_kelas'] . ' — ' . $jw['namamatapelajaran']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-bordered table-striped rem-table">
            <thead>
              <tr>
                <th style="width:35px;">No</th>
                <th style="width:135px;">Waktu</th>
                <th>Siswa &amp; Kelas</th>
                <th>Tugas Remedial</th>
                <th>Pertemuan &amp; Komponen</th>
                <th style="width:130px;">Nilai Absen</th>
                <th style="width:130px;">Nilai SRL</th>
                <th>Guru</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($riwayat_srl_rows) === 0): ?>
                <tr><td colspan="8" style="text-align:center; padding:24px; color:#64748b;">Belum ada riwayat perbaikan nilai ke Sumatif Ruang Lingkup pada periode ini.</td></tr>
              <?php else: $ns = 1; foreach ($riwayat_srl_rows as $rs): ?>
                <tr class="rem-row">
                  <td class="rem-hide-xs"><?php echo $ns++; ?></td>
                  <td data-label="Waktu" style="font-size:12px;"><?php echo htmlspecialchars($rs['created_at']); ?></td>
                  <td data-label="Siswa">
                    <b><?php echo htmlspecialchars($rs['nama'] ? $rs['nama'] : $rs['nisn']); ?></b>
                    <div style="font-size:11.5px; color:#555;"><?php echo htmlspecialchars($rs['nama_kelas'] . ' — ' . $rs['namamatapelajaran']); ?></div>
                  </td>
                  <td data-label="Remedial" style="font-size:12px;">
                    <a href="index.php?view=remedial&act=detail&id=<?php echo (int)$rs['id_remedial']; ?>"><b><?php echo htmlspecialchars($rs['judul']); ?></b></a>
                    <div class="text-muted">Rem: <?php echo (float)$rs['nilai_remedial_asli']; ?> (diterapkan: <?php echo (float)$rs['nilai_diterapkan']; ?>)</div>
                  </td>
                  <td data-label="Pertemuan" style="font-size:12px;">
                    <?php echo htmlspecialchars(tgl_indo($rs['tanggal_target'])); ?>
                    <div class="text-muted"><?php echo htmlspecialchars(rem_komponen_label($rs['komponen_target'])); ?> · <?php echo ($rs['aturan_nilai'] === 'kktp') ? 'Maks KKTP ' . (int)$rs['kktp_acuan'] : 'Apa Adanya'; ?></div>
                  </td>
                  <td data-label="Absen"><span class="text-danger"><?php echo (float)$rs['absen_sebelum']; ?></span> &rarr; <span class="text-success"><b><?php echo (float)$rs['absen_sesudah']; ?></b></span></td>
                  <td data-label="SRL"><span class="text-danger"><?php echo (float)$rs['srl_sebelum']; ?></span> &rarr; <span class="text-success"><b><?php echo (float)$rs['srl_sesudah']; ?></b></span></td>
                  <td data-label="Guru" style="font-size:12px;"><?php echo htmlspecialchars($rs['nama_guru'] ? $rs['nama_guru'] : $rs['nip_guru']); ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <form method="GET" action="" class="rem-filter-bar">
          <input type="hidden" name="view" value="remedial">
          <input type="hidden" name="tab" value="jawaban_quiz">
          <input type="hidden" name="tahun" value="<?php echo htmlspecialchars($filter_thn); ?>">
          <input type="hidden" name="jdwl" value="<?php echo (int)$filter_jdwl; ?>">
          <div class="rem-fg" style="min-width:260px;">
            <label>Pilih Quiz / Ujian Online</label>
            <select name="id_journal" class="form-control input-sm" onchange="this.form.submit()">
              <?php if (count($quiz_opts) === 0): ?>
                <option value="0">- Belum ada quiz pada jadwal ini -</option>
              <?php else: foreach ($quiz_opts as $qo):
                $q_sel = ($filter_id_journal > 0 && (int)$qo['id_journal'] === $filter_id_journal) || ($filter_id_journal === 0 && (int)$qo['id_quiz_ujian'] === $jq_quiz_id);
                $q_tgl = (!empty($qo['tanggal']) && $qo['tanggal'] !== '0000-00-00') ? tgl_indo($qo['tanggal']) . ' — ' : '';
                $q_jid = ((int)$qo['id_journal'] > 0) ? ' (Journal #' . (int)$qo['id_journal'] . ')' : '';
              ?>
                <option value="<?php echo (int)$qo['id_journal']; ?>" <?php echo $q_sel ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($q_tgl . $qo['keterangan'] . $q_jid); ?>
                </option>
              <?php endforeach; endif; ?>
            </select>
          </div>
        </form>

        <?php if ($jq_meta):
          $jq_rem_cnt = isset($jq_remedial) ? (int)$jq_remedial : 0;
        ?>
          <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:12px 14px; margin-bottom:12px; font-size:13px;">
            <div><b>Kelas / Mapel:</b> <?php echo htmlspecialchars($jq_meta['nama_kelas'] . ' — ' . $jq_meta['namamatapelajaran']); ?><?php echo !empty($jq_meta['nama_guru']) ? ' &nbsp;|&nbsp; <b>Pengajar:</b> ' . htmlspecialchars($jq_meta['nama_guru']) : ''; ?> &nbsp;|&nbsp; <b>KKTP:</b> <?php echo $kktp_val; ?></div>
            <div style="margin-top:3px;"><b>Quiz:</b> <?php echo htmlspecialchars($jq_meta['kategori'] . ' — ' . $jq_meta['keterangan']); ?></div>
          </div>

          <div class="rem-badges" style="align-items:center;">
            <span class="label label-primary">Total Siswa: <?php echo count($jq_rows); ?></span>
            <span class="label label-success"><i class="fa fa-check-circle"></i> Tuntas: <?php echo $jq_sudah; ?></span>
            <span class="label label-warning"><i class="fa fa-exclamation-triangle"></i> Remedial: <?php echo $jq_rem_cnt; ?></span>
            <span class="label label-danger"><i class="fa fa-clock-o"></i> Belum Dijawab: <?php echo $jq_belum; ?></span>
            <span class="label label-default">Soal PG: <?php echo $jq_jml_pg_soal; ?> · Essay: <?php echo $jq_jml_es_soal; ?></span>
            <a href="export_remedial.php?id_quiz=<?php echo (int)$jq_quiz_id; ?>&jdwl=<?php echo (int)$filter_jdwl; ?>" target="_blank" class="btn btn-danger btn-xs" style="margin-left:auto;">
              <i class="fa fa-file-pdf-o"></i> Download PDF
            </a>
          </div>

          <form method="POST" action="index.php?view=remedial" enctype="multipart/form-data" id="formBeriRemedial">
            <input type="hidden" name="kodejdwl" value="<?php echo (int)$filter_jdwl; ?>">
            <input type="hidden" name="id_tahun_akademik" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="id_quiz_ujian" value="<?php echo (int)$jq_quiz_id; ?>">
            <input type="hidden" name="kktp_acuan" value="<?php echo (int)$kktp_val; ?>">

            <div class="table-responsive" style="margin-bottom:14px;">
              <table class="table table-bordered table-striped rem-table">
                <thead>
                  <tr>
                    <th style="width:36px; text-align:center;"><input type="checkbox" id="remCheckAll" title="Pilih semua"></th>
                    <th style="width:35px;">No</th>
                    <th style="width:115px;">NISN</th>
                    <th>Nama Siswa</th>
                    <th style="width:140px;">Status</th>
                    <th style="width:78px; text-align:center;">Nilai PG</th>
                    <th style="width:86px; text-align:center;">Nilai Essay</th>
                    <th style="width:90px; text-align:center;">Nilai Akhir</th>
                    <th style="width:130px; text-align:center;">Pelanggaran</th>
                    <th style="width:125px; text-align:center;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($jq_rows) === 0): ?>
                    <tr><td colspan="10" style="text-align:center; padding:24px; color:#64748b;">Tidak ada siswa aktif di kelas ini.</td></tr>
                  <?php else: $nj = 1; foreach ($jq_rows as $jr):
                    $st_cls = ($jr['st_code'] === 'tuntas') ? 'label-success' : (($jr['st_code'] === 'sudah_remedial') ? 'label-primary' : (($jr['st_code'] === 'remedial') ? 'label-warning' : 'label-danger'));
                    $rm_row = isset($remedial_done_map[$jr['nisn']]) ? $remedial_done_map[$jr['nisn']] : null;
                    $can_rem_cb = ($jr['st_code'] === 'remedial' && !$rm_row);
                    $chk_rem = $can_rem_cb ? 'checked' : 'disabled';
                    $n_awal_val = ($jr['nilai_akhir'] !== null) ? (float)$jr['nilai_akhir'] : 0;
                  ?>
                    <tr class="rem-row">
                      <td style="text-align:center;">
                        <?php if ($can_rem_cb): ?>
                          <input type="checkbox" class="rem-cb" name="peserta_nisn[]" value="<?php echo htmlspecialchars($jr['nisn']); ?>" checked>
                          <input type="hidden" name="peserta_nilai[<?php echo htmlspecialchars($jr['nisn']); ?>]" value="<?php echo $n_awal_val; ?>">
                        <?php else: ?>
                          <span title="Tidak dapat dipilih untuk remedial" style="color:#94a3b8; font-size:13px;"><i class="fa fa-lock"></i></span>
                        <?php endif; ?>
                      </td>
                      <td class="rem-hide-xs"><?php echo $nj++; ?></td>
                      <td data-label="NISN"><span style="color:#dc2626; font-weight:600;"><?php echo htmlspecialchars($jr['nisn']); ?></span></td>
                      <td data-label="Nama"><b><?php echo htmlspecialchars($jr['nama']); ?></b></td>
                      <td data-label="Status">
                        <span class="label <?php echo $st_cls; ?>">
                          <?php if ($jr['st_code'] === 'sudah_remedial'): ?><i class="fa fa-check-circle"></i> <?php endif; ?>
                          <?php echo htmlspecialchars($jr['st_label']); ?>
                        </span>
                        <?php if ($rm_row && $jr['st_code'] === 'remedial'): ?>
                          <div style="margin-top:3px;"><span class="label label-info" style="font-size:10px;">Sedang Remedial</span></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Nilai PG" style="text-align:center;">
                        <?php echo ($jr['nilai_pg'] !== null) ? '<b>' . (float)$jr['nilai_pg'] . '</b>' : '<span class="text-muted">-</span>'; ?>
                      </td>
                      <td data-label="Nilai Essay" style="text-align:center;">
                        <?php echo ($jr['nilai_es'] !== null) ? '<b>' . (float)$jr['nilai_es'] . '</b>' : '<span class="text-muted">-</span>'; ?>
                      </td>
                      <td data-label="Nilai Akhir" style="text-align:center;">
                        <?php echo ($jr['nilai_akhir'] !== null) ? '<b class="' . ($jr['st_code'] === 'tuntas' ? 'text-success' : 'text-danger') . '">' . (float)$jr['nilai_akhir'] . '</b>' : '<span class="text-muted">-</span>'; ?>
                      </td>
                      <td data-label="Pelanggaran" style="text-align:center;">
                        <?php
                          $p_info = isset($pelanggaran_map[$jr['nisn']]) ? $pelanggaran_map[$jr['nisn']] : null;
                          $p_cnt = $p_info ? (int)$p_info['jumlah_pelanggaran'] : 0;
                          $p_blk = ($p_info && (int)$p_info['is_blocked'] === 1);
                          $p_tip = ($p_info && !empty($p_info['alasan_terakhir'])) ? htmlspecialchars($p_info['alasan_terakhir'], ENT_QUOTES) : '';
                        ?>
                        <?php if ($p_blk): ?>
                          <span class="label label-danger" title="<?php echo $p_tip; ?>"><i class="fa fa-ban"></i> Diblokir (<?php echo $p_cnt; ?>/3)</span>
                        <?php elseif ($p_cnt > 0): ?>
                          <span class="label label-warning" title="<?php echo $p_tip; ?>"><?php echo $p_cnt; ?>/3</span>
                        <?php else: ?>
                          <span class="label label-default">0/3</span>
                        <?php endif; ?>
                      </td>
                      <td class="rem-aksi" style="text-align:center; white-space:nowrap;">
                        <a class="btn btn-primary btn-xs" href="index.php?view=soal&act=semuajawabansiswa&jdwl=<?php echo (int)$jq_meta['kodejdwl']; ?>&idsoal=<?php echo (int)$jq_quiz_id; ?>&kode_kelas=<?php echo urlencode($jq_meta['kode_kelas']); ?>&kd=<?php echo urlencode($jq_meta['kode_pelajaran']); ?>&noinduk=<?php echo urlencode($jr['nisn']); ?>">
                          <i class="fa fa-search"></i> Lihat
                        </a>
                        <button type="button" class="btn <?php echo $p_blk ? 'btn-success' : 'btn-danger'; ?> btn-xs" onclick="var f=document.getElementById('formToggleCbtBlock'); f.tb_nisn.value='<?php echo htmlspecialchars($jr['nisn'], ENT_QUOTES); ?>'; f.tb_mode.value='<?php echo $p_blk ? 'unblokir' : 'blokir'; ?>'; f.submit();" title="<?php echo $p_blk ? 'Buka blokir siswa agar bisa mengerjakan ulang' : 'Blokir akses quiz siswa ini'; ?>">
                          <i class="fa <?php echo $p_blk ? 'fa-unlock' : 'fa-ban'; ?>"></i> <?php echo $p_blk ? 'Unblokir' : 'Blokir'; ?>
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>

            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:14px 16px;">
              <h4 style="margin:0 0 12px; font-weight:700; color:#1e3a8a;"><i class="fa fa-paper-plane"></i> Form Tugas / Soal Remedial</h4>
              <div class="row">
                <div class="col-sm-6 col-xs-12" style="margin-bottom:10px;">
                  <label>Judul Remedial <span style="color:red;">*</span></label>
                  <input type="text" name="judul" class="form-control input-sm" required placeholder="Contoh: Remedial Ulangan Harian Bab 1">
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Bentuk Tugas / Soal <span style="color:red;">*</span></label>
                  <select name="bentuk_tugas" class="form-control input-sm">
                    <option value="tugas">Tugas Tertulis / Upload File</option>
                    <option value="essay">Soal Essay</option>
                    <option value="pg">Soal Pilihan Ganda / Lembar Soal</option>
                  </select>
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Mulai Dari Tanggal <span style="color:red;">*</span></label>
                  <input type="date" name="tanggal_mulai" class="form-control input-sm" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-sm-3 col-xs-12" style="margin-bottom:10px;">
                  <label>Batas Waktu <span style="color:red;">*</span></label>
                  <input type="date" name="batas_waktu" class="form-control input-sm" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
              </div>
              <div class="form-group" style="margin-bottom:10px;">
                <label>Instruksi / Soal Remedial <span style="color:red;">*</span></label>
                <textarea name="instruksi" class="form-control" rows="4" required placeholder="Tuliskan soal remedial atau petunjuk pengerjaan tugas dengan jelas..."></textarea>
              </div>
              <div class="form-group" style="margin-bottom:12px;">
                <label>Lampiran Soal / Lembar Kerja <small class="text-muted">(opsional — PNG/JPG/PDF/DOC/DOCX/XLSX, maks 2MB)</small></label>
                <input type="file" name="file_lampiran" class="form-control input-sm" accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.xlsx">
              </div>
              <button type="submit" name="simpan_remedial" class="btn btn-warning">
                <i class="fa fa-send"></i> Kirim Remedial ke <span id="remSelectedCount"><?php echo $jq_rem_cnt; ?></span> Siswa
              </button>
            </div>
          </form>
          <form method="POST" action="index.php?view=remedial" id="formToggleCbtBlock" style="display:none;">
            <input type="hidden" name="toggle_cbt_block" value="1">
            <input type="hidden" name="tb_id_quiz" value="<?php echo (int)$jq_quiz_id; ?>">
            <input type="hidden" name="tb_kodejdwl" value="<?php echo (int)$filter_jdwl; ?>">
            <input type="hidden" name="tb_tahun" value="<?php echo htmlspecialchars($filter_thn); ?>">
            <input type="hidden" name="tb_id_journal" value="<?php echo (int)$filter_id_journal; ?>">
            <input type="hidden" name="tb_nisn" value="">
            <input type="hidden" name="tb_mode" value="blokir">
          </form>
        <?php else: ?>
          <div class="alert alert-info" style="margin-bottom:0;">
            <i class="fa fa-info-circle"></i> Belum ada Quiz / Ujian Online pada kelas dan mata pelajaran ini.
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  (function() {
    var cbAll = document.getElementById('remCheckAll');
    var countEl = document.getElementById('remSelectedCount');
    function updateCount() {
      var cbs = document.querySelectorAll('.rem-cb:checked');
      if (countEl) countEl.textContent = cbs.length;
    }
    if (cbAll) {
      cbAll.addEventListener('change', function() {
        var all = document.querySelectorAll('.rem-cb');
        for (var i = 0; i < all.length; i++) all[i].checked = cbAll.checked;
        updateCount();
      });
    }
    var cbs = document.querySelectorAll('.rem-cb');
    for (var i = 0; i < cbs.length; i++) {
      cbs[i].addEventListener('change', updateCount);
    }

    var delBtns = document.querySelectorAll('.btn-hapus-rem');
    for (var d = 0; d < delBtns.length; d++) {
      delBtns[d].addEventListener('click', function() {
        var id = this.getAttribute('data-id');
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Hapus Tugas Remedial?',
            text: 'Seluruh data peserta dan jawaban pada tugas remedial ini akan dihapus.',
            showCancelButton: true,
            confirmButtonColor: '#d9534f',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
          }).then(function(res) {
            if (res.isConfirmed) {
              document.getElementById('rem_del_id').value = id;
              document.getElementById('formHapusRem').submit();
            }
          });
        } else if (confirm('Hapus tugas remedial ini?')) {
          document.getElementById('rem_del_id').value = id;
          document.getElementById('formHapusRem').submit();
        }
      });
    }
  })();
</script>
