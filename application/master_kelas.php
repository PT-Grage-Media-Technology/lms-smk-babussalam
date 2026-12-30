<?php 
if (isset($_POST['mass_update_tahun'])) {
    $id_tahun = mysql_real_escape_string($_POST['id_tahun_akademik_mass']);
    if ($id_tahun != '') {
        mysql_query("UPDATE rb_kelas SET id_tahun_akademik='$id_tahun'");
        $kelas = mysql_query("SELECT kode_kelas, nip FROM rb_kelas");
        while ($k = mysql_fetch_array($kelas)) {
            if ($k['nip'] != '' && $k['nip'] != '0') {
                $cek = mysql_query("SELECT 1 FROM rb_arsip_walikelas WHERE kode_kelas='$k[kode_kelas]' AND id_tahun_akademik='$id_tahun'");
                if (mysql_num_rows($cek) == 0) {
                    mysql_query("INSERT INTO rb_arsip_walikelas (kode_kelas, nip, id_tahun_akademik) VALUES ('$k[kode_kelas]', '$k[nip]', '$id_tahun')");
                } else {
                    mysql_query("UPDATE rb_arsip_walikelas SET nip='$k[nip]' WHERE kode_kelas='$k[kode_kelas]' AND id_tahun_akademik='$id_tahun'");
                }
            }
        }
        echo "<script>document.location='index.php?view=kelas';</script>";
    }
}
if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Kelas</h3>
        <?php if ($_SESSION['level'] != 'kepala') { ?>
          <div class='pull-right'>
            <button type='button' class='btn btn-warning btn-sm' style='margin-top:-4px' onclick="document.getElementById('form-update-tahun').style.display='block'; document.getElementById('form-update-tahun').scrollIntoView({behavior:'smooth', block:'start'});"><i class='fa fa-refresh'></i> Update Tahun Ajaran</button>
            <a class='btn btn-primary btn-sm' style='margin-top:-4px' href='index.php?view=kelas&act=tambah'>Tambahkan Data</a>
          </div>
        <?php } ?>
      </div><!-- /.box-header -->

      <div class="box-body">
        <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Kode Kelas</th>
                <th>Nama Kelas</th>
                <th>Fase</th>
                <th>Wali Kelas</th>
                <th>Tahun Ajaran</th>
                <th>Jurusan</th>
                <th>Ruangan</th>
                <th>Gedung</th>
                <th>Jumlah Siswa</th>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                  <th style='width:70px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("SELECT a.*, b.nama_guru, c.nama_jurusan, d.nama_ruangan, e.nama_gedung, t.nama_tahun 
                                                       FROM rb_kelas a LEFT JOIN rb_guru b ON a.nip=b.nip 
                                                       LEFT JOIN rb_jurusan c ON a.kode_jurusan=c.kode_jurusan 
                                                       LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan 
                                                       LEFT JOIN rb_gedung e ON d.kode_gedung=e.kode_gedung 
                                                       LEFT JOIN rb_tahun_akademik t ON a.id_tahun_akademik=t.id_tahun_akademik
                                                       ORDER BY a.kode_kelas DESC");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                $hitung = mysql_num_rows(mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='$r[kode_kelas]' AND status_siswa='Aktif' "));
                echo "<tr>
                                          <td>$no</td>
                                          <td>$r[kode_kelas]</td>
                                          <td>$r[nama_kelas]</td>
                                          <td>$r[fase]</td>
                                          <td>$r[nama_guru]</td>
                                          <td>$r[nama_tahun]</td>
                                          <td>$r[nama_jurusan]</td>
                                          <td>$r[nama_ruangan]</td>
                                          <td>$r[nama_gedung]</td>
                                          <td>$hitung Orang</td>";
                if ($_SESSION['level'] != 'kepala') {
                  echo "<td><center>
                                              <a class='btn btn-success btn-xs' title='Edit Data' href='?view=kelas&act=edit&id=$r[kode_kelas]'>
                                                  <span class='glyphicon glyphicon-edit'></span>
                                              </a>
                                              <a class='btn btn-danger btn-xs' title='Delete Data' href='?view=kelas&hapus=$r[kode_kelas]'>
                                                  <span class='glyphicon glyphicon-remove'></span>
                                              </a>
                                            </center></td>";
                }
                echo "</tr>";
                $no++;
              }
              if (isset($_GET['hapus'])) {
                mysql_query("DELETE FROM rb_kelas WHERE kode_kelas='$_GET[hapus]'");
                echo "<script>document.location='index.php?view=kelas';</script>";
              }
              ?>
            </tbody>
          </table>
        </div>
      </div><!-- /.box-body -->
    </div><!-- /.box -->
  </div>

  <?php if ($_SESSION['level'] != 'kepala') { ?>
  <!-- Form Update Tahun Ajaran -->
  <div class="col-xs-12" id="form-update-tahun" style="display:none; margin-top:20px;">
    <div class="box box-warning">
      <div class="box-header with-border">
        <h3 class="box-title"><i class='fa fa-refresh'></i> Update Tahun Ajaran Semua Kelas</h3>
      </div>
      <div class="box-body">
        <form method='POST' action=''>
          <table class='table table-condensed table-bordered' style='max-width:500px'>
            <tbody>
              <tr>
                <th width='200px'>Dari Tahun Ajaran Saat Ini</th>
                <td>
                  <?php
                  $thn_aktif = mysql_fetch_array(mysql_query(
                    "SELECT t.nama_tahun FROM rb_kelas k
                     LEFT JOIN rb_tahun_akademik t ON k.id_tahun_akademik = t.id_tahun_akademik
                     WHERE k.id_tahun_akademik IS NOT NULL AND k.id_tahun_akademik != ''
                     GROUP BY k.id_tahun_akademik
                     ORDER BY COUNT(*) DESC
                     LIMIT 1"
                  ));
                  echo "<input type='text' class='form-control' value='" . ($thn_aktif ? $thn_aktif['nama_tahun'] : 'Belum ada data') . "' readonly style='background:#f4f4f4; color:#555;'>";
                  ?>
                </td>
              </tr>
              <tr>
                <th>Ke Tahun Ajaran Baru</th>
                <td>
                  <select name='id_tahun_akademik_mass' class='form-control' required>
                    <option value=''>- Pilih Tahun Ajaran Baru -</option>
                    <?php
                    $thn2 = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                    while ($t2 = mysql_fetch_array($thn2)) {
                      echo "<option value='$t2[id_tahun_akademik]'>$t2[nama_tahun]</option>";
                    }
                    ?>
                  </select>
                </td>
              </tr>
            </tbody>
          </table>
          <div style='margin-top:10px;'>
            <button type='submit' name='mass_update_tahun' class='btn btn-warning' onclick="return confirm('Apakah anda yakin ingin melakukan update tahun ajaran untuk semua kelas?');"><i class='fa fa-check'></i> Submit</button>
            <button type='button' class='btn btn-default' style='margin-left:8px' onclick="document.getElementById('form-update-tahun').style.display='none'; window.scrollTo({top:0,behavior:'smooth'});"><i class='fa fa-times'></i> Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php } ?>

