<?php
ob_start();
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(0);

include_once __DIR__ . '/config/koneksi.php';
include_once __DIR__ . '/config/library.php';
include_once __DIR__ . '/config/docx_rpp_helper.php';

cek_session_guru();

$jdwl_id = isset($_GET['jdwl']) ? trim($_GET['jdwl']) : '';
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'export') ? 'export' : 'template';
$jumlah = isset($_GET['jumlah']) ? (int)$_GET['jumlah'] : 2;
if ($jumlah < 1) $jumlah = 1;
if ($jumlah > 30) $jumlah = 30;

$ctx = ($jdwl_id !== '') ? get_kerangka_by_jadwal($jdwl_id) : null;
if (!$ctx) {
    die('Jadwal pelajaran tidak ditemukan.');
}

$jadwal = $ctx['jadwal'];
$tingkat = $ctx['tingkat'];
$nama_mapel = $ctx['nama_mapel'];
$nama_mapel_key = $ctx['nama_mapel_key'];
$kerangka = $ctx['kerangka'];
$details = $ctx['details'];
$id_tahun = $jadwal['id_tahun_akademik'];

// Validasi hak akses
$user_id = isset($_SESSION['id']) ? $_SESSION['id'] : '';
$user_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_viewer_admin = ($user_level == 'superuser' || $user_level == 'admin' || !empty($_SESSION['is_kurikulum']) || $user_level == 'kepala' || !empty($_SESSION['is_penjamin_mutu']));
$is_pengampu = ($user_id !== '' && $user_id == $jadwal['nip']);
$is_rekan_mapel = false;

if (!$is_pengampu && !$is_viewer_admin && $user_id !== '') {
    $thn_esc = mysql_real_escape_string($id_tahun);
    $nip_esc = mysql_real_escape_string($user_id);
    $q_rekan = mysql_query("SELECT b.nama_kelas, c.namamatapelajaran, c.tingkat AS mapel_tingkat
                            FROM rb_jadwal_pelajaran a
                            JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas
                            JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran
                            WHERE a.id_tahun_akademik = '$thn_esc' AND a.nip = '$nip_esc'");
    if ($q_rekan) {
        while ($rk = mysql_fetch_assoc($q_rekan)) {
            $rk_tkt = extract_tingkat_kelas($rk['nama_kelas'], $rk['mapel_tingkat']);
            $rk_key = normalize_mapel_key($rk['namamatapelajaran']);
            if ($rk_tkt === $tingkat && $rk_key === $nama_mapel_key) {
                $is_rekan_mapel = true;
                break;
            }
        }
    }
}

if (!$is_pengampu && !$is_rekan_mapel && !$is_viewer_admin) {
    die('Akses ditolak.');
}

$identitas = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users WHERE level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC LIMIT 1"));
$semester_label = (substr($id_tahun, -1) == '1') ? 'Ganjil' : 'Genap';

$guru_nama = ($kerangka && !empty($kerangka['nama_pembuat'])) ? $kerangka['nama_pembuat'] : $jadwal['nama_guru'];
$guru_nip = ($kerangka && !empty($kerangka['nip_pembuat'])) ? $kerangka['nip_pembuat'] : $jadwal['nip'];

$meta = array(
    'nama_sekolah' => !empty($identitas['nama_sekolah']) ? $identitas['nama_sekolah'] : '',
    'nama_mapel' => $nama_mapel,
    'tingkat' => $tingkat,
    'semester_label' => $semester_label,
    'nama_tahun' => $jadwal['nama_tahun'],
    'kepsek_nama' => !empty($kepsek['nama_lengkap']) ? $kepsek['nama_lengkap'] : '',
    'guru_nama' => $guru_nama,
    'guru_nip' => $guru_nip
);

$is_template = ($mode !== 'export' || count($details) == 0);
if ($is_template) {
    $items = array();
    for ($i = 1; $i <= $jumlah; $i++) {
        $items[] = array('urutan' => $i);
    }
} else {
    $items = $details;
}

$docx_path = generate_rpp_docx($meta, $items, $is_template);
if (!$docx_path || !file_exists($docx_path)) {
    die('Gagal membuat file Word (.docx).');
}

$safe_mapel = preg_replace('/[^A-Za-z0-9]+/', '_', $nama_mapel);
$safe_mapel = trim($safe_mapel, '_');
$prefix = $is_template ? 'Template_RPP' : 'RPP';
$filename = "{$prefix}_{$safe_mapel}_Kelas_{$tingkat}_{$id_tahun}.docx";

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($docx_path));

readfile($docx_path);
@unlink($docx_path);
exit;

