<?php
// Rekap Absensi Guru per Sesi Mengajar (Menu Kurikulum)
// Tampilan awal: 1 baris per guru (No, Nama Guru, tombol Detail).
// Klik tombol Detail untuk membuka dropdown sesi mengajar guru sesuai filter.
// Default filter saat pertama kali dibuka: Hari Ini.
// Status Hadir berdasarkan input di Agenda Mengajar (rb_journal_list); belum ada = "-".

// --- Ambil semester aktif dari rb_tahun_akademik (fallback ke id terbaru)
$qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1");
if (!$qTahunAktif || mysql_num_rows($qTahunAktif) == 0) {
    $qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
}
$tahunAktif = mysql_fetch_assoc($qTahunAktif);

$filterTahun   = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? $_GET['tahun'] : ($tahunAktif ? $tahunAktif['id_tahun_akademik'] : '');
$filterBulan   = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filterTanggal = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : date('d');
$filterGuru    = isset($_GET['guru']) ? $_GET['guru'] : '';
$filterKelas   = isset($_GET['kelas']) ? $_GET['kelas'] : '';

$tahunEsc = mysql_real_escape_string($filterTahun);
$guruEsc  = mysql_real_escape_string($filterGuru);
$kelasEsc = mysql_real_escape_string($filterKelas);

$bulanList = array(
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
    '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
);

$hariIndo = array(
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
);

// Nama tahun akademik terpilih
$namaTahun = $filterTahun;
if ($filterTahun !== '') {
    $qNT = mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$tahunEsc' LIMIT 1");
    if ($qNT && ($rNT = mysql_fetch_assoc($qNT))) {
        $namaTahun = $rNT['nama_tahun'];
    }
}

// Tahun kalender dari id_tahun_akademik (mis. 20261: Jul-Des=2026, Jan-Jun=2027)
$tahunMulaiTa = (int)date('Y');
if (preg_match('/^(\d{4})/', $filterTahun, $mTa)) {
    $tahunMulaiTa = (int)$mTa[1];
}
$tahunKalender = ($filterBulan !== '' && (int)$filterBulan >= 1 && (int)$filterBulan <= 6)
    ? ($tahunMulaiTa + 1)
    : $tahunMulaiTa;

$jumlahHariBulan = ($filterBulan !== '' && (int)$filterBulan >= 1 && (int)$filterBulan <= 12)
    ? cal_days_in_month(CAL_GREGORIAN, (int)$filterBulan, $tahunKalender)
    : 31;

// Normalisasi filter tanggal ke 01..jumlahHariBulan
if ($filterTanggal !== '') {
    if (preg_match('/^\d{1,2}$/', $filterTanggal)) {
        $tglInt = (int)$filterTanggal;
        $filterTanggal = ($tglInt >= 1 && $tglInt <= $jumlahHariBulan) ? str_pad($tglInt, 2, '0', STR_PAD_LEFT) : '';
    } else {
        $filterTanggal = '';
    }
}

$fullTanggal = ($filterTanggal !== '' && $filterBulan !== '')
    ? sprintf('%04d-%02d-%02d', $tahunKalender, (int)$filterBulan, (int)$filterTanggal)
    : '';

// --- Ambil daftar jadwal pelajaran sesuai filter tahun, guru, & kelas
$whereJdwl = "WHERE j.id_tahun_akademik = '$tahunEsc'";
if ($filterGuru !== '') {
    $whereJdwl .= " AND j.nip = '$guruEsc'";
}
if ($filterKelas !== '') {
    $whereJdwl .= " AND j.kode_kelas = '$kelasEsc'";
}

