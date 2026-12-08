<?php
ob_start(); // Tangkap semua output agar tidak mencemari file XLSX
error_reporting(0); // Nonaktifkan warning/notice agar tidak ikut terkirim ke file

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000); // 1 tahun
ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "config/koneksi.php";

// Pastikan user sudah login
if (!isset($_SESSION['id'])) {
    echo "<script>alert('Anda belum login!'); history.back();</script>";
    exit;
}

$id_tahun = isset($_GET['tahun']) ? mysql_real_escape_string($_GET['tahun']) : '';

// Jika id_tahun tidak kosong, ambil nama tahun akademik
$nama_tahun = "Semua Tahun";
if ($id_tahun != '') {
    $qTahun = mysql_fetch_array(mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$id_tahun'"));
    if ($qTahun) {
        $nama_tahun = $qTahun['nama_tahun'];
    }
}

// Ambil daftar kegiatan untuk header kolom
$kegiatanArray = [];
$keg_query = mysql_query("SELECT * FROM rb_master_poin_kinerja ORDER BY id_poin ASC");
while ($k = mysql_fetch_array($keg_query)) {
    $kegiatanArray[] = array('id_poin' => $k['id_poin'], 'poin' => $k['poin'], 'nama' => $k['nama_kegiatan']);
}

// Load XLSXWriter
require_once 'Classes/xlsxwriter.class.php';

$writer = new XLSXWriter();
$writer->setAuthor('Sistem Akademik');

$sheet_name = 'Rekap Kinerja';

// Definisikan tipe kolom (untuk formatting di Excel)
$header_types = [];
$header_types['col0'] = 'string'; // No
$header_types['col1'] = 'string'; // NIP
$header_types['col2'] = 'string'; // Nama Guru

$widths = [5, 20, 35]; // Lebar kolom default untuk No, NIP, Nama Guru

for ($i = 0; $i < count($kegiatanArray); $i++) {
    $header_types['keg_' . $i . '_vol'] = 'integer';
    $header_types['keg_' . $i . '_poin'] = 'integer';
    $header_types['keg_' . $i . '_tot'] = 'integer';
    
    // Lebar kolom untuk Volume, Poin, Total
    $widths[] = 10;
    $widths[] = 10;
    $widths[] = 12;
}

$header_types['total_poin'] = 'integer';
$widths[] = 15; // Lebar kolom untuk TOTAL POIN

// Inisialisasi sheet dengan tipe kolom, tapi tidak dicetak header default-nya (suppress_row => true)
$writer->writeSheetHeader($sheet_name, $header_types, [
    'suppress_row' => true,
    'widths' => $widths
]);

$total_columns = count($header_types);

// Definisikan styles
$style_title = [
    'font-style' => 'bold',
    'font-size' => 12,
    'halign' => 'center'
];

$style_header = [
    'border' => 'left,right,top,bottom',
    'border-style' => 'thin',
    'border-color' => '#000000',
    'font-style' => 'bold',
    'halign' => 'center',
    'valign' => 'center'
];

$style_data = [
    'border' => 'left,right,top,bottom',
    'border-style' => 'thin',
    'border-color' => '#000000',
    'valign' => 'center'
];

// Row 0: Judul
$title = "Rekapitulasi Poin Kinerja Guru - " . $nama_tahun;
$row0 = array_fill(0, $total_columns, '');
$row0[0] = $title;
$writer->writeSheetRow($sheet_name, $row0, $style_title);
// Merge Judul dari kolom 0 sampai kolom terakhir
$writer->markMergedCell($sheet_name, 0, 0, 0, $total_columns - 1);

// Row 1: Baris Kosong
$writer->writeSheetRow($sheet_name, array_fill(0, $total_columns, ''));

// Row 2: Header Atas
$row2 = ['No', 'NIP', 'Nama Guru'];
foreach ($kegiatanArray as $keg) {
    $row2[] = $keg['nama'] . " (Poin: " . $keg['poin'] . ")";
    $row2[] = '';
    $row2[] = '';
}
$row2[] = 'TOTAL POIN';
$writer->writeSheetRow($sheet_name, $row2, $style_header);

// Merge untuk Header Atas
// No (col 0): baris 2 ke 3
$writer->markMergedCell($sheet_name, 2, 0, 3, 0);
// NIP (col 1): baris 2 ke 3
$writer->markMergedCell($sheet_name, 2, 1, 3, 1);
// Nama Guru (col 2): baris 2 ke 3
$writer->markMergedCell($sheet_name, 2, 2, 3, 2);

// Kegiatan: merge 3 kolom untuk masing-masing nama kegiatan
for ($i = 0; $i < count($kegiatanArray); $i++) {
    $start_col = 3 + ($i * 3);
    $writer->markMergedCell($sheet_name, 2, $start_col, 2, $start_col + 2);
}
// TOTAL POIN: baris 2 ke 3
$last_col_idx = 3 + (count($kegiatanArray) * 3);
$writer->markMergedCell($sheet_name, 2, $last_col_idx, 3, $last_col_idx);

// Row 3: Header Bawah
$row3 = ['', '', ''];
for ($i = 0; $i < count($kegiatanArray); $i++) {
    $row3[] = 'Volume';
    $row3[] = 'Poin';
    $row3[] = 'Total';
}
$row3[] = '';
$writer->writeSheetRow($sheet_name, $row3, $style_header);

// Eager load data poin kinerja yang Approved sekaligus dalam 1 query
$filter_tahun_poin = ($id_tahun != '') ? " AND id_tahun_akademik = '$id_tahun' " : "";
$poin_map = array();
$q_all_poin = mysql_query("SELECT nip, id_poin, COUNT(*) as volume, SUM(nilai_poin) as total 
                           FROM rb_guru_poin_kinerja 
                           WHERE status_approval = 'Approved' $filter_tahun_poin 
                           GROUP BY nip, id_poin");
while ($p = mysql_fetch_assoc($q_all_poin)) {
    $poin_map[$p['nip']][$p['id_poin']] = array(
        'volume' => $p['volume'] ? (int)$p['volume'] : 0,
        'total'  => $p['total'] ? (int)$p['total'] : 0
    );
}

// Isi Data
$no = 1;
$tampil = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
while ($r = mysql_fetch_array($tampil)) {
    $nip = $r['nip'];
    $rowData = [
        (string)$no,
        (string)$r['nip'],
        $r['nama_guru']
    ];
    
    $totalSemua = 0;
    foreach ($kegiatanArray as $keg) {
        $id_poin = $keg['id_poin'];
        $poin_default = $keg['poin'];
        
        $volume    = isset($poin_map[$nip][$id_poin]) ? $poin_map[$nip][$id_poin]['volume'] : 0;
        $totalPoin = isset($poin_map[$nip][$id_poin]) ? $poin_map[$nip][$id_poin]['total'] : 0;
        
        $rowData[] = $volume;
        $rowData[] = (int)$poin_default;
        $rowData[] = $totalPoin;
        
        $totalSemua += $totalPoin;
    }
    
    $rowData[] = $totalSemua;
    $writer->writeSheetRow($sheet_name, $rowData, $style_data);
    $no++;
}

// Nama file (.xlsx)
$nama_file = "Rekap_Kinerja_Guru_" . str_replace('/', '-', $nama_tahun) . ".xlsx";

// Bersihkan buffer
while (ob_get_level()) {
    ob_end_clean();
}

// Header download xlsx
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header('Cache-Control: max-age=0');

$writer->writeToStdOut();
exit;
