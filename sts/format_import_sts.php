<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/excel_error.log');

if (!isset($_GET['kodejdwl']) || !isset($_GET['kode_kelas']) || !isset($_GET['kelas'])) {
    echo "<script>document.location='index.php';</script>";
    exit;
}

require_once '../Classes/xlsxwriter.class.php';
include '../config/koneksi.php';

$kode_kelas = mysql_real_escape_string($_GET['kode_kelas']);
$kodejdwl   = mysql_real_escape_string($_GET['kodejdwl']);
$kelas      = mysql_real_escape_string($_GET['kelas']);

// Ambil data siswa
$query  = "SELECT * FROM rb_siswa WHERE kode_kelas = '$kode_kelas' AND status_siswa = 'Aktif' ORDER BY nama ASC";
$result = mysql_query($query);
if (!$result) {
    die("Query gagal: " . mysql_error());
}

// Buat XLSXWriter
$writer = new XLSXWriter();
$writer->setAuthor('Sistem Akademik');

// Header kolom
$header = [
    'kodejdwl' => 'string',
    'NISN'     => 'string',
    'Nama'     => 'string',
    'Nilai STS'=> 'string',
    'Deskripsi'=> 'string'
];
$writer->writeSheetHeader('Data', $header);

// Isi data
while ($data = mysql_fetch_assoc($result)) {
    $writer->writeSheetRow('Data', [
        $kodejdwl,
        $data['nisn'],
        $data['nama'],
        '',
        ''
    ]);
}

// Bersihkan output buffer
while (ob_get_level()) { ob_end_clean(); }

// Nama file
$nama_kelas = str_replace(' ', '_', $kelas);
$filename = "format_nilai_STS_" . $nama_kelas . ".xlsx";

// Header download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

// Output file
$writer->writeToStdOut();
exit;
