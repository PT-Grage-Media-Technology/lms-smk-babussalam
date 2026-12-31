<?php if ($_GET['act'] == '') { ?>
  <?php
  // Arahkan ke URL dengan id_tahun_akademik dan kode_kelas jika kosong
  if (empty($_GET['tahun']) && empty($_GET['kelas'])) {
    $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' ORDER BY id_tahun_akademik DESC LIMIT 1"));
    if (!$data_terakhir) {
      $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    }
    $tahun_terpilih = $data_terakhir['id_tahun_akademik'];
    $kelas_terpilih = 'ALL';

    echo "<script>document.location='index.php?view=jadwalpelajaran&tahun=$tahun_terpilih&kelas=$kelas_terpilih';</script>";
  }

  if (empty($_GET['tahun'])) {
    $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' ORDER BY id_tahun_akademik DESC LIMIT 1"));
    if (!$data_terakhir) {
      $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    }
    $tahun_terpilih = $data_terakhir['id_tahun_akademik'];
    $nama_tahun_terpilih = $data_terakhir['nama_tahun'];
  } else {
    $thEsc = mysql_real_escape_string($_GET['tahun']);
    $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE id_tahun_akademik = '$thEsc'"));
    $tahun_terpilih = $data_terakhir['id_tahun_akademik'];
    $nama_tahun_terpilih = $data_terakhir['nama_tahun'];
  }

  $isAllClasses = (!isset($_GET['kelas']) || $_GET['kelas'] === '' || $_GET['kelas'] === 'ALL');
  if ($isAllClasses) {
    $kelas_terpilih = 'ALL';
    $nama_kelas_terpilih = 'Semua Kelas';
  } else {
    $klsEsc = mysql_real_escape_string($_GET['kelas']);
    $data_kelas_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '$klsEsc'"));
    $kelas_terpilih = $data_kelas_terakhir ? $data_kelas_terakhir['kode_kelas'] : 'ALL';
    $nama_kelas_terpilih = $data_kelas_terakhir ? $data_kelas_terakhir['nama_kelas'] : 'Semua Kelas';
    if ($kelas_terpilih === 'ALL') $isAllClasses = true;
  }
  ?>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
  <style>
    .jp-page-card { border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(15,23,42,0.04); overflow: visible; }
    .jp-top-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid #eef2f7; background: #fff; border-radius: 10px 10px 0 0; }
    .jp-title-group h3 { margin: 0; font-size: 18px; font-weight: 700; color: #1e293b; }
    .jp-title-group small { color: #64748b; font-size: 12px; }
    .jp-actions-group { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .jp-actions-group .btn { border-radius: 6px; font-weight: 600; font-size: 12px; padding: 6px 11px; }
    .jp-filter-bar { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; }
    .jp-filter-bar label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; color: #64748b; font-weight: 700; margin-bottom: 4px; display: block; }
    .ts-wrapper.form-control { border: none !important; padding: 0 !important; box-shadow: none !important; height: auto !important; background: transparent !important; }
    .ts-wrapper.single .ts-control { min-height: 34px; padding: 5px 10px; border-radius: 6px; border-color: #cbd5e1; font-size: 13px; background: #fff; }
    .ts-dropdown { z-index: 9999 !important; border-radius: 6px; box-shadow: 0 8px 24px rgba(15,23,42,0.12); }
    .jp-time-pill { display: inline-flex; align-items: center; gap: 5px; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; padding: 3px 8px; margin: 2px 4px 2px 0; font-size: 12px; color: #334155; }
    .jp-time-pill .jp-day-tag { background: #3b82f6; color: #fff; border-radius: 4px; padding: 1px 6px; font-size: 11px; font-weight: 600; }
    .jp-time-pill .jp-room-tag { color: #64748b; font-size: 11px; }
    .jp-group-row td { font-weight: 700; font-size: 12.5px; padding: 8px 12px !important; }
    .jp-nav-pills { border-bottom: 1px solid #e2e8f0; margin-bottom: 14px; }
    .jp-nav-pills > li > a { border-radius: 6px 6px 0 0; font-weight: 600; color: #475569; padding: 8px 14px; }
    .jp-nav-pills > li.active > a, .jp-nav-pills > li.active > a:hover, .jp-nav-pills > li.active > a:focus { color: #1d4ed8; border-bottom-color: #fff; }
  </style>

  <div class="col-xs-12">
    <div class="box jp-page-card">
      <div class="jp-top-header">
        <div class="jp-title-group">
          <h3><i class="fa fa-calendar text-primary"></i> Jadwal Pelajaran</h3>
          <small><?php echo htmlspecialchars($nama_tahun_terpilih); ?> &bull; <b><?php echo htmlspecialchars($nama_kelas_terpilih); ?></b></small>
        </div>
        <div class="jp-actions-group">
          <?php if ($_SESSION['level'] != 'kepala') { ?>
            <a class='btn btn-primary btn-sm' href='index.php?view=jadwalpelajaran&act=tambah_massal&tahun=<?php echo urlencode($tahun_terpilih); ?>&kelas=<?php echo urlencode($kelas_terpilih); ?>'><i class='fa fa-plus'></i> Tambah Jadwal</a>
            <button type='button' class='btn btn-warning btn-sm' data-toggle='modal' data-target='#modalCopySemester'><i class='fa fa-copy'></i> Salin Semester</button>
            <a id='btnExportTimetables' class='btn btn-info btn-sm' href='export_template_timetables.php?tahun=<?php echo urlencode($tahun_terpilih); ?>' onclick='return jpExportTimetables();' title='Export jadwal <?php echo htmlspecialchars($nama_tahun_terpilih); ?>'><i class='fa fa-download'></i> Export ke TimeTables</a>
          <?php } ?>
        </div>
      </div>

      <div class="box-body" style="padding: 15px 18px;">
        <!-- Filter Bar Modern dengan Tom Select -->
        <form id="jpMainFilterForm" action="" method="GET" class="jp-filter-bar">
          <input type="hidden" name="view" value="jadwalpelajaran">
          <div class="row">
            <div class="col-md-4 col-sm-6" style="margin-bottom:6px;">
              <label>Tahun Akademik</label>
              <select name="tahun" id="jpFilterTahun" class="form-control" onchange="this.form.submit()">
                <?php
                $tahunQ = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                while ($k = mysql_fetch_array($tahunQ)) {
                  $sel = ($tahun_terpilih == $k['id_tahun_akademik']) ? "selected" : "";
                  echo "<option value='" . htmlspecialchars($k['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($k['nama_tahun']) . "</option>";
                }
                ?>
              </select>
            </div>
            <div class="col-md-4 col-sm-6" style="margin-bottom:6px;">
              <label>Kelas</label>
              <select name="kelas" id="jpFilterKelas" class="form-control" onchange="this.form.submit()">
                <option value="ALL" <?php echo $isAllClasses ? 'selected' : ''; ?>>-- Semua Kelas --</option>
                <?php
                $kelasQ = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
                while ($k = mysql_fetch_array($kelasQ)) {
                  $sel = (!$isAllClasses && $kelas_terpilih == $k['kode_kelas']) ? "selected" : "";
                  echo "<option value='" . htmlspecialchars($k['kode_kelas']) . "' $sel>" . htmlspecialchars($k['nama_kelas']) . "</option>";
                }
                ?>
              </select>
            </div>
            <div class="col-md-4 col-sm-12" style="margin-bottom:6px;">
              <label>Cari Cepat (Mapel / Guru / Hari / Ruangan)</label>
              <div class="input-group input-group-sm">
                <span class="input-group-addon" style="background:#fff; border-color:#cbd5e1;"><i class="fa fa-search text-muted"></i></span>
                <input type="text" id="jpQuickSearch" class="form-control" style="height:34px; border-color:#cbd5e1;" placeholder="Ketik untuk menyaring jadwal..." oninput="jpFilterTableRows()">
              </div>
            </div>
          </div>
        </form>

        <ul class="nav nav-tabs jp-nav-pills">
          <li class="active"><a href="#tab_jp_list" data-toggle="tab"><i class="fa fa-list-ul"></i> Daftar Jadwal Mapel</a></li>
          <li><a href="#tab_jp_grid" data-toggle="tab"><i class="fa fa-th"></i> Grid Mingguan (Klik untuk Tambah/Edit)</a></li>
        </ul>

        <div class="tab-content">
          <div class="tab-pane active" id="tab_jp_list">
            <div class="table-responsive">
              <table id="jpListTable" class="table table-bordered table-hover" style="background:#fff;">
                <thead style="background:#f8fafc;">
                  <tr>
                    <th style='width:38px; text-align:center;'>No</th>
                    <th>Mata Pelajaran</th>
                    <th style='width:140px;'>Kelas</th>
                    <th>Guru Pengajar</th>
                    <th>Jadwal (Hari, Jam &amp; Ruangan)</th>
                    <th style='width:55px; text-align:center;'>KKTP</th>
                    <?php if ($_SESSION['level'] != 'kepala') { ?>
                      <th style='width:82px; text-align:center;'>Aksi</th>
                    <?php } ?>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $jpGridSlots = array();
                  $tampil = null;
                  if ($tahun_terpilih != '') {
                    $thSql = mysql_real_escape_string($tahun_terpilih);
                    $whereKelasSql = $isAllClasses ? "" : " AND a.kode_kelas = '" . mysql_real_escape_string($kelas_terpilih) . "' ";
                    $orderSql = $isAllClasses
                      ? "ORDER BY e.nama_kelas ASC, kmp.jenis_kelompok_mata_pelajaran ASC, b.namamatapelajaran ASC"
                      : "ORDER BY kmp.jenis_kelompok_mata_pelajaran ASC, b.namamatapelajaran ASC";

                    $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_kurikulum,
                                  b.kode_pelajaran, c.nama_guru, kmp.id_kelompok_mata_pelajaran, kmp.nama_kelompok_mata_pelajaran, kmp.jenis_kelompok_mata_pelajaran
                           FROM rb_jadwal_pelajaran a
                           LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
                           LEFT JOIN rb_guru c ON a.nip = c.nip
                           LEFT JOIN rb_kelas e ON a.kode_kelas = e.kode_kelas
                           LEFT JOIN rb_kelompok_mata_pelajaran kmp ON b.id_kelompok_mata_pelajaran = kmp.id_kelompok_mata_pelajaran
                           WHERE a.id_tahun_akademik = '$thSql'
                           $whereKelasSql
                           AND (b.kode_kurikulum IS NULL OR b.kode_kurikulum = '0' OR b.kode_kurikulum = '$kurikulum[kode_kurikulum]' OR b.is_agama_khusus = 'Ya')
                           $orderSql
                    ") or die("MySQL Error: " . mysql_error());
                  }

                  $no = 1;
                  $current_group = '';
                  $colspan = ($_SESSION['level'] != 'kepala') ? 7 : 6;

                  $color_themes = array(
                      0 => array('bg' => '#ede9fe', 'txt' => '#5b21b6', 'label' => 'label-primary'),
                      1 => array('bg' => '#e0f2fe', 'txt' => '#0369a1', 'label' => 'label-info'),
                      2 => array('bg' => '#fef3c7', 'txt' => '#92400e', 'label' => 'label-warning'),
                      3 => array('bg' => '#fee2e2', 'txt' => '#991b1b', 'label' => 'label-danger'),
                      4 => array('bg' => '#d1fae5', 'txt' => '#065f46', 'label' => 'label-default')
                  );

                  if ($tampil && mysql_num_rows($tampil) > 0) {
                    while ($r = mysql_fetch_array($tampil)) {
                      $id_kel = (int)$r['id_kelompok_mata_pelajaran'];
                      $theme = ($id_kel == 9)
                        ? array('bg' => '#dcfce7', 'txt' => '#166534', 'label' => 'label-success')
                        : $color_themes[$id_kel % 5];

                      if ($isAllClasses) {
                        if ($current_group != $r['kode_kelas']) {
                          $current_group = $r['kode_kelas'];
                          $klsSafe = htmlspecialchars($r['nama_kelas']);
                          $addInClassBtn = ($_SESSION['level'] != 'kepala')
                            ? "<a class='btn btn-xs btn-primary pull-right' href='index.php?view=jadwalpelajaran&act=tambah_massal&tahun=" . urlencode($tahun_terpilih) . "&kelas=" . urlencode($r['kode_kelas']) . "'><i class='fa fa-plus'></i> Tambah di $klsSafe</a>"
                            : "";
                          echo "<tr class='jp-group-row' style='background:#eef2ff; border-top:2px solid #4f46e5;'>
                                  <td colspan='$colspan' style='color:#312e81;'><i class='fa fa-graduation-cap'></i> KELAS: $klsSafe $addInClassBtn</td>
                                </tr>";
                        }
                      } else {
                        if ($current_group != $r['id_kelompok_mata_pelajaran']) {
                          $current_group = $r['id_kelompok_mata_pelajaran'];
                          $label_name = strtoupper($r['nama_kelompok_mata_pelajaran']);
                          echo "<tr class='jp-group-row' style='background:{$theme['bg']}; border-top:2px solid {$theme['txt']};'>
                                  <td colspan='$colspan' style='color:{$theme['txt']};'><i class='fa fa-th-list'></i> JADWAL PELAJARAN $label_name</td>
                                </tr>";
                        }
                      }

                      $jadwal_hari = mysql_query("SELECT a.*, d.nama_ruangan FROM rb_jadwal_hari_pelajaran a
                                                  LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  WHERE a.kodejdwl='$r[kodejdwl]'
                                                  ORDER BY FIELD(a.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), a.jam_mulai ASC");

                      $pillsHtml = '';
                      $searchTokens = strtolower($r['namamatapelajaran'] . ' ' . $r['nama_kelas'] . ' ' . $r['nama_guru'] . ' ' . $r['nama_kelompok_mata_pelajaran']);
                      if ($jadwal_hari && mysql_num_rows($jadwal_hari) > 0) {
                        while ($j = mysql_fetch_array($jadwal_hari)) {
                          $ruangan_name = !empty($j['nama_ruangan']) ? $j['nama_ruangan'] : '-';
                          $jmShort = substr($j['jam_mulai'], 0, 5);
                          $jsShort = substr($j['jam_selesai'], 0, 5);
                          $searchTokens .= ' ' . strtolower($j['hari'] . ' ' . $ruangan_name);

                          $pillsHtml .= "<span class='jp-time-pill'>"
                            . "<span class='jp-day-tag'>" . htmlspecialchars($j['hari']) . "</span>"
                            . "<span><b>$jmShort - $jsShort</b></span>"
                            . ($ruangan_name !== '-' ? "<span class='jp-room-tag'>&middot; " . htmlspecialchars($ruangan_name) . "</span>" : "")
                            . "</span>";

                          $jpGridSlots[] = array(
                            'kodejdwl' => $r['kodejdwl'],
                            'kode_kelas' => $r['kode_kelas'],
                            'nama_kelas' => $r['nama_kelas'],
                            'kode_pelajaran' => $r['kode_pelajaran'],
                            'namamatapelajaran' => $r['namamatapelajaran'],
                            'nama_guru' => $r['nama_guru'],
                            'hari' => $j['hari'],
                            'jam_mulai' => $j['jam_mulai'],
                            'jam_selesai' => $j['jam_selesai'],
                            'nama_ruangan' => $ruangan_name
                          );
                        }
                      } else {
                        $pillsHtml = "<span class='text-muted'><i>Belum ada jam</i></span>";
                      }

                      echo "<tr class='jp-data-row' data-search='" . htmlspecialchars($searchTokens, ENT_QUOTES) . "'>";
                      echo "<td style='text-align:center;'>$no</td>";
                      echo "<td><b>" . htmlspecialchars($r['namamatapelajaran']) . "</b><br><span class='label {$theme['label']}' style='font-size:10px;'>" . htmlspecialchars($r['nama_kelompok_mata_pelajaran']) . "</span></td>";
                      echo "<td>" . htmlspecialchars($r['nama_kelas']) . "</td>";
                      echo "<td>" . htmlspecialchars($r['nama_guru']) . "</td>";
                      echo "<td>$pillsHtml</td>";
                      echo "<td style='text-align:center;'>" . htmlspecialchars($r['kktp']) . "</td>";
                      if ($_SESSION['level'] != 'kepala') {
                        $safeMapelJs = htmlspecialchars(addslashes($r['namamatapelajaran']), ENT_QUOTES);
                        echo "<td style='text-align:center;'>
                                <button type='button' class='btn btn-success btn-xs' title='Edit Jadwal' onclick='jpOpenEditModal($r[kodejdwl])'><i class='fa fa-edit'></i></button>
                                <button type='button' class='btn btn-danger btn-xs' title='Hapus Jadwal' onclick=\"jpDeleteQuick($r[kodejdwl], '$safeMapelJs')\"><i class='fa fa-trash'></i></button>
                              </td>";
                      }
                      echo "</tr>";
                      $no++;
                    }
                  } else {
                    echo "<tr><td colspan='$colspan' class='text-center text-muted' style='padding:30px;'>Belum ada data jadwal pelajaran untuk filter yang dipilih. Klik <b>+ Tambah Jadwal</b> atau <b>Salin Semester</b> untuk mulai mengisi.</td></tr>";
                  }

                  if (isset($_GET['hapus'])) {
                    $hId = (int)$_GET['hapus'];
                    mysql_query("DELETE FROM rb_jadwal_hari_pelajaran WHERE kodejdwl='$hId'");
                    mysql_query("DELETE FROM rb_jadwal_pelajaran WHERE kodejdwl='$hId'");
                    echo "<script>document.location='index.php?view=jadwalpelajaran&tahun=" . urlencode($tahun_terpilih) . "&kelas=" . urlencode($kelas_terpilih) . "';</script>";
                  }
                  ?>
                </tbody>
              </table>
            </div><!-- /.table-responsive -->
          </div><!-- /#tab_jp_list -->

          <div class="tab-pane" id="tab_jp_grid">
            <div id="jpWeeklyGridContainer"></div>
            <p class="help-block" style="margin-bottom:0; margin-top:8px;">
              <i class="fa fa-info-circle"></i>
              <?php if ($_SESSION['level'] != 'kepala') { ?>
                Klik <b>kotak kosong</b> untuk langsung menambah jadwal pada hari &amp; jam tersebut, atau klik <b>kartu mapel</b> untuk mengedit / menghapus.
              <?php } else { ?>
                Tampilan ringkas jadwal mingguan.
              <?php } ?>
            </p>
          </div><!-- /#tab_jp_grid -->
        </div><!-- /.tab-content -->
      </div><!-- /.box-body -->
      <?php include __DIR__ . '/jadwal_pelajaran_ui_modals.php'; ?>
    </div>
  </div>


  <?php
} elseif ($_GET['act'] == 'tambah') {

  if (isset($_POST['tambah'])) {
    // untuk mengecek agar hari dan ruangan tidak boleh kosong
    $hariKosong = true;
    if (isset($_POST['hari']) && is_array($_POST['hari'])) {
      foreach ($_POST['hari'] as $h) {
        if (trim($h) !== "") {
          $hariKosong = false;
          break;
        }
      }
    }

    $ruanganKosong = true;
    if (isset($_POST['ruangan']) && is_array($_POST['ruangan'])) {
      foreach ($_POST['ruangan'] as $r) {
        if (trim($r) !== "") {
          $ruanganKosong = false;
          break;
        }
      }
    }
    if (!isset($_POST['hari']) && !isset($_POST['ruangan'])) {
      echo $_POST['hari'];
      echo $_POST['ruangan'];
      // echo "gaada apa apa";
      echo "<script>alert('Mohon untuk menambahkan Hari dan Ruangan');</script>";
      echo "<script>window.location='index.php?view=jadwalpelajaran&act=tambah';</script>";
    } elseif ($hariKosong) {
      echo "<script>alert('Mohon untuk menambahkan Hari');</script>";
      echo "<script>window.location='index.php?view=jadwalpelajaran&act=tambah';</script>";
    } elseif ($ruanganKosong) {
      echo "<script>alert('Mohon untuk menambahkan Ruangan');</script>";
      echo "<script>window.location='index.php?view=jadwalpelajaran&act=tambah';</script>";
    } 


    $query1 = mysql_query("INSERT INTO rb_jadwal_pelajaran VALUES(
          NULL, 
          '$_POST[a]',
          '$_POST[b]',
          '$_POST[c]',
          NULL, 
          '$_POST[e]',
          '$_POST[f]',
          '$_POST[g]',
          NULL,
          NULL,
          NULL,
          '$_POST[kktp]',
          '$_POST[k]'
      )") or die("MySQL Error: " . mysql_error());


    if ($query1) {
      $kodejdwl = mysql_insert_id();

      $hari = $_POST['hari'];
      $ruangan = $_POST['ruangan'];  // Tambahan untuk ruangan
      $jam_mulai = $_POST['jam_mulai'];
      $jam_selesai = $_POST['jam_selesai'];



      foreach ($hari as $key => $value) {
        $query2 = mysql_query("INSERT INTO rb_jadwal_hari_pelajaran VALUES(
                  NULL,
                  '$kodejdwl',
                  '{$jam_mulai[$key]}', 
                  '{$jam_selesai[$key]}',
                  '$value',
                  '{$ruangan[$key]}' -- Tambahkan data ruangan di sini
              )");

        if (!$query2) {
          die("Gagal menyisipkan data ke tabel rb_jadwal_hari_pelajaran: " . mysql_error());
        }
      }
      echo "<script>alert('Data berhasil disimpan ke kedua tabel.');</script>";
    } else {
      die("Gagal menyisipkan data ke tabel rb_jadwal_pelajaran: " . mysql_error());
    }

    echo "<script>document.location='index.php?view=jadwalpelajaran';</script>";
  }

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Data Jadwal Pelajaran</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th style='width:120px' scope='row'>Tahun Akademik</th>   <td><select class='form-control' name='a' required> 
                                                <option value='' selected>- Pilih Tahun Akademik -</option>";
  $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
  while ($a = mysql_fetch_array($tahun)) {
    echo "<option value='$a[id_tahun_akademik]'>$a[nama_tahun]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Kelas</th>   <td><select class='form-control' name='b' required> 
                                                <option value='' selected>- Pilih Kelas -</option>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    echo "<option value='$a[kode_kelas]'>$a[nama_kelas]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Kelompok Mapel</th>   <td><select class='form-control' name='jenis_mapel' id='jenis_mapel_select' required> 
                                                <option value='' selected>- Pilih Kelompok Mapel -</option>";
  $kelompok = mysql_query("SELECT * FROM rb_kelompok_mata_pelajaran ORDER BY jenis_kelompok_mata_pelajaran ASC");
  while ($k = mysql_fetch_array($kelompok)) {
    echo "<option value='$k[id_kelompok_mata_pelajaran]'>$k[nama_kelompok_mata_pelajaran]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Mata Pelajaran</th>   <td><select class='form-control' name='c' id='mapel_select' required> 
                                                <option value='' selected>- Pilih Mata Pelajaran -</option>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    echo "<option value='$a[kode_pelajaran]' data-jenis='$a[id_kelompok_mata_pelajaran]'>$a[namamatapelajaran]</option>";
  }
  echo "</select>
                    </td></tr>
                    </td></tr>
                    <tr><th scope='row'>Guru</th>   <td><select class='form-control' name='e' required> 
                                                <option value='' selected>- Pilih Guru -</option>";
  $guru = mysql_query("SELECT * FROM rb_guru gr LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk WHERE jp.id_jenis_ptk = 2 AND gr.id_status_keaktifan = '1' GROUP BY gr.nip ORDER BY nama_guru ASC");
  while ($a = mysql_fetch_array($guru)) {
    echo "<option value='$a[nip]'>$a[nama_guru] - $a[jenis_ptk]</option>";
  }
  echo "</select>
                    </td>
                    </tr>

                    <div id='scheduleContainer'>
                      <div class='row mb-3'>
                        <div class='col-md-3'>
                          <label for='jamMulai' class='form-label'>Jam Mulai</label>
                          <input type='text' class='form-control' name='jam_mulai[]' placeholder='hh:ii:ss' value='" . date('H:i:s') . "'>
                        </div>
                        <div class='col-md-3'>
                          <label for='jamSelesai' class='form-label'>Jam Selesai</label>
                          <input type='text' class='form-control' name='jam_selesai[]' placeholder='hh:ii:ss' value='" . date('H:i:s') . "'>
                        </div>
                        <div class='col-md-2'>
                          <label for='hari' class='form-label'>Hari</label>
                          <select required class='form-control' name='hari[]'>
                            <option value='Senin'>Senin</option>
                            <option value='Selasa'>Selasa</option>
                            <option value='Rabu'>Rabu</option>
                            <option value='Kamis'>Kamis</option>
                            <option value='Jumat'>Jumat</option>
                            <option value='Sabtu'>Sabtu</option>
                            <option value='Minggu'>Minggu</option>
                          </select>
                        </div>
                        <div class='col-md-3'>
                          <label for='ruangan' class='form-label'>Ruangan</label>
                          <select required class='form-control' name='ruangan[]'>
                            ";
  $ruangan = mysql_query("SELECT * FROM rb_ruangan a JOIN rb_gedung b ON a.kode_gedung=b.kode_gedung");

  while ($a = mysql_fetch_array($ruangan)) {
    echo "<option value='$a[kode_ruangan]'>$a[nama_gedung] - $a[nama_ruangan]</option>";
  }

  echo "
                          </select>
                        </div>
                        <div class='col-md-1 d-flex align-items-end'>
                          <span style='cursor: pointer; color: red;' onclick='removeRow(this)'>&#10005;</span>
                        </div>
                      </div>
                    </div>
                    <br>
                    <button type='button' class='btn btn-primary mb-3' onclick='addRow()'>Tambah Hari, Jam, dan Ruangan</button>
                    <br><br>


                    <tr style='display:none;'><th scope='row'>KKTP</th><td><input type='text' class='form-control' name='kktp' placeholder='KKTP' value='75'></td></tr>
                    <tr><th scope='row'>Aktif</th>                <td><input type='radio' name='k' value='Ya' checked> Ya
                                                                             <input type='radio' name='k' value='Tidak'> Tidak
                    </td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=jadwalpelajaran'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                    
                  </div>
              </form>
            </div>";
} elseif ($_GET['act'] == 'edit') {
  if (isset($_POST['update'])) {
    $hariKosong = true;
    if (isset($_POST['hari']) && is_array($_POST['hari'])) {
      foreach ($_POST['hari'] as $h) {
        if (trim($h) !== "") {
          $hariKosong = false;
          break;
        }
      }
    }

    $ruanganKosong = true;
    if (isset($_POST['ruangan']) && is_array($_POST['ruangan'])) {
      foreach ($_POST['ruangan'] as $r) {
        if (trim($r) !== "") {
          $ruanganKosong = false;
          break;
        }
      }
    }

    if (!isset($_POST['hari']) && !isset($_POST['ruangan'])) {
      echo $_POST['hari'];
      echo $_POST['ruangan'];
      // echo "gaada apa apa";
      echo "<script>alert('Mohon untuk menambahkan Hari dan Ruangan');</script>";
echo "<script>window.location='index.php?view=jadwalpelajaran&act=edit&id=" . $_GET['id'] . "';</script>";
    } elseif ($hariKosong) {
      echo "<script>alert('Mohon untuk menambahkan Hari');</script>";
      echo "<script>window.location='index.php?view=jadwalpelajaran&act=edit&id=" . $_GET['id'] . "';</script>";

    } elseif ($ruanganKosong) {
      echo "<script>alert('Mohon untuk menambahkan Ruangan');</script>";
      echo "<script>window.location='index.php?view=jadwalpelajaran&act=edit&id=" . $_GET['id'] . "';</script>";

    } 

    
    // Update data utama di tabel rb_jadwal_pelajaran
    $query1 = mysql_query("UPDATE rb_jadwal_pelajaran SET id_tahun_akademik = '$_POST[a]',
                                                    kode_kelas = '$_POST[b]',
                                                    kode_pelajaran = '$_POST[c]',
                                                    nip = '$_POST[e]',
                                                    paralel = '$_POST[f]',
                                                    jadwal_serial = '$_POST[g]',
                                                    aktif = '$_POST[k]' where kodejdwl='$_POST[id]'");


    // Hapus data lama di tabel rb_jadwal_hari_pelajaran
    mysql_query("DELETE FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$_GET[id]'");

    // Tambahkan data baru dari form ke tabel rb_jadwal_hari_pelajaran
    $hari = $_POST['hari'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];
    $ruangan = $_POST['ruangan']; // Tambahan untuk ruangan

    foreach ($hari as $key => $value) {
      $query2 = mysql_query("INSERT INTO rb_jadwal_hari_pelajaran VALUES(
            NULL,
            '$_GET[id]',
            '{$jam_mulai[$key]}',
            '{$jam_selesai[$key]}',
            '$value',
            '{$ruangan[$key]}' -- Tambahkan data ruangan di sini
        )");

      if (!$query2) {
        die("Gagal menyisipkan data ke tabel rb_jadwal_hari_pelajaran: " . mysql_error());
      }
    }

    if ($query1) {
      echo "<script>alert('Data berhasil diupdate.');</script>";
      echo "<script>document.location='index.php?view=jadwalpelajaran';</script>";
    } else {
      die("Gagal mengupdate data: " . mysql_error());
    }

    echo "<script>document.location='index.php?view=jadwalpelajaran';</script>";
  }
  $e = mysql_fetch_array(mysql_query("SELECT a.*, b.id_kelompok_mata_pelajaran as jenis_mapel FROM rb_jadwal_pelajaran a LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran where a.kodejdwl='$_GET[id]'"));
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Data Jadwal Pelajaran</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                  <input type='hidden' name='id' value='$_GET[id]'>
                    <tr><th style='width:120px' scope='row'>Tahun Akademik</th>   <td><select class='form-control' name='a' required> 
                                                <option value='' selected>- Pilih Tahun Akademik -</option>";
  $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
  while ($a = mysql_fetch_array($tahun)) {
    if ($e['id_tahun_akademik'] == $a['id_tahun_akademik']) {
      echo "<option value='$a[id_tahun_akademik]' selected>$a[nama_tahun]</option>";
    } else {
      echo "<option value='$a[id_tahun_akademik]'>$a[nama_tahun]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Kelas</th>   <td><select class='form-control' name='b' required> 
                                                <option value='' selected>- Pilih Kelas -</option>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    if ($e['kode_kelas'] == $a['kode_kelas']) {
      echo "<option value='$a[kode_kelas]' selected>$a[nama_kelas]</option>";
    } else {
      echo "<option value='$a[kode_kelas]'>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Kelompok Mapel</th>   <td><select class='form-control' name='jenis_mapel' id='jenis_mapel_select' required> 
                                                <option value=''>- Pilih Kelompok Mapel -</option>";
  $kelompok = mysql_query("SELECT * FROM rb_kelompok_mata_pelajaran ORDER BY jenis_kelompok_mata_pelajaran ASC");
  while ($k = mysql_fetch_array($kelompok)) {
    $sel = ($e['jenis_mapel'] == $k['id_kelompok_mata_pelajaran']) ? 'selected' : '';
    echo "<option value='$k[id_kelompok_mata_pelajaran]' $sel>$k[nama_kelompok_mata_pelajaran]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Mata Pelajaran</th>   <td><select class='form-control' name='c' id='mapel_select' required> 
                                                <option value='' selected>- Pilih Mata Pelajaran -</option>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e['kode_pelajaran'] == $a['kode_pelajaran']) {
      echo "<option value='$a[kode_pelajaran]' data-jenis='$a[id_kelompok_mata_pelajaran]' selected>$a[namamatapelajaran]</option>";
    } else {
      echo "<option value='$a[kode_pelajaran]' data-jenis='$a[id_kelompok_mata_pelajaran]'>$a[namamatapelajaran]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Guru</th>   <td><select class='form-control' name='e' required> 
                                                <option value='' selected>- Pilih Guru -</option>";
  $guru = mysql_query("SELECT * FROM rb_guru gr LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk WHERE jp.id_jenis_ptk = 2 AND gr.id_status_keaktifan = '1' GROUP BY gr.nip ORDER BY nama_guru ASC");
  while ($a = mysql_fetch_array($guru)) {
    if ($e['nip'] == $a['nip']) {
      echo "<option value='$a[nip]' selected>$a[nama_guru] - $a[jenis_ptk]</option>";
    } else {
      echo "<option value='$a[nip]'>$a[nama_guru] - $a[jenis_ptk]</option>";
    }
  }
  echo "</select>
                    </td>
                    </tr>

                    <div id='scheduleContainer'>";
  // Query untuk mendapatkan data jadwal berdasarkan ID tertentu
  $kodejdwl = $_GET['id'];
  $result = mysql_query("SELECT * FROM rb_jadwal_pelajaran WHERE kodejdwl = '$kodejdwl'");
  $row = mysql_fetch_assoc($result);

  // Query untuk mendapatkan data hari dan jam dari tabel rb_jadwal_hari_pelajaran
  $hariResult = mysql_query("SELECT * FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$kodejdwl'");
  echo "
                          <div class='col-md-3'>
                              <label for='jamMulai' class='form-label'>Jam Mulai</label>
                          </div>
                          <div class='col-md-3'>
                              <label for='jamSelesai' class='form-label'>Jam Selesai</label>
                          </div>
                          <div class='col-md-2'>
                          <label for='hari' class='form-label'>Hari</label>
                          </div>
                          <div class='col-md-3'>
                                <label for='ruangan' class='form-label'>Ruangan</label>
                          </div>";

  while ($hariRow = mysql_fetch_assoc($hariResult)) {
    echo "
                          <div class='row mb-3'>
                              <div class='col-md-3'>
                                  <input type='text' class='form-control' name='jam_mulai[]' placeholder='hh:ii:ss' value='" . $hariRow['jam_mulai'] . "'>
                              </div>
                              <div class='col-md-3'>
                                  <input type='text' class='form-control' name='jam_selesai[]' placeholder='hh:ii:ss' value='" . $hariRow['jam_selesai'] . "'>
                              </div>
                              <div class='col-md-2'>
                                  <select class='form-control' name='hari[]'>
                                      <option value='' " . ($hariRow['hari'] == '' ? 'selected' : '') . ">- Pilih Hari -</option>
                                      <option value='Senin' " . ($hariRow['hari'] == 'Senin' ? 'selected' : '') . ">Senin</option>
                                      <option value='Selasa' " . ($hariRow['hari'] == 'Selasa' ? 'selected' : '') . ">Selasa</option>
                                      <option value='Rabu' " . ($hariRow['hari'] == 'Rabu' ? 'selected' : '') . ">Rabu</option>
                                      <option value='Kamis' " . ($hariRow['hari'] == 'Kamis' ? 'selected' : '') . ">Kamis</option>
                                      <option value='Jumat' " . ($hariRow['hari'] == 'Jumat' ? 'selected' : '') . ">Jumat</option>
                                      <option value='Sabtu' " . ($hariRow['hari'] == 'Sabtu' ? 'selected' : '') . ">Sabtu</option>
                                      <option value='Minggu' " . ($hariRow['hari'] == 'Minggu' ? 'selected' : '') . ">Minggu</option>
                                  </select>
                              </div>

                              <div class='col-md-3'>
                                <select class='form-control' name='ruangan[]'>
                                  <option value='0'>- Pilih Ruangan -</option>";
    $ruangan = mysql_query("SELECT * FROM rb_ruangan a JOIN rb_gedung b ON a.kode_gedung=b.kode_gedung");
    while ($a = mysql_fetch_array($ruangan)) {
      $selected = ($a['kode_ruangan'] == $hariRow['kode_ruangan']) ? "selected" : "";
      echo "<option value='$a[kode_ruangan]' $selected>$a[nama_gedung] - $a[nama_ruangan]</option>";
    }
    echo "
                                </select>
                              </div>

                              <div class='col-md-1 d-flex align-items-end'>
                                  <span style='cursor: pointer; color: red;' onclick='removeRow(this)'>
                                      &#10005;
                                  </span>
                              </div>
                          </div>";
  }

  echo "</div>
                  <br>
                  <button type='button' class='btn btn-primary mb-3' onclick='addRow()'>Tambah Hari dan Jam</button>
                  <br><br>

                    <tr><th scope='row'>Aktif</th>                <td>";
  if ($e['aktif'] == 'Ya') {
    echo "<input type='radio' name='k' value='Ya' checked> Ya
                                                                             <input type='radio' name='k' value='Tidak'> Tidak";
  } else {
    echo "<input type='radio' name='k' value='Ya'> Ya
                                                                             <input type='radio' name='k' value='Tidak' checked> Tidak";
  }
  echo "</td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=jadwalpelajaran'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                    
                  </div>
              </form>
            </div>";
} elseif ($_GET['act'] == 'import_timetables') {
  include __DIR__ . '/import_timetables.php';
} elseif ($_GET['act'] == 'tambah_massal') {
  include __DIR__ . '/tambah_jadwal_massal.php';
}
?>

<script>
  function addRow() {
    const container = document.getElementById('scheduleContainer');
    const row = document.createElement('div');
    row.classList.add('row', 'mb-3');
    row.innerHTML = `
    <div class="col-md-3">
      <input type="text" class="form-control" name="jam_mulai[]" placeholder="hh:ii:ss" value="<?php echo date('H:i:s') ?>">
    </div>
    <div class="col-md-3">
      <input type="text" class="form-control" name="jam_selesai[]" placeholder="hh:ii:ss" value="<?php echo date('H:i:s') ?>">
    </div>
    <div class="col-md-2">
      <select required class="form-control" name="hari[]">
        <option value="" selected>- Pilih Hari -</option>
        <option value="Senin">Senin</option>
        <option value="Selasa">Selasa</option>
        <option value="Rabu">Rabu</option>
        <option value="Kamis">Kamis</option>
        <option value="Jumat">Jumat</option>
        <option value="Sabtu">Sabtu</option>
        <option value="Minggu">Minggu</option>
      </select>
    </div>
    <div class="col-md-3">
      <select class="form-control" name="ruangan[]" required>
        <option value="0" selected>- Pilih Ruangan -</option>
        <?php
        $ruangan = mysql_query("SELECT * FROM rb_ruangan a JOIN rb_gedung b ON a.kode_gedung=b.kode_gedung");
        while ($a = mysql_fetch_array($ruangan)) {
          echo "<option value='$a[kode_ruangan]'>$a[nama_gedung] - $a[nama_ruangan]</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-1 d-flex align-items-end">
      <span style="cursor: pointer; color: red;" onclick="removeRow(this)">&#10005;</span>
    </div>
  `;
    container.appendChild(row);
  }

  function removeRow(button) {
    button.closest('.row').remove();
  }

  $(document).ready(function() {
    function filterMapel() {
      var jenis = $('#jenis_mapel_select').val(); // 'Umum' atau 'Khusus'
      
      $('#mapel_select option').each(function() {
        if ($(this).val() == '0' || $(this).val() == '') {
            $(this).show(); // Always show default option
            return;
        }
        var dataJenis = $(this).attr('data-jenis');
        if (dataJenis === jenis || jenis === '') {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
      // Optional: reset selection if current selection is hidden
      if ($('#mapel_select option:selected').css('display') == 'none') {
          $('#mapel_select').val('');
      }
    }

    // Call on load and on change
    filterMapel();
    $('#jenis_mapel_select').change(function() {
      filterMapel();
    });
  });
</script>