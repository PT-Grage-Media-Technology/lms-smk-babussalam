<?php
date_default_timezone_set('Asia/Jakarta');
if (session_id() == '') {
    if (is_dir('/tmp')) {
        @ini_set('session.save_path', '/tmp');
    }
    @session_start();
}
include "../config/koneksi.php";
include "koku_pdf_helper.php";

$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_manager = (
    $sess_level == 'superuser' ||
    $sess_level == 'admin' ||
    $sess_level == 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) ||
    (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
);

if ($sess_id === '' && !$is_manager) {
    die('Silakan login terlebih dahulu.');
}

function koku_tgl_indo_abs_pdf($tanggal) {
    if (empty($tanggal) || $tanggal == '0000-00-00') return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $p = explode('-', substr($tanggal, 0, 10));
    if (count($p) < 3) return $tanggal;
    return intval($p[2]) . ' ' . $bulan[intval($p[1])] . ' ' . intval($p[0]);
}

function koku_range_abs_pdf($tgl_mulai, $tgl_selesai) {
    if (empty($tgl_mulai) || empty($tgl_selesai)) return '-';
    $str = koku_tgl_indo_abs_pdf($tgl_mulai) . ' s.d. ' . koku_tgl_indo_abs_pdf($tgl_selesai);
    $d1 = strtotime($tgl_mulai);
    $d2 = strtotime($tgl_selesai);
    if ($d1 && $d2 && $d2 >= $d1) {
        $hari = floor(($d2 - $d1) / 86400) + 1;
        $str .= ' (' . $hari . ' hari)';
    }
    return $str;
}

function koku_days_abs_pdf($tgl_mulai, $tgl_selesai) {
    $days = array();
    if (empty($tgl_mulai) || empty($tgl_selesai)) return $days;
    $t1 = strtotime($tgl_mulai);
    $t2 = strtotime($tgl_selesai);
    if (!$t1 || !$t2 || $t2 < $t1) return $days;
    $cur = $t1;
    $limit = 0;
    while ($cur <= $t2 && $limit < 180) {
        $days[] = date('Y-m-d', $cur);
        $cur = strtotime('+1 day', $cur);
        $limit++;
    }
    return $days;
}

$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($selected_id <= 0) {
    die('ID kegiatan kokurikuler tidak valid.');
}

$q_ke = mysql_query("SELECT k.*, kl.nama_kelas, g.nama_guru, ta.nama_tahun
    FROM rb_kokurikuler k
    LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
    LEFT JOIN rb_guru g ON k.nip_koordinator = g.nip
    LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
    WHERE k.id_kokurikuler = '$selected_id' LIMIT 1");
if (!$q_ke || mysql_num_rows($q_ke) == 0) {
    die('Data kokurikuler tidak ditemukan.');
}
$ke = mysql_fetch_assoc($q_ke);

if (!$is_manager && $ke['nip_koordinator'] !== $sess_id) {
    die('Akses ditolak. Anda bukan koordinator kegiatan ini.');
}

$iden = array();
$q_iden = mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1");
if ($q_iden) $iden = mysql_fetch_assoc($q_iden);
$nama_sekolah = isset($iden['nama_sekolah']) && $iden['nama_sekolah'] !== '' ? $iden['nama_sekolah'] : 'SMK';
$alamat_sekolah = isset($iden['alamat_sekolah']) ? $iden['alamat_sekolah'] : '';

$days = koku_days_abs_pdf($ke['tanggal_mulai'], $ke['tanggal_selesai']);
$abs_map = array();
$q_ae = mysql_query("SELECT nisn, tanggal, kode_kehadiran FROM rb_kokurikuler_absensi WHERE id_kokurikuler = '$selected_id'");
if ($q_ae) {
    while ($ra = mysql_fetch_assoc($q_ae)) {
        $abs_map[$ra['nisn']][$ra['tanggal']] = $ra['kode_kehadiran'];
    }
}

$kls_esc = mysql_real_escape_string($ke['kode_kelas']);
$siswa_pdf = array();
$q_se = mysql_query("SELECT nisn, nipd, nama FROM rb_siswa WHERE kode_kelas = '$kls_esc' AND status_siswa = 'Aktif' ORDER BY nama ASC");
if ($q_se) {
    while ($rs = mysql_fetch_assoc($q_se)) {
        $siswa_pdf[] = $rs;
    }
}

$kelas_lbl = !empty($ke['nama_kelas']) ? $ke['nama_kelas'] : $ke['kode_kelas'];
$koor_lbl = !empty($ke['nama_guru']) ? $ke['nama_guru'] : $ke['nip_koordinator'];
$ta_lbl = !empty($ke['nama_tahun']) ? $ke['nama_tahun'] : $ke['id_tahun_akademik'];
$waktu_lbl = (!empty($ke['tanggal_mulai']) && !empty($ke['tanggal_selesai']))
    ? koku_range_abs_pdf($ke['tanggal_mulai'], $ke['tanggal_selesai'])
    : $ke['waktu_pelaksanaan'];
$tot_days = count($days);

$pdf = new KokuSimplePDF();
$pdf->addPage();
$pdf->drawHeader($nama_sekolah, 'REKAPITULASI ABSENSI KEGIATAN KOKURIKULER', $alamat_sekolah);
$pdf->drawMeta(array(
    array('Nama Kegiatan', $ke['nama_kegiatan'], 'Semester', $ta_lbl),
    array('Kelas / Tingkat', $kelas_lbl . ' (Tingkat ' . $ke['tingkat'] . ' / Fase ' . $ke['fase'] . ')', 'Waktu Pelaksanaan', $waktu_lbl),
    array('Koordinator', $koor_lbl, 'Jumlah Hari', $tot_days . ' Hari Kegiatan')
));

$cw = $pdf->contentW();
$fixedRightW = 24 * 4 + 44; // H, S, I, A, % Hadir
$dayW = ($tot_days > 0) ? min(44, max(26, ($cw - 24 - 68 - 68 - 170 - $fixedRightW) / $tot_days)) : 0;
$nameW = max(140, $cw - 24 - 68 - 68 - ($dayW * $tot_days) - $fixedRightW);
$widths = array(24, 68, 68, $nameW);
foreach ($days as $d) { $widths[] = $dayW; }
$widths[] = 24; $widths[] = 24; $widths[] = 24; $widths[] = 24; $widths[] = 44;

$drawTableHeader = function() use ($pdf, $widths, $days) {
    $x = $pdf->marginL;
    $hdrBg = array(233, 236, 239);
    $h = 26;
    $pdf->drawCell($x, $pdf->y, $widths[0], $h, 'No', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[0];
    $pdf->drawCell($x, $pdf->y, $widths[1], $h, 'NISN', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[1];
    $pdf->drawCell($x, $pdf->y, $widths[2], $h, 'NIPD', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[2];
    $pdf->drawCell($x, $pdf->y, $widths[3], $h, 'Nama Siswa', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[3];
    $ci = 4;
    foreach ($days as $idx => $d) {
        $lbl = 'H' . ($idx + 1) . "\n" . date('d/m', strtotime($d));
        $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, $lbl, 6.5, true, 'C', $hdrBg, 'M');
        $x += $widths[$ci];
        $ci++;
    }
    $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, 'H', 7.5, true, 'C', array(223, 240, 216), 'M'); $x += $widths[$ci++];
    $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, 'S', 7.5, true, 'C', array(252, 248, 227), 'M'); $x += $widths[$ci++];
    $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, 'I', 7.5, true, 'C', array(217, 237, 247), 'M'); $x += $widths[$ci++];
    $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, 'A', 7.5, true, 'C', array(242, 222, 222), 'M'); $x += $widths[$ci++];
    $pdf->drawCell($x, $pdf->y, $widths[$ci], $h, '% Hadir', 7, true, 'C', $hdrBg, 'M');
    $pdf->y += $h;
};

