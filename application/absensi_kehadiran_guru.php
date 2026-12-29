<?php
// Modul Khusus Absensi Kehadiran Guru (Geolocation + Validasi Jam Masuk + Rekap + Riwayat)
$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';

$is_admin = ($sess_level == 'superuser' || $sess_level == 'admin');
$is_kurikulum = (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true);
$is_kepala = ($sess_level == 'kepala');
$is_mutu = (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true);
$is_kesiswaan = (isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true);
$is_bk = (isset($_SESSION['is_bk']) && $_SESSION['is_bk'] == true);
$can_recap = ($is_admin || $is_kurikulum || $is_kepala || $is_mutu);
$is_guru = ($sess_level == 'guru');
// Fitur Absensi & Tidak Masuk hanya untuk Guru Mapel (termasuk Wali Kelas / Guru Piket / Pembina Ekskul)
$is_guru_mapel = ($is_guru && !$is_kurikulum && !$is_mutu && !$is_kesiswaan && !$is_bk);

if (!$is_guru_mapel && !$can_recap) {
    echo "<div class='col-xs-12'><div class='alert alert-danger' style='border-radius:8px;'><i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Halaman ini hanya dapat diakses oleh Guru Mapel atau pihak yang berwenang merekap kehadiran.</div></div>";
    return;
}

// Ambil identitas & konfigurasi lokasi/jam masuk dari Dashboard Utama (rb_identitas_sekolah)
$q_iden = mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1");
$iden = ($q_iden && mysql_num_rows($q_iden) > 0) ? mysql_fetch_assoc($q_iden) : array();

$sekolah_nama = !empty($iden['nama_sekolah']) ? $iden['nama_sekolah'] : 'Sekolah';
$sekolah_lat = isset($iden['latitude']) ? trim($iden['latitude']) : '';
$sekolah_lng = isset($iden['longitude']) ? trim($iden['longitude']) : '';
$sekolah_radius = isset($iden['radius']) && intval($iden['radius']) > 0 ? intval($iden['radius']) : 100;
$batas_jam_masuk = !empty($iden['jam_masuk']) ? $iden['jam_masuk'] : '07:00:00';
$batas_jam_short = substr($batas_jam_masuk, 0, 5);
$lokasi_terdaftar = ($sekolah_lat !== '' && $sekolah_lng !== '');

// Ambil data guru saat ini
$current_nip = $sess_id;
$current_nama = isset($nama) ? $nama : $sess_id;
$sess_id_esc = mysql_real_escape_string($sess_id);
$q_gcur = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE nip = '$sess_id_esc' LIMIT 1");
if ($q_gcur && mysql_num_rows($q_gcur) > 0) {
    $d_gcur = mysql_fetch_assoc($q_gcur);
    $current_nip = $d_gcur['nip'];
    $current_nama = $d_gcur['nama_guru'];
} elseif ($is_admin || $is_kepala) {
    $q_ucur = mysql_query("SELECT username, nama_lengkap FROM rb_users WHERE id_user = '$sess_id_esc' LIMIT 1");
    if ($q_ucur && mysql_num_rows($q_ucur) > 0) {
        $d_ucur = mysql_fetch_assoc($q_ucur);
        $current_nip = $d_ucur['username'];
        $current_nama = $d_ucur['nama_lengkap'];
    }
}

$today = date('Y-m-d');
$nip_cur_esc = mysql_real_escape_string($current_nip);

// Ambil daftar tahun akademik
$list_ta = array();
$active_ta_nama = date('Y');
$latest_ta_nama = '';
$q_ta_all = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($q_ta_all) {
    $first = true;
    while ($row_ta = mysql_fetch_assoc($q_ta_all)) {
        $list_ta[] = $row_ta;
        if ($first) {
            $active_ta_nama = $row_ta['nama_tahun'];
            $latest_ta_nama = $row_ta['nama_tahun'];
            $first = false;
        }
        if (isset($row_ta['aktif']) && ($row_ta['aktif'] == 'Ya' || $row_ta['aktif'] == 'Y')) {
            $active_ta_nama = $row_ta['nama_tahun'];
        }
    }
}

// Helper status tepat waktu / terlambat / sakit / izin
if (!function_exists('absen_status_badge')) {
    function absen_status_badge($tanggal, $jam_masuk, $batas_jam, $kode_kehadiran = 'H') {
        if ($kode_kehadiran == 'S') {
            return "<span class='label label-info'><i class='fa fa-medkit'></i> Sakit</span>";
        }
        if ($kode_kehadiran == 'I') {
            return "<span class='label label-warning'><i class='fa fa-file-text-o'></i> Izin</span>";
        }
        $ts_masuk = strtotime($tanggal . ' ' . $jam_masuk);
        $ts_batas = strtotime($tanggal . ' ' . $batas_jam);
        if ($ts_masuk <= $ts_batas) {
            return "<span class='label label-success'><i class='fa fa-check'></i> Tepat Waktu</span>";
        }
        $menit = floor(($ts_masuk - $ts_batas) / 60);
        return "<span class='label label-danger'><i class='fa fa-clock-o'></i> Terlambat (" . $menit . " mnt)</span>";
    }
}

