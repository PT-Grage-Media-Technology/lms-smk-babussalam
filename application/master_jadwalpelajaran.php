<?php if ($_GET['act'] == '') { ?>
  <?php
  // Tambahkan kode ini untuk mengarahkan ke URL dengan id_tahun_akademik dan kode_kelas
  if (empty($_GET['tahun']) && empty($_GET['kelas'])) {
    $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    $tahun_terpilih = $data_terakhir['id_tahun_akademik'];  // Ambil ID tahun terakhir

    $data_kelas_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas"));
    $kelas_terpilih = $data_kelas_terakhir['kode_kelas'];  // Ambil ID kelas terakhir

    // Redirect ke URL dengan tahun dan kelas yang dipilih
    echo "<script>document.location='index.php?view=jadwalpelajaran&tahun=$tahun_terpilih&kelas=$kelas_terpilih';</script>";
  }
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
            echo "Jadwal Pelajaran";
          } else {
            echo "Jadwal Pelajaran Pada Tahun " . date('Y');
          }

          if (empty($_GET['tahun'])) {
            $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
            $tahun_terpilih = $data_terakhir['id_tahun_akademik'];  // Ambil ID tahun terakhir
          } else {
            $data_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE id_tahun_akademik = '" . $_GET['tahun'] . "'"));
            $tahun_terpilih = $data_terakhir['id_tahun_akademik'];  // Ambil ID tahun terakhir
          }

          if (empty($_GET['kelas'])) {
            $data_kelas_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas"));
            $kelas_terpilih = $data_kelas_terakhir['kode_kelas'];  // Ambil ID tahun terakhir
          } else {
            $data_kelas_terakhir = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '" . $_GET['kelas'] . "'"));
            $kelas_terpilih = $data_kelas_terakhir['kode_kelas'];  // Ambil ID tahun terakhir
          }
          ?>
        </h3>
        <a class='pull-right btn btn-primary btn-sm' href='index.php?view=jadwalpelajaran&act=tambah'>Tambahkan Jadwal
          Pelajaran</a>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='jadwalpelajaran'>
          <select name='tahun' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($tahun_terpilih == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                $selected = ($id_terakhir == $k['id_tahun_akademik']) ? "selected" : "";
                echo "<option value='$k[id_tahun_akademik]' $selected>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <select name='kelas' style='padding:4px' onchange="this.form.submit()">
            <?php
            echo "<option value=''>- Pilih Kelas -</option>";
            $kelas = mysql_query("SELECT * FROM rb_kelas");
            while ($k = mysql_fetch_array($kelas)) {
              if ($kelas_terpilih == $k['kode_kelas']) {
                echo "<option value='$k[kode_kelas]' selected>$k[nama_kelas]</option>";
              } else {
                $selected = ($id_terakhir == $k['kode_kelas']) ? "selected" : "";
                echo "<option value='$k[kode_kelas]' $selected>$k[nama_kelas]</option>";
              }
            }
            ?>
          </select>
          <!-- <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'> -->
        </form>
      </div><!-- /.box-header -->
      <div class="box-body">
        <div class="table-responsive"> <!-- Added this div for responsiveness -->
          <table id="example" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Kelompok Mapel</th>
                <th>Guru</th>
                <th>Kktp</th>
                <?php
                if ($_SESSION['level'] != 'kepala') { ?>
                  <th>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_kurikulum, 
                              b.kode_pelajaran, c.nama_guru, kmp.id_kelompok_mata_pelajaran, kmp.nama_kelompok_mata_pelajaran, kmp.jenis_kelompok_mata_pelajaran 
                       FROM rb_jadwal_pelajaran a 
                       LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
                       LEFT JOIN rb_guru c ON a.nip = c.nip 
                       LEFT JOIN rb_kelas e ON a.kode_kelas = e.kode_kelas 
                       LEFT JOIN rb_kelompok_mata_pelajaran kmp ON b.id_kelompok_mata_pelajaran = kmp.id_kelompok_mata_pelajaran
                       WHERE a.kode_kelas = '$_GET[kelas]' 
                       AND a.id_tahun_akademik = '$_GET[tahun]' 
                       AND (b.kode_kurikulum IS NULL OR b.kode_kurikulum = '0' OR b.kode_kurikulum = '$kurikulum[kode_kurikulum]' OR b.is_agama_khusus = 'Ya')
                       ORDER BY kmp.jenis_kelompok_mata_pelajaran ASC, a.hari DESC
                ") or die("MySQL Error: " . mysql_error());
              }

                $no = 1;
                $current_jenis = '';
                
                // Tema warna untuk header dan badge (berdasarkan sisa bagi ID kelompok matpel)
                $color_themes = array(
                    0 => array('bg' => '#e8d9f7', 'txt' => '#5e318f', 'label' => 'label-primary'),   // Ungu
                    1 => array('bg' => '#d9edf7', 'txt' => '#31708f', 'label' => 'label-info'),      // Biru
                    2 => array('bg' => '#fcf8e3', 'txt' => '#8a6d3b', 'label' => 'label-warning'),   // Kuning
                    3 => array('bg' => '#f2dede', 'txt' => '#a94442', 'label' => 'label-danger'),    // Merah
                    4 => array('bg' => '#d9f7e8', 'txt' => '#318f5e', 'label' => 'label-default')    // Tosca
                );

              if (isset($tampil) && $tampil) {
                while ($r = mysql_fetch_array($tampil)) {
                  $id_kel = (int)$r['id_kelompok_mata_pelajaran'];
                  if ($id_kel == 9) {
                     $theme = array('bg' => '#dff0d8', 'txt' => '#3c763d', 'label' => 'label-success'); // Hijau (Agama Khusus)
                  } else {
                     $theme = $color_themes[$id_kel % 5];
                  }

                if ($current_jenis != $r['id_kelompok_mata_pelajaran']) {
                  $current_jenis = $r['id_kelompok_mata_pelajaran'];
                  $label_name = strtoupper($r['nama_kelompok_mata_pelajaran']);
                  
                  $label    = '<span class="glyphicon glyphicon-th-list"></span>&nbsp; JADWAL PELAJARAN ' . $label_name;
                  $bg_color = $theme['bg'];
                  $txt_color = $theme['txt'];
                  
                  $colspan = ($_SESSION['level'] != 'kepala') ? 7 : 6;
                  echo "<tr style='background-color:{$bg_color}; border-top: 2px solid {$txt_color};'>
                          <td colspan='$colspan' style='color:{$txt_color}; font-weight:bold; font-size:13px; padding:8px 12px;'>$label</td>
                        </tr>";
                }

                $jadwal_hari = mysql_query("SELECT a.*, d.nama_ruangan FROM rb_jadwal_hari_pelajaran a
                                                    LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                    WHERE a.kodejdwl='$r[kodejdwl]'");

                echo "<tr><td>$no</td>
                                        <td><b>$r[namamatapelajaran]</b></td>
                                        <td>$r[nama_kelas]</td>";
                echo "<td><span class='label {$theme['label']}'>$r[nama_kelompok_mata_pelajaran]</span></td>";
                echo "<td>$r[nama_guru]</td>
                                        <td>$r[kktp]</td>";
                if ($_SESSION['level'] != 'kepala') {
                  echo "<td style='width:70px !important'><center>
                                        <a class='btn btn-success btn-xs' title='Edit Jadwal' href='index.php?view=jadwalpelajaran&act=edit&id=$r[kodejdwl]'><span class='glyphicon glyphicon-edit'></span></a>
                                        <a class='btn btn-danger btn-xs' title='Hapus Jadwal' href='index.php?view=jadwalpelajaran&hapus=$r[kodejdwl]' onclick=\"return confirm('Apakah anda Yakin Data ini Dihapus?')\"><span class='glyphicon glyphicon-remove'></span></a>
                                      </center></td>";
                }
                echo "</tr>";

                if ($jadwal_hari) {
                  while ($j = mysql_fetch_array($jadwal_hari)) {
                    $ruangan_name = !empty($j['nama_ruangan']) ? $j['nama_ruangan'] : '-';
                    echo "<tr><td>#</td>
                        <td>$j[hari]</td>
                        <td>Mulai : $j[jam_mulai]</td>
                        <td>Selesai : $j[jam_selesai]</td>
                        <td>Ruangan : $ruangan_name</td>
                        <td></td>";
                    echo "</tr>";
                  }
                }

                $no++;
              }
              }

              if (isset($_GET['hapus'])) {
                mysql_query("DELETE FROM rb_jadwal_hari_pelajaran where kodejdwl='$_GET[hapus]'");
                mysql_query("DELETE FROM rb_jadwal_pelajaran where kodejdwl='$_GET[hapus]'");
                echo "<script>document.location='index.php?view=jadwalpelajaran';</script>";
              }
              ?>
            <tbody>
          </table>
        </div><!-- /.table-responsive -->
      </div><!-- /.box-body -->
      <?php
      if ($_GET['kelas'] == '' and $_GET['tahun'] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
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