<?php
} elseif ($_GET['act'] == 'edit') {
  if (isset($_POST['update'])) {
    // var_dump($_POST);
    // Validasi input
    if (!empty($_POST['a']) && !empty($_POST['b']) && !empty($_POST['c']) && !empty($_POST['d']) && !empty($_POST['e']) && !empty($_POST['fase']) && isset($_POST['f']) && isset($_POST['id'])) {
      // Sanitize input untuk mencegah SQL injection
      $kode_kelas = mysql_real_escape_string($_POST['a']);
      $nip = mysql_real_escape_string($_POST['b']);
      $kode_jurusan = mysql_real_escape_string($_POST['c']);
      $kode_ruangan = mysql_real_escape_string($_POST['d']);
      $fase = mysql_real_escape_string($_POST['fase']);
      $nama_kelas = mysql_real_escape_string($_POST['e']);
      $aktif = mysql_real_escape_string($_POST['f']);
      $id = mysql_real_escape_string($_POST['id']);
      $id_tahun_akademik = mysql_real_escape_string($_POST['id_tahun_akademik']);

      // Ambil tahun ajaran lama sebelum update untuk menentukan logika sinkronisasi arsip
      $old_data = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_kelas WHERE kode_kelas='$id'"));
      $old_tahun = $old_data['id_tahun_akademik'];

      $query = "UPDATE rb_kelas SET kode_kelas = '$kode_kelas',
                                                  nip = '$nip',
                                                  kode_jurusan = '$kode_jurusan',
                                                  kode_ruangan = '$kode_ruangan',
                                                  fase = '$fase',
                                                  nama_kelas = '$nama_kelas', 
                                                  id_tahun_akademik = '$id_tahun_akademik',
                                                  aktif = '$aktif' WHERE kode_kelas='$id'";
      // Tambahan: tampilkan error MySQL jika query gagal
      if (!mysql_query($query)) {
          die('MySQL Error: ' . mysql_error());
      }
      $result = mysql_query($query);

      // Sinkronisasi arsip walikelas
      if ($result) {
        if ($id_tahun_akademik != '' && $nip != '0' && $nip != '') {
            if ($old_tahun == $id_tahun_akademik) {
                // TAHUN SAMA → update arsip yang ada (cari berdasarkan kode_kelas LAMA)
                $cek = mysql_query("SELECT 1 FROM rb_arsip_walikelas WHERE kode_kelas='$id' AND id_tahun_akademik='$id_tahun_akademik'");
                if (mysql_num_rows($cek) > 0) {
                    mysql_query("UPDATE rb_arsip_walikelas SET nip='$nip', kode_kelas='$kode_kelas' WHERE kode_kelas='$id' AND id_tahun_akademik='$id_tahun_akademik'");
                } else {
                    mysql_query("INSERT INTO rb_arsip_walikelas (kode_kelas, nip, id_tahun_akademik) VALUES ('$kode_kelas', '$nip', '$id_tahun_akademik')");
                }
            } else {
                // TAHUN BEDA → arsip lama tetap, buat arsip baru untuk tahun baru
                $cek = mysql_query("SELECT 1 FROM rb_arsip_walikelas WHERE kode_kelas='$kode_kelas' AND id_tahun_akademik='$id_tahun_akademik'");
                if (mysql_num_rows($cek) > 0) {
                    mysql_query("UPDATE rb_arsip_walikelas SET nip='$nip' WHERE kode_kelas='$kode_kelas' AND id_tahun_akademik='$id_tahun_akademik'");
                } else {
                    mysql_query("INSERT INTO rb_arsip_walikelas (kode_kelas, nip, id_tahun_akademik) VALUES ('$kode_kelas', '$nip', '$id_tahun_akademik')");
                }
            }
        }
        echo "<script>document.location='index.php?view=kelas';</script>";
      } else {
        echo "<script>alert('Gagal Update: " . mysql_error() . "');</script>";
      }
    } else {
      echo "<script>alert('Gagal Menyimpan Perubahan: Semua field harus diisi');</script>";
    }
  }
  $edit = mysql_query("SELECT * FROM rb_kelas a LEFT JOIN rb_guru b ON a.nip=b.nip 
                                  LEFT JOIN rb_jurusan c ON a.kode_jurusan=c.kode_jurusan 
                                    LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan 
                                        where a.kode_kelas='$_GET[id]'");
  $s = mysql_fetch_array($edit);
  echo "<div class='col-md-12'>
                    <div class='box box-info'>
                      <div class='box-header with-border'>
                        <h3 class='box-title'>Edit Data Kelas</h3>
                      </div>
                    <div class='box-body'>
                    <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                      <div class='col-md-12'>
                        <table class='table table-condensed table-bordered'>
                        <tbody>
                          <input type='hidden' name='id' value='$s[kode_kelas]'>
                          <tr><th width='120px' scope='row'>Kode Kelas</th> <td><input type='text' class='form-control' name='a' value='$s[kode_kelas]'> </td></tr>
                           <tr><th scope='row'>Fase</th>           <td><input type='text' value='$s[fase]' class='form-control' name='fase'></td></tr>
                          <tr><th scope='row'>Wali Kelas</th>               <td><select class='form-control' name='b'> 
                                                                                <option value='0' selected>- Pilih Wali Kelas -</option>";
  $wali = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
  while ($a = mysql_fetch_array($wali)) {
    if ($a['nip'] == $s['nip']) {
      echo "<option value='$a[nip]' selected>$a[nama_guru]</option>";
    } else {
      echo "<option value='$a[nip]'>$a[nama_guru]</option>";
    }
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Tahun Akademik</th>         <td><select class='form-control' name='id_tahun_akademik' required> 
                                                                                <option value=''>- Pilih Tahun Akademik -</option>";
  $thn = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  while ($t = mysql_fetch_array($thn)) {
    if ($t['id_tahun_akademik'] == $s['id_tahun_akademik']) {
      echo "<option value='$t[id_tahun_akademik]' selected>$t[nama_tahun]</option>";
    } else {
      echo "<option value='$t[id_tahun_akademik]'>$t[nama_tahun]</option>";
    }
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Jurusan</th>               <td><select class='form-control' name='c'> 
                                                                                <option value='0' selected>- Pilih Jurusan -</option>";
  $jur = mysql_query("SELECT * FROM rb_jurusan");
  while ($a = mysql_fetch_array($jur)) {
    if ($a['kode_jurusan'] == $s['kode_jurusan']) {
      echo "<option value='$a[kode_jurusan]' selected>$a[nama_jurusan]</option>";
    } else {
      echo "<option value='$a[kode_jurusan]'>$a[nama_jurusan]</option>";
    }
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Ruangan</th>               <td><select class='form-control' name='d'> 
                                                                                <option value='0' selected>- Pilih Ruangan -</option>";
  $rua = mysql_query("SELECT * FROM rb_ruangan a JOIN rb_gedung b ON a.kode_gedung=b.kode_gedung ");
  while ($a = mysql_fetch_array($rua)) {
    if ($a['kode_ruangan'] == $s['kode_ruangan']) {
      echo "<option value='$a[kode_ruangan]' selected>$a[nama_gedung] - $a[nama_ruangan]</option>";
    } else {
      echo "<option value='$a[kode_ruangan]'>$a[nama_gedung] - $a[nama_ruangan]</option>";
    }
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Nama Kelas</th>           <td><input type='text' class='form-control' name='e' value='$s[nama_kelas]'></td></tr>
                          <tr><th scope='row'>Aktif</th>                <td>";
  if ($s['aktif'] == 'Ya') {
    echo "<input type='radio' name='f' value='Ya' checked> Ya
                                                                                   <input type='radio' name='f' value='Tidak'> Tidak";
  } else {
    echo "<input type='radio' name='f' value='Ya'> Ya
                                                                                   <input type='radio' name='f' value='Tidak' checked> Tidak";
  }
  echo "</td></tr>
                        </tbody> 
                        </table>
                      </div> 
                    </div>
                    <div class='box-footer'>
                          <button type='submit' name='update' class='btn btn-info'>Update</button>
                         

                          
                        </div>
                    </form>
                  </div>";
} elseif ($_GET['act'] == 'tambah') {
  if (isset($_POST['tambah'])) {
    $nip_tambah = mysql_real_escape_string($_POST['b']);
    $tahun_tambah = mysql_real_escape_string($_POST['id_tahun_akademik']);
    $kode_tambah = mysql_real_escape_string($_POST['a']);

    mysql_query("INSERT INTO rb_kelas (kode_kelas, fase, nip, kode_jurusan, kode_ruangan, nama_kelas, aktif, id_tahun_akademik) 
                 VALUES('$_POST[a]','$_POST[fase]','$_POST[b]','$_POST[c]','$_POST[d]','$_POST[e]','$_POST[f]', '$_POST[id_tahun_akademik]')");
                 
    if ($tahun_tambah != '' && $nip_tambah != '' && $nip_tambah != '0') {
        mysql_query("INSERT INTO rb_arsip_walikelas (kode_kelas, nip, id_tahun_akademik) VALUES ('$kode_tambah', '$nip_tambah', '$tahun_tambah')");
    }
    
    echo "<script>document.location='index.php?view=kelas';</script>";
  }

  echo "<div class='col-md-12'>
                    <div class='box box-info'>
                      <div class='box-header with-border'>
                        <h3 class='box-title'>Tambah Data Kelas</h3>
                      </div>
                    <div class='box-body'>
                    <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                      <div class='col-md-12'>
                        <table class='table table-condensed table-bordered'>
                        <tbody>
                          <tr><th width='120px' scope='row'>Kode Kelas</th> <td><input type='text' class='form-control' name='a'> </td></tr>
                           <tr><th scope='row'>Fase</th>           <td><input type='text' class='form-control' name='fase'></td></tr>
                          <tr><th scope='row'>Wali Kelas</th>               <td><select class='form-control' name='b' id='select_wali_tambah'> 
                                                                                <option value='0' selected>- Pilih Wali Kelas -</option>";
  $wali = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
  while ($a = mysql_fetch_array($wali)) {
    echo "<option value='$a[nip]'>$a[nama_guru]</option>";
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Tahun Akademik</th>         <td><select class='form-control' name='id_tahun_akademik' required> 
                                                                                <option value=''>- Pilih Tahun Akademik -</option>";
  $thn = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  while ($t = mysql_fetch_array($thn)) {
    echo "<option value='$t[id_tahun_akademik]'>$t[nama_tahun]</option>";
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Jurusan</th>               <td><select class='form-control' name='c'> 
                                                                                <option value='0' selected>- Pilih Jurusan -</option>";
  $jur = mysql_query("SELECT * FROM rb_jurusan");
  while ($a = mysql_fetch_array($jur)) {
    echo "<option value='$a[kode_jurusan]'>$a[nama_jurusan]</option>";
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Ruangan</th>               <td><select class='form-control' name='d'> 
                                                                                <option value='0' selected>- Pilih Ruangan -</option>";
  $rua = mysql_query("SELECT * FROM rb_ruangan a JOIN rb_gedung b ON a.kode_gedung=b.kode_gedung ");
  while ($a = mysql_fetch_array($rua)) {
    echo "<option value='$a[kode_ruangan]'>$a[nama_gedung] - $a[nama_ruangan]</option>";
  }
  echo "</select></td></tr>
                          <tr><th scope='row'>Nama Kelas</th>           <td><input type='text' class='form-control' name='e'></td></tr>
                          <tr><th scope='row'>Aktif</th>                <td><input type='radio' name='f' value='Ya' checked> Ya
                                                                                   <input type='radio' name='f' value='Tidak'> Tidak </td></tr>
                        </tbody>
                        </table>
                      </div>
                    </div>
                    <div class='box-footer'>
                          <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                          <a href='index.php?view=kelas' class='btn btn-default pull-right'>Cancel</a>
                          
                        </div>
                    </form>
                  </div>";
}

?>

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
<script>
function confirmUpdateTahun(e, form) {
    e.preventDefault();
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Apakah Anda Yakin?',
            text: 'Ini akan mengubah tahun akademik untuk semua kelas!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Ubah Semua!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    } else {
        if (confirm('Ini akan mengubah tahun akademik untuk semua kelas! Yakin?')) {
            form.submit();
        }
    }
}
</script>