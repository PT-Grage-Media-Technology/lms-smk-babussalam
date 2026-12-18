<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['id']) && !isset($_SESSION['level'])) {
    http_response_code(401);
    echo json_encode(array('duplicate' => false, 'error' => 'Unauthorized'));
    exit;
}

require_once '../config/koneksi.php';

$nisn_raw   = isset($_REQUEST['nisn']) ? trim((string)$_REQUEST['nisn']) : '';
$exclude_id = isset($_REQUEST['exclude_id']) ? (int)$_REQUEST['exclude_id'] : 0;

if ($nisn_raw === '' || !ctype_digit($nisn_raw)) {
    echo json_encode(array('duplicate' => false));
    exit;
}

$nisn_esc = mysql_real_escape_string($nisn_raw);
$where_exclude = ($exclude_id > 0) ? " AND s.id_siswa != $exclude_id" : "";

$q = mysql_query("SELECT s.id_siswa, s.nama, k.nama_kelas
                  FROM rb_siswa s
                  LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas
                  WHERE TRIM(s.nisn) = '$nisn_esc' $where_exclude
                  LIMIT 1");

if (!$q) {
    http_response_code(500);
    echo json_encode(array('duplicate' => false, 'error' => 'Query error'));
    exit;
}

function safe_utf8($str) {
    $str = (string)$str;
    if (function_exists('mb_check_encoding')) {
        if (!mb_check_encoding($str, 'UTF-8')) {
            return utf8_encode($str);
        }
        return $str;
    }
    return (@preg_match('//u', $str) === 1) ? $str : utf8_encode($str);
}

if (mysql_num_rows($q) > 0) {
    $row = mysql_fetch_assoc($q);
    echo json_encode(array(
        'duplicate' => true,
        'id_siswa'  => (int)$row['id_siswa'],
        'nama'      => isset($row['nama']) ? safe_utf8($row['nama']) : '',
        'kelas'     => isset($row['nama_kelas']) ? safe_utf8($row['nama_kelas']) : ''
    ));
} else {
    echo json_encode(array('duplicate' => false));
}
