<?php
// Modul Data Master Kokurikuler (Kurikulum / Admin / Manajemen + Guru Koordinator)
$act = isset($_GET['act']) ? trim($_GET['act']) : '';
$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id_esc = mysql_real_escape_string($sess_id);

$is_manager = (
    $sess_level == 'superuser' ||
    $sess_level == 'admin' ||
    $sess_level == 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) ||
    (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
);

$q_koor_access = mysql_query("SELECT id_kokurikuler FROM rb_kokurikuler WHERE nip_koordinator = '$sess_id_esc' LIMIT 1");
$is_koordinator = ($q_koor_access && mysql_num_rows($q_koor_access) > 0);

if (!$is_manager && !$is_koordinator) {
    echo "<div class='col-xs-12'><div class='alert alert-danger' style='border-radius:8px;'><i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Menu Kokurikuler hanya dapat diakses oleh Kurikulum, Admin, atau Guru Koordinator yang ditunjuk.</div></div>";
    return;
}

if (!function_exists('format_range_waktu')) {
    function format_range_waktu($tgl_mulai, $tgl_selesai) {
        if (empty($tgl_mulai) || empty($tgl_selesai)) return '-';
        $str = tgl_indo($tgl_mulai) . ' s.d. ' . tgl_indo($tgl_selesai);
        $d1 = strtotime($tgl_mulai);
        $d2 = strtotime($tgl_selesai);
        if ($d1 && $d2 && $d2 >= $d1) {
            $hari = floor(($d2 - $d1) / 86400) + 1;
            $str .= ' (' . $hari . ' hari)';
        }
        return $str;
    }
}

// Ambil daftar tahun akademik (urut terbaru)
$list_ta = array();
$latest_ta_id = '';
$ta_map = array();
$q_ta = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($q_ta) {
    $first = true;
    while ($rt = mysql_fetch_assoc($q_ta)) {
        $list_ta[] = $rt;
        $ta_map[$rt['id_tahun_akademik']] = $rt['nama_tahun'];
        if ($first) {
            $latest_ta_id = $rt['id_tahun_akademik'];
            $first = false;
        }
    }
}

// Helper cek apakah kegiatan sudah memiliki data nilai atau kehadiran siswa
if (!function_exists('koku_count_linked_data')) {
    function koku_count_linked_data($ids_array) {
        $clean = array();
        foreach ($ids_array as $id_v) {
            $iv = intval($id_v);
            if ($iv > 0) $clean[] = $iv;
        }
        if (empty($clean)) return array('nilai' => 0, 'absensi' => 0);
        $in_sql = implode(',', $clean);
        $jml_n = 0;
        $jml_a = 0;
        $qn = mysql_query("SELECT COUNT(*) AS jml FROM rb_kokurikuler_nilai WHERE id_kokurikuler IN ($in_sql)");
        if ($qn && ($rn = mysql_fetch_assoc($qn))) $jml_n = intval($rn['jml']);
        $qa = mysql_query("SELECT COUNT(*) AS jml FROM rb_kokurikuler_absensi WHERE id_kokurikuler IN ($in_sql)");
        if ($qa && ($ra = mysql_fetch_assoc($qa))) $jml_a = intval($ra['jml']);
        return array('nilai' => $jml_n, 'absensi' => $jml_a);
    }
}

