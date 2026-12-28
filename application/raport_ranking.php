<?php
// --- Ambil semester aktif dari rb_tahun_akademik (fallback ke id terbaru)
$qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1");
if (!$qTahunAktif || mysql_num_rows($qTahunAktif) == 0) {
    $qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
}
$tahunAktif = mysql_fetch_assoc($qTahunAktif);

$selectedTahun = null;
if (isset($_GET['tahun']) && $_GET['tahun'] !== '') {
    $tahunParamEsc = mysql_real_escape_string($_GET['tahun']);
    $qTahunParam = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$tahunParamEsc' LIMIT 1");
    if ($qTahunParam && mysql_num_rows($qTahunParam) > 0) {
        $selectedTahun = mysql_fetch_assoc($qTahunParam);
    }
}
if (!$selectedTahun) {
    $selectedTahun = $tahunAktif;
}
$filterTahun = $selectedTahun['id_tahun_akademik'];
$namaSemester = $selectedTahun['nama_tahun'];
$tahunEsc = mysql_real_escape_string($filterTahun);

// --- Cek kelas yang diwalikan oleh guru yang login
$userIdEsc = mysql_real_escape_string(isset($_SESSION['id']) ? $_SESSION['id'] : '');
$qWaliKelas = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas WHERE nip='$userIdEsc' ORDER BY nama_kelas ASC");
$isWaliKelas = ($qWaliKelas && mysql_num_rows($qWaliKelas) > 0);

$kelasOptions = array();
if ($isWaliKelas) {
    while ($wk = mysql_fetch_assoc($qWaliKelas)) {
        $kelasOptions[] = $wk;
    }
} else {
    $qAllKelas = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
    while ($ak = mysql_fetch_assoc($qAllKelas)) {
        $kelasOptions[] = $ak;
    }
}

$filterKelas = isset($_GET['kelas']) ? $_GET['kelas'] : '';
if ($filterKelas === '' && count($kelasOptions) > 0) {
    $filterKelas = $kelasOptions[0]['kode_kelas'];
}
$kelasEsc = mysql_real_escape_string($filterKelas);

$namaKelas = '';
foreach ($kelasOptions as $opt) {
    if ($opt['kode_kelas'] == $filterKelas) {
        $namaKelas = $opt['nama_kelas'];
        break;
    }
}
if ($namaKelas === '' && $filterKelas !== '') {
    $dKls = mysql_fetch_assoc(mysql_query("SELECT nama_kelas FROM rb_kelas WHERE kode_kelas='$kelasEsc' LIMIT 1"));
    if ($dKls) {
        $namaKelas = $dKls['nama_kelas'];
    }
}

// --- Hitung data ranking siswa
$rankingList = array();
$totalMapel = 0;

