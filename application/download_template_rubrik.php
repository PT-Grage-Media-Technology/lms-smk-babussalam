<?php
date_default_timezone_set('Asia/Jakarta');
if (session_id() == '') {
    if (is_dir('/tmp')) {
        @ini_set('session.save_path', '/tmp');
    }
    @session_start();
}
include "../config/koneksi.php";

$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id_esc = mysql_real_escape_string($sess_id);

$is_manager = (
    $sess_level == 'superuser' ||
    $sess_level == 'admin' ||
    $sess_level == 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) ||
    (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
);

$q_koor_access = mysql_query("SELECT id_kokurikuler FROM rb_kokurikuler WHERE nip_koordinator = '$sess_id_esc' LIMIT 1");
$is_koordinator = ($q_koor_access && mysql_num_rows($q_koor_access) > 0);

if (!$is_manager && !$is_koordinator) {
    die('Akses ditolak.');
}

$id_koku_tpl = isset($_GET['id']) ? intval($_GET['id']) : 0;
$filename = 'master_rubrik_kokurikuler.xlsx';
$allowed_aspek_lower = array();

if ($id_koku_tpl > 0) {
    $q_ktpl = mysql_query("SELECT * FROM rb_kokurikuler WHERE id_kokurikuler = '$id_koku_tpl' LIMIT 1");
    if (!$q_ktpl || mysql_num_rows($q_ktpl) == 0) {
        die('Data kokurikuler tidak ditemukan.');
    }
    $ktpl = mysql_fetch_assoc($q_ktpl);
    if (!$is_manager && $ktpl['nip_koordinator'] !== $sess_id) {
        die('Akses ditolak.');
    }
    $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $ktpl['nama_kegiatan']);
    $filename = 'acuan_rubrik_' . $safe_name . '.xlsx';
    $q_atpl = mysql_query("SELECT nama_aspek FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_koku_tpl' ORDER BY urutan ASC, id_aspek ASC");
    if ($q_atpl) {
        while ($ra = mysql_fetch_assoc($q_atpl)) {
            $allowed_aspek_lower[] = strtolower(trim($ra['nama_aspek']));
        }
    }
} elseif (!$is_manager) {
    die('Akses ditolak.');
}

$master_rubrik_rows = array();
$q_mr = mysql_query("SELECT * FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0 ORDER BY urutan ASC, id_rubrik ASC");
if ($q_mr) {
    while ($rmr = mysql_fetch_assoc($q_mr)) {
        $master_rubrik_rows[] = $rmr;
    }
}

if (!class_exists('PHPExcel')) {
    $phpexcel_path = dirname(__DIR__) . '/Classes/PHPExcel.php';
    if (file_exists($phpexcel_path)) {
        include_once $phpexcel_path;
    }
}
if (!class_exists('PHPExcel')) {
    die('Library PHPExcel tidak tersedia di server.');
}

$objPHPExcel = new PHPExcel();
$sheet = $objPHPExcel->getActiveSheet();
$sheet->setTitle('Master Rubrik');

$headers = array('Dimensi Profil Lulusan', 'Aspek yang Dinilai', 'Sangat Baik', 'Baik', 'Cukup', 'Kurang');
$headerColors = array('E8F4FA', 'E8F4FA', 'DFF0D8', 'D9EDF7', 'FCF8E3', 'F2DEDE');
$colLetters = array('A', 'B', 'C', 'D', 'E', 'F');
$colWidths = array(26, 30, 34, 34, 34, 34);

foreach ($headers as $i => $hText) {
    $cell = $colLetters[$i] . '1';
    $sheet->setCellValue($cell, $hText);
    $sheet->getColumnDimension($colLetters[$i])->setWidth($colWidths[$i]);
    $sheet->getStyle($cell)->getFont()->setBold(true);
    $sheet->getStyle($cell)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle($cell)->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
    $sheet->getStyle($cell)->getAlignment()->setWrapText(true);
    $sheet->getStyle($cell)->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()->setRGB($headerColors[$i]);
}
$sheet->getRowDimension(1)->setRowHeight(26);

$rowNum = 2;
foreach ($master_rubrik_rows as $rr) {
    if (!empty($allowed_aspek_lower)) {
        $ak = strtolower(trim($rr['aspek_yang_dinilai']));
        if (!in_array($ak, $allowed_aspek_lower)) continue;
    }
    $sheet->setCellValue('A' . $rowNum, $rr['dimensi_profil_lulusan']);
    $sheet->setCellValue('B' . $rowNum, $rr['aspek_yang_dinilai']);
    $sheet->setCellValue('C' . $rowNum, $rr['sangat_baik']);
    $sheet->setCellValue('D' . $rowNum, $rr['baik']);
    $sheet->setCellValue('E' . $rowNum, $rr['cukup']);
    $sheet->setCellValue('F' . $rowNum, $rr['kurang']);
    $sheet->getStyle('A' . $rowNum . ':F' . $rowNum)->getAlignment()->setWrapText(true);
    $sheet->getStyle('A' . $rowNum . ':F' . $rowNum)->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_TOP);
    $rowNum++;
}

$lastRow = ($rowNum > 2) ? ($rowNum - 1) : 2;
$sheet->getStyle('A1:F' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);

while (ob_get_level() > 0) {
    @ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');
$writer = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$writer->save('php://output');
exit;
