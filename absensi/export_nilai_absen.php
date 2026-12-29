<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', 1);

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000); // 1 tahun
ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$koneksi_path = file_exists(__DIR__ . '/../config/koneksi.php')
    ? __DIR__ . '/../config/koneksi.php'
    : (file_exists('config/koneksi.php') ? 'config/koneksi.php' : '../config/koneksi.php');
include_once $koneksi_path;
cek_session_guru();

// Ambil parameter
if (
    !isset($_GET['kodejdwl']) || empty($_GET['kodejdwl']) ||
    !isset($_GET['tgl']) || empty($_GET['tgl'])
) {
    echo "<script>alert('Parameter tidak lengkap!'); history.back();</script>";
    exit;
}

// Normalisasi parameter
$kodejdwl   = trim(mysql_real_escape_string($_GET['kodejdwl']));
$tgl_clean  = trim(mysql_real_escape_string($_GET['tgl']));
$kode_kelas = isset($_GET['kode_kelas']) ? trim(mysql_real_escape_string($_GET['kode_kelas'])) : '';
$jam        = isset($_GET['jam']) ? trim(mysql_real_escape_string($_GET['jam'])) : '';

// Normalisasi format tanggal (tangani strip maupun slash)
$tgl_normalized = str_replace('/', '-', $tgl_clean);
$tgl_time       = strtotime($tgl_normalized);
$tgl_ymd        = $tgl_time ? date('Y-m-d', $tgl_time) : $tgl_normalized;
$tgl            = $tgl_ymd;

