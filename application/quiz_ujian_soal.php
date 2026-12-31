<?php
if ($_GET[act] == '') {
  cek_session_admin();
  ?>
  <div class="col-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET[kelas]) and isset($_GET[tahun])) {
            echo "Jadwal Pelajaran";
          } else {
            echo "Jadwal Pelajaran Pada Tahun " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='soal'>
          <select name='tahun' class="form-select form-select-sm" style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET[tahun] == $k[id_tahun_akademik]) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <select name='kelas' class="form-select form-select-sm" style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Kelas -</option>";
            $kelas = mysql_query("SELECT * FROM rb_kelas");
            while ($k = mysql_fetch_array($kelas)) {
              if ($_GET[kelas] == $k[kode_kelas]) {
                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
              } else {
                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" class='btn btn-success btn-sm' value='Lihat'>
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
                <th>Total</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET[kelas]) and isset($_GET[tahun])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where a.kode_kelas='$_GET[kelas]' 
                                                    AND a.id_tahun_akademik='$_GET[tahun]' 
                                                      AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' ORDER BY a.hari DESC");
              }
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                $total = mysql_num_rows(mysql_query("SELECT * FROM rb_quiz_ujian where kodejdwl='$r[kodejdwl]'"));
                echo "<tr><td>$no</td>
                              <td>$r[namamatapelajaran]</td>
                              <td>$r[nama_kelas]</td>
                              <td>$r[nama_guru]</td>
                              <td>$r[hari]</td>
                              <td>$r[jam_mulai]</td>
                              <td>$r[jam_selesai]</td>
                              <td>$r[nama_ruangan]</td>
                              <td style='color:red'>$total Record</td>";
                echo "<td style='width:70px !important'><center>
                                  <a class='btn btn-success btn-xs' title='List Soal Quiz' href='index.php?view=soal&act=listsoal&jdwl=$r[kodejdwl]&kd=$r[kode_pelajaran]&id=$r[kode_kelas]'><span class='glyphicon glyphicon-th'></span> List Soal dan Jawaban</a>
                                </center></td>";
                echo "</tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
        <?php if ($total_pages_ds > 1) {
          $base_pg_ds = "index.php?view=soal&act=detailsiswa" . (isset($_GET[tahun]) ? "&tahun=" . urlencode($_GET[tahun]) : "");
          $start_ds = $offset_ds + 1;
          $end_ds = min($offset_ds + $per_page_ds, $total_rows_ds);
          echo "<div style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-top:12px;'>";
          echo "<small class='text-muted'>Menampilkan <b>$start_ds–$end_ds</b> dari <b>$total_rows_ds</b> data (Halaman $cur_page_ds / $total_pages_ds)</small>";
          echo "<ul class='pagination pagination-sm' style='margin:0;'>";
          $prev_dis = ($cur_page_ds <= 1) ? " class='disabled'" : "";
          echo "<li$prev_dis><a href='" . ($cur_page_ds > 1 ? $base_pg_ds . "&page=" . ($cur_page_ds - 1) : "#") . "'>&laquo;</a></li>";
          for ($p = 1; $p <= $total_pages_ds; $p++) {
            $act_p = ($p == $cur_page_ds) ? " class='active'" : "";
            echo "<li$act_p><a href='$base_pg_ds&page=$p'>$p</a></li>";
          }
          $next_dis = ($cur_page_ds >= $total_pages_ds) ? " class='disabled'" : "";
          echo "<li$next_dis><a href='" . ($cur_page_ds < $total_pages_ds ? $base_pg_ds . "&page=" . ($cur_page_ds + 1) : "#") . "'>&raquo;</a></li>";
          echo "</ul></div>";
        } ?>
      </div><!-- /.box-body -->

      <?php
      if ($_GET[kelas] == '' and $_GET[tahun] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>

  <?php
} elseif ($_GET[act] == 'listsoal') {
  cek_session_guru();
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[kode_kelas]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Daftar Ujian dan Quiz Online</b></h3>";
  // if ($_SESSION[level] != 'siswa') {
  //   echo "<a class='pull-right btn btn-primary btn-sm' href='index.php?view=soal&act=tambah&jdwl=$_GET[jdwl]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]'>Tambahkan Data</a>";
  // }

  echo "<a class='pull-right btn btn-primary btn-sm' href='index.php?view=soal&act=tambah&jdwl=$_GET[jdwl]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&tahun=$_GET[tahun]'>Tambahkan Data</a>";

  echo "</div>
              <div class='box-body'>

              <div class='col-md-12'>
              <table class='table table-condensed table-hover'>
                  <tbody>
                    <input type='hidden' name='id' value='$s[kode_kelas]'>
                    <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                    <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                    <tr><th scope='row'>Mata Pelajaran</th>           <td>$m[namamatapelajaran]</td></tr>
                  </tbody>
              </table>
              </div>

                <div class='col-md-12'>
                  <table id='example1' class='table table-condensed table-bordered table-striped'>
                      <thead>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Batas Waktu</th>";
  if ($_SESSION[level] != 'kepala') {
    echo "<th style='width:210px'>Action</th>";
  }
  echo "</tr>
                    </thead>
                    <tbody>";

  $no = 1;
  $tampil = mysql_query("SELECT * FROM rb_quiz_ujian a JOIN rb_kategori_quiz_ujian b ON a.id_kategori_quiz_ujian=b.id_kategori_quiz_ujian where a.kodejdwl='$_GET[jdwl]' ORDER BY a.id_quiz_ujian");
  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
                            <td>$no</td>
                            <td style='color:red'>$r[kategori_quiz_ujian]</td>
                            <td>$r[keterangan]</td>
                            <td>$r[batas_waktu] WIB</td>";
    if ($_SESSION[level] == 'kepala') {
    } else {
      echo "<td><a class='btn btn-primary btn-xs' title='Lihat Soal' href='index.php?view=soal&act=semuasoal&jdwl=$_GET[jdwl]&idsoal=$r[id_quiz_ujian]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]'><span class='glyphicon glyphicon-search'></span> Lihat Soal</a>
                                          <a class='btn btn-success btn-xs' title='Lihat Jawaban' href='index.php?view=remedial&tab=jawaban_quiz&jdwl=$_GET[jdwl]&id_quiz=$r[id_quiz_ujian]'><span class='glyphicon glyphicon-th-list'></span> Jawaban Siswa</a>
                                          <a class='btn btn-danger btn-xs' title='Delete Bahan dan Tugas' href='index.php?view=soal&act=listsoal&jdwl=$_GET[jdwl]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&hapus=$r[id_quiz_ujian]'><span class='glyphicon glyphicon-remove'></span></a></td>";
    }
    echo "</tr>";
    $no++;
  }

  if (isset($_GET[hapus])) {
    mysql_query("DELETE FROM rb_quiz_ujian where id_quiz_ujian='$_GET[hapus]'");
    echo "<script>document.location='index.php?view=soal&act=listsoal&jdwl=" . $_GET[jdwl] . "&kode_kelas=" . $_GET[kode_kelas] . "&kd=" . $_GET[kd] . "';</script>";
  }

  echo "</tbody>
                  </table>
                </div>
              </div>
              </form>
            </div>";

} elseif ($_GET[act] == 'tambah') {
  cek_session_guru();
  if (isset($_POST['tambah'])) {


    if (function_exists('date_default_timezone_set')) {
      date_default_timezone_set('Asia/Jakarta');
    }

    $waktu = date("Y-m-d H:i:s");
    list($tanggal, $jam) = explode(' ', $waktu);
    list($tahun, $bulan, $hari) = explode('-', $tanggal);
    list($jam, $menit, $detik) = explode(':', $jam);

    // Menambahkan waktu secara manual
    $menit += (int) $_POST['c'];
    while ($menit >= 60) {
      $menit -= 60;
      $jam++;
    }
    while ($jam >= 24) {
      $jam -= 24;
      $hari++;
    }

    // Format ulang tanggal dan waktu
    $bataswaktu = sprintf('%04d-%02d-%02d %02d:%02d:%02d', $tahun, $bulan, $hari, $jam, $menit, $detik);

    // Menyimpan ke database
    mysql_query("INSERT INTO rb_quiz_ujian VALUES (NULL,'$_POST[a]','$_GET[jdwl]','$_POST[b]','$bataswaktu')")
      or die('Query gagal: ' . mysql_error());

    // echo "INSERT INTO rb_quiz_ujian VALUES ('','$_POST[a]','$_GET[jdwl]','$_POST[b]','$bataswaktu')";
    // var_dump($_POST['tambah']);
    echo "<script>document.location='index.php?view=soal&act=listsoal&jdwl=" . $_GET[jdwl] . "&kode_kelas=" . $_GET[kode_kelas] . "&kd=" . $_GET[kd] . "';</script>";
  }

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah List Ujian dan Quiz Baru</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width='120px' scope='row'>Kategori</th> <td><select class='form-control' name='a'> 
                             <option value='0' selected>- Pilih Kategori -</option>";
  $kategori = mysql_query("SELECT * FROM rb_kategori_quiz_ujian");
  while ($a = mysql_fetch_array($kategori)) {
    echo "<option value='$a[id_kategori_quiz_ujian]'>$a[kategori_quiz_ujian]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Keterangan</th>        <td><input type='text' class='form-control' name='b'></td></tr>
                    <tr><th scope='row'>Batas Waktu</th>      <td><input style='width:20%' type='number' class='pull-left form-control' name='c'> Menit</td></tr>
                  </tbody>
                  </table>
                </div>
                
              </div>
              <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=bahantugas'><button class='btn btn-default pull-right'>Cancel</button></a>
                    
                  </div>
              </form>
            </div>";
} elseif ($_GET[act] == 'update') {
  cek_session_guru();
  if (isset($_POST['update'])) {
    // echo "asdda";
    // var_dump($_POST['update']);
    // exit;
    // if (function_exists('date_default_timezone_set')) {
    //   date_default_timezone_set('Asia/Jakarta');
    // }

    // $waktu = date("Y-m-d H:i:s");
    // list($tanggal, $jam) = explode(' ', $waktu);
    // list($tahun, $bulan, $hari) = explode('-', $tanggal);
    // list($jam, $menit, $detik) = explode(':', $jam);

    // // Menambahkan waktu secara manual
    // $menit += (int)$_POST['c'];
    // while ($menit >= 60) {
    //     $menit -= 60;
    //     $jam++;
    // }
    // while ($jam >= 24) {
    //     $jam -= 24;
    //     $hari++;
    // }

    // // Format ulang tanggal dan waktu
    // $bataswaktu = sprintf('%04d-%02d-%02d %02d:%02d:%02d', $tahun, $bulan, $hari, $jam, $menit, $detik);

    // Update ke database
    mysql_query("UPDATE rb_pertanyaan_objektif SET pertanyaan_objektif='$_POST[a]', jawab_a='$_POST[b]',jawab_b='$_POST[c]', jawab_c='$_POST[d]', jawab_d='$_POST[e]',jawab_e='$_POST[f]', kunci_jawaban='$_POST[g]' WHERE id_pertanyaan_objektif='$_POST[id_pertanyaan_objektif]'");
    // echo "UPDATE rb_quiz_ujian SET id_kategori_quiz_ujian='$_POST[a]', keterangan='$_POST[b]', batas_waktu='$bataswaktu' WHERE id_soal='$_GET[id_soal]';";
    // echo "<script>document.location='index.php?view=soal&act=semuasoal&jdwl=" . $_GET[jdwl] . "&kode_kelas=" . $_GET[id] . "&kd=" . $_GET[kd] . "';</script>";
  }

  $e = mysql_fetch_array(mysql_query("SELECT * FROM rb_quiz_ujian WHERE id_soal='$_GET[id_soal]'"));


  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Update List Ujian dan Quiz</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width='120px' scope='row'>Kategori</th> <td><select class='form-control' name='a'> 
                             <option value='0'>- Pilih Kategori -</option>";
  $kategori = mysql_query("SELECT * FROM rb_kategori_quiz_ujian");
  while ($a = mysql_fetch_array($kategori)) {
    $selected = ($e['id_kategori_quiz_ujian'] == $a['id_kategori_quiz_ujian']) ? 'selected' : '';
    echo "<option value='$a[id_kategori_quiz_ujian]' $selected>$a[kategori_quiz_ujian]</option>";
  }
  echo "</select>
                    </td></tr>
                    <tr><th scope='row'>Keterangan</th>        <td><input type='text' class='form-control' name='b' value='$e[keterangan]'></td></tr>
                    <tr><th scope='row'>Batas Waktu</th>      <td><input style='width:20%' type='number' class='pull-left form-control' name='c' value='0'> Menit</td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=bahantugas'><button class='btn btn-default pull-right'>Cancel</button></a>
                  </div>
              </form>
            </div>";
} elseif ($_GET[act] == 'semuasoal') {
  cek_session_guru();
  $so = mysql_fetch_array(mysql_query("SELECT * FROM rb_quiz_ujian a 
                        JOIN rb_kategori_quiz_ujian b ON a.id_kategori_quiz_ujian=b.id_kategori_quiz_ujian 
                          JOIN rb_jadwal_pelajaran c ON a.kodejdwl=c.kodejdwl 
                            JOIN rb_kelas d ON c.kode_kelas=d.kode_kelas where a.id_quiz_ujian='$_GET[idsoal]'"));
  $data[] = $so;



  if (isset($_POST['upload_gambar_soal'])) {
    $ugs_tipe = (isset($_POST['ugs_tipe']) && $_POST['ugs_tipe'] === 'essai') ? 'essai' : 'objektif';
    $ugs_id   = isset($_POST['ugs_id']) ? (int)$_POST['ugs_id'] : 0;
    if ($ugs_id > 0 && isset($_FILES['gambar_soal']) && $_FILES['gambar_soal']['error'] === UPLOAD_ERR_OK && !empty($_FILES['gambar_soal']['name'])) {
      $ext_g = strtolower(pathinfo($_FILES['gambar_soal']['name'], PATHINFO_EXTENSION));
      if ((int)$_FILES['gambar_soal']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_warning('Foto Melebihi 2 MB', 'Ukuran foto tidak boleh lebih dari 2 MB. Silakan pilih foto yang lebih kecil.');
        exit;
      }
      if (in_array($ext_g, array('png', 'jpg', 'jpeg', 'webp'))) {
        if (!is_dir('files/soal')) @mkdir('files/soal', 0775, true);
        $use_webp = function_exists('imagewebp');
        $dest_g = 'files/soal/' . ($ugs_tipe === 'essai' ? 'es_' : 'pg_') . date('Ymd_His') . '_' . mt_rand(100, 999) . ($use_webp ? '.webp' : '.jpg');
        $compressed_ok = false;
        if (function_exists('imagecreatetruecolor')) {
          $src_tmp = $_FILES['gambar_soal']['tmp_name'];
          $src_img = null;
          if ($ext_g === 'jpg' || $ext_g === 'jpeg') $src_img = @imagecreatefromjpeg($src_tmp);
          elseif ($ext_g === 'png') $src_img = @imagecreatefrompng($src_tmp);
          elseif ($ext_g === 'webp' && function_exists('imagecreatefromwebp')) $src_img = @imagecreatefromwebp($src_tmp);
          if ($src_img) {
            $sw = imagesx($src_img); $sh = imagesy($src_img);
            $max_w = 1280;
            $nw = ($sw > $max_w) ? $max_w : $sw;
            $nh = ($sw > $max_w) ? (int)round($sh * ($max_w / $sw)) : $sh;
            $dst_img = imagecreatetruecolor($nw, $nh);
            $white = imagecolorallocate($dst_img, 255, 255, 255);
            imagefill($dst_img, 0, 0, $white);
            imagecopyresampled($dst_img, $src_img, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
            $compressed_ok = $use_webp ? @imagewebp($dst_img, $dest_g, 75) : @imagejpeg($dst_img, $dest_g, 75);
            @imagedestroy($src_img);
            @imagedestroy($dst_img);
          }
        }
        if (!$compressed_ok) {
          $dest_g = 'files/soal/' . ($ugs_tipe === 'essai' ? 'es_' : 'pg_') . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext_g;
          $compressed_ok = @move_uploaded_file($_FILES['gambar_soal']['tmp_name'], $dest_g);
        }
        if ($compressed_ok) {
          $tbl_g = ($ugs_tipe === 'essai') ? 'rb_pertanyaan_essai' : 'rb_pertanyaan_objektif';
          $pk_g  = ($ugs_tipe === 'essai') ? 'id_pertanyaan_essai' : 'id_pertanyaan_objektif';
          $dest_esc = mysql_real_escape_string($dest_g);
          mysql_query("UPDATE $tbl_g SET gambar='$dest_esc' WHERE $pk_g='$ugs_id'");
        }
      }
    }
    echo "<script>history.back();</script>";
  }

  if (isset($_POST[essai])) {
    $gbr_es = '';
    if (isset($_FILES['gambar_soal']) && $_FILES['gambar_soal']['error'] === UPLOAD_ERR_OK && !empty($_FILES['gambar_soal']['name'])) {
      $ext_g = strtolower(pathinfo($_FILES['gambar_soal']['name'], PATHINFO_EXTENSION));
      if ((int)$_FILES['gambar_soal']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_warning('Foto Melebihi 2 MB', 'Ukuran foto tidak boleh lebih dari 2 MB. Silakan pilih foto yang lebih kecil.');
        exit;
      }
      if (in_array($ext_g, array('png', 'jpg', 'jpeg', 'webp'))) {
        if (!is_dir('files/soal')) @mkdir('files/soal', 0775, true);
        $dest_g = 'files/soal/es_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext_g;
        if (@move_uploaded_file($_FILES['gambar_soal']['tmp_name'], $dest_g)) $gbr_es = $dest_g;
      }
    }
    $gbr_es_sql = ($gbr_es !== '') ? "'" . mysql_real_escape_string($gbr_es) . "'" : "NULL";
    mysql_query("INSERT INTO rb_pertanyaan_essai (id_quiz_ujian, pertanyaan_essai, gambar) VALUES ('$_GET[idsoal]','$_POST[a]', $gbr_es_sql)");
    echo "<script>
  history.back();
  </script>";
  }

  if (isset($_POST[objektif])) {
    $gbr_pg = '';
    if (isset($_FILES['gambar_soal']) && $_FILES['gambar_soal']['error'] === UPLOAD_ERR_OK && !empty($_FILES['gambar_soal']['name'])) {
      $ext_g = strtolower(pathinfo($_FILES['gambar_soal']['name'], PATHINFO_EXTENSION));
      if ((int)$_FILES['gambar_soal']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_warning('Foto Melebihi 2 MB', 'Ukuran foto tidak boleh lebih dari 2 MB. Silakan pilih foto yang lebih kecil.');
        exit;
      }
      if (in_array($ext_g, array('png', 'jpg', 'jpeg', 'webp'))) {
        if (!is_dir('files/soal')) @mkdir('files/soal', 0775, true);
        $dest_g = 'files/soal/pg_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext_g;
        if (@move_uploaded_file($_FILES['gambar_soal']['tmp_name'], $dest_g)) $gbr_pg = $dest_g;
      }
    }
    $gbr_pg_sql = ($gbr_pg !== '') ? "'" . mysql_real_escape_string($gbr_pg) . "'" : "NULL";
    mysql_query("INSERT INTO rb_pertanyaan_objektif (id_quiz_ujian, pertanyaan_objektif, jawab_a, jawab_b, jawab_c, jawab_d, jawab_e, kunci_jawaban, gambar) VALUES ('$_GET[idsoal]','$_POST[a]','$_POST[b]','$_POST[c]','$_POST[d]','$_POST[e]','$_POST[f]','$_POST[g]', $gbr_pg_sql)");
    echo "<script>
    history.back();
  </script>";
  }

  if (isset($_GET[deleteessai])) {
    mysql_query("DELETE FROM rb_pertanyaan_essai where id_pertanyaan_essai='$_GET[deleteessai]'");
    echo "<script>
      history.back();
    </script>";
  }

  // echo "<script>document.location='index.php?view=soal&act=semuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]';</script>";

  if (isset($_GET[deleteobjektif])) {
    mysql_query("DELETE FROM rb_pertanyaan_objektif where id_pertanyaan_objektif='$_GET[deleteobjektif]'");
    echo "<script>
      history.back();
    </script>";
    // document.location='index.php?view=soal&act=semuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]';
  }

  $btn_excel_soal = "";
  $idsoal_ex_esc = mysql_real_escape_string($_GET['idsoal']);
  $q_fi_soal = @mysql_query("SELECT file_instrumen FROM rb_journal_list WHERE id_quiz_ujian='$idsoal_ex_esc' AND file_instrumen IS NOT NULL AND file_instrumen != '' LIMIT 1");
  if ($q_fi_soal && ($r_fi_soal = mysql_fetch_assoc($q_fi_soal))) {
    if (!empty($r_fi_soal['file_instrumen']) && file_exists($r_fi_soal['file_instrumen'])) {
      $fi_href = htmlspecialchars($r_fi_soal['file_instrumen'], ENT_QUOTES);
      $btn_excel_soal = "<a href='$fi_href' target='_blank' class='btn btn-success btn-sm pull-right' style='margin-right:6px;'><i class='fa fa-file-excel-o'></i> Download Soal Excel</a>";
    }
  }

  echo "<div class='col-xs-12'>  
              <div class='box box-info'>
                <div class='box-header with-border' style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;'>
                  <h3 class='box-title' style='margin:0;'>Soal Essai '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                    <br><small>$so[nama_kelas] - $so[keterangan]</small></h3>
                  <div style='display:flex; flex-wrap:wrap; gap:6px; align-items:center;'>
                    $btn_excel_soal
                    <a href='#' class='btn btn-primary btn-sm' data-toggle='modal' data-target='#essai'><i class='fa fa-plus'></i> Tambah Soal Essai</a>
                  </div>
                </div>
                <div class='box-body table-responsive'>
                  <table class='table table-condensed table-bordered table-striped'>
                        <tr bgcolor=#cecece>
                          <th style='width:40px'>No</th>
                          <th>Pertanyaan Essai</th>
                          <th style='width:80px; text-align:center;' colspan=2>Aksi</th>
                        </tr>";
  $essai = mysql_query("SELECT * FROM `rb_pertanyaan_essai` where id_quiz_ujian='$_GET[idsoal]' ORDER BY id_pertanyaan_essai DESC");
  $no = 1;
  if (!$essai || mysql_num_rows($essai) == 0) {
    echo "<tr><td colspan='4' style='text-align:center; color:#64748b; padding:14px;'>Belum ada soal essai pada quiz ini.</td></tr>";
  } else {
    while ($k = mysql_fetch_array($essai)) {
      $gbr_es_html = (!empty($k['gambar']) && file_exists($k['gambar']))
        ? "<div style='margin:6px 0;'><img src='" . htmlspecialchars($k['gambar'], ENT_QUOTES) . "' style='max-width:220px; max-height:140px; border-radius:6px; border:1px solid #cbd5e1;'></div>"
        : "";
      echo "<tr>
                              <td>$no</td>
                              <td>$k[pertanyaan_essai]$gbr_es_html</td>
                              <td style='width:110px; text-align:center; white-space:nowrap;'>
                                <button type='button' class='btn btn-info btn-xs' title='Upload / Ganti Gambar' onclick=\"document.getElementById('ugs_tipe').value='essai'; document.getElementById('ugs_id').value='" . (int)$k['id_pertanyaan_essai'] . "'; $('#modalUploadGambarSoal').modal('show');\"><i class='fa fa-image'></i></button>
                                <a class='btn btn-danger btn-xs' href='index.php?view=soal&act=semuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&deleteessai=$k[id_pertanyaan_essai]'><span class='glyphicon glyphicon-remove'></span></a>
                              </td>
                              </tr>";
      $no++;
    }
  }
  echo "</table>
                </div>
              </div>

              <div class='box box-primary'>
                <div class='box-header with-border' style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;'>
                  <h3 class='box-title' style='margin:0;'>Soal Objektif '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                  <br><small>$so[nama_kelas] - $so[keterangan]</small></h3>
                  <a href='' class='btn btn-primary btn-sm' data-toggle='modal' data-target='#objektif'><i class='fa fa-plus'></i> Tambah Soal Objektif</a>
                </div>
                <div class='box-body table-responsive'>
                  <table class='table table-condensed table-bordered'>
                    <tr bgcolor=#cecece>
                      <th style='width:40px'>No</th>
                      <th>Pertanyaan Objektif</th>
                      <th style='width:80px; text-align:center;' colspan=2>Aksi</th>
                    </tr>";
  $objektif = mysql_query("SELECT * FROM `rb_pertanyaan_objektif` where id_quiz_ujian='$_GET[idsoal]' ORDER BY id_pertanyaan_objektif DESC");
  $noo = 1;
  while ($ko = mysql_fetch_array($objektif)) {
    $gbr_pg_html = (!empty($ko['gambar']) && file_exists($ko['gambar']))
      ? "<div style='margin:6px 0;'><img src='" . htmlspecialchars($ko['gambar'], ENT_QUOTES) . "' style='max-width:220px; max-height:140px; border-radius:6px; border:1px solid #cbd5e1;'></div>"
      : "";
    echo "<tr>
        <td>$noo</td>
        <td>$ko[pertanyaan_objektif]$gbr_pg_html <br>";
    if (trim($ko['jawab_a']) != '') {
      echo "<input type='radio' name='$noo'> a. $ko[jawab_a] <br>";
    }
    if (trim($ko['jawab_b']) != '') {
      echo "<input type='radio' name='$noo'> b. $ko[jawab_b] <br>";
    }
    if (trim($ko['jawab_c']) != '') {
      echo "<input type='radio' name='$noo'> c. $ko[jawab_c] <br>";
    }
    if (trim($ko['jawab_d']) != '') {
      echo "<input type='radio' name='$noo'> d. $ko[jawab_d] <br>";
    }
    if (trim($ko['jawab_e']) != '') {
      echo "<input type='radio' name='$noo'> e. $ko[jawab_e]";
    }
    echo "<div class='btn btn-default btn-xs btn-block'>Kunci Jawaban : $ko[kunci_jawaban]</div>
        </td>
        <td style='width:110px; text-align:center; white-space:nowrap;'>
        <button type='button' class='btn btn-info btn-xs' title='Upload / Ganti Gambar' onclick=\"document.getElementById('ugs_tipe').value='objektif'; document.getElementById('ugs_id').value='" . (int)$ko['id_pertanyaan_objektif'] . "'; $('#modalUploadGambarSoal').modal('show');\"><i class='fa fa-image'></i></button>
        <a class='btn btn-danger btn-xs' href='index.php?view=soal&act=semuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&deleteobjektif=$ko[id_pertanyaan_objektif]'><span class='glyphicon glyphicon-remove'></span></a>
        <a href='' class='btn btn-success btn-xs' data-toggle='modal' data-target='#objektif-edit-$noo' data-id='" . htmlspecialchars($noo) . "'><span class='glyphicon glyphicon-edit'></span></a>
        </td>
    </tr>";

    // Loop untuk menampilkan modal
    echo "<div class='modal fade' id='objektif-edit-$noo' tabindex='-1' role='dialog' aria-labelledby='myModalLabel'>
            <div class='modal-dialog' role='document'>
                <div class='modal-content'>
                    <div class='modal-header'>
                        <button type='button' class='close' data-dismiss='modal' aria-label='Close'><span aria-hidden='true'>&times;</span></button>
                        <h4 class='modal-title' id='myModalLabel'>Edit Objektif $ko[pertanyaan_objektif]</h4>
                    </div>
                    <form method='POST' action='' class='form-horizontal'>
                        <div class='modal-body'>
                            <input type='hidden' name='id_pertanyaan' value='$ko[id_pertanyaan_objektif]' id='id_pertanyaan_$noo'> 
    
                            <div class='form-group'>
                                <label for='soal_$noo' class='col-sm-2 control-label'>Soal</label>
                                <div class='col-sm-10'>
                                    <textarea rows='3' name='a' id='soal_$noo' class='form-control'>$ko[pertanyaan_objektif]</textarea>
                                </div>
                            </div>
    
                            <div class='form-group'>
                                <label for='jawab_a_$noo' class='col-sm-2 control-label'>Jawab A</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' id='jawab_a_$noo' name='a' value='$ko[jawab_a]' class='form-control'>
                                </div>
                            </div>

                            <div class='form-group'>
                                <label for='jawab_b_$noo' class='col-sm-2 control-label'>Jawab B</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' id='jawab_b_$noo' name='b' value='$ko[jawab_b]' class='form-control'>
                                </div>
                            </div>

                            <div class='form-group'>
                                <label for='jawab_c_$noo' class='col-sm-2 control-label'>Jawab C</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' id='jawab_c_$noo' name='c' value='$ko[jawab_c]' class='form-control'>
                                </div>
                            </div>
                            <div class='form-group'>
                                <label for='jawab_d_$noo' class='col-sm-2 control-label'>Jawab D</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' id='jawab_d_$noo' name='d' value='$ko[jawab_d]' class='form-control'>
                                </div>
                            </div>
                            <div class='form-group'>
                                <label for='jawab_e_$noo' class='col-sm-2 control-label'>Jawab E</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' id='jawab_e_$noo' name='e' value='$ko[jawab_e]' class='form-control'>
                                </div>
                            </div>

                            <!-- Ulangi format di atas untuk Jawab B, C, D, dan E -->
                            <div class='form-group'>
                                <label for='kunci_$noo' class='col-sm-2 control-label'>Kunci</label>
                                <div class='col-sm-10'>
                                    <input style='width:50%' type='text' name='g' id='kunci_$noo' value='$ko[kunci_jawaban]' class='form-control' placeholder='Kunci Jawaban harus huruf kecil'>
                                </div>
                            </div>
                        </div>
                        <div class='modal-footer'>
                            <button type='button' class='btn btn-default' data-dismiss='modal'>Close</button>
                            <button type='button' name='update' id='update_$noo' class='btn btn-primary update'>Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>";
    $noo++;
  }

  // Proses update data
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $soal = $_POST['soal'];
    $jawab_a = $_POST['jawab_a'];
    $jawab_b = $_POST['jawab_b'];
    $jawab_c = $_POST['jawab_c'];
    $jawab_d = $_POST['jawab_d'];
    $jawab_e = $_POST['jawab_e'];
    $kunci = $_POST['kunci'];

    // Query update
    $query = "UPDATE rb_pertanyaan_objektif 
                  SET pertanyaan_objektif='$soal', 
                      jawab_a='$jawab_a', 
                      jawab_b='$jawab_b', 
                      jawab_c='$jawab_c', 
                      jawab_d='$jawab_d', 
                      jawab_e='$jawab_e', 
                      kunci_jawaban='$kunci' 
                  WHERE id_pertanyaan_objektif='$id'";
    $result = mysql_query($query);

    if ($result) {
      echo "";
    }
  }


  echo "</table>
                </div>
              </div>
            </div>
            <div class='modal fade' id='modalUploadGambarSoal' tabindex='-1' role='dialog'>
              <div class='modal-dialog modal-sm' role='document'>
                <div class='modal-content'>
                  <div class='modal-header'>
                    <button type='button' class='close' data-dismiss='modal'><span>&times;</span></button>
                    <h4 class='modal-title'><i class='fa fa-image'></i> Upload Gambar Soal</h4>
                  </div>
                  <form method='POST' action='' enctype='multipart/form-data'>
                    <div class='modal-body'>
                      <input type='hidden' name='ugs_tipe' id='ugs_tipe' value='objektif'>
                      <input type='hidden' name='ugs_id' id='ugs_id' value='0'>
                      <div class='form-group'>
                        <label>Pilih Gambar <small class='text-muted'>(PNG/JPG/WEBP, maks 2MB)</small></label>
                        <input type='file' name='gambar_soal' class='form-control input-sm' accept='.png,.jpg,.jpeg,.webp' required onchange=\"if(this.files && this.files[0] && this.files[0].size > 2*1024*1024){ this.value=''; if(typeof Swal!=='undefined'){ Swal.fire({icon:'warning', title:'Foto Melebihi 2 MB', text:'Ukuran foto tidak boleh lebih dari 2 MB.'}); } else { alert('Foto melebihi 2 MB!'); } }\">
                      </div>
                    </div>
                    <div class='modal-footer'>
                      <button type='button' class='btn btn-default btn-sm' data-dismiss='modal'>Batal</button>
                      <button type='submit' name='upload_gambar_soal' class='btn btn-primary btn-sm'><i class='fa fa-upload'></i> Simpan Gambar</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>";
} elseif ($_GET[act] == 'semuajawaban') {
  cek_session_guru();
  $jdwl_rd = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
  $idq_rd  = isset($_GET['idsoal']) ? (int)$_GET['idsoal'] : 0;
  $thn_rd  = '';
  if ($jdwl_rd > 0) {
    $q_thn_rd = mysql_query("SELECT id_tahun_akademik FROM rb_jadwal_pelajaran WHERE kodejdwl='$jdwl_rd' LIMIT 1");
    if ($q_thn_rd && ($r_thn_rd = mysql_fetch_assoc($q_thn_rd))) {
      $thn_rd = $r_thn_rd['id_tahun_akademik'];
    }
  }
  $redir_jq = "index.php?view=remedial&tab=jawaban_quiz"
            . ($thn_rd !== '' ? "&tahun=" . urlencode($thn_rd) : "")
            . ($jdwl_rd > 0 ? "&jdwl=$jdwl_rd" : "")
            . ($idq_rd > 0 ? "&id_quiz=$idq_rd" : "");
  echo "<script>document.location='$redir_jq';</script>";
  exit;
} elseif ($_GET[act] == 'semuajawabansiswa') {
  cek_session_guru();
  $so = mysql_fetch_array(mysql_query("SELECT * FROM rb_quiz_ujian a 
                        JOIN rb_kategori_quiz_ujian b ON a.id_kategori_quiz_ujian=b.id_kategori_quiz_ujian 
                          JOIN rb_jadwal_pelajaran c ON a.kodejdwl=c.kodejdwl 
                            JOIN rb_kelas d ON c.kode_kelas=d.kode_kelas where a.id_quiz_ujian='$_GET[idsoal]'"));
  $si = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_GET[noinduk]'"));
  if (isset($_POST[nilaiessai])) {

    $ce = mysql_fetch_array(mysql_query("SELECT count(*) as cek FROM rb_nilai_pertanyaan_essai where id_quiz_ujian='$_GET[idsoal]' AND nisn='$_GET[noinduk]'"));
    if ($ce[cek] >= 1) {
      mysql_query("UPDATE rb_nilai_pertanyaan_essai SET nilai_essai='$_POST[a]' where id_quiz_ujian='$_GET[idsoal]' AND nisn='$_GET[noinduk]'");
      echo "<script>document.location='index.php?view=soal&act=semuajawabansiswa&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&noinduk=$_GET[noinduk]';</script>";
    } else {
      mysql_query("INSERT INTO rb_nilai_pertanyaan_essai VALUES(NULL,'$_GET[idsoal]','$_GET[noinduk]','$_POST[a]')");
      echo "<script>document.location='index.php?view=soal&act=semuajawabansiswa&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&noinduk=$_GET[noinduk]';</script>";
    }
  }

  // Rumus Menghitung Total Nilai
  $objek = mysql_query("SELECT * FROM `rb_pertanyaan_objektif` WHERE id_quiz_ujian='$_GET[idsoal]' ORDER BY id_pertanyaan_objektif DESC");
  $total = $objek ? mysql_num_rows($objek) : 0;
  $nilai = ($total > 0) ? (100 / $total) : 0;

  // Menghitung nilai objektif yang benar
  $to = mysql_fetch_array(mysql_query("SELECT count(*) as total FROM `rb_jawaban_objektif` a 
                   JOIN rb_pertanyaan_objektif b ON a.id_pertanyaan_objektif=b.id_pertanyaan_objektif 
                   WHERE a.jawaban=b.kunci_jawaban AND a.nisn='$_GET[noinduk]' 
                   AND b.id_quiz_ujian='$_GET[idsoal]'"));
  $hasil = $nilai * $to['total'];

  // Mengecek nilai esai jika ada
  $nli = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_pertanyaan_essai 
                    WHERE nisn='$_GET[noinduk]' AND id_quiz_ujian='$_GET[idsoal]'"));

  if (trim($nli['nilai_essai']) == '') {
    $nilaiessai = 0;
  } else {
    $nilaiessai = $nli['nilai_essai'];
  }

  $cek_essai = mysql_query("SELECT * FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$_GET[idsoal]'");
  if (mysql_num_rows($cek_essai) > 0) {
    $akhir = ($nilaiessai + $hasil) / 2;
  } else {
    // Jika tidak ada soal esai, hanya nilai objektif yang dihitung
    $akhir = $hasil;
  }

  if (isset($_GET['simpannilai'])) {
    // Mengecek apakah ada soal esai atau tidak
    $cek_essai = mysql_query("SELECT * FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$_GET[idsoal]'");
    $quiz = mysql_fetch_array(mysql_query("
    SELECT 
    rb_pertanyaan_objektif.*, 
    rb_pertanyaan_essai.* 
    FROM rb_pertanyaan_objektif
    JOIN rb_pertanyaan_essai 
    ON rb_pertanyaan_objektif.id_quiz_ujian = rb_pertanyaan_essai.id_quiz_ujian
    WHERE rb_pertanyaan_objektif.id_quiz_ujian = '$_GET[idsoal]'
"));

    // echo "
//     SELECT 
//     rb_pertanyaan_objektif.*, 
//     rb_pertanyaan_essai.* 
//     FROM rb_pertanyaan_objektif
//     JOIN rb_pertanyaan_essai 
//     ON rb_pertanyaan_objektif.id_quiz_ujian = rb_pertanyaan_essai.id_quiz_ujian
//     WHERE rb_pertanyaan_objektif.id_quiz_ujian = '$_GET[idsoal]'
// ";

    // var_dump($quiz);
// echo $_GET['jdwl'];
// echo $_GET['simpannilai'];
// exit;

    $data = mysql_query("SELECT * FROM rb_nilai_quiz WHERE nisn='$_GET[noinduk]' AND id_quiz = '$_GET[idsoal]'");
    // if($quiz && $hasil && $nilaiessai){


    //   $akhir = ($nilaiessai + $hasil) / 2 ;

    //   if(mysql_num_rows($data) > 0){
//     mysql_query("UPDATE rb_nilai_quiz SET nilai='$akhir' WHERE id_quiz = '$_GET[idsoal]'");
//     // echo "<script>history.back()</script>";
//     echo "kesini";
//   }else{

    //     $nilai_akhir = mysql_query("INSERT INTO rb_nilai_quiz VALUES(NULL,'$_GET[idsoal]','$so[id_kategori_quiz_ujian]', '$_GET[noinduk]', '$akhir')");
//     echo "<script>history.back()</script>";
//   }

    // }else{
    if (!$nilaiessai && $hasil != 0 && !$quiz) {
      // echo "ceksasas";
      // exit;
      $akhir = $hasil;
      if (mysql_num_rows($data) > 0) {
        mysql_query("UPDATE rb_nilai_quiz SET nilai='$akhir' WHERE id_quiz = '$_GET[idsoal]'");
        echo "<script>history.back()</script>";
      } else {
        // echo "cel";
        // echo "INSERT INTO rb_nilai_quiz VALUES(NULL,'$_GET[idsoal]','$_GET[jdwl]', '$so[id_kategori_quiz_ujian]','$_GET[noinduk]', '$akhir')";
        // exit;
        $nilai_akhir = mysql_query("INSERT INTO rb_nilai_quiz VALUES(NULL,'$_GET[idsoal]','$_GET[jdwl]', '$so[id_kategori_quiz_ujian]','$_GET[noinduk]', '$akhir')");
        echo "<script>history.back()</script>";
      }
    } elseif (!$hasil && $nilaiessai != 0 && !$quiz) {
      $akhir = $nilaiessai;
      if (mysql_num_rows($data) > 0) {
        mysql_query("UPDATE rb_nilai_quiz SET nilai='$akhir' WHERE id_quiz = '$_GET[idsoal]'");
        echo "<script>history.back()</script>";
      } else {

        $nilai_akhir = mysql_query("INSERT INTO rb_nilai_quiz VALUES(NULL,'$_GET[idsoal]','$_GET[jdwl]','$so[id_kategori_quiz_ujian]', '$_GET[noinduk]', '$akhir')");

        echo "<script>history.back()</script>";
      }
    } else {
      $akhir = ($nilaiessai + $hasil) / 2;

      if (mysql_num_rows($data) > 0) {
        mysql_query("UPDATE rb_nilai_quiz SET nilai='$akhir' WHERE id_quiz = '$_GET[idsoal]'");
        echo "<script>history.back()</script>";
        // echo "kesini";
      } else {

        $nilai_akhir = mysql_query("INSERT INTO rb_nilai_quiz VALUES(NULL,'$_GET[idsoal]','$_GET[jdwl]','$so[id_kategori_quiz_ujian]', '$_GET[noinduk]', '$akhir')");

        echo "<script>history.back()</script>";
      }
    }

    // }


  }

  // echo "Nilai Akhir: " . $akhir;


  echo "<div class='col-xs-12'>  
              <div class='box'>
                  <div class='box-header'>
                    <table class='table table-condensed'>
                        <tbody>
                          <tr><th width='120px' scope='row'>No Induk</th>  <td> : $si[nisn]</td></tr>
                          <tr><th scope='row'>Nama Siswa</th>              <td> : $si[nama]</td></tr>
                          <tr>
    <th scope='row'>Nilai Akhir</th>
    <td>
        <div style='display: flex; align-items: center;'>
            <span>(Nilai Essai + Nilai Objektif) : 2 = <strong>$akhir</strong></span>
            <a 
                class='btn btn-primary btn-xs' 
                title='Simpan Nilai' 
                href='index.php?view=soal&act=semuajawabansiswa&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&noinduk=$_GET[noinduk]&simpannilai=true' 
                style='margin-left: 10px;'
            >
                <span class='glyphicon glyphicon-th'></span> Simpan Nilai
            </a>
        </div>
    </td>
</tr>

                        </tbody>
                    </table>
                  </div>

                <div class='box-header'>
                  <h3 class='box-title'>Soal Essai '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                    <br><small>$so[nama_kelas] - $so[keterangan]</small>
                  </h3>";
  if ($nilaiessai == '0') {
    echo "<a style='width:150px' class='btn btn-danger pull-right' href='' data-toggle='modal' data-target='#nilaiessai'>Input Nilai Essai</a>";
  } else {
    echo "<a style='width:150px' class='btn btn-success pull-right' href='' data-toggle='modal' data-target='#nilaiessai'>Nilai Essai : $nilaiessai</a>";
  }
  echo "</div>
                <div class='box-body'>

                  <table class='table table-condensed table-bordered'>
                        <tr>
                          <th style='width:40px'>No</th>
                          <th>Pertanyaan Essai</th>
                        </tr>";
  $essai = mysql_query("SELECT * FROM `rb_pertanyaan_essai` where id_quiz_ujian='$_GET[idsoal]' ORDER BY id_pertanyaan_essai DESC");
  $no = 1;
  while ($k = mysql_fetch_array($essai)) {
    $je = mysql_fetch_array(mysql_query("SELECT * FROM rb_jawaban_essai where id_pertanyaan_essai='$k[id_pertanyaan_essai]' AND nisn='$_GET[noinduk]'"));
    echo "<tr>
                            <td>$no</td>
                            <td>$k[pertanyaan_essai] <br>
                                <div style='height:100px; overflow:hidden'>
                                  <pre style='height:100px'><b>Jabawan</b> : <br>$je[jawaban_essai]</pre>
                                </div>
                            </td>
                            </tr>";
    $no++;
  }
  echo "</table>
                </div>
              </div>";

  echo "<div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Soal Objektif '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                  <br><small>$so[nama_kelas] - $so[keterangan]</small>
                  </h3>
                  <a style='width:150px' class='btn btn-success pull-right' href=''>Nilai Objektif : $hasil</a>
                </div>
                <div class='box-body'>

                  <table class='table table-condensed table-bordered'>
                    <tr>
                      <th style='width:40px'>No</th>
                      <th>Pertanyaan Objektif</th>
                    </tr>";
  $objektif = mysql_query("SELECT * FROM `rb_pertanyaan_objektif` where id_quiz_ujian='$_GET[idsoal]' ORDER BY id_pertanyaan_objektif DESC");
  $noo = 1;
  while ($ko = mysql_fetch_array($objektif)) {
    $jo = mysql_fetch_array(mysql_query("SELECT * FROM rb_jawaban_objektif where id_pertanyaan_objektif='$ko[id_pertanyaan_objektif]' AND nisn='$_GET[noinduk]'"));
    if ($ko[kunci_jawaban] == $jo[jawaban]) {
      $jawab = "<span class='glyphicon glyphicon-ok pull-right'></span>";
      $color = 'success';
      $jawaban = 'checked';
      $status = 'Benar';
    } else {
      $jawab = "<span class='glyphicon glyphicon-remove pull-right'></span>";
      $color = 'danger';
      $status = 'Salah';
    }
    echo "<tr>
                            <td>$noo</td>
                            <td>$ko[pertanyaan_objektif] <br>";
    if (trim($ko[jawab_a]) != '') {
      echo "<input type='radio' name='$noo'> a. $ko[jawab_a] <br>";
    }
    if (trim($ko[jawab_b]) != '') {
      echo "<input type='radio' name='$noo'> b. $ko[jawab_b] <br>";
    }
    if (trim($ko[jawab_c]) != '') {
      echo "<input type='radio' name='$noo'> c. $ko[jawab_c] <br>";
    }
    if (trim($ko[jawab_d]) != '') {
      echo "<input type='radio' name='$noo'> d. $ko[jawab_d] <br>";
    }
    if (trim($ko[jawab_e]) != '') {
      echo "<input type='radio' name='$noo'> e. $ko[jawab_e]";
    }
    if ($jo[jawaban] != '') {
      echo "<div class='btn btn-$color btn-xs btn-block'>Jawaban Siswa '$jo[jawaban]' $status $jawab</div>";
    }
    echo "</td>
                          </tr>";
    $noo++;
  }

  echo "</table>
                </div>
              </div>
            </div>";
} elseif ($_GET[act] == 'detailguru') {
  cek_session_guru();
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET['tahun'])) {
            echo "Quiz dan Ujian Online";
          } else {
            echo "Quiz dan Ujian Online Pada " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='soal'>
          <input type="hidden" name='act' value='detailguru'>
          <select name='tahun' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
        </form>
      </div><!-- /.box-header -->

      <div class="box-body">
        <div class="table-responsive"> <!-- Scroll x wrapper -->
          <table id="example1" class="table table-bordered table-striped">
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
                <th>Total</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET['tahun'])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where a.nip='$_SESSION[id]' 
                                                    AND a.id_tahun_akademik='$_GET[tahun]' 
                                                      AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' ORDER BY a.hari DESC");

              } else {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where a.nip='$_SESSION[id]' 
                                                    AND b.kode_kurikulum='$kurikulum[kode_kurikulum]'
                                                      AND a.id_tahun_akademik LIKE '" . date('Y') . "%' ORDER BY a.hari DESC");
              }
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                $total = mysql_num_rows(mysql_query("SELECT * FROM rb_quiz_ujian where kodejdwl='$r[kodejdwl]'"));
                echo "<tr><td>$no</td>
                              <td>$r[namamatapelajaran]</td>
                              <td>$r[nama_kelas]</td>
                              <td>$r[nama_guru]</td>
                              <td>$r[hari]</td>
                              <td>$r[jam_mulai]</td>
                              <td>$r[jam_selesai]</td>
                              <td>$r[nama_ruangan]</td>
                              <td>$r[id_tahun_akademik]</td>
                              <td style='color:red'>$total Record</td>
                              <td><a class='btn btn-success btn-xs' title='List Soal Quiz' href='index.php?view=soal&act=listsoal&jdwl=$r[kodejdwl]&kode_kelas=$r[kode_kelas]&kd=$r[kode_pelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a></td>
                          </tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div> <!-- End of scroll x wrapper -->
      </div><!-- /.box-body -->
    </div>
  </div>


  <?php
} elseif ($_GET[act] == 'detailsiswa') {
  cek_session_siswa();
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET[kelas]) and isset($_GET[tahun])) {
            echo "Quiz dan Ujian Online";
          } else {
            echo "Quiz dan Ujian Online123 " . date('Y');
          } ?>
        </h3>
        <form style="margin-right:5px; margin-top:0px; display: flex; flex-wrap: wrap; justify-content: flex-end;"
          class="pull-right" action="" method="GET">
          <input type="hidden" name="view" value="soal">
          <input type="hidden" name="act" value="detailsiswa">
          <select name="tahun" style="padding:4px; font-size: 14px; width: auto;">
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET[tahun] == $k[id_tahun_akademik]) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style="margin-top:-4px; margin-left:5px; font-size: 14px;" class="btn btn-success btn-sm"
            value="Lihat">
        </form>
      </div><!-- /.box-header -->
      <div class="box-body">
        <style>
          @media (max-width: 767px) {
            .qz-mobile-wrap { border: 0 !important; overflow-x: visible !important; }
            .qz-mobile-cards,
            .qz-mobile-cards tbody,
            .qz-mobile-cards tr,
            .qz-mobile-cards td { display: block; width: 100%; }
            .qz-mobile-cards thead { display: none; }
            .qz-mobile-cards { border: 0 !important; background: transparent !important; }
            .qz-mobile-cards tbody tr.qz-row-main {
              background: #ffffff !important;
              border: 1px solid #dbe3ec !important;
              border-radius: 10px 10px 0 0;
              border-bottom: 0 !important;
              margin-top: 12px;
              padding: 10px 12px 6px;
              box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
            }
            .qz-mobile-cards tbody tr.qz-row-sub {
              background: #f8fafc !important;
              border: 1px solid #dbe3ec !important;
              border-top: 1px dashed #cbd5e1 !important;
              padding: 6px 12px;
              font-size: 12.5px;
              color: #475569;
            }
            .qz-mobile-cards tbody tr.qz-row-main:has(+ tr.qz-row-main),
            .qz-mobile-cards tbody tr.qz-row-main:last-child,
            .qz-mobile-cards tbody tr.qz-row-sub:has(+ tr.qz-row-main),
            .qz-mobile-cards tbody tr.qz-row-sub:last-child {
              border-radius: 0 0 10px 10px;
              margin-bottom: 10px;
            }
            .qz-mobile-cards tbody td {
              border: 0 !important;
              padding: 4px 0 !important;
              font-size: 13px;
              word-break: break-word;
            }
            .qz-mobile-cards tbody td:empty { display: none; }
            .qz-mobile-cards tbody td[data-label]::before {
              content: attr(data-label) ": ";
              font-weight: 700;
              color: #64748b;
              font-size: 11.5px;
            }
            .qz-mobile-cards tbody td.qz-cell-no {
              display: inline-block;
              width: auto;
              background: #e0f2fe;
              color: #0369a1;
              font-weight: 700;
              font-size: 11.5px;
              padding: 2px 8px !important;
              border-radius: 999px;
              margin-bottom: 4px;
            }
            .qz-mobile-cards tbody td.qz-cell-aksi .btn {
              display: block;
              width: 100%;
              padding: 8px 12px;
              font-size: 13px;
              font-weight: 600;
              border-radius: 6px;
              margin-top: 4px;
            }
          }
        </style>
        <div class="table-responsive qz-mobile-wrap">
          <table class="table table-bordered table-striped qz-mobile-cards" style="width:100%;">
            <thead>
              <tr>
                <th style="width:20px">No</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Guru</th>
                <th>Semester</th>
                <th>Total</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $per_page_ds = 10;
              $cur_page_ds = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
              if (isset($_GET[tahun])) {
                $base_where_ds = "WHERE a.kode_kelas='$_SESSION[kode_kelas]' AND a.id_tahun_akademik='$_GET[tahun]' AND b.kode_kurikulum='$kurikulum[kode_kurikulum]'";
              } else {
                $base_where_ds = "WHERE a.kode_kelas='$_SESSION[kode_kelas]' AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' AND a.id_tahun_akademik LIKE '" . date('Y') . "%'";
              }
              $q_cnt_ds = mysql_query("SELECT COUNT(*) AS jml FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran $base_where_ds");
              $r_cnt_ds = $q_cnt_ds ? mysql_fetch_assoc($q_cnt_ds) : array('jml' => 0);
              $total_rows_ds = (int)$r_cnt_ds['jml'];
              $total_pages_ds = max(1, (int)ceil($total_rows_ds / $per_page_ds));
              if ($cur_page_ds > $total_pages_ds) $cur_page_ds = $total_pages_ds;
              $offset_ds = ($cur_page_ds - 1) * $per_page_ds;

              $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, t.nama_tahun FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                              JOIN rb_tahun_akademik t ON a.id_tahun_akademik=t.id_tahun_akademik
                                                JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  $base_where_ds
                                                  ORDER BY a.hari DESC
                                                  LIMIT $offset_ds, $per_page_ds");
              $no = $offset_ds + 1;
              while ($r = mysql_fetch_array($tampil)) {
                $total = mysql_num_rows(mysql_query("SELECT * FROM rb_quiz_ujian where kodejdwl='$r[kodejdwl]'"));

                $jadwal_hari = mysql_query("SELECT * FROM rb_jadwal_hari_pelajaran a
                                                    JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                    WHERE kodejdwl='$r[kodejdwl]'");

                echo "<tr class='qz-row-main'><td class='qz-cell-no'>#$no</td>
                                  <td data-label='Mapel' style='font-weight:700; color:#0f172a;'>$r[namamatapelajaran]</td>
                                  <td data-label='Kelas'>$r[nama_kelas]</td>
                                  <td data-label='Guru'>$r[nama_guru]</td>
                                  <td data-label='Semester'>$r[nama_tahun]</td>
                                  <td data-label='Total Quiz' style='color:#dc2626; font-weight:600;'>$total Record</td>
                                  <td class='qz-cell-aksi'><a class='btn btn-success btn-xs' title='List QUiz dan Ujian' href='index.php?view=soal&act=listsoalsiswa&jdwl=$r[kodejdwl]&kode_kelas=$r[kode_kelas]&kd=$r[kode_pelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a></td>
                              </tr>";

                if ($jadwal_hari) {
                  while ($j = mysql_fetch_array($jadwal_hari)) {
                    echo "<tr class='qz-row-sub'><td style='display:none;'>#</td>
                        <td data-label='Hari'><b>$j[hari]</b></td>
                        <td>Mulai : $j[jam_mulai]</td>
                        <td>Selesai : $j[jam_selesai]</td>
                        <td>Ruangan : $j[nama_ruangan]</td>
                        <td></td>
                        <td></td>";
                    echo "</tr>";
                  }
                }

                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
        <?php if ($total_pages_ds > 1) {
          $base_pg_ds = "index.php?view=soal&act=detailsiswa" . (isset($_GET[tahun]) ? "&tahun=" . urlencode($_GET[tahun]) : "");
          $start_ds = $offset_ds + 1;
          $end_ds = min($offset_ds + $per_page_ds, $total_rows_ds);
          echo "<div style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-top:12px;'>";
          echo "<small class='text-muted'>Menampilkan <b>$start_ds–$end_ds</b> dari <b>$total_rows_ds</b> data (Halaman $cur_page_ds / $total_pages_ds)</small>";
          echo "<ul class='pagination pagination-sm' style='margin:0;'>";
          $prev_dis = ($cur_page_ds <= 1) ? " class='disabled'" : "";
          echo "<li$prev_dis><a href='" . ($cur_page_ds > 1 ? $base_pg_ds . "&page=" . ($cur_page_ds - 1) : "#") . "'>&laquo;</a></li>";
          for ($p = 1; $p <= $total_pages_ds; $p++) {
            $act_p = ($p == $cur_page_ds) ? " class='active'" : "";
            echo "<li$act_p><a href='$base_pg_ds&page=$p'>$p</a></li>";
          }
          $next_dis = ($cur_page_ds >= $total_pages_ds) ? " class='disabled'" : "";
          echo "<li$next_dis><a href='" . ($cur_page_ds < $total_pages_ds ? $base_pg_ds . "&page=" . ($cur_page_ds + 1) : "#") . "'>&raquo;</a></li>";
          echo "</ul></div>";
        } ?>
      </div><!-- /.box-body -->
    </div>
  </div>


  <?php
} elseif ($_GET[act] == 'listsoalsiswa') {
  // cek_session_siswa();
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[kode_kelas]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
  echo "<div class='col-md-12'>
  <div class='box box-info'>
      <div class='box-header with-border'>
          <h3 class='box-title'>Daftar Ujian dan Quiz Online</h3>";

  if ($_SESSION['level'] != 'siswa') {
    echo "<a class='pull-right btn btn-primary btn-sm' href='index.php?view=soal&act=tambah&jdwl=$_GET[jdwl]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]'>Tambahkan Data</a>";
  }

  echo "</div>
      <div class='box-body'>
          <div class='col-md-12'>
              <table class='table table-condensed table-hover'>
                  <tbody>
                      <input type='hidden' name='id' value='$s[kodekelas]'>
                      <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                      <tr><th scope='row'>Nama Kelas</th> <td>$d[nama_kelas]</td></tr>
                      <tr><th scope='row'>Mata Pelajaran</th> <td>$m[namamatapelajaran]</td></tr>
                  </tbody>
              </table>
          </div>
          <div class='col-md-12'>
              <table id='example1' class='table table-condensed table-bordered table-striped' style='overflow-x: auto; display: block;'>
                  <thead>
                      <tr>
                          <th style='width:40px'>No</th>
                          <th>Kategori</th>
                          <th>Keterangan</th>
                          <th>Batas Waktu</th>
                          <th style='width:120px'>Status</th>
                      </tr>
                  </thead>
                  <tbody>";

  $no = 1;
  $tampil = mysql_query("SELECT * FROM rb_quiz_ujian a 
                        JOIN rb_kategori_quiz_ujian b ON a.id_kategori_quiz_ujian=b.id_kategori_quiz_ujian 
                        WHERE a.kodejdwl='$_GET[jdwl]' 
                        ORDER BY a.id_quiz_ujian");

  while ($r = mysql_fetch_array($tampil)) {
    $id_quiz = $r['id_quiz_ujian'];

    // Ambil jumlah total soal essai dan objektif
    $total_essai = mysql_num_rows(mysql_query("SELECT id_pertanyaan_essai FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$id_quiz'"));
    $total_objektif = mysql_num_rows(mysql_query("SELECT id_pertanyaan_objektif FROM rb_pertanyaan_objektif WHERE id_quiz_ujian='$id_quiz'"));
    $total_soal = $total_essai + $total_objektif;

    // Hitung jumlah jawaban siswa
    $jawab_essai = mysql_num_rows(mysql_query("SELECT id_jawaban_essai FROM rb_jawaban_essai 
                                              WHERE nisn='$iden[nisn]' 
                                              AND id_pertanyaan_essai IN (SELECT id_pertanyaan_essai FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$id_quiz')"));
    $jawab_objektif = mysql_num_rows(mysql_query("SELECT id_jawaban_objektif FROM rb_jawaban_objektif 
                                                 WHERE nisn='$iden[nisn]' 
                                                 AND id_pertanyaan_objektif IN (SELECT id_pertanyaan_objektif FROM rb_pertanyaan_objektif WHERE id_quiz_ujian='$id_quiz')"));
    $jawab_total = $jawab_essai + $jawab_objektif;

    // Cek apakah sudah semua dijawab
    $sudahSelesai = ($total_soal > 0 && $jawab_total >= $total_soal);

    echo "<tr>
          <td>$no</td>
          <td style='color:red'>$r[kategori_quiz_ujian]</td>
          <td>$r[keterangan]</td>
          <td>$r[batas_waktu] WIB</td>";

    $sekarangwaktu = date("YmdHis");
    $bataswaktu3 = str_replace(['-', ':', ' '], '', $r['batas_waktu']);

    $selesai_pg = ($total_objektif > 0 && $jawab_objektif >= $total_objektif);
    $selesai_es = ($total_essai > 0 && $jawab_essai >= $total_essai);

    $is_cbt_blocked_sw = false;
    $nisn_sw_blk = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$_SESSION['id'])));
    $q_sw_blk = @mysql_query("SELECT is_blocked FROM rb_cbt_pelanggaran WHERE id_quiz='" . (int)$r['id_quiz_ujian'] . "' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_sw_blk' LIMIT 1");
    if ($q_sw_blk && ($r_swb = mysql_fetch_assoc($q_sw_blk)) && (int)$r_swb['is_blocked'] === 1) {
      $is_cbt_blocked_sw = true;
    }

    if ($is_cbt_blocked_sw) {
      echo "<td><button class='btn btn-danger btn-xs' style='width:120px;' disabled title='Hubungi guru untuk membuka blokir'><i class='fa fa-ban'></i> Terblokir</button></td>";
    } elseif ($sekarangwaktu > $bataswaktu3) {
      echo "<td><button class='btn btn-danger btn-xs' style='width:120px;' disabled><span class='glyphicon glyphicon-time'></span> Waktu Habis</button></td>";
    } elseif ($sudahSelesai) {
      echo "<td><button class='btn btn-success btn-xs' style='width:120px;' disabled><span class='glyphicon glyphicon-ok'></span> Sudah Mengerjakan</button></td>";
    } elseif ($total_objektif > 0 && $total_essai > 0) {
      echo "<td style='display:flex; flex-direction:column; gap:4px;'>";
      if ($selesai_pg) {
        echo "<button class='btn btn-success btn-xs' disabled><span class='glyphicon glyphicon-ok'></span> PG Selesai</button>";
      } else {
        echo "<a class='btn btn-primary btn-xs' href='cbt_ujian.php?jdwl=$_GET[jdwl]&idsoal=$r[id_quiz_ujian]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&mode=pg'><span class='glyphicon glyphicon-pencil'></span> Jawab PG ($total_objektif)</a>";
      }
      if ($selesai_es) {
        echo "<button class='btn btn-success btn-xs' disabled><span class='glyphicon glyphicon-ok'></span> Essay Selesai</button>";
      } else {
        echo "<a class='btn btn-warning btn-xs' href='cbt_ujian.php?jdwl=$_GET[jdwl]&idsoal=$r[id_quiz_ujian]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&mode=essai'><span class='glyphicon glyphicon-edit'></span> Jawab Essay ($total_essai)</a>";
      }
      echo "</td>";
    } elseif ($total_essai > 0 && $total_objektif == 0) {
      echo "<td><a class='btn btn-warning btn-xs' style='width:120px;' 
              href='cbt_ujian.php?jdwl=$_GET[jdwl]&idsoal=$r[id_quiz_ujian]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&mode=essai'>
              <span class='glyphicon glyphicon-edit'></span> Jawab Essay</a></td>";
    } else {
      echo "<td><a class='btn btn-primary btn-xs' style='width:120px;' 
              href='cbt_ujian.php?jdwl=$_GET[jdwl]&idsoal=$r[id_quiz_ujian]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&mode=pg'>
              <span class='glyphicon glyphicon-pencil'></span> Jawab Soal</a></td>";
    }

    echo "</tr>";
    $no++;
  }

  echo "</tbody>
      </table>
    </div>
  </div>
</div>";


} elseif ($_GET[act] == 'jawabsemuasoal') {
  cek_session_siswa();
  $jml = mysql_fetch_array(mysql_query("SELECT count(*) as jmlp FROM `rb_pertanyaan_objektif` where id_quiz_ujian='$_GET[idsoal]'"));
  if (isset($_POST['simpanobjektif'])) {
    $n = $jml[jmlp];
    for ($i = 0; $i <= $n; $i++) {
      if (isset($_POST['a' . $i])) {
        $jawab = $_POST['a' . $i];
        $pertanyaan = $_POST['b' . $i];
        $cek = mysql_fetch_array(mysql_query("SELECT count(*) as tot FROM rb_jawaban_objektif where nisn='$iden[nisn]' AND id_pertanyaan_objektif='$pertanyaan'"));
        // var_dump($cek);
        // exit;
        if ($cek[tot] > 0) {
          if (!isset($alertShown)) {
            echo "<script>alert('Jawaban sudah ada')</script>";
            $alertShown = true; // Set flag untuk memastikan alert hanya muncul sekali
          }
        } else {
          $waktuobjektif = date("Y-m-d H:i:s");
          mysql_query("INSERT INTO rb_jawaban_objektif (nisn, id_pertanyaan_objektif, jawaban, waktu_objektif) VALUES('$iden[nisn]','$pertanyaan','$jawab','$waktuobjektif')");
        }
      }
    }
    echo "<script>document.location='index.php?view=soal&act=jawabsemuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]';</script>";
  }

  $so = mysql_fetch_array(mysql_query("SELECT * FROM rb_quiz_ujian a 
                        JOIN rb_kategori_quiz_ujian b ON a.id_kategori_quiz_ujian=b.id_kategori_quiz_ujian 
                          JOIN rb_jadwal_pelajaran c ON a.kodejdwl=c.kodejdwl 
                            JOIN rb_kelas d ON c.kode_kelas=d.kode_kelas where a.id_quiz_ujian='$_GET[idsoal]'"));


  // --- cek jumlah soal essai dan objektif terlebih dulu
  $essai_q = mysql_query("SELECT * FROM `rb_pertanyaan_essai` WHERE id_quiz_ujian='$_GET[idsoal]'");
  $objektif_q = mysql_query("SELECT * FROM `rb_pertanyaan_objektif` WHERE id_quiz_ujian='$_GET[idsoal]'");

  $essai_count = mysql_num_rows($essai_q);
  $objektif_count = mysql_num_rows($objektif_q);

  // jika keduanya kosong, tampilkan alert dan kembali ke halaman sebelumnya
  if ($essai_count == 0 && $objektif_count == 0) {
    echo "<script>
            alert('Soal Belum Ada');
            window.history.back();
          </script>";
    exit;
  }

  // --- lanjutkan ke tampilan (gunakan resource query yang sudah ada)
  echo "<div class='col-xs-12'>  
              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Jawab Soal Essai '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                    <br><small>$so[nama_kelas] - $so[keterangan]</small></h3>
                </div>
                <div class='box-body'>
                  <table class='table table-condensed table-bordered table-striped'>
                        <tr bgcolor=#cecece>
                          <th style='width:40px'>No</th>
                          <th>Pertanyaan Essai</th>
                          <th>Point</th>
                        </tr>";

  // gunakan $essai_q sebagai sumber data essai
  $no = 1;
  while ($k = mysql_fetch_array($essai_q)) {
    $je = mysql_fetch_array(mysql_query("SELECT * FROM rb_jawaban_essai where id_pertanyaan_essai='$k[id_pertanyaan_essai]' AND nisn='$iden[nisn]'"));
    echo "<tr>
            <td>$no</td>
            <td>$k[pertanyaan_essai] <br>
                <b>Jabawan</b> : <pre>$je[jawaban_essai]</pre></td>
            <td style='width:70px'><a  class='btn btn-success btn-xs' href='index.php?view=soal&act=jawabsoalessai&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]&idp=$k[id_pertanyaan_essai]'><span class='glyphicon glyphicon-pencil'></span> Jawab</a></td>
          </tr>";
    $no++;
  }

  echo "</table>
                </div>
              </div>

              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Soal Objektif '<span class='text-info'>$so[kategori_quiz_ujian]</span>' 
                  <br><small>$so[nama_kelas] - $so[keterangan]</small></h3>
                </div>
                <div class='box-body'>
                <form action='' method='POST'>
                  <table class='table table-condensed table-bordered'>
                    <tr>
                      <th style='width:40px'>No</th>
                      <th>Pertanyaan Objektif</th>
                    </tr>";

  // gunakan $objektif_q sebagai sumber data objektif
  $noo = 1;
  while ($ko = mysql_fetch_array($objektif_q)) {

    $ce = mysql_fetch_array(mysql_query("SELECT * FROM rb_jawaban_objektif where id_pertanyaan_objektif='$ko[id_pertanyaan_objektif]' AND nisn='$iden[nisn]'"));
    echo "<tr>
            <td>$noo</td>
            <td>$ko[pertanyaan_objektif] <br>
                <input type='hidden' value='$ko[id_pertanyaan_objektif]' name='b" . $noo . "'>";
    if ($ce[jawaban] == 'a') {
      if (trim($ko[jawab_a]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='a' checked> a. $ko[jawab_a] <br>";
      }
    } else {
      if (trim($ko[jawab_a]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='a'> a. $ko[jawab_a] <br>";
      }
    }

    if ($ce[jawaban] == 'b') {
      if (trim($ko[jawab_b]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='b' checked> b. $ko[jawab_b] <br>";
      }
    } else {
      if (trim($ko[jawab_b]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='b'> b. $ko[jawab_b] <br>";
      }
    }

    if ($ce[jawaban] == 'c') {
      if (trim($ko[jawab_c]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='c' checked> c. $ko[jawab_c] <br>";
      }
    } else {
      if (trim($ko[jawab_c]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='c'> c. $ko[jawab_c] <br>";
      }
    }

    if ($ce[jawaban] == 'd') {
      if (trim($ko[jawab_d]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='d' checked> d. $ko[jawab_d] <br>";
      }
    } else {
      if (trim($ko[jawab_d]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='d'> d. $ko[jawab_d] <br>";
      }
    }

    if ($ce[jawaban] == 'e') {
      if (trim($ko[jawab_e]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='e' checked> e. $ko[jawab_e]";
      }
    } else {
      if (trim($ko[jawab_e]) != '') {
        echo "<input type='radio' name='a" . $noo . "' value='e'> e. $ko[jawab_e]";
      }
    }
    echo "</td>
          </tr>";
    $noo++;
  }

  echo "</table>
      <div class='box-footer'>
            <button type='submit' name='simpanobjektif' class='btn btn-info btn-sm pull-right'>Simpan Jawaban</button>
      </div>
      </form>
        </div>
      </div>
    </div>";



  // ===========================
  // SCRIPT MONITORING (tanpa log ke server)
  // ===========================

  // pastikan cek session/variabel $iden sudah dilakukan sebelum bagian ini
  $nisn_js = isset($iden['nisn']) ? json_encode($iden['nisn']) : 'null';
  $returnUrl = "index.php?view=soal&act=listsoalsiswa&jdwl=" . $_GET['jdwl'] . "&kode_kelas=" . $_GET['kode_kelas'] . "&kd=" . $_GET['kd'];
  $return_js = json_encode($returnUrl);

  // === OUTPUT HTML + JS TERINTEGRASI ===
  echo <<<HTML
</table>
  <div class='box-footer'>
        <button type='submit' name='simpanobjektif' class='btn btn-info btn-sm pull-right'>Simpan Jawaban</button>
  </div>
  </form>
    </div>
  </div>
</div>

<script>
(function(){
  const nisn = {$nisn_js};
  const returnUrl = {$return_js};
  const submitSelector = "button[name='simpanobjektif']";
  const form = document.querySelector("form") || null;
  const submitBtn = document.querySelector(submitSelector);
  let examStarted = false; // 🔹 status ujian dimulai

  function ajaxSubmitAndRedirect() {
    if (!form) {
      try { location.href = returnUrl; } catch (e) {}
      return;
    }
    try {
      const action = form.getAttribute('action') || window.location.href;
      const method = (form.getAttribute('method') || 'POST').toUpperCase();
      const fd = new FormData(form);
      if (submitBtn && submitBtn.name) fd.append(submitBtn.name, submitBtn.value || '');
      fetch(action, {
        method, body: fd, credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(() => { location.href = returnUrl; })
        .catch(() => setTimeout(() => { location.href = returnUrl; }, 600));
    } catch (e) {
      try { form.submit(); } catch (err) {}
      setTimeout(() => { location.href = returnUrl; }, 700);
    }
  }

  function lockdown(reason) {
    if (!examStarted) return; // 🔹 abaikan jika belum mulai
    try {
      document.body.style.pointerEvents = 'none';
      const overlay = document.createElement('div');
      overlay.id = '__lockOverlay';
      Object.assign(overlay.style, {
        position: 'fixed', inset: 0, background: 'rgba(0,0,0,0.85)',
        color: '#fff', zIndex: 999999, display: 'flex',
        alignItems: 'center', justifyContent: 'center',
        fontSize: '20px', textAlign: 'center', padding: '1rem'
      });
      overlay.innerHTML = `<div><h2>Ujian dihentikan</h2><p>\${reason || 'Perilaku tidak diizinkan terdeteksi'}</p><p>Jawaban sedang disimpan...</p></div>`;
      document.documentElement.appendChild(overlay);
    } catch (e) {}
    ajaxSubmitAndRedirect();
  }

  // === Semua event hanya aktif setelah ujian dimulai ===
  function enableLockdownEvents() {
    // Override window.open
    try { window.open = () => { lockdown('Mencoba membuka jendela baru'); return null; }; } catch (e) {}

    // Link intercept
    document.addEventListener('click', e => {
      if (!examStarted) return;
      const a = e.target.closest && e.target.closest('a');
      if (!a) return;
      const tgt = a.getAttribute('target') || '';
      if (tgt && tgt.toLowerCase() !== '_self') { e.preventDefault(); lockdown('Membuka link di tab baru'); return; }
      const href = a.href || '';
      if (href && (href.startsWith('http://') || href.startsWith('https://')) && new URL(href, location.href).origin !== location.origin) {
        e.preventDefault(); lockdown('Membuka link eksternal');
      }
    }, true);

    // Context menu & clipboard
    ['contextmenu','copy','cut','paste','selectstart','dragstart'].forEach(ev => {
      document.addEventListener(ev, e => { e.preventDefault(); lockdown(ev); }, true);
    });

    // Keyboard
    window.addEventListener('keydown', e => {
      if (!examStarted) return;
      const key = e.key;
      const ctrl = e.ctrlKey || e.metaKey;
      if (ctrl && /[twnr]/i.test(key)) { e.preventDefault(); lockdown('Shortcut tab/jendela'); }
      if ((key === 'F11' || key === 'F12') || (ctrl && e.shiftKey && /[IJCj]/.test(key))) { e.preventDefault(); lockdown('DevTools'); }
      if (ctrl && key.toLowerCase() === 'r') { e.preventDefault(); lockdown('Refresh'); }
    }, true);

    // Tab/blur
    document.addEventListener('visibilitychange', () => {
      if (examStarted && document.visibilityState !== 'visible') lockdown('Berpindah tab/minimize');
    });
    window.addEventListener('blur', () => { if (examStarted) lockdown('Keluar dari jendela'); });

    // Devtools detection
    const devCheck = setInterval(() => {
      if (!examStarted) return;
      if (Math.abs(window.outerWidth - window.innerWidth) > 160 || Math.abs(window.outerHeight - window.innerHeight) > 160) {
        clearInterval(devCheck);
        lockdown('Membuka developer tools');
      }
    }, 700);

    // Fokus enforcement
    setInterval(() => { if (examStarted) window.focus(); }, 800);
  }

  // Fullscreen
  function requestFullscreenOnly() {
    const el = document.documentElement;
    const reqFS = el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen;
    if (reqFS) try { reqFS.call(el); } catch (e) {}
  }

  // Overlay mulai ujian
  function showStart() {
    const ov = document.createElement('div');
    ov.id = '__startExam';
    Object.assign(ov.style, {
      position: 'fixed', inset: 0, background: 'rgba(0,0,0,0.8)',
      color: '#fff', zIndex: 99999, display: 'flex', alignItems: 'center',
      justifyContent: 'center', textAlign: 'center', padding: '2rem'
    });
    ov.innerHTML = `
      <div style="max-width:720px">
        <h2>Mulai Ujian</h2>
        <p>Setelah Anda menekan "Mulai Ujian", layar akan dikunci. Jika Anda berpindah tab, ujian otomatis dihentikan dan jawaban disimpan.</p>
        <div style="margin-top:16px">
          <button id="startExamBtn" class="btn btn-primary" style="padding:.6rem 1rem;margin-right:8px">Mulai Ujian</button>
          <button id="backExamBtn" class="btn btn-warning" style="padding:.6rem 1rem">Kembali</button>
        </div>
      </div>`;
    document.documentElement.appendChild(ov);

    // tombol MULAI
    document.getElementById('startExamBtn').addEventListener('click', () => {
      examStarted = true; // 🔹 aktifkan proteksi
      try { ov.remove(); } catch (e) {}
      requestFullscreenOnly();
      enableLockdownEvents(); // 🔹 baru aktifkan semua event
      setTimeout(() => { try { window.focus(); } catch (e) {} }, 200);
    });

    // tombol KEMBALI
    document.getElementById('backExamBtn').addEventListener('click', () => {
      try { location.href = returnUrl; } catch (e) { history.back(); }
    });
  }

  // Submit ujian
  if (form && submitBtn) {
    submitBtn.addEventListener('click', ev => {
      ev.preventDefault();
      const confirmEnd = confirm('Apakah Anda yakin ingin menyelesaikan ujian ini?');
      if (confirmEnd) ajaxSubmitAndRedirect();
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', showStart);
  else showStart();
})();
</script>
HTML;





  // === SELANJUTNYA: kode PHP yang tadi kamu punya tetap dilanjutkan di sini ===
// contoh: kondisi act == 'jawabsemuasoal' dan seterusnya
// (jika bagian setelah ini sudah ada dalam file mu, tidak perlu mengganti; pastikan tidak duplikat)


  // =====================================================================

} elseif ($_GET[act] == 'jawabsoalessai') {
  cek_session_siswa();
  if (isset($_POST[simpan])) {
    $cek = mysql_fetch_array(mysql_query("SELECT count(*) as total FROM rb_jawaban_essai where nisn='$iden[nisn]' AND id_pertanyaan_essai='$_GET[idp]'"));
    if ($cek[total] >= 1) {
      mysql_query("UPDATE rb_jawaban_essai SET jawaban_essai = '$_POST[a]' where nisn='$iden[nisn]' AND id_pertanyaan_essai='$_GET[idp]'");
    } else {
      $waktujawab = date("Y-m-d H:i:s");
      mysql_query("INSERT INTO rb_jawaban_essai VALUES(NULL,'$iden[nisn]','$_GET[idp]','$_POST[a]','$waktujawab')");
    }
    echo "<script>document.location='index.php?view=soal&act=jawabsemuasoal&jdwl=$_GET[jdwl]&idsoal=$_GET[idsoal]&kode_kelas=$_GET[kode_kelas]&kd=$_GET[kd]';</script>";
  }

  $n = mysql_fetch_array(mysql_query("SELECT * FROM rb_jawaban_essai where nisn='$iden[nisn]' AND id_pertanyaan_essai='$_GET[idp]'"));
  echo "<form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
            <div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Jawab Soal Essai</h3>
                </div>
              <div class='box-body'>
              
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width=120px scope='row'>Jawaban</th>           <td><textarea rows='4' class='form-control' name='a'>$n[jawaban_essai]</textarea></td></tr>
                  </tbody>
                  </table>
              </div>

              <div class='box-footer'>
                    <button type='submit' name='simpan' class='btn btn-info'>Submit</button>
                    <a href='index.php?view=guru'><button class='btn btn-default pull-right'>Cancel</button></a>
              </div>
            </div>
          </form>";
}


?>

<script>
  $('.btn-primary').click(function () {
    var no = $(this).attr('id').split('_')[1]; // Ambil nomor dari ID tombol
    var id = $('#id_pertanyaan_' + no).val();
    var soal = $('#soal_' + no).val();
    var jawab_a = $('#jawab_a_' + no).val();
    var jawab_b = $('#jawab_b_' + no).val();
    var jawab_c = $('#jawab_c_' + no).val();
    var jawab_d = $('#jawab_d_' + no).val();
    var jawab_e = $('#jawab_e_' + no).val();
    var kunci = $('#kunci_' + no).val();

    // Kirim data ke PHP dengan AJAX
    $.ajax({
      url: '', // Path file PHP
      type: 'POST',
      data: {
        id: id,
        soal: soal,
        jawab_a: jawab_a,
        jawab_b: jawab_b,
        jawab_c: jawab_c,
        jawab_d: jawab_d,
        jawab_e: jawab_e,
        kunci: kunci
      },
      success: function (response) {
        window.location.reload();
      },
      error: function (xhr, status, error) {
        console.error('AJAX error:', error);
      }
    });
  });

</script>

<!-- letakkan sebelum </body> -->
<!-- <script>
  (function () {
    const returnUrl = "index.php?view=soal&act=listsoalsiswa&jdwl=<?= $_GET['jdwl'] ?>&kode_kelas=<?= $_GET['kode_kelas'] ?>&kd=<?= $_GET['kd'] ?>";
    const submitSelector = "button[name='simpanobjektif']";
    const form = document.querySelector("form") || null;
    const submitBtn = document.querySelector(submitSelector);

    function doSubmitAndRedirect() {
      try { if (submitBtn) submitBtn.click(); else if (form) form.submit(); } catch (e) { }
      setTimeout(() => location.href = returnUrl, 1000);
    }

    function lockdown(reason) {
      try {
        document.body.style.pointerEvents = 'none';
        const overlay = document.createElement('div');
        overlay.id = '__lockOverlay';
        Object.assign(overlay.style, {
          position: 'fixed', inset: 0, background: 'rgba(0,0,0,0.9)',
          color: '#fff', zIndex: 999999, display: 'flex', alignItems: 'center', justifyContent: 'center',
          fontSize: '20px', textAlign: 'center', padding: '1rem'
        });
        overlay.innerHTML = `<div><h2>Ujian dihentikan</h2><p>${reason || 'Perilaku tidak diizinkan terdeteksi'}</p><p>Jawaban sedang disimpan...</p></div>`;
        document.documentElement.appendChild(overlay);
      } catch (e) { }
      doSubmitAndRedirect();
    }

    // Override window.open
    try { window.open = () => { lockdown('Mencoba membuka jendela baru'); return null; }; } catch (e) { }

    // Intercept link clicks (target blank / external)
    document.addEventListener('click', e => {
      try {
        const a = e.target.closest && e.target.closest('a');
        if (!a) return;
        const tgt = a.getAttribute('target') || '';
        if (tgt && tgt.toLowerCase() !== '_self') { e.preventDefault(); lockdown('Mencoba membuka link di tab baru'); return; }
        const href = a.href || '';
        if (href && (href.startsWith('http://') || href.startsWith('https://')) && new URL(href, location.href).origin !== location.origin) {
          e.preventDefault(); lockdown('Mencoba membuka link eksternal');
        }
      } catch (e) { }
    }, true);

    // Block context menu, copy/paste, selection, drag
    document.addEventListener('contextmenu', e => { e.preventDefault(); lockdown('Klik kanan'); }, true);
    ['copy', 'cut', 'paste', 'selectstart', 'dragstart'].forEach(ev => document.addEventListener(ev, e => { e.preventDefault(); lockdown(ev); }, true));

    // Key handling: blok banyak shortcut
    window.addEventListener('keydown', e => {
      const key = e.key;
      const ctrl = e.ctrlKey || e.metaKey;
      if (ctrl && /[twnr]/i.test(key)) { e.preventDefault(); e.stopPropagation(); lockdown('Shortcut tab/jendela'); }
      if ((key === 'F11' || key === 'F12') || (ctrl && e.shiftKey && /[IJCj]/.test(key))) { e.preventDefault(); e.stopPropagation(); lockdown('Tombol fungsi / devtools'); }
      if (ctrl && key.toLowerCase() === 'r') { e.preventDefault(); e.stopPropagation(); lockdown('Refresh'); }
    }, true);

    // visibilitychange & blur -> langsung lockdown
    document.addEventListener('visibilitychange', () => { if (document.visibilityState !== 'visible') lockdown('Berpindah tab/minimize'); });
    window.addEventListener('blur', () => { lockdown('Keluar dari jendela'); });

    // beforeunload -> submit
    window.addEventListener('beforeunload', e => {
      try { doSubmitAndRedirect(); } catch (e) { }
      // optional: show browser dialog (beberapa browser ignore)
      const msg = 'Anda akan meninggalkan halaman ujian. Jawaban akan disimpan.';
      (e || window.event).returnValue = msg;
      return msg;
    });

    // Heuristik devtools: cek perbedaan outer/inner
    const devCheck = setInterval(() => {
      try {
        if (Math.abs(window.outerWidth - window.innerWidth) > 160 || Math.abs(window.outerHeight - window.innerHeight) > 160) {
          clearInterval(devCheck);
          lockdown('Membuka developer tools (heuristik)');
        }
      } catch (e) { }
    }, 700);

    // Fokus enforcement: coba refocus berkala
    const focusInterval = setInterval(() => { try { window.focus(); } catch (e) { } }, 800);

    // Fullscreen + Pointer Lock request (but must be user gesture)
    function requestFullAndPointer() {
      const el = document.documentElement;
      const reqFS = el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen;
      if (reqFS) try { reqFS.call(el); } catch (e) { }
      // pointer lock on body
      const reqPL = document.body.requestPointerLock || document.body.mozRequestPointerLock || document.body.webkitRequestPointerLock;
      if (reqPL) try { reqPL.call(document.body); } catch (e) { }
    }

    // Overlay start: harus klik untuk memulai
    function showStart() {
      const ov = document.createElement('div');
      ov.id = '__startExam';
      Object.assign(ov.style, { position: 'fixed', inset: 0, background: 'rgba(0,0,0,0.8)', color: '#fff', zIndex: 99999, display: 'flex', alignItems: 'center', justifyContent: 'center', textAlign: 'center', padding: '2rem' });
      ov.innerHTML = `
      <div style="max-width:720px">
        <h2>Mulai Ujian</h2>
        <p>Halaman ini akan meminta layar penuh dan memblokir berpindah tab / membuka jendela baru. Jika anda mencoba pindah, ujian akan dihentikan dan jawaban disimpan.</p>
        <div style="margin-top:16px">
          <button id="startExamBtn" style="padding:.6rem 1rem;margin-right:8px">Mulai Ujian</button>
          <button id="backExamBtn" style="padding:.6rem 1rem">Kembali</button>
        </div>
      </div>`;
      document.documentElement.appendChild(ov);
      document.getElementById('startExamBtn').addEventListener('click', () => {
        try { document.getElementById('__startExam').remove(); } catch (e) { }
        requestFullAndPointer(); // minta fullscreen & pointer lock
        setTimeout(() => { try { window.focus(); } catch (e) { } }, 200);
      });
      document.getElementById('backExamBtn').addEventListener('click', () => history.back());
    }

    // Start overlay saat DOM ready
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', showStart);
    else showStart();

  })();
</script> -->