if ($filterKelas !== '' && $filterTahun !== '') {
    // Daftar seluruh jadwal mapel diurutkan sesuai urutan raport (per kelompok mapel, lalu urutan, agama khusus di akhir)
    $mapelList = array();
    $qMapel = mysql_query("
        SELECT a.kodejdwl, b.kode_pelajaran, b.namamatapelajaran
        FROM rb_jadwal_pelajaran a
        JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
        LEFT JOIN rb_kelompok_mata_pelajaran k ON b.id_kelompok_mata_pelajaran = k.id_kelompok_mata_pelajaran
        WHERE a.kode_kelas = '$kelasEsc'
          AND a.id_tahun_akademik = '$tahunEsc'
        ORDER BY (CASE WHEN b.is_agama_khusus = 'Ya' THEN 1 ELSE 0 END) ASC,
                 b.id_kelompok_mata_pelajaran ASC,
                 b.urutan ASC,
                 b.namamatapelajaran ASC
    ");
    if ($qMapel) {
        while ($mRow = mysql_fetch_assoc($qMapel)) {
            $mapelList[$mRow['kodejdwl']] = array(
                'kode_pelajaran' => $mRow['kode_pelajaran'],
                'nama' => $mRow['namamatapelajaran']
            );
        }
    }
    $totalMapel = count($mapelList);

    // Preload nilai akhir terbaru per (kodejdwl, nisn) dari rb_nilai_pengetahuan
    $nilaiMap = array();
    if ($totalMapel > 0) {
        $jdwlIds = array();
        foreach (array_keys($mapelList) as $jid) {
            $jdwlIds[] = "'" . mysql_real_escape_string($jid) . "'";
        }
        $inJdwl = implode(',', $jdwlIds);
        $qNilai = mysql_query("
            SELECT np.kodejdwl, np.nisn, np.nilai_akhir
            FROM rb_nilai_pengetahuan np
            JOIN (
                SELECT kodejdwl, nisn, MAX(id_nilai_pengetahuan) AS max_id
                FROM rb_nilai_pengetahuan
                WHERE kodejdwl IN ($inJdwl)
                GROUP BY kodejdwl, nisn
            ) latest ON np.id_nilai_pengetahuan = latest.max_id
        ");
        if ($qNilai) {
            while ($nRow = mysql_fetch_assoc($qNilai)) {
                $nilaiMap[$nRow['nisn']][$nRow['kodejdwl']] = (float)$nRow['nilai_akhir'];
            }
        }
    }

    // Ambil seluruh siswa aktif di kelas ini
    $qSiswa = mysql_query("
        SELECT a.nisn, a.nipd, a.nama, b.jenis_kelamin
        FROM rb_siswa a
        LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin = b.id_jenis_kelamin
        WHERE a.kode_kelas = '$kelasEsc'
          AND a.status_siswa = 'Aktif'
        ORDER BY a.nama ASC
    ");

    $withScore = array();
    $withoutScore = array();

    if ($qSiswa) {
        while ($s = mysql_fetch_assoc($qSiswa)) {
            $totalNilai = 0;
            $jumlahDinilai = 0;
            $nisn = $s['nisn'];

            $nilaiPerMapel = array();
            if (isset($nilaiMap[$nisn])) {
                foreach ($mapelList as $jid => $mInfo) {
                    $val = isset($nilaiMap[$nisn][$jid]) ? (float)$nilaiMap[$nisn][$jid] : 0;
                    $nilaiPerMapel[$jid] = $val;
                    if ($val > 0) {
                        $totalNilai += $val;
                        $jumlahDinilai++;
                    }
                }
            }

            $rataRata = ($jumlahDinilai > 0) ? ($totalNilai / $jumlahDinilai) : 0;

            $item = array(
                'nisn' => $s['nisn'],
                'nipd' => $s['nipd'],
                'nama' => $s['nama'],
                'jk' => ($s['jenis_kelamin'] == 'Laki-laki' ? 'L' : ($s['jenis_kelamin'] == 'Perempuan' ? 'P' : '-')),
                'nilai_mapel' => $nilaiPerMapel,
                'total_nilai' => $totalNilai,
                'rata_rata' => $rataRata,
                'jumlah_dinilai' => $jumlahDinilai
            );

            if ($totalNilai > 0) {
                $withScore[] = $item;
            } else {
                $withoutScore[] = $item;
            }
        }
    }

    // Urutkan siswa bernilai dari terbesar ke terkecil (total nilai, lalu rata-rata, lalu nama secara alfabet)
    usort($withScore, function ($a, $b) {
        if ($b['total_nilai'] != $a['total_nilai']) {
            return ($b['total_nilai'] > $a['total_nilai']) ? 1 : -1;
        }
        if ($b['rata_rata'] != $a['rata_rata']) {
            return ($b['rata_rata'] > $a['rata_rata']) ? 1 : -1;
        }
        return strcasecmp(trim($a['nama']), trim($b['nama']));
    });

    // Beri peringkat berurutan tanpa nomor ganda (tie-breaker sudah diurutkan berdasarkan alfabet)
    foreach ($withScore as $idx => &$row) {
        $row['rank'] = $idx + 1;
        $row['keterangan'] = '';
    }
    unset($row);

    // Urutkan juga siswa yang belum memiliki nilai berdasarkan alfabet nama
    usort($withoutScore, function ($a, $b) {
        return strcasecmp(trim($a['nama']), trim($b['nama']));
    });

    foreach ($withoutScore as &$row) {
        $row['rank'] = '-';
        $row['keterangan'] = 'nilai belum di input';
    }
    unset($row);

    $rankingList = array_merge($withScore, $withoutScore);
}
?>

<style>
    @page {
        size: A4 portrait;
        margin: 0;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table-responsive > .table-ranking > thead > tr > th.col-mapel,
    .table-ranking th.col-mapel {
        font-size: 11px;
        min-width: 115px;
        max-width: 155px;
        width: 125px;
        padding: 6px 8px;
        vertical-align: middle;
        text-align: center;
        white-space: normal !important;
        word-wrap: break-word;
        overflow-wrap: break-word;
        word-break: break-word;
        line-height: 1.25;
    }

    .table-ranking td.col-nama-siswa {
        white-space: nowrap;
    }

    .table-ranking.hide-mapel .col-mapel-group,
    .table-ranking.hide-mapel .col-mapel-row,
    .table-ranking.hide-mapel .col-mapel-cell {
        display: none !important;
    }

    .table-ranking.hide-mapel th[rowspan="2"] {
        vertical-align: middle;
    }

    /* --- Leaderboard Top 3 Podium (Tema terang AdminLTE / LMS Diponegoro, hanya desktop >= 992px) --- */
    .ranking-podium-wrap {
        background: #f9fafc;
        border: 1px solid #d2d6de;
        border-top: 3px solid #3c8dbc;
        border-radius: 6px;
        padding: 18px 24px 24px;
        margin-bottom: 18px;
        color: #333333;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    }

    .ranking-podium-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e5e9ee;
    }

    .ranking-podium-kicker {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #3c8dbc;
        margin-bottom: 2px;
    }

    .ranking-podium-title {
        font-size: 20px;
        font-weight: 700;
        color: #222d32;
        margin: 0;
        line-height: 1.2;
    }

    .ranking-podium-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #e8f4fc;
        color: #2f6f9f;
        border: 1px solid #c5dff2;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 999px;
    }

    .ranking-podium-grid {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 18px;
        padding-top: 18px;
    }

    .podium-card {
        position: relative;
        width: 200px;
        border-radius: 10px;
        padding: 22px 14px 18px;
        text-align: center;
        background: #ffffff;
        border: 1px solid #d2d6de;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        box-sizing: border-box;
    }

    .podium-card.rank-1 {
        background: linear-gradient(180deg, #fffdf2 0%, #fff7d6 100%);
        border: 2px solid #f0ad4e;
        min-height: 235px;
        padding-top: 26px;
        box-shadow: 0 4px 12px rgba(240, 173, 78, 0.22);
    }

    .podium-card.rank-2 {
        background: linear-gradient(180deg, #f8fafc 0%, #edf2f7 100%);
        border: 1.5px solid #94a3b8;
        min-height: 205px;
    }

    .podium-card.rank-3 {
        background: linear-gradient(180deg, #fdf8f3 0%, #f5e6d8 100%);
        border: 1.5px solid #c88d55;
        min-height: 195px;
    }

    .podium-crown {
        position: absolute;
        top: -26px;
        left: 50%;
        transform: translateX(-50%);
        width: 28px;
        height: 22px;
        color: #f39c12;
    }

    .podium-rank-badge {
        position: absolute;
        top: -12px;
        right: -10px;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #3c8dbc;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    }

    .podium-card.rank-1 .podium-rank-badge {
        background: #f39c12;
    }

    .podium-card.rank-2 .podium-rank-badge {
        background: #64748b;
    }

    .podium-card.rank-3 .podium-rank-badge {
        background: #a46431;
    }

    .podium-avatar {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: #3c8dbc;
        color: #ffffff;
        font-size: 22px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 14px;
        box-shadow: 0 0 0 3px #ffffff, 0 2px 6px rgba(60, 141, 188, 0.25);
    }

    .podium-card.rank-1 .podium-avatar {
        background: #f39c12;
        box-shadow: 0 0 0 3px #ffffff, 0 2px 6px rgba(243, 156, 18, 0.35);
    }

    .podium-card.rank-2 .podium-avatar {
        background: #64748b;
    }

    .podium-card.rank-3 .podium-avatar {
        background: #a46431;
    }

    .podium-name {
        font-size: 13px;
        font-weight: 700;
        color: #222d32;
        margin-bottom: 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .podium-score {
        font-size: 26px;
        font-weight: 800;
        color: #222d32;
        line-height: 1.1;
    }

    .podium-score-unit {
        font-size: 11px;
        font-weight: 600;
        color: #6b7280;
        margin-left: 3px;
    }

    .podium-meta {
        font-size: 11px;
        color: #555555;
        margin-top: 6px;
        line-height: 1.3;
    }

    @media (max-width: 991px) {
        .ranking-podium-wrap {
            display: none !important;
        }
    }

    @media (max-width: 767px) {
        .table-ranking {
            font-size: 12px;
        }

        .table-responsive > .table-ranking > thead > tr > th.col-mapel,
        .table-ranking th.col-mapel {
            min-width: 120px !important;
            max-width: 150px !important;
            width: 125px !important;
            font-size: 10.5px;
            padding: 6px 8px;
            white-space: normal !important;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .table-ranking td {
            padding: 6px 8px;
        }
    }

    @media print {
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .main-header,
        .main-sidebar,
        .main-footer,
        .content-header,
        .box-header,
        .no-print {
            display: none !important;
        }

        .wrapper,
        .content-wrapper,
        .content,
        .box,
        .box-body,
        .col-xs-12 {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            float: none !important;
        }

        .print-area {
            padding: 10mm 12mm;
            box-sizing: border-box;
        }

        .table-responsive {
            overflow: visible !important;
        }

        .print-ranking-title {
            display: block !important;
            text-align: center;
            margin-bottom: 10px;
        }

        .print-ranking-title h3 {
            margin: 0 0 3px 0;
            font-size: 16px;
            font-weight: bold;
        }

        .print-ranking-title p {
            margin: 0;
            font-size: 11px;
        }

        .table-ranking {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 10px !important;
            line-height: 1.25 !important;
        }

        .table-ranking th,
        .table-ranking td {
            border: 1px solid #000 !important;
            padding: 4px 6px !important;
            vertical-align: middle !important;
        }

        .table-ranking td.col-nama-siswa {
            white-space: nowrap;
        }

        .table-ranking th {
            background: #f2f2f2 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .table-ranking .col-mapel-group,
        .table-ranking .col-mapel-row,
        .table-ranking .col-mapel-cell,
        .table-ranking .col-keterangan {
            display: none !important;
        }
    }

    .ranking-table-toolbar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }

    .print-ranking-title {
        display: none;
    }
</style>

<div class="col-xs-12">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">Ranking Siswa Kelas <strong><?php echo htmlspecialchars($namaKelas); ?></strong> - <?php echo htmlspecialchars($namaSemester); ?></h3>
            <form style="margin-right:5px; margin-top:0px" class="pull-right form-inline no-print" action="" method="GET">
                <input type="hidden" name="view" value="rankingsiswa">

                <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
                    <?php
                    $qTahunList = mysql_query("SELECT id_tahun_akademik, nama_tahun, aktif FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                    while ($t = mysql_fetch_assoc($qTahunList)) {
                        $sel = ($filterTahun == $t['id_tahun_akademik']) ? 'selected' : '';
                        $labelAktif = ($t['aktif'] == 'Ya') ? ' (Aktif)' : '';
                        echo "<option value='{$t['id_tahun_akademik']}' $sel>{$t['nama_tahun']}$labelAktif</option>";
                    }
                    ?>
                </select>

                <select name="kelas" class="form-control input-sm" onchange="this.form.submit()">
                    <?php
                    foreach ($kelasOptions as $k) {
                        $sel = ($filterKelas == $k['kode_kelas']) ? 'selected' : '';
                        echo "<option value='{$k['kode_kelas']}' $sel>{$k['kode_kelas']} - {$k['nama_kelas']}</option>";
                    }
                    ?>
                </select>

                <button type="button" id="btnExportPdf" class="btn btn-danger btn-sm" onclick="exportRankingPdf()">
                    <i class="fa fa-file-pdf-o"></i> PDF
                </button>

                <button type="button" class="btn btn-success btn-sm" onclick="window.print()">
                    <i class="fa fa-print"></i> Print
                </button>
            </form>
        </div>

        <div class="box-body print-area">
            <div class="print-ranking-title">
                <h3>Ranking Siswa Kelas <?php echo htmlspecialchars($namaKelas); ?></h3>
                <p><?php echo htmlspecialchars($namaSemester); ?></p>
            </div>

            <?php
            // Tampilkan Podium Top 3 (hanya untuk siswa yang sudah memiliki nilai > 0, dan hanya tampil di desktop/laptop)
            $top3 = array();
            foreach ($rankingList as $cand) {
                if ($cand['total_nilai'] > 0 && count($top3) < 3) {
                    $top3[] = $cand;
                }
            }
            if (!empty($top3)) {
                $podiumOrder = array();
                if (isset($top3[1])) $podiumOrder[] = array('pos' => 2, 'data' => $top3[1]);
                if (isset($top3[0])) $podiumOrder[] = array('pos' => 1, 'data' => $top3[0]);
                if (isset($top3[2])) $podiumOrder[] = array('pos' => 3, 'data' => $top3[2]);
            ?>
            <div class="ranking-podium-wrap no-print">
                <div class="ranking-podium-header">
                    <div>
                        <div class="ranking-podium-kicker">LEADERBOARD</div>
                        <h4 class="ranking-podium-title">Top Peringkat</h4>
                    </div>
                    <span class="ranking-podium-pill"><i class="fa fa-bar-chart"></i> Top 3</span>
                </div>
                <div class="ranking-podium-grid">
                    <?php foreach ($podiumOrder as $p) {
                        $pd = $p['data'];
                        $pos = $p['pos'];
                        $namaClean = trim($pd['nama']);
                        $initial = ($namaClean !== '') ? strtoupper(substr($namaClean, 0, 1)) : '?';
                        $totalPodium = number_format($pd['total_nilai'], 0, ',', '.');
                        $rataPodium = number_format($pd['rata_rata'], 2, ',', '.');
                        $badgeRank = '#' . $pd['rank'];
                    ?>
                        <div class="podium-card rank-<?php echo $pos; ?>">
                            <?php if ($pos === 1) { ?>
                                <svg class="podium-crown" viewBox="0 0 24 20" fill="currentColor" aria-hidden="true">
                                    <path d="M2 16L0 4l6.5 5L12 1l5.5 8L24 4l-2 12H2zm0 2h20v2H2v-2z"/>
                                </svg>
                            <?php } ?>
                            <span class="podium-rank-badge"><?php echo $badgeRank; ?></span>
                            <div class="podium-avatar"><?php echo htmlspecialchars($initial); ?></div>
                            <div class="podium-name" title="<?php echo htmlspecialchars($namaClean); ?>"><?php echo htmlspecialchars($namaClean); ?></div>
                            <div class="podium-score"><?php echo $totalPodium; ?><span class="podium-score-unit">nilai</span></div>
                            <div class="podium-meta">Rata-rata <?php echo $rataPodium; ?><br><?php echo $pd['jumlah_dinilai']; ?>/<?php echo $totalMapel; ?> mapel dinilai</div>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>

            <?php if ($totalMapel > 0) { ?>
            <div class="ranking-table-toolbar no-print">
                <button type="button" id="btnToggleMapel" class="btn btn-default btn-sm" onclick="toggleNilaiMapel()">
                    <i class="fa fa-eye-slash"></i> <span id="lblToggleMapel">Sembunyikan Nilai Mapel</span>
                </button>
            </div>
            <?php } ?>

            <div class="table-responsive">
                <table id="tableRankingSiswa" class="table table-bordered table-striped table-hover table-ranking">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width:55px; text-align:center; vertical-align:middle;">Rank</th>
                            <th rowspan="2" style="width:90px; text-align:center; vertical-align:middle;">NISN</th>
                            <th rowspan="2" style="min-width:170px; vertical-align:middle;">Nama Siswa</th>
                            <th rowspan="2" style="width:35px; text-align:center; vertical-align:middle;">JK</th>
                            <?php if ($totalMapel > 0) { ?>
                                <th colspan="<?php echo $totalMapel; ?>" class="col-mapel-group" style="text-align:center;">Nilai Akhir Mata Pelajaran</th>
                            <?php } ?>
                            <th rowspan="2" style="width:70px; text-align:center; vertical-align:middle;">Total</th>
                            <th rowspan="2" style="width:70px; text-align:center; vertical-align:middle;">Rata-rata</th>
                            <th rowspan="2" class="col-keterangan" style="width:130px; text-align:center; vertical-align:middle;">Keterangan</th>
                        </tr>
                        <?php if ($totalMapel > 0) { ?>
                            <tr class="col-mapel-row">
                                <?php foreach ($mapelList as $jid => $mInfo) { ?>
                                    <th class="col-mapel col-mapel-cell"><?php echo htmlspecialchars($mInfo['nama']); ?></th>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </thead>
                    <tbody>
                        <?php
                        $colspan = 7 + $totalMapel;
                        if (empty($rankingList)) {
                            echo "<tr><td colspan='$colspan' align='center' style='padding:25px; color:#888;'>Tidak ada data siswa aktif pada kelas ini.</td></tr>";
                        } else {
                            foreach ($rankingList as $row) {
                                $totalView = ($row['total_nilai'] > 0) ? number_format($row['total_nilai'], 0, ',', '.') : '0';
                                $rataView = ($row['total_nilai'] > 0) ? number_format($row['rata_rata'], 2, ',', '.') : '0';
                                $ketHtml = ($row['keterangan'] !== '')
                                    ? "<span class='label label-danger'>nilai belum di input</span>"
                                    : ($totalMapel > 0 && $row['jumlah_dinilai'] < $totalMapel
                                        ? "<span class='label label-warning' title='{$row['jumlah_dinilai']} dari $totalMapel mapel'>belum lengkap ({$row['jumlah_dinilai']}/$totalMapel)</span>"
                                        : "<span class='label label-success'>Lengkap</span>");
                                echo "<tr>
                                        <td align='center'><strong>{$row['rank']}</strong></td>
                                        <td align='center'>" . htmlspecialchars($row['nisn']) . "</td>
                                        <td class='col-nama-siswa'>" . htmlspecialchars($row['nama']) . "</td>
                                        <td align='center'>{$row['jk']}</td>";
                                if ($totalMapel > 0) {
                                    foreach ($mapelList as $jid => $mInfo) {
                                        $nVal = isset($row['nilai_mapel'][$jid]) ? (float)$row['nilai_mapel'][$jid] : 0;
                                        $nView = ($nVal > 0) ? number_format($nVal, 0, ',', '.') : '-';
                                        echo "<td align='center' class='col-mapel-cell'>$nView</td>";
                                    }
                                }
                                echo "  <td align='center'><strong>$totalView</strong></td>
                                        <td align='center'><strong>$rataView</strong></td>
                                        <td align='center' class='col-keterangan'>$ketHtml</td>
                                      </tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
    (function () {
        var STORAGE_KEY = 'lms_ranking_hide_mapel';
        var PDF_TITLE_KELAS = <?php echo json_encode('Ranking Siswa Kelas ' . $namaKelas); ?>;
        var PDF_SUBTITLE = <?php echo json_encode($namaSemester); ?>;
        var PDF_FILENAME = <?php echo json_encode('Ranking_Siswa_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $namaKelas) . '_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $namaSemester) . '.pdf'); ?>;

        function applyState(isHidden) {
            var table = document.getElementById('tableRankingSiswa');
            var btn = document.getElementById('btnToggleMapel');
            var lbl = document.getElementById('lblToggleMapel');
            if (!table || !btn || !lbl) return;

            var icon = btn.querySelector('i');
            if (isHidden) {
                table.classList.add('hide-mapel');
                lbl.textContent = 'Tampilkan Nilai Mapel';
                if (icon) icon.className = 'fa fa-eye';
            } else {
                table.classList.remove('hide-mapel');
                lbl.textContent = 'Sembunyikan Nilai Mapel';
                if (icon) icon.className = 'fa fa-eye-slash';
            }
        }

        window.toggleNilaiMapel = function () {
            var table = document.getElementById('tableRankingSiswa');
            if (!table) return;
            var nextHidden = !table.classList.contains('hide-mapel');
            applyState(nextHidden);
            try {
                localStorage.setItem(STORAGE_KEY, nextHidden ? '1' : '0');
            } catch (e) {}
        };

        window.exportRankingPdf = function () {
            var srcTable = document.getElementById('tableRankingSiswa');
            if (!srcTable) return;

            if (typeof window.html2pdf === 'undefined') {
                window.print();
                return;
            }

            var wrapper = document.createElement('div');
            wrapper.style.padding = '8px';
            wrapper.style.background = '#ffffff';
            wrapper.style.color = '#000000';
            wrapper.style.fontFamily = 'Arial, Helvetica, sans-serif';

            var heading = document.createElement('div');
            heading.style.textAlign = 'center';
            heading.style.marginBottom = '10px';
            heading.innerHTML = '<h3 style="margin:0 0 3px 0;font-size:16px;font-weight:bold;color:#000;">' + PDF_TITLE_KELAS + '</h3>'
                + '<p style="margin:0;font-size:11px;color:#333;">' + PDF_SUBTITLE + '</p>';
            wrapper.appendChild(heading);

            var cloned = srcTable.cloneNode(true);
            cloned.removeAttribute('id');
            cloned.className = '';
            cloned.style.width = '100%';
            cloned.style.borderCollapse = 'collapse';
            cloned.style.fontSize = '10px';
            cloned.style.lineHeight = '1.25';

            // Selalu hapus kolom keterangan dan seluruh kolom nilai mapel pada PDF
            var nodesToRemove = cloned.querySelectorAll('.col-keterangan, .col-mapel-group, .col-mapel-row, .col-mapel-cell');
            for (var i = nodesToRemove.length - 1; i >= 0; i--) {
                if (nodesToRemove[i].parentNode) {
                    nodesToRemove[i].parentNode.removeChild(nodesToRemove[i]);
                }
            }

            // Hapus rowspan=2 agar struktur header satu baris rapi
            var rThs = cloned.querySelectorAll('th[rowspan="2"]');
            for (var r = 0; r < rThs.length; r++) {
                rThs[r].removeAttribute('rowspan');
            }

            var cells = cloned.querySelectorAll('th, td');
            for (var j = 0; j < cells.length; j++) {
                cells[j].style.border = '1px solid #000';
                cells[j].style.padding = '4px 6px';
                cells[j].style.verticalAlign = 'middle';
                if (cells[j].tagName === 'TH') {
                    cells[j].style.background = '#f2f2f2';
                    cells[j].style.textAlign = 'center';
                    cells[j].style.fontWeight = 'bold';
                }
                if (cells[j].classList.contains('col-nama-siswa')) {
                    cells[j].style.whiteSpace = 'nowrap';
                }
            }

            wrapper.appendChild(cloned);

            var btnPdf = document.getElementById('btnExportPdf');
            var origHtml = btnPdf ? btnPdf.innerHTML : '';
            if (btnPdf) {
                btnPdf.disabled = true;
                btnPdf.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Membuat PDF...';
            }

            var opt = {
                margin: [8, 10, 8, 10],
                filename: PDF_FILENAME,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
            };

            window.html2pdf().set(opt).from(wrapper).save().then(function () {
                if (btnPdf) {
                    btnPdf.disabled = false;
                    btnPdf.innerHTML = origHtml;
                }
            }).catch(function () {
                if (btnPdf) {
                    btnPdf.disabled = false;
                    btnPdf.innerHTML = origHtml;
                }
                window.print();
            });
        };

        try {
            if (localStorage.getItem(STORAGE_KEY) === '1') {
                applyState(true);
            }
        } catch (e) {}
    })();
</script>
