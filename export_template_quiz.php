<?php
ob_start();
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
@session_start();

if (empty($_SESSION['level'])) {
    http_response_code(403);
    die('Akses ditolak. Silakan login terlebih dahulu.');
}

require_once __DIR__ . '/Classes/SimpleXLSXGen.php';

$jenis = isset($_GET['jenis']) ? strtolower(trim((string)$_GET['jenis'])) : 'pg';

if ($jenis === 'essai' || $jenis === 'essay') {
    $rows = array(
        array('NO', 'PERTANYAAN_ESSAY'),
        array(1, 'Jelaskan pengertian konsep utama yang dipelajari pada pertemuan ini dengan bahasa Anda sendiri!'),
        array(2, 'Berikan 2 contoh penerapan materi tersebut dalam kehidupan sehari-hari!')
    );
    $sheet_name = 'Soal_Essay';
    $filename = 'Template_Quiz_Essay.xlsx';
} else {
    $rows = array(
        array('NO', 'PERTANYAAN', 'PILIHAN_A', 'PILIHAN_B', 'PILIHAN_C', 'PILIHAN_D', 'PILIHAN_E', 'KUNCI_JAWABAN'),
        array(1, 'Ibu kota negara Indonesia adalah?', 'Jakarta', 'Bandung', 'Surabaya', 'Medan', 'Makassar', 'A'),
        array(2, 'Hasil dari 12 + 8 adalah?', '18', '19', '20', '21', '22', 'C')
    );
    $sheet_name = 'Soal_Pilihan_Ganda';
    $filename = 'Template_Quiz_Pilihan_Ganda.xlsx';
}

while (ob_get_level() > 0) {
    @ob_end_clean();
}

SimpleXLSXGen::fromArray($rows)
    ->setSheetName($sheet_name)
    ->downloadAs($filename);
exit;

