<?php
/**
 * Download Handler Foto Kegiatan Guru (rb_journal_list)
 * Mendukung:
 * - mode=single   : Download 1 foto langsung
 * - mode=selected : Download foto terpilih (POST ids[]) dalam 1 file .ZIP
 * - mode=all      : Download seluruh foto sesuai filter dalam 1 file .ZIP
 */

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
set_time_limit(0);
ini_set('memory_limit', '512M');

include_once __DIR__ . '/config/koneksi.php';

// ================= OTORISASI KETAT (KURIKULUM / ADMIN / KEPALA) =================
$level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_authorized = (
    $level === 'superuser' ||
    $level === 'admin' ||
    $level === 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true)
);

if (!$is_authorized) {
    http_response_code(403);
    echo "<script>alert('Akses ditolak! Fitur ini khusus untuk Kurikulum / Admin.'); document.location='index.php';</script>";
    exit;
}

// ================= HELPER FUNCTIONS =================
$allowed_image_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif', 'bmp', 'heic', 'avif');
$base_files_dir     = realpath(__DIR__ . '/files');

function sanitize_filename_part($text, $max_len = 40)
{
    $text = trim((string)$text);
    $text = preg_replace('/[^A-Za-z0-9_\-\s]/', '', $text);
    $text = preg_replace('/\s+/', '_', $text);
    $text = trim($text, '_-');
    if ($text === '') {
        $text = 'Tanpa_Nama';
    }
    return substr($text, 0, $max_len);
}

function resolve_safe_photo_path($db_file, $base_files_dir, $allowed_exts)
{
    $db_file = trim((string)$db_file);
    if ($db_file === '') {
        return false;
    }

    // Normalisasi slash & cegah path traversal
    $db_file = str_replace('\\', '/', $db_file);
    $db_file = ltrim($db_file, '/');

    // Jika di DB belum diawali 'files/', tambahkan prefix 'files/'
    if (stripos($db_file, 'files/') !== 0) {
        $candidate = __DIR__ . '/files/' . $db_file;
    } else {
        $candidate = __DIR__ . '/' . $db_file;
    }

    $real_path = realpath($candidate);
    if ($real_path === false || !is_file($real_path) || !is_readable($real_path)) {
        return false;
    }

    // Pastikan file berada di dalam direktori /files/
    if ($base_files_dir !== false && stripos($real_path, $base_files_dir) !== 0) {
        return false;
    }

    $ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts, true)) {
        return false;
    }

    return $real_path;
}

function show_download_alert($title, $message)
{
    $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safe_msg   = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    </head><body>
    <script>
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: '{$safe_title}',
                text: '{$safe_msg}',
                confirmButtonColor: '#3c8dbc',
                confirmButtonText: 'Kembali'
            }).then(function() { history.back(); });
        } else {
            alert('{$safe_msg}');
            history.back();
        }
    </script>
    </body></html>";
    exit;
}

// ================= PARAMETER MODE =================
$mode = isset($_REQUEST['mode']) ? trim($_REQUEST['mode']) : 'all';

// Kondisi SQL khusus ekstensi gambar
$img_ext_sql = "LOWER(SUBSTRING_INDEX(jl.file, '.', -1)) IN ('jpg','jpeg','png','gif','webp','jfif','bmp','heic','avif')";