$drawTableHeader();

$no = 1;
foreach ($siswa_pdf as $rs) {
    $nisn_e = $rs['nisn'];
    $ch = 0; $cs = 0; $ci_cnt = 0; $ca = 0;
    $rowCells = array(
        array('text' => (string)$no, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => $nisn_e, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => $rs['nipd'], 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => $rs['nama'], 'align' => 'L', 'bold' => true, 'fill' => null)
    );
    foreach ($days as $d) {
        $kd = isset($abs_map[$nisn_e][$d]) ? $abs_map[$nisn_e][$d] : '';
        $fill = null;
        if ($kd === 'H') { $ch++; $fill = array(223, 240, 216); }
        elseif ($kd === 'S') { $cs++; $fill = array(252, 248, 227); }
        elseif ($kd === 'I') { $ci_cnt++; $fill = array(217, 237, 247); }
        elseif ($kd === 'A') { $ca++; $fill = array(242, 222, 222); }
        $rowCells[] = array('text' => ($kd !== '' ? $kd : '-'), 'align' => 'C', 'bold' => ($kd !== ''), 'fill' => $fill);
    }
    $pct = ($tot_days > 0) ? round(($ch / $tot_days) * 100) . '%' : '0%';
    $rowCells[] = array('text' => (string)$ch, 'align' => 'C', 'bold' => true, 'fill' => null);
    $rowCells[] = array('text' => (string)$cs, 'align' => 'C', 'bold' => false, 'fill' => null);
    $rowCells[] = array('text' => (string)$ci_cnt, 'align' => 'C', 'bold' => false, 'fill' => null);
    $rowCells[] = array('text' => (string)$ca, 'align' => 'C', 'bold' => false, 'fill' => null);
    $rowCells[] = array('text' => $pct, 'align' => 'C', 'bold' => true, 'fill' => null);

    $rh = $pdf->measureRowHeight($rowCells, $widths, 7.5, 16);
    if ($pdf->y + $rh > $pdf->pageH - $pdf->marginB) {
        $pdf->addPage();
        $drawTableHeader();
    }
    $x = $pdf->marginL;
    foreach ($rowCells as $i => $c) {
        $pdf->drawCell($x, $pdf->y, $widths[$i], $rh, $c['text'], 7.5, $c['bold'], $c['align'], $c['fill'], 'M');
        $x += $widths[$i];
    }
    $pdf->y += $rh;
    $no++;
}

$pdf->drawSignature('Koordinator Kokurikuler,', $koor_lbl, $ke['nip_koordinator']);
$pdf->outputDownload('rekap_absensi_kokurikuler_' . $ke['nama_kegiatan'] . '.pdf');
