<?php if ($_GET['act']==''){ ?> 
    <div class="col-xs-12">  
      <div class="box">
        <div class="box-header">
          <h3 class="box-title">Data Industri Mitra</h3>
          <?php if($_SESSION['level']!='kepala'){ ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=industrimitra&act=tambah'>Tambahkan Data</a>
          <?php } ?> 
        </div><!-- /.box-header -->
        <div class="box-body">
          <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:30px'>No</th>
                <th>Nama Perusahaan</th>
                <th>Bidang Usaha</th>
                <th>Alamat</th>
                <th>Kontak Person</th>
                <th>No Telp</th>
                <th>Email</th>
                <th>Kerjasama</th>
                <th>Status</th>
                <?php if($_SESSION['level']!='kepala'){ ?>
                <th style='width:70px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
          <?php 
            $tampil = mysql_query("SELECT * FROM industri_mitra ORDER BY id_industri_mitra DESC");
            $no = 1;
            while($r=mysql_fetch_array($tampil)){
            echo "<tr><td>$no</td>
                      <td>$r[nama_perusahaan]</td>
                      <td>$r[bidang_usaha]</td>
                      <td>$r[alamat]</td>
                      <td>$r[kontak_person]</td>
                      <td>$r[no_telp]</td>
                      <td>$r[email]</td>
                      <td>".date('d-m-Y', strtotime($r['kerjasama_mulai']))." s/d ".date('d-m-Y', strtotime($r['kerjasama_selesai']))."</td>
                      <td>".(($r['status'] == 1) ? 'Aktif' : 'Tidak Aktif')."</td>";
                      if($_SESSION['level']!='kepala'){
                echo "<td><center>
                        <a class='btn btn-primary btn-xs' title='Detail Data' href='?view=industrimitra&act=detail&id=$r[id_industri_mitra]'><span class='glyphicon glyphicon-search'></span></a>
                        <a class='btn btn-success btn-xs' title='Edit Data' href='?view=industrimitra&act=edit&id=$r[id_industri_mitra]'><span class='glyphicon glyphicon-edit'></span></a>
                        <a class='btn btn-danger btn-xs' title='Delete Data' href='?view=industrimitra&hapus=$r[id_industri_mitra]' onclick=\"return confirm('Yakin hapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                      </center></td>";
                      }
                    echo "</tr>";
              $no++;
              }
              if (isset($_GET['hapus'])){
                  mysql_query("DELETE FROM industri_mitra where id_industri_mitra='$_GET[hapus]'");
                  echo "<script>document.location='index.php?view=industrimitra';</script>";
              }
          ?>
            </tbody>
          </table>
          </div>
        </div><!-- /.box-body -->
      </div><!-- /.box -->
    </div>

<?php 
}elseif($_GET['act']=='tambah'){
    if (isset($_POST['tambah'])){
        mysql_query("INSERT INTO industri_mitra (nama_perusahaan,bidang_usaha,alamat,kontak_person,no_telp,email,website,deskripsi,kerjasama_mulai,kerjasama_selesai,status) 
             VALUES ('".$_POST['a']."','".$_POST['b']."','".$_POST['c']."','".$_POST['d']."','".$_POST['e']."','".$_POST['f']."','".$_POST['g']."','".$_POST['h']."','".$_POST['i']."','".$_POST['j']."','".$_POST['k']."')") 
        or die(mysql_error());

        echo "<script>document.location='index.php?view=industrimitra';</script>";
    }

    echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Data Industri Mitra</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th>Nama Perusahaan</th><td><input type='text' class='form-control' name='a' required></td></tr>
                    <tr><th>Bidang Usaha</th><td><input type='text' class='form-control' name='b' required></td></tr>
                    <tr><th>Alamat</th><td><textarea class='form-control' name='c' required></textarea></td></tr>
                    <tr><th>Kontak Person</th><td><input type='text' class='form-control' name='d' required></td></tr>
                    <tr><th>No Telp</th><td><input type='text' class='form-control' name='e' required></td></tr>
                    <tr><th>Email</th><td><input type='email' class='form-control' name='f'></td></tr>
                    <tr><th>Website</th><td><input type='text' class='form-control' name='g'></td></tr>
                    <tr><th>Deskripsi</th><td><textarea class='form-control' name='h'></textarea></td></tr>
                    <tr><th>Kerjasama Mulai</th><td><input type='date' class='form-control' name='i' required></td></tr>
                    <tr><th>Kerjasama Selesai</th><td><input type='date' class='form-control' name='j' required></td></tr>
                    <tr><th>Status</th><td>
                        <input type='radio' name='k' value='1' checked> Aktif
                        <input type='radio' name='k' value='0'> Nonaktif
                    </td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=industrimitra'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
              </div>
              </form>
            </div>";
}elseif($_GET['act']=='edit'){
    if (isset($_POST['update'])){
        mysql_query("UPDATE industri_mitra SET 
                        nama_perusahaan='$_POST[a]',
                        bidang_usaha='$_POST[b]',
                        alamat='$_POST[c]',
                        kontak_person='$_POST[d]',
                        no_telp='$_POST[e]',
                        email='$_POST[f]',
                        website='$_POST[g]',
                        deskripsi='$_POST[h]',
                        kerjasama_mulai='$_POST[i]',
                        kerjasama_selesai='$_POST[j]',
                        status='$_POST[k]'
                    where id_industri_mitra='$_POST[id]'") 
        or die(mysql_error());

        echo "<script>document.location='index.php?view=industrimitra';</script>";
    }
    $edit = mysql_query("SELECT * FROM industri_mitra where id_industri_mitra='$_GET[id]'");
    $s = mysql_fetch_array($edit);

    echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Data Industri Mitra</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <input type='hidden' name='id' value='$s[id_industri_mitra]'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th>Nama Perusahaan</th><td><input type='text' class='form-control' name='a' value='$s[nama_perusahaan]' required></td></tr>
                    <tr><th>Bidang Usaha</th><td><input type='text' class='form-control' name='b' value='$s[bidang_usaha]' required></td></tr>
                    <tr><th>Alamat</th><td><textarea class='form-control' name='c' required>$s[alamat]</textarea></td></tr>
                    <tr><th>Kontak Person</th><td><input type='text' class='form-control' name='d' value='$s[kontak_person]' required></td></tr>
                    <tr><th>No Telp</th><td><input type='text' class='form-control' name='e' value='$s[no_telp]' required></td></tr>
                    <tr><th>Email</th><td><input type='email' class='form-control' name='f' value='$s[email]'></td></tr>
                    <tr><th>Website</th><td><input type='text' class='form-control' name='g' value='$s[website]'></td></tr>
                    <tr><th>Deskripsi</th><td><textarea class='form-control' name='h'>$s[deskripsi]</textarea></td></tr>
                    <tr><th>Kerjasama Mulai</th><td><input type='date' class='form-control' name='i' value='$s[kerjasama_mulai]' required></td></tr>
                    <tr><th>Kerjasama Selesai</th><td><input type='date' class='form-control' name='j' value='$s[kerjasama_selesai]' required></td></tr>
                    <tr><th>Status</th><td>";
                        if ($s['status']==1){
                            echo "<input type='radio' name='k' value='1' checked> Aktif
                                  <input type='radio' name='k' value='0'> Nonaktif";
                        }else{
                            echo "<input type='radio' name='k' value='1'> Aktif
                                  <input type='radio' name='k' value='0' checked> Nonaktif";
                        }
                    echo "</td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=industrimitra'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
              </div>
              </form>
            </div>";

}elseif($_GET['act']=='detail'){
    $edit = mysql_query("SELECT * FROM industri_mitra where id_industri_mitra='$_GET[id]'") 
        or die(mysql_error());
    $s = mysql_fetch_array($edit);
    echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Detail Data Industri Mitra</h3>
                </div>
              <div class='box-body'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <tr><th>Nama Perusahaan</th><td>$s[nama_perusahaan]</td></tr>
                    <tr><th>Bidang Usaha</th><td>$s[bidang_usaha]</td></tr>
                    <tr><th>Alamat</th><td>$s[alamat]</td></tr>
                    <tr><th>Kontak Person</th><td>$s[kontak_person]</td></tr>
                    <tr><th>No Telp</th><td>$s[no_telp]</td></tr>
                    <tr><th>Email</th><td>$s[email]</td></tr>
                    <tr><th>Website</th><td>$s[website]</td></tr>
                    <tr><th>Deskripsi</th><td>$s[deskripsi]</td></tr>
                    <tr><th>Kerjasama Mulai</th><td>".date('d-m-Y', strtotime($s['kerjasama_mulai']))."</td></tr>
                    <tr><th>Kerjasama Selesai</th><td>".date('d-m-Y', strtotime($s['kerjasama_selesai']))."</td></tr>
                    <tr><th>Status</th><td>".(($s['status'] == 1) ? 'Aktif' : 'Tidak Aktif')."</td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <a href='index.php?view=industrimitra'><button type='button' class='btn btn-default pull-right'>Kembali</button></a>
              </div>
            </div>";
}
?>

<style>
    .table-responsive {
        overflow-x: auto;
    }
    @media (min-width: 768px) {
        .table-responsive {
            overflow-x: visible;
        }
    }
</style>