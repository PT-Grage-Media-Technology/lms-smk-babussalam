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

function koku_tgl_indo_pdf($tanggal) {
    if (empty($tanggal) || $tanggal == '0000-00-00') return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $p = explode('-', substr($tanggal, 0, 10));
    if (count($p) < 3) return $tanggal;
    return intval($p[2]) . ' ' . $bulan[intval($p[1])] . ' ' . intval($p[0]);
}

function koku_range_pdf($tgl_mulai, $tgl_selesai) {
    if (empty($tgl_mulai) || empty($tgl_selesai)) return '-';
    $str = koku_tgl_indo_pdf($tgl_mulai) . ' s.d. ' . koku_tgl_indo_pdf($tgl_selesai);
    $d1 = strtotime($tgl_mulai);
    $d2 = strtotime($tgl_selesai);
    if ($d1 && $d2 && $d2 >= $d1) {
        $hari = floor(($d2 - $d1) / 86400) + 1;
        $str .= ' (' . $hari . ' hari)';
    }
    return $str;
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

$aspek_exp = array();
$q_ae = mysql_query("SELECT * FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$selected_id' ORDER BY urutan ASC, id_aspek ASC");
if ($q_ae) {
    while ($rae = mysql_fetch_assoc($q_ae)) {
        $aspek_exp[] = $rae;
    }
}

$nilai_exp = array();
$q_ne = mysql_query("SELECT * FROM rb_kokurikuler_nilai WHERE id_kokurikuler = '$selected_id'");
if ($q_ne) {
    while ($rne = mysql_fetch_assoc($q_ne)) {
        $nilai_exp[$rne['nisn']][$rne['id_aspek']] = $rne;
    }
}

$abs_exp = array();
$q_abse = mysql_query("SELECT nisn, kode_kehadiran, COUNT(*) AS jml FROM rb_kokurikuler_absensi WHERE id_kokurikuler = '$selected_id' GROUP BY nisn, kode_kehadiran");
if ($q_abse) {
    while ($rabe = mysql_fetch_assoc($q_abse)) {
        $abs_exp[$rabe['nisn']][$rabe['kode_kehadiran']] = intval($rabe['jml']);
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
    ? koku_range_pdf($ke['tanggal_mulai'], $ke['tanggal_selesai'])
    : $ke['waktu_pelaksanaan'];

$pdf = new KokuSimplePDF();
$pdf->addPage();
$pdf->drawHeader($nama_sekolah, 'DAFTAR NILAI & CAPAIAN KOKURIKULER', $alamat_sekolah);
$pdf->drawMeta(array(
    array('Nama Kegiatan', $ke['nama_kegiatan'], 'Semester', $ta_lbl),
    array('Kelas / Tingkat', $kelas_lbl . ' (Tingkat ' . $ke['tingkat'] . ' / Fase ' . $ke['fase'] . ')', 'Waktu Pelaksanaan', $waktu_lbl),
    array('Koordinator', $koor_lbl, 'Jumlah Siswa', count($siswa_pdf) . ' Siswa Aktif')
));

$cw = $pdf->contentW();
$widths = array(24, 68, 138, 22, 22, 22, 22);
$fixedW = array_sum($widths);
$numAsp = count($aspek_exp);
$aspW = ($numAsp > 0) ? max(70, ($cw - $fixedW) / $numAsp) : 0;
foreach ($aspek_exp as $ae) {
    $widths[] = $aspW;
}

$drawTableHeader = function() use ($pdf, $widths, $aspek_exp) {
    $x = $pdf->marginL;
    $hdrBg = array(233, 236, 239);
    $h = 26;
    $pdf->drawCell($x, $pdf->y, $widths[0], $h, 'No', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[0];
    $pdf->drawCell($x, $pdf->y, $widths[1], $h, 'NISN', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[1];
    $pdf->drawCell($x, $pdf->y, $widths[2], $h, 'Nama Siswa', 7.5, true, 'C', $hdrBg, 'M'); $x += $widths[2];
    $pdf->drawCell($x, $pdf->y, $widths[3], $h, 'H', 7.5, true, 'C', array(223, 240, 216), 'M'); $x += $widths[3];
    $pdf->drawCell($x, $pdf->y, $widths[4], $h, 'S', 7.5, true, 'C', array(252, 248, 227), 'M'); $x += $widths[4];
    $pdf->drawCell($x, $pdf->y, $widths[5], $h, 'I', 7.5, true, 'C', array(217, 237, 247), 'M'); $x += $widths[5];
    $pdf->drawCell($x, $pdf->y, $widths[6], $h, 'A', 7.5, true, 'C', array(242, 222, 222), 'M'); $x += $widths[6];
    foreach ($aspek_exp as $idx => $ae) {
        $pdf->drawCell($x, $pdf->y, $widths[7 + $idx], $h, $ae['nama_aspek'], 7, true, 'C', $hdrBg, 'M');
        $x += $widths[7 + $idx];
    }
    $pdf->y += $h;
};

$drawTableHeader();

$no = 1;
foreach ($siswa_pdf as $rs) {
    $nisn_e = $rs['nisn'];
    $ch = isset($abs_exp[$nisn_e]['H']) ? $abs_exp[$nisn_e]['H'] : 0;
    $cs = isset($abs_exp[$nisn_e]['S']) ? $abs_exp[$nisn_e]['S'] : 0;
    $ci = isset($abs_exp[$nisn_e]['I']) ? $abs_exp[$nisn_e]['I'] : 0;
    $ca = isset($abs_exp[$nisn_e]['A']) ? $abs_exp[$nisn_e]['A'] : 0;

    $rowCells = array(
        array('text' => (string)$no, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => $nisn_e, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => $rs['nama'], 'align' => 'L', 'bold' => true, 'fill' => null),
        array('text' => (string)$ch, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => (string)$cs, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => (string)$ci, 'align' => 'C', 'bold' => false, 'fill' => null),
        array('text' => (string)$ca, 'align' => 'C', 'bold' => false, 'fill' => null)
    );
    foreach ($aspek_exp as $ae) {
        $ida = intval($ae['id_aspek']);
        $nd = isset($nilai_exp[$nisn_e][$ida]) ? $nilai_exp[$nisn_e][$ida] : null;
        $pred = $nd ? trim($nd['predikat']) : '';
        $desc = $nd ? trim($nd['deskripsi']) : '';
        $fill = null;
        if ($pred === 'Sangat Baik') $fill = array(223, 240, 216);
        elseif ($pred === 'Baik') $fill = array(217, 237, 247);
        elseif ($pred === 'Cukup') $fill = array(252, 248, 227);
        elseif ($pred === 'Kurang') $fill = array(242, 222, 222);
        $cellTxt = ($pred !== '') ? ($desc !== '' ? $pred . "\n" . $desc : $pred) : '-';
        $rowCells[] = array('text' => $cellTxt, 'align' => 'L', 'bold' => false, 'fill' => $fill);
    }

    $rh = $pdf->measureRowHeight($rowCells, $widths, 7, 16);
    if ($pdf->y + $rh > $pdf->pageH - $pdf->marginB) {
        $pdf->addPage();
        $drawTableHeader();
    }
    $x = $pdf->marginL;
    foreach ($rowCells as $i => $c) {
        $pdf->drawCell($x, $pdf->y, $widths[$i], $rh, $c['text'], 7, $c['bold'], $c['align'], $c['fill'], 'M');
        $x += $widths[$i];
    }
    $pdf->y += $rh;
    $no++;
}

$pdf->drawSignature('Koordinator Kokurikuler,', $koor_lbl, $ke['nip_koordinator']);
$pdf->outputDownload('nilai_kokurikuler_' . $ke['nama_kegiatan'] . '.pdf');
