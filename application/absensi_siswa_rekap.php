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
                <h3 class="box-title"><?php if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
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

                        // Query untuk mendapatkan semua tahun akademik (default ke semester aktif)
                        $query_tahun_akademik = mysql_query("SELECT id_tahun_akademik, nama_tahun, aktif FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                        $q_ta_aktif = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1");
                        if (!$q_ta_aktif || mysql_num_rows($q_ta_aktif) == 0) {
                            $q_ta_aktif = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
                        }
                        $tahun_akademik_aktif = mysql_fetch_array($q_ta_aktif);

                        while ($row = mysql_fetch_array($query_tahun_akademik)) {
                            $labelAktif = ($row['aktif'] == 'Ya') ? ' (Aktif)' : '';
                            // Pilih tahun sesuai dengan $_GET['tahun'], atau default ke semester aktif
                            if ($_GET['tahun'] == $row['id_tahun_akademik']) {
                                echo "<option value='" . $row['id_tahun_akademik'] . "' selected>" . $row['nama_tahun'] . $labelAktif . "</option>";
                            } elseif (!isset($_GET['tahun']) && $row['id_tahun_akademik'] == $tahun_akademik_aktif['id_tahun_akademik']) {
                                echo "<option value='" . $row['id_tahun_akademik'] . "' selected>" . $row['nama_tahun'] . $labelAktif . "</option>";
                            } else {
                                echo "<option value='" . $row['id_tahun_akademik'] . "'>" . $row['nama_tahun'] . $labelAktif . "</option>";
                            }
                        }
                        ?>
                    </select>

                    <!-- Dropdown Kelas -->
                    <select name='kelas' style='padding:4px' onchange="this.form.submit()">
                        <?php

                        // Cek apakah guru punya wali kelas
                        $tampil = mysql_query("SELECT * FROM rb_kelas ke 
                       JOIN rb_guru gu ON ke.nip=gu.nip 
                       WHERE ke.nip='$_SESSION[id]'");

                        if (mysql_num_rows($tampil) > 0) {
                            // Guru ini wali kelas → hanya tampilkan kelas yg dia waliin
                            echo "<option value=''>- Pilih Kelas - </option>";
                            while ($k = mysql_fetch_array($tampil)) {
                                if ($_GET['kelas'] == $k['kode_kelas']) {
                                    echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
                                } else {
                                    echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                                }
                            }
                        } else {
                            // Bukan wali kelas → tampilkan semua kelas
                            echo "<option value=''>- Pilih Kelas - </option>";
                            $kelas = mysql_query("SELECT * FROM rb_kelas");
                            while ($k = mysql_fetch_array($kelas)) {
                                if ($_GET['kelas'] == $k['kode_kelas']) {
                                    echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
                                } else {
                                    echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                                }
                            }
                        }
                        ?>

                    </select>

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
                                <a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=rekapabsensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]&jdwl=$r[kodejdwl]&tahun=$r[id_tahun_akademik]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a>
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
            if ($_GET['kelas'] == '' and $_GET['tahun'] == '') {
                echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
            }
            ?>
        </div>
    </div>
    <?php
} elseif ($_GET['act'] == 'tampilabsen') {

    // --- Fetch class and subject info
    $kelasEsc = mysql_real_escape_string($_GET['id']);
    $kdEsc = mysql_real_escape_string($_GET['kd']);
    $jdwlEsc = mysql_real_escape_string($_GET['jdwl']);
    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas='$kelasEsc'"));
    $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran WHERE kode_pelajaran='$kdEsc'"));

    // --- Ambil semester aktif dari rb_tahun_akademik (fallback ke id terbaru jika tidak ada yang aktif='Ya')
    $qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1");
    if (!$qTahunAktif || mysql_num_rows($qTahunAktif) == 0) {
        $qTahunAktif = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
    }
    $tahunAktif = mysql_fetch_assoc($qTahunAktif);

    // --- Filter berdasarkan id_tahun_akademik (default ke semester aktif)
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

    $filterTahunAkademik = $selectedTahun['id_tahun_akademik'];
    $namaSemester = $selectedTahun['nama_tahun'];
    $tahunAkdEsc = mysql_real_escape_string($filterTahunAkademik);

    // --- Ambil semua absensi di semester (id_tahun_akademik) ini (1x query)
    $qAbsensi = mysql_query("
        SELECT a.nisn, a.tanggal, a.kode_kehadiran 
        FROM rb_absensi_siswa a
        LEFT JOIN rb_jadwal_pelajaran j ON a.kodejdwl = j.kodejdwl
        WHERE a.kodejdwl='$jdwlEsc'
          AND (a.id_tahun_akademik='$tahunAkdEsc' OR (a.id_tahun_akademik=0 AND j.id_tahun_akademik='$tahunAkdEsc'))
    ");

    $absensiData = [];
    while ($row = mysql_fetch_assoc($qAbsensi)) {
        $absensiData[$row['nisn']][$row['tanggal']] = $row['kode_kehadiran'];
    }

    // --- Ambil semua tanggal pertemuan pada semester (id_tahun_akademik) ini
    $queryPertemuan = mysql_query("
        SELECT 
            @rownum := @rownum + 1 AS pertemuan,
            a.tanggal
        FROM rb_journal_list a
        JOIN rb_jadwal_pelajaran j ON a.kodejdwl = j.kodejdwl
        JOIN (SELECT @rownum := 0) r
        WHERE a.kodejdwl = '$jdwlEsc'
          AND j.id_tahun_akademik = '$tahunAkdEsc'
        ORDER BY a.tanggal ASC
    ");

    $jadwalTanggal = [];
    while ($row = mysql_fetch_array($queryPertemuan)) {
        $jadwalTanggal[] = [
            'pertemuan' => $row['pertemuan'],
            'tanggal'   => $row['tanggal']
        ];
    }
    $jumlahTanggal = count($jadwalTanggal);

    // --- Ambil seluruh siswa sekali saja untuk dipakai di tampilan layar dan cetak
    $siswaList = [];
    $tampil = mysql_query("SELECT a.*, b.jenis_kelamin
                           FROM rb_siswa a 
                           JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                           WHERE a.kode_kelas='$kelasEsc' 
                             AND a.status_siswa='Aktif'
                           ORDER BY a.id_siswa");
    while ($rowSiswa = mysql_fetch_array($tampil)) {
        $siswaList[] = $rowSiswa;
    }

    // --- Tampilkan HTML
    echo "<div class='col-md-12 print-page'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Rekap Data Absensi Kelas <strong>{$d['nama_kelas']}</strong> - $namaSemester</h3>
                </div>
                <div class='box-body'>
                    <div class='col-md-12'>
                        <form method='GET' action=''>
                            <input type='hidden' name='view' value='rekapabsensiswa'>
                            <input type='hidden' name='act' value='tampilabsen'>
                            <input type='hidden' name='id' value='{$_GET['id']}'>
                            <input type='hidden' name='kd' value='{$_GET['kd']}'>
                            <input type='hidden' name='jdwl' value='{$_GET['jdwl']}'>
                            <div class='form-group col-md-6'>
                                <label for='tahun'>Pilih Semester / Tahun Akademik:</label>
                                <select name='tahun' id='tahun' class='form-control'>";
    $qTahunList = mysql_query("SELECT id_tahun_akademik, nama_tahun, aktif FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    while ($t = mysql_fetch_assoc($qTahunList)) {
        $sel = ($filterTahunAkademik == $t['id_tahun_akademik']) ? 'selected' : '';
        $labelAktif = ($t['aktif'] == 'Ya') ? ' (Aktif)' : '';
        echo "<option value='{$t['id_tahun_akademik']}' $sel>{$t['nama_tahun']}$labelAktif</option>";
    }
    echo "                  </select>
                            </div>
                            <div class='form-group col-md-4'>
                                <button type='submit' class='btn btn-primary' style='margin-top: 25px;'>Filter</button>
                                <button type='button' class='btn btn-success' style='margin-top: 25px;' onclick='window.print()'>Print</button>
                            </div>
                        </form>
                    </div>
    
                    <div class='col-md-12 screen-only'>
                        <h4>Data Absensi Siswa Semester: $namaSemester</h4>
                    </div>
    
                    <div class='col-md-12'>
                        <div class='screen-only'>
                            <div class='table-responsive'>
                                <table class='table table-condensed table-bordered table-striped table-hover'>
                                    <thead>
                                        <tr>
                                            <th rowspan='2'>No</th>
                                            <th rowspan='2'>NISN</th>
                                            <th rowspan='2'>Nama Siswa</th>
                                            <th rowspan='2'>JK</th>";

    if ($jumlahTanggal > 0) {
        echo "<th colspan='$jumlahTanggal'>Tanggal / Pertemuan</th>
              <th rowspan='2'>H</th>
              <th rowspan='2'>S</th>
              <th rowspan='2'>I</th>
              <th rowspan='2'>A</th>";
    }

    echo "</tr>";

    if ($jumlahTanggal > 0) {
        echo "<tr>";
        foreach ($jadwalTanggal as $tanggal) {
            $tgl = date('d/m', strtotime($tanggal['tanggal']));
            echo "<th>$tgl<br>P-{$tanggal['pertemuan']}</th>";
        }
        echo "</tr>";
    }

    echo "</thead><tbody>";

    $no = 1;
    foreach ($siswaList as $r) {
        $jk = ($r['jenis_kelamin'] == 'Laki-laki' ? 'L' : ($r['jenis_kelamin'] == 'Perempuan' ? 'P' : '-'));
        echo "<tr>
                <td>$no</td>
                <td>{$r['nisn']}</td>
                <td>{$r['nama']}</td>
                <td align='center'>$jk</td>";

        if ($jumlahTanggal > 0) {
            $totalHadir = $totalSakit = $totalIzin = $totalAlpa = 0;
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

    echo "              </tbody>
                            </table>
                        </div>
                    </div>";

    // --- Tampilan CETAK (A4 landscape, maksimal 5 pertemuan per halaman, NISN/Nama/JK selalu tampil di setiap halaman)
    echo "<div class='print-only'>";

    $chunks = ($jumlahTanggal > 0) ? array_chunk($jadwalTanggal, 5) : [[]];
    $totalChunks = count($chunks);

    foreach ($chunks as $chunkIdx => $chunk) {
        $isLastChunk = ($chunkIdx === $totalChunks - 1);
        $chunkClass = $isLastChunk ? 'print-chunk print-chunk-last' : 'print-chunk';
        $chunkCount = count($chunk);

        if ($chunkCount > 0) {
            $pStart = $chunk[0]['pertemuan'];
            $pEnd = $chunk[$chunkCount - 1]['pertemuan'];
            $infoPertemuan = "Pertemuan ke-$pStart" . ($pStart != $pEnd ? " s/d $pEnd" : "");
        } else {
            $infoPertemuan = "Belum ada pertemuan";
        }

        $mapelInfo = !empty($m['namamatapelajaran']) ? " | Mata Pelajaran: <strong>{$m['namamatapelajaran']}</strong>" : "";

        echo "<div class='$chunkClass'>
                <div class='print-title'>
                    <h4>Rekap Data Absensi Kelas <strong>{$d['nama_kelas']}</strong> - $namaSemester</h4>
                    <p>$infoPertemuan$mapelInfo</p>
                </div>
                <table class='table table-condensed table-bordered print-table'>
                    <thead>
                        <tr>
                            <th rowspan='2' class='col-no'>No</th>
                            <th rowspan='2' class='col-nisn'>NISN</th>
                            <th rowspan='2' class='col-nama'>Nama Siswa</th>
                            <th rowspan='2' class='col-jk'>JK</th>";

        if ($chunkCount > 0) {
            echo "<th colspan='$chunkCount'>Tanggal / Pertemuan</th>";
            if ($isLastChunk) {
                echo "<th rowspan='2' class='col-sum'>H</th>
                      <th rowspan='2' class='col-sum'>S</th>
                      <th rowspan='2' class='col-sum'>I</th>
                      <th rowspan='2' class='col-sum'>A</th>";
            }
        }

        echo "</tr>";

        if ($chunkCount > 0) {
            echo "<tr>";
            foreach ($chunk as $tanggal) {
                $tgl = date('d/m/Y', strtotime($tanggal['tanggal']));
                echo "<th class='col-tgl'>$tgl<br>Pertemuan Ke-{$tanggal['pertemuan']}</th>";
            }
            echo "</tr>";
        }

        echo "</thead><tbody>";

        $no = 1;
        foreach ($siswaList as $r) {
            $jk = ($r['jenis_kelamin'] == 'Laki-laki' ? 'L' : ($r['jenis_kelamin'] == 'Perempuan' ? 'P' : '-'));
            echo "<tr>
                    <td align='center'>$no</td>
                    <td class='col-nisn'>{$r['nisn']}</td>
                    <td class='col-nama'>{$r['nama']}</td>
                    <td align='center'>$jk</td>";

            if ($chunkCount > 0) {
                foreach ($chunk as $tanggal) {
                    $status = isset($absensiData[$r['nisn']][$tanggal['tanggal']]) ? $absensiData[$r['nisn']][$tanggal['tanggal']] : '-';
                    echo "<td align='center' class='col-tgl'>$status</td>";
                }

                if ($isLastChunk) {
                    $totalHadir = $totalSakit = $totalIzin = $totalAlpa = 0;
                    foreach ($jadwalTanggal as $semTgl) {
                        $st = isset($absensiData[$r['nisn']][$semTgl['tanggal']]) ? $absensiData[$r['nisn']][$semTgl['tanggal']] : '-';
                        if ($st == 'H') $totalHadir++;
                        elseif ($st == 'S') $totalSakit++;
                        elseif ($st == 'I') $totalIzin++;
                        elseif ($st == 'A') $totalAlpa++;
                    }
                    echo "<td align='center' class='col-sum'>$totalHadir</td>
                          <td align='center' class='col-sum'>$totalSakit</td>
                          <td align='center' class='col-sum'>$totalIzin</td>
                          <td align='center' class='col-sum'>$totalAlpa</td>";
                }
            }

            echo "</tr>";
            $no++;
        }

        echo "          </tbody>
                    </table>";
        if ($totalChunks > 1) {
            echo "<div class='print-page-info'>Halaman " . ($chunkIdx + 1) . " dari $totalChunks</div>";
        }
        echo "</div>";
    }

    echo "</div>
        </div>
    </div>
</div>
</div>";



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
                    @page {
                        size: A4 landscape;
                        margin: 0;
                    }

                    .print-only {
                        display: none;
                    }

                    @media print {
                        html,
                        body {
                            margin: 0 !important;
                            padding: 0 !important;
                            background: #fff !important;
                        }

                        .btn,
                        .box-header,
                        form,
                        .main-header,
                        .main-sidebar,
                        .main-footer,
                        .content-header,
                        .screen-only {
                            display: none !important;
                        }

                        .wrapper,
                        .content-wrapper,
                        .content,
                        .box,
                        .box-body,
                        .col-md-12,
                        .print-page {
                            margin: 0 !important;
                            padding: 0 !important;
                            width: 100% !important;
                            border: none !important;
                            box-shadow: none !important;
                            float: none !important;
                        }

                        .print-only {
                            display: block !important;
                            width: 100% !important;
                        }

                        .print-chunk {
                            page-break-inside: avoid;
                            break-inside: avoid;
                            page-break-after: always;
                            break-after: page;
                            width: 100%;
                            padding: 4mm 6mm;
                            box-sizing: border-box;
                        }

                        .print-chunk-last {
                            page-break-after: auto;
                            break-after: auto;
                        }

                        .print-title {
                            text-align: center;
                            margin-bottom: 6px;
                        }

                        .print-title h4 {
                            margin: 0 0 2px 0;
                            font-size: 16px;
                            font-weight: bold;
                            line-height: 1.25;
                        }

                        .print-title p {
                            margin: 0;
                            font-size: 11px;
                            line-height: 1.25;
                        }

                        .print-table {
                            width: 100% !important;
                            border-collapse: collapse !important;
                            font-size: 8.5px !important;
                            line-height: 1.15 !important;
                            table-layout: auto;
                            margin-bottom: 0 !important;
                        }

                        .print-table th,
                        .print-table td {
                            border: 1px solid #000 !important;
                            padding: 1.5px 3px !important;
                            vertical-align: middle !important;
                        }

                        .print-table .col-no {
                            width: 26px;
                            white-space: nowrap;
                        }

                        .print-table .col-nisn {
                            width: 82px;
                            white-space: nowrap;
                        }

                        .print-table .col-nama {
                            white-space: nowrap;
                        }

                        .print-table .col-jk {
                            width: 26px;
                            white-space: nowrap;
                        }

                        .print-table .col-sum {
                            width: 26px;
                            white-space: nowrap;
                        }

                        .print-table .col-tgl {
                            width: 90px;
                            white-space: nowrap;
                            text-align: center;
                        }

                        .print-page-info {
                            margin-top: 3px;
                            font-size: 8.5px;
                            text-align: right;
                        }

                        .print-table th {
                            text-align: center !important;
                            background: #f2f2f2 !important;
                            -webkit-print-color-adjust: exact;
                            print-color-adjust: exact;
                        }

                        .table-responsive {
                            width: 100%;
                            overflow: visible !important;
                        }
                    }

                    .table-responsive {
                        overflow-x: auto;
                    }
                </style>