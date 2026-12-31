<?php
if ($_GET[act] == '') {
  cek_session_admin();
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title"><?php if (isset($_GET[kelas]) and isset($_GET[tahun])) {
          echo "Jadwal Pelajaran";
        } else {
          echo "Jadwal Pelajaran Pada Tahun " . date('Y');
        } ?></h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='bahantugas'>
          <select name='tahun' style='padding:4px'>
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
          <select name='kelas' style='padding:4px'>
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
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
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
                $total = mysql_num_rows(mysql_query("SELECT * FROM rb_elearning where kodejdwl='$r[kodejdwl]'"));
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
                                        <a class='btn btn-success btn-xs' title='List Bahan dan Tugas' href='index.php?view=bahantugas&act=listbahantugas&jdwl=$r[kodejdwl]&kd=$r[kode_pelajaran]&id=$r[kode_kelas]'><span class='glyphicon glyphicon-th'></span> List Bahan dan Tugas</a>
                                      </center></td>";
                echo "</tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div><!-- /.table-responsive -->
      </div><!-- /.box-body -->
      <?php
      if ($_GET[kelas] == '' and $_GET[tahun] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>
  <?php
} elseif ($_GET[act] == 'listbahantugas') {
  cek_session_guru();
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
  $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='$_GET[jdwl]' AND tanggal='$_GET[tgl]' AND jam_ke='$_GET[jam]'"));

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>List Upload Bahan dan Tugas</b></h3>";
  if ($_SESSION['level'] == 'guru') {
    echo "<a style='margin-left:4px' class='btn btn-danger btn-sm pull-right' href='javascript:history.back()'>Kembali</a>";
  } elseif ($_SESSION['level'] == 'siswa') {
    echo "<a style='margin-left:4px' class='btn btn-danger btn-sm pull-right' href='index.php?view=bahantugas&act=listbahantugassiswa'>Kembali</a>";
  } else {
    echo "<a style='margin-left:4px' class='btn btn-danger btn-sm pull-right' href='index.php?view=bahantugas'>Kembali</a>";
  }

  if ($_SESSION['level'] == 'guru' or $_SESSION['level'] == 'superuser') {
    echo "<a class='pull-right btn btn-primary btn-sm' href='index.php?view=bahantugas&act=tambah&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]'>Tambahkan Data</a>";
  }
  echo "</div>
              <div class='box-body'>

              <div class='col-md-12'>
              <table class='table table-condensed table-hover'>
                  <tbody>
                    <input type='hidden' name='id' value='$s[kodekelas]'>123
                    <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                    <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                    <tr><th scope='row'>Mata Pelajaran</th>           <td>$m[namamatapelajaran]</td></tr>
                    <tr>
                        <th scope='row'>Tujuan Pembelajaran</th>
                        <td>$j[tujuan_pembelajaran]</td>
                    </tr>
                    <tr>
                        <th scope='row'>Materi</th>
                        <td>$j[materi]</td>
                    </tr>
                  </tbody>
              </table>
              </div>

              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
              <input type='hidden' name='kelas' value='$_GET[id]'>
              <input type='hidden' name='pelajaran' value='$_GET[kd]'>
                <div class='col-md-12'>
                  <div class='table-responsive'>
                    <table id='example1' class='table table-condensed table-bordered table-striped'>
                      <thead>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>Nama Tugas</th>
                        <th>Kategori</th>
                        <th>Waktu Mulai</th>
                        <th>Batas Waktu</th>
                        <th>Status</th>";
  if ($_SESSION['level'] != 'kepala') {
    echo "<th>Action</th>";
  }
  echo "</tr>
                    </thead>
                    <tbody>";


  $no = 1;

  // Periksa level user
  if ($_SESSION['level'] == 'siswa') {
    $tampil = mysql_query("SELECT * FROM rb_elearning a 
                            LEFT JOIN rb_kategori_elearning b ON a.id_kategori_elearning=b.id_kategori_elearning 
                            WHERE kodejdwl='$_GET[jdwl]' AND a.status='active' 
                            ORDER BY a.id_elearning");
  } else {
    // Tampilkan semua tugas untuk user selain siswa
    $tampil = mysql_query("SELECT * FROM rb_elearning a 
                              LEFT JOIN rb_kategori_elearning b ON a.id_kategori_elearning=b.id_kategori_elearning 
                              WHERE kodejdwl='$_GET[jdwl]'
                              ORDER BY a.id_elearning");
  }

  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
            <td>$no</td>
            <td style='color:red'>$r[nama_file]</td>
            <td>$r[nama_kategori_elearning]</td>
            <td>$r[tanggal_tugas] WIB</td>
            <td>$r[tanggal_selesai] WIB</td>
            <td>$r[status]</td>";

    // Cek level superuser
    if (true) {
      echo "<td>";

      if ($r['id_kategori_elearning'] == '1') {
        if (empty($r['file_upload'])) {
          echo "<span class='label label-default' style='margin-right:5px;'>Tidak ada file</span>";
        } else {
          echo "<a style='margin-right:5px; width:106px' class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download </a>";
        }
      } else {
        echo "<a style='margin-right:5px; width:106px' class='btn btn-success btn-xs' title='Jawaban Bahan dan Tugas' href='index.php?view=bahantugas&act=kirimjawaban&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$r[id_elearning]'><span class='glyphicon glyphicon-upload'></span> Jawaban </a>";
      }

      // UNTUK MENAMPILKAN ACTION DAPUS DAN EDIT KECUALI ROLE SISWA
      if ($_SESSION['level'] != 'siswa') {
        echo "<a class='btn btn-success btn-xs' title='Edit Bahan dan Tugas' href='index.php?view=bahantugas&act=edit&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&edit=$r[id_elearning]'><span class='glyphicon glyphicon-edit'></span></a>
              <a class='btn btn-danger btn-xs' title='Delete Bahan dan Tugas' href='index.php?view=bahantugas&act=listbahantugas&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&hapus=$r[id_elearning]' onclick=\"return confirm('Apa anda yakin untuk hapus Data ini?')\"><span class='glyphicon glyphicon-trash'></span></a>
              </td></tr>";
      }
    } elseif ($_SESSION['level'] == 'guru') {
      if ($r['id_kategori_elearning'] == '1') {
        echo "<td><a style='width:185px' class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download File</a>";
      } else {
        echo "<td><a class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download</a>
        <a class='btn btn-success btn-xs' title='Kirim Bahan dan Tugas' href='index.php?view=bahantugas&act=jawaban&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$r[id_elearning]'><span class='glyphicon glyphicon-upload'></span> Jawaban Tugas</a>";
      }
      echo "<a style='margin-left:3px' class='btn btn-warning btn-xs' title='Edit $r[nama_kategori_elearning]' href='index.php?view=bahantugas&act=edit&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd'] . "&edit=$r[id_elearning]'><span class='glyphicon glyphicon-edit'></span></a>
                                        <a class='btn btn-danger btn-xs' title='Delete $r[nama_kategori_elearning]' href='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd'] . "&hapus=$r[id_elearning]' onclick=\"return confirm('Apa anda yakin untuk hapus Data ini?')\"><span class='glyphicon glyphicon-remove'></span></a></td></tr>";
    } elseif ($_SESSION['level'] == '') {
      echo "<td><a class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download</a>
      <a class='btn btn-success btn-xs' title='Kirim Bahan dan Tugas' href='index.php?view=bahantugas&act=kirim&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]'><span class='glyphicon glyphicon-upload'></span> Kirim</a>";
    }
    $no++;
  }

  if (isset($_GET['hapus'])) {
    // Ambil nama file dari database
    $query = mysql_query("SELECT file_upload FROM rb_elearning WHERE id_elearning='$_GET[hapus]'");
    $data = mysql_fetch_assoc($query);

    if ($data && !empty($data['file_upload'])) {
      $filepath = 'files/' . $data['file_upload'];
      if (file_exists($filepath)) {
        unlink($filepath); // hapus file dari folder
      }
    }

    // Hapus data dari database
    mysql_query("DELETE FROM rb_elearning WHERE id_elearning='$_GET[hapus]'")
      or die('Gagal hapus data: ' . mysql_error());

    // Redirect kembali ke halaman list
    echo "<script>
        document.location='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd'] . "';
    </script>";
  }



  echo "</tbody>
                  </table>
                </div>
              </div>
              </form>
            </div>";

} elseif ($_GET[act] == 'bahantugassiswa') {
  cek_session_siswa();
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>List Tugas</b></h3>";
  echo "</div>
              <div class='box-body'>

              <div class='col-md-12'>
              <table class='table table-condensed table-hover'>
                  <tbody>
                    <input type='hidden' name='id' value='$s[kodekelas]'>
                    <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                    <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                    <tr><th scope='row'>Mata Pelajaran</th>           <td>$m[namamatapelajaran]</td></tr>
                  </tbody>
              </table>
              </div>

              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
              <input type='hidden' name='kelas' value='$_GET[id]'>
              <input type='hidden' name='pelajaran' value='$_GET[kd]'>
                <div class='col-md-12'>
                  <div class='table-responsive'>
                    <table id='example1' class='table table-condensed table-bordered table-striped'>
                      <thead>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>Nama Tugas</th>
                        <th>Kategori</th>
                        <th>Waktu Mulai</th>
                        <th>Batas Waktu</th>
                        <th>Status</th>
                        <center><th>Action</th></center>";
  echo "</tr>
                    </thead>
                    <tbody>";


  $no = 1;


  $tampil = mysql_query("SELECT * FROM rb_elearning a 
                           JOIN rb_kategori_elearning b ON a.id_kategori_elearning=b.id_kategori_elearning 
                           WHERE kodejdwl='$_GET[jdwl]' AND a.status='active' 
                           ORDER BY a.id_elearning");

  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
            <td>$no</td>
            <td style='color:red'>$r[nama_file]</td>
            <td>$r[nama_kategori_elearning]</td>
            <td>$r[tanggal_tugas] WIB</td>
            <td>$r[tanggal_selesai] WIB</td>
            <td>$r[status]</td>";
    if (empty($r['file_upload'])) {
      if ($r['id_kategori_elearning'] == '1') {
        echo "<td><span class='label label-default'>Tidak ada file</span></td>";
      } else {
        echo "<td>
                <span class='label label-default' style='margin-right: 5px;'>Tidak ada lampiran</span>
                <a class='btn btn-success btn-xs' title='Kirim Bahan dan Tugas' href='index.php?view=bahantugas&act=kirim&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$r[id_elearning]'><span class='glyphicon glyphicon-upload'></span> Kirim Tugas</a>
              </td>";
      }
    } else {
      if ($r['id_kategori_elearning'] == '1') {
        echo "<td><a style='width:185px' class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download File</a></td>";
      } else {
        echo "<td>
                <a class='btn btn-warning btn-xs' title='Download Bahan dan Tugas' href='index.php?view=bahantugas&act=lihat&file=$r[file_upload]&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$r[id_elearning]'><span class='glyphicon glyphicon-download'></span> Lihat</a>
                <a class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$r[file_upload]'><span class='glyphicon glyphicon-download'></span> Download</a>
                <a class='btn btn-success btn-xs' title='Kirim Bahan dan Tugas' href='index.php?view=bahantugas&act=kirim&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$r[id_elearning]'><span class='glyphicon glyphicon-upload'></span> Kirim Tugas</a>
              </td>";
      }
    }
    echo "</tr>";
    $no++;
  }
  echo "</tbody>
  </table>
</div>
</div>
</form>
</div>";
} elseif ($_GET[act] == 'lihat') {
  cek_session_siswa();

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>List Tugas</b></h3>";
  echo "  </div>
              <div class='box-body'>";
  $file = $_GET['file'];
  // var_dump($file);
  $extension = pathinfo($file, PATHINFO_EXTENSION);
  // echo "Ekstensi file adalah: " . $extension;

  if ($extension == 'jpeg' || $extension == 'jpg' || $extension == 'png') {
    echo "<img src='files/$file' alt='Deskripsi Gambar' style='max-width:100%; height:auto;'>";
  } elseif ($extension == 'pdf') {
    echo "<embed src='files/$file' quality='high' name='fb' allowScriptAccess='always' allowFullScreen='true' pluginpage='http://www.adobe.com/go/getreader' type='application/pdf' width='100%' height='1100'></embed>";
  } elseif ($extension == 'docx') {
    echo "<iframe src='https://docs.google.com/gview?url=https://siakad.demogmt.online/files/$file&embedded=true' width='100%' height='1100'></iframe>";
  } else {
    echo "file ini tidak di dukung";
  }

  // echo"<img src='files/$file' alt='Deskripsi Gambar' style='max-width:100%; height:auto;'>
  echo "<a class='btn btn-info btn-xs' title='Download Bahan dan Tugas' href='download.php?file=$_GET[file]'><span class='glyphicon glyphicon-download'></span> Download</a>
              <a class='btn btn-success btn-xs' title='Kirim Bahan dan Tugas' href='index.php?view=bahantugas&act=kirim&jdwl=$_GET[jdwl]&id=$_GET[id]&kd=$_GET[kd]&ide=$_GET[ide]'><span class='glyphicon glyphicon-upload'></span> Kirim Tugas</a>
              </div>";
} elseif ($_GET[act] == 'tambah') {
  cek_session_guru();
  if (isset($_POST['tambah'])) {
    // Tampilkan semua data POST untuk debug
    // var_dump($_POST);
    // exit;


    $dir_gambar = 'files/';
    $filename = basename($_FILES['c']['name']);
    $filenamee = date("YmdHis") . '-' . $filename;
    $uploadfile = $dir_gambar . $filenamee;

    // Cek apakah file sudah dipilih
    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['c']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan!');
      }
      if ($_FILES['c']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_error('Upload Gagal!', 'Ukuran file maksimal 2MB!');
      }
      // Cek error saat upload
      if ($_FILES['c']['error'] === UPLOAD_ERR_OK) {
        // Cek jika file berhasil dipindahkan ke direktori tujuan
        if (move_uploaded_file($_FILES['c']['tmp_name'], $uploadfile)) {
          // Jika berhasil, masukkan data ke dalam database
          $query = "INSERT INTO rb_elearning VALUES (NULL,'$_POST[a]','$_GET[jdwl]','$_POST[b]','$filenamee','$_POST[d]','$_POST[e]','$_POST[f]', '$_POST[g]')";
          $result = mysql_query($query) or die('Query gagal: ' . mysql_error() . '<br>SQL: ' . $query);

          echo "<script>document.location='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd'] . "';</script>";
        } else {
          // Gagal memindahkan file
          show_sweetalert_error('Gagal!', 'Gagal upload file ke direktori tujuan.');
        }
      } else {
        // Jika terdapat error upload
        show_sweetalert_error('Gagal!', 'Terjadi kesalahan saat mengunggah file. Kode Error: ' . $_FILES['c']['error']);
      }
    } else {
      // Jika file tidak dipilih, simpan data tanpa file
      mysql_query("INSERT INTO rb_elearning VALUES (NULL,'$_POST[a]','$_GET[jdwl]','$_POST[b]','','$_POST[d]','$_POST[e]','$_POST[f]', '$_POST[g]')");
      echo "<script>document.location='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd'] . "';</script>";
    }
  }

  echo "<div class='col-md-12'>
          <div class='row'>
            <div class='col-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Bahan dan Tugas</h3>
                </div>
                <div class='box-body'>
                  <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                    <div class='row'>
                      <div class='col-12'>
                        <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th width='120px' scope='row'>Kategori</th> <td><select class='form-control' name='a'> 
                             <option value='0' selected>- Pilih Kategori Tugas -</option>";
  $kategori = mysql_query("SELECT * FROM rb_kategori_elearning");
  while ($a = mysql_fetch_array($kategori)) {
    if ($s[id_kategori_elearning] == $a[id_kategori_elearning]) {
      echo "<option value='$a[id_kategori_elearning]' selected>$a[nama_kategori_elearning]</option>";
    } else {
      echo "<option value='$a[id_kategori_elearning]'>$a[nama_kategori_elearning]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                            <tr>
                              <th width='120px' scope='row'>Status</th>
                              <td>
                                <select class='form-control' name='g'>
                                  <option value='0' selected>- Pilih Status Tugas -</option>
                                  <option value='active'>Active</option>
                                  <option value='inactive'>Inactive</option>
                                </select>
                              </td>
                            </tr>
                            <tr>
                              <th scope='row'>Nama File</th>
                              <td><input type='text' class='form-control' name='b'></td>
                            </tr>
                            <tr><th width=120px scope='row'> File</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <span class='glyphicon glyphicon-search'></span> Cari File Tugas yang akan dikirim..."; ?>
  <input type='file' class='files' name='c' accept='.png,.jpg,.jpeg,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar' onchange='$("#upload-file-info").html($(this).val());'>
  <?php
  include_once('config/library.php');

  // Mendapatkan waktu saat ini dalam format yang sesuai
  $currentDateTime = date('Y-m-d\TH:i');

  // Tampilkan form dalam satu pernyataan echo
  echo "</a> 
                  <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Dokumen (PDF, Word, Excel, PPT, TXT), Foto (PNG, JPG), dan Arsip (ZIP, RAR). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                    </div>
                  </td>
                  </tr>
                  <tr>
                    <th scope='row'>Waktu Mulai</th>
                    <td>
                      <input type='datetime-local' class='form-control' name='d' value='$currentDateTime'>
                    </td>
                  </tr>
                  <tr>
                    <th scope='row'>Waktu Selesai</th>
                    <td>
                      <input type='datetime-local' class='form-control' name='e' value='$currentDateTime'>
                    </td>
                  </tr>
                  <tr>
                    <th scope='row'>Keterangan</th>
                    <td><input type='text' class='form-control' name='f'></td>
                  </tr>
                  </tbody>
                  </table>
                  </div>
                  </div>
                  <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=bahantugas'>
                      <button type='button' class='btn btn-default pull-right'>Cancel</button>
                    </a>
                  </div>
                  </form>
                  </div>
                  </div>
                  </div>
                  </div>
                  </div>";

} elseif ($_GET[act] == 'edit') {
  cek_session_guru();
  if (isset($_POST[update])) {
    // var_dump($_POST);
    // exit;
    $dir_gambar = 'files/';
    $filename = basename($_FILES['c']['name']);
    $filenamee = date("YmdHis") . '-' . basename($_FILES['c']['name']);
    $uploadfile = $dir_gambar . $filenamee;
    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['c']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan!');
      }
      if ($_FILES['c']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_error('Upload Gagal!', 'Ukuran file maksimal 2MB!');
      }
      if (move_uploaded_file($_FILES['c']['tmp_name'], $uploadfile)) {
        mysql_query("UPDATE rb_elearning SET id_kategori_elearning = '$_POST[a]',
                                               kodejdwl              = '$_GET[jdwl]',
                                               nama_file             = '$_POST[b]',
                                               file_upload           = '$filenamee',
                                               tanggal_tugas         = '$_POST[d]',
                                               tanggal_selesai       = '$_POST[e]',
                                               status                = '$_POST[g]',
                                               keterangan            = '$_POST[f]' where id_elearning='$_GET[edit]'");
        echo "<script>document.location='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET[jdwl] . "&id=" . $_GET[id] . "&kd=" . $_GET[kd] . "';</script>";
      } else {
        show_sweetalert_error('Gagal!', 'Gagal Update Data Bahan dan Tugas.');
      }
    } else {
      mysql_query("UPDATE rb_elearning SET id_kategori_elearning = '$_POST[a]',
                                               kodejdwl              = '$_GET[jdwl]',
                                               nama_file             = '$_POST[b]',
                                               tanggal_tugas         = '$_POST[d]',
                                               tanggal_selesai       = '$_POST[e]',
                                               status                = '$_POST[g]',
                                               keterangan            = '$_POST[f]' where id_elearning='$_GET[edit]'");
      echo "<script>document.location='index.php?view=bahantugas&act=listbahantugas&jdwl=" . $_GET[jdwl] . "&id=" . $_GET[id] . "&kd=" . $_GET[kd] . "';</script>";
    }
  }

  $edit = mysql_query("SELECT * FROM rb_elearning a JOIN rb_kategori_elearning b ON a.id_kategori_elearning=b.id_kategori_elearning where a.id_elearning='$_GET[edit]'");
  $s = mysql_fetch_array($edit);
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Bahan dan Tugas</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width='120px' scope='row'>Kategori</th> <td><select class='form-control' name='a'> 
                             <option value='0' selected>- Pilih Kategori Tugas -</option>";
  $kategori = mysql_query("SELECT * FROM rb_kategori_elearning");
  while ($a = mysql_fetch_array($kategori)) {
    if ($s[id_kategori_elearning] == $a[id_kategori_elearning]) {
      echo "<option value='$a[id_kategori_elearning]' selected>$a[nama_kategori_elearning]</option>";
    } else {
      echo "<option value='$a[id_kategori_elearning]'>$a[nama_kategori_elearning]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                     <tr>
                        <th width='120px' scope='row'>Status</th>
                        <td>
                          <select class='form-control' name='g'>
                              <option value='active' " . ($s['status'] == 'active' ? 'selected' : '') . ">Active</option>
                              <option value='inactive' " . ($s['status'] == 'inactive' ? 'selected' : '') . ">Inactive</option>
                          </select>
                        </td>
                      </tr>
                    <tr><th scope='row'>Nama File</th>        <td><input type='text' class='form-control' name='b' value='$s[nama_file]'></td></tr>
                    <tr><th scope='row'>Ganti File</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <i class='fa fa-search'></i> <b>Ganti File :</b> $s[file_upload]"; ?>
  <input type='file' class='files' name='c' accept='.png,.jpg,.jpeg,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar' onchange='$("#upload-file-info").html($(this).val());'>
  <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Dokumen (PDF, Word, Excel, PPT, TXT), Foto (PNG, JPG), dan Arsip (ZIP, RAR). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                        </div>
                    </td></tr>
                    <tr><th scope='row'>Waktu Mulai</th>      <td><input type='datetime-local' class='form-control' value='$s[tanggal_tugas]' name='d'></td></tr>
                    <tr><th scope='row'>Waktu Selesai</th>    <td><input type='datetime-local' class='form-control' value='$s[tanggal_selesai]' name='e'></td></tr>
                    <tr><th scope='row'>Keterangan</th>       <td><input type='text' class='form-control' name='f' value='$s[keterangan]'></td></tr>
                    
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
} elseif ($_GET[act] == 'listbahantugasguru') {
  cek_session_guru();
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title"><?php if (isset($_GET[tahun])) {
          echo "Bahan dan Tugas";
        } else {
          echo "Bahan dan Tugas Pada " . date('Y');
        } ?></h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='bahantugas'>
          <input type="hidden" name='act' value='listbahantugasguru'>
          <select name='tahun' style='padding:4px'>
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
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
        </form>

      </div><!-- /.box-header -->
      <div class="box-body">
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
            if (isset($_GET[tahun])) {
              $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where a.nip='$_SESSION[id]' 
                                                    AND a.id_tahun_akademik='$_GET[tahun]' 
                                                      AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' 
                                                        ORDER BY a.hari DESC");
            } else {
              $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where b.kode_kurikulum='$kurikulum[kode_kurikulum]' AND a.nip='$_SESSION[id]' AND a.id_tahun_akademik LIKE '" . date('Y') . "%' ORDER BY a.hari DESC");
            }
            $no = 1;
            while ($r = mysql_fetch_array($tampil)) {
              $total = mysql_num_rows(mysql_query("SELECT * FROM rb_elearning where kodejdwl='$r[kodejdwl]'"));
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
                              <td><a class='btn btn-success btn-xs' title='List Bahan dan Tugas' href='index.php?view=bahantugas&act=listbahantugas&jdwl=$r[kodejdwl]&id=$r[kode_kelas]&kd=$r[kode_pelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a></td>
                          </tr>";
              $no++;
            }
            ?>
          </tbody>
        </table>
      </div><!-- /.box-body -->
    </div>
  </div>

  <?php
} elseif ($_GET[act] == 'listbahantugassiswa') {
  cek_session_siswa();
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title"><?php if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
          echo "Bahan dan Tugas";
        } else {
          echo "Bahan dan Tugas " . date('Y');
        } ?></h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='bahantugas'>
          <input type="hidden" name='act' value='listbahantugassiswa'>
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
        <style>
          @media (max-width: 767px) {
            .bt-mobile-wrap { border: 0 !important; overflow-x: visible !important; }
            .bt-mobile-cards,
            .bt-mobile-cards tbody,
            .bt-mobile-cards tr,
            .bt-mobile-cards td { display: block; width: 100%; }
            .bt-mobile-cards thead { display: none; }
            .bt-mobile-cards { border: 0 !important; background: transparent !important; margin-bottom: 0 !important; }
            .bt-mobile-cards tbody tr.bt-row-main {
              background: #ffffff !important;
              border: 1px solid #d7e3ee !important;
              border-left: 4px solid #3c8dbc !important;
              border-radius: 10px 10px 0 0;
              border-bottom: 0 !important;
              margin-top: 12px;
              padding: 12px 12px 8px;
              box-shadow: 0 3px 10px rgba(15, 23, 42, 0.06);
            }
            .bt-mobile-cards tbody tr.bt-row-sub {
              background: #f8fafc !important;
              border: 1px solid #d7e3ee !important;
              border-left: 4px solid #cbd5e1 !important;
              border-top: 1px dashed #d7e3ee !important;
              padding: 7px 12px;
              font-size: 12.5px;
              color: #475569;
            }
            .bt-mobile-cards tbody tr.bt-row-main:has(+ tr.bt-row-main),
            .bt-mobile-cards tbody tr.bt-row-main:last-child,
            .bt-mobile-cards tbody tr.bt-row-sub:has(+ tr.bt-row-main),
            .bt-mobile-cards tbody tr.bt-row-sub:last-child {
              border-radius: 0 0 10px 10px;
              margin-bottom: 10px;
            }
            .bt-mobile-cards tbody td {
              border: 0 !important;
              padding: 3px 0 !important;
              font-size: 13px;
              line-height: 1.45;
              word-break: break-word;
            }
            .bt-mobile-cards tbody td:empty { display: none; }
            .bt-mobile-cards tbody td[data-label]::before {
              content: attr(data-label) ": ";
              font-weight: 700;
              color: #64748b;
              font-size: 11.5px;
            }
            .bt-mobile-cards tbody td.bt-cell-no {
              display: inline-block;
              width: auto;
              background: #e0f2fe;
              color: #0369a1;
              font-weight: 700;
              font-size: 11.5px;
              padding: 2px 9px !important;
              border-radius: 999px;
              margin-bottom: 4px;
            }
            .bt-mobile-cards tbody td.bt-cell-mapel {
              font-size: 15px;
              font-weight: 700;
              color: #0f172a;
              padding-bottom: 5px !important;
              border-bottom: 1px solid #f1f5f9 !important;
              margin-bottom: 4px;
            }
            .bt-mobile-cards tbody td.bt-cell-aksi .btn {
              display: block;
              width: 100%;
              padding: 9px 12px;
              font-size: 13px;
              font-weight: 600;
              border-radius: 7px;
              margin-top: 6px;
            }
          }
        </style>
        <div class="table-responsive bt-mobile-wrap">
          <table class="table table-bordered table-striped bt-mobile-cards" style="width:100%;">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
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
              $per_page_bt = 10;
              $cur_page_bt = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
              if (isset($_GET['tahun']) && $_GET['tahun'] !== '') {
                $base_where_bt = "WHERE a.kode_kelas='$_SESSION[kode_kelas]' AND a.id_tahun_akademik='$_GET[tahun]' AND b.kode_kurikulum='$kurikulum[kode_kurikulum]'";
              } else {
                $base_where_bt = "WHERE b.kode_kurikulum='$kurikulum[kode_kurikulum]' AND a.kode_kelas='$_SESSION[kode_kelas]' AND a.id_tahun_akademik LIKE '" . date('Y') . "%'";
              }
              $q_cnt_bt = mysql_query("SELECT COUNT(*) AS jml FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran $base_where_bt");
              $r_cnt_bt = $q_cnt_bt ? mysql_fetch_assoc($q_cnt_bt) : array('jml' => 0);
              $total_rows_bt = (int)$r_cnt_bt['jml'];
              $total_pages_bt = max(1, (int)ceil($total_rows_bt / $per_page_bt));
              if ($cur_page_bt > $total_pages_bt) $cur_page_bt = $total_pages_bt;
              $offset_bt = ($cur_page_bt - 1) * $per_page_bt;

              $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, t.nama_tahun FROM rb_jadwal_pelajaran a 
                                          JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                            JOIN rb_guru c ON a.nip=c.nip 
                                              JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                              JOIN rb_tahun_akademik t ON a.id_tahun_akademik=t.id_tahun_akademik
                                                $base_where_bt
                                                ORDER BY a.hari DESC
                                                LIMIT $offset_bt, $per_page_bt");
              $no = $offset_bt + 1;
              while ($r = mysql_fetch_array($tampil)) {
                $total = mysql_num_rows(mysql_query("SELECT * FROM rb_elearning where kodejdwl='$r[kodejdwl]'"));

                $jadwal_hari = mysql_query("SELECT * FROM rb_jadwal_hari_pelajaran a
                                                    JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                    WHERE kodejdwl='$r[kodejdwl]'");

                echo "<tr class='bt-row-main'><td class='bt-cell-no'>#$no</td>
                              <td class='bt-cell-mapel'>$r[namamatapelajaran]</td>
                              <td data-label='Kelas'>$r[nama_kelas]</td>
                              <td data-label='Guru'>$r[nama_guru]</td>
                              <td data-label='Semester'>$r[nama_tahun]</td>
                              <td data-label='Total Tugas' style='color:#dc2626; font-weight:600;'>$total Record</td>
                              <td class='bt-cell-aksi'><a class='btn btn-success btn-xs' title='List Bahan dan Tugas' href='index.php?view=bahantugas&act=bahantugassiswa&jdwl=$r[kodejdwl]&id=$r[kode_kelas]&kd=$r[kode_pelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a></td>
                          </tr>";

                if ($jadwal_hari) {
                  while ($j = mysql_fetch_array($jadwal_hari)) {
                    echo "<tr class='bt-row-sub'><td style='display:none;'>#</td>
                                  <td><i class='fa fa-calendar'></i> <b>$j[hari]</b></td>
                                  <td>Mulai : <b>$j[jam_mulai]</b></td>
                                  <td>Selesai : <b>$j[jam_selesai]</b></td>
                                  <td>Ruangan : <b>$j[nama_ruangan]</b></td>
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
        <?php if ($total_pages_bt > 1) {
          $base_pg_bt = "index.php?view=bahantugas&act=listbahantugassiswa" . (isset($_GET['tahun']) && $_GET['tahun'] !== '' ? "&tahun=" . urlencode($_GET['tahun']) : "");
          $start_bt = $offset_bt + 1;
          $end_bt = min($offset_bt + $per_page_bt, $total_rows_bt);
          echo "<div style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-top:12px;'>";
          echo "<small class='text-muted'>Menampilkan <b>$start_bt–$end_bt</b> dari <b>$total_rows_bt</b> data (Halaman $cur_page_bt / $total_pages_bt)</small>";
          echo "<ul class='pagination pagination-sm' style='margin:0;'>";
          $prev_bt = ($cur_page_bt <= 1) ? " class='disabled'" : "";
          echo "<li$prev_bt><a href='" . ($cur_page_bt > 1 ? $base_pg_bt . "&page=" . ($cur_page_bt - 1) : "#") . "'>&laquo;</a></li>";
          for ($p = 1; $p <= $total_pages_bt; $p++) {
            $act_bt = ($p == $cur_page_bt) ? " class='active'" : "";
            echo "<li$act_bt><a href='$base_pg_bt&page=$p'>$p</a></li>";
          }
          $next_bt = ($cur_page_bt >= $total_pages_bt) ? " class='disabled'" : "";
          echo "<li$next_bt><a href='" . ($cur_page_bt < $total_pages_bt ? $base_pg_bt . "&page=" . ($cur_page_bt + 1) : "#") . "'>&raquo;</a></li>";
          echo "</ul></div>";
        } ?>
      </div><!-- /.box-body -->
    </div>
  </div>

  <?php
} elseif ($_GET[act] == 'kirim') {
  cek_session_siswa();
  $cek = mysql_fetch_array(mysql_query("SELECT count(*) as total FROM rb_elearning_jawab where id_elearning='$_GET[ide]' AND nisn='$iden[nisn]'"));
  // var_dump($iden['nisn']);
  if ($cek[total] >= 1) {
    show_sweetalert_warning('Peringatan!', 'Maaf, Anda Sudah Mengirimkan Tugas ini Sebelumnya.', "index.php?view=bahantugas&act=bahantugassiswa&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd']);
  } else {
    if (isset($_POST['kirimkan'])) {
      $dir_gambar = 'files/';
      $filename = basename($_FILES['c']['name']);
      $filenamee = date("YmdHis") . '-' . basename($_FILES['c']['name']);
      $uploadfile = $dir_gambar . $filenamee;

      if ($filename != '') {
        if (is_video_or_audio_file($filename, $_FILES['c']['tmp_name'])) {
          show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan!');
        }
        if ($_FILES['c']['size'] > 2 * 1024 * 1024) {
          show_sweetalert_error('Upload Gagal!', 'Ukuran file maksimal 2MB!');
        }
        $waktuu = date("Y-m-d H:i:s");

        // Cek hasil move_uploaded_file
        if (move_uploaded_file($_FILES['c']['tmp_name'], $uploadfile)) {
          // Ganti mysql_query dengan mysqli_query atau PDO
          mysql_query("INSERT INTO rb_elearning_jawab VALUES (NULL,'$_GET[ide]','$iden[nisn]','$_POST[a]','$filenamee','$waktuu', NULL)");
          show_sweetalert_success('Berhasil!', 'Berhasil Kirim Tugas', "index.php?view=bahantugas&act=bahantugassiswa&jdwl=" . $_GET['jdwl'] . "&id=" . $_GET['id'] . "&kd=" . $_GET['kd']);
        } else {
          show_sweetalert_error('Gagal!', 'Gagal Kirimkan Data Tugas.');
        }
      } else {
        show_sweetalert_error('Gagal!', 'Gagal Kirimkan Data Tugas.');
      }
    }




    echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Kirimkan Tugas</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width=120px scope='row'>Nama File</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <span class='glyphicon glyphicon-search'></span> Cari File Tugas yang akan dikirim..."; ?>
    <input type='file' class='files' name='c' accept='.png,.jpg,.jpeg,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar' onchange='$("#upload-file-info").html($(this).val());'>
    <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                    <small style='display:block; color:#777; margin-top:5px;'>Mendukung Dokumen (PDF, Word, Excel, PPT, TXT), Foto (PNG, JPG), dan Arsip (ZIP, RAR). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                        </div>
                    </td></tr>
                    <tr><th scope='row'>Keterangan</th>       <td><textarea rows='5' class='form-control' name='a'></textarea></td></tr>
                    
                  </tbody>
                  </table>
                  <i><b style='color:red'>Catatan</b> : Tugas Hanya Bisa dikirimkan 1 (satu) kali saja.</i>
                </div>
                
              </div>
              <div class='box-footer'>
                    <button type='submit' name='kirimkan' class='btn btn-info'>Kirimkan Tugas</button>
                    
                  </div>
              </form>
            </div>";
  }
} elseif ($_GET[act] == 'kirimjawaban') {
  cek_session_guru();
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
  $elearning = mysql_fetch_array(mysql_query("SELECT * FROM rb_elearning where id_elearning='$_GET[ide]'"));
  echo "<div class='col-xs-12'>  
              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>1 </h3>
                  <a class='btn btn-danger btn-sm pull-right' href='index.php?view=bahantugas&act=listbahantugas&jdwl=$_GET[jdwl]&kd=$_GET[kd]&id=$_GET[id]'>Kembali</a>
                </div>

                <div class='col-md-12'>
                <table class='table table-condensed table-hover' style='overflow-x: auto; display: block;'>
                    <tbody>
                      <input type='hidden' name='id' value='$s[kode_kelas]'>
                      <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                      <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                      <tr><th scope='row'>Mata Pelajaran</th>           <td>$m[namamatapelajaran]</td></tr>
                      <tr><th scope='row'>Preview Gambar</th>           <td><button type='button' onclick='openModal()'>Lihat Gambar</button></td></tr>
                      <!-- Modal -->
                      <div id='imageModal' style='display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.7); justify-content: center; align-items: center;'>
                          <div style='position: relative; background-color: white; padding: 20px; max-width: 90%; max-height: 90%;'>
                              <!-- Tombol untuk Menutup Modal -->
                              <span onclick='closeModal()' style='position: absolute; top: 10px; right: 15px; font-size: 24px; cursor: pointer;'>&times;</span>
                              <!-- Gambar di dalam Modal -->
                              <img src='files/$elearning[file_upload]' alt='Gambar Elearning' width='350px'>
                          </div>
                      </div>
                    </tbody>
                </table>
                </div>

                <div class='box-body' style='overflow-x: auto; display: block;'>
                <table class='table table-bordered table-striped' >
                      <tr>
                        <th style='width:40px'>No</th>
                        <th style='width:90px'>NISN</th>
                        <th>Nama Lengkap</th>
                        <th>Keterangan</th>
                        <th style='width:100px'>Waktu Kirim</th>
                        <th>Nilai</th>
                        <th>Action</th>
                      </tr>";

  // Ambil id tugas dari URL
  $id_tugas = (int) $_GET['ide']; // Pastikan menggunakan parameter yang benar (ide)

  // Modifikasi query dengan menambahkan kondisi yang lebih spesifik
  $tampil = mysql_query("SELECT a.*, b.* 
                                FROM rb_elearning_jawab a 
                                JOIN rb_siswa b ON a.nisn = b.nisn 
                                JOIN rb_elearning c ON a.id_elearning = c.id_elearning 
                                WHERE a.id_elearning = '$id_tugas' 
                                AND status_siswa='Aktif'
                                AND c.kodejdwl = '$_GET[jdwl]' 
                                ORDER BY a.id_elearning_jawab DESC");


  // Periksa apakah query berhasil


  $no = 1;
  while ($r = mysql_fetch_array($tampil)) {
    // Tambahkan pengecekan apakah jawaban ini memang untuk tugas yang dipilih
    if ($r['id_elearning'] == $id_tugas) {
      echo "<tr>
                <td>$no</td>
                <td>$r[nisn]</td>
                <td>$r[nama]</td>
                <td>$r[keterangan]</td>
                <td>$r[waktu] WIB</td>
                <td>";

      if ($r['nilai']) {
        echo "<input name='nilai' value='$r[nilai]' type='number' style='padding:4px' disabled/>";
      } else {
        echo "<form method='POST' class='form-horizontal' action='' id='nilaiForm'>
                    <input type='hidden' name='id_elearning_jawab' value='$r[id_elearning_jawab]'>
                    <input name='nilai' type='number' style='padding:4px' onchange='submitFormWithAlert(this)'/>   
                  </form>";
      }

      if (isset($_POST['nilai'])) {
        // Memeriksa data yang dikirimkan melalui form
        // var_dump($_POST['nilai']);
        // exit; // Menampilkan isi $_POST untuk melihat data yang dikirim
        // Menghapus exit agar proses dapat melanjutkan ke query
        $coba = mysql_query("UPDATE rb_elearning_jawab SET nilai='{$_POST['nilai']}' WHERE id_elearning_jawab='{$_POST['id_elearning_jawab']}'");

        // Redirect setelah query dijalankan
        echo "<script>document.location='index.php?view=bahantugas&act=kirimjawaban&jdwl={$_GET['jdwl']}&id={$_GET['id']}&kd={$_GET['kd']}&ide={$_GET['ide']}';</script>";
      }

      //    // Query untuk mendapatkan semua data predikat
      // $predikatQuery = mysql_query("SELECT * FROM rb_kriteria_nilai");

      // // Ambil nilai sesuai nomor siswa
      // $nilaiSiswa = isset($r['nilai']) ? $r['nilai'] : 0; // Pastikan nilai ada
      // // var_dump($nilaiSiswa); // Memeriksa nilai siswa

      // // Variabel untuk menyimpan kode nilai yang cocok
      // $kode_nilai = '';

      // // Loop melalui semua hasil data predikat
      // while ($predikatData = mysql_fetch_array($predikatQuery)) {
      //   // var_dump($predikatData); // Memeriksa data predikat

      //   // Cek apakah nilai siswa berada dalam rentang predikat
      //   if ($nilaiSiswa >= $predikatData['nilai_bawah'] && $nilaiSiswa <= $predikatData['nilai_atas']) {
      //     $kode_nilai = $predikatData['kode_nilai'];
      //     break; // Hentikan loop setelah menemukan predikat yang sesuai
      //   }
      // }

      // // Output kode predikat yang cocok, jika ada
      // if ($kode_nilai && $nilaiSiswa) {
      //   echo "<td>$kode_nilai</td>";
      // } else {
      //   echo "<td>Tidak ada predikat yang sesuai</td>";
      // }


      echo "</td>
              <td style='width:70px !important'><center>
                <a class='btn btn-success btn-xs' title='Download Tugas' 
                   href='download.php?file=$r[file_tugas]'>
                  <span class='glyphicon glyphicon-download'></span> Download
                </a>
              </center></td>
            </tr>";
      $no++;
    }
  }

  // Jika tidak ada data yang ditampilkan
  if ($no == 1) {
    echo "<tr><td colspan='7' class='text-center'>Belum ada jawaban untuk tugas ini</td></tr>";
  }

  echo "</tbody>
                  </table>
                </div>
              </div>
              </form>
            </div>";
}
?>

<script>
  function submitFormWithAlert(selectElement) {
    const selectedValue = selectElement.value;
    if (selectedValue) {
      const confirmSubmit = confirm(`Apakah Anda yakin ingin memberikan nilai ${selectedValue}?`);
      if (confirmSubmit) {
        document.getElementById('nilaiForm').submit();
      }
    }
  }

  function openModal() {
    document.getElementById('imageModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('imageModal').style.display = 'none';
  }
</script>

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