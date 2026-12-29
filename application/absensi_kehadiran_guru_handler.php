<?php
date_default_timezone_set('Asia/Jakarta');
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/koneksi.php';

$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_kurikulum = (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true);
$is_mutu = (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true);
$is_kesiswaan = (isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true);
$is_bk = (isset($_SESSION['is_bk']) && $_SESSION['is_bk'] == true);
$is_guru_mapel = ($sess_level == 'guru' && !$is_kurikulum && !$is_mutu && !$is_kesiswaan && !$is_bk);

if ($sess_id === '' || !$is_guru_mapel) {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Akses ditolak! Fitur absensi guru hanya tersedia untuk Guru Mapel.'
    ));
    exit;
}

if (!function_exists('hitungJarakMeter')) {
    function hitungJarakMeter($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}

$user_lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : 0;
$user_lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : 0;

if ($user_lat == 0 || $user_lng == 0) {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Koordinat GPS tidak valid. Pastikan izin lokasi diaktifkan di perangkat Anda.'
    ));
    exit;
}

// Ambil konfigurasi lokasi & jam masuk dari Dashboard Utama (rb_identitas_sekolah)
$q_iden = mysql_query("SELECT nama_sekolah, latitude, longitude, radius, jam_masuk FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1");
if (!$q_iden || mysql_num_rows($q_iden) == 0) {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Data identitas & lokasi sekolah belum dikonfigurasi.'
    ));
    exit;
}

$iden = mysql_fetch_assoc($q_iden);
$target_lat = isset($iden['latitude']) ? trim($iden['latitude']) : '';
$target_lng = isset($iden['longitude']) ? trim($iden['longitude']) : '';
$target_radius = isset($iden['radius']) && intval($iden['radius']) > 0 ? intval($iden['radius']) : 100;
$batas_jam_masuk = !empty($iden['jam_masuk']) ? $iden['jam_masuk'] : '07:00:00';
$nama_sekolah = !empty($iden['nama_sekolah']) ? $iden['nama_sekolah'] : 'Area Sekolah';

if ($target_lat === '' || $target_lng === '') {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Titik koordinat lokasi sekolah belum diatur oleh Admin pada menu Data Identitas Sekolah.'
    ));
    exit;
}

// Hitung jarak Haversine
$distance = hitungJarakMeter($user_lat, $user_lng, floatval($target_lat), floatval($target_lng));
$distance_round = round($distance);

if ($distance > $target_radius) {
    echo json_encode(array(
        'status' => 'outside_radius',
        'message' => 'Absensi ditolak! Anda berada di luar radius ' . $nama_sekolah . '. Jarak Anda: ' . $distance_round . ' meter (batas maksimum: ' . $target_radius . ' meter).',
        'distance' => $distance_round,
        'radius' => $target_radius,
        'lokasi_anda' => number_format($user_lat, 6, '.', '') . ',' . number_format($user_lng, 6, '.', '')
    ));
    exit;
}

// Ambil data guru
$nip = $sess_id;
$nama_guru = '';
$nip_esc = mysql_real_escape_string($nip);
$q_guru = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE nip = '$nip_esc' LIMIT 1");
if ($q_guru && mysql_num_rows($q_guru) > 0) {
    $d_guru = mysql_fetch_assoc($q_guru);
    $nip = $d_guru['nip'];
    $nama_guru = $d_guru['nama_guru'];
} else {
    $q_user = mysql_query("SELECT username, nama_lengkap FROM rb_users WHERE id_user = '$nip_esc' LIMIT 1");
    if ($q_user && mysql_num_rows($q_user) > 0) {
        $d_user = mysql_fetch_assoc($q_user);
        $nip = $d_user['username'];
        $nama_guru = $d_user['nama_lengkap'];
    } else {
        $nama_guru = $nip;
    }
}

$nip_esc = mysql_real_escape_string($nip);
$nama_guru_esc = mysql_real_escape_string($nama_guru);

