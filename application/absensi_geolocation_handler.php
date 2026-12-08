<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
require_once dirname(__DIR__) . '/config/koneksi.php';

$nip = isset($_SESSION['id']) ? $_SESSION['id'] : '';
if (empty($nip) || ($_SESSION['level'] != 'guru' && $_SESSION['level'] != 'superuser')) {
    echo json_encode(array('status' => 'ignored', 'message' => 'Sesi bukan guru'));
    exit;
}

$user_lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
$user_lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;

if ($user_lat === null || $user_lng === null || $user_lat == 0 || $user_lng == 0) {
    echo json_encode(array('status' => 'error', 'message' => 'Koordinat GPS tidak valid.'));
    exit;
}

if (!function_exists('calculateDistance')) {
    function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371000; // Earth radius in meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}

$today = date('Y-m-d');
$target_lat = null;
$req_id_agenda = isset($_POST['id_agenda']) ? intval($_POST['id_agenda']) : 0;

// 1. Check if teacher has an agenda assigned today (or matching requested id_agenda)
$now = date('Y-m-d H:i:s');
$today_date = date('Y-m-d');

$where_ag = ($req_id_agenda > 0) 
    ? "a.id_agenda = '$req_id_agenda'" 
    : "(
        '$now' BETWEEN a.tanggal AND COALESCE(NULLIF(a.tanggal_selesai, '0000-00-00 00:00:00'), DATE_ADD(a.tanggal, INTERVAL 1 DAY))
        OR '$today_date' BETWEEN DATE(a.tanggal) AND COALESCE(NULLIF(DATE(a.tanggal_selesai), '0000-00-00'), DATE(a.tanggal))
    ) AND (a.tipe_guru = 'semua' OR b.nip = '$nip')";