// Handle POST pengajuan Tidak Masuk (Sakit / Izin) - hanya untuk Guru Mapel
if (isset($_POST['simpan_tidak_masuk'])) {
    if (!$is_guru_mapel) {
        show_sweetalert_error('Akses Ditolak!', 'Fitur pengajuan tidak masuk hanya tersedia untuk Guru Mapel.');
    }
    $kode_tm = isset($_POST['kode_kehadiran']) ? trim($_POST['kode_kehadiran']) : '';
    $tgl_tm = isset($_POST['tanggal_tidak_masuk']) ? trim($_POST['tanggal_tidak_masuk']) : $today;
    $ket_tm = isset($_POST['keterangan_tidak_masuk']) ? trim($_POST['keterangan_tidak_masuk']) : '';

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_tm)) {
        $tgl_tm = $today;
    }

    if ($kode_tm !== 'S' && $kode_tm !== 'I') {
        show_sweetalert_error('Validasi Gagal!', 'Pilih status ketidakhadiran: Sakit atau Izin.');
    }

    if ($ket_tm === '') {
        $pesan_ket = ($kode_tm == 'S') ? 'Keterangan sakit wajib diisi.' : 'Keterangan alasan izin wajib diisi.';
        show_sweetalert_error('Validasi Gagal!', $pesan_ket);
    }

    $tgl_tm_esc = mysql_real_escape_string($tgl_tm);
    $q_dup = mysql_query("SELECT id, kode_kehadiran FROM absensi_kehadiran_guru WHERE nip = '$nip_cur_esc' AND tanggal = '$tgl_tm_esc' LIMIT 1");
    if ($q_dup && mysql_num_rows($q_dup) > 0) {
        $d_dup = mysql_fetch_assoc($q_dup);
        $lbl_dup = ($d_dup['kode_kehadiran'] == 'S') ? 'Sakit' : (($d_dup['kode_kehadiran'] == 'I') ? 'Izin' : 'Hadir');
        show_sweetalert_error('Sudah Tercatat!', 'Anda sudah memiliki data absensi (' . $lbl_dup . ') pada tanggal ' . tgl_indo($tgl_tm) . '.');
    }

    $lampiran_name = '';
    $has_file = (isset($_FILES['lampiran_surat']) && !empty($_FILES['lampiran_surat']['name']) && $_FILES['lampiran_surat']['error'] === UPLOAD_ERR_OK);

    if ($kode_tm == 'S' && !$has_file) {
        show_sweetalert_error('Surat Dokter Wajib!', 'Untuk status Sakit, Anda wajib melampirkan surat sakit dari dokter (JPG/PNG/GIF/PDF).');
    }

    if ($has_file) {
        $tmp_name = $_FILES['lampiran_surat']['tmp_name'];
        $orig_name = $_FILES['lampiran_surat']['name'];
        $file_size = $_FILES['lampiran_surat']['size'];

        if (function_exists('is_video_or_audio_file') && is_video_or_audio_file($orig_name, $tmp_name)) {
            show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan.');
        }

        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
        if (!in_array($ext, $allowed_ext)) {
            show_sweetalert_error('Format Tidak Diizinkan!', 'Lampiran harus berupa file JPG, JPEG, PNG, GIF, atau PDF.');
        }
        if ($file_size > 2 * 1024 * 1024) {
            show_sweetalert_error('Ukuran Terlalu Besar!', 'Ukuran file lampiran maksimal 2 MB.');
        }

        $upload_dir = dirname(__DIR__) . '/bukti_tidak_hadir/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }
        $safe_nip = preg_replace('/[^a-zA-Z0-9_-]/', '', $current_nip);
        $lampiran_name = 'surat_' . $safe_nip . '_' . date('YmdHis') . '_' . rand(100, 999) . '.' . $ext;
        if (!move_uploaded_file($tmp_name, $upload_dir . $lampiran_name)) {
            show_sweetalert_error('Upload Gagal!', 'Gagal mengunggah file lampiran surat sakit.');
        }
    }

    $nama_cur_esc = mysql_real_escape_string($current_nama);
    $ta_cur_esc = mysql_real_escape_string($active_ta_nama);
    $ket_esc = mysql_real_escape_string($ket_tm);
    $lamp_esc = mysql_real_escape_string($lampiran_name);
    $now_dt = date('Y-m-d H:i:s');

    $ins_tm = mysql_query("INSERT INTO absensi_kehadiran_guru
        (nip, nama_guru, tahun_akademik, tanggal, lokasi, jam_masuk, kode_kehadiran, keterangan, lampiran, created_At, updated_At)
        VALUES ('$nip_cur_esc', '$nama_cur_esc', '$ta_cur_esc', '$tgl_tm_esc', '-', '00:00:00', '$kode_tm', '$ket_esc', '$lamp_esc', '$now_dt', '$now_dt')");

    if (!$ins_tm) {
        show_sweetalert_error('Gagal Simpan!', 'MySQL Error: ' . mysql_error());
    } else {
        $lbl_sukses = ($kode_tm == 'S') ? 'Sakit' : 'Izin';
        show_sweetalert_success('Berhasil!', 'Pengajuan tidak masuk (' . $lbl_sukses . ') tanggal ' . tgl_indo($tgl_tm) . ' berhasil disimpan.', 'index.php?view=absensi_kehadiran_guru&tab=tidak_masuk');
    }
}

// Tentukan tab aktif berdasarkan role
$allowed_tabs = array();
if ($is_guru_mapel) {
    $allowed_tabs[] = 'absensi';
    $allowed_tabs[] = 'tidak_masuk';
}
if ($can_recap) {
    $allowed_tabs[] = 'rekap';
}
$default_tab = $is_guru_mapel ? 'absensi' : 'rekap';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : $default_tab;
if (!in_array($active_tab, $allowed_tabs)) {
    $active_tab = $default_tab;
}

// Filter values untuk rekap & riwayat (default: semester paling terbaru)
$filter_ta = isset($_GET['tahun_akademik']) ? trim($_GET['tahun_akademik']) : $latest_ta_nama;
$filter_nip = isset($_GET['nip']) ? trim($_GET['nip']) : '';
$filter_mode = isset($_GET['mode']) ? trim($_GET['mode']) : 'harian';

// Export CSV untuk pihak berwenang
if (isset($_GET['export']) && $_GET['export'] == 'csv' && $can_recap) {
    $where_exp = array("1=1");
    if ($filter_ta !== '') {
        $where_exp[] = "tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
    }
    if ($filter_nip !== '') {
        $where_exp[] = "nip = '" . mysql_real_escape_string($filter_nip) . "'";
    }
    $sql_exp = "SELECT * FROM absensi_kehadiran_guru WHERE " . implode(' AND ', $where_exp) . " ORDER BY tanggal DESC, jam_masuk ASC";
    $q_exp = mysql_query($sql_exp);

    if (ob_get_length()) {
        @ob_clean();
    }
    $filename = 'rekap_absensi_kehadiran_guru_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array('No', 'NIP', 'Nama Guru', 'Tahun Akademik', 'Tanggal', 'Kode Kehadiran', 'Jam Masuk', 'Batas Jam Masuk', 'Status', 'Keterangan', 'Lampiran', 'Lokasi (Lat,Long)'));
    $no_e = 1;
    if ($q_exp) {
        while ($re = mysql_fetch_assoc($q_exp)) {
            $kode_e = !empty($re['kode_kehadiran']) ? $re['kode_kehadiran'] : 'H';
            if ($kode_e == 'S') {
                $st = 'Sakit';
            } elseif ($kode_e == 'I') {
                $st = 'Izin';
            } else {
                $ts_m = strtotime($re['tanggal'] . ' ' . $re['jam_masuk']);
                $ts_b = strtotime($re['tanggal'] . ' ' . $batas_jam_masuk);
                $st = ($ts_m <= $ts_b) ? 'Tepat Waktu' : 'Terlambat (' . floor(($ts_m - $ts_b) / 60) . ' menit)';
            }
            fputcsv($out, array(
                $no_e++,
                "'" . $re['nip'],
                $re['nama_guru'],
                $re['tahun_akademik'],
                $re['tanggal'],
                $kode_e,
                ($kode_e == 'H' ? $re['jam_masuk'] : '-'),
                $batas_jam_masuk,
                $st,
                isset($re['keterangan']) ? $re['keterangan'] : '',
                isset($re['lampiran']) ? $re['lampiran'] : '',
                $re['lokasi']
            ));
        }
    }
    fclose($out);
    exit;
}