// ================= MODE 1: DOWNLOAD SINGLE FOTO =================
if ($mode === 'single') {
    $id_journal = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id_journal <= 0) {
        show_download_alert('ID Tidak Valid', 'ID jurnal tidak ditemukan.');
    }

    $q = mysql_query("
        SELECT jl.id_journal, jl.tanggal, jl.file,
               COALESCE(g.nama_guru, g2.nama_guru, jl.users, 'Guru') AS nama_guru,
               COALESCE(k.nama_kelas, 'Kelas') AS nama_kelas,
               COALESCE(mp.namamatapelajaran, 'Mapel') AS nama_mapel
        FROM rb_journal_list jl
        LEFT JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
        LEFT JOIN rb_guru g ON jp.nip = g.nip
        LEFT JOIN rb_guru g2 ON jl.users = g2.nip
        LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
        LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
        WHERE jl.id_journal = '$id_journal'
        LIMIT 1
    ");

    $row = $q ? mysql_fetch_assoc($q) : null;
    if (!$row) {
        show_download_alert('Data Tidak Ditemukan', 'Data jurnal kegiatan tidak ditemukan di database.');
    }

    $real_path = resolve_safe_photo_path($row['file'], $base_files_dir, $allowed_image_exts);
    if (!$real_path) {
        show_download_alert('File Tidak Tersedia', 'File foto kegiatan tidak ditemukan di server atau bukan format gambar.');
    }

    $ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
    $download_name = $row['tanggal'] . '_'
        . sanitize_filename_part($row['nama_guru'], 30) . '_'
        . sanitize_filename_part($row['nama_kelas'], 20) . '_'
        . sanitize_filename_part($row['nama_mapel'], 25) . '_'
        . $row['id_journal'] . '.' . $ext;

    $mime = function_exists('mime_content_type') ? @mime_content_type($real_path) : 'application/octet-stream';
    if (!$mime) {
        $mime = 'application/octet-stream';
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $download_name . '"');
    header('Content-Length: ' . filesize($real_path));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    readfile($real_path);
    exit;
}

// ================= MODE 2 & 3: DOWNLOAD ZIP (SELECTED / ALL FILTERED) =================
if (!class_exists('ZipArchive')) {
    show_download_alert('Ekstensi ZIP Tidak Aktif', 'Ekstensi PHP ZipArchive belum aktif di server. Hubungi administrator server.');
}

$where = array(
    "jl.file IS NOT NULL",
    "TRIM(jl.file) != ''",
    $img_ext_sql
);

if ($mode === 'selected') {
    $ids_raw = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
    $clean_ids = array();
    foreach ($ids_raw as $id_val) {
        $int_id = (int)$id_val;
        if ($int_id > 0) {
            $clean_ids[] = $int_id;
        }
    }
    $clean_ids = array_unique($clean_ids);

    if (empty($clean_ids)) {
        show_download_alert('Belum Ada Foto Dipilih', 'Silakan centang minimal 1 foto kegiatan yang ingin diunduh.');
    }

    $where[] = "jl.id_journal IN (" . implode(',', $clean_ids) . ")";
    $zip_label = 'terpilih_' . count($clean_ids) . '_foto';
} else {
    // Mode ALL berdasarkan filter aktif
    $tahun    = isset($_REQUEST['tahun']) ? mysql_real_escape_string(trim($_REQUEST['tahun'])) : '';
    $nip_guru = isset($_REQUEST['guru']) ? mysql_real_escape_string(trim($_REQUEST['guru'])) : '';
    $kelas    = isset($_REQUEST['kelas']) ? mysql_real_escape_string(trim($_REQUEST['kelas'])) : '';
    $mapel    = isset($_REQUEST['mapel']) ? mysql_real_escape_string(trim($_REQUEST['mapel'])) : '';
    $tgl_dari = isset($_REQUEST['tgl_dari']) ? mysql_real_escape_string(trim($_REQUEST['tgl_dari'])) : '';
    $tgl_smp  = isset($_REQUEST['tgl_sampai']) ? mysql_real_escape_string(trim($_REQUEST['tgl_sampai'])) : '';
    $cari     = isset($_REQUEST['cari']) ? mysql_real_escape_string(trim($_REQUEST['cari'])) : '';

    if ($tahun !== '') {
        $where[] = "jp.id_tahun_akademik = '$tahun'";
    }
    if ($nip_guru !== '') {
        $where[] = "(jp.nip = '$nip_guru' OR jl.users = '$nip_guru')";
    }
    if ($kelas !== '') {
        $where[] = "jp.kode_kelas = '$kelas'";
    }
    if ($mapel !== '') {
        $where[] = "jp.kode_pelajaran = '$mapel'";
    }
    if ($tgl_dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_dari)) {
        $where[] = "jl.tanggal >= '$tgl_dari'";
    }
    if ($tgl_smp !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_smp)) {
        $where[] = "jl.tanggal <= '$tgl_smp'";
    }
    if ($cari !== '') {
        $where[] = "(jl.materi LIKE '%$cari%' OR jl.tujuan_pembelajaran LIKE '%$cari%' OR g.nama_guru LIKE '%$cari%' OR k.nama_kelas LIKE '%$cari%' OR mp.namamatapelajaran LIKE '%$cari%')";
    }

    $zip_label = ($tahun !== '' ? 'TA_' . sanitize_filename_part($tahun, 15) : 'semua');
    if ($tgl_dari !== '' && $tgl_smp !== '') {
        $zip_label .= '_' . $tgl_dari . '_sd_' . $tgl_smp;
    }
}