$q_agenda = mysql_query("
    SELECT a.* 
    FROM rb_agenda_kegiatan_kurikulum a 
    LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
    WHERE $where_ag 
    ORDER BY a.id_agenda DESC LIMIT 1
");

if ($q_agenda && mysql_num_rows($q_agenda) > 0) {
    $agenda = mysql_fetch_assoc($q_agenda);
    $target_lat = $agenda['latitude'];
    $target_lng = $agenda['longitude'];
    $target_radius = intval($agenda['radius']);
    $target_name = 'Kegiatan: ' . $agenda['nama_kegiatan'];
    $is_agenda = true;
}

// Fallback agenda/school coordinates if missing or no specific agenda lat/lng
if (empty($target_lat) || empty($target_lng)) {
    $q_iden = mysql_query("SELECT latitude, longitude, radius FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1");
    if ($q_iden && mysql_num_rows($q_iden) > 0) {
        $iden = mysql_fetch_assoc($q_iden);
        $target_lat = $iden['latitude'];
        $target_lng = $iden['longitude'];
        if (empty($target_radius) || $target_radius <= 0) $target_radius = intval($iden['radius']);
        if (empty($target_name)) $target_name = 'Area Sekolah';
    }
}

// 2. If target coordinates are still missing in database
if (empty($target_lat) || empty($target_lng)) {
    echo json_encode(array('status' => 'error', 'message' => 'Titik koordinat lokasi agenda / sekolah belum diatur di database.'));
    exit;
}

if (empty($target_radius) || $target_radius <= 0) {
    $target_radius = 100;
}

// 4. Calculate distance
$distance = calculateDistance($user_lat, $user_lng, floatval($target_lat), floatval($target_lng));

// 5. Evaluate radius check
if ($distance <= $target_radius) {
    // Check if teacher is a Wali Kelas
    $q_wali_chk = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas WHERE nip = '$nip' LIMIT 1");
    $is_wali_user = ($q_wali_chk && mysql_num_rows($q_wali_chk) > 0);
    $d_wali_user = $is_wali_user ? mysql_fetch_assoc($q_wali_chk) : null;
    $user_kode_kelas = $d_wali_user ? $d_wali_user['kode_kelas'] : '';
    $user_nama_kelas = $d_wali_user ? $d_wali_user['nama_kelas'] : '';

    $need_student_absensi = false;
    $id_ag_keg = ($is_agenda && !empty($agenda['id_agenda'])) ? intval($agenda['id_agenda']) : 0;

    if ($is_agenda && $id_ag_keg > 0) {
        $is_need_absen_keg = (empty($agenda['is_absensi_siswa']) || $agenda['is_absensi_siswa'] == 'Ya');
        if ($is_need_absen_keg && $is_wali_user && !empty($user_kode_kelas)) {
            // Cek apakah Wali Kelas sudah input absensi kegiatan siswa untuk agenda ini hari ini
            $q_chk_absen_siswa = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                WHERE id_agenda_kegiatan_siswa = '$id_ag_keg' 
                AND kode_kelas = '$user_kode_kelas' 
                AND tanggal = '$today' LIMIT 1");
            if (!$q_chk_absen_siswa || mysql_num_rows($q_chk_absen_siswa) == 0) {
                $need_student_absensi = true;
            }
        }
    }

    if ($need_student_absensi) {
        // Simpan status koordinat valid di session agar bisa langsung dipakai saat simpan absensi siswa
        $_SESSION['geo_location_valid_today'] = $today;
        $_SESSION['geo_lat_today'] = $user_lat;
        $_SESSION['geo_lng_today'] = $user_lng;
        $_SESSION['geo_agenda_id_today'] = $id_ag_keg;
        $_SESSION['geo_target_name_today'] = $target_name;

        $label_kelas_str = !empty($user_nama_kelas) ? $user_nama_kelas : $user_kode_kelas;

        // JANGAN set $_SESSION['geo_checked_today'] agar presensi guru menunggu simpan absensi siswa
        echo json_encode(array(
            'status' => 'need_student_absensi',
            'title' => 'Absensi Siswa Diperlukan!',
            'message' => 'Lokasi GPS Anda valid di area ' . $target_name . '. Namun, Anda WAJIB melakukan Absensi Kegiatan Siswa (Kelas ' . $label_kelas_str . ') terlebih dahulu agar presensi Anda terhitung!',
            'redirect_url' => 'index.php?view=absensi_kegiatan_siswa&id_agenda=' . $id_ag_keg . '&kode_kelas=' . $user_kode_kelas,
            'distance' => round($distance),
            'radius' => $target_radius
        ));
        exit;
    }

    // Jika absensi siswa sudah diisi atau tidak diperlukan, set session & simpan presensi guru
    $_SESSION['geo_checked_today'] = $today;

    $cek_absen = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip = '$nip' AND tanggal = '$today'");
    if ($cek_absen && mysql_num_rows($cek_absen) == 0) {
        $keterangan = $is_agenda 
            ? 'Hadir via Geolocation ' . mysql_real_escape_string($target_name)
            : 'Hadir via Geolocation Sekolah';
        
        mysql_query("INSERT INTO rb_rekap_absen_guru 
            (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) 
            VALUES ('$nip', 'hadir', '', '$keterangan', '$today', NOW(), 1)");
    }

    // Insert ke tabel rb_absensi_kegiatan_guru jika ini merupakan agenda kegiatan
    if ($is_agenda && $id_ag_keg > 0) {
        $koordinat_str = mysql_real_escape_string($user_lat . ',' . $user_lng);
        $cek_absen_keg = mysql_query("SELECT id_absensi_kegiatan_guru FROM rb_absensi_kegiatan_guru WHERE id_agenda_kegiatan = '$id_ag_keg' AND nip = '$nip' AND tanggal = '$today'");
        if ($cek_absen_keg && mysql_num_rows($cek_absen_keg) == 0) {
            mysql_query("INSERT INTO rb_absensi_kegiatan_guru 
                (id_agenda_kegiatan, nip, kode_kehadiran, tanggal, waktu_input, user_input, koordinat) 
                VALUES ('$id_ag_keg', '$nip', 'H', '$today', NOW(), '$nip', '$koordinat_str')");
        }
    }

    echo json_encode(array(
        'status' => 'success',
        'is_agenda' => $is_agenda,
        'message' => $is_agenda 
            ? 'Selamat! Anda berhasil melakukan absensi kehadiran untuk ' . $target_name . '.'
            : 'Absensi Berhasil! Anda berada di area Sekolah.',
        'distance' => round($distance),
        'radius' => $target_radius
    ));
} else {
    echo json_encode(array(
        'status' => 'error',
        'message' => 'Lokasi Tidak Valid! Anda berada di luar radius yang diizinkan untuk absensi area ' . $target_name . '. Jarak Anda: ' . round($distance) . ' meter (Maksimum: ' . $target_radius . ' meter).',
        'distance' => round($distance),
        'radius' => $target_radius
    ));
}
