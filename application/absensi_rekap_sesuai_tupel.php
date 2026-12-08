<style>
    .table-responsive {
        overflow-x: auto;
        /* Hanya aktifkan scroll horizontal jika diperlukan */
    }

    @media (min-width: 768px) {
        .table-responsive {
            overflow-x: visible;
            /* Nonaktifkan scroll horizontal di desktop */
        }
    }
</style>

<?php if ($_GET[act] == '') { ?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title"><?php if (isset($_GET[kelas]) and isset($_GET[tahun])) {
                    echo "Rekap Absensi siswa";
                } else {
                    echo "Rekap Absensi Siswa Pada Tahun " . date('Y');
                } ?></h3>
                <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name='view' value='rekapabsensiswa'>

                    <!-- Dropdown Tahun Akademik -->
                    <select name='tahun' style='padding:4px' onchange="this.form.submit()">
                        <?php
                        echo "<option value=''>- Pilih Tahun Akademik -</option>";

                        // Query untuk mendapatkan semua tahun akademik
                        $query_tahun_akademik = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                        $tahun_akademik_terbaru = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));

                        while ($row = mysql_fetch_array($query_tahun_akademik)) {
                            // Pilih tahun sesuai dengan $_GET['tahun'], atau default ke tahun terbaru
                            if ($_GET['tahun'] == $row['id_tahun_akademik']) {
                                echo "<option value='" . $row['id_tahun_akademik'] . "' selected>" . $row['nama_tahun'] . "</option>";
                            } elseif (!isset($_GET['tahun']) && $row['id_tahun_akademik'] == $tahun_akademik_terbaru['id_tahun_akademik']) {
                                echo "<option value='" . $row['id_tahun_akademik'] . "' selected>" . $row['nama_tahun'] . "</option>";
                            } else {
                                echo "<option value='" . $row['id_tahun_akademik'] . "'>" . $row['nama_tahun'] . "</option>";
                            }
                        }
                        ?>
                    </select>

                    <!-- Dropdown Kelas -->
                    <select name='kelas' style='padding:4px' onchange="this.form.submit()">
                        <?php
                        echo "<option value=''>- Pilih Kelas -</option>";

                        // Query untuk mendapatkan semua kelas
                        $kelas = mysql_query("SELECT * FROM rb_kelas");
                        while ($k = mysql_fetch_array($kelas)) {
                            // Pilih kelas sesuai dengan $_GET['kelas']
                            if ($_GET['kelas'] == $k['kode_kelas']) {
                                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
                            } else {
                                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                            }
                        }
                        ?>
                    </select>
                </form>

            </div><!-- /.box-header -->
            <div class="box-body">
                <div class="table-responsive">
                    <table id="example" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style='width:20px'>No</th>
                                <th>Jadwal Pelajaran</th>
                                <th>Kelas</th>
                                <th>Guru</th>
                                <th>Hari</th>
                                <th>Mulai</th>
                                <th>Selesai</th>
                                <th>Ruangan</th>
                                <th>Semester</th>
                                <?php if ($_SESSION['level'] != 'kepala') { ?>
                                    <th>Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (isset($_GET['kelas']) && isset($_GET['tahun'])) {
                                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, 
                              c.nama_guru, d.nama_ruangan 
                       FROM rb_jadwal_pelajaran a 
                       LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                       LEFT JOIN rb_guru c ON a.nip=c.nip 
                       LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                       LEFT JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                       WHERE a.kode_kelas='" . mysql_real_escape_string($_GET['kelas']) . "' 
                         AND a.id_tahun_akademik='" . mysql_real_escape_string($_GET['tahun']) . "' 
                         AND b.kode_kurikulum='" . mysql_real_escape_string($kurikulum['kode_kurikulum']) . "' 
                       ORDER BY a.hari DESC
") or die("MySQL Error: " . mysql_error());

                            }
                            $no = 1;
                            while ($r = mysql_fetch_array($tampil)) {
                                echo "<tr><td>$no</td>
                            <td>$r[namamatapelajaran]</td>
                            <td>$r[nama_kelas]</td>
                            <td>$r[nama_guru]</td>
                            <td>$r[hari]</td>
                            <td>$r[jam_mulai]</td>
                            <td>$r[jam_selesai]</td>
                            <td>$r[nama_ruangan]</td>
                            <td>$r[id_tahun_akademik]</td>";
                                echo "<td style='width:70px !important'><center>
                                <a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=rekapabsensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]&jdwl=$r[kodejdwl]&bulan=" . date('m') . "&tahun=" . date('y') . "'><span class='glyphicon glyphicon-th'></span> Tampilkan</a>
                            </center></td>";
                                echo "</tr>";
                                $no++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div><!-- /.box-body -->
            <?php
            if ($_GET[kelas] == '' and $_GET[tahun] == '') {
                echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
            }
            ?>
        </div>
    </div>
    <?php
} elseif ($_GET['act'] == 'tampilabsen') {

    // --- Fetch class and subject info
    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'"));
    $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran WHERE kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'"));

    // --- Filter bulan & tahun
    $filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
    $filterTahun = isset($_GET['tahun']) ? (strlen($_GET['tahun']) == 2 ? '20' . $_GET['tahun'] : $_GET['tahun']) : date('Y');
    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $filterBulan, $filterTahun);

    // --- Ambil semua absensi di bulan & tahun ini (1x query)
    $qAbsensi = mysql_query("
        SELECT nisn, tanggal, kode_kehadiran 
        FROM rb_absensi_siswa 
        WHERE kodejdwl='" . mysql_real_escape_string($_GET['jdwl']) . "'
          AND MONTH(tanggal)='" . mysql_real_escape_string($filterBulan) . "'
          AND YEAR(tanggal)='" . mysql_real_escape_string($filterTahun) . "'
    ");

    $absensiData = [];
    while ($row = mysql_fetch_assoc($qAbsensi)) {
        $absensiData[$row['nisn']][$row['tanggal']] = $row['kode_kehadiran'];
    }

    // --- Tampilkan HTML
    echo "<div class='col-md-12 print-page'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Rekap Data Absensi Kelas <strong>{$d['nama_kelas']}</strong> Tahun $filterTahun Bulan $filterBulan</h3>
                </div>
                <div class='box-body'>
                    <div class='col-md-12'>
                        <form method='GET' action=''>
                            <input type='hidden' name='view' value='rekapabsensiswa_hari_mengajar'>
                            <input type='hidden' name='act' value='tampilabsen'>
                            <input type='hidden' name='id' value='{$_GET['id']}'>
                            <input type='hidden' name='kd' value='{$_GET['kd']}'>
                            <input type='hidden' name='jdwl' value='{$_GET['jdwl']}'>
                            <div class='form-group col-md-4'>
                                <label for='bulan'>Pilih Bulan:</label>
                                <select name='bulan' class='form-control'>";
    $bulanList = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    ];
    foreach ($bulanList as $key => $val) {
        $sel = ($filterBulan == $key) ? 'selected' : '';
        echo "<option value='$key' $sel>$val</option>";
    }
    echo "                  </select>
                            </div>
                            <div class='form-group col-md-4'>
                                <label for='tahun'>Pilih Tahun:</label>
                                <input type='number' name='tahun' value='$filterTahun' class='form-control'>
                            </div>
                            <div class='form-group col-md-4'>
                                <button type='submit' class='btn btn-primary' style='margin-top: 25px;'>Filter</button>
                                <button type='button' class='btn btn-success' style='margin-top: 25px;' onclick='window.print()'>Print</button>
                            </div>
                        </form>
                    </div>
    
                    <div class='col-md-12'>
                        <h4>Data Absensi Siswa Periode: $filterBulan - $filterTahun</h4>
                    </div>
    
                    <div class='col-md-12'>
                        ";

 // --- Tentukan bulan & tahun filter
$filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$filterTahun = isset($_GET['tahun']) ? (strlen($_GET['tahun']) == 2 ? '20' . $_GET['tahun'] : $_GET['tahun']) : date('Y');

// --- Ambil semua tanggal jadwal mengajar DI BULAN & TAHUN ini
$query = mysql_query("
    SELECT 
        @rownum := @rownum + 1 AS pertemuan,
        a.tanggal
    FROM rb_journal_list a, (SELECT @rownum := 0) r
    WHERE a.kodejdwl = '" . mysql_real_escape_string($_GET['jdwl']) . "'
      AND DATE_FORMAT(a.tanggal, '%c') = '" . (int)$filterBulan . "'
      AND DATE_FORMAT(a.tanggal, '%Y') = '" . (int)$filterTahun . "'
    ORDER BY a.tanggal ASC
");



// Buat array tanggal
$jadwalTanggal = [];
while ($row = mysql_fetch_array($query)) {
    $jadwalTanggal[] = [
        'pertemuan' => $row['pertemuan'],
        'tanggal'   => $row['tanggal']
    ];
}

foreach ($jadwalTanggal as $j) {
    echo "Pertemuan ke-" . $j['pertemuan'] . " : " . date('d-m-Y', strtotime($j['tanggal'])) . "<br>";
}

// Hitung jumlah tanggal untuk colspan
$jumlahTanggal = count($jadwalTanggal);

// --- Tampilkan HTML
echo "<div class='table-responsive'>
        <table class='table table-condensed table-bordered table-striped table-hover'>
            <thead>
                <tr>
                    <th rowspan='2'>No</th>
                    <th rowspan='2'>NISN</th>
                    <th rowspan='2'>Nama Siswa</th>
                    <th rowspan='2'>JK</th>";

// Hanya tampilkan header tanggal jika ada jadwal
if ($jumlahTanggal > 0) {
    echo "<th colspan='$jumlahTanggal'>Tanggal</th>
          <th rowspan='2'>H</th>
          <th rowspan='2'>S</th>
          <th rowspan='2'>I</th>
          <th rowspan='2'>A</th>";
}

echo "</tr>";

// --- Baris kedua header: tanggal per kolom
// --- Baris kedua header: tanggal per kolom
if ($jumlahTanggal > 0) {
    echo "<tr>";
    foreach ($jadwalTanggal as $tanggal) {
        $tgl = date('d', strtotime($tanggal['tanggal'])); // tanggal asli
        echo "<th>$tgl<br>Pertemuan Ke-" . $tanggal['pertemuan'] . "</th>";
    }
    echo "</tr>";
}


echo "</thead><tbody>";

// --- Loop siswa
$no = 1;
$tampil = mysql_query("SELECT * 
                       FROM rb_siswa a 
                       JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                       WHERE a.kode_kelas='" . mysql_real_escape_string($_GET['id']) . "' 
                       ORDER BY a.id_siswa");
while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
            <td>$no</td>
            <td>{$r['nisn']}</td>
            <td>{$r['nama']}</td>
            <td>" . ($r['jenis_kelamin'] == 'Laki-laki' ? 'L' : ($r['jenis_kelamin'] == 'Perempuan' ? 'P' : '-')) . "</td>";

    $totalHadir = $totalSakit = $totalIzin = $totalAlpa = 0;

    if ($jumlahTanggal > 0) {
        foreach ($jadwalTanggal as $tanggal) {
            $status = isset($absensiData[$r['nisn']][$tanggal['tanggal']]) ? $absensiData[$r['nisn']][$tanggal['tanggal']] : '-';

            if ($status == 'H') $totalHadir++;
            elseif ($status == 'S') $totalSakit++;
            elseif ($status == 'I') $totalIzin++;
            elseif ($status == 'A') $totalAlpa++;

            echo "<td align='center'>$status</td>";
        }

        echo "<td align='center'>$totalHadir</td>
              <td align='center'>$totalSakit</td>
              <td align='center'>$totalIzin</td>
              <td align='center'>$totalAlpa</td>";
    }

    echo "</tr>";
    $no++;
}

echo "</tbody></table></div>";




?>
<?php
} elseif ($_GET['act'] == 'tampilabsen_pertemuan') {

    // Fetch class and subject information
    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas='{$_GET['id']}'"));
    $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran WHERE kode_pelajaran='{$_GET['kd']}'"));

    // Get the filter values for month and year, default to current month and year
    // $filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
    // $filterTahun = isset($_GET['tahun']) ? (strlen($_GET['tahun']) == 2 ? '20' . $_GET['tahun'] : $_GET['tahun']) : date('Y');
    // $jumlahHari  = cal_days_in_month(CAL_GREGORIAN, $filterBulan, $filterTahun);
    ?>
    <div class="box">
        <div class="box-body">
            <table id="example1" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th style='width:20px'>No</th>
                        <!-- <th>Kode Pelajaran</th> -->
                        <th>Nama Pelajaran</th>
                        <th>Kelas</th>
                        <th>Guru</th>
                        <th>Hari</th>
                        <th>Tanggal</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Ruangan</th>
                        <th>Semester</th>
                        <th>Pertemuan</th>
                        <th></th>
                        <?php if ($_SESSION['level'] != 'kepala') { ?>
                            <th style="width:70px">Action</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $idGuru = mysql_real_escape_string($_SESSION['id']);

                    $tampil = mysql_query("
             SELECT a.*,
                    e.nama_kelas,
                    b.namamatapelajaran,
                    b.kode_pelajaran,
                    c.nama_guru,
                    d.nama_ruangan
             FROM rb_jadwal_pelajaran a
             JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
             JOIN rb_guru c ON a.nip = c.nip
             JOIN rb_ruangan d ON a.kode_ruangan = d.kode_ruangan
             JOIN rb_kelas e ON a.kode_kelas = e.kode_kelas
             WHERE a.nip = '$idGuru'
               AND a.id_tahun_akademik = (
                   SELECT id_tahun_akademik
                   FROM rb_tahun_akademik
                   ORDER BY id_tahun_akademik DESC
                   LIMIT 1
               )
             ORDER BY a.hari DESC
         ");

                    // cek apakah query jalan
                    if (!$tampil) {
                        die('Query Error : ' . mysql_error());
                    }

                    $r = mysql_fetch_array($tampil);
                    // var_dump($r);   // 🟢 akan menampilkan array lengkap kolom
                    // exit;

                    if (isset($_GET['hapus'])) {
                        mysql_query("DELETE FROM hari_libur_nasional WHERE id='{$_GET['hapus']}'");
                        echo "<script>document.location='index.php?view=hari_libur_nasional';</script>";
                    }
                    echo "</tbody>
                </table>
                </div>
                </div>";
                    ?>

                    <?php
} // end elseif
?>


                <style>
                    @media print {

                        .btn,
                        .box-header,
                        form {
                            display: none;
                        }

                        @page {
                            size: A4 landscape;
                            /* Ensure A4 size in landscape mode */
                            margin: 0;
                            /* Remove default margin */
                            margin-top: 4px;
                            /* Remove default margin */
                        }

                        /* Scale the content to fit on A4 landscape */
                        .print-page {
                            transform-origin: top center;
                            /* Scale from the top-center */
                            width: 100%;
                            margin: 0;
                        }

                        .table-responsive {
                            width: 100%;
                            overflow-x: visible;
                        }

                        table {
                            width: 100%;
                            /* Ensure table takes up the full page width */
                        }

                        /* Optional: Remove margin and padding of the page for cleaner printing */
                        html,
                        body {
                            margin: 0;
                            padding: 0;
                        }
                    }

                    .table-responsive {
                        overflow-x: auto;
                    }
                </style>