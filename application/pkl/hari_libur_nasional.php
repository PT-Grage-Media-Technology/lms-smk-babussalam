<?php if ($_GET['act']==''){ ?> 
    <div class="col-xs-12">  
      <div class="box">
        <div class="box-header">
          <h3 class="box-title">Hari Libur Nasional</h3>
          <?php if($_SESSION['level']!='kepala'){ ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=hari_libur_nasional&act=tambah'>Tambahkan Data</a>
          <?php } ?>
        </div><!-- /.box-header -->

        <div class="box-body">
          <?php
            // Auto add column if not exists to prevent error
            $check_col = mysql_query("SHOW COLUMNS FROM hari_libur_nasional LIKE 'id_tahun_akademik'");
            if($check_col && mysql_num_rows($check_col) == 0){
                mysql_query("ALTER TABLE hari_libur_nasional ADD id_tahun_akademik VARCHAR(10) NULL");
            }
          ?>
          <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
            <input type="hidden" name="view" value="hari_libur_nasional">
            <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
                <?php 
                    echo "<option value=''>- Semua Tahun Akademik -</option>";
                    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                    while ($k = mysql_fetch_array($tahun)){
                      if (isset($_GET['tahun']) && $_GET['tahun']==$k['id_tahun_akademik']){
                        echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
                      }else{
                        echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
                      }
                    }
                ?>
            </select>
          </form>
          <br><br>
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Nama Libur</th>
                <th>Tanggal</th>
                <th>Tahun Akademik</th>
                <th>Keterangan</th>
                <?php if($_SESSION['level']!='kepala'){ ?>
                <th style='width:70px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
          <?php 
            if (isset($_GET['tahun']) AND $_GET['tahun']!=''){
              $tampil = mysql_query("SELECT a.*, b.nama_tahun FROM hari_libur_nasional a LEFT JOIN rb_tahun_akademik b ON a.id_tahun_akademik=b.id_tahun_akademik WHERE a.id_tahun_akademik='".mysql_real_escape_string($_GET['tahun'])."' ORDER BY a.tanggal DESC");
            }else{
              $tampil = mysql_query("SELECT a.*, b.nama_tahun FROM hari_libur_nasional a LEFT JOIN rb_tahun_akademik b ON a.id_tahun_akademik=b.id_tahun_akademik ORDER BY a.tanggal DESC");
            }
            $no = 1;
            while($r=mysql_fetch_array($tampil)){
              $nama_tahun = $r['nama_tahun'] ? $r['nama_tahun'] : '-';
              echo "<tr>
                      <td>$no</td>
                      <td>".$r['nama_libur']."</td>
                      <td>".date('d-m-Y', strtotime($r['tanggal']))."</td>
                      <td>".$nama_tahun."</td>
                      <td>".$r['keterangan']."</td>
                    ";
                      if($_SESSION['level']!='kepala'){
                echo "<td><center>
                        <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=hari_libur_nasional&act=edit&id=".$r['id']."'><span class='glyphicon glyphicon-edit'></span></a>
                        <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=hari_libur_nasional&hapus=".$r['id']."' onclick=\"return confirm('Yakin ingin menghapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                      </center></td>";
                      }
                    echo "</tr>";
                $no++;
            }

            if (isset($_GET['hapus'])){
                mysql_query("DELETE FROM hari_libur_nasional WHERE id='".$_GET['hapus']."'");
                echo "<script>document.location='index.php?view=hari_libur_nasional';</script>";
            }
          ?>
            </tbody>
          </table>
        </div><!-- /.box-body -->
      </div><!-- /.box -->
    </div>

<?php
}elseif($_GET['act']=='edit'){
    if (isset($_POST['update'])){
        mysql_query("UPDATE hari_libur_nasional SET 
                        nama_libur='".$_POST['nama_libur']."',
                        tanggal='".$_POST['tanggal']."',
                        id_tahun_akademik='".$_POST['id_tahun_akademik']."',
                        keterangan='".$_POST['keterangan']."'
                     WHERE id='".$_POST['id']."'") 
        or die(mysql_error());

        echo "<script>document.location='index.php?view=hari_libur_nasional';</script>";
    }

    $edit = mysql_query("SELECT * FROM hari_libur_nasional WHERE id='".$_GET['id']."'");
    $s = mysql_fetch_array($edit);

    echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Hari Libur Nasional</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <input type='hidden' name='id' value='".$s['id']."'>
                    <tr><th width='150px'>Nama Libur</th> 
                        <td><input type='text' class='form-control' name='nama_libur' value='".$s['nama_libur']."' required></td></tr>
                    <tr><th>Tanggal</th> 
                        <td><input type='date' class='form-control' name='tanggal' value='".$s['tanggal']."' required></td></tr>
                    <tr><th>Tahun Akademik</th> 
                        <td><select name='id_tahun_akademik' class='form-control' required>
                            <option value=''>- Pilih Tahun Akademik -</option>";
                            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                            while ($k = mysql_fetch_array($tahun)){
                              if ($s['id_tahun_akademik']==$k['id_tahun_akademik']){
                                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
                              }else{
                                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
                              }
                            }
                        echo "</select></td></tr>
                    <tr><th>Keterangan</th> 
                        <td><textarea class='form-control' name='keterangan'>".$s['keterangan']."</textarea></td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=hari_libur_nasional'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
              </div>
              </form>
            </div>";

}elseif($_GET['act']=='tambah'){

    if (isset($_POST['tambah'])) {
        mysql_query("INSERT INTO hari_libur_nasional (nama_libur, tanggal, id_tahun_akademik, keterangan) 
                     VALUES ('".$_POST['nama_libur']."','".$_POST['tanggal']."','".$_POST['id_tahun_akademik']."','".$_POST['keterangan']."')") 
        or die(mysql_error());
    
        echo "<script>document.location='index.php?view=hari_libur_nasional';</script>";
    }
    
    echo"<div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Tambah Hari Libur Nasional</h3>
        </div>
        <div class='box-body'>
          <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
            <div class='col-md-12'>
              <table class='table table-condensed table-bordered'>
                <tbody>
                  <tr><th width='150px'>Nama Libur</th> 
                      <td><input type='text' class='form-control' name='nama_libur' required></td></tr>
                  <tr><th>Tanggal</th> 
                      <td><input type='date' class='form-control' name='tanggal' required></td></tr>
                  <tr><th>Tahun Akademik</th> 
                      <td><select name='id_tahun_akademik' class='form-control' required>
                          <option value=''>- Pilih Tahun Akademik -</option>";
                          $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                          while ($k = mysql_fetch_array($tahun)){
                            echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
                          }
                      echo "</select></td></tr>
                  <tr><th>Keterangan</th> 
                      <td><textarea class='form-control' name='keterangan'></textarea></td></tr>
                </tbody>
              </table>
            </div>
        </div>
        <div class='box-footer'>
          <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
          <a href='index.php?view=hari_libur_nasional'>
            <button type='button' class='btn btn-default pull-right'>Cancel</button>
          </a>
        </div>
        </form>
      </div>
    </div>";
}
?>
