<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include_once __DIR__ . "/config/koneksi.php";
include_once __DIR__ . "/config/library.php";

if (!isset($_SESSION['id']) || !isset($_SESSION['level'])) {
    header("Location: index.php");
    exit;
}

$jdwl_id = isset($_GET['jdwl']) ? trim($_GET['jdwl']) : '';
$id_detail_filter = isset($_GET['id_detail']) ? (int)$_GET['id_detail'] : 0;
$is_embed = (isset($_GET['embed']) && $_GET['embed'] == '1');

$ctx = ($jdwl_id !== '') ? get_kerangka_by_jadwal($jdwl_id) : null;
if (!$ctx || !$ctx['kerangka']) {
    die("Data kerangka / rencana pembelajaran tidak ditemukan.");
}

$jadwal = $ctx['jadwal'];
$kerangka = $ctx['kerangka'];
$details = $ctx['details'];
if ($id_detail_filter > 0) {
    $filtered = array();
    foreach ($details as $dt) {
        if ((int)$dt['id_detail'] === $id_detail_filter) {
            $filtered[] = $dt;
            break;
        }
    }
    $details = $filtered;
}

if (count($details) == 0) {
    die("Belum ada item rencana pembelajaran yang dapat ditampilkan.");
}

$identitas = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users WHERE level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC LIMIT 1"));
$semester_label = (substr($jadwal['id_tahun_akademik'], -1) == '1') ? 'Ganjil' : 'Genap';
$pembuat_nama = !empty($kerangka['nama_pembuat']) ? $kerangka['nama_pembuat'] : $kerangka['nip_pembuat'];
$status_label = (isset($kerangka['status']) && $kerangka['status'] === 'final') ? 'FINAL' : 'DRAFT';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rencana Pelaksanaan Pembelajaran (RPP) - <?php echo htmlspecialchars($ctx['nama_mapel']); ?></title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            color: #000;
            margin: 0;
            padding: 18px 12px 28px 12px;
            background: #525659;
            line-height: 1.45;
        }
        .no-print {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            padding: 10px 14px;
            background: #323639;
            color: #fff;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        }
        .btn-print {
            background: #1a73e8;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
        }
        .btn-print:hover {
            background: #1558b0;
        }
        .pdf-page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 18mm 18mm 18mm 18mm;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.35);
            position: relative;
        }
        .rpp-title {
            text-align: center;
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 14px 0;
            letter-spacing: 0.3px;
        }
        .header-box {
            border: 1.5px solid #000;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .header-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-box td {
            padding: 2px 4px;
            vertical-align: top;
            font-size: 11pt;
        }
        .header-box td.lbl {
            width: 240px;
        }
        .header-box td.sep {
            width: 14px;
            text-align: center;
        }
        table.rpp-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 10.5pt;
        }
        table.rpp-table th, table.rpp-table td {
            border: 1px solid #000;
            padding: 7px 9px;
            vertical-align: top;
        }
        table.rpp-table th {
            text-align: center;
            font-weight: bold;
            background: #f2f2f2;
        }
        table.rpp-table tr {
            page-break-inside: avoid;
        }
        table.rpp-table td.col-no {
            width: 42px;
            text-align: center;
            font-weight: bold;
        }
        table.rpp-table td.col-ind {
            width: 26%;
            text-align: justify;
        }
        table.rpp-table td.col-tp {
            width: 34%;
            text-align: justify;
        }
        table.rpp-table td.col-mat {
            text-align: justify;
        }
        .materi-ol {
            margin: 0;
            padding-left: 18px;
        }
        .materi-ol li {
            margin-bottom: 2px;
        }
        .sec-title {
            font-weight: bold;
            font-size: 11pt;
            margin: 14px 0 4px 0;
        }
        .sec-body {
            margin-left: 18px;
            text-align: justify;
            font-size: 10.5pt;
        }
        table.kegiatan {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 10.5pt;
        }
        table.kegiatan th, table.kegiatan td {
            border: 1px solid #000;
            padding: 6px 9px;
            vertical-align: top;
        }
        table.kegiatan th {
            text-align: center;
            font-weight: bold;
            background: #f2f2f2;
        }
        .ttd-wrap {
            margin-top: 32px;
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
            page-break-inside: avoid;
        }
        .ttd-wrap td {
            width: 50%;
            vertical-align: top;
        }
        @media screen and (max-width: 820px) {
            .pdf-page {
                width: 100%;
                min-height: auto;
                padding: 16px 14px;
            }
            .header-box td.lbl {
                width: 140px;
            }
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .pdf-page {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            @page {
                size: A4 portrait;
                margin: 18mm;
            }
        }
    </style>
</head>
<body>
    <?php if (!$is_embed): ?>
    <div class="no-print">
        <div>
            <b>Preview RPP</b> — <?php echo htmlspecialchars($ctx['nama_mapel']); ?> (Tingkat <?php echo htmlspecialchars($ctx['tingkat']); ?>)
            <span style="background:<?php echo $status_label === 'FINAL' ? '#00a65a' : '#f39c12'; ?>; color:#fff; padding:2px 7px; border-radius:3px; font-size:11px; margin-left:6px;"><?php echo $status_label; ?></span>
            <span style="color:#ccc; margin-left:8px; font-size:12px;"><?php echo count($details); ?> Pertemuan</span>
        </div>
        <div>
            <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>
    <?php endif; ?>

    <div class="pdf-page">
        <div class="rpp-title">
            RENCANA PELAKSANAAN PEMBELAJARAN (RPP)
        </div>

        <div class="header-box">
            <table>
                <tr>
                    <td class="lbl">NAMA SEKOLAH</td>
                    <td class="sep">:</td>
                    <td><?php echo htmlspecialchars($identitas['nama_sekolah']); ?></td>
                </tr>
                <tr>
                    <td class="lbl">MATA PELAJARAN</td>
                    <td class="sep">:</td>
                    <td><?php echo htmlspecialchars($ctx['nama_mapel']); ?></td>
                </tr>
                <tr>
                    <td class="lbl">TINGKAT / SEMESTER</td>
                    <td class="sep">:</td>
                    <td>Kelas <?php echo htmlspecialchars($ctx['tingkat']); ?> / <?php echo htmlspecialchars($semester_label); ?> (<?php echo htmlspecialchars($jadwal['nama_tahun']); ?>)</td>
                </tr>
                <tr>
                    <td class="lbl">GURU PEMBUAT KERANGKA</td>
                    <td class="sep">:</td>
                    <td><?php echo htmlspecialchars($pembuat_nama); ?></td>
                </tr>
            </table>
        </div>

        <table class="rpp-table">
            <thead>
                <tr>
                    <th style="width:42px;">No</th>
                    <th>A. Capaian Pembelajaran (CP)</th>
                    <th>B. Tujuan Pembelajaran</th>
                    <th>C. Materi Pembelajaran</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $idx => $item): ?>
                    <?php
                    $materi_raw = trim((string)$item['materi']);
                    $materi_lines = array();
                    if ($materi_raw !== '') {
                        foreach (preg_split("/\r\n|\r|\n/", $materi_raw) as $ml) {
                            $ml_t = trim($ml);
                            if ($ml_t !== '') $materi_lines[] = $ml_t;
                        }
                    }
                    ?>
                    <tr>
                        <td class="col-no"><?php echo (int)$item['urutan']; ?></td>
                        <td class="col-ind">
                            <?php echo trim($item['capaian_pembelajaran']) !== '' ? nl2br(htmlspecialchars($item['capaian_pembelajaran'])) : '-'; ?>
                            <?php if (trim($item['indikator']) !== ''): ?>
                                <div style="margin-top:5px; padding-top:4px; border-top:1px dotted #888; font-size:9.5pt;">
                                    <b>Indikator:</b><br><?php echo nl2br(htmlspecialchars($item['indikator'])); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="col-tp"><?php echo nl2br(htmlspecialchars($item['tujuan_pembelajaran'])); ?></td>
                        <td class="col-mat">
                            <?php if (count($materi_lines) > 1): ?>
                                <ol class="materi-ol">
                                    <?php foreach ($materi_lines as $ml_line): ?>
                                        <li><?php echo htmlspecialchars($ml_line); ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php elseif (count($materi_lines) === 1): ?>
                                <?php echo htmlspecialchars($materi_lines[0]); ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php
        // Jika mencetak 1 pertemuan tertentu dan memiliki detail tambahan D-G, tampilkan rapi di bawah tabel
        if ($id_detail_filter > 0 && count($details) === 1):
            $single = $details[0];
        ?>
            <?php if (trim($single['strategi_pembelajaran']) !== ''): ?>
                <div class="sec-title">D. Strategi / Model Pembelajaran</div>
                <div class="sec-body"><?php echo nl2br(htmlspecialchars($single['strategi_pembelajaran'])); ?></div>
            <?php endif; ?>

            <?php if (trim($single['kegiatan_pendahuluan']) !== '' || trim($single['kegiatan_inti']) !== '' || trim($single['kegiatan_penutup']) !== ''): ?>
                <div class="sec-title">E. Kegiatan Belajar</div>
                <table class="kegiatan">
                    <thead>
                        <tr>
                            <th style="width:140px;">Kegiatan</th>
                            <th>Deskripsi Kegiatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><b>Pendahuluan</b></td>
                            <td style="text-align:justify;"><?php echo trim($single['kegiatan_pendahuluan']) !== '' ? nl2br(htmlspecialchars($single['kegiatan_pendahuluan'])) : '-'; ?></td>
                        </tr>
                        <tr>
                            <td><b>Inti</b></td>
                            <td style="text-align:justify;"><?php echo trim($single['kegiatan_inti']) !== '' ? nl2br(htmlspecialchars($single['kegiatan_inti'])) : '-'; ?></td>
                        </tr>
                        <tr>
                            <td><b>Penutup</b></td>
                            <td style="text-align:justify;"><?php echo trim($single['kegiatan_penutup']) !== '' ? nl2br(htmlspecialchars($single['kegiatan_penutup'])) : '-'; ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if (trim($single['alat_media']) !== ''): ?>
                <div class="sec-title">F. Alat dan Media Pembelajaran</div>
                <div class="sec-body"><?php echo nl2br(htmlspecialchars($single['alat_media'])); ?></div>
            <?php endif; ?>

            <?php if (trim($single['sumber_belajar']) !== ''): ?>
                <div class="sec-title">G. Sumber Pembelajaran</div>
                <div class="sec-body"><?php echo nl2br(htmlspecialchars($single['sumber_belajar'])); ?></div>
            <?php endif; ?>

            <?php if (trim($single['keterangan']) !== ''): ?>
                <div class="sec-title">Catatan Tambahan</div>
                <div class="sec-body"><?php echo nl2br(htmlspecialchars($single['keterangan'])); ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <table class="ttd-wrap">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala <?php echo htmlspecialchars($identitas['nama_sekolah']); ?>
                    <br><br><br><br>
                    <b><?php echo !empty($kepsek['nama_lengkap']) ? htmlspecialchars($kepsek['nama_lengkap']) : '......................................'; ?></b>
                </td>
                <td style="padding-left:60px;">
                    Guru Pengampu / Penyusun Kerangka
                    <br><br><br><br>
                    <b><?php echo htmlspecialchars($pembuat_nama); ?></b><br>
                    NIP: <?php echo htmlspecialchars($kerangka['nip_pembuat']); ?>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
