<?php
ob_clean(); // hapus output buffer
error_reporting(0); // jangan tampilkan warning/error apapun

require_once 'Classes/xlsxwriter.class.php';
require_once 'config/koneksi.php';

if (!isset($_GET['kodejdwl']) || !isset($_GET['kode_kelas']) || !isset($_GET['kelas'])) {
    exit("Parameter tidak lengkap");
}

$kode_kelas = mysql_real_escape_string($_GET['kode_kelas']);
$kodejdwl   = mysql_real_escape_string($_GET['kodejdwl']);
$kelas      = mysql_real_escape_string($_GET['kelas']);

$query = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='$kode_kelas' AND status_siswa = 'Aktif' ORDER BY nama ASC ");

$rows = [
    ['kodejdwl','NISN','Nama','Nilai SAS','Deskripsi Tertinggi','Deskripsi Terendah']
];

while ($d = mysql_fetch_assoc($query)) {
    $rows[] = [
        $kodejdwl,
        $d['nisn'],
        $d['nama'],
        '',
        '',
        ''
    ];
}

$filename = "format_nilai_SAS_" . str_replace(' ', '_', $kelas) . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new XLSXWriter();
$writer->writeSheet($rows, 'Data');
$writer->writeToStdOut();
exit;
