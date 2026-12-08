<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$xlsxwriter_path = file_exists(__DIR__ . '/../Classes/xlsxwriter.class.php')
    ? __DIR__ . '/../Classes/xlsxwriter.class.php'
    : (file_exists('Classes/xlsxwriter.class.php') ? 'Classes/xlsxwriter.class.php' : '../Classes/xlsxwriter.class.php');
if (file_exists($xlsxwriter_path)) {
    require_once $xlsxwriter_path;
}

$koneksi_path = file_exists(__DIR__ . '/../config/koneksi.php')
    ? __DIR__ . '/../config/koneksi.php'
    : (file_exists('config/koneksi.php') ? 'config/koneksi.php' : '../config/koneksi.php');
include_once $koneksi_path;
cek_session_guru();

// ================= VALIDASI =================
if (
    !isset($_GET['kodejdwl']) || 
    !isset($_GET['kode_kelas']) || 
    !isset($_GET['id_journal'])
) {
    echo "<script>document.location='../index.php';</script>";
    exit;
}

$kode_kelas = mysql_real_escape_string($_GET['kode_kelas']);
$kodejdwl   = mysql_real_escape_string($_GET['kodejdwl']);
$id_journal = mysql_real_escape_string($_GET['id_journal']);

// ================= AMBIL JOURNAL =================
$j = mysql_fetch_array(mysql_query("
    SELECT * FROM rb_journal_list 
    WHERE id_journal='$id_journal'
"));

if (!$j) {
    echo "Journal tidak ditemukan!";
    exit;
}

// ================= CEK SUB =================
$is_sub = isset($j['id_parent_journal']) 
    && $j['id_parent_journal'] != '' 
    && $j['id_parent_journal'] != 0;

$tujuan = mysql_real_escape_string($j['tujuan_pembelajaran']);

// ================= CEK GLOBAL NILAI =================
$jadwal = mysql_query("
    SELECT * FROM rb_journal_list 
    WHERE tujuan_pembelajaran='$tujuan'
");

$total_data = 0;
$sikap_kosong = 0;
$pengetahuan_kosong = 0;
$keterampilan_kosong = 0;

while ($row = mysql_fetch_assoc($jadwal)) {

    $absensi = mysql_query("
        SELECT * FROM rb_absensi_siswa 
        WHERE kodejdwl='".$row['kodejdwl']."' 
        AND tanggal='".$row['tanggal']."'
    ");

    while ($absen = mysql_fetch_assoc($absensi)) {

        $total_data++;

        if (empty($absen['nilai_sikap']) || $absen['nilai_sikap'] == 0) {
            $sikap_kosong++;
        }

        if (empty($absen['nilai_pengetahuan']) || $absen['nilai_pengetahuan'] == 0) {
            $pengetahuan_kosong++;
        }

        if (empty($absen['nilai_keterampilan']) || $absen['nilai_keterampilan'] == 0) {
            $keterampilan_kosong++;
        }
    }
}

// ================= STATUS KOLOM =================
$sikap_set = false;
$pengetahuan_set = false;
$keterampilan_set = false;

if ($is_sub && $total_data > 0) {

    if ($sikap_kosong != $total_data) {
        $sikap_set = true;
    }

    if ($pengetahuan_kosong != $total_data) {
        $pengetahuan_set = true;
    }

    if ($keterampilan_kosong != $total_data) {
        $keterampilan_set = true;
    }
}

// ================= AMBIL SISWA =================
$query = mysql_query("
    SELECT * FROM rb_siswa 
    WHERE kode_kelas='$kode_kelas' 
    AND status_siswa='Aktif'
    ORDER BY nama ASC
");

// ================= EXCEL =================
$writer = new XLSXWriter();
$writer->setAuthor('Sistem Akademik');

// ================= HEADER DINAMIS =================
$header = [
    'kodejdwl' => 'string',
    'nisn' => 'string',
    'nama' => 'string',
    'kode_kehadiran' => 'string',
];
$widths = [12, 16, 30, 18];
$nilai_cols = [];

if (!$is_sub) {

    $header['nilai_pengetahuan'] = 'integer';
    $header['nilai_keterampilan'] = 'integer';
    $header['nilai_sikap'] = 'integer';
    $widths[] = 20;
    $widths[] = 20;
    $widths[] = 15;
    $nilai_cols = ['E', 'F', 'G'];

} else {
    $col_letters = ['E', 'F', 'G'];
    $col_idx = 0;

    if (!$pengetahuan_set) {
        $header['nilai_pengetahuan'] = 'integer';
        $widths[] = 20;
        $nilai_cols[] = $col_letters[$col_idx++];
    }

    if (!$keterampilan_set) {
        $header['nilai_keterampilan'] = 'integer';
        $widths[] = 20;
        $nilai_cols[] = $col_letters[$col_idx++];
    }

    if (!$sikap_set) {
        $header['nilai_sikap'] = 'integer';
        $widths[] = 15;
        $nilai_cols[] = $col_letters[$col_idx++];
    }
}

$writer->writeSheetHeader('Format Absensi', $header, [
    'widths' => $widths,
    'font-style' => 'bold',
]);

// ================= LOOP SISWA =================
$jumlah_siswa = 0;
while ($siswa = mysql_fetch_assoc($query)) {
    $jumlah_siswa++;

    $row = [
        $kodejdwl,
        $siswa['nisn'],
        $siswa['nama'],
        ''
    ];

    if (!$is_sub) {

        $row[] = 0;
        $row[] = 0;
        $row[] = 0;

    } else {

        if (!$pengetahuan_set) {
            $row[] = 0;
        }

        if (!$keterampilan_set) {
            $row[] = 0;
        }

        if (!$sikap_set) {
            $row[] = 0;
        }
    }

    $writer->writeSheetRow('Format Absensi', $row);
}

// ================= INJECT EXCEL DATA VALIDATION (DROPDOWN & RANGE 0-100) =================
$last_row = max(2, $jumlah_siswa + 1);
$tmp_file = tempnam(sys_get_temp_dir(), 'absensi_xlsx_');
$writer->writeToFile($tmp_file);

if (class_exists('ZipArchive') && file_exists($tmp_file)) {
    $zip = new ZipArchive();
    if ($zip->open($tmp_file) === true) {
        $sheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet_xml !== false) {
            $validations = [];

            // 1. Dropdown Kode Kehadiran (H, S, I, A) pada kolom D
            $validations[] = '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1"'
                . ' promptTitle="Kode Kehadiran"'
                . ' prompt="Pilih kode kehadiran: H (Hadir), S (Sakit), I (Izin), A (Alpa)"'
                . ' errorTitle="Input Tidak Valid"'
                . ' error="Silakan pilih salah satu dari dropdown: H, S, I, atau A."'
                . ' sqref="D2:D' . $last_row . '">'
                . '<formula1>&quot;H,S,I,A&quot;</formula1>'
                . '</dataValidation>';

            // 2. Validasi Nilai 0 - 100 pada kolom nilai yang aktif
            if (!empty($nilai_cols)) {
                $first_col = $nilai_cols[0];
                $last_col  = $nilai_cols[count($nilai_cols) - 1];
                $sqref_nilai = $first_col . '2:' . $last_col . $last_row;

                $validations[] = '<dataValidation type="whole" operator="between" allowBlank="1" showInputMessage="1" showErrorMessage="1"'
                    . ' promptTitle="Rentang Nilai"'
                    . ' prompt="Masukkan nilai angka bulat antara 0 sampai 100 (default 0)"'
                    . ' errorTitle="Nilai Tidak Valid"'
                    . ' error="Nilai harus berupa angka antara 0 sampai 100."'
                    . ' sqref="' . $sqref_nilai . '">'
                    . '<formula1>0</formula1>'
                    . '<formula2>100</formula2>'
                    . '</dataValidation>';
            }

            $dv_xml = '<dataValidations count="' . count($validations) . '">' . implode('', $validations) . '</dataValidations>';

            // Sisipkan sebelum <printOptions sesuai urutan skema OOXML
            if (strpos($sheet_xml, '<printOptions') !== false) {
                $sheet_xml = str_replace('<printOptions', $dv_xml . '<printOptions', $sheet_xml);
            } elseif (strpos($sheet_xml, '<pageMargins') !== false) {
                $sheet_xml = str_replace('<pageMargins', $dv_xml . '<pageMargins', $sheet_xml);
            } else {
                $sheet_xml = str_replace('</worksheet>', $dv_xml . '</worksheet>', $sheet_xml);
            }

            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet_xml);
        }
        $zip->close();
    }
}

// ================= OUTPUT =================
while (ob_get_level()) ob_end_clean();

$filename = "format_absensi_".$kodejdwl.".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');
header('Content-Length: ' . filesize($tmp_file));

readfile($tmp_file);
@unlink($tmp_file);
exit;