// Handle Hapus satu baris atau satu grup (khusus manager, DITOLAK jika sudah ada nilai atau kehadiran)
if (isset($_GET['hapus'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Hanya Kurikulum atau Admin yang dapat menghapus data kokurikuler.');
    }
    $id_hapus = intval($_GET['hapus']);
    $chk = koku_count_linked_data(array($id_hapus));
    if ($chk['nilai'] > 0 || $chk['absensi'] > 0) {
        show_sweetalert_error(
            'Tidak Dapat Dihapus!',
            'Kegiatan ini sudah memiliki data tersimpan (' . $chk['nilai'] . ' nilai & ' . $chk['absensi'] . ' absensi), sehingga tidak bisa dihapus.',
            'index.php?view=master_kokurikuler'
        );
    }
    mysql_query("DELETE FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = '$id_hapus'");
    mysql_query("DELETE FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_hapus'");
    $del = mysql_query("DELETE FROM rb_kokurikuler WHERE id_kokurikuler = '$id_hapus'");
    if ($del) {
        show_sweetalert_success('Terhapus!', 'Data kokurikuler beserta aspek dan rubrik penilaiannya berhasil dihapus.', 'index.php?view=master_kokurikuler');
    } else {
        show_sweetalert_error('Gagal Hapus!', 'MySQL Error: ' . mysql_error());
    }
}

if (isset($_GET['hapus_grup'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Hanya Kurikulum atau Admin yang dapat menghapus grup kokurikuler.');
    }
    $raw_ids = explode(',', (string)$_GET['hapus_grup']);
    $ids_clean = array();
    foreach ($raw_ids as $rid) {
        $iv = intval(trim($rid));
        if ($iv > 0) $ids_clean[] = $iv;
    }
    if (empty($ids_clean)) {
        show_sweetalert_error('Gagal Hapus!', 'ID grup kokurikuler tidak valid.');
    }
    $chk = koku_count_linked_data($ids_clean);
    if ($chk['nilai'] > 0 || $chk['absensi'] > 0) {
        show_sweetalert_error(
            'Tidak Dapat Dihapus!',
            'Grup kegiatan ini sudah memiliki data tersimpan (' . $chk['nilai'] . ' nilai & ' . $chk['absensi'] . ' absensi), sehingga tidak bisa dihapus.',
            'index.php?view=master_kokurikuler'
        );
    }
    $in_sql = implode(',', $ids_clean);
    mysql_query("DELETE FROM rb_kokurikuler_rubrik WHERE id_kokurikuler IN ($in_sql)");
    mysql_query("DELETE FROM rb_kokurikuler_aspek WHERE id_kokurikuler IN ($in_sql)");
    $del = mysql_query("DELETE FROM rb_kokurikuler WHERE id_kokurikuler IN ($in_sql)");
    if ($del) {
        show_sweetalert_success('Terhapus!', count($ids_clean) . ' kelas dalam grup kegiatan kokurikuler berhasil dihapus.', 'index.php?view=master_kokurikuler');
    } else {
        show_sweetalert_error('Gagal Hapus!', 'MySQL Error: ' . mysql_error());
    }
}

// Handle Simpan (Tambah Baru - mendukung banyak kelas sekaligus, 1 kelas = 1 koordinator)
if (isset($_POST['simpan_kokurikuler'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Hanya Kurikulum atau Admin yang dapat menambah data kokurikuler.');
    }
    $nama_kegiatan = isset($_POST['nama_kegiatan']) ? trim($_POST['nama_kegiatan']) : '';
    $tingkat = isset($_POST['tingkat']) ? trim($_POST['tingkat']) : '';
    $fase = isset($_POST['fase']) ? trim($_POST['fase']) : '';
    $tgl_mulai = isset($_POST['tanggal_mulai']) ? trim($_POST['tanggal_mulai']) : '';
    $tgl_selesai = isset($_POST['tanggal_selesai']) ? trim($_POST['tanggal_selesai']) : '';
    $id_ta_post = isset($_POST['id_tahun_akademik']) ? trim($_POST['id_tahun_akademik']) : $latest_ta_id;
    $aspek_raw = isset($_POST['aspek_penilaian']) && is_array($_POST['aspek_penilaian']) ? $_POST['aspek_penilaian'] : array();

    // Kumpulkan pasangan kelas => koordinator
    $pairs = array();
    $kelas_multi = isset($_POST['kode_kelas_multi']) && is_array($_POST['kode_kelas_multi']) ? $_POST['kode_kelas_multi'] : array();
    $koor_map = isset($_POST['nip_koordinator_map']) && is_array($_POST['nip_koordinator_map']) ? $_POST['nip_koordinator_map'] : array();
    if (!empty($kelas_multi)) {
        $seen_kls = array();
        foreach ($kelas_multi as $kk_raw) {
            $kk = trim((string)$kk_raw);
            if ($kk === '' || isset($seen_kls[$kk])) continue;
            $seen_kls[$kk] = true;
            $nip_k = isset($koor_map[$kk]) ? trim((string)$koor_map[$kk]) : '';
            $pairs[] = array('kode_kelas' => $kk, 'nip_koordinator' => $nip_k);
        }
    } else {
        $kode_kelas_single = isset($_POST['kode_kelas']) ? trim($_POST['kode_kelas']) : '';
        $nip_koor_single = isset($_POST['nip_koordinator']) ? trim($_POST['nip_koordinator']) : '';
        if ($kode_kelas_single !== '') {
            $pairs[] = array('kode_kelas' => $kode_kelas_single, 'nip_koordinator' => $nip_koor_single);
        }
    }

    $aspek_clean = array();
    foreach ($aspek_raw as $ap) {
        $ap_trim = trim($ap);
        if ($ap_trim !== '') {
            $aspek_clean[] = $ap_trim;
        }
    }

    if ($nama_kegiatan === '' || $tingkat === '' || $fase === '' || $tgl_mulai === '' || $tgl_selesai === '') {
        show_sweetalert_error('Validasi Gagal!', 'Nama kegiatan, tingkat, fase, dan rentang tanggal pelaksanaan wajib diisi.');
    }
    if (empty($pairs)) {
        show_sweetalert_error('Kelas Belum Dipilih!', 'Centang minimal 1 kelas yang mengikuti kegiatan kokurikuler.');
    }
    foreach ($pairs as $pr) {
        if ($pr['nip_koordinator'] === '') {
            show_sweetalert_error('Koordinator Belum Dipilih!', 'Setiap kelas yang dipilih wajib memiliki 1 guru koordinator (Kelas: ' . htmlspecialchars($pr['kode_kelas']) . ').');
        }
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai) || $tgl_selesai < $tgl_mulai) {
        show_sweetalert_error('Tanggal Tidak Valid!', 'Tanggal selesai harus sama atau lebih besar dari tanggal mulai.');
    }
    if (empty($aspek_clean)) {
        show_sweetalert_error('Aspek Penilaian Kosong!', 'Pilih minimal 1 aspek penilaian dari Master Rubrik.');
    }

    $waktu_text = format_range_waktu($tgl_mulai, $tgl_selesai);
    $now_dt = date('Y-m-d H:i:s');
    $jml_created = 0;

    foreach ($pairs as $pr) {
        $ins = mysql_query("INSERT INTO rb_kokurikuler
            (nama_kegiatan, kode_kelas, tingkat, fase, nip_koordinator, tanggal_mulai, tanggal_selesai, waktu_pelaksanaan, id_tahun_akademik, created_at, updated_at)
            VALUES (
                '" . mysql_real_escape_string($nama_kegiatan) . "',
                '" . mysql_real_escape_string($pr['kode_kelas']) . "',
                '" . mysql_real_escape_string($tingkat) . "',
                '" . mysql_real_escape_string($fase) . "',
                '" . mysql_real_escape_string($pr['nip_koordinator']) . "',
                '" . mysql_real_escape_string($tgl_mulai) . "',
                '" . mysql_real_escape_string($tgl_selesai) . "',
                '" . mysql_real_escape_string($waktu_text) . "',
                '" . mysql_real_escape_string($id_ta_post) . "',
                '$now_dt',
                '$now_dt'
            )");

        if (!$ins) {
            show_sweetalert_error('Gagal Simpan!', 'MySQL Error: ' . mysql_error());
        }

        $new_id = mysql_insert_id();
        $urutan = 1;
        foreach ($aspek_clean as $aspek_nama) {
            mysql_query("INSERT INTO rb_kokurikuler_aspek (id_kokurikuler, nama_aspek, urutan)
                VALUES ('$new_id', '" . mysql_real_escape_string($aspek_nama) . "', '$urutan')");
            $urutan++;
        }
        $jml_created++;
    }

    $msg_ok = ($jml_created > 1)
        ? ($jml_created . ' jadwal kokurikuler berhasil dibuat sekaligus untuk kelas yang dipilih.')
        : 'Data kokurikuler berhasil ditambahkan.';
    show_sweetalert_success('Berhasil!', $msg_ok, 'index.php?view=master_kokurikuler');
}

// Helper sinkronisasi aspek kokurikuler tanpa menghapus id_aspek yang masih dipakai nilai siswa
if (!function_exists('koku_sync_aspek')) {
    function koku_sync_aspek($id_kokurikuler, $aspek_clean) {
        $id_k = intval($id_kokurikuler);
        $existing_map = array(); // lower_name => id_aspek
        $q_ex = mysql_query("SELECT id_aspek, nama_aspek FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_k'");
        if ($q_ex) {
            while ($rex = mysql_fetch_assoc($q_ex)) {
                $existing_map[strtolower(trim($rex['nama_aspek']))] = intval($rex['id_aspek']);
            }
        }
        $keep_ids = array();
        $urutan = 1;
        foreach ($aspek_clean as $aspek_nama) {
            $key = strtolower(trim($aspek_nama));
            if (isset($existing_map[$key])) {
                $id_a = $existing_map[$key];
                mysql_query("UPDATE rb_kokurikuler_aspek SET nama_aspek = '" . mysql_real_escape_string($aspek_nama) . "', urutan = '$urutan' WHERE id_aspek = '$id_a'");
                $keep_ids[] = $id_a;
            } else {
                mysql_query("INSERT INTO rb_kokurikuler_aspek (id_kokurikuler, nama_aspek, urutan)
                    VALUES ('$id_k', '" . mysql_real_escape_string($aspek_nama) . "', '$urutan')");
                $keep_ids[] = mysql_insert_id();
            }
            $urutan++;
        }
        if (!empty($keep_ids)) {
            $keep_sql = implode(',', array_map('intval', $keep_ids));
            mysql_query("DELETE FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_k' AND id_aspek NOT IN ($keep_sql)");
        } else {
            mysql_query("DELETE FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_k'");
        }
    }
}

// Handle Update (Edit Satu Grup Sekaligus - khusus manager)
if (isset($_POST['update_kokurikuler'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Hanya Kurikulum atau Admin yang dapat mengubah data kokurikuler.');
    }
    $nama_kegiatan = isset($_POST['nama_kegiatan']) ? trim($_POST['nama_kegiatan']) : '';
    $tingkat = isset($_POST['tingkat']) ? trim($_POST['tingkat']) : '';
    $fase = isset($_POST['fase']) ? trim($_POST['fase']) : '';
    $tgl_mulai = isset($_POST['tanggal_mulai']) ? trim($_POST['tanggal_mulai']) : '';
    $tgl_selesai = isset($_POST['tanggal_selesai']) ? trim($_POST['tanggal_selesai']) : '';
    $id_ta_post = isset($_POST['id_tahun_akademik']) ? trim($_POST['id_tahun_akademik']) : $latest_ta_id;
    $aspek_raw = isset($_POST['aspek_penilaian']) && is_array($_POST['aspek_penilaian']) ? $_POST['aspek_penilaian'] : array();

    $orig_ids = array();
    $orig_raw = isset($_POST['original_ids']) ? explode(',', (string)$_POST['original_ids']) : array();
    foreach ($orig_raw as $oid) {
        $iv = intval(trim($oid));
        if ($iv > 0) $orig_ids[] = $iv;
    }
    if (empty($orig_ids) && isset($_POST['id_kokurikuler'])) {
        $iv = intval($_POST['id_kokurikuler']);
        if ($iv > 0) $orig_ids[] = $iv;
    }

    $pairs = array();
    $kelas_multi = isset($_POST['kode_kelas_multi']) && is_array($_POST['kode_kelas_multi']) ? $_POST['kode_kelas_multi'] : array();
    $koor_map = isset($_POST['nip_koordinator_map']) && is_array($_POST['nip_koordinator_map']) ? $_POST['nip_koordinator_map'] : array();
    if (!empty($kelas_multi)) {
        $seen_kls = array();
        foreach ($kelas_multi as $kk_raw) {
            $kk = trim((string)$kk_raw);
            if ($kk === '' || isset($seen_kls[$kk])) continue;
            $seen_kls[$kk] = true;
            $nip_k = isset($koor_map[$kk]) ? trim((string)$koor_map[$kk]) : '';
            $pairs[$kk] = $nip_k;
        }
    }

    $aspek_clean = array();
    foreach ($aspek_raw as $ap) {
        $ap_trim = trim($ap);
        if ($ap_trim !== '') {
            $aspek_clean[] = $ap_trim;
        }
    }

    if ($nama_kegiatan === '' || $tingkat === '' || $fase === '' || $tgl_mulai === '' || $tgl_selesai === '') {
        show_sweetalert_error('Validasi Gagal!', 'Nama kegiatan, tingkat, fase, dan rentang tanggal pelaksanaan wajib diisi.');
    }
    if (empty($pairs)) {
        show_sweetalert_error('Kelas Belum Dipilih!', 'Centang minimal 1 kelas yang mengikuti kegiatan kokurikuler.');
    }
    foreach ($pairs as $kk => $nip_k) {
        if ($nip_k === '') {
            show_sweetalert_error('Koordinator Belum Dipilih!', 'Setiap kelas yang dipilih wajib memiliki 1 guru koordinator (Kelas: ' . htmlspecialchars($kk) . ').');
        }
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai) || $tgl_selesai < $tgl_mulai) {
        show_sweetalert_error('Tanggal Tidak Valid!', 'Tanggal selesai harus sama atau lebih besar dari tanggal mulai.');
    }
    if (empty($aspek_clean)) {
        show_sweetalert_error('Aspek Penilaian Kosong!', 'Pilih minimal 1 aspek penilaian dari Master Rubrik.');
    }

    // Ambil mapping baris existing di grup ini (kode_kelas => id_kokurikuler)
    $existing_by_kelas = array();
    if (!empty($orig_ids)) {
        $in_orig = implode(',', array_map('intval', $orig_ids));
        $q_exg = mysql_query("SELECT id_kokurikuler, kode_kelas FROM rb_kokurikuler WHERE id_kokurikuler IN ($in_orig)");
        if ($q_exg) {
            while ($reg = mysql_fetch_assoc($q_exg)) {
                $existing_by_kelas[$reg['kode_kelas']] = intval($reg['id_kokurikuler']);
            }
        }
    }

    $waktu_text = format_range_waktu($tgl_mulai, $tgl_selesai);
    $now_dt = date('Y-m-d H:i:s');
    $kept_ids = array();
    $cnt_upd = 0; $cnt_ins = 0; $cnt_del = 0;

    foreach ($pairs as $kk => $nip_k) {
        if (isset($existing_by_kelas[$kk])) {
            $id_u = $existing_by_kelas[$kk];
            $upd = mysql_query("UPDATE rb_kokurikuler SET
                nama_kegiatan = '" . mysql_real_escape_string($nama_kegiatan) . "',
                tingkat = '" . mysql_real_escape_string($tingkat) . "',
                fase = '" . mysql_real_escape_string($fase) . "',
                nip_koordinator = '" . mysql_real_escape_string($nip_k) . "',
                tanggal_mulai = '" . mysql_real_escape_string($tgl_mulai) . "',
                tanggal_selesai = '" . mysql_real_escape_string($tgl_selesai) . "',
                waktu_pelaksanaan = '" . mysql_real_escape_string($waktu_text) . "',
                id_tahun_akademik = '" . mysql_real_escape_string($id_ta_post) . "',
                updated_at = '$now_dt'
                WHERE id_kokurikuler = '$id_u'");
            if (!$upd) {
                show_sweetalert_error('Gagal Update!', 'MySQL Error: ' . mysql_error());
            }
            koku_sync_aspek($id_u, $aspek_clean);
            $kept_ids[] = $id_u;
            $cnt_upd++;
        } else {
            $ins = mysql_query("INSERT INTO rb_kokurikuler
                (nama_kegiatan, kode_kelas, tingkat, fase, nip_koordinator, tanggal_mulai, tanggal_selesai, waktu_pelaksanaan, id_tahun_akademik, created_at, updated_at)
                VALUES (
                    '" . mysql_real_escape_string($nama_kegiatan) . "',
                    '" . mysql_real_escape_string($kk) . "',
                    '" . mysql_real_escape_string($tingkat) . "',
                    '" . mysql_real_escape_string($fase) . "',
                    '" . mysql_real_escape_string($nip_k) . "',
                    '" . mysql_real_escape_string($tgl_mulai) . "',
                    '" . mysql_real_escape_string($tgl_selesai) . "',
                    '" . mysql_real_escape_string($waktu_text) . "',
                    '" . mysql_real_escape_string($id_ta_post) . "',
                    '$now_dt',
                    '$now_dt'
                )");
            if (!$ins) {
                show_sweetalert_error('Gagal Simpan Kelas Baru!', 'MySQL Error: ' . mysql_error());
            }
            $new_id = mysql_insert_id();
            koku_sync_aspek($new_id, $aspek_clean);
            $kept_ids[] = $new_id;
            $cnt_ins++;
        }
    }

    // Validasi: jangan izinkan menghapus kelas dari grup jika sudah ada data nilai atau kehadiran
    $blocked_del_kelas = array();
    foreach ($existing_by_kelas as $kk => $id_old) {
        if (!in_array($id_old, $kept_ids)) {
            $chk_old = koku_count_linked_data(array($id_old));
            if ($chk_old['nilai'] > 0 || $chk_old['absensi'] > 0) {
                $blocked_del_kelas[] = $kk;
            }
        }
    }
    if (!empty($blocked_del_kelas)) {
        show_sweetalert_error(
            'Tidak Dapat Menghapus Kelas!',
            'Kelas berikut sudah memiliki data nilai/kehadiran sehingga tidak dapat dihapus dari grup: ' . implode(', ', $blocked_del_kelas) . '. Biarkan kelas tersebut tetap tercentang.'
        );
    }

    // Hapus kelas yang di-uncheck dari grup (yang belum memiliki nilai/absensi)
    foreach ($existing_by_kelas as $kk => $id_old) {
        if (!in_array($id_old, $kept_ids)) {
            mysql_query("DELETE FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = '$id_old'");
            mysql_query("DELETE FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_old'");
            mysql_query("DELETE FROM rb_kokurikuler WHERE id_kokurikuler = '$id_old'");
            $cnt_del++;
        }
    }

    $parts = array();
    if ($cnt_upd > 0) $parts[] = $cnt_upd . ' diperbarui';
    if ($cnt_ins > 0) $parts[] = $cnt_ins . ' ditambahkan';
    if ($cnt_del > 0) $parts[] = $cnt_del . ' dihapus';
    $msg_ok = 'Grup kokurikuler berhasil disimpan' . (!empty($parts) ? ' (' . implode(', ', $parts) . ').' : '.');
    show_sweetalert_success('Berhasil!', $msg_ok, 'index.php?view=master_kokurikuler');
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
<link rel="stylesheet" href="application/koku_responsive.css" />
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
.koku-hero {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}
.koku-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.koku-hero p {
    margin: 0;
    opacity: 0.9;
    font-size: 13px;
}
.aspek-badge {
    display: inline-block;
    background: #eef2f7;
    color: #2c3e50;
    border: 1px solid #d7dee8;
    border-radius: 4px;
    padding: 2px 7px;
    font-size: 11px;
    margin: 2px 2px 2px 0;
}
.aspek-row {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-bottom: 8px;
}
.aspek-row .aspek-num {
    min-width: 26px;
    text-align: center;
    font-weight: 700;
    color: #555;
}
.ts-wrapper .ts-control {
    min-height: 34px;
    border-radius: 3px;
    border-color: #d2d6de;
    box-shadow: none;
}
</style>

<div class="col-xs-12">
<?php if ($act == '' || (!$is_manager && ($act == 'tambah' || $act == 'edit'))) {
    $filter_ta = isset($_GET['tahun']) ? trim($_GET['tahun']) : $latest_ta_id;
    $where_list = array("1=1");
    if ($filter_ta !== '') {
        $where_list[] = "k.id_tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
    }
    if (!$is_manager && $is_koordinator) {
        $where_list[] = "k.nip_koordinator = '$sess_id_esc'";
    }

    // Pre-fetch semua aspek penilaian & jumlah baris rubrik
    $aspek_map = array();
    $q_asp = mysql_query("SELECT * FROM rb_kokurikuler_aspek ORDER BY id_kokurikuler ASC, urutan ASC, id_aspek ASC");
    if ($q_asp) {
        while ($ra = mysql_fetch_assoc($q_asp)) {
            $aspek_map[$ra['id_kokurikuler']][] = $ra['nama_aspek'];
        }
    }

    $rubrik_count_map = array();
    $q_rc = mysql_query("SELECT id_kokurikuler, COUNT(*) AS jml FROM rb_kokurikuler_rubrik GROUP BY id_kokurikuler");
    if ($q_rc) {
        while ($rrc = mysql_fetch_assoc($q_rc)) {
            $rubrik_count_map[$rrc['id_kokurikuler']] = intval($rrc['jml']);
        }
    }

    $nilai_count_map = array();
    $q_nc = mysql_query("SELECT id_kokurikuler, COUNT(*) AS jml FROM rb_kokurikuler_nilai GROUP BY id_kokurikuler");
    if ($q_nc) {
        while ($rnc = mysql_fetch_assoc($q_nc)) {
            $nilai_count_map[$rnc['id_kokurikuler']] = intval($rnc['jml']);
        }
    }

    $absen_count_map = array();
    $q_ac = mysql_query("SELECT id_kokurikuler, COUNT(*) AS jml FROM rb_kokurikuler_absensi GROUP BY id_kokurikuler");
    if ($q_ac) {
        while ($rac = mysql_fetch_assoc($q_ac)) {
            $absen_count_map[$rac['id_kokurikuler']] = intval($rac['jml']);
        }
    }
?>
    <div class="koku-hero">
        <div>
            <h3><i class="fa fa-puzzle-piece text-warning"></i> <?php echo $is_manager ? 'Data Master Kokurikuler' : 'Kegiatan Kokurikuler (Koordinator)'; ?></h3>
            <p><?php echo $is_manager
                ? 'Kelola seluruh kegiatan kokurikuler beserta kelas, tingkat, fase, koordinator, rentang tanggal pelaksanaan, dan aspek penilaiannya.'
                : 'Daftar kegiatan kokurikuler yang Anda koordinasikan.'; ?></p>
        </div>
        <div>
            <a href="index.php?view=master_rubrik_kokurikuler" class="btn btn-success btn-sm" style="border-radius:6px; font-weight:bold; margin-right:6px;">
                <i class="fa fa-table"></i> <?php echo $is_manager ? 'Master Rubrik Penilaian' : 'Acuan Rubrik'; ?>
            </a>
            <?php if ($is_manager) { ?>
            <a href="index.php?view=master_kokurikuler&act=tambah" class="btn btn-warning btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-plus-circle"></i> Tambah Kokurikuler
            </a>
            <?php } ?>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-list text-primary"></i> Daftar Kegiatan Kokurikuler</h3>
            <form method="GET" class="form-inline" style="margin:0;">
                <input type="hidden" name="view" value="master_kokurikuler">
                <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
                    <option value="">- Semua Semester -</option>
                    <?php foreach ($list_ta as $ta) {
                        $sel = ($filter_ta == $ta['id_tahun_akademik']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                    } ?>
                </select>
            </form>
        </div>
        <div class="box-body">
            <div class="table-responsive koku-mobile-cards">
                <table id="example1" class="table table-bordered table-striped table-hover koku-card-table">
                    <thead>
                        <tr style="background:#f1f3f5;">
                            <th width="40" class="text-center">No</th>
                            <th style="min-width:190px;">Nama Kegiatan</th>
                            <th style="min-width:270px;">Kelas &amp; Koordinator</th>
                            <th class="text-center" width="110">Tingkat / Fase</th>
                            <th width="160">Waktu Pelaksanaan</th>
                            <th>Aspek Penilaian</th>
                            <th width="120" class="text-center">Aksi Grup</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q_list = mysql_query("SELECT k.*, kl.nama_kelas, g.nama_guru
                            FROM rb_kokurikuler k
                            LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
                            LEFT JOIN rb_guru g ON k.nip_koordinator = g.nip
                            WHERE " . implode(' AND ', $where_list) . "
                            ORDER BY k.id_kokurikuler DESC");
                        $groups = array();
                        if ($q_list) {
                            while ($r = mysql_fetch_assoc($q_list)) {
                                $gkey = implode('|', array(
                                    trim((string)$r['id_tahun_akademik']),
                                    strtolower(trim((string)$r['nama_kegiatan'])),
                                    trim((string)$r['tingkat']),
                                    trim((string)$r['fase']),
                                    trim((string)$r['tanggal_mulai']),
                                    trim((string)$r['tanggal_selesai'])
                                ));
                                if (!isset($groups[$gkey])) {
                                    $groups[$gkey] = array(
                                        'meta' => $r,
                                        'items' => array()
                                    );
                                }
                                $groups[$gkey]['items'][] = $r;
                            }
                        }

                        $no = 1;
                        foreach ($groups as $grp) {
                            $r = $grp['meta'];
                            $items = $grp['items'];
                            $first_id = intval($r['id_kokurikuler']);
                            $ta_lbl = isset($ta_map[$r['id_tahun_akademik']]) ? $ta_map[$r['id_tahun_akademik']] : $r['id_tahun_akademik'];
                            $waktu_lbl = (!empty($r['tanggal_mulai']) && !empty($r['tanggal_selesai']))
                                ? format_range_waktu($r['tanggal_mulai'], $r['tanggal_selesai'])
                                : $r['waktu_pelaksanaan'];
                            $jml_kls = count($items);

                            $group_has_data = false;
                            $group_ids = array();
                            $kelas_koor_html = '';
                            foreach ($items as $it) {
                                $idk = intval($it['id_kokurikuler']);
                                $group_ids[] = $idk;
                                $cnt_n_it = isset($nilai_count_map[$idk]) ? $nilai_count_map[$idk] : 0;
                                $cnt_a_it = isset($absen_count_map[$idk]) ? $absen_count_map[$idk] : 0;
                                if ($cnt_n_it > 0 || $cnt_a_it > 0) {
                                    $group_has_data = true;
                                }
                                $kelas_lbl = !empty($it['nama_kelas']) ? $it['nama_kelas'] : $it['kode_kelas'];
                                $koor_lbl = !empty($it['nama_guru']) ? $it['nama_guru'] : $it['nip_koordinator'];
                                $kelas_koor_html .= "<div style='display:flex; align-items:center; justify-content:space-between; gap:6px; padding:4px 6px; margin-bottom:4px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px;'>
                                    <div style='line-height:1.25;'>
                                        <span class='label label-default' style='margin-right:4px;'>" . htmlspecialchars($kelas_lbl) . "</span>
                                        <small style='color:#2c3e50;'><strong>" . htmlspecialchars($koor_lbl) . "</strong></small>
                                    </div>
                                    <div style='white-space:nowrap;'>
                                        <a href='index.php?view=absensi_kokurikuler&id={$idk}' class='btn btn-warning btn-xs' title='Absensi {$kelas_lbl}' style='padding:1px 5px;'><i class='fa fa-calendar-check-o'></i></a>
                                        <a href='index.php?view=nilai_kokurikuler&id={$idk}' class='btn btn-primary btn-xs' title='Nilai {$kelas_lbl}' style='padding:1px 5px;'><i class='fa fa-star'></i></a>
                                    </div>
                                </div>";
                            }

                            $aspek_html = '';
                            if (!empty($aspek_map[$first_id])) {
                                foreach ($aspek_map[$first_id] as $idx => $ap_txt) {
                                    $aspek_html .= "<span class='aspek-badge'><b>" . ($idx + 1) . ".</b> " . htmlspecialchars($ap_txt) . "</span>";
                                }
                            } else {
                                $aspek_html = "<span class='text-muted'>-</span>";
                            }
                            $tot_asp = !empty($aspek_map[$first_id]) ? count($aspek_map[$first_id]) : 0;
                            $rub_cls = ($tot_asp > 0) ? 'btn-success' : 'btn-info';
                            $rub_lbl = $is_manager ? "Acuan ({$tot_asp})" : "Lihat ({$tot_asp})";
                            $badge_kls = ($jml_kls > 1)
                                ? " <span class='label label-info' style='margin-left:4px;'>{$jml_kls} Kelas</span>"
                                : "";
                            $hapus_url = ($jml_kls > 1)
                                ? "index.php?view=master_kokurikuler&hapus_grup=" . implode(',', $group_ids)
                                : "index.php?view=master_kokurikuler&hapus={$first_id}";
                            $hapus_title = ($jml_kls > 1) ? "Hapus seluruh {$jml_kls} kelas dalam grup ini" : "Hapus";

                            echo "<tr>
                                <td class='text-center koku-td-no' data-label='No'>{$no}</td>
                                <td data-label='Nama Kegiatan'><strong>" . htmlspecialchars($r['nama_kegiatan']) . "</strong>{$badge_kls}<br><small class='text-muted'>" . htmlspecialchars($ta_lbl) . "</small></td>
                                <td data-label='Kelas &amp; Koordinator'>{$kelas_koor_html}</td>
                                <td class='text-center' data-label='Tingkat / Fase'><span class='label label-primary'>" . htmlspecialchars($r['tingkat']) . "</span> <span class='label label-info'>Fase " . htmlspecialchars($r['fase']) . "</span></td>
                                <td data-label='Waktu Pelaksanaan'>" . htmlspecialchars($waktu_lbl) . "</td>
                                <td data-label='Aspek Penilaian'>{$aspek_html}</td>
                                <td class='text-center' data-label='Aksi Grup' style='white-space:nowrap;'>
                                    <a href='index.php?view=master_rubrik_kokurikuler&id={$first_id}' class='btn {$rub_cls} btn-xs' title='Buka di Menu Master Rubrik Penilaian'><i class='fa fa-table'></i> {$rub_lbl}</a>";
                            if ($is_manager) {
                                echo " <a href='index.php?view=master_kokurikuler&act=edit&id={$first_id}' class='btn btn-warning btn-xs' title='Edit Grup Kegiatan'><i class='fa fa-edit'></i></a>";
                                if ($group_has_data) {
                                    echo " <button type='button' class='btn btn-default btn-xs' disabled style='opacity:0.65; cursor:not-allowed;' title='Tidak dapat dihapus karena sudah ada data nilai atau kehadiran'><i class='fa fa-lock'></i></button>";
                                } else {
                                    echo " <a href='{$hapus_url}' class='btn btn-danger btn-xs btn-delete' title='{$hapus_title}'><i class='fa fa-trash'></i></a>";
                                }
                            }
                            echo "</td></tr>";
                            $no++;
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php } elseif ($is_manager && ($act == 'tambah' || $act == 'edit')) {
    $is_edit = ($act == 'edit');
    $data = array(
        'id_kokurikuler' => 0,
        'nama_kegiatan' => '',
        'kode_kelas' => '',
        'tingkat' => '',
        'fase' => '',
        'nip_koordinator' => '',
        'tanggal_mulai' => date('Y-m-d'),
        'tanggal_selesai' => date('Y-m-d'),
        'waktu_pelaksanaan' => '',
        'id_tahun_akademik' => $latest_ta_id
    );
    $aspek_existing = array();
    $selected_kelas_koor_map = array(); // kode_kelas => nip_koordinator
    $existing_group_ids = array();

    if ($is_edit) {
        $id_get = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $q_ed = mysql_query("SELECT * FROM rb_kokurikuler WHERE id_kokurikuler = '$id_get' LIMIT 1");
        if (!$q_ed || mysql_num_rows($q_ed) == 0) {
            echo "<div class='alert alert-danger'>Data kokurikuler tidak ditemukan.</div>";
            echo "<a href='index.php?view=master_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
            echo "</div>";
            return;
        }
        $data = mysql_fetch_assoc($q_ed);

        // Ambil seluruh anggota grup yang sama (Semester + Nama Kegiatan + Tingkat + Fase + Tanggal Mulai + Tanggal Selesai)
        $g_ta = mysql_real_escape_string((string)$data['id_tahun_akademik']);
        $g_nm = mysql_real_escape_string(strtolower(trim((string)$data['nama_kegiatan'])));
        $g_tk = mysql_real_escape_string((string)$data['tingkat']);
        $g_fs = mysql_real_escape_string((string)$data['fase']);
        $g_tm = mysql_real_escape_string((string)$data['tanggal_mulai']);
        $g_ts = mysql_real_escape_string((string)$data['tanggal_selesai']);

        $q_grp = mysql_query("SELECT id_kokurikuler, kode_kelas, nip_koordinator FROM rb_kokurikuler
            WHERE id_tahun_akademik = '$g_ta'
              AND LOWER(TRIM(nama_kegiatan)) = '$g_nm'
              AND tingkat = '$g_tk'
              AND fase = '$g_fs'
              AND COALESCE(tanggal_mulai, '') = '$g_tm'
              AND COALESCE(tanggal_selesai, '') = '$g_ts'
            ORDER BY id_kokurikuler ASC");
        if ($q_grp && mysql_num_rows($q_grp) > 0) {
            while ($rg = mysql_fetch_assoc($q_grp)) {
                $existing_group_ids[] = intval($rg['id_kokurikuler']);
                $selected_kelas_koor_map[$rg['kode_kelas']] = $rg['nip_koordinator'];
            }
        } else {
            $existing_group_ids[] = intval($data['id_kokurikuler']);
            $selected_kelas_koor_map[$data['kode_kelas']] = $data['nip_koordinator'];
        }

        $q_ae = mysql_query("SELECT nama_aspek FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_get' ORDER BY urutan ASC, id_aspek ASC");
        if ($q_ae) {
            while ($rae = mysql_fetch_assoc($q_ae)) {
                $aspek_existing[] = $rae['nama_aspek'];
            }
        }
    }
?>
    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border">
            <h3 class="box-title" style="font-weight:bold;">
                <i class="fa fa-<?php echo $is_edit ? 'edit' : 'plus-circle'; ?> text-primary"></i>
                <?php echo $is_edit ? 'Edit Grup Kegiatan Kokurikuler' : 'Tambah Data Kokurikuler'; ?>
            </h3>
            <div class="pull-right">
                <a href="index.php?view=master_kokurikuler" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
            </div>
        </div>
        <form method="POST" action="index.php?view=master_kokurikuler" id="form-kokurikuler">
            <?php if ($is_edit) { ?>
                <input type="hidden" name="id_kokurikuler" value="<?php echo intval($data['id_kokurikuler']); ?>">
                <input type="hidden" name="original_ids" value="<?php echo htmlspecialchars(implode(',', $existing_group_ids)); ?>">
            <?php } ?>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Kegiatan Kokurikuler <span class="text-danger">*</span></label>
                            <input type="text" name="nama_kegiatan" class="form-control" value="<?php echo htmlspecialchars($data['nama_kegiatan']); ?>" placeholder="Contoh: Projek Penguatan Profil Pelajar Pancasila (P5)" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Semester / Tahun Akademik <span class="text-danger">*</span></label>
                            <select name="id_tahun_akademik" id="select-ta-koku" placeholder="Pilih semester..." required>
                                <?php foreach ($list_ta as $ta) {
                                    $sel = ($data['id_tahun_akademik'] == $ta['id_tahun_akademik']) ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                                } ?>
                            </select>
                        </div>
                    </div>
                </div>

                <?php
                // Pre-fetch daftar kelas dan guru (id_jenis_ptk = 2 & aktif)
                $all_kelas_list = array();
                $q_kls = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
                if ($q_kls) {
                    while ($kl = mysql_fetch_assoc($q_kls)) {
                        $all_kelas_list[] = $kl;
                    }
                }
                $all_guru_list = array();
                $q_gr = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' ORDER BY nama_guru ASC");
                if ($q_gr) {
                    while ($gr = mysql_fetch_assoc($q_gr)) {
                        $all_guru_list[] = $gr;
                    }
                }
                ?>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Tingkat <span class="text-danger">*</span></label>
                            <select name="tingkat" id="select-tingkat-koku" placeholder="Pilih tingkat..." required>
                                <option value="">-- Pilih Tingkat --</option>
                                <option value="X" <?php echo ($data['tingkat'] == 'X') ? 'selected' : ''; ?>>X (Sepuluh)</option>
                                <option value="XI" <?php echo ($data['tingkat'] == 'XI') ? 'selected' : ''; ?>>XI (Sebelas)</option>
                                <option value="XII" <?php echo ($data['tingkat'] == 'XII') ? 'selected' : ''; ?>>XII (Dua Belas)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fase <span class="text-danger">*</span></label>
                            <select name="fase" id="select-fase-koku" placeholder="Pilih fase..." required>
                                <option value="">-- Pilih Fase --</option>
                                <option value="E" <?php echo ($data['fase'] == 'E') ? 'selected' : ''; ?>>Fase E</option>
                                <option value="F" <?php echo ($data['fase'] == 'F') ? 'selected' : ''; ?>>Fase F</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" id="tgl-mulai-koku" class="form-control" value="<?php echo htmlspecialchars(!empty($data['tanggal_mulai']) ? $data['tanggal_mulai'] : date('Y-m-d')); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" id="tgl-selesai-koku" class="form-control" value="<?php echo htmlspecialchars(!empty($data['tanggal_selesai']) ? $data['tanggal_selesai'] : date('Y-m-d')); ?>" required>
                        </div>
                    </div>
                </div>

                <!-- PILIH BANYAK KELAS SEKALIGUS (1 KELAS = 1 KOORDINATOR) -->
                <div class="panel panel-default" style="margin-top:6px; border-radius:6px;">
                    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; background:#f8fafc;">
                        <strong>
                            <i class="fa fa-users text-primary"></i> Kelas &amp; Koordinator (1 Kelas = 1 Koordinator) <span class="text-danger">*</span>
                            <span id="badge-kelas-count" class="label label-default" style="margin-left:6px;">0 kelas dipilih</span>
                        </strong>
                        <div style="display:flex; gap:5px; align-items:center; flex-wrap:wrap;">
                            <button type="button" class="btn btn-default btn-xs btn-pick-tingkat" data-tingkat="X">Pilih Kelas X</button>
                            <button type="button" class="btn btn-default btn-xs btn-pick-tingkat" data-tingkat="XI">Pilih Kelas XI</button>
                            <button type="button" class="btn btn-default btn-xs btn-pick-tingkat" data-tingkat="XII">Pilih Kelas XII</button>
                            <button type="button" id="btn-batal-semua-kelas" class="btn btn-default btn-xs">Batal Semua</button>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div style="margin-bottom:10px;">
                            <input type="text" id="search-kelas-koku" class="form-control input-sm" placeholder="Cari nama kelas...">
                        </div>
                        <div id="table-kelas-koor-wrap" class="koku-mobile-cards" style="max-height:360px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:4px;">
                            <table class="table table-condensed table-hover koku-card-table" style="margin-bottom:0;">
                                <thead style="position:sticky; top:0; background:#f1f3f5; z-index:2;">
                                    <tr>
                                        <th width="42" class="text-center">Pilih</th>
                                        <th width="190">Kelas</th>
                                        <th width="80" class="text-center">Tingkat</th>
                                        <th>Koordinator (Guru)</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-kelas-koor">
                                    <?php foreach ($all_kelas_list as $kl) {
                                        $kk = $kl['kode_kelas'];
                                        $nm = $kl['nama_kelas'];
                                        $up = strtoupper(trim($nm));
                                        $t_guess = '';
                                        if (strpos($up, 'XII') === 0 || strpos($up, '12') === 0) $t_guess = 'XII';
                                        elseif (strpos($up, 'XI') === 0 || strpos($up, '11') === 0) $t_guess = 'XI';
                                        elseif (strpos($up, 'X') === 0 || strpos($up, '10') === 0) $t_guess = 'X';
                                        $is_kls_checked = isset($selected_kelas_koor_map[$kk]);
                                        $cur_koor_nip = $is_kls_checked ? $selected_kelas_koor_map[$kk] : '';
                                    ?>
                                    <tr class="kelas-koor-row" data-tingkat="<?php echo htmlspecialchars($t_guess); ?>" data-nama="<?php echo htmlspecialchars($nm); ?>" data-search="<?php echo htmlspecialchars(strtolower($nm . ' ' . $kk)); ?>" style="<?php echo $is_kls_checked ? 'background:#e8f5e9;' : ''; ?>">
                                        <td class="text-center" data-label="Pilih" style="vertical-align:middle;">
                                            <input type="checkbox" name="kode_kelas_multi[]" class="chk-kelas-multi" value="<?php echo htmlspecialchars($kk); ?>" <?php echo $is_kls_checked ? 'checked' : ''; ?>>
                                        </td>
                                        <td data-label="Kelas" style="vertical-align:middle;">
                                            <label style="margin:0; cursor:pointer; font-weight:bold; color:#2c3e50;" onclick="var c=this.closest('tr').querySelector('.chk-kelas-multi'); if(c){ c.checked=!c.checked; c.dispatchEvent(new Event('change', {bubbles:true})); }">
                                                <?php echo htmlspecialchars($nm); ?>
                                            </label>
                                        </td>
                                        <td class="text-center" data-label="Tingkat" style="vertical-align:middle;">
                                            <?php if ($t_guess !== '') { ?><span class="label label-info"><?php echo htmlspecialchars($t_guess); ?></span><?php } else { ?>-<?php } ?>
                                        </td>
                                        <td data-label="Koordinator (Guru)" style="vertical-align:middle;">
                                            <select name="nip_koordinator_map[<?php echo htmlspecialchars($kk); ?>]" class="form-control input-sm sel-koor-multi" <?php echo $is_kls_checked ? 'required' : 'disabled'; ?>>
                                                <option value="">-- Pilih Koordinator untuk <?php echo htmlspecialchars($nm); ?> --</option>
                                                <?php foreach ($all_guru_list as $gr) {
                                                    $sel_g = ($cur_koor_nip === $gr['nip']) ? 'selected' : '';
                                                ?>
                                                    <option value="<?php echo htmlspecialchars($gr['nip']); ?>" <?php echo $sel_g; ?>><?php echo htmlspecialchars($gr['nama_guru']); ?> (<?php echo htmlspecialchars($gr['nip']); ?>)</option>
                                                <?php } ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted" style="display:block; margin-top:8px;"><i class="fa fa-info-circle"></i> Centang satu atau beberapa kelas sekaligus, lalu tentukan <strong>1 guru koordinator</strong> untuk masing-masing kelas yang dicentang. <?php if ($is_edit) { ?>Saat menyimpan perubahan, nilai &amp; absensi kelas yang tetap dicentang <strong>tidak akan hilang</strong>.<?php } ?></small>
                    </div>
                </div>

                <!-- ASPEK PENILAIAN (PILIH LANGSUNG DARI MASTER RUBRIK) -->
                <?php
                $master_rubrik_list = array();
                $q_mrl = mysql_query("SELECT * FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0 ORDER BY urutan ASC, id_rubrik ASC");
                if ($q_mrl) {
                    while ($rml = mysql_fetch_assoc($q_mrl)) {
                        $master_rubrik_list[] = $rml;
                    }
                }
                $aspek_existing_lower = array();
                $aspek_custom_existing = array();
                $master_aspek_lower = array();
                foreach ($master_rubrik_list as $mrl_row) {
                    $master_aspek_lower[] = strtolower(trim($mrl_row['aspek_yang_dinilai']));
                }
                foreach ($aspek_existing as $ae_val) {
                    $ae_trim = trim($ae_val);
                    if ($ae_trim === '') continue;
                    $ae_low = strtolower($ae_trim);
                    $aspek_existing_lower[] = $ae_low;
                    if (!in_array($ae_low, $master_aspek_lower)) {
                        $aspek_custom_existing[] = $ae_trim;
                    }
                }
                ?>
                <div class="panel panel-default" style="margin-top:10px; border-radius:6px;">
                    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; background:#f8fafc;">
                        <strong><i class="fa fa-check-square-o text-primary"></i> Aspek Penilaian (Pilih dari Master Rubrik) <span class="text-danger">*</span></strong>
                        <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                            <?php if (!empty($master_rubrik_list)) { ?>
                            <button type="button" id="btn-pilih-semua-rubrik" class="btn btn-default btn-xs"><i class="fa fa-check-square-o"></i> Pilih Semua</button>
                            <button type="button" id="btn-batal-semua-rubrik" class="btn btn-default btn-xs"><i class="fa fa-square-o"></i> Batal</button>
                            <?php } ?>
                            <a href="index.php?view=master_rubrik_kokurikuler" class="btn btn-info btn-xs" target="_blank"><i class="fa fa-external-link"></i> Kelola Master Rubrik</a>
                        </div>
                    </div>
                    <div class="panel-body">
                        <?php if (empty($master_rubrik_list)) { ?>
                            <div class="alert alert-warning" style="margin-bottom:0;">
                                <i class="fa fa-exclamation-triangle"></i> Bank <strong>Master Rubrik Penilaian</strong> masih kosong.
                                <a href="index.php?view=master_rubrik_kokurikuler" class="alert-link">Klik di sini untuk mengisi / mengimpor Master Rubrik terlebih dahulu</a>.
                            </div>
                        <?php } else { ?>
                            <div style="margin-bottom:10px;">
                                <input type="text" id="search-rubrik-koku" class="form-control input-sm" placeholder="Cari dimensi atau aspek penilaian...">
                            </div>
                            <div id="grid-rubrik-pilih" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap:8px; max-height:300px; overflow-y:auto; padding:4px;">
                                <?php foreach ($master_rubrik_list as $mrl) {
                                    $asp_txt = trim($mrl['aspek_yang_dinilai']);
                                    if ($asp_txt === '') continue;
                                    $dim_txt = trim($mrl['dimensi_profil_lulusan']);
                                    $checked = in_array(strtolower($asp_txt), $aspek_existing_lower) ? 'checked' : '';
                                    $active_bg = $checked ? 'background:#e8f5e9; border-color:#4caf50;' : 'background:#fff; border-color:#d7dee8;';
                                    $search_key = htmlspecialchars(strtolower($dim_txt . ' ' . $asp_txt));
                                ?>
                                <label class="rubrik-pick-card" data-search="<?php echo $search_key; ?>" style="display:flex; align-items:flex-start; gap:8px; margin:0; padding:9px 11px; border:1px solid #d7dee8; border-radius:6px; cursor:pointer; font-weight:normal; <?php echo $active_bg; ?>">
                                    <input type="checkbox" name="aspek_penilaian[]" class="chk-rubrik-pick" value="<?php echo htmlspecialchars($asp_txt); ?>" <?php echo $checked; ?> style="margin-top:3px;">
                                    <span style="line-height:1.35;">
                                        <?php if ($dim_txt !== '') { ?>
                                            <span class="label label-primary" style="font-size:10px; display:inline-block; margin-bottom:3px;"><?php echo htmlspecialchars($dim_txt); ?></span><br>
                                        <?php } ?>
                                        <strong style="color:#2c3e50; font-size:12px;"><?php echo htmlspecialchars($asp_txt); ?></strong>
                                    </span>
                                </label>
                                <?php } ?>
                            </div>
                            <small class="text-muted" style="display:block; margin-top:8px;"><i class="fa fa-info-circle"></i> Tinggal klik aspek dari <strong>Master Rubrik Penilaian</strong> di atas untuk memilih.</small>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <div class="box-footer">
                <a href="index.php?view=master_kokurikuler" class="btn btn-default">Batal</a>
                <button type="submit" name="<?php echo $is_edit ? 'update_kokurikuler' : 'simpan_kokurikuler'; ?>" class="btn btn-primary pull-right">
                    <i class="fa fa-save"></i> <?php echo $is_edit ? 'Simpan Perubahan' : 'Simpan Data Kokurikuler'; ?>
                </button>
            </div>
        </form>
    </div>

    <script type="text/javascript">
    (function() {
        var elTa = document.getElementById('select-ta-koku');
        var elKelas = document.getElementById('select-kelas-koku');
        var elTingkat = document.getElementById('select-tingkat-koku');
        var elFase = document.getElementById('select-fase-koku');
        var elKoor = document.getElementById('select-koor-koku');

        var tsTingkat = null;
        var tsFase = null;

        if (typeof TomSelect !== 'undefined') {
            if (elTa) {
                new TomSelect(elTa, {
                    create: false,
                    placeholder: 'Pilih semester...'
                });
            }
            if (elTingkat) {
                tsTingkat = new TomSelect(elTingkat, {
                    create: false,
                    allowEmptyOption: true,
                    placeholder: 'Pilih tingkat...'
                });
            }
            if (elFase) {
                tsFase = new TomSelect(elFase, {
                    create: false,
                    allowEmptyOption: true,
                    placeholder: 'Pilih fase...'
                });
            }
            if (elKoor) {
                new TomSelect(elKoor, {
                    create: false,
                    sortField: { field: 'text', direction: 'asc' },
                    placeholder: 'Cari nama atau NIP guru...'
                });
            }
        }

        function setTingkatValue(val) {
            if (tsTingkat) tsTingkat.setValue(val, true);
            else if (elTingkat) elTingkat.value = val;
        }
        function setFaseValue(val) {
            if (tsFase) tsFase.setValue(val, true);
            else if (elFase) elFase.value = val;
        }

        function autoSetTingkatFase(namaKelas) {
            if (!namaKelas) return;
            var up = String(namaKelas).trim().toUpperCase();
            if (up.indexOf('XII') === 0 || up.indexOf('12') === 0) {
                setTingkatValue('XII');
                setFaseValue('F');
            } else if (up.indexOf('XI') === 0 || up.indexOf('11') === 0) {
                setTingkatValue('XI');
                setFaseValue('F');
            } else if (up.indexOf('X') === 0 || up.indexOf('10') === 0) {
                setTingkatValue('X');
                setFaseValue('E');
            }
        }

        if (tsTingkat) {
            tsTingkat.on('change', function(val) {
                if (val === 'X') setFaseValue('E');
                else if (val === 'XI' || val === 'XII') setFaseValue('F');
            });
        } else if (elTingkat) {
            elTingkat.addEventListener('change', function() {
                if (this.value === 'X') setFaseValue('E');
                else if (this.value === 'XI' || this.value === 'XII') setFaseValue('F');
            });
        }

        if (elKelas && typeof TomSelect !== 'undefined') {
            var tsKelas = new TomSelect(elKelas, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                placeholder: 'Cari atau pilih kelas...'
            });
            tsKelas.on('change', function(val) {
                if (val && tsKelas.options[val]) {
                    autoSetTingkatFase(tsKelas.options[val].text);
                }
            });
        }

        // Interaksi pilih banyak kelas sekaligus (1 kelas = 1 koordinator) pada mode tambah
        var tbodyKelas = document.getElementById('tbody-kelas-koor');
        var searchKelas = document.getElementById('search-kelas-koku');
        var badgeKelasCount = document.getElementById('badge-kelas-count');
        var btnBatalKelas = document.getElementById('btn-batal-semua-kelas');
        var btnsPickTingkat = document.querySelectorAll('.btn-pick-tingkat');
        var formKoku = document.getElementById('form-kokurikuler');

        function syncKelasRow(chk) {
            var row = chk.closest('.kelas-koor-row');
            if (!row) return;
            var sel = row.querySelector('.sel-koor-multi');
            if (chk.checked) {
                row.style.background = '#e8f5e9';
                if (sel) {
                    sel.disabled = false;
                    sel.required = true;
                }
                if (sel && sel.tomselect) {
                    sel.tomselect.enable();
                } else if (sel && typeof TomSelect !== 'undefined') {
                    new TomSelect(sel, {
                        create: false,
                        allowEmptyOption: true,
                        dropdownParent: 'body',
                        sortField: { field: 'text', direction: 'asc' },
                        placeholder: 'Cari nama atau NIP guru...'
                    });
                }
                var curT = tsTingkat ? tsTingkat.getValue() : (elTingkat ? elTingkat.value : '');
                if (!curT && row.getAttribute('data-nama')) {
                    autoSetTingkatFase(row.getAttribute('data-nama'));
                }
            } else {
                row.style.background = '';
                if (sel && sel.tomselect) {
                    sel.tomselect.disable();
                }
                if (sel) {
                    sel.disabled = true;
                    sel.required = false;
                }
            }
        }

        function updateKelasCount() {
            if (!tbodyKelas || !badgeKelasCount) return;
            var checked = tbodyKelas.querySelectorAll('.chk-kelas-multi:checked').length;
            badgeKelasCount.textContent = checked + ' kelas dipilih';
            badgeKelasCount.className = checked > 0 ? 'label label-success' : 'label label-default';
        }

        if (tbodyKelas) {
            // Inisialisasi baris kelas yang sudah tercentang (mode Edit Grup)
            var preChecked = tbodyKelas.querySelectorAll('.chk-kelas-multi:checked');
            for (var pc = 0; pc < preChecked.length; pc++) {
                syncKelasRow(preChecked[pc]);
            }
            updateKelasCount();

            tbodyKelas.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('chk-kelas-multi')) {
                    syncKelasRow(e.target);
                    updateKelasCount();
                }
            });
        }
        if (searchKelas && tbodyKelas) {
            searchKelas.addEventListener('input', function() {
                var q = String(this.value || '').trim().toLowerCase();
                var rows = tbodyKelas.querySelectorAll('.kelas-koor-row');
                for (var i = 0; i < rows.length; i++) {
                    var txt = rows[i].getAttribute('data-search') || '';
                    rows[i].style.display = (q === '' || txt.indexOf(q) !== -1) ? '' : 'none';
                }
            });
        }
        if (btnsPickTingkat && tbodyKelas) {
            for (var p = 0; p < btnsPickTingkat.length; p++) {
                btnsPickTingkat[p].addEventListener('click', function() {
                    var t = this.getAttribute('data-tingkat');
                    var rows = tbodyKelas.querySelectorAll('.kelas-koor-row');
                    for (var i = 0; i < rows.length; i++) {
                        if (rows[i].getAttribute('data-tingkat') === t) {
                            var chk = rows[i].querySelector('.chk-kelas-multi');
                            if (chk && !chk.checked) {
                                chk.checked = true;
                                syncKelasRow(chk);
                            }
                        }
                    }
                    if (t === 'X') { setTingkatValue('X'); setFaseValue('E'); }
                    else if (t === 'XI') { setTingkatValue('XI'); setFaseValue('F'); }
                    else if (t === 'XII') { setTingkatValue('XII'); setFaseValue('F'); }
                    updateKelasCount();
                });
            }
        }
        if (btnBatalKelas && tbodyKelas) {
            btnBatalKelas.addEventListener('click', function() {
                var chks = tbodyKelas.querySelectorAll('.chk-kelas-multi');
                for (var i = 0; i < chks.length; i++) {
                    if (chks[i].checked) {
                        chks[i].checked = false;
                        syncKelasRow(chks[i]);
                    }
                }
                updateKelasCount();
            });
        }
        if (formKoku && tbodyKelas) {
            formKoku.addEventListener('submit', function(e) {
                var checked = tbodyKelas.querySelectorAll('.chk-kelas-multi:checked');
                if (checked.length === 0) {
                    e.preventDefault();
                    alert('Centang minimal 1 kelas yang mengikuti kegiatan kokurikuler.');
                    return false;
                }
                for (var i = 0; i < checked.length; i++) {
                    var row = checked[i].closest('.kelas-koor-row');
                    var sel = row ? row.querySelector('.sel-koor-multi') : null;
                    if (!sel || !sel.value) {
                        e.preventDefault();
                        alert('Setiap kelas yang dipilih wajib memiliki 1 guru koordinator (Kelas: ' + (row ? row.getAttribute('data-nama') : '') + ').');
                        return false;
                    }
                }
            });
        }

        // Validasi rentang tanggal di sisi klien
        var tglMulai = document.getElementById('tgl-mulai-koku');
        var tglSelesai = document.getElementById('tgl-selesai-koku');
        if (tglMulai && tglSelesai) {
            tglMulai.addEventListener('change', function() {
                if (tglSelesai.value && tglSelesai.value < this.value) {
                    tglSelesai.value = this.value;
                }
                tglSelesai.min = this.value;
            });
        }

        // Interaksi pilih aspek dari Master Rubrik
        var gridRubrik = document.getElementById('grid-rubrik-pilih');
        var searchRubrik = document.getElementById('search-rubrik-koku');
        var btnPilihSemua = document.getElementById('btn-pilih-semua-rubrik');
        var btnBatalSemua = document.getElementById('btn-batal-semua-rubrik');

        function syncCardStyle(chk) {
            var card = chk.closest('.rubrik-pick-card');
            if (!card) return;
            if (chk.checked) {
                card.style.background = '#e8f5e9';
                card.style.borderColor = '#4caf50';
            } else {
                card.style.background = '#fff';
                card.style.borderColor = '#d7dee8';
            }
        }

        if (gridRubrik) {
            gridRubrik.addEventListener('change', function(e) {
                if (e.target && e.target.classList.contains('chk-rubrik-pick')) {
                    syncCardStyle(e.target);
                }
            });
        }
        if (searchRubrik && gridRubrik) {
            searchRubrik.addEventListener('input', function() {
                var q = String(this.value || '').trim().toLowerCase();
                var cards = gridRubrik.querySelectorAll('.rubrik-pick-card');
                for (var i = 0; i < cards.length; i++) {
                    var txt = cards[i].getAttribute('data-search') || '';
                    cards[i].style.display = (q === '' || txt.indexOf(q) !== -1) ? 'flex' : 'none';
                }
            });
        }
        if (btnPilihSemua && gridRubrik) {
            btnPilihSemua.addEventListener('click', function() {
                var cards = gridRubrik.querySelectorAll('.rubrik-pick-card');
                for (var i = 0; i < cards.length; i++) {
                    if (cards[i].style.display === 'none') continue;
                    var chk = cards[i].querySelector('.chk-rubrik-pick');
                    if (chk) { chk.checked = true; syncCardStyle(chk); }
                }
            });
        }
        if (btnBatalSemua && gridRubrik) {
            btnBatalSemua.addEventListener('click', function() {
                var chks = gridRubrik.querySelectorAll('.chk-rubrik-pick');
                for (var i = 0; i < chks.length; i++) {
                    chks[i].checked = false;
                    syncCardStyle(chks[i]);
                }
            });
        }
    })();
    </script>
<?php } ?>
</div>
