<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000); // 1 tahun
ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Export Rekap Absen Ekskul Siswa ke Excel (.xlsx)
 * Menggunakan XLSXWriter (Classes/xlsxwriter.class.php)
 */

require_once 'Classes/xlsxwriter.class.php';
include "config/koneksi.php";
cek_session_guru();

$nisn = isset($_GET['nisn']) ? mysql_real_escape_string($_GET['nisn']) : '';
$id_ekskul = isset($_GET['id_ekskul']) ? mysql_real_escape_string($_GET['id_ekskul']) : '';

if (empty($nisn) || empty($id_ekskul)) {
    echo "<script>alert('Parameter tidak lengkap!'); history.back();</script>";
    exit;
}

// Ambil data siswa
$siswa = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa WHERE nisn='$nisn'"));
if (!$siswa) {
    echo "<script>alert('Data siswa tidak ditemukan!'); history.back();</script>";
    exit;
}

// Ambil nama ekskul
$qEkskul = mysql_fetch_array(mysql_query("SELECT nama_ekstrakulikuler FROM rb_ekstrakulikuler WHERE id_ekstrakulikuler='$id_ekskul'"));
$namaEkskul = $qEkskul['nama_ekstrakulikuler'];

// Ambil NIP pembina dari session
$nip_pembina = mysql_real_escape_string($_SESSION['id']);

// Daftar hari Indonesia
$hariList = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];

// Ambil semua agenda ekskul beserta absensi siswa
$qAgenda = mysql_query("SELECT ag.*, ab.kode_kehadiran
                         FROM rb_agenda_ekstrakulikuler ag
                         LEFT JOIN rb_absen_ekstrakulikuler ab 
                            ON ag.id_agenda_ekstrakulikuler = ab.id_agenda_ekstrakulikuler
                            AND ab.nisn = '$nisn'
                         WHERE ag.id_ekstrakulikuler = '$id_ekskul'
                         AND ag.nip_pembina = '$nip_pembina'
                         ORDER BY ag.tanggal ASC, ag.pertemuan ASC") or die(mysql_error());

// Siapkan XLSX
$writer = new XLSXWriter();
$writer->setAuthor('Sistem Akademik');

// Sheet info siswa
$header_info = ['Keterangan' => 'string', 'Isi' => 'string'];
$writer->writeSheetHeader('Info Siswa', $header_info);
$writer->writeSheetRow('Info Siswa', ['Nama Siswa', $siswa['nama']]);
$writer->writeSheetRow('Info Siswa', ['NISN', $siswa['nisn']]);
$writer->writeSheetRow('Info Siswa', ['Kelas', $siswa['kode_kelas']]);
$writer->writeSheetRow('Info Siswa', ['Ekstrakurikuler', $namaEkskul]);
$writer->writeSheetRow('Info Siswa', ['']);
$writer->writeSheetRow('Info Siswa', ['Dicetak pada', date('d-m-Y H:i:s')]);

// Sheet rekap absen
$header = [
    'No'                => 'string',
    'Hari dan Tanggal'  => 'string',
    'Pertemuan Ke'      => 'string',
    'Materi'            => 'string',
    'Status Kehadiran'  => 'string'
];
$writer->writeSheetHeader('Rekap Absen', $header);

$no = 1;
$totalH = $totalS = $totalI = $totalA = 0;

while ($ag = mysql_fetch_assoc($qAgenda)) {
    $hari = $hariList[date('l', strtotime($ag['tanggal']))];
    $tglFormatted = $hari . ', ' . date('d-m-Y', strtotime($ag['tanggal']));
    $kode = $ag['kode_kehadiran'];

    // Hitung total
    if ($kode == 'H') { $totalH++; $statusText = 'Hadir'; }
    elseif ($kode == 'S') { $totalS++; $statusText = 'Sakit'; }
    elseif ($kode == 'I') { $totalI++; $statusText = 'Izin'; }
    elseif ($kode == 'A') { $totalA++; $statusText = 'Alpa'; }
    else { $statusText = 'Belum Absen'; }

    $writer->writeSheetRow('Rekap Absen', [
        $no,
        $tglFormatted,
        'Pertemuan ' . $ag['pertemuan'],
        $ag['materi'],
        $statusText
    ]);
    $no++;
}

// Total
$writer->writeSheetRow('Rekap Absen', ['', '', '', '', '']);
$writer->writeSheetRow('Rekap Absen', ['', '', '', 'Total Hadir (H)', $totalH]);
$writer->writeSheetRow('Rekap Absen', ['', '', '', 'Total Sakit (S)', $totalS]);
$writer->writeSheetRow('Rekap Absen', ['', '', '', 'Total Izin (I)', $totalI]);
$writer->writeSheetRow('Rekap Absen', ['', '', '', 'Total Alpa (A)', $totalA]);

// Nama file
$nama_siswa = str_replace(' ', '_', $siswa['nama']);
$nama_ekskul_clean = str_replace(' ', '_', $namaEkskul);
$filename = "rekap_absen_ekskul_{$nama_ekskul_clean}_{$nama_siswa}.xlsx";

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