// Ambil tahun akademik aktif (atau terbaru)
$tahun_akademik = date('Y');
$q_ta = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE aktif = 'Ya' OR aktif = 'Y' ORDER BY id_tahun_akademik DESC LIMIT 1");
if (!$q_ta || mysql_num_rows($q_ta) == 0) {
    $q_ta = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
}
if ($q_ta && mysql_num_rows($q_ta) > 0) {
    $d_ta = mysql_fetch_assoc($q_ta);
    $tahun_akademik = !empty($d_ta['nama_tahun']) ? $d_ta['nama_tahun'] : $d_ta['id_tahun_akademik'];
}
$ta_esc = mysql_real_escape_string($tahun_akademik);

$today = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$now_datetime = date('Y-m-d H:i:s');
$lokasi_str = number_format($user_lat, 6, '.', '') . ',' . number_format($user_lng, 6, '.', '');
$lokasi_esc = mysql_real_escape_string($lokasi_str);

// Cek apakah sudah absen hari ini
$q_cek = mysql_query("SELECT id, jam_masuk, lokasi, tanggal, kode_kehadiran FROM absensi_kehadiran_guru WHERE nip = '$nip_esc' AND tanggal = '$today' LIMIT 1");
if ($q_cek && mysql_num_rows($q_cek) > 0) {
    $existing = mysql_fetch_assoc($q_cek);
    $ex_kode = isset($existing['kode_kehadiran']) ? $existing['kode_kehadiran'] : 'H';
    if ($ex_kode == 'S') {
        $ex_msg = 'Anda sudah mengajukan keterangan Sakit hari ini.';
    } elseif ($ex_kode == 'I') {
        $ex_msg = 'Anda sudah mengajukan keterangan Izin hari ini.';
    } else {
        $ex_msg = 'Anda sudah melakukan absensi kehadiran hari ini pada pukul ' . substr($existing['jam_masuk'], 0, 5) . ' WIB.';
    }
    echo json_encode(array(
        'status' => 'already',
        'message' => $ex_msg,
        'jam_masuk' => $existing['jam_masuk'],
        'lokasi' => $existing['lokasi'],
        'distance' => $distance_round,
        'radius' => $target_radius
    ));
    exit;
}

// Simpan ke tabel absensi_kehadiran_guru
$ins = mysql_query("INSERT INTO absensi_kehadiran_guru 
    (nip, nama_guru, tahun_akademik, tanggal, lokasi, jam_masuk, kode_kehadiran, created_At, updated_At)
    VALUES ('$nip_esc', '$nama_guru_esc', '$ta_esc', '$today', '$lokasi_esc', '$jam_sekarang', 'H', '$now_datetime', '$now_datetime')");

if (!$ins) {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Gagal menyimpan data absensi ke database: ' . mysql_error()
    ));
    exit;
}

$is_terlambat = (strtotime($today . ' ' . $jam_sekarang) > strtotime($today . ' ' . $batas_jam_masuk));
$selisih_menit = 0;
if ($is_terlambat) {
    $selisih_menit = floor((strtotime($today . ' ' . $jam_sekarang) - strtotime($today . ' ' . $batas_jam_masuk)) / 60);
}

$status_ket = $is_terlambat ? 'Terlambat (' . $selisih_menit . ' menit)' : 'Tepat Waktu';

echo json_encode(array(
    'status' => 'success',
    'message' => 'Absensi berhasil! Tercatat pukul ' . substr($jam_sekarang, 0, 5) . ' WIB (' . $status_ket . ') pada jarak ' . $distance_round . ' meter dari ' . $nama_sekolah . '.',
    'jam_masuk' => $jam_sekarang,
    'batas_jam_masuk' => $batas_jam_masuk,
    'status_kehadiran' => $status_ket,
    'terlambat' => $is_terlambat,
    'lokasi' => $lokasi_str,
    'tanggal' => $today,
    'tahun_akademik' => $tahun_akademik,
    'distance' => $distance_round,
    'radius' => $target_radius
));
exit;
?>
