<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000); // 1 tahun
ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['kodejdwl']) || !isset($_GET['kode_kelas']) || !isset($_GET['kelas'])) {
    echo "<script>document.location='index.php';</script>";
    exit;
}

require_once 'Classes/xlsxwriter.class.php';
include "config/koneksi.php";
cek_session_guru();

$kode_kelas = mysql_real_escape_string($_GET['kode_kelas']);
$kodejdwl   = mysql_real_escape_string($_GET['kodejdwl']);
$kelas      = mysql_real_escape_string($_GET['kelas']);

$query = "SELECT * FROM rb_nilai_sas sa 
          LEFT JOIN rb_siswa si ON sa.nisn=si.nisn 
          WHERE sa.kodejdwl = '$kodejdwl'
          ORDER BY si.nama ASC";
$result = mysql_query($query);

// Siapkan XLSX
$writer = new XLSXWriter();
$writer->setAuthor('Sistem Akademik');

// Header kolom
$header = [
    'kodejdwl'            => 'string',
    'NISN'                => 'string',
    'Nama'                => 'string',
    'Nilai SAS'           => 'string',
    'Deskripsi Tertinggi' => 'string',
    'Deskripsi Terendah'  => 'string'
];

$writer->writeSheetHeader('Data', $header);

// Isi data
while ($data = mysql_fetch_assoc($result)) {
    $writer->writeSheetRow('Data', [
        $kodejdwl,
        $data['nisn'],
        $data['nama'],
        $data['nilai'],
        $data['deskripsi'],
        $data['deskripsi_terendah']
    ]);
}

// Nama file
$nama_kelas = str_replace(' ', '_', $kelas);
$filename = "nilai_sas_" . $nama_kelas . ".xlsx";

// Bersihkan buffer
while (ob_get_level()) {
    ob_end_clean();
}

// Header download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer->writeToStdOut();
exit;