// ================= AMBIL JOURNAL (OPSIONAL / NON-BLOCKING) =================
$jam_filter = !empty($jam) ? " AND jam_ke='$jam'" : "";
$j = mysql_fetch_array(mysql_query("
    SELECT * FROM rb_journal_list 
    WHERE kodejdwl='$kodejdwl'
    AND (tanggal='$tgl_ymd' OR DATE(tanggal)='$tgl_ymd' OR tanggal='$tgl_clean')
    $jam_filter
    LIMIT 1
"));

if (!$j) {
    // Fallback tanpa filter jam_ke jika tidak cocok
    $j = mysql_fetch_array(mysql_query("
        SELECT * FROM rb_journal_list 
        WHERE kodejdwl='$kodejdwl'
        AND (tanggal='$tgl_ymd' OR DATE(tanggal)='$tgl_ymd' OR tanggal='$tgl_clean')
        LIMIT 1
    "));
}

// Kumpulkan seluruh kemungkinan tanggal terkait (tanggal target, parent, dan sub-agenda)
$associated_dates = array("'$tgl_ymd'");
if ($tgl_clean !== $tgl_ymd && !empty($tgl_clean)) {
    $associated_dates[] = "'$tgl_clean'";
}

if (!empty($j)) {
    if (!empty($j['tanggal'])) {
        $j_ymd = date('Y-m-d', strtotime(str_replace('/', '-', $j['tanggal'])));
        $associated_dates[] = "'$j_ymd'";
    }

    if (!empty($j['id_parent_journal'])) {
        // Kasus 1: Agenda ini adalah Sub-Agenda -> ambil tanggal Parent dan saudara Sub-Agenda lainnya
        $pj = mysql_fetch_array(mysql_query("SELECT id_journal, tanggal FROM rb_journal_list WHERE id_journal='$j[id_parent_journal]' LIMIT 1"));
        if ($pj && !empty($pj['tanggal'])) {
            $associated_dates[] = "'" . date('Y-m-d', strtotime(str_replace('/', '-', $pj['tanggal']))) . "'";
        }
    } else if (!empty($j['id_journal'])) {
        // Kasus 2: Agenda ini adalah Parent Agenda -> ambil seluruh tanggal Sub-Agenda di bawahnya
        $q_subs = mysql_query("SELECT tanggal FROM rb_journal_list WHERE id_parent_journal='$j[id_journal]'");
        if ($q_subs) {
            while ($sub_row = mysql_fetch_assoc($q_subs)) {
                if (!empty($sub_row['tanggal'])) {
                    $associated_dates[] = "'" . date('Y-m-d', strtotime(str_replace('/', '-', $sub_row['tanggal']))) . "'";
                }
            }
        }
    }
}
$associated_dates = array_unique(array_filter($associated_dates));
$dates_in_sql     = implode(',', $associated_dates);

// ================= QUERY AMBIL DATA ABSENSI =================
// 1. Query Utama: Ambil dari rb_absensi_siswa
$query = "
SELECT 
    a.kodejdwl,
    a.tanggal,
    a.nisn,
    COALESCE(s.nama, a.nisn) AS nama,
    a.kode_kehadiran,
    a.nilai_pengetahuan,
    a.nilai_keterampilan,
    a.nilai_sikap,
    a.total
FROM rb_absensi_siswa a
LEFT JOIN rb_siswa s ON (TRIM(a.nisn) = TRIM(s.nisn) OR a.nisn = s.nisn)
WHERE a.kodejdwl = '$kodejdwl'
AND (
    a.tanggal IN ($dates_in_sql)
    OR DATE(a.tanggal) IN ($dates_in_sql)
    OR DATE(a.waktu_input) = '$tgl_ymd'
)
ORDER BY COALESCE(s.nama, a.nisn) ASC
";

$result = mysql_query($query);

// 2. Query Fallback: Jika query langsung 0 baris, coba cari berdasarkan siswa di kelas tersebut
if ((!$result || mysql_num_rows($result) == 0) && !empty($kode_kelas)) {
    $query_fallback = "
    SELECT 
        a.kodejdwl,
        COALESCE(a.tanggal, '$tgl_ymd') AS tanggal,
        s.nisn,
        s.nama,
        a.kode_kehadiran,
        a.nilai_pengetahuan,
        a.nilai_keterampilan,
        a.nilai_sikap,
        a.total
    FROM rb_siswa s
    JOIN rb_absensi_siswa a ON (TRIM(s.nisn) = TRIM(a.nisn) OR s.nisn = a.nisn)
    WHERE s.kode_kelas = '$kode_kelas'
    AND a.kodejdwl = '$kodejdwl'
    AND (
        a.tanggal IN ($dates_in_sql)
        OR DATE(a.tanggal) IN ($dates_in_sql)
        OR DATE(a.waktu_input) = '$tgl_ymd'
    )
    ORDER BY s.nama ASC
    ";
    $result_fallback = mysql_query($query_fallback);
    if ($result_fallback && mysql_num_rows($result_fallback) > 0) {
        $result = $result_fallback;
    }
}

if (!$result) {
    die("Query error: " . mysql_error());
}

// ================= VALIDASI APAKAH SUDAH SIMPAN ABSEN =================
if (mysql_num_rows($result) == 0) {
    $lib_path = file_exists(__DIR__ . '/../config/library.php')
        ? __DIR__ . '/../config/library.php'
        : (file_exists('config/library.php') ? 'config/library.php' : '../config/library.php');
    include_once $lib_path;
    $pesan_warning = "Data absensi belum disimpan untuk jadwal $kodejdwl pada tanggal $tgl_ymd! Silahkan simpan absensi terlebih dahulu sebelum melakukan export data.";
    if (function_exists('show_sweetalert_warning')) {
        show_sweetalert_warning('Perhatian', $pesan_warning);
    } else {
        echo "<script>alert('$pesan_warning'); history.back();</script>";
    }
    exit;
}

// Nama file
$label = (!empty($j) && !empty($j['id_parent_journal'])) ? 'sub' : 'utama';
$base_filename = "export_absensi_{$kodejdwl}_{$tgl}_{$label}";

// Kumpulkan data ke array
$rows = array();
while ($data = mysql_fetch_assoc($result)) {
    $np = (isset($data['nilai_pengetahuan']) && is_numeric($data['nilai_pengetahuan'])) ? (int)$data['nilai_pengetahuan'] : 0;
    $nk = (isset($data['nilai_keterampilan']) && is_numeric($data['nilai_keterampilan'])) ? (int)$data['nilai_keterampilan'] : 0;
    $ns = (isset($data['nilai_sikap']) && is_numeric($data['nilai_sikap'])) ? (int)$data['nilai_sikap'] : 0;

    if (isset($data['total']) && is_numeric($data['total'])) {
        $tot = (int)$data['total'];
    } else {
        $vals = array_filter(array($np, $nk, $ns), function($v) { return $v > 0; });
        $tot  = count($vals) > 0 ? (int)round(array_sum($vals) / count($vals)) : 0;
    }

    $rows[] = array(
        'kodejdwl'           => $data['kodejdwl'],
        'tanggal'            => $data['tanggal'],
        'nisn'               => $data['nisn'],
        'nama'               => $data['nama'],
        'kode_kehadiran'     => $data['kode_kehadiran'],
        'nilai_pengetahuan'  => $np,
        'nilai_keterampilan' => $nk,
        'nilai_sikap'        => $ns,
        'total'              => $tot
    );
}

// Opsi 1: Jika ZipArchive tersedia di PHP, gunakan XLSXWriter (.xlsx)
$exported = false;
$xlsx_path = file_exists(__DIR__ . '/../Classes/xlsxwriter.class.php')
    ? __DIR__ . '/../Classes/xlsxwriter.class.php'
    : (file_exists('Classes/xlsxwriter.class.php') ? 'Classes/xlsxwriter.class.php' : '../Classes/xlsxwriter.class.php');

$exp_jenis_nilai = isset($j['jenis_nilai_quiz']) ? strtolower(trim((string)$j['jenis_nilai_quiz'])) : '';
$exp_no_instrumen = (isset($j['has_quiz']) && (int)$j['has_quiz'] === 0 && $exp_jenis_nilai === '');

if (class_exists('ZipArchive') && file_exists($xlsx_path)) {
    try {
        require_once $xlsx_path;
        $writer = new XLSXWriter();
        $writer->setAuthor('Sistem Akademik');

        if ($exp_no_instrumen) {
            $header = array(
                'Kode Jadwal' => 'string',
                'Tanggal'     => 'string',
                'NISN'        => 'string',
                'Nama'        => 'string',
                'Kehadiran'   => 'string',
                'Nilai Sikap' => 'integer',
                'Total'       => 'integer'
            );
            $writer->writeSheetHeader('Data Absensi', $header, array(
                'widths' => array(14, 14, 16, 30, 14, 15, 12),
                'font-style' => 'bold'
            ));
            foreach ($rows as $r) {
                $writer->writeSheetRow('Data Absensi', array(
                    $r['kodejdwl'],
                    $r['tanggal'],
                    $r['nisn'],
                    $r['nama'],
                    $r['kode_kehadiran'],
                    $r['nilai_sikap'],
                    $r['total']
                ));
            }
        } else {
            $header = array(
                'Kode Jadwal'        => 'string',
                'Tanggal'            => 'string',
                'NISN'               => 'string',
                'Nama'               => 'string',
                'Kehadiran'          => 'string',
                'Nilai Pengetahuan'  => 'integer',
                'Nilai Keterampilan' => 'integer',
                'Nilai Sikap'        => 'integer',
                'Total'              => 'integer'
            );

            $writer->writeSheetHeader('Data Absensi', $header, array(
                'widths' => array(14, 14, 16, 30, 14, 20, 20, 15, 12),
                'font-style' => 'bold'
            ));

            foreach ($rows as $r) {
                $writer->writeSheetRow('Data Absensi', array(
                    $r['kodejdwl'],
                    $r['tanggal'],
                    $r['nisn'],
                    $r['nama'],
                    $r['kode_kehadiran'],
                    $r['nilai_pengetahuan'],
                    $r['nilai_keterampilan'],
                    $r['nilai_sikap'],
                    $r['total']
                ));
            }
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$base_filename}.xlsx\"");
        header('Cache-Control: max-age=0');

        $writer->writeToStdOut();
        $exported = true;
        exit;
    } catch (\Exception $e) {
        $exported = false;
    }
}

// Opsi 2 (Fallback): Jika ZipArchive belum aktif di server PHP, buat file Excel (.xls) HTML Table kompatibel
if (!$exported) {
    while (ob_get_level()) {
        ob_end_clean();
    }

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"{$base_filename}.xls\"");
    header("Cache-Control: max-age=0");
    header("Pragma: no-cache");

    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:x='urn:schemas-microsoft-com:office:excel' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
<meta http-equiv='Content-Type' content='text/html; charset=utf-8'>
<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Data Absensi</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
<style>
    th { background-color: #2E7D32; color: #ffffff; padding: 8px; border: 1px solid #000; text-align: center; }
    td { padding: 6px; border: 1px solid #cccccc; }
    .text { mso-number-format:'\@'; }
</style>
</head>
<body>
<table border='1'>
    <thead>
        <tr>
            <th>Kode Jadwal</th>
            <th>Tanggal</th>
            <th>NISN</th>
            <th>Nama</th>
            <th>Kehadiran</th>" . (!$exp_no_instrumen ? "
            <th>Nilai Pengetahuan</th>
            <th>Nilai Keterampilan</th>" : "") . "
            <th>Nilai Sikap</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>";

    foreach ($rows as $r) {
        echo "<tr>
            <td class='text'>" . htmlspecialchars($r['kodejdwl']) . "</td>
            <td class='text'>" . htmlspecialchars($r['tanggal']) . "</td>
            <td class='text'>" . htmlspecialchars($r['nisn']) . "</td>
            <td>" . htmlspecialchars($r['nama']) . "</td>
            <td style='text-align:center;'>" . htmlspecialchars($r['kode_kehadiran']) . "</td>
            <td style='text-align:center;'>" . htmlspecialchars($r['nilai_pengetahuan']) . "</td>
            <td style='text-align:center;'>" . htmlspecialchars($r['nilai_keterampilan']) . "</td>
            <td style='text-align:center;'>" . htmlspecialchars($r['nilai_sikap']) . "</td>
            <td style='text-align:center;'>" . htmlspecialchars($r['total']) . "</td>
        </tr>";
    }

    echo "</tbody>
</table>
</body>
</html>";
    exit;
}
?>