// Cek apakah user hari ini sudah absen
$today_record = null;
$q_today = mysql_query("SELECT * FROM absensi_kehadiran_guru WHERE nip = '$nip_cur_esc' AND tanggal = '$today' LIMIT 1");
if ($q_today && mysql_num_rows($q_today) > 0) {
    $today_record = mysql_fetch_assoc($q_today);
}
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
.ts-wrapper.filter-guru-ts {
    min-width: 240px;
    max-width: 300px;
}
.ts-wrapper.filter-guru-ts .ts-control {
    min-height: 30px;
    padding: 4px 8px;
    font-size: 12px;
    border-radius: 3px;
    border-color: #d2d6de;
    box-shadow: none;
}
.absen-hero {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}
.absen-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.absen-hero p {
    margin: 0;
    opacity: 0.9;
    font-size: 13px;
}
.clock-card {
    background: rgba(255,255,255,0.16);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 10px;
    padding: 10px 18px;
    text-align: center;
    min-width: 170px;
}
.clock-card .clock-time {
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 1px;
    color: #ffd700;
    line-height: 1.1;
}
.clock-card .clock-sub {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.95;
    margin-top: 3px;
}
.stat-mini-card {
    background: #fff;
    border-radius: 8px;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border-left: 4px solid #3c8dbc;
    margin-bottom: 15px;
}
.stat-mini-card.success { border-left-color: #00a65a; }
.stat-mini-card.danger { border-left-color: #dd4b39; }
.stat-mini-card.warning { border-left-color: #f39c12; }
.stat-mini-card .stat-num {
    font-size: 26px;
    font-weight: 700;
    color: #333;
    line-height: 1.1;
}
.stat-mini-card .stat-lbl {
    font-size: 12px;
    color: #777;
    margin-top: 4px;
}
.nav-tabs-custom > .nav-tabs > li.active {
    border-top-color: #1e3c72;
}
.info-chip {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: #eef2f7;
    color: #333;
    margin-right: 6px;
    margin-bottom: 6px;
}
</style>

<div class="col-xs-12">
    <div class="absen-hero">
        <div>
            <h3><i class="fa fa-map-marker text-warning"></i> Absensi Kehadiran Guru</h3>
            <p>
                Lokasi Terdaftar: <strong><?php echo htmlspecialchars($sekolah_nama); ?></strong>
                &nbsp;|&nbsp; Radius: <strong><?php echo $sekolah_radius; ?> meter</strong>
                &nbsp;|&nbsp; Batas Jam Masuk: <strong><?php echo htmlspecialchars($batas_jam_short); ?> WIB</strong>
            </p>
        </div>
        <div class="clock-card">
            <div class="clock-time" id="live-clock-wib"><?php echo date('H:i:s'); ?></div>
            <div class="clock-sub"><?php echo tgl_indo($today); ?> &bull; WIB</div>
        </div>
    </div>

    <?php if (!$lokasi_terdaftar) { ?>
    <div class="alert alert-warning" style="border-radius:8px;">
        <i class="fa fa-exclamation-triangle"></i>
        <strong>Perhatian:</strong> Titik koordinat lokasi sekolah belum diatur pada <strong>Data Identitas Sekolah</strong>.
        <?php if ($is_admin) { ?>
            <a href="index.php?view=identitas" class="btn btn-xs btn-primary" style="margin-left:8px;">Atur Lokasi Sekarang</a>
        <?php } else { ?>
            Silakan hubungi Administrator untuk mendaftarkan lokasi sekolah.
        <?php } ?>
    </div>
    <?php } ?>

    <div class="nav-tabs-custom" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <ul class="nav nav-tabs">
            <?php if ($is_guru_mapel) { ?>
            <li class="<?php echo ($active_tab == 'absensi') ? 'active' : ''; ?>">
                <a href="index.php?view=absensi_kehadiran_guru&tab=absensi">
                    <i class="fa fa-check-square-o"></i> Absensi & Riwayat Saya
                </a>
            </li>
            <li class="<?php echo ($active_tab == 'tidak_masuk') ? 'active' : ''; ?>">
                <a href="index.php?view=absensi_kehadiran_guru&tab=tidak_masuk">
                    <i class="fa fa-medkit"></i> Tidak Masuk (Sakit / Izin)
                </a>
            </li>
            <?php } ?>
            <?php if ($can_recap) { ?>
            <li class="<?php echo ($active_tab == 'rekap') ? 'active' : ''; ?>">
                <a href="index.php?view=absensi_kehadiran_guru&tab=rekap">
                    <i class="fa fa-bar-chart"></i> Rekap Kehadiran Guru
                </a>
            </li>
            <?php } ?>
            <?php if ($is_admin) { ?>
            <li class="pull-right" style="padding:6px 12px 0 0;">
                <a href="index.php?view=identitas" class="btn btn-xs btn-default" style="border-radius:4px;">
                    <i class="fa fa-cog"></i> Atur Lokasi & Jam Masuk
                </a>
            </li>
            <?php } ?>
        </ul>

        <div class="tab-content" style="padding:20px;">
            <?php if ($active_tab == 'absensi' && $is_guru_mapel) { ?>
            <!-- TAB 1: ABSENSI SAYA & RIWAYAT -->
            <div class="row">
                <div class="col-md-7">
                    <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px;">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-map text-primary"></i> Validasi Lokasi Absensi</h3>
                            <div class="pull-right">
                                <span id="gps-distance-badge" class="label label-default">Jarak: Belum terdeteksi</span>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="map-absensi-guru" style="height:310px; width:100%; border-radius:6px; border:1px solid #ddd; background:#e5e3df;"></div>
                            <div style="margin-top:10px; font-size:12px; color:#666;">
                                <i class="fa fa-info-circle text-info"></i>
                                <?php if ($lokasi_terdaftar) { ?>
                                    Koordinat sekolah: <code><?php echo htmlspecialchars($sekolah_lat . ',' . $sekolah_lng); ?></code>
                                    (radius <?php echo $sekolah_radius; ?> m).
                                <?php } else { ?>
                                    Koordinat sekolah belum diatur.
                                <?php } ?>
                                <span id="user-coords-text" style="margin-left:8px;"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px;">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-id-card-o text-success"></i> Status Kehadiran Hari Ini</h3>
                        </div>
                        <div class="box-body">
                            <table class="table table-condensed" style="margin-bottom:15px;">
                                <tr><th width="130">NIP</th><td><code><?php echo htmlspecialchars($current_nip); ?></code></td></tr>
                                <tr><th>Nama Guru</th><td><strong><?php echo htmlspecialchars($current_nama); ?></strong></td></tr>
                                <tr><th>Tahun Akademik</th><td><?php echo htmlspecialchars($active_ta_nama); ?></td></tr>
                                <tr><th>Tanggal</th><td><?php echo tgl_indo($today); ?></td></tr>
                                <tr><th>Batas Jam Masuk</th><td><strong><?php echo htmlspecialchars($batas_jam_short); ?> WIB</strong></td></tr>
                                <tr>
                                    <th>Status Hari Ini</th>
                                    <td>
                                        <?php if ($today_record) {
                                            $today_kode = !empty($today_record['kode_kehadiran']) ? $today_record['kode_kehadiran'] : 'H';
                                            echo absen_status_badge($today_record['tanggal'], $today_record['jam_masuk'], $batas_jam_masuk, $today_kode);
                                            if ($today_kode == 'S' || $today_kode == 'I') { ?>
                                                <div style="margin-top:5px; font-size:12px; color:#555;">
                                                    Keterangan: <strong><?php echo htmlspecialchars($today_record['keterangan']); ?></strong>
                                                    <?php if (!empty($today_record['lampiran'])) { ?>
                                                        <br><a href="bukti_tidak_hadir/<?php echo htmlspecialchars($today_record['lampiran']); ?>" target="_blank"><i class="fa fa-paperclip"></i> Lihat Surat Dokter</a>
                                                    <?php } ?>
                                                </div>
                                            <?php } else { ?>
                                                <div style="margin-top:5px; font-size:12px; color:#555;">
                                                    Tercatat pukul: <strong><?php echo htmlspecialchars(substr($today_record['jam_masuk'], 0, 5)); ?> WIB</strong><br>
                                                    Lokasi: <a href="https://www.google.com/maps?q=<?php echo urlencode($today_record['lokasi']); ?>" target="_blank">
                                                        <i class="fa fa-external-link"></i> <?php echo htmlspecialchars($today_record['lokasi']); ?>
                                                    </a>
                                                </div>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <span class="label label-warning"><i class="fa fa-hourglass-half"></i> Belum Absen</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            </table>

                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <button type="button" id="btn-cek-lokasi" class="btn btn-default btn-block" <?php echo !$lokasi_terdaftar ? 'disabled' : ''; ?>>
                                    <i class="fa fa-crosshairs"></i> Cek Lokasi GPS Saya
                                </button>
                                <?php if ($today_record) { ?>
                                    <button type="button" class="btn btn-success btn-block btn-lg" disabled>
                                        <i class="fa fa-check-circle"></i> Anda Sudah Absen Hari Ini
                                    </button>
                                <?php } else { ?>
                                    <button type="button" id="btn-absen-sekarang" class="btn btn-primary btn-block btn-lg" disabled>
                                        <i class="fa fa-spinner fa-spin"></i> <?php echo $lokasi_terdaftar ? 'Mengecek Lokasi GPS...' : 'Lokasi Sekolah Belum Diatur'; ?>
                                    </button>
                                <?php } ?>
                            </div>
                            <p id="absen-status-msg" style="margin-top:10px; font-size:12px; color:#666;"></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Kehadiran Pribadi -->
            <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px; margin-top:10px;">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-history text-info"></i> Riwayat Kehadiran Saya</h3>
                    <form method="GET" class="form-inline pull-right" style="margin:0;">
                        <input type="hidden" name="view" value="absensi_kehadiran_guru">
                        <input type="hidden" name="tab" value="absensi">
                        <select name="tahun_akademik" class="form-control input-sm" onchange="this.form.submit()">
                            <option value="">- Semua Semester -</option>
                            <?php foreach ($list_ta as $ta) {
                                $sel = ($filter_ta == $ta['nama_tahun']) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($ta['nama_tahun']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                            } ?>
                        </select>
                    </form>
                </div>
                <div class="box-body">
                    <div class="table-responsive">
                        <table id="example1" class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr style="background:#f1f3f5;">
                                    <th width="40" class="text-center">No</th>
                                    <th>Tanggal</th>
                                    <th>Tahun Akademik</th>
                                    <th>Jam Masuk</th>
                                    <th>Status</th>
                                    <th>Lokasi (Lat, Long)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $where_my = array("nip = '$nip_cur_esc'");
                                if ($filter_ta !== '') {
                                    $where_my[] = "tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
                                }
                                $q_my = mysql_query("SELECT * FROM absensi_kehadiran_guru WHERE " . implode(' AND ', $where_my) . " ORDER BY tanggal DESC, jam_masuk DESC");
                                $no_my = 1;
                                if ($q_my && mysql_num_rows($q_my) > 0) {
                                    while ($rm = mysql_fetch_assoc($q_my)) {
                                        $rm_kode = !empty($rm['kode_kehadiran']) ? $rm['kode_kehadiran'] : 'H';
                                        $rm_jam = ($rm_kode == 'H') ? '<strong>' . htmlspecialchars(substr($rm['jam_masuk'], 0, 5)) . ' WIB</strong>' : '-';
                                        if ($rm_kode == 'H' && $rm['lokasi'] !== '-' && $rm['lokasi'] !== '') {
                                            $rm_lok = "<a href='https://www.google.com/maps?q=" . urlencode($rm['lokasi']) . "' target='_blank'><i class='fa fa-map-marker text-danger'></i> " . htmlspecialchars($rm['lokasi']) . "</a>";
                                        } else {
                                            $rm_lok = !empty($rm['keterangan']) ? '<small>' . htmlspecialchars($rm['keterangan']) . '</small>' : '-';
                                            if (!empty($rm['lampiran'])) {
                                                $rm_lok .= " <a href='bukti_tidak_hadir/" . htmlspecialchars($rm['lampiran']) . "' target='_blank' class='btn btn-xs btn-default'><i class='fa fa-paperclip'></i> Surat</a>";
                                            }
                                        }
                                        echo "<tr>
                                            <td class='text-center'>{$no_my}</td>
                                            <td>" . tgl_indo($rm['tanggal']) . "</td>
                                            <td>" . htmlspecialchars($rm['tahun_akademik']) . "</td>
                                            <td>{$rm_jam}</td>
                                            <td>" . absen_status_badge($rm['tanggal'], $rm['jam_masuk'], $batas_jam_masuk, $rm_kode) . "</td>
                                            <td>{$rm_lok}</td>
                                        </tr>";
                                        $no_my++;
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php } elseif ($active_tab == 'tidak_masuk' && $is_guru_mapel) { ?>
            <!-- TAB: PENGAJUAN TIDAK MASUK (SAKIT / IZIN) -->
            <div class="row">
                <div class="col-md-5">
                    <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px;">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-edit text-warning"></i> Form Keterangan Tidak Masuk</h3>
                        </div>
                        <div class="box-body">
                            <form method="POST" action="" enctype="multipart/form-data" id="form-tidak-masuk">
                                <div class="form-group">
                                    <label>NIP / Nama Guru</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($current_nip . ' - ' . $current_nama); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>Tanggal Tidak Masuk <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal_tidak_masuk" value="<?php echo htmlspecialchars($today); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Alasan Ketidakhadiran <span class="text-danger">*</span></label>
                                    <select class="form-control" name="kode_kehadiran" id="select-kode-tidak-masuk" required>
                                        <option value="">-- Pilih Status --</option>
                                        <option value="S">Sakit (Wajib Lampirkan Surat Dokter)</option>
                                        <option value="I">Izin (Wajib Isi Keterangan Izin)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label id="label-keterangan-tm">Keterangan <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="keterangan_tidak_masuk" id="input-keterangan-tm" rows="4" placeholder="Tuliskan keterangan sakit atau alasan izin Anda..." required></textarea>
                                </div>
                                <div class="form-group" id="group-lampiran-surat" style="display:none;">
                                    <label>Lampiran Surat Sakit dari Dokter <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control" name="lampiran_surat" id="input-lampiran-surat" accept=".jpg,.jpeg,.png,.gif,.pdf">
                                    <small class="text-muted">Wajib untuk status <strong>Sakit</strong>. Format: JPG, JPEG, PNG, GIF, atau PDF (Maks. 2MB).</small>
                                </div>
                                <button type="submit" name="simpan_tidak_masuk" class="btn btn-primary btn-block">
                                    <i class="fa fa-paper-plane"></i> Kirim Keterangan Tidak Masuk
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px;">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-history text-info"></i> Riwayat Tidak Masuk Saya</h3>
                        </div>
                        <div class="box-body">
                            <div class="table-responsive">
                                <table id="example1" class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr style="background:#f1f3f5;">
                                            <th width="40" class="text-center">No</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                            <th class="text-center">Lampiran</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $q_tm_list = mysql_query("SELECT * FROM absensi_kehadiran_guru WHERE nip = '$nip_cur_esc' AND kode_kehadiran IN ('S','I') ORDER BY tanggal DESC, id DESC");
                                        $no_tm = 1;
                                        if ($q_tm_list && mysql_num_rows($q_tm_list) > 0) {
                                            while ($rtm = mysql_fetch_assoc($q_tm_list)) {
                                                $lamp_html = '-';
                                                if (!empty($rtm['lampiran'])) {
                                                    $lamp_html = "<a href='bukti_tidak_hadir/" . htmlspecialchars($rtm['lampiran']) . "' target='_blank' class='btn btn-xs btn-info'><i class='fa fa-paperclip'></i> Lihat</a>";
                                                }
                                                echo "<tr>
                                                    <td class='text-center'>{$no_tm}</td>
                                                    <td>" . tgl_indo($rtm['tanggal']) . "</td>
                                                    <td>" . absen_status_badge($rtm['tanggal'], $rtm['jam_masuk'], $batas_jam_masuk, $rtm['kode_kehadiran']) . "</td>
                                                    <td>" . nl2br(htmlspecialchars($rtm['keterangan'])) . "</td>
                                                    <td class='text-center'>{$lamp_html}</td>
                                                </tr>";
                                                $no_tm++;
                                            }
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php } elseif ($active_tab == 'rekap' && $can_recap) {
                // TAB 2: REKAP & RIWAYAT SEMUA GURU (Admin / Kurikulum / Kepala / Mutu)
                $where_rekap = array("1=1");
                if ($filter_ta !== '') {
                    $where_rekap[] = "tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
                }
                if ($filter_nip !== '') {
                    $where_rekap[] = "nip = '" . mysql_real_escape_string($filter_nip) . "'";
                }
                $where_sql = implode(' AND ', $where_rekap);

                // Statistik
                $q_tot_guru = mysql_query("SELECT COUNT(*) as jml FROM rb_guru");
                $tot_guru = ($q_tot_guru) ? intval(mysql_fetch_assoc($q_tot_guru)['jml']) : 0;

                $q_rows_stat = mysql_query("SELECT tanggal, jam_masuk, kode_kehadiran FROM absensi_kehadiran_guru WHERE $where_sql");
                $stat_hadir = 0; $stat_tepat = 0; $stat_telat = 0; $stat_sakit = 0; $stat_izin = 0;
                if ($q_rows_stat) {
                    while ($rs = mysql_fetch_assoc($q_rows_stat)) {
                        $rk = !empty($rs['kode_kehadiran']) ? $rs['kode_kehadiran'] : 'H';
                        if ($rk == 'S') {
                            $stat_sakit++;
                        } elseif ($rk == 'I') {
                            $stat_izin++;
                        } else {
                            $stat_hadir++;
                            if (strtotime($rs['tanggal'] . ' ' . $rs['jam_masuk']) <= strtotime($rs['tanggal'] . ' ' . $batas_jam_masuk)) {
                                $stat_tepat++;
                            } else {
                                $stat_telat++;
                            }
                        }
                    }
                }
            ?>

            <div class="row">
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card">
                        <div class="stat-num"><?php echo $tot_guru; ?></div>
                        <div class="stat-lbl"><i class="fa fa-users"></i> Total Guru</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card success">
                        <div class="stat-num"><?php echo $stat_hadir; ?></div>
                        <div class="stat-lbl"><i class="fa fa-check-circle-o"></i> Hadir</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card success">
                        <div class="stat-num"><?php echo $stat_tepat; ?></div>
                        <div class="stat-lbl"><i class="fa fa-smile-o"></i> Tepat Waktu</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card danger">
                        <div class="stat-num"><?php echo $stat_telat; ?></div>
                        <div class="stat-lbl"><i class="fa fa-clock-o"></i> Terlambat</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card">
                        <div class="stat-num"><?php echo $stat_sakit; ?></div>
                        <div class="stat-lbl"><i class="fa fa-medkit"></i> Sakit</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="stat-mini-card warning">
                        <div class="stat-num"><?php echo $stat_izin; ?></div>
                        <div class="stat-lbl"><i class="fa fa-file-text-o"></i> Izin</div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="well well-sm" style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:6px;">
                <form method="GET" action="" class="form-inline" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                    <input type="hidden" name="view" value="absensi_kehadiran_guru">
                    <input type="hidden" name="tab" value="rekap">

                    <select name="mode" class="form-control input-sm">
                        <option value="harian" <?php echo ($filter_mode == 'harian') ? 'selected' : ''; ?>>Detail Riwayat Kehadiran</option>
                        <option value="ringkasan" <?php echo ($filter_mode == 'ringkasan') ? 'selected' : ''; ?>>Ringkasan Per Guru</option>
                    </select>

                    <select name="tahun_akademik" class="form-control input-sm">
                        <option value="">- Semua Semester -</option>
                        <?php foreach ($list_ta as $ta) {
                            $sel = ($filter_ta == $ta['nama_tahun']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($ta['nama_tahun']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                        } ?>
                    </select>

                    <select name="nip" id="filter-nip-select" class="filter-guru-ts" placeholder="Cari nama atau NIP guru...">
                        <option value="">- Semua Guru -</option>
                        <?php
                        $q_all_g = mysql_query("SELECT nip, nama_guru FROM rb_guru ORDER BY nama_guru ASC");
                        if ($q_all_g) {
                            while ($gg = mysql_fetch_assoc($q_all_g)) {
                                $sel_g = ($filter_nip == $gg['nip']) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($gg['nip']) . "' $sel_g>" . htmlspecialchars($gg['nama_guru']) . " (" . htmlspecialchars($gg['nip']) . ")</option>";
                            }
                        }
                        ?>
                    </select>

                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
                    <a href="index.php?view=absensi_kehadiran_guru&tab=rekap" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> Reset</a>
                    <a href="index.php?view=absensi_kehadiran_guru&tab=rekap&export=csv&tahun_akademik=<?php echo urlencode($filter_ta); ?>&nip=<?php echo urlencode($filter_nip); ?>" class="btn btn-success btn-sm" data-no-sweet="true">
                        <i class="fa fa-file-excel-o"></i> Export CSV
                    </a>
                </form>
            </div>

            <?php if ($filter_mode == 'ringkasan') { ?>
                <div class="table-responsive">
                    <table id="example1" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr style="background:#f1f3f5;">
                                <th width="40" class="text-center">No</th>
                                <th>NIP</th>
                                <th>Nama Guru</th>
                                <th class="text-center">Total Hadir</th>
                                <th class="text-center">Tepat Waktu</th>
                                <th class="text-center">Terlambat</th>
                                <th class="text-center">Sakit</th>
                                <th class="text-center">Izin</th>
                                <th class="text-center">% Tepat Waktu</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rekap_per_guru = array();
                            $q_rg = mysql_query("SELECT nip, nama_guru, tanggal, jam_masuk, kode_kehadiran FROM absensi_kehadiran_guru WHERE $where_sql ORDER BY nama_guru ASC");
                            if ($q_rg) {
                                while ($rr = mysql_fetch_assoc($q_rg)) {
                                    $gnip = $rr['nip'];
                                    if (!isset($rekap_per_guru[$gnip])) {
                                        $rekap_per_guru[$gnip] = array(
                                            'nip' => $gnip,
                                            'nama_guru' => $rr['nama_guru'],
                                            'hadir' => 0,
                                            'tepat' => 0,
                                            'telat' => 0,
                                            'sakit' => 0,
                                            'izin' => 0
                                        );
                                    }
                                    $rk_g = !empty($rr['kode_kehadiran']) ? $rr['kode_kehadiran'] : 'H';
                                    if ($rk_g == 'S') {
                                        $rekap_per_guru[$gnip]['sakit']++;
                                    } elseif ($rk_g == 'I') {
                                        $rekap_per_guru[$gnip]['izin']++;
                                    } else {
                                        $rekap_per_guru[$gnip]['hadir']++;
                                        if (strtotime($rr['tanggal'] . ' ' . $rr['jam_masuk']) <= strtotime($rr['tanggal'] . ' ' . $batas_jam_masuk)) {
                                            $rekap_per_guru[$gnip]['tepat']++;
                                        } else {
                                            $rekap_per_guru[$gnip]['telat']++;
                                        }
                                    }
                                }
                            }
                            $no_rg = 1;
                            foreach ($rekap_per_guru as $g) {
                                $persen = $g['hadir'] > 0 ? round(($g['tepat'] / $g['hadir']) * 100, 1) : 0;
                                echo "<tr>
                                    <td class='text-center'>{$no_rg}</td>
                                    <td><code>" . htmlspecialchars($g['nip']) . "</code></td>
                                    <td><strong>" . htmlspecialchars($g['nama_guru']) . "</strong></td>
                                    <td class='text-center'><span class='label label-primary'>{$g['hadir']}</span></td>
                                    <td class='text-center'><span class='label label-success'>{$g['tepat']}</span></td>
                                    <td class='text-center'><span class='label label-danger'>{$g['telat']}</span></td>
                                    <td class='text-center'><span class='label label-info'>{$g['sakit']}</span></td>
                                    <td class='text-center'><span class='label label-warning'>{$g['izin']}</span></td>
                                    <td class='text-center'><strong>{$persen}%</strong></td>
                                    <td class='text-center'>
                                        <a href='index.php?view=absensi_kehadiran_guru&tab=rekap&mode=harian&tahun_akademik=" . urlencode($filter_ta) . "&nip=" . urlencode($g['nip']) . "' class='btn btn-xs btn-info'>
                                            <i class='fa fa-list'></i> Riwayat
                                        </a>
                                    </td>
                                </tr>";
                                $no_rg++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php } else { ?>
                <div class="table-responsive">
                    <table id="example1" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr style="background:#f1f3f5;">
                                <th width="40" class="text-center">No</th>
                                <th>NIP</th>
                                <th>Nama Guru</th>
                                <th>Tahun Akademik</th>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Status</th>
                                <th>Keterangan / Lampiran</th>
                                <th>Lokasi (Lat, Long)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q_det = mysql_query("SELECT * FROM absensi_kehadiran_guru WHERE $where_sql ORDER BY tanggal DESC, jam_masuk ASC");
                            $no_d = 1;
                            if ($q_det) {
                                while ($rd = mysql_fetch_assoc($q_det)) {
                                    $rd_kode = !empty($rd['kode_kehadiran']) ? $rd['kode_kehadiran'] : 'H';
                                    $rd_jam = ($rd_kode == 'H') ? '<strong>' . htmlspecialchars(substr($rd['jam_masuk'], 0, 5)) . ' WIB</strong>' : '-';
                                    $rd_ket = !empty($rd['keterangan']) ? htmlspecialchars($rd['keterangan']) : '-';
                                    if (!empty($rd['lampiran'])) {
                                        $rd_ket .= "<br><a href='bukti_tidak_hadir/" . htmlspecialchars($rd['lampiran']) . "' target='_blank' class='btn btn-xs btn-info' style='margin-top:3px;'><i class='fa fa-paperclip'></i> Surat Dokter</a>";
                                    }
                                    $rd_lok = ($rd['lokasi'] !== '-' && $rd['lokasi'] !== '')
                                        ? "<a href='https://www.google.com/maps?q=" . urlencode($rd['lokasi']) . "' target='_blank'><i class='fa fa-map-marker text-danger'></i> " . htmlspecialchars($rd['lokasi']) . "</a>"
                                        : '-';
                                    echo "<tr>
                                        <td class='text-center'>{$no_d}</td>
                                        <td><code>" . htmlspecialchars($rd['nip']) . "</code></td>
                                        <td><strong>" . htmlspecialchars($rd['nama_guru']) . "</strong></td>
                                        <td>" . htmlspecialchars($rd['tahun_akademik']) . "</td>
                                        <td>" . tgl_indo($rd['tanggal']) . "</td>
                                        <td>{$rd_jam}</td>
                                        <td>" . absen_status_badge($rd['tanggal'], $rd['jam_masuk'], $batas_jam_masuk, $rd_kode) . "</td>
                                        <td>{$rd_ket}</td>
                                        <td>{$rd_lok}</td>
                                    </tr>";
                                    $no_d++;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <?php } ?>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    // Live Clock WIB
    function updateClock() {
        var el = document.getElementById('live-clock-wib');
        if (!el) return;
        var now = new Date();
        try {
            var timeStr = now.toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            }).replace(/\./g, ':');
            el.textContent = timeStr;
        } catch (e) {
            var hh = ('0' + now.getHours()).slice(-2);
            var mm = ('0' + now.getMinutes()).slice(-2);
            var ss = ('0' + now.getSeconds()).slice(-2);
            el.textContent = hh + ':' + mm + ':' + ss;
        }
    }
    setInterval(updateClock, 1000);

    // Inisialisasi Tom Select pada filter pencarian guru
    var filterNipEl = document.getElementById('filter-nip-select');
    if (filterNipEl && typeof TomSelect !== 'undefined') {
        new TomSelect(filterNipEl, {
            create: false,
            allowEmptyOption: true,
            sortField: { field: 'text', direction: 'asc' },
            placeholder: 'Cari nama atau NIP guru...'
        });
    }

    // Toggle lampiran surat dokter pada Tab Tidak Masuk (Sakit / Izin)
    var selKodeTm = document.getElementById('select-kode-tidak-masuk');
    var grpLampiran = document.getElementById('group-lampiran-surat');
    var inpLampiran = document.getElementById('input-lampiran-surat');
    var lblKetTm = document.getElementById('label-keterangan-tm');
    var inpKetTm = document.getElementById('input-keterangan-tm');

    if (selKodeTm && grpLampiran && inpLampiran) {
        function syncTidakMasukFields() {
            if (selKodeTm.value === 'S') {
                grpLampiran.style.display = 'block';
                inpLampiran.required = true;
                if (lblKetTm) lblKetTm.innerHTML = 'Keterangan Sakit <span class="text-danger">*</span>';
                if (inpKetTm) inpKetTm.placeholder = 'Contoh: Demam tinggi, istirahat sesuai anjuran dokter...';
            } else if (selKodeTm.value === 'I') {
                grpLampiran.style.display = 'none';
                inpLampiran.required = false;
                inpLampiran.value = '';
                if (lblKetTm) lblKetTm.innerHTML = 'Alasan Izin <span class="text-danger">*</span>';
                if (inpKetTm) inpKetTm.placeholder = 'Jelaskan alasan mengapa Anda tidak bisa masuk/izin...';
            } else {
                grpLampiran.style.display = 'none';
                inpLampiran.required = false;
                if (lblKetTm) lblKetTm.innerHTML = 'Keterangan <span class="text-danger">*</span>';
                if (inpKetTm) inpKetTm.placeholder = 'Tuliskan keterangan sakit atau alasan izin Anda...';
            }
        }
        selKodeTm.addEventListener('change', syncTidakMasukFields);
        syncTidakMasukFields();
    }

    // Map & Geolocation logic (only when Absensi tab is visible)
    var mapEl = document.getElementById('map-absensi-guru');
    if (!mapEl || typeof L === 'undefined') return;

    var schoolLat = <?php echo json_encode($sekolah_lat !== '' ? floatval($sekolah_lat) : -6.2088); ?>;
    var schoolLng = <?php echo json_encode($sekolah_lng !== '' ? floatval($sekolah_lng) : 106.8456); ?>;
    var schoolRadius = <?php echo intval($sekolah_radius); ?>;
    var lokasiTerdaftar = <?php echo $lokasi_terdaftar ? 'true' : 'false'; ?>;
    var schoolNama = <?php echo json_encode($sekolah_nama); ?>;

    var map = L.map('map-absensi-guru').setView([schoolLat, schoolLng], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    if (lokasiTerdaftar) {
        L.marker([schoolLat, schoolLng]).addTo(map)
            .bindPopup('<b>' + schoolNama + '</b><br>Radius: ' + schoolRadius + ' meter').openPopup();

        L.circle([schoolLat, schoolLng], {
            color: '#1e3c72',
            fillColor: '#00c0ef',
            fillOpacity: 0.22,
            radius: schoolRadius
        }).addTo(map);
    }

    var userMarker = null;

    function calcDistance(lat1, lon1, lat2, lon2) {
        var R = 6371000;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLon = (lon2 - lon1) * Math.PI / 180;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
        var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return Math.round(R * c);
    }

    function updateUserOnMap(lat, lng) {
        if (userMarker) {
            userMarker.setLatLng([lat, lng]);
        } else {
            userMarker = L.circleMarker([lat, lng], {
                color: '#dd4b39',
                fillColor: '#dd4b39',
                fillOpacity: 0.85,
                radius: 8
            }).addTo(map).bindPopup('Lokasi Anda');
        }
        var dist = calcDistance(lat, lng, schoolLat, schoolLng);
        var badge = document.getElementById('gps-distance-badge');
        var coordsTxt = document.getElementById('user-coords-text');
        if (coordsTxt) {
            coordsTxt.innerHTML = '| Posisi Anda: <code>' + lat.toFixed(6) + ',' + lng.toFixed(6) + '</code>';
        }
        if (badge) {
            if (dist <= schoolRadius) {
                badge.className = 'label label-success';
                badge.textContent = 'Jarak: ' + dist + ' m (Dalam Radius)';
            } else {
                badge.className = 'label label-danger';
                badge.textContent = 'Jarak: ' + dist + ' m (Di Luar Radius)';
            }
        }
        var group = L.featureGroup([
            L.marker([schoolLat, schoolLng]),
            L.marker([lat, lng])
        ]);
        map.fitBounds(group.getBounds().pad(0.25));
        return dist;
    }

    function showMsg(title, text, icon) {
        if (typeof Swal !== 'undefined') {
            Swal.fire(title, text, icon);
        } else {
            alert(title + ': ' + text);
        }
    }

    function getLocationAnd(onSuccess, onError) {
        if (!navigator.geolocation) {
            var noGeoMsg = 'Browser Anda tidak mendukung fitur geolokasi GPS.';
            if (typeof onError === 'function') {
                onError(noGeoMsg);
            } else {
                showMsg('GPS Tidak Didukung', noGeoMsg, 'error');
            }
            return;
        }
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                onSuccess(pos.coords.latitude, pos.coords.longitude);
            },
            function(err) {
                var msg = 'Gagal mengambil lokasi GPS. Pastikan izin lokasi aktif dan sinyal GPS tersedia.';
                if (err && err.code === 1) msg = 'Izin akses lokasi GPS ditolak oleh browser.';
                if (err && err.code === 3) msg = 'Waktu deteksi GPS habis. Pastikan sinyal GPS baik lalu coba lagi.';
                if (typeof onError === 'function') {
                    onError(msg);
                } else {
                    showMsg('Akses Lokasi Gagal', msg, 'warning');
                }
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    var btnCek = document.getElementById('btn-cek-lokasi');
    var btnAbsen = document.getElementById('btn-absen-sekarang');
    var statusEl = document.getElementById('absen-status-msg');
    var origCekHtml = btnCek ? btnCek.innerHTML : '<i class="fa fa-crosshairs"></i> Cek Lokasi GPS Saya';

    function setAbsenButtonState(state, dist) {
        if (!btnAbsen) return;
        if (state === 'checking') {
            btnAbsen.disabled = true;
            btnAbsen.className = 'btn btn-primary btn-block btn-lg';
            btnAbsen.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Mengecek Lokasi GPS...';
        } else if (state === 'valid') {
            btnAbsen.disabled = false;
            btnAbsen.className = 'btn btn-primary btn-block btn-lg';
            btnAbsen.innerHTML = '<i class="fa fa-map-pin"></i> Absen Masuk Sekarang';
        } else if (state === 'outside') {
            btnAbsen.disabled = true;
            btnAbsen.className = 'btn btn-danger btn-block btn-lg';
            btnAbsen.innerHTML = '<i class="fa fa-ban"></i> Di Luar Radius Absensi';
        } else {
            btnAbsen.disabled = true;
            btnAbsen.className = 'btn btn-default btn-block btn-lg';
            btnAbsen.innerHTML = '<i class="fa fa-exclamation-triangle"></i> Lokasi GPS Belum Valid';
        }
    }

    function cekLokasiOtomatis(isManualRefresh) {
        if (!lokasiTerdaftar) return;

        if (btnCek) {
            btnCek.disabled = true;
            btnCek.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Mengecek Lokasi...';
        }
        setAbsenButtonState('checking');
        if (statusEl) {
            statusEl.style.color = '#666';
            statusEl.textContent = 'Mendeteksi lokasi GPS perangkat Anda...';
        }

        getLocationAnd(
            function(lat, lng) {
                if (btnCek) {
                    btnCek.disabled = false;
                    btnCek.innerHTML = origCekHtml;
                }
                var dist = updateUserOnMap(lat, lng);
                if (dist <= schoolRadius) {
                    setAbsenButtonState('valid', dist);
                    if (statusEl) {
                        statusEl.style.color = '#00a65a';
                        statusEl.innerHTML = '<i class="fa fa-check-circle"></i> Lokasi valid! Anda berada <strong>' + dist + ' meter</strong> dari titik sekolah. Silakan klik tombol Absen Masuk.';
                    }
                } else {
                    setAbsenButtonState('outside', dist);
                    var outMsg = 'Anda berada di luar radius (' + dist + ' meter, maks ' + schoolRadius + ' meter). Tombol absensi dinonaktifkan. Silakan mendekat ke area sekolah lalu klik "Cek Lokasi GPS Saya".';
                    if (statusEl) {
                        statusEl.style.color = '#dd4b39';
                        statusEl.innerHTML = '<i class="fa fa-times-circle"></i> ' + outMsg;
                    }
                    if (isManualRefresh) {
                        showMsg('Di Luar Radius', outMsg, 'warning');
                    }
                }
            },
            function(errMsg) {
                if (btnCek) {
                    btnCek.disabled = false;
                    btnCek.innerHTML = origCekHtml;
                }
                var badge = document.getElementById('gps-distance-badge');
                if (badge) {
                    badge.className = 'label label-warning';
                    badge.textContent = 'GPS Tidak Terdeteksi';
                }
                setAbsenButtonState('error');
                if (statusEl) {
                    statusEl.style.color = '#dd4b39';
                    statusEl.innerHTML = '<i class="fa fa-exclamation-triangle"></i> ' + errMsg + ' Klik "Cek Lokasi GPS Saya" untuk mencoba ulang.';
                }
                if (isManualRefresh) {
                    showMsg('Akses Lokasi Gagal', errMsg, 'warning');
                }
            }
        );
    }

    if (btnCek) {
        btnCek.addEventListener('click', function() {
            cekLokasiOtomatis(true);
        });
    }

    // Otomatis cek lokasi saat guru membuka halaman absensi kehadiran guru
    if (lokasiTerdaftar) {
        cekLokasiOtomatis(false);
    }

    if (btnAbsen) {
        btnAbsen.addEventListener('click', function() {
            var btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memvalidasi Lokasi...';

            getLocationAnd(
                function(lat, lng) {
                    var dist = updateUserOnMap(lat, lng);
                    if (dist > schoolRadius) {
                        setAbsenButtonState('outside', dist);
                        var outMsg = 'Absensi dibatalkan! Anda berada di luar radius (' + dist + ' meter, maks ' + schoolRadius + ' meter).';
                        if (statusEl) {
                            statusEl.style.color = '#dd4b39';
                            statusEl.innerHTML = '<i class="fa fa-times-circle"></i> ' + outMsg;
                        }
                        showMsg('Di Luar Radius', outMsg, 'error');
                        return;
                    }

                    if (typeof $ === 'undefined') {
                        setAbsenButtonState('valid', dist);
                        return;
                    }

                    $.ajax({
                        url: 'application/absensi_kehadiran_guru_handler.php',
                        type: 'POST',
                        dataType: 'json',
                        data: { latitude: lat, longitude: lng },
                        success: function(res) {
                            if (!res) {
                                setAbsenButtonState('valid', dist);
                                showMsg('Error', 'Respons server tidak valid.', 'error');
                                return;
                            }
                            if (res.status === 'success') {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Absensi Berhasil!',
                                        text: res.message,
                                        confirmButtonText: 'OK'
                                    }).then(function() {
                                        window.location.reload();
                                    });
                                } else {
                                    alert(res.message);
                                    window.location.reload();
                                }
                            } else if (res.status === 'already') {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Sudah Absen', res.message, 'info').then(function() {
                                        window.location.reload();
                                    });
                                } else {
                                    alert(res.message);
                                    window.location.reload();
                                }
                            } else if (res.status === 'outside_radius') {
                                setAbsenButtonState('outside', res.distance);
                                if (statusEl) {
                                    statusEl.style.color = '#dd4b39';
                                    statusEl.innerHTML = '<i class="fa fa-times-circle"></i> ' + res.message;
                                }
                                showMsg('Absensi Ditolak', res.message, 'error');
                            } else {
                                setAbsenButtonState('valid', dist);
                                showMsg('Absensi Ditolak', res.message || 'Gagal melakukan absensi.', 'error');
                            }
                        },
                        error: function() {
                            setAbsenButtonState('valid', dist);
                            showMsg('Gagal', 'Terjadi kesalahan koneksi ke server saat menyimpan absensi.', 'error');
                        }
                    });
                },
                function(errMsg) {
                    setAbsenButtonState('error');
                    if (statusEl) {
                        statusEl.style.color = '#dd4b39';
                        statusEl.innerHTML = '<i class="fa fa-exclamation-triangle"></i> ' + errMsg;
                    }
                    showMsg('Akses Lokasi Gagal', errMsg, 'warning');
                }
            );
        });
    }

    setTimeout(function() {
        map.invalidateSize();
    }, 350);
})();
</script>
