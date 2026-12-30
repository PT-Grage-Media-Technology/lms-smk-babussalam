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

<?php if ($_GET['act'] == '') { ?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Rekap Absensi Siswa</h3>

                <!-- FILTER -->
                <form method="GET" action="" style="margin-top:10px;">
                    <input type="hidden" name="view" value="rekapabsenkelas">

                    <!-- Search Nama Kelas -->
                    <input type="text" name="search_kelas"
                        placeholder="Cari nama kelas..."
                        value="<?php echo isset($_GET['search_kelas']) ? $_GET['search_kelas'] : ''; ?>"
                        style="padding:5px; width:200px;">

                    <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                </form>

            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <?php
                    // ================= SETUP =================
                    $limit = 10;
                    $page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                    if ($page < 1) $page = 1;

                    $start = ($page - 1) * $limit;

                    // ================= FILTER =================
                    $where = "WHERE k.aktif = 'Ya'";

                    if (!empty($_GET['search_kelas'])) {
                        $search = mysql_real_escape_string($_GET['search_kelas']);
                        $where .= " AND k.nama_kelas LIKE '%$search%'";
                    }

                    // ================= TOTAL DATA =================
                    $totalQuery = mysql_query("
                        SELECT COUNT(*) as total
                        FROM rb_kelas k
                        $where
                    ") or die(mysql_error());

                    $totalData  = mysql_fetch_array($totalQuery);
                    $totalRows  = $totalData['total'];
                    $totalPages = ceil($totalRows / $limit);

                    // ================= QUERY DATA =================
                    $tampil = mysql_query("
    SELECT k.kode_kelas, k.nama_kelas, g.nama_guru
    FROM rb_kelas k
    LEFT JOIN rb_guru g ON k.nip = g.nip
    $where
    ORDER BY k.nama_kelas ASC
    LIMIT $start, $limit
") or die(mysql_error());

                    $no = $start + 1;
                    ?>

                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:20px">No</th>
                                <th>Kelas</th>
                                <th>Wali Kelas</th>
                                <?php if ($_SESSION['level'] != 'kepala') { ?>
                                    <th>Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysql_fetch_array($tampil)) { ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $r['nama_kelas']; ?></td>
                                    <td><?php echo $r['nama_guru'] ? $r['nama_guru'] : '-'; ?></td>

                                    <?php if ($_SESSION['level'] != 'kepala') { ?>
                                        <td style="width:70px">
                                            <center>
                                                <a class="btn btn-success btn-xs"
                                                    href="index.php?view=rekapabsenkelas&act=tampil_kelas&id=<?php echo $r['kode_kelas']; ?>">
                                                    Tampilkan
                                                </a>
                                            </center>
                                        </td>
                                    <?php } ?>
                                </tr>
                            <?php } ?>

                            <?php if ($totalRows == 0) { ?>
                                <tr>
                                    <td colspan="4" align="center">Data tidak ditemukan</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>

                    <!-- ================= PAGINATION ================= -->
                    <div style="margin-top:15px;">
                        <ul class="pagination">

                            <!-- Prev -->
                            <?php if ($page > 1) { ?>
                                <li>
                                    <a href="?view=rekapabsenkelas&page=<?php echo $page - 1; ?>&search_kelas=<?php echo @$_GET['search_kelas']; ?>">
                                        &laquo;
                                    </a>
                                </li>
                            <?php } ?>

                            <!-- Number -->
                            <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                                <li>
                                    <a href="?view=rekapabsenkelas&page=<?php echo $i; ?>&search_kelas=<?php echo @$_GET['search_kelas']; ?>"
                                        style="<?php echo ($i == $page) ? 'font-weight:bold;background:#ddd;' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php } ?>

                            <!-- Next -->
                            <?php if ($page < $totalPages) { ?>
                                <li>
                                    <a href="?view=rekapabsenkelas&page=<?php echo $page + 1; ?>&search_kelas=<?php echo @$_GET['search_kelas']; ?>">
                                        &raquo;
                                    </a>
                                </li>
                            <?php } ?>

                        </ul>
                    </div>

                </div>
            </div>
        </div><!-- /.box-body -->

    </div>
    </div>
<?php
} elseif ($_GET['act'] == 'tampil_kelas') {

    // --- Fetch class and subject info
    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'"));
    // $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran WHERE kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'"));

    // --- Filter bulan & tahun
    $filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
    $filterTahun = isset($_GET['tahun']) ? (strlen($_GET['tahun']) == 2 ? '20' . $_GET['tahun'] : $_GET['tahun']) : date('Y');
    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $filterBulan, $filterTahun);

    // --- Ambil semua absensi di bulan & tahun ini (1x query)

    // --- Ambil semua siswa aktif di kelas
    // --- Ambil semua siswa aktif di kelas
    $qSiswa = mysql_query("
    SELECT nisn, nama 
    FROM rb_siswa 
    WHERE kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'
      AND status_siswa='Aktif'
");

    $dataSiswa = [];
    $nisnList = [];

    while ($s = mysql_fetch_assoc($qSiswa)) {
        $dataSiswa[$s['nisn']] = $s['nama'];
        $nisnList[] = "'" . mysql_real_escape_string($s['nisn']) . "'";
    }

    $nisnString = !empty($nisnList) ? implode(",", $nisnList) : "''";

    // --- Ambil absensi (urut dari awal → nanti kita replace jadi yang terakhir kalau perlu)
    $qAbsensi = mysql_query("
    SELECT nisn, tanggal, kode_kehadiran, waktu_input
    FROM rb_absensi_siswa 
    WHERE nisn IN ($nisnString)
      AND MONTH(tanggal)='" . mysql_real_escape_string($filterBulan) . "'
      AND YEAR(tanggal)='" . mysql_real_escape_string($filterTahun) . "'
    ORDER BY waktu_input ASC
");

    $absensiData = [];

    while ($row = mysql_fetch_assoc($qAbsensi)) {

        $nisn = $row['nisn'];
        $tanggal = $row['tanggal'];
        $statusBaru = $row['kode_kehadiran'];

        if (!isset($absensiData[$nisn][$tanggal])) {
            $absensiData[$nisn][$tanggal] = $statusBaru;
        } else {

            $statusLama = $absensiData[$nisn][$tanggal];

            // 🔥 PRIORITAS 1: A selalu menang
            if ($statusBaru == 'A') {
                $absensiData[$nisn][$tanggal] = 'A';
            }

            // 🔥 PRIORITAS 2: jika belum ada A
            elseif ($statusLama != 'A') {

                // kalau status baru bukan H → replace (ambil yang terakhir S/I)
                if ($statusBaru != 'H') {
                    $absensiData[$nisn][$tanggal] = $statusBaru;
                }

                // kalau status baru H → abaikan
            }
        }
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
                            <input type='hidden' name='view' value='rekapabsenkelas'>
                            <input type='hidden' name='act' value='tampil_kelas'>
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
                        <div class='table-responsive'>
                            <table class='table table-condensed table-bordered table-striped table-hover'>
                                <thead>
                                    <tr>
                                        <th rowspan='2'>No</th>
                                        <th rowspan='2'>NISN</th>
                                        <th rowspan='2'>Nama Siswa</th>
                                        <th rowspan='2'>JK</th>
                                        <th colspan='$jumlahHari'>Tanggal</th>
                                        <th rowspan='2'>H</th>
                                        <th rowspan='2'>S</th>
                                        <th rowspan='2'>I</th>
                                        <th rowspan='2'>A</th>
                                    </tr>
                                    <tr>";


    for ($i = 1; $i <= $jumlahHari; $i++) {
        echo "<th>$i</th>";
    }
    echo "                          </tr>
                                </thead>
                                <tbody>";

    // --- Loop siswa
    $no = 1;
    $tampil = mysql_query("SELECT * 
                           FROM rb_siswa a 
                           JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                           WHERE status_siswa = 'Aktif' 
                           AND a.kode_kelas='" . mysql_real_escape_string($_GET['id']) . "' 
                           ORDER BY a.id_siswa");
    while ($r = mysql_fetch_array($tampil)) {
        echo "<tr>
                <td>$no</td>
                <td>{$r['nisn']}</td>
                <td>{$r['nama']}</td>
                <td>" . ($r['jenis_kelamin'] == 'Laki-laki' ? 'L' : ($r['jenis_kelamin'] == 'Perempuan' ? 'P' : '-')) . "</td>";

        $totalHadir = $totalSakit = $totalIzin = $totalAlpa = 0;

        for ($i = 1; $i <= $jumlahHari; $i++) {
            $tanggal = $filterTahun . '-' . $filterBulan . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $status = isset($absensiData[$r['nisn']][$tanggal]) ? $absensiData[$r['nisn']][$tanggal] : '-';

            if ($status == 'H')
                $totalHadir++;
            elseif ($status == 'S')
                $totalSakit++;
            elseif ($status == 'I')
                $totalIzin++;
            elseif ($status == 'A')
                $totalAlpa++;

            echo "<td align='center'>$status</td>";
        }

        echo "<td align='center'>$totalHadir</td>
              <td align='center'>$totalSakit</td>
              <td align='center'>$totalIzin</td>
              <td align='center'>$totalAlpa</td>
            </tr>";
        $no++;
    }

    echo "              </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>";



?>
<?php
} elseif ($_GET['act'] == 'tampil_kelas_pertemuan') {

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
                    var_dump($r);   // 🟢 akan menampilkan array lengkap kolom
                    exit;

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