$where_sql = implode(' AND ', $where);

$sql = "
    SELECT jl.id_journal, jl.tanggal, jl.jam_ke, jl.file,
           COALESCE(g.nama_guru, g2.nama_guru, jl.users, 'Tanpa_Nama_Guru') AS nama_guru,
           COALESCE(k.nama_kelas, 'Tanpa_Kelas') AS nama_kelas,
           COALESCE(mp.namamatapelajaran, 'Tanpa_Mapel') AS nama_mapel
    FROM rb_journal_list jl
    LEFT JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
    LEFT JOIN rb_guru g ON jp.nip = g.nip
    LEFT JOIN rb_guru g2 ON jl.users = g2.nip
    LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
    LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
    WHERE $where_sql
    ORDER BY jl.tanggal DESC, jl.id_journal DESC
";

$res = mysql_query($sql);
if (!$res || mysql_num_rows($res) == 0) {
    show_download_alert('Tidak Ada Foto', 'Tidak ditemukan data foto kegiatan sesuai filter yang dipilih.');
}

// Buat file ZIP sementara
$tmp_zip = tempnam(sys_get_temp_dir(), 'foto_kegiatan_');
$zip = new ZipArchive();
if ($zip->open($tmp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    @unlink($tmp_zip);
    show_download_alert('Gagal Membuat ZIP', 'Tidak dapat membuat arsip ZIP sementara di server.');
}

$added_count = 0;
$used_names  = array();

while ($row = mysql_fetch_assoc($res)) {
    $real_path = resolve_safe_photo_path($row['file'], $base_files_dir, $allowed_image_exts);
    if (!$real_path) {
        continue;
    }

    $ext         = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
    $folder_guru = sanitize_filename_part($row['nama_guru'], 40);
    $file_base   = $row['tanggal'] . '_'
        . sanitize_filename_part($row['nama_kelas'], 20) . '_'
        . sanitize_filename_part($row['nama_mapel'], 25) . '_J' . $row['id_journal'];

    $entry_name = $folder_guru . '/' . $file_base . '.' . $ext;

    // Pastikan nama entry unik di dalam ZIP
    $suffix = 1;
    while (isset($used_names[$entry_name])) {
        $entry_name = $folder_guru . '/' . $file_base . '_' . $suffix . '.' . $ext;
        $suffix++;
    }
    $used_names[$entry_name] = true;

    if ($zip->addFile($real_path, $entry_name)) {
        $added_count++;
    }
}

$zip->close();

if ($added_count === 0) {
    @unlink($tmp_zip);
    show_download_alert('File Fisik Tidak Ditemukan', 'Data tercatat di database, namun file fisik foto tidak tersedia di folder server.');
}

$zip_filename = 'Foto_Kegiatan_Guru_' . $zip_label . '_' . date('Ymd_His') . '.zip';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
header('Content-Length: ' . filesize($tmp_zip));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: public');

readfile($tmp_zip);
@unlink($tmp_zip);
exit;
