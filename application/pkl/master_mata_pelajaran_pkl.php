<?php if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Mata Pelajaran PKL</h3>
        <?php if ($_SESSION['level'] != 'kepala') { ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=master_mapel_pkl&act=tambah'>Tambahkan Data</a>
        <?php } ?>
      </div><!-- /.box-header -->

      <div class="box-body">
        <table id="example1" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:40px'>No</th>
              <th>Nama Mata Pelajaran</th>
              <?php if ($_SESSION['level'] != 'kepala') { ?>
                <th style='width:70px'>Action</th>
              <?php } ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $tampil = mysql_query("SELECT * FROM rb_mata_pelajaran_pkl ORDER BY id_mapel_pkl DESC");
            $no = 1;
            while ($r = mysql_fetch_array($tampil)) {
              echo "<tr>
                      <td>$no</td>
                      <td>" . $r['nama_mapel'] . "</td>
                    ";
              if ($_SESSION['level'] != 'kepala') {
                echo "<td><center>
                        <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=master_mapel_pkl&act=edit&id=" . $r['id_mapel_pkl'] . "'><span class='glyphicon glyphicon-edit'></span></a>
                        <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=master_mapel_pkl&hapus=" . $r['id_mapel_pkl'] . "' onclick=\"return confirm('Yakin ingin menghapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                      </center></td>";
              }
              echo "</tr>";
              $no++;
            }

            if (isset($_GET['hapus'])) {
              mysql_query("DELETE FROM rb_mata_pelajaran_pkl WHERE id_mapel_pkl='" . $_GET['hapus'] . "'");
              echo "<script>document.location='index.php?view=master_mapel_pkl';</script>";
            }
            ?>
          </tbody>
        </table>
      </div><!-- /.box-body -->
    </div><!-- /.box -->
  </div>

  <?php
} elseif ($_GET['act'] == 'edit') {
  if (isset($_POST['update'])) {
    mysql_query("UPDATE rb_mata_pelajaran_pkl SET 
                        nama_mapel='" . $_POST['nama_mapel'] . "'
                     WHERE id_mapel_pkl='" . $_POST['id'] . "'")
      or die(mysql_error());

    echo "<script>document.location='index.php?view=master_mapel_pkl';</script>";
  }

  $edit = mysql_query("SELECT * FROM rb_mata_pelajaran_pkl WHERE id_mapel_pkl='" . $_GET['id'] . "'");
  $s = mysql_fetch_array($edit);

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Mata Pelajaran PKL</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <input type='hidden' name='id' value='" . $s['id_mapel_pkl'] . "'>
                    <tr><th width='150px'>Nama Mapel</th> 
                        <td><input type='text' class='form-control' name='nama_mapel' value='" . $s['nama_mapel'] . "' required></td></tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=master_mapel_pkl'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
              </div>
              </form>
            </div>";

} elseif ($_GET['act'] == 'tambah') {

  if (isset($_POST['tambah'])) {
    mysql_query("INSERT INTO rb_mata_pelajaran_pkl (nama_mapel) 
      VALUES ('" . $_POST['nama_mapel'] . "')")
      or die(mysql_error());

    echo "<script>document.location='index.php?view=master_mapel_pkl';</script>";
  }





  echo "<div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Tambah Mata Pelajaran PKL</h3>
        </div>
        <div class='box-body'>
          <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
            <div class='col-md-12'>
              <table class='table table-condensed table-bordered'>
                <tbody>
                  <tr><th width='150px'>Nama Mapel</th> 
                      <td><input type='text' class='form-control' name='nama_mapel' required></td></tr>
                </tbody>
              </table>
            </div>
        </div>
        <div class='box-footer'>
          <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
          <a href='index.php?view=master_mapel_pkl'>
            <button type='button' class='btn btn-default pull-right'>Cancel</button>
          </a>
        </div>
        </form>
      </div>
    </div>";
}
?>