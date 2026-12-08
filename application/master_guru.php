<?php
if ($_GET['act'] == '') {
  cek_session_admin();
  
  // Migrate: Ensure id_status_keaktifan exists in rb_guru
  @mysql_query("ALTER TABLE rb_guru ADD COLUMN id_status_keaktifan INT(11) DEFAULT 1 AFTER id_status_kepegawaian");

?>

  <div class="container-fluid">

    <div class="row">
      <div class="col-12">
        <div class="box">
          <div class="box-header d-flex justify-content-between align-items-center">
            <h3 class="box-title">Semua Data Guru</h3>
            <?php if ($_SESSION['level'] != 'kepala') { ?>
              <a class='btn btn-primary btn-sm' href='index.php?view=guru&act=tambahguru'>Tambahkan Data Guru</a>
            <?php } ?>
          </div><!-- /.box-header -->

          <div class="box-body">
            <div class="table-responsive">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>NIP</th>
                    <th>Nama Lengkap</th>
                    <th>Jenis Kelamin</th>
                    <th>No Telpon</th>
                    <th>Status Pegawai</th>
                    <th>Jenis PTK</th>
                    <th>Status Keaktifan</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $tampil = mysql_query("SELECT a.*, b.jenis_kelamin, c.status_kepegawaian, d.jenis_ptk, e.nama_status_keaktifan FROM rb_guru a 
                                      LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                                      LEFT JOIN rb_status_kepegawaian c ON a.id_status_kepegawaian=c.id_status_kepegawaian 
                                      LEFT JOIN rb_jenis_ptk d ON a.id_jenis_ptk=d.id_jenis_ptk
                                      LEFT JOIN rb_status_keaktifan e ON a.id_status_keaktifan=e.id_status_keaktifan
                                      ORDER BY a.nip DESC");
                  $no = 1;
                  while ($r = mysql_fetch_array($tampil)) {
                    echo "<tr>
                          <td>$no</td>
                          <td>$r[nip]</td>
                          <td>$r[nama_guru]</td>
                          <td>$r[jenis_kelamin]</td>
                          <td>$r[hp]</td>
                          <td>$r[status_kepegawaian]</td>
                          <td>$r[jenis_ptk]</td>
                          <td>$r[nama_status_keaktifan]</td>";
                    if ($_SESSION['level'] != 'kepala') {
                      echo "<td>
                            <center>
                              <a class='btn btn-info btn-xs' title='Lihat Detail' href='?view=guru&act=detailguru&id=$r[nip]'><span class='glyphicon glyphicon-search'></span></a>
                              <a class='btn btn-success btn-xs' title='Edit Data' href='?view=guru&act=editguru&id=$r[nip]'><span class='glyphicon glyphicon-edit'></span></a>
                              <a class='btn btn-danger btn-xs btn-delete' title='Delete Data' data-url='?view=guru&hapus=".$r['nip']."'><span class='glyphicon glyphicon-remove'></span></a>
                            </center>
                          </td>";
                    } else {
                      echo "<td>
                            <center>
                              <a class='btn btn-info btn-xs' title='Lihat Detail' href='?view=guru&act=detailguru&id=$r[nip]'><span class='glyphicon glyphicon-search'></span></a>
                            </center>
                          </td>";
                    }
                    echo "</tr>";
                    $no++;
                  }
                  if (isset($_GET['hapus'])) {
                    mysql_query("DELETE FROM rb_guru WHERE nip='$_GET[hapus]'");
                    echo "<script>document.location='index.php?view=guru';</script>";
                  }
                  ?>
                </tbody>
              </table>
            </div><!-- /.table-responsive -->
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col-12 -->
    </div><!-- /.row -->
  </div><!-- /.container-fluid -->


<?php
} elseif ($_GET[act] == 'tambahguru') {
  if (isset($_POST['tambah'])) {
    $_POST['ab'] = str_replace(' ', '', $_POST['ab']);
    $rtrw = explode('/', $_POST['al']);
    $rt = $rtrw[0];
    $rw = $rtrw[1];

    $id_mapel = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE jenis_ptk LIKE '%mapel%' "));
    $id_mapel_id = $id_mapel['id_jenis_ptk'];

    $selected_ptks = isset($_POST['as']) ? (array)$_POST['as'] : array();
    if (!in_array($id_mapel_id, $selected_ptks)) {
      $selected_ptks[] = $id_mapel_id;
    }

    $dir_gambar = 'foto_pegawai/';
    $filename = basename($_FILES['ax']['name']);
    $filenamee = '';
    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['ax']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
      }
      $filenamee = date("YmdHis") . '-' . basename($_FILES['ax']['name']);
      $uploadfile = $dir_gambar . $filenamee;
      move_uploaded_file($_FILES['ax']['tmp_name'], $uploadfile);
    }

    foreach ($selected_ptks as $ptk_id) {
      if ($ptk_id == $id_mapel_id) {
        $nip_to_insert = $_POST['aa'];
      } else {
        do {
          $rand_suffix = rand(10, 99);
          $nip_to_insert = $_POST['aa'] . $rand_suffix;
          $check_existing = mysql_num_rows(mysql_query("SELECT * FROM rb_guru WHERE nip = '$nip_to_insert'"));
        } while ($check_existing > 0);
      }

      mysql_query("INSERT INTO rb_guru VALUES('$nip_to_insert','$_POST[ab]','$_POST[ac]','$_POST[af]','$_POST[ad]',
                           '$_POST[ae]','$_POST[ba]','$_POST[bv]','$_POST[aq]','$_POST[au]','$ptk_id','$_POST[ar]', 
                           '$_POST[ag]','$_POST[ak]','$rt','$rw','$_POST[am]','$_POST[an]','$_POST[ao]','$_POST[ap]',
                           '$_POST[ai]','$_POST[ah]','$_POST[aj]','$_POST[at]','$_POST[av]','$_POST[bb]','$_POST[bc]', 
                           '$_POST[bd]','$_POST[be]','$_POST[bf]','$_POST[bg]','$_POST[bi]','$_POST[bh]','$_POST[bj]',
                           '$_POST[aw]','$_POST[bk]','$_POST[bl]','$_POST[bm]','$_POST[bn]','$_POST[bo]','$_POST[bp]',
                           '$_POST[bq]','$_POST[br]','$_POST[bs]','$_POST[bt]','$_POST[bw]','$_POST[bu]','$filenamee')") or die(mysql_error());
    }

    echo "<script>document.location='index.php?view=guru&act=detailguru&id=" . $_POST['aa'] . "';</script>";
  }

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Data Guru</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-6'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <input type='hidden' name='id' value='$s[nip]'>
                    <tr><th width='120px' scope='row'>Nip</th>      <td><input type='text' class='form-control' name='aa' required></td></tr>
                    <tr><th scope='row'>Password</th>               <td><input type='text' class='form-control' name='ab' required oninput=\"this.value = this.value.replace(/\\s/g, '')\"></td></tr>
                    <tr><th scope='row'>Nama Lengkap</th>           <td><input type='text' class='form-control' name='ac' required></td></tr>
                    <tr><th scope='row'>Tempat Lahir</th>           <td><input type='text' class='form-control' name='ad'></td></tr>
                    <tr><th scope='row'>Tanggal Lahir</th>          <td><input type='date' class='form-control' name='ae'></td></tr>
                    <tr><th scope='row'>Jenis Kelamin</th>          <td><select class='form-control' name='af'> 
                                                                          <option value='0' selected>- Pilih Jenis Kelamin -</option>";
  $jk = mysql_query("SELECT * FROM rb_jenis_kelamin");
  while ($a = mysql_fetch_array($jk)) {
    echo "<option value='$a[id_jenis_kelamin]'>$a[jenis_kelamin]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Agama</th>                  <td><select class='form-control' name='ag'> 
                                                                          <option value='0' selected>- Pilih Agama -</option>";
  $agama = mysql_query("SELECT * FROM rb_agama");
  while ($a = mysql_fetch_array($agama)) {
    echo "<option value='$a[id_agama]'>$a[nama_agama]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>No Hp</th>                  <td><input type='number' class='form-control' name='ah'>
                                <input type='hidden' class='form-control' name='ai'></td></tr>
                    <tr><th scope='row'>Alamat Email</th>           <td><input type='text' class='form-control' name='aj'></td></tr>
                    <tr><th scope='row'>Alamat</th>                 <td><input type='text' class='form-control' name='ak'></td></tr>
                    <tr><th scope='row'>RT/RW</th>                  <td><input type='text' class='form-control' value='00/00' name='al'></td></tr>
                    <tr><th scope='row'>Dusun</th>                  <td><input type='text' class='form-control' name='am'></td></tr>
                    <tr><th scope='row'>Kelurahan</th>              <td><input type='text' class='form-control' name='an'></td></tr>
                    <tr><th scope='row'>Kecamatan</th>              <td><input type='text' class='form-control' name='ao'></td></tr>
                    <tr><th scope='row'>Kode Pos</th>               <td><input type='text' class='form-control' name='ap'></td></tr>
                    <tr><th scope='row'>NUPTK</th>                  <td><input type='text' class='form-control' name='aq'></td></tr>
                    <tr><th scope='row'>Bidang Studi</th>           <td><input type='text' class='form-control' name='ar'></td></tr>
                    <tr><th scope='row'>Jenis PTK</th>              <td>
                      <div style='max-height: 150px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 4px; background-color: #fff;'>";
  $id_mapel = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE jenis_ptk LIKE '%mapel%' "));
  $ptk = mysql_query("SELECT * FROM rb_jenis_ptk");
  while ($a = mysql_fetch_array($ptk)) {
    if ($a['id_jenis_ptk'] == $id_mapel['id_jenis_ptk']) {
      echo "          <div class='checkbox'>
                        <label>
                          <input type='checkbox' name='as[]' value='$a[id_jenis_ptk]' checked readonly onclick='return false;'> 
                          <strong>$a[jenis_ptk] (Utama)</strong>
                        </label>
                      </div>";
    } else {
      echo "          <div class='checkbox'>
                        <label>
                          <input type='checkbox' name='as[]' value='$a[id_jenis_ptk]'> $a[jenis_ptk]
                        </label>
                      </div>";
    }
  }
  echo "              </div>
                    </td></tr>
                    <tr><th scope='row'>Tugas Tambahan</th>         <td><input type='text' class='form-control' name='at'></td></tr>
                    <tr><th scope='row'>Status Pegawai</th>         <td><select class='form-control' name='au'> 
                                                                          <option value='0' selected>- Pilih Status Kepegawaian -</option>";
  $status_kepegawaian = mysql_query("SELECT * FROM rb_status_kepegawaian");
  while ($a = mysql_fetch_array($status_kepegawaian)) {
    echo "<option value='$a[id_status_kepegawaian]'>$a[status_kepegawaian]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Status Keaktifan</th>       <td><select class='form-control' name='av'> 
                                                                          <option value='0' selected>- Pilih Status Keaktifan -</option>";
  $status_keaktifan = mysql_query("SELECT * FROM rb_status_keaktifan");
  while ($a = mysql_fetch_array($status_keaktifan)) {
    echo "<option value='$a[id_status_keaktifan]'>$a[nama_status_keaktifan]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Status Nikah</th>           <td><select class='form-control' name='aw'> 
                                                                          <option value='0' selected>- Pilih Status Pernikahan -</option>";
  $status_pernikahan = mysql_query("SELECT * FROM rb_status_pernikahan");
  while ($a = mysql_fetch_array($status_pernikahan)) {
    echo "<option value='$a[id_status_pernikahan]'>$a[status_pernikahan]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Foto</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <span class='glyphicon glyphicon-search'></span> Browse..."; ?>
  <input type='file' class='files' name='ax' accept='.png,.jpg,.jpeg' onchange='$("#upload-file-info").html($(this).val());'>
  <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Foto (PNG, JPG). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                        </div>
                    </td></tr>
                  </tbody>
                  </table>
                </div>

                <div class='col-md-6'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width='150px' scope='row'>NIK</th>      <td><input type='text' class='form-control' name='ba'></td></tr>
                    <tr><th scope='row'>SK CPNS</th>                <td><input type='text' class='form-control' name='bb'></td></tr>
                    <tr><th scope='row'>Tanggal CPNS</th>           <td><input type='date' class='form-control' name='bc'></td></tr>
                    <tr><th scope='row'>SK Pengangkat</th>          <td><input type='text' class='form-control' name='bd'></td></tr>
                    <tr><th scope='row'>TMT Pengangkat</th>         <td><input type='date' class='form-control' name='be'></td></tr>
                    <tr><th scope='row'>Lemb. Pengangkat</th>       <td><input type='text' class='form-control' name='bf'></td></tr>
                    <tr><th scope='row'>Golongan</th>               <td><select class='form-control' name='bg'> 
                                                                          <option value='0' selected>- Pilih Golongan -</option>";
  $golongan = mysql_query("SELECT * FROM rb_golongan");
  while ($a = mysql_fetch_array($golongan)) {
    echo "<option value='$a[id_golongan]'>$a[nama_golongan]</option>";
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Sumber Gaji</th>            <td><input type='text' class='form-control' value='$s[sumber_gaji]' name='bh'></td></tr>
 
                    <tr><th scope='row'>Ahli Laboratorium</th>      <td><input type='text' class='form-control' name='bi'></td></tr>
                    <tr><th scope='row'>Nama Ibu Kandung</th>       <td><input type='text' class='form-control' name='bj'></td></tr>
                    <tr><th scope='row'>Nama Suami/Istri</th>       <td><input type='text' class='form-control' name='bk'></td></tr>
                    <tr><th scope='row'>Nip Suami/Istri</th>        <td><input type='text' class='form-control' name='bl'></td></tr>
                    <tr><th scope='row'>Pekerjaan Suami/Istri</th>  <td><input type='text' class='form-control' name='bm'></td></tr>
                    <tr><th scope='row'>TMT PNS</th>                <td><input type='date' class='form-control' name='bn'></td></tr>
                    <tr><th scope='row'>Lisensi Kepsek</th>         <td><input type='text' class='form-control' name='bo'></td></tr>
                    <tr><th scope='row'>Jml Sekolah Binaan</th>     <td><input type='int' class='form-control' name='bp'></td></tr>
                    <tr><th scope='row'>Diklat Kepengawasan</th>    <td><input type='text' class='form-control' name='bq'></td></tr>
                    <tr><th scope='row'>Mampu Handle KK</th>        <td><input type='text' class='form-control' name='br'></td></tr>
                    <tr><th scope='row'>Keahlian Breile</th>        <td><input type='text' class='form-control' name='bs'></td></tr>
                    <tr><th scope='row'>Keahlian B.Isyarat</th>     <td><input type='text' class='form-control' name='bt'></td></tr>
                    <tr><th scope='row'>Kewarganegaraan</th>        <td><input type='text' class='form-control' name='bu'></td></tr>
                    <tr><th scope='row'>NIY NIGK</th>               <td><input type='text' class='form-control' name='bv'></td></tr>
                    <tr><th scope='row'>NPWP</th>                   <td><input type='text' class='form-control' name='bw'></td></tr>

                  </tbody>
                  </table>
                </div> 
                <div style='clear:both'></div>
                        <div class='box-footer'>
                          <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                          <a href='index.php?view=guru'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                        </div> 
              </div>
            </form>
            </div>";
} elseif ($_GET[act] == 'editguru') {


  if ($_SESSION['level'] != 'superuser') {
    $nip = $_GET['id'];
    if ($nip != $_SESSION['id']) {
      echo "<script>document.location='index.php';</script>";
    }
  }

  if (isset($_POST['update1'])) {
    $_POST['ab'] = str_replace(' ', '', $_POST['ab']);
    $rtrw = explode('/', $_POST['al']);
    $rt = $rtrw[0];
    $rw = $rtrw[1];

    $id_mapel = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE jenis_ptk LIKE '%mapel%' "));
    $id_mapel_id = $id_mapel['id_jenis_ptk'];

    $current_nip = $_POST['id'];
    $current_guru = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip = '$current_nip'"));
    $current_ptk = $current_guru['id_jenis_ptk'];

    if ($current_ptk == $id_mapel_id) {
      $base_nip = $current_nip;
    } else {
      $base_nip = substr($current_nip, 0, -2);
      $main_account = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip = '$base_nip' AND id_jenis_ptk = '$id_mapel_id'"));
      if (!$main_account) {
        $base_nip = $current_nip;
      }
    }

    $new_base_nip = $_POST['aa'];

    $associated_gurus = mysql_query("SELECT * FROM rb_guru WHERE nip = '$base_nip' OR (nip LIKE '$base_nip%' AND LENGTH(nip) = " . (strlen($base_nip) + 2) . ")");
    $existing_accounts = array();
    while ($g = mysql_fetch_array($associated_gurus)) {
      $existing_accounts[$g['id_jenis_ptk']] = $g;
    }

    $dir_gambar = 'foto_pegawai/';
    $filename = basename($_FILES['ax']['name']);
    $filenamee = '';
    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['ax']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
      }
      $filenamee = date("YmdHis") . '-' . basename($_FILES['ax']['name']);
      $uploadfile = $dir_gambar . $filenamee;
      move_uploaded_file($_FILES['ax']['tmp_name'], $uploadfile);
    } else {
      $filenamee = $current_guru['foto'];
    }

    $selected_ptks = isset($_POST['as']) ? (array)$_POST['as'] : array();
    if (!in_array($id_mapel_id, $selected_ptks)) {
      $selected_ptks[] = $id_mapel_id;
    }

    foreach ($selected_ptks as $ptk_id) {
      if (isset($existing_accounts[$ptk_id])) {
        $old_nip = $existing_accounts[$ptk_id]['nip'];
        
        if ($ptk_id == $id_mapel_id) {
          $new_nip = $new_base_nip;
        } else {
          $suffix = substr($old_nip, -2);
          $new_nip = $new_base_nip . $suffix;
        }

        if ($old_nip == $current_nip) {
          $password_to_set = $_POST['ab'];
        } else {
          $password_to_set = $existing_accounts[$ptk_id]['password'];
        }

        mysql_query("UPDATE rb_guru SET 
                           nip          = '$new_nip',
                           password     = '$password_to_set',
                           nama_guru         = '$_POST[ac]',
                           tempat_lahir       = '$_POST[ad]',
                           tanggal_lahir = '$_POST[ae]',
                           id_jenis_kelamin       = '$_POST[af]',
                           id_agama           = '$_POST[ag]',
                           hp         = '$_POST[ah]',
                           telepon       = '$_POST[ai]',
                           email        = '$_POST[aj]',
                           alamat_jalan      = '$_POST[ak]',
                           rt = '$rt',
                           rw          = '$rw',
                           nama_dusun = '$_POST[am]',
                           desa_kelurahan = '$_POST[an]',
                           kecamatan = '$_POST[ao]',
                           kode_pos = '$_POST[ap]',
                           nuptk = '$_POST[aq]',
                           pengawas_bidang_studi = '$_POST[ar]', 
                           id_jenis_ptk = '$ptk_id',
                           tugas_tambahan = '$_POST[at]', 
                           id_status_kepegawaian = '$_POST[au]',
                           id_status_keaktifan = '$_POST[av]',
                           id_status_pernikahan = '$_POST[aw]', 
                           foto = '$filenamee', 
                           nik = '$_POST[ba]', 
                           sk_cpns = '$_POST[bb]', 
                           tanggal_cpns = '$_POST[bc]', 
                           sk_pengangkatan = '$_POST[bd]', 
                           tmt_pengangkatan = '$_POST[be]', 
                           lembaga_pengangkatan = '$_POST[bf]',
                           id_golongan = '$_POST[bg]', 
                           sumber_gaji = '$_POST[bh]',
                           keahlian_laboratorium = '$_POST[bi]',
                           nama_ibu_kandung = '$_POST[bj]',
                           nama_suami_istri = '$_POST[bk]',
                           nip_suami_istri = '$_POST[bl]',
                           pekerjaan_suami_istri = '$_POST[bm]',
                           tmt_pns = '$_POST[bn]',
                           lisensi_kepsek = '$_POST[bo]',
                           jumlah_sekolah_binaan = '$_POST[bp]',
                           diklat_kepengawasan = '$_POST[bq]',
                           mampu_handle_kk = '$_POST[br]',
                           keahlian_breile = '$_POST[bs]',
                           keahlian_bahasa_isyarat = '$_POST[bt]',
                           kewarganegaraan = '$_POST[bu]',
                           niy_nigk = '$_POST[bv]',
                           npwp = '$_POST[bw]' where nip='$old_nip'") or die(mysql_error());
      } else {
        do {
          $rand_suffix = rand(10, 99);
          $new_nip = $new_base_nip . $rand_suffix;
          $check_existing = mysql_num_rows(mysql_query("SELECT * FROM rb_guru WHERE nip = '$new_nip'"));
        } while ($check_existing > 0);

        $password_to_set = $_POST['ab'];

        mysql_query("INSERT INTO rb_guru VALUES('$new_nip','$password_to_set','$_POST[ac]','$_POST[af]','$_POST[ad]',
                             '$_POST[ae]','$_POST[ba]','$_POST[bv]','$_POST[aq]','$_POST[au]','$ptk_id','$_POST[ar]', 
                             '$_POST[ag]','$_POST[ak]','$rt','$rw','$_POST[am]','$_POST[an]','$_POST[ao]','$_POST[ap]',
                             '$_POST[ai]','$_POST[ah]','$_POST[aj]','$_POST[at]','$_POST[av]','$_POST[bb]','$_POST[bc]', 
                             '$_POST[bd]','$_POST[be]','$_POST[bf]','$_POST[bg]','$_POST[bi]','$_POST[bh]','$_POST[bj]',
                             '$_POST[aw]','$_POST[bk]','$_POST[bl]','$_POST[bm]','$_POST[bn]','$_POST[bo]','$_POST[bp]',
                             '$_POST[bq]','$_POST[br]','$_POST[bs]','$_POST[bt]','$_POST[bw]','$_POST[bu]','$filenamee')") or die(mysql_error());
      }
    }

    foreach ($existing_accounts as $ptk_id => $g) {
      if (!in_array($ptk_id, $selected_ptks)) {
        mysql_query("DELETE FROM rb_guru WHERE nip = '" . $g['nip'] . "'");
      }
    }

    $redirect_nip = $_POST['id'];
    if ($_POST['id'] == $base_nip) {
      $redirect_nip = $new_base_nip;
    } else {
      $redirect_nip = $new_base_nip . substr($_POST['id'], -2);
    }
    echo "<script>document.location='index.php?view=guru&act=editguru&id=" . $redirect_nip . "';</script>";
  }

  $detail = mysql_query("SELECT * FROM rb_guru where nip='$_GET[id]'");
  $s = mysql_fetch_array($detail);

  $id_mapel = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE jenis_ptk LIKE '%mapel%' "));
  $id_mapel_id = $id_mapel['id_jenis_ptk'];
  
  $current_nip = $s['nip'];
  $current_ptk = $s['id_jenis_ptk'];
  
  if ($current_ptk == $id_mapel_id) {
    $base_nip = $current_nip;
  } else {
    $base_nip = substr($current_nip, 0, -2);
    $main_account = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip = '$base_nip' AND id_jenis_ptk = '$id_mapel_id'"));
    if (!$main_account) {
      $base_nip = $current_nip;
    }
  }
  
  $associated_gurus = mysql_query("SELECT * FROM rb_guru WHERE nip = '$base_nip' OR (nip LIKE '$base_nip%' AND LENGTH(nip) = " . (strlen($base_nip) + 2) . ")");
  $selected_roles = array();
  while ($g = mysql_fetch_array($associated_gurus)) {
    $selected_roles[] = $g['id_jenis_ptk'];
  }
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Data Guru</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
               <div class='row'>
                  <div class='col-md-7 col-sm-12'>
                     <div class='table-responsive'>
                        <table class='table table-condensed table-bordered'>
                  <tbody>
                      <tr style='display:none;'><td><input type='hidden' name='id' value='$s[nip]'></td></tr>
                      <tr class='d-md-none'> <!-- Hanya tampil di perangkat mobile -->
                              <th style='background-color:#E7EAEC; text-align: center;' colspan='2'>
                                <center>";
  if (trim($s[foto]) == '') {
    echo "<img class='img-thumbnail img-fluid w-100' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail img-fluid w-100' src='foto_pegawai/$s[foto]'>";
  }
  echo "                        </center>
                              </th>
  </tr>
  ";
  
  $cek_jadwal = mysql_num_rows(mysql_query("SELECT nip FROM rb_jadwal_pelajaran WHERE nip='$s[nip]'"));
  $cek_jurnal = mysql_num_rows(mysql_query("SELECT users FROM rb_journal_list WHERE users='$s[nip]'"));
  $nip_dipakai = ($cek_jadwal > 0 || $cek_jurnal > 0);

  if ($_SESSION['level'] == 'superuser') {
    if ($nip_dipakai) {
      echo "<tr><th width='120px' scope='row'>Nip</th>      <td>
              <input type='text' class='form-control' value='$base_nip' name='aa' readonly style='background-color:#eee;'>
              <small style='color:red;'><i>* NIP tidak dapat diubah karena sudah terelasi dengan data Jadwal Pelajaran / Jurnal / lainnya.</i></small>
            </td></tr>";
    } else {
      echo "<tr><th width='120px' scope='row'>Nip</th>      <td><input type='text' class='form-control' value='$base_nip' name='aa'></td></tr>";
    }
  } else {
    echo "<tr style='display:none;'><td><input type='hidden' name='aa' value='$base_nip'></td></tr>";
  }
  echo "<tr><th scope='row'>Password</th>               <td><input type='text' class='form-control' value='$s[password]' name='ab' oninput=\"this.value = this.value.replace(/\\s/g, '')\"></td></tr>
                    <tr><th scope='row'>Nama Lengkap</th>           <td><input type='text' class='form-control' value='$s[nama_guru]' name='ac'></td></tr>
                    <tr><th scope='row'>Tempat Lahir</th>           <td><input type='text' class='form-control' value='$s[tempat_lahir]' name='ad'></td></tr>
                    <tr><th scope='row'>Tanggal Lahir</th>          <td><input type='date' class='form-control' value='$s[tanggal_lahir]' name='ae'></td></tr>
                    <tr><th scope='row'>Jenis Kelamin</th>          <td><select class='form-control' name='af'> 
                                                                          <option value='0' selected>- Pilih Jenis Kelamin -</option>";
  $jk = mysql_query("SELECT * FROM rb_jenis_kelamin");
  while ($a = mysql_fetch_array($jk)) {
    if ($a[id_jenis_kelamin] == $s[id_jenis_kelamin]) {
      echo "<option value='$a[id_jenis_kelamin]' selected>$a[jenis_kelamin]</option>";
    } else {
      echo "<option value='$a[id_jenis_kelamin]'>$a[jenis_kelamin]</option>";
    }
  }
  echo "</select></td></tr>
                                  <tr><th scope='row'>Agama</th>                  <td><select class='form-control' name='ag'> 
                                                                                        <option value='0' selected>- Pilih Agama -</option>";
  $agama = mysql_query("SELECT * FROM rb_agama");
  while ($a = mysql_fetch_array($agama)) {
    if ($a[id_agama] == $s[id_agama]) {
      echo "<option value='$a[id_agama]' selected>$a[nama_agama]</option>";
    } else {
      echo "<option value='$a[id_agama]'>$a[nama_agama]</option>";
    }
  }
  echo "</select></td></tr>
                                  <tr><th scope='row'>No Hp</th>                  <td><input type='text' class='form-control' value='$s[hp]' name='ah'>
                    <td><input type='hidden' class='form-control' value='$s[telepon]' name='ai'></td></tr>
                    <tr><th scope='row'>Alamat Email</th>           <td><input type='text' class='form-control' value='$s[email]' name='aj'></td></tr>
                    <tr><th scope='row'>Alamat</th>                 <td><input type='text' class='form-control' value='$s[alamat_jalan]' name='ak'></td></tr>
                    <tr><th scope='row'>RT/RW</th>                  <td><input type='text' class='form-control' value='$s[rt]/$s[rw]' name='al'></td></tr>
                    <tr><th scope='row'>Dusun</th>                  <td><input type='text' class='form-control' value='$s[nama_dusun]' name='am'></td></tr>
                    <tr><th scope='row'>Kelurahan</th>              <td><input type='text' class='form-control' value='$s[desa_kelurahan]' name='an'></td></tr>
                    <tr><th scope='row'>Kecamatan</th>              <td><input type='text' class='form-control' value='$s[kecamatan]' name='ao'></td></tr>
                    <tr><th scope='row'>Kode Pos</th>               <td><input type='text' class='form-control' value='$s[kode_pos]' name='ap'></td></tr>
                    <tr><th scope='row'>NUPTK</th>                  <td><input type='text' class='form-control' value='$s[nuptk]' name='aq'></td></tr>
                    <tr><th scope='row'>Bidang Studi</th>           <td><input type='text' class='form-control' value='$s[pengawas_bidang_studi]' name='ar'></td></tr>
                    <tr><th scope='row'>Jenis PTK</th>              <td>
                      <div style='max-height: 150px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 4px; background-color: #fff;'>";
  $ptk = mysql_query("SELECT * FROM rb_jenis_ptk");
  while ($a = mysql_fetch_array($ptk)) {
    $checked = in_array($a['id_jenis_ptk'], $selected_roles) ? "checked" : "";
    if ($a['id_jenis_ptk'] == $id_mapel_id) {
      echo "          <div class='checkbox'>
                        <label>
                          <input type='checkbox' name='as[]' value='$a[id_jenis_ptk]' checked readonly onclick='return false;'> 
                          <strong>$a[jenis_ptk] (Utama)</strong>
                        </label>
                      </div>";
    } else {
      echo "          <div class='checkbox'>
                        <label>
                          <input type='checkbox' name='as[]' value='$a[id_jenis_ptk]' $checked> $a[jenis_ptk]
                        </label>
                      </div>";
    }
  }
  echo "              </div>
                    </td></tr>
                    <tr><th scope='row'>Tugas Tambahan</th>         <td><input type='text' class='form-control' value='$s[tugas_tambahan]' name='at'></td></tr>
                    <tr><th scope='row'>Status Pegawai</th>         <td><select class='form-control' name='au'> 
                                                                          <option value='0' selected>- Pilih Status Kepegawaian -</option>";
  $status_kepegawaian = mysql_query("SELECT * FROM rb_status_kepegawaian");
  while ($a = mysql_fetch_array($status_kepegawaian)) {
    if ($a[id_status_kepegawaian] == $s[id_status_kepegawaian]) {
      echo "<option value='$a[id_status_kepegawaian]' selected>$a[status_kepegawaian]</option>";
    } else {
      echo "<option value='$a[id_status_kepegawaian]'>$a[status_kepegawaian]</option>";
    }
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Status Keaktifan</th>       <td><select class='form-control' name='av'> 
                                                                          <option value='0' selected>- Pilih Status Keaktifan -</option>";
  $status_keaktifan = mysql_query("SELECT * FROM rb_status_keaktifan");
  while ($a = mysql_fetch_array($status_keaktifan)) {
    if ($a[id_status_keaktifan] == $s[id_status_keaktifan]) {
      echo "<option value='$a[id_status_keaktifan]' selected>$a[nama_status_keaktifan]</option>";
    } else {
      echo "<option value='$a[id_status_keaktifan]'>$a[nama_status_keaktifan]</option>";
    }
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Status Nikah</th>           <td><select class='form-control' name='aw'> 
                                                                          <option value='0' selected>- Pilih Status Pernikahan -</option>";
  $status_pernikahan = mysql_query("SELECT * FROM rb_status_pernikahan");
  while ($a = mysql_fetch_array($status_pernikahan)) {
    if ($a[id_status_pernikahan] == $s[id_status_pernikahan]) {
      echo "<option value='$a[id_status_pernikahan]' selected>$a[status_pernikahan]</option>";
    } else {
      echo "<option value='$a[id_status_pernikahan]'>$a[status_pernikahan]</option>";
    }
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Ganti Foto</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <span class='glyphicon glyphicon-search'></span> Browse..."; ?>
  <input type='file' class='files' name='ax' accept='.png,.jpg,.jpeg' onchange='$("#upload-file-info").html($(this).val());'>
  <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Foto (PNG, JPG). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                        </div>
                    </td></tr>
                  </tbody>
                  </table>
                </div>
              </div>

                <div class='col-md-5'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th width='150px' scope='row'>NIK</th>      <td><input type='text' class='form-control' value='$s[nik]' name='ba'></td></tr>
                    <tr><th scope='row'>SK CPNS</th>                <td><input type='text' class='form-control' value='$s[sk_cpns]' name='bb'></td></tr>
                    <tr><th scope='row'>Tanggal CPNS</th>           <td><input type='date' class='form-control' value='$s[tanggal_cpns]' name='bc'></td></tr>
                    <tr><th scope='row'>SK Pengangkat</th>          <td><input type='text' class='form-control' value='$s[sk_pengangkatan]' name='bd'></td></tr>
                    <tr><th scope='row'>TMT Pengangkat</th>         <td><input type='date' class='form-control' value='$s[tmt_pengangkatan]' name='be'></td></tr>
                    <tr><th scope='row'>Lemb. Pengangkat</th>       <td><input type='text' class='form-control' value='$s[lembaga_pengangkatan]' name='bf'></td></tr>
                    <tr><th scope='row'>Golongan</th>               <td><select class='form-control' name='bg'> 
                                                                          <option value='0' selected>- Pilih Golongan -</option>";
  $golongan = mysql_query("SELECT * FROM rb_golongan");
  while ($a = mysql_fetch_array($golongan)) {
    if ($a[id_golongan] == $s[id_golongan]) {
      echo "<option value='$a[id_golongan]' selected>$a[nama_golongan]</option>";
    } else {
      echo "<option value='$a[id_golongan]'>$a[nama_golongan]</option>";
    }
  }
  echo "</select></td></tr>
                    <tr><th scope='row'>Sumber Gaji</th>            <td><input type='text' class='form-control' value='$s[sumber_gaji]' name='bh'></td></tr>
 
                    <tr><th scope='row'>Ahli Laboratorium</th>      <td><input type='text' class='form-control' value='$s[keahlian_laboratorium]' name='bi'></td></tr>
                    <tr><th scope='row'>Nama Ibu Kandung</th>       <td><input type='text' class='form-control' value='$s[nama_ibu_kandung]' name='bj'></td></tr>
                    <tr><th scope='row'>Nama Suami/Istri</th>       <td><input type='text' class='form-control' value='$s[nama_suami_istri]' name='bk'></td></tr>
                    <tr><th scope='row'>Nip Suami/Istri</th>        <td><input type='text' class='form-control' value='$s[nip_suami_istri]' name='bl'></td></tr>
                    <tr><th scope='row'>Pekerjaan Suami/Istri</th>  <td><input type='text' class='form-control' value='$s[pekerjaan_suami_istri]' name='bm'></td></tr>
                    <tr><th scope='row'>TMT PNS</th>                <td><input type='date' class='form-control' value='$s[tmt_pns]' name='bn'></td></tr>
                    <tr><th scope='row'>Lisensi Kepsek</th>         <td><input type='text' class='form-control' value='$s[lisensi_kepsek]' name='bo'></td></tr>
                    <tr><th scope='row'>Jml Sekolah Binaan</th>     <td><input type='int' class='form-control' value='$s[jumlah_sekolah_binaan]' name='bp'></td></tr>
                    <tr><th scope='row'>Diklat Kepengawasan</th>    <td><input type='text' class='form-control' value='$s[diklat_kepengawasan]' name='bq'></td></tr>
                    <tr><th scope='row'>Mampu Handle KK</th>        <td><input type='text' class='form-control' value='$s[mampu_handle_kk]' name='br'></td></tr>
                    <tr><th scope='row'>Keahlian Breile</th>        <td><input type='text' class='form-control' value='$s[keahlian_breile]' name='bs'></td></tr>
                    <tr><th scope='row'>Keahlian B.Isyarat</th>     <td><input type='text' class='form-control' value='$s[keahlian_bahasa_isyarat]' name='bt'></td></tr>
                    <tr><th scope='row'>Kewarganegaraan</th>        <td><input type='text' class='form-control' value='$s[kewarganegaraan]' name='bu'></td></tr>
                    <tr><th scope='row'>NIY NIGK</th>               <td><input type='text' class='form-control' value='$s[niy_nigk]' name='bv'></td></tr>
                    <tr><th scope='row'>NPWP</th>                   <td><input type='text' class='form-control' value='$s[npwp]' name='bw'></td></tr>

                  </tbody>
                  </table>
                </div> 
                <div style='clear:both'></div>
                        <div class='box-footer'>
                          <button type='submit' name='update1' class='btn btn-info'>Update</button>";
  if ($_SESSION != 'superuser' && $_SESSION[is_penjamin_mutu] == false) {
    echo "<a href='index.php'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>";
  } else {
    echo "<a href='index.php?view=guru'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>";
  }
  echo "</div> 
              </div>
            </form>
            </div>";
} elseif ($_GET[act] == 'detailguru') {
  $detail = mysql_query("SELECT a.*, b.jenis_kelamin, c.status_kepegawaian, d.jenis_ptk, e.nama_agama, f.nama_status_keaktifan, g.nama_golongan, h.status_pernikahan 
                                FROM rb_guru a LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                                  LEFT JOIN rb_status_kepegawaian c ON a.id_status_kepegawaian=c.id_status_kepegawaian 
                                    LEFT JOIN rb_jenis_ptk d ON a.id_jenis_ptk=d.id_jenis_ptk 
                                      LEFT JOIN rb_agama e ON a.id_agama=e.id_agama 
                                        LEFT JOIN rb_status_keaktifan f ON a.id_status_keaktifan=f.id_status_keaktifan 
                                          LEFT JOIN rb_golongan g ON a.id_golongan=g.id_golongan
                                            LEFT JOIN rb_status_pernikahan h ON a.id_status_pernikahan=h.id_status_pernikahan
                                              where a.nip='$_GET[id]'");
  $s = mysql_fetch_array($detail);
  echo "<div class='container'>
                  <div class='row'>
                    <div class='col-12'>
                      <div class='box box-info'>
                        <div class='box-header with-border'>
                          <h3 class='box-title'>Detail Data Guru</h3>
                        </div>
                        
                        <div class='box-body'>

                          <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                            <div class='row'>
                              <div class='col-md-7 col-sm-12'>
                                <div class='table-responsive'>
                                  <table class='table table-condensed table-bordered'>
                                    <tbody>
                                      <input type='hidden' name='id' value='$s[nip]'>
                                      
                                      <!-- Image for Mobile View -->
                                      <tr class='d-md-none'> <!-- Hanya tampil di perangkat mobile -->
                                      <center>
                                        <th style='background-color:#E7EAEC; text-align: center;' colspan='2'>
                                          ";
  if (trim($s[foto]) == '') {
    echo "<img class='img-thumbnail img-fluid w-100' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail img-fluid w-100' src='foto_pegawai/$s[foto]'>";
  }
  echo "</th>
                                                      </center>
                                      </tr>

                      <!-- Image for Desktop View -->
                      <tr class='d-none d-md-table-row'> <!-- Hanya tampil di perangkat desktop -->
                        ";
  if ($_SESSION[level] != 'kepala' && $_SESSION[level] != 'superuser' && $_SESSION[is_kurikulum] == false && $_SESSION[is_kesiswaan] == false && $_SESSION[is_penjamin_mutu] == false) {
    echo "<a href='index.php?view=guru&act=izin' class='btn btn-primary btn-block'>Izin</a>";
  }
  echo "<a href='index.php?view=guru&act=editguru&id=$_GET[id]' class='btn btn-success btn-block'>Edit Profile</a>";
  echo "
                      </tr>

                      <!-- Data Tabel -->
                      <tr><th width='120px' scope='row'>Nip</th> <td>$s[nip]</td></tr>
                      <tr><th scope='row'>Password</th> <td>$s[password]</td></tr>
                      <tr><th scope='row'>Nama Lengkap</th> <td>$s[nama_guru]</td></tr>
                      <tr><th scope='row'>Tempat Lahir</th> <td>$s[tempat_lahir]</td></tr>
                      <tr><th scope='row'>Tanggal Lahir</th> <td>$s[tanggal_lahir]</td></tr>
                      <tr><th scope='row'>Jenis Kelamin</th> <td>$s[jenis_kelamin]</td></tr>
                      <tr><th scope='row'>Agama</th> <td>$s[nama_agama]</td></tr>
                      <tr><th scope='row'>No Hp</th> <td>$s[hp]</td></tr>
                      <tr><th scope='row'>Alamat Email</th> <td>$s[email]</td></tr>
                      <tr><th scope='row'>Alamat</th> <td>$s[alamat_jalan]</td></tr>
                      <tr><th scope='row'>RT/RW</th> <td>$s[rt]/$s[rw]</td></tr>
                      <tr><th scope='row'>Dusun</th> <td>$s[nama_dusun]</td></tr>
                      <tr><th scope='row'>Kelurahan</th> <td>$s[desa_kelurahan]</td></tr>
                      <tr><th scope='row'>Kecamatan</th> <td>$s[kecamatan]</td></tr>
                      <tr><th scope='row'>Kode Pos</th> <td>$s[kode_pos]</td></tr>
                      <tr><th scope='row'>NUPTK</th> <td>$s[nuptk]</td></tr>
                      <tr><th scope='row'>Bidang Studi</th> <td>$s[pengawas_bidang_studi]</td></tr>
                      <tr><th scope='row'>Jenis PTK</th> <td>$s[jenis_ptk]</td></tr>
                      <tr><th scope='row'>Tugas Tambahan</th> <td>$s[tugas_tambahan]</td></tr>
                      <tr><th scope='row'>Status Pegawai</th> <td>$s[status_kepegawaian]</td></tr>
                      <tr><th scope='row'>Status Keaktifan</th> <td>$s[nama_status_keaktifan]</td></tr>
                      <tr><th scope='row'>Status Nikah</th> <td>$s[status_pernikahan]</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class='col-md-5 col-sm-12'>
                <div class='table-responsive'>";
  if ($_SESSION[level] != 'kepala' && $_SESSION[level] != 'superuser' && $_SESSION[is_kurikulum] == false && $_SESSION[is_kesiswaan] == false && $_SESSION[is_penjamin_mutu] == false) {
    echo "
                <!-- Modal -->
                <div class='modal fade' id='myModal' tabindex='-1' role='dialog' aria-labelledby='myModalLabel'>
                  <div class='modal-dialog' role='document'>
                    <div class='modal-content'>";

    // Ambil nilai NIP dari session
    $nip = $_SESSION['id'];

    $rekap_absen = mysql_query("SELECT 
    SUM(CASE WHEN kode_kehadiran = 'sakit' THEN 1 ELSE 0 END) AS jumlah_sakit,
    SUM(CASE WHEN kode_kehadiran = 'izin' THEN 1 ELSE 0 END) AS jumlah_izin,
    SUM(CASE WHEN kode_kehadiran = 'alpa' THEN 1 ELSE 0 END) AS jumlah_alpa
FROM rb_rekap_absen_guru
WHERE nip = '$nip' AND status = 1") or die("Query Error: " . mysql_error());

    $absen = mysql_fetch_assoc($rekap_absen);



    // Validasi data
    $nip = !empty($nip) ? $nip : '-';
    $sakit = !empty($absen['jumlah_sakit']) ? $absen['jumlah_sakit'] : 0;
    $izin = !empty($absen['jumlah_izin']) ? $absen['jumlah_izin'] : 0;
    $alpa = !empty($absen['jumlah_alpa']) ? $absen['jumlah_alpa'] : 0;

    echo "
<div class='modal-header'>
  <button type='button' class='close' data-dismiss='modal' aria-label='Close'>
    <span aria-hidden='true'>&times;</span>
  </button>
  <p>
    <strong>NIP:</strong> {$nip} |   
    <strong>S :</strong> {$sakit} |    
    <strong>I :</strong> {$izin} |   
    <strong>A :</strong> {$alpa}
  </p>
  <h4 class='modal-title' id='myModalLabel'>Pemberitahuan</h4>
</div>
<div class='modal-body'>";

    // Tampilkan pesan alert untuk semua guru (diletakkan di luar kondisi)
    echo "<div style='background-color: black; padding: 10px;'>
                            <h1 style='color: red; margin: 0;'>Absen Guru dihitung ketika guru mengabsen siswanya</h1>
                            </div>";

    // Query pemberitahuan seperti sebelumnya
    // $pemberitahuan = mysql_query("SELECT * FROM rb_pemberitahuan_guru WHERE is_read=0 AND nip_guru = $_SESSION[id]");

    // $id = $_SESSION['id'];
    $query = mysql_query("SELECT * FROM rb_pemberitahuan_guru WHERE is_read=0 AND nip_guru = '$nip'");

    if (!$query) {
      echo "<script>alert('Gagal mengambil data pemberitahuan');</script>";
    }

    echo "<table id='example1' class='table table-bordered table-striped'>
        <tr>
            <th>No</th>
            <th>Pesan</th>
            <th>Waktu Dikirim</th>
            <th>Action</th>
            </tr>";

    $no = 1;
    if (mysql_num_rows($query) > 0) {
      while ($p = mysql_fetch_array($query)) {
        // $journal = mysql_query("SELECT * FROM rb_journal_list WHERE id_journal = $p[id_journal] AND users = '$nip'");

        $tahun_akademik = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
        echo "<tr>
                <td>$no</td>
                <td>$p[pesan]</td>
                <td>$p[waktu_dikirim]</td>
                <td>
                    <a class='btn btn-warning btn-xs' name='absen' 
                    href='index.php?view=absensiswa&act=tampilabsen&id=$p[kode_kelas]&kd=$p[kode_mapel]&idjr=$p[id_tujuan_pembelajaran]&tgl=$p[tanggal_absen]&jam=$p[jam_ke]&id_journal=$p[id_journal]&tahun=$tahun_akademik[id_tahun_akademik]&id_pemberitahuan=$p[id_pemberitahuan_guru]'>Absen</a>
                </td>
              </tr>";
        $no++;
      }
    } else {
      echo "<tr><td colspan='4'>Tidak ada data</td></tr>";
    }

    // echo "</table>";



    echo "
                        </table>
                      </div>
                      <div class='modal-footer'>
                        <button type='button' class='btn btn-default' data-dismiss='modal'>Tutup</button>
                      </div>
                    </div>
                  </div>
                </div>";
  }

  echo "
                


                  <table class='table table-condensed table-bordered'>
                    <tbody>
                      <tr><th width='150px' scope='row'>NIK</th> <td>$s[nik]</td></tr>
                      <tr><th scope='row'>SK CPNS</th> <td>$s[sk_cpns]</td></tr>
                      <tr><th scope='row'>Tanggal CPNS</th> <td>$s[tanggal_cpns]</td></tr>
                      <tr><th scope='row'>SK Pengangkat</th> <td>$s[sk_pengangkatan]</td></tr>
                      <tr><th scope='row'>TMT Pengangkat</th> <td>$s[tmt_pengangkatan]</td></tr>
                      <tr><th scope='row'>Lemb. Pengangkat</th> <td>$s[lembaga_pengangkatan]</td></tr>
                      <tr><th scope='row'>Golongan</th> <td>$s[nama_golongan]</td></tr>
                      <tr><th scope='row'>Sumber Gaji</th> <td>$s[sumber_gaji]</td></tr>
                      <tr><th scope='row'>Ahli Laboratorium</th> <td>$s[keahlian_laboratorium]</td></tr>
                      <tr><th scope='row'>Nama Ibu Kandung</th> <td>$s[nama_ibu_kandung]</td></tr>
                      <tr><th scope='row'>Nama Suami/Istri</th> <td>$s[nama_suami_istri]</td></tr>
                      <tr><th scope='row'>Nip Suami/Istri</th> <td>$s[nip_suami_istri]</td></tr>
                      <tr><th scope='row'>Pekerjaan Suami/Istri</th> <td>$s[pekerjaan_suami_istri]</td></tr>
                      <tr><th scope='row'>TMT PNS</th> <td>$s[tmt_pns]</td></tr>
                      <tr><th scope='row'>Lisensi Kepsek</th> <td>$s[lisensi_kepsek]</td></tr>
                      <tr><th scope='row'>Jml Sekolah Binaan</th> <td>$s[jumlah_sekolah_binaan]</td></tr>
                      <tr><th scope='row'>Diklat Kepengawasan</th> <td>$s[diklat_kepengawasan]</td></tr>
                      <tr><th scope='row'>Mampu Handle KK</th> <td>$s[mampu_handle_kk]</td></tr>
                      <tr><th scope='row'>Keahlian Breile</th> <td>$s[keahlian_breile]</td></tr>
                      <tr><th scope='row'>Keahlian B.Isyarat</th> <td>$s[keahlian_bahasa_isyarat]</td></tr>
                      <tr><th scope='row'>Kewarganegaraan</th> <td>$s[kewarganegaraan]</td></tr>
                      <tr><th scope='row'>NIY NIGK</th> <td>$s[niy_nigk]</td></tr>
                      <tr><th scope='row'>NPWP</th> <td>$s[npwp]</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
              
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  </div>";
} elseif ($_GET[act] == 'izin') {
  echo "<div class='col-md-12'>
  <div class='box box-info'>
    <div class='box-header with-border'>
      <h3 class='box-title'>Izin tidak hadir</h3>
    </div>
  <div class='box-body'>
  <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
    <div class='col-md-12'>";

  $guru = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru where nip = '$_SESSION[id]'"));

  echo "<table class='table table-condensed table-bordered'>
      <tbody>
      <input type='hidden' name='nip' value='$_SESSION[id]' disabled />
      <tr><th scope='row'>Nama<th> <input type='text' name='nip' value='$guru[nama_guru]' disabled /></tr>
      <tr><th scope='row'>Kode Kehadiran</th>
          <td>
              <select class='form-control' name='kode_kehadiran'>
                  <option value='sakit'>Sakit</option>
                  <option value='izin'>Izin</option>
                  <option value='alpa'>Alpa</option>
              </select>
          </td>
      </tr>
      <tr><th scope='row'>Keterangan</th>       <td><textarea rows='5' class='form-control' name='b'></textarea></td></tr>
      <tr><th width=120px scope='row'>Nama File</th>             <td><div style='position:relative;''>
                                                            <a class='btn btn-primary' href='javascript:;'>
                                                              <span class='glyphicon glyphicon-search'></span> Kirim Surat dokter atau yang lain"; ?>
  <input type='file' class='files' name='c' onchange='$("#upload-file-info").html($(this).val());'>
<?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                                                          </div>
      </td></tr>
        
      </tbody>
      </table>
    </div>
    
  </div>
  <div class='box-footer'>
        <button type='submit' name='simpan' class='btn btn-info'>Simpan</button>
        <a href='index.php?view=bahantugas' id='cancelButton'><button class='btn btn-default pull-right'>Cancel</button></a>
        
      </div>
  </form>
</div>";

  if (isset($_POST['simpan'])) {
    // Debug POST dan FILES data
    // var_dump($_POST, $_FILES);

    // Ambil nilai dari form
    $nip = $_SESSION['id'];
    $kode_kehadiran = $_POST['kode_kehadiran'];
    $keterangan = $_POST['b'];
    $nama_file = $_FILES['c']['name'];
    $tmp_file = $_FILES['c']['tmp_name'];

    // Tentukan folder tujuan untuk menyimpan file
    $folder_upload = "bukti_tidak_hadir/";
    if (!is_dir($folder_upload)) {
      mkdir($folder_upload, 0777, true); // Membuat folder jika belum ada
    }
    $path_file = $folder_upload . basename($nama_file);

    // Debug: cek error upload file
    if ($_FILES['c']['error'] !== UPLOAD_ERR_OK) {
      echo "Error pada upload file: " . $_FILES['c']['error'];
      exit;
    }

    // Upload file ke folder tujuan
    if (move_uploaded_file($tmp_file, $path_file)) {
      $query = "INSERT INTO rb_rekap_absen_guru (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input,status) 
                VALUES ('$nip', '$kode_kehadiran', '$nama_file', '$keterangan', CURDATE(), NOW(), 0)";

      $result = mysql_query($query);
      if ($result) {
        echo "<script>document.location='index.php';</script>";
      } else {
        echo "<script>alert('Terjadi kesalahan saat menyimpan data absensi.');</script>";
      }
    } else {
      echo "<script>alert('Gagal mengunggah file.');</script>";
    }
  }
}
?>
<script>
  $(document).ready(function() {
    // Mengecek apakah ada pemberitahuan untuk ditampilkan
    $('#myModal').modal('show');

  });
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
  document.getElementById('cancelButton').onclick = function() {
    history.back();
  };
</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function() {
    $("#id_jenis_ptk").change(function() {
      const selectedValue = $(this).val(); // Ambil value yang dipilih

      // Kirim data menggunakan AJAX
      $.ajax({
        url: "", // Kosongkan karena di file yang sama
        type: "POST",
        data: {
          id_jenis_ptk: selectedValue
        },
        success: function(response) {
          console.log("Respons dari PHP:", response); // Lihat hasilnya di console
        },
        error: function(xhr, status, error) {
          console.error("Error:", error);
        },
      });
    });
  });
</script>

<!-- Delete handler sudah ditangani global di index.php via SweetAlert2 -->