$jadwalMap = array();
$qJdwl = mysql_query("
    SELECT j.kodejdwl, j.kode_kelas, j.kode_pelajaran, j.nip, j.hari, j.jam_mulai, j.jam_selesai,
           k.nama_kelas, m.namamatapelajaran, g.nama_guru
    FROM rb_jadwal_pelajaran j
    LEFT JOIN rb_kelas k ON j.kode_kelas = k.kode_kelas
    LEFT JOIN rb_mata_pelajaran m ON j.kode_pelajaran = m.kode_pelajaran
    LEFT JOIN rb_guru g ON j.nip = g.nip
    $whereJdwl
    ORDER BY g.nama_guru ASC, k.nama_kelas ASC, m.namamatapelajaran ASC
");
if ($qJdwl) {
    while ($rj = mysql_fetch_assoc($qJdwl)) {
        $jadwalMap[$rj['kodejdwl']] = $rj;
    }
}

// --- Susun baris sesi mengajar per guru
// Opsi B: Seluruh Guru Mapel (id_jenis_ptk = '2') tetap tampil di tabel utama.
// Jika pada hari/filter tersebut guru tidak memiliki jadwal mengajar, isi dropdown kosong.
$guruGroups = array();
$whereAllGuru = "WHERE id_jenis_ptk = '2'";
if ($filterGuru !== '') {
    $whereAllGuru .= " AND nip = '$guruEsc'";
}
$qAllGuru = mysql_query("SELECT nip, nama_guru FROM rb_guru $whereAllGuru ORDER BY nama_guru ASC");
if ($qAllGuru) {
    while ($ag = mysql_fetch_assoc($qAllGuru)) {
        $guruGroups[$ag['nip']] = array(
            'nip'       => $ag['nip'],
            'nama_guru' => ($ag['nama_guru'] !== '' && $ag['nama_guru'] !== null) ? $ag['nama_guru'] : $ag['nip'],
            'hadir'     => 0,
            'belum'     => 0,
            'sessions'  => array()
        );
    }
}

$totalSesi = 0;
$totalHadir = 0;
$totalBelum = 0;

if (!empty($jadwalMap)) {
    $jdwlIds = array();
    foreach (array_keys($jadwalMap) as $jid) {
        $jdwlIds[] = "'" . mysql_real_escape_string($jid) . "'";
    }
    $inJdwl = implode(',', $jdwlIds);

    // Preload jadwal hari dari rb_jadwal_hari_pelajaran
    $hariMap = array();
    $qHari = mysql_query("SELECT kodejdwl, hari, jam_mulai, jam_selesai FROM rb_jadwal_hari_pelajaran WHERE kodejdwl IN ($inJdwl) ORDER BY jam_mulai ASC");
    if ($qHari) {
        while ($rh = mysql_fetch_assoc($qHari)) {
            $hariKey = ucfirst(strtolower(trim($rh['hari'])));
            $hariMap[$rh['kodejdwl']][$hariKey] = array(
                'jam_mulai' => $rh['jam_mulai'],
                'jam_selesai' => $rh['jam_selesai']
            );
        }
    }

    // Fallback ke rb_jadwal_pelajaran.hari jika tidak ada entri di rb_jadwal_hari_pelajaran
    foreach ($jadwalMap as $jid => $jInfo) {
        if (!isset($hariMap[$jid]) && trim($jInfo['hari']) !== '') {
            $hariKey = ucfirst(strtolower(trim($jInfo['hari'])));
            $hariMap[$jid][$hariKey] = array(
                'jam_mulai' => $jInfo['jam_mulai'],
                'jam_selesai' => $jInfo['jam_selesai']
            );
        }
    }

    // Preload agenda mengajar (rb_journal_list) pada rentang tanggal terpilih
    $whereJrnDate = "";
    if ($fullTanggal !== '') {
        $tglEsc = mysql_real_escape_string($fullTanggal);
        $whereJrnDate = " AND jl.tanggal = '$tglEsc'";
    } elseif ($filterBulan !== '' && isset($bulanList[$filterBulan])) {
        $blnInt = (int)$filterBulan;
        $whereJrnDate = " AND YEAR(jl.tanggal) = '$tahunKalender' AND MONTH(jl.tanggal) = '$blnInt'";
    } elseif ($filterTanggal !== '') {
        $dInt = (int)$filterTanggal;
        $whereJrnDate = " AND DAY(jl.tanggal) = '$dInt'";
    }

    $journalByKey = array(); // key: tanggal|kodejdwl
    $qJrn = mysql_query("
        SELECT jl.kodejdwl, jl.tanggal, jl.waktu_input, jl.jam_ke, jl.sampai_jam_ke, jl.materi
        FROM rb_journal_list jl
        WHERE jl.kodejdwl IN ($inJdwl)
          AND jl.tanggal >= '2000-01-01'
          $whereJrnDate
        ORDER BY jl.tanggal DESC, jl.waktu_input ASC
    ");
    if ($qJrn) {
        while ($rl = mysql_fetch_assoc($qJrn)) {
            $k = $rl['tanggal'] . '|' . $rl['kodejdwl'];
            if (!isset($journalByKey[$k])) {
                $journalByKey[$k] = $rl;
            }
        }
    }

    // Tentukan daftar tanggal
    $targetDates = array();
    if ($fullTanggal !== '') {
        $targetDates[] = $fullTanggal;
    } elseif ($filterBulan !== '' && isset($bulanList[$filterBulan])) {
        $todayStr = date('Y-m-d');
        for ($d = 1; $d <= $jumlahHariBulan; $d++) {
            $dStr = sprintf('%04d-%02d-%02d', $tahunKalender, (int)$filterBulan, $d);
            if ($dStr > $todayStr) continue;
            $targetDates[] = $dStr;
        }
        foreach (array_keys($journalByKey) as $jk) {
            list($jDate, $jId) = explode('|', $jk);
            if (!in_array($jDate, $targetDates)) {
                $targetDates[] = $jDate;
            }
        }
        rsort($targetDates);
    } else {
        $seenDates = array();
        foreach (array_keys($journalByKey) as $jk) {
            list($jDate, $jId) = explode('|', $jk);
            $seenDates[$jDate] = true;
        }
        $targetDates = array_keys($seenDates);
        rsort($targetDates);
    }

    // Preload hari libur nasional
    $liburMap = array();
    $qLibur = mysql_query("SELECT tanggal FROM hari_libur_nasional");
    if ($qLibur) {
        while ($lb = mysql_fetch_assoc($qLibur)) {
            $liburMap[$lb['tanggal']] = true;
        }
    }

    // Preload Agenda Kegiatan Kurikulum & Check-In Kegiatan Guru (sesuai logika Rekap Absensi Guru)
    $agendaKegiatanList = array();
    $qAgenda = mysql_query("SELECT id_agenda, nama_kegiatan, tanggal, tanggal_selesai, tipe_guru FROM rb_agenda_kegiatan_kurikulum");
    if ($qAgenda) {
        while ($ag = mysql_fetch_assoc($qAgenda)) {
            $tglM = substr($ag['tanggal'], 0, 10);
            $tglS = (!empty($ag['tanggal_selesai']) && substr($ag['tanggal_selesai'], 0, 10) !== '0000-00-00')
                ? substr($ag['tanggal_selesai'], 0, 10)
                : $tglM;
            $ag['tgl_mulai'] = $tglM;
            $ag['tgl_selesai'] = $tglS;
            $agendaKegiatanList[] = $ag;
        }
    }

    $agendaGuruNipMap = array();
    if (!empty($agendaKegiatanList)) {
        $qAgendaGuru = @mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum_guru");
        if ($qAgendaGuru) {
            while ($agNip = mysql_fetch_assoc($qAgendaGuru)) {
                $idAg = isset($agNip['id_agenda_kegiatan']) ? $agNip['id_agenda_kegiatan'] : (isset($agNip['id_agenda']) ? $agNip['id_agenda'] : 0);
                if ($idAg) {
                    $agendaGuruNipMap[$idAg][$agNip['nip']] = true;
                }
            }
        }
    }

    $cekAbgMap = array();    // [tgl][nip] => id_absensi (status=1)
    $cekAbgKegMap = array(); // [id_agenda][nip][tgl] => id
    if (!empty($targetDates) && !empty($agendaKegiatanList)) {
        $minDate = min($targetDates);
        $maxDate = max($targetDates);
        $minEsc = mysql_real_escape_string($minDate);
        $maxEsc = mysql_real_escape_string($maxDate);

        $qRekapG = mysql_query("SELECT id_absensi, nip, DATE(tanggal) as tgl, status FROM rb_rekap_absen_guru WHERE DATE(tanggal) BETWEEN '$minEsc' AND '$maxEsc' AND status = 1");
        if ($qRekapG) {
            while ($rk = mysql_fetch_assoc($qRekapG)) {
                $cekAbgMap[$rk['tgl']][$rk['nip']] = $rk['id_absensi'];
            }
        }

        $qAbgKeg = mysql_query("SELECT id_absensi_kegiatan_guru, id_agenda_kegiatan, nip, DATE(tanggal) as tgl FROM rb_absensi_kegiatan_guru WHERE DATE(tanggal) BETWEEN '$minEsc' AND '$maxEsc'");
        if ($qAbgKeg) {
            while ($akg = mysql_fetch_assoc($qAbgKeg)) {
                $cekAbgKegMap[$akg['id_agenda_kegiatan']][$akg['nip']][$akg['tgl']] = $akg['id_absensi_kegiatan_guru'];
            }
        }
    }

    // Bangun data sesi dikelompokkan per guru (tanpa nama ganda)
    foreach ($targetDates as $dStr) {
        $dayEn = date('l', strtotime($dStr));
        $dayId = isset($hariIndo[$dayEn]) ? $hariIndo[$dayEn] : '';
        if ($dayId === '' || $dayId === 'Minggu') continue;
        if (isset($liburMap[$dStr]) && $fullTanggal === '') continue;

        foreach ($jadwalMap as $jid => $jInfo) {
            $jKey = $dStr . '|' . $jid;
            $hasAgenda = isset($journalByKey[$jKey]);
            $isScheduled = isset($hariMap[$jid][$dayId]);

            // Cek ketat: hanya masukkan jika guru memang punya jadwal pelajaran pada hari tersebut
            if (!$isScheduled) continue;

            $nipKey = $jInfo['nip'];
            if (!isset($guruGroups[$nipKey])) continue;

            // Cek apakah guru punya Hadir (Kegiatan) pada tanggal ini (sama seperti Rekap Absensi Guru)
            $isHadirKegiatan = false;
            $namaKegiatan = '';
            if (!empty($agendaKegiatanList)) {
                foreach ($agendaKegiatanList as $agItem) {
                    if ($dStr >= $agItem['tgl_mulai'] && $dStr <= $agItem['tgl_selesai']) {
                        if ($agItem['tipe_guru'] == 'semua' || isset($agendaGuruNipMap[$agItem['id_agenda']][$nipKey])) {
                            $cekAbg = isset($cekAbgMap[$dStr][$nipKey]);
                            $cekAbgKeg = isset($cekAbgKegMap[$agItem['id_agenda']][$nipKey][$dStr]);
                            if ($cekAbg || $cekAbgKeg) {
                                $isHadirKegiatan = true;
                                $namaKegiatan = $agItem['nama_kegiatan'];
                                break;
                            }
                        }
                    }
                }
            }

            $statusType = 'belum';
            if ($isHadirKegiatan) {
                $statusType = 'kegiatan';
            } elseif ($hasAgenda) {
                $statusType = 'hadir';
            }
            $isHadirFinal = ($statusType === 'hadir' || $statusType === 'kegiatan');

            $jamMulaiRaw = isset($hariMap[$jid][$dayId]['jam_mulai']) ? trim($hariMap[$jid][$dayId]['jam_mulai']) : '';
            $jamSelesaiRaw = isset($hariMap[$jid][$dayId]['jam_selesai']) ? trim($hariMap[$jid][$dayId]['jam_selesai']) : '';
            $jamMulai = substr($jamMulaiRaw, 0, 5);
            $jamSelesai = substr($jamSelesaiRaw, 0, 5);
            $jamLabel = ($jamMulai !== '' && $jamSelesai !== '') ? "$jamMulai–$jamSelesai" : '-';

            $waktuInputRaw = $hasAgenda ? trim((string)$journalByKey[$jKey]['waktu_input']) : '';
            $isTelat = false;
            $telatMenit = 0;
            $telatTitle = '';

            if ($statusType === 'hadir' && $jamSelesaiRaw !== '' && $waktuInputRaw !== '' && $waktuInputRaw !== '0000-00-00 00:00:00') {
                $batasFull = (strlen($jamSelesaiRaw) === 5) ? ($jamSelesaiRaw . ':00') : $jamSelesaiRaw;
                $batasTs = strtotime($dStr . ' ' . $batasFull);
                $inputTs = strtotime($waktuInputRaw);
                if ($batasTs !== false && $inputTs !== false && $inputTs > $batasTs) {
                    $isTelat = true;
                    $telatMenit = (int)ceil(($inputTs - $batasTs) / 60);
                    $statusType = 'hadir_telat';
                    $telatTitle = 'Telat ' . number_format($telatMenit, 0, ',', '.') . ' menit (Input: ' . date('d/m/Y H:i', $inputTs) . ', Batas: ' . $jamSelesai . ')';
                }
            }

            $guruGroups[$nipKey]['sessions'][] = array(
                'tanggal'       => $dStr,
                'hari'          => $dayId,
                'nama_kelas'    => $jInfo['nama_kelas'],
                'nama_mapel'    => $jInfo['namamatapelajaran'],
                'jam_jadwal'    => $jamLabel,
                'hadir'         => $isHadirFinal,
                'status_type'   => $statusType,
                'telat_menit'   => $telatMenit,
                'telat_title'   => $telatTitle,
                'nama_kegiatan' => $namaKegiatan,
                'waktu_input'   => $hasAgenda ? $waktuInputRaw : '-'
            );

            $totalSesi++;
            if ($isHadirFinal) {
                $totalHadir++;
                $guruGroups[$nipKey]['hadir']++;
            } else {
                $totalBelum++;
                $guruGroups[$nipKey]['belum']++;
            }
        }
    }
}

// Urutkan daftar guru berdasarkan nama alfabet & urutkan sesi tiap guru (tanggal terbaru, jam mulai, kelas)
uasort($guruGroups, function ($a, $b) {
    return strcasecmp($a['nama_guru'], $b['nama_guru']);
});

foreach ($guruGroups as &$grp) {
    usort($grp['sessions'], function ($a, $b) {
        $c = strcmp($b['tanggal'], $a['tanggal']);
        if ($c !== 0) return $c;
        $c = strcmp($a['jam_jadwal'], $b['jam_jadwal']);
        if ($c !== 0) return $c;
        return strcasecmp($a['nama_kelas'], $b['nama_kelas']);
    });
}
unset($grp);

$guruList = array_values($guruGroups);
$persenHadir = ($totalSesi > 0) ? round(($totalHadir / $totalSesi) * 100, 1) : 0;

$labelPeriode = ($fullTanggal !== '')
    ? 'Tanggal ' . date('d/m/Y', strtotime($fullTanggal))
    : ($filterBulan !== '' && isset($bulanList[$filterBulan])
        ? 'Bulan ' . $bulanList[$filterBulan] . ' ' . $tahunKalender
        : ($filterTanggal !== '' ? 'Semua Bulan, Tanggal ' . (int)$filterTanggal : 'Semua Bulan'));
?>

<style>
    .rags-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 991px) {
        .rags-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 575px) {
        .rags-kpi-grid { grid-template-columns: 1fr; }
    }
    .rags-kpi {
        background: #f8fafc;
        border: 1px solid #d2d6de;
        border-radius: 6px;
        padding: 12px 16px;
    }
    .rags-kpi-num {
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
    }
    .rags-kpi-lbl {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    .rags-kpi.kpi-hadir { background: #f0fdf4; border-color: #bbf7d0; }
    .rags-kpi.kpi-hadir .rags-kpi-num { color: #16a34a; }
    .rags-kpi.kpi-belum { background: #f8fafc; border-color: #cbd5e1; }
    .rags-kpi.kpi-belum .rags-kpi-num { color: #64748b; }
    .rags-kpi.kpi-pct { background: #f0f9ff; border-color: #bae6fd; }
    .rags-kpi.kpi-pct .rags-kpi-num { color: #0284c7; }

    .rags-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .rags-guru-row {
        cursor: pointer;
    }
    .rags-guru-row:hover td {
        background-color: #eef6fb !important;
    }
    .rags-guru-row.is-open td {
        background-color: #e8f4fc !important;
        font-weight: 600;
    }
    .rags-detail-row {
        display: none;
    }
    .rags-detail-row.is-open {
        display: table-row;
    }
    .rags-detail-box {
        background: #f9fafc;
        padding: 10px 14px;
        border-left: 3px solid #3c8dbc;
    }
    .rags-detail-table {
        margin-bottom: 0 !important;
        background: #fff;
        font-size: 12px;
    }
    .rags-pager-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin: 8px 0;
        font-size: 12px;
    }
    .rags-pager-bar .pagination {
        margin: 0;
    }
    .rags-pager-hidden {
        display: none !important;
    }

    @page {
        size: A4 landscape;
        margin: 0;
    }
    @media print {
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        .main-header, .main-sidebar, .main-footer, .content-header, .no-print {
            display: none !important;
        }
        .wrapper, .content-wrapper, .content, .box, .box-body, .col-xs-12 {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            float: none !important;
        }
        .rags-print-area {
            padding: 6mm 8mm;
        }
        .rags-print-title {
            display: block !important;
            text-align: center;
            margin-bottom: 8px;
        }
        .rags-print-title h4 {
            margin: 0 0 2px 0;
            font-size: 15px;
            font-weight: bold;
        }
        .rags-print-title p {
            margin: 0;
            font-size: 11px;
        }
        .rags-guru-row,
        .rags-detail-row,
        .rags-pager-hidden {
            display: table-row !important;
        }
        .rags-col-aksi {
            display: none !important;
        }
        .rags-detail-box {
            padding: 4px 8px;
            border-left: none;
            background: #fff;
        }
        .table {
            font-size: 9.5px !important;
            border-collapse: collapse !important;
        }
        .table th, .table td {
            border: 1px solid #000 !important;
            padding: 2px 4px !important;
        }
    }
    .rags-print-title { display: none; }
</style>

<div class="col-xs-12">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-calendar-check-o text-aqua"></i> Rekap Absensi Guru per Sesi Mengajar
            </h3>
        </div>

        <div class="box-body rags-print-area">
            <div class="rags-print-title">
                <h4>Rekap Absensi Guru per Sesi Mengajar</h4>
                <p><?php echo htmlspecialchars($namaTahun . ' | ' . $labelPeriode); ?></p>
            </div>

            <!-- Form Filter -->
            <form method="GET" action="" class="no-print" style="background:#f9fafc; border:1px solid #e5e9ee; border-radius:6px; padding:12px 14px; margin-bottom:16px;">
                <input type="hidden" name="view" value="rekap_absen_guru_sesi">
                <div class="row">
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px;">Tahun Akademik:</label>
                        <select name="tahun" id="rags-tahun" class="form-control input-sm">
                            <?php
                            $qTaList = mysql_query("SELECT id_tahun_akademik, nama_tahun, aktif FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                            if ($qTaList) {
                                while ($ta = mysql_fetch_assoc($qTaList)) {
                                    $sel = ($filterTahun == $ta['id_tahun_akademik']) ? 'selected' : '';
                                    $lblAktif = ($ta['aktif'] == 'Ya') ? ' (Aktif)' : '';
                                    echo "<option value='{$ta['id_tahun_akademik']}' $sel>{$ta['nama_tahun']}$lblAktif</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px;">Bulan:</label>
                        <select name="bulan" id="rags-bulan" class="form-control input-sm">
                            <option value="">- Semua Bulan -</option>
                            <?php
                            foreach ($bulanList as $bKey => $bVal) {
                                $sel = ($filterBulan == $bKey) ? 'selected' : '';
                                echo "<option value='$bKey' $sel>$bVal</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px;">Tanggal:</label>
                        <select name="tanggal" id="rags-tanggal" class="form-control input-sm">
                            <option value="">Semua</option>
                            <?php
                            for ($d = 1; $d <= $jumlahHariBulan; $d++) {
                                $dPad = str_pad($d, 2, '0', STR_PAD_LEFT);
                                $sel = ($filterTanggal === $dPad) ? 'selected' : '';
                                echo "<option value='$dPad' $sel>$d</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px;">Guru:</label>
                        <select name="guru" class="form-control input-sm">
                            <option value="">- Semua Guru -</option>
                            <?php
                            $qGuru = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' ORDER BY nama_guru ASC");
                            if ($qGuru) {
                                while ($gr = mysql_fetch_assoc($qGuru)) {
                                    $sel = ($filterGuru == $gr['nip']) ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($gr['nip'], ENT_QUOTES) . "' $sel>" . htmlspecialchars($gr['nama_guru']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px;">Kelas:</label>
                        <select name="kelas" class="form-control input-sm">
                            <option value="">- Semua Kelas -</option>
                            <?php
                            $qKls = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
                            if ($qKls) {
                                while ($kl = mysql_fetch_assoc($qKls)) {
                                    $sel = ($filterKelas == $kl['kode_kelas']) ? 'selected' : '';
                                    echo "<option value='{$kl['kode_kelas']}' $sel>{$kl['kode_kelas']} - {$kl['nama_kelas']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6" style="margin-bottom:8px;">
                        <label style="font-size:12px; display:block;">&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
                        <button type="button" class="btn btn-success btn-sm" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
                    </div>
                </div>
                <small class="text-muted"><i class="fa fa-info-circle"></i> Default menampilkan jadwal <b>hari ini</b>. Klik baris atau tombol <b>Detail</b> pada nama guru untuk melihat rincian sesi mengajar. Status dihitung <b>Hadir</b> dari <b>Agenda Mengajar</b> (tampil <b>Hadir Telat</b> bila input melewati batas jam selesai jadwal, arahkan kursor untuk melihat durasi telat) atau <b>Hadir (Kegiatan)</b> jika check-in kegiatan pada tanggal tersebut; belum ada input ditampilkan <b>-</b>.</small>
            </form>

            <!-- Ringkasan KPI -->
            <div class="rags-kpi-grid no-print">
                <div class="rags-kpi">
                    <div class="rags-kpi-num"><?php echo number_format($totalSesi); ?></div>
                    <div class="rags-kpi-lbl">Total Jadwal Mengajar</div>
                </div>
                <div class="rags-kpi kpi-hadir">
                    <div class="rags-kpi-num"><?php echo number_format($totalHadir); ?></div>
                    <div class="rags-kpi-lbl">Hadir</div>
                </div>
                <div class="rags-kpi kpi-belum">
                    <div class="rags-kpi-num"><?php echo number_format($totalBelum); ?></div>
                    <div class="rags-kpi-lbl">Belum Ada Absen (-)</div>
                </div>
                <div class="rags-kpi kpi-pct">
                    <div class="rags-kpi-num"><?php echo $persenHadir; ?>%</div>
                    <div class="rags-kpi-lbl">% Kepatuhan Agenda</div>
                </div>
            </div>

            <!-- Tabel Accordion per Guru -->
            <div class="rags-pager-bar no-print" id="rags-pager-top"></div>
            <div class="rags-table-wrap">
                <table id="rags-accordion-table" class="table table-bordered table-hover" style="font-size:13px;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="width:55px; text-align:center;">No</th>
                            <th>Nama Guru</th>
                            <th class="rags-col-aksi" style="width:130px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (empty($guruList)) {
                            echo "<tr class='rags-empty-row'><td colspan='3' align='center' style='padding:25px; color:#888;'>Tidak ada data jadwal / absensi guru untuk filter yang dipilih (" . htmlspecialchars($labelPeriode) . ").</td></tr>";
                        } else {
                            $no = 1;
                            foreach ($guruList as $idx => $g) {
                                $rowKey = 'guru_' . $idx;
                                echo "<tr class='rags-guru-row' data-target='$rowKey'>
                                        <td align='center'>$no</td>
                                        <td>" . htmlspecialchars($g['nama_guru']) . "</td>
                                        <td align='center' class='rags-col-aksi'>
                                            <button type='button' class='btn btn-info btn-xs rags-btn-toggle' data-target='$rowKey'>
                                                <i class='fa fa-chevron-down'></i> Detail
                                            </button>
                                        </td>
                                      </tr>";
                                echo "<tr class='rags-detail-row' id='$rowKey'>
                                        <td colspan='3' style='padding:0;'>
                                            <div class='rags-detail-box'>
                                                <div class='rags-table-wrap'>
                                                    <table class='table table-bordered table-condensed table-striped rags-detail-table'>
                                                        <thead>
                                                            <tr style='background:#edf2f7;'>
                                                                <th style='width:35px; text-align:center;'>No</th>
                                                                <th style='width:95px; text-align:center;'>Tanggal</th>
                                                                <th style='width:75px; text-align:center;'>Hari</th>
                                                                <th style='width:120px;'>Kelas</th>
                                                                <th>Mata Pelajaran</th>
                                                                <th style='width:105px; text-align:center;'>Jam Jadwal</th>
                                                                <th style='width:130px; text-align:center;'>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>";
                                $sno = 1;
                                if (empty($g['sessions'])) {
                                    echo "<tr><td colspan='7' align='center' style='padding:14px; color:#888;'>Tidak ada jadwal mengajar pada hari / filter ini.</td></tr>";
                                } else {
                                    foreach ($g['sessions'] as $s) {
                                        if (isset($s['status_type']) && $s['status_type'] === 'kegiatan') {
                                            $tipKeg = !empty($s['nama_kegiatan']) ? " title='" . htmlspecialchars('Kegiatan: ' . $s['nama_kegiatan'], ENT_QUOTES) . "'" : '';
                                            $statusHtml = "<span class='label label-info'$tipKeg>Hadir (Kegiatan)</span>";
                                        } elseif (isset($s['status_type']) && $s['status_type'] === 'hadir_telat') {
                                            $tipTelat = !empty($s['telat_title']) ? " title='" . htmlspecialchars($s['telat_title'], ENT_QUOTES) . "'" : '';
                                            $statusHtml = "<span class='label label-warning' style='cursor:help;'$tipTelat>Hadir Telat</span>";
                                        } elseif ($s['hadir']) {
                                            $statusHtml = "<span class='label label-success'>Hadir</span>";
                                        } else {
                                            $statusHtml = "<span style='color:#999; font-weight:bold;'>-</span>";
                                        }
                                        echo "<tr>
                                                <td align='center'>$sno</td>
                                                <td align='center'>" . date('d/m/Y', strtotime($s['tanggal'])) . "</td>
                                                <td align='center'>{$s['hari']}</td>
                                                <td>" . htmlspecialchars($s['nama_kelas']) . "</td>
                                                <td>" . htmlspecialchars($s['nama_mapel']) . "</td>
                                                <td align='center'>" . htmlspecialchars($s['jam_jadwal']) . "</td>
                                                <td align='center'>$statusHtml</td>
                                              </tr>";
                                        $sno++;
                                    }
                                }
                                echo "                  </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </td>
                                      </tr>";
                                $no++;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="rags-pager-bar no-print" id="rags-pager-bottom"></div>
        </div>
    </div>
</div>

<script>
(function () {
    // 1. Update dropdown tanggal otomatis sesuai bulan & tahun akademik
    var selTahun = document.getElementById('rags-tahun');
    var selBulan = document.getElementById('rags-bulan');
    var selTgl = document.getElementById('rags-tanggal');

    function getDaysInMonth(blnStr, taStr) {
        var m = parseInt(blnStr, 10);
        if (!m || m < 1 || m > 12) return 31;
        var baseYear = new Date().getFullYear();
        var ym = String(taStr || '').match(/^(\d{4})/);
        if (ym) baseYear = parseInt(ym[1], 10);
        var calYear = (m >= 1 && m <= 6) ? (baseYear + 1) : baseYear;
        return new Date(calYear, m, 0).getDate();
    }

    function updateTanggalOptions() {
        if (!selBulan || !selTgl) return;
        var prevVal = selTgl.value;
        var days = getDaysInMonth(selBulan.value, selTahun ? selTahun.value : '');
        var html = '<option value="">Semua</option>';
        for (var d = 1; d <= days; d++) {
            var pad = (d < 10 ? '0' : '') + d;
            var sel = (prevVal === pad) ? ' selected' : '';
            html += '<option value="' + pad + '"' + sel + '>' + d + '</option>';
        }
        selTgl.innerHTML = html;
    }

    if (selBulan) selBulan.addEventListener('change', updateTanggalOptions);
    if (selTahun) selTahun.addEventListener('change', updateTanggalOptions);

    // 2. Toggle dropdown detail per guru
    var table = document.getElementById('rags-accordion-table');
    if (!table) return;

    function toggleGuru(targetId) {
        var detailRow = document.getElementById(targetId);
        var guruRow = table.querySelector('.rags-guru-row[data-target="' + targetId + '"]');
        if (!detailRow || !guruRow) return;
        var btn = guruRow.querySelector('.rags-btn-toggle');
        var isOpen = detailRow.classList.contains('is-open');

        if (isOpen) {
            detailRow.classList.remove('is-open');
            guruRow.classList.remove('is-open');
            if (btn) {
                btn.className = 'btn btn-info btn-xs rags-btn-toggle';
                btn.innerHTML = '<i class="fa fa-chevron-down"></i> Detail';
            }
        } else {
            detailRow.classList.add('is-open');
            guruRow.classList.add('is-open');
            if (btn) {
                btn.className = 'btn btn-warning btn-xs rags-btn-toggle';
                btn.innerHTML = '<i class="fa fa-chevron-up"></i> Tutup';
            }
        }
    }

    var guruRows = Array.prototype.slice.call(table.querySelectorAll('.rags-guru-row'));
    for (var i = 0; i < guruRows.length; i++) {
        (function (row) {
            row.addEventListener('click', function (e) {
                var targetId = row.getAttribute('data-target');
                toggleGuru(targetId);
            });
        })(guruRows[i]);
    }

    // 3. Pagination per guru (1 guru = 1 item, berikut baris detailnya)
    var topEl = document.getElementById('rags-pager-top');
    var botEl = document.getElementById('rags-pager-bottom');
    if (!topEl || !botEl || guruRows.length === 0) return;

    var pageSize = 25;
    var currentPage = 1;

    function buildTop() {
        topEl.innerHTML = '<div>Tampilkan <select class="form-control input-sm" style="display:inline-block;width:auto;margin:0 4px;">'
            + '<option value="10">10</option>'
            + '<option value="25">25</option>'
            + '<option value="50">50</option>'
            + '<option value="100">100</option>'
            + '<option value="0">Semua</option>'
            + '</select> guru per halaman</div>'
            + '<div class="text-muted rags-info-top"></div>';
        var sel = topEl.querySelector('select');
        sel.value = String(pageSize);
        sel.addEventListener('change', function () {
            pageSize = parseInt(this.value, 10);
            currentPage = 1;
            render();
        });
    }

    function render() {
        var total = guruRows.length;
        var perPage = (pageSize > 0) ? pageSize : total;
        var totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        var startIdx = (currentPage - 1) * perPage;
        var endIdx = Math.min(startIdx + perPage, total);

        for (var i = 0; i < total; i++) {
            var gr = guruRows[i];
            var det = document.getElementById(gr.getAttribute('data-target'));
            if (i >= startIdx && i < endIdx) {
                gr.classList.remove('rags-pager-hidden');
                if (det) det.classList.remove('rags-pager-hidden');
            } else {
                gr.classList.add('rags-pager-hidden');
                if (det) {
                    det.classList.add('rags-pager-hidden');
                    det.classList.remove('is-open');
                }
                gr.classList.remove('is-open');
                var btn = gr.querySelector('.rags-btn-toggle');
                if (btn) {
                    btn.className = 'btn btn-info btn-xs rags-btn-toggle';
                    btn.innerHTML = '<i class="fa fa-chevron-down"></i> Detail';
                }
            }
        }

        var infoText = 'Menampilkan ' + (startIdx + 1) + '–' + endIdx + ' dari ' + total + ' guru';
        var infoTop = topEl.querySelector('.rags-info-top');
        if (infoTop) infoTop.textContent = infoText;

        var navHtml = '<div class="text-muted">' + infoText + '</div>';
        if (totalPages > 1) {
            navHtml += '<ul class="pagination pagination-sm">';
            navHtml += '<li class="' + (currentPage === 1 ? 'disabled' : '') + '"><a href="#" data-pg="' + (currentPage - 1) + '">&laquo;</a></li>';
            var pStart = Math.max(1, currentPage - 2);
            var pEnd = Math.min(totalPages, currentPage + 2);
            if (pStart > 1) {
                navHtml += '<li><a href="#" data-pg="1">1</a></li>';
                if (pStart > 2) navHtml += '<li class="disabled"><span>…</span></li>';
            }
            for (var p = pStart; p <= pEnd; p++) {
                navHtml += '<li class="' + (p === currentPage ? 'active' : '') + '"><a href="#" data-pg="' + p + '">' + p + '</a></li>';
            }
            if (pEnd < totalPages) {
                if (pEnd < totalPages - 1) navHtml += '<li class="disabled"><span>…</span></li>';
                navHtml += '<li><a href="#" data-pg="' + totalPages + '">' + totalPages + '</a></li>';
            }
            navHtml += '<li class="' + (currentPage === totalPages ? 'disabled' : '') + '"><a href="#" data-pg="' + (currentPage + 1) + '">&raquo;</a></li>';
            navHtml += '</ul>';
        }
        botEl.innerHTML = navHtml;

        var links = botEl.querySelectorAll('a[data-pg]');
        for (var k = 0; k < links.length; k++) {
            links[k].addEventListener('click', function (e) {
                e.preventDefault();
                var li = this.parentNode;
                if (li.classList.contains('disabled') || li.classList.contains('active')) return;
                currentPage = parseInt(this.getAttribute('data-pg'), 10);
                render();
            });
        }
    }

    buildTop();
    render();
})();
</script>
