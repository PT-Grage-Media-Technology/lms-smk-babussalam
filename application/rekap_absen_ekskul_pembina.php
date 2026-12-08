<?php
/**
 * Rekap Absen Ekskul Pembina
 * Menampilkan rekapitulasi absensi bulanan/tahunan per ekskul
 * Filter: Bulan + Tahun Akademik
 */

// Ambil NIP pembina dari session
$nip_pembina = mysql_real_escape_string($_SESSION['id']);

// Cek apakah pembina punya ekskul
$qPembina = mysql_query("SELECT pe.id_ekstrakulikuler, e.nama_ekstrakulikuler
                          FROM rb_pembina_ekstrakulikuler pe
                          JOIN rb_ekstrakulikuler e ON pe.id_ekstrakulikuler = e.id_ekstrakulikuler
                          WHERE pe.nip_pembina = '$nip_pembina'") or die(mysql_error());

if (mysql_num_rows($qPembina) == 0) {
    echo "<div class='col-xs-12'><div class='alert alert-warning'>Anda belum terdaftar sebagai pembina ekskul manapun.</div></div>";
    return;
}

$rowPembina = mysql_fetch_assoc($qPembina);
$idEkskul = $rowPembina['id_ekstrakulikuler'];
$namaEkskul = $rowPembina['nama_ekstrakulikuler'];

// Ambil daftar tahun akademik
$qTahunList = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
$tahunAktif = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1"));

// Filter
$filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filterTahun = isset($_GET['tahun_akademik']) ? $_GET['tahun_akademik'] : $tahunAktif['id_tahun_akademik'];
$showAllMonths = ($filterBulan == 'all');

// Ambil nama tahun akademik yang dipilih
$qTahunNama = mysql_fetch_array(mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='" . mysql_real_escape_string($filterTahun) . "'"));
$namaTahunAkademik = $qTahunNama['nama_tahun'];

// Hitung jumlah hari di bulan ini
if (!$showAllMonths) {
    // Ambil tahun (angka) dari nama tahun akademik, misal "Semester Genap 2025/2026" -> ambil tahun sekarang
    $filterTahunAngka = date('Y');
    // Coba cek apakah GET tahun_angka dikirim
    if (isset($_GET['tahun_angka']) && is_numeric($_GET['tahun_angka'])) {
        $filterTahunAngka = $_GET['tahun_angka'];
    }
    $jumlahHari = date('t', mktime(0, 0, 0, intval($filterBulan), 1, intval($filterTahunAngka)));
} else {
    $filterTahunAngka = date('Y');
    if (isset($_GET['tahun_angka']) && is_numeric($_GET['tahun_angka'])) {
        $filterTahunAngka = $_GET['tahun_angka'];
    }
}

// Ambil daftar anggota ekskul yang aktif
$qAnggota = mysql_query("SELECT a.nisn, s.nama, jk.jenis_kelamin
                          FROM rb_anggota_ekstrakulikuler a
                          LEFT JOIN rb_siswa s ON a.nisn = s.nisn
                          LEFT JOIN rb_jenis_kelamin jk ON s.id_jenis_kelamin = jk.id_jenis_kelamin
                          WHERE a.id_ekstrakulikuler = '$idEkskul'
                          AND s.status_siswa = 'Aktif'
                          ORDER BY s.nama ASC") or die(mysql_error());

// Ambil semua data absensi dalam filter
if (!$showAllMonths) {
    $qAbsensi = mysql_query("SELECT nisn, tanggal, kode_kehadiran
                              FROM rb_absen_ekstrakulikuler
                              WHERE id_tahun_akademik = '" . mysql_real_escape_string($filterTahun) . "'
                              AND MONTH(tanggal) = '" . mysql_real_escape_string($filterBulan) . "'
                              AND YEAR(tanggal) = '" . mysql_real_escape_string($filterTahunAngka) . "'
                              ") or die(mysql_error());
} else {
    $qAbsensi = mysql_query("SELECT nisn, tanggal, kode_kehadiran
                              FROM rb_absen_ekstrakulikuler
                              WHERE id_tahun_akademik = '" . mysql_real_escape_string($filterTahun) . "'
                              ") or die(mysql_error());
}

$absensiData = [];
while ($row = mysql_fetch_assoc($qAbsensi)) {
    $absensiData[$row['nisn']][$row['tanggal']] = $row['kode_kehadiran'];
}

// Daftar bulan
$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
    '07' => 'Juli',    '08' => 'Agustus',   '09' => 'September',
    '10' => 'Oktober', '11' => 'November',  '12' => 'Desember'
];

$namaBulan = $showAllMonths ? 'Semua Bulan' : $bulanList[$filterBulan];
?>

<style>
    .table-responsive { overflow-x: auto; }
    .table-absen th, .table-absen td { text-align: center; vertical-align: middle !important; font-size: 12px; padding: 4px !important; }
    .table-absen th { background: #3c8dbc; color: #fff; }
    .table-absen .nama-col { text-align: left; white-space: nowrap; }
    @media print {
        .no-print { display: none !important; }
        .content-wrapper { margin-left: 0 !important; }
        .main-sidebar { display: none !important; }
        .main-header { display: none !important; }
        .main-footer { display: none !important; }
        .box { border: none !important; }
    }
</style>

<div class="col-md-12 print-page">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">Rekap Absensi Ekstrakurikuler <strong><?php echo $namaEkskul; ?></strong></h3>
        </div>
        <div class="box-body">
            <!-- Filter Form -->
            <div class="col-md-12 no-print">
                <form method="GET" action="">
                    <input type="hidden" name="view" value="rekap_absen_ekskul_pembina">
                    <div class="form-group col-md-3">
                        <label for="bulan">Pilih Bulan:</label>
                        <select name="bulan" class="form-control">
                            <option value="all" <?php echo $showAllMonths ? 'selected' : ''; ?>>-- Semua Bulan --</option>
                            <?php
                            foreach ($bulanList as $key => $val) {
                                $sel = (!$showAllMonths && $filterBulan == $key) ? 'selected' : '';
                                echo "<option value='$key' $sel>$val</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="tahun_akademik">Pilih Tahun Akademik:</label>
                        <select name="tahun_akademik" class="form-control">
                            <?php
                            // Reset pointer
                            $qTahunList2 = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                            while ($t = mysql_fetch_array($qTahunList2)) {
                                $sel = ($filterTahun == $t['id_tahun_akademik']) ? 'selected' : '';
                                echo "<option value='{$t['id_tahun_akademik']}' $sel>{$t['nama_tahun']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="tahun_angka">Tahun:</label>
                        <input type="number" name="tahun_angka" value="<?php echo $filterTahunAngka; ?>" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <button type="submit" class="btn btn-primary" style="margin-top: 25px;">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                        <button type="button" class="btn btn-success" style="margin-top: 25px;" onclick="window.print()">
                            <i class="fa fa-print"></i> Print
                        </button>
                    </div>
                </form>
            </div>

            <!-- Info Periode -->
            <div class="col-md-12">
                <h4>Data Absensi Ekskul <strong><?php echo $namaEkskul; ?></strong> - <?php echo $namaTahunAkademik; ?> - Periode: <?php echo $namaBulan; ?> <?php echo $filterTahunAngka; ?></h4>
            </div>

            <!-- Tabel Rekap -->
            <div class="col-md-12">
                <div class="table-responsive">
                    <?php if (!$showAllMonths) { 
                        // Ambil agenda ekskul untuk bulan dan tahun ini
                        $qAgenda = mysql_query("SELECT id_agenda_ekstrakulikuler, tanggal, pertemuan 
                                                FROM rb_agenda_ekstrakulikuler 
                                                WHERE id_ekstrakulikuler = '$idEkskul' 
                                                AND MONTH(tanggal) = '" . mysql_real_escape_string($filterBulan) . "' 
                                                AND YEAR(tanggal) = '" . mysql_real_escape_string($filterTahunAngka) . "' 
                                                ORDER BY tanggal ASC, pertemuan ASC");
                        $agendaList = [];
                        while ($ag = mysql_fetch_assoc($qAgenda)) {
                            $agendaList[] = $ag;
                        }
                        $jumlahPertemuan = count($agendaList);
                    ?>
                    <!-- ===== MODE PER BULAN (grid per agenda) ===== -->
                    <table class="table table-condensed table-bordered table-striped table-hover table-absen">
                        <thead>
                            <tr>
                                <th rowspan="2">No</th>
                                <th rowspan="2">NISN</th>
                                <th rowspan="2" class="nama-col">Nama Siswa</th>
                                <th rowspan="2">JK</th>
                                <?php if ($jumlahPertemuan > 0) { ?>
                                <th colspan="<?php echo $jumlahPertemuan; ?>">Pertemuan (Tanggal)</th>
                                <?php } else { ?>
                                <th rowspan="2">Belum ada pertemuan</th>
                                <?php } ?>
                                <th rowspan="2">H</th>
                                <th rowspan="2">S</th>
                                <th rowspan="2">I</th>
                                <th rowspan="2">A</th>
                            </tr>
                            <tr>
                                <?php 
                                if ($jumlahPertemuan > 0) {
                                    foreach ($agendaList as $ag) { 
                                        $tgl_format = date('d/m/Y', strtotime($ag['tanggal']));
                                        echo "<th>P.{$ag['pertemuan']}<br><small>({$tgl_format})</small></th>"; 
                                    }
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            while ($r = mysql_fetch_array($qAnggota)) {
                                $jk = ($r['jenis_kelamin'] == 'Laki-laki') ? 'L' : (($r['jenis_kelamin'] == 'Perempuan') ? 'P' : '-');
                                echo "<tr>
                                        <td>$no</td>
                                        <td>{$r['nisn']}</td>
                                        <td class='nama-col'>{$r['nama']}</td>
                                        <td>$jk</td>";

                                $totalH = $totalS = $totalI = $totalA = 0;

                                if ($jumlahPertemuan > 0) {
                                    foreach ($agendaList as $ag) {
                                        $tanggal = $ag['tanggal'];
                                        $status = isset($absensiData[$r['nisn']][$tanggal]) ? $absensiData[$r['nisn']][$tanggal] : '-';

                                        if ($status == 'H') $totalH++;
                                        elseif ($status == 'S') $totalS++;
                                        elseif ($status == 'I') $totalI++;
                                        elseif ($status == 'A') $totalA++;

                                        // Apply simple badge or color for readability (optional, but requested simple text might be fine)
                                        $color = '';
                                        if ($status == 'H') $color = 'color: #00a65a; font-weight: bold;';
                                        elseif ($status == 'S') $color = 'color: #f39c12; font-weight: bold;';
                                        elseif ($status == 'I') $color = 'color: #00c0ef; font-weight: bold;';
                                        elseif ($status == 'A') $color = 'color: #dd4b39; font-weight: bold;';

                                        echo "<td style='$color'>$status</td>";
                                    }
                                } else {
                                    echo "<td>-</td>";
                                }

                                echo "<td>$totalH</td>
                                      <td>$totalS</td>
                                      <td>$totalI</td>
                                      <td>$totalA</td>
                                    </tr>";
                                $no++;
                            }
                            ?>
                        </tbody>
                    </table>

                    <?php } else { ?>
                    <!-- ===== MODE SEMUA BULAN (rangkuman total H/S/I/A) ===== -->
                    <table class="table table-condensed table-bordered table-striped table-hover table-absen">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NISN</th>
                                <th class="nama-col">Nama Siswa</th>
                                <th>JK</th>
                                <?php
                                foreach ($bulanList as $key => $val) {
                                    echo "<th colspan='4'>$val</th>";
                                }
                                ?>
                                <th colspan="4">Total</th>
                            </tr>
                            <tr>
                                <th></th><th></th><th></th><th></th>
                                <?php
                                for ($m = 0; $m <= 12; $m++) {
                                    echo "<th>H</th><th>S</th><th>I</th><th>A</th>";
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            while ($r = mysql_fetch_array($qAnggota)) {
                                $jk = ($r['jenis_kelamin'] == 'Laki-laki') ? 'L' : (($r['jenis_kelamin'] == 'Perempuan') ? 'P' : '-');
                                echo "<tr>
                                        <td>$no</td>
                                        <td>{$r['nisn']}</td>
                                        <td class='nama-col'>{$r['nama']}</td>
                                        <td>$jk</td>";

                                $grandH = $grandS = $grandI = $grandA = 0;

                                foreach ($bulanList as $bKey => $bVal) {
                                    $mH = $mS = $mI = $mA = 0;
                                    if (isset($absensiData[$r['nisn']])) {
                                        foreach ($absensiData[$r['nisn']] as $tgl => $kode) {
                                            if (substr($tgl, 5, 2) == $bKey) {
                                                if ($kode == 'H') $mH++;
                                                elseif ($kode == 'S') $mS++;
                                                elseif ($kode == 'I') $mI++;
                                                elseif ($kode == 'A') $mA++;
                                            }
                                        }
                                    }
                                    $grandH += $mH; $grandS += $mS; $grandI += $mI; $grandA += $mA;
                                    echo "<td>$mH</td><td>$mS</td><td>$mI</td><td>$mA</td>";
                                }

                                echo "<td><b>$grandH</b></td><td><b>$grandS</b></td><td><b>$grandI</b></td><td><b>$grandA</b></td>";
                                echo "</tr>";
                                $no++;
                            }
                            ?>
                        </tbody>
                    </table>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>
