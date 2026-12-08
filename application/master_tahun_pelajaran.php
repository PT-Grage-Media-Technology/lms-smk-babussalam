<?php
// Auto-create table & columns on first run
@mysql_query("CREATE TABLE IF NOT EXISTS rb_tahun_pelajaran (id_tahun_pelajaran INT(11) NOT NULL AUTO_INCREMENT, nama_tahun VARCHAR(50) NOT NULL, keterangan VARCHAR(255) DEFAULT NULL, aktif ENUM('Ya','Tidak') DEFAULT 'Tidak', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id_tahun_pelajaran)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
@mysql_query("ALTER TABLE rb_kelas ADD COLUMN id_tahun_pelajaran INT(11) DEFAULT NULL");
@mysql_query("ALTER TABLE rb_arsip_walikelas ADD COLUMN id_tahun_pelajaran INT(11) DEFAULT NULL");
if ($_GET['act'] == '') {
    if (isset($_GET['hapus'])) {
        mysql_query("DELETE FROM rb_tahun_pelajaran WHERE id_tahun_pelajaran='$_GET[hapus]'");
        echo "<script>document.location='index.php?view=tahunpelajaran';</script>";
    }
    if (isset($_GET['setaktif'])) {
        mysql_query("UPDATE rb_tahun_pelajaran SET aktif='Tidak'");
        mysql_query("UPDATE rb_tahun_pelajaran SET aktif='Ya' WHERE id_tahun_pelajaran='$_GET[setaktif]'");
        echo "<script>document.location='index.php?view=tahunpelajaran';</script>";
    }
?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Tahun Pelajaran</h3>
        <?php if ($_SESSION['level'] != 'kepala') { ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=tahunpelajaran&act=tambah'>Tambahkan Data</a>
        <?php } ?>
      </div>
      <div class="box-body">
        <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Nama Tahun Pelajaran</th>
                <th>Keterangan</th>
                <th>Aktif</th>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                  <th style='width:120px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("SELECT * FROM rb_tahun_pelajaran ORDER BY id_tahun_pelajaran DESC");
              $no = 1;
              if ($tampil && mysql_num_rows($tampil) > 0) {
                  while ($r = mysql_fetch_array($tampil)) {
                      $badge = ($r['aktif'] == 'Ya') ? "<span class='label label-success'>Aktif</span>" : "<span class='label label-default'>Tidak Aktif</span>";
                      echo "<tr><td>$no</td><td><strong>$r[nama_tahun]</strong></td><td>$r[keterangan]</td><td>$badge</td>";
                      if ($_SESSION['level'] != 'kepala') {
                          echo "<td><center>
                              <a class='btn btn-success btn-xs' title='Edit' href='index.php?view=tahunpelajaran&act=edit&id=$r[id_tahun_pelajaran]'><span class='glyphicon glyphicon-edit'></span></a>
                              <a class='btn btn-warning btn-xs' title='Set Aktif' href='index.php?view=tahunpelajaran&setaktif=$r[id_tahun_pelajaran]' onclick=\"return confirm('Set ini sebagai tahun pelajaran aktif?')\"><span class='glyphicon glyphicon-ok'></span></a>
                              <a class='btn btn-danger btn-xs' title='Hapus' href='index.php?view=tahunpelajaran&hapus=$r[id_tahun_pelajaran]' onclick=\"return confirm('Yakin hapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                          </center></td>";
                      }
                      echo "</tr>";
                      $no++;
                  }
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php
} elseif ($_GET['act'] == 'edit') {
    if (isset($_POST['update'])) {
        $nama  = mysql_real_escape_string($_POST['nama_tahun']);
        $ket   = mysql_real_escape_string($_POST['keterangan']);
        $aktif = mysql_real_escape_string($_POST['aktif']);
        $id    = mysql_real_escape_string($_POST['id']);
        mysql_query("UPDATE rb_tahun_pelajaran SET nama_tahun='$nama', keterangan='$ket', aktif='$aktif' WHERE id_tahun_pelajaran='$id'");
        echo "<script>document.location='index.php?view=tahunpelajaran';</script>";
    }
    $edit = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_pelajaran WHERE id_tahun_pelajaran='$_GET[id]'"));
?>
  <div class='col-md-6'>
    <div class='box box-info'>
      <div class='box-header with-border'><h3 class='box-title'>Edit Data Tahun Pelajaran</h3></div>
      <div class='box-body'>
        <form method='POST'>
          <input type='hidden' name='id' value='<?php echo $edit['id_tahun_pelajaran']; ?>'>
          <table class='table table-condensed table-bordered'>
            <tbody>
              <tr><th width='160px'>Nama Tahun Pelajaran</th><td><input type='text' class='form-control' name='nama_tahun' value='<?php echo $edit['nama_tahun']; ?>' required placeholder='Contoh: 2024/2025 Ganjil'></td></tr>
              <tr><th>Keterangan</th><td><input type='text' class='form-control' name='keterangan' value='<?php echo $edit['keterangan']; ?>'></td></tr>
              <tr><th>Aktif</th><td>
                <label><input type='radio' name='aktif' value='Ya' <?php if($edit['aktif']=='Ya') echo 'checked'; ?>> Ya</label>&nbsp;&nbsp;
                <label><input type='radio' name='aktif' value='Tidak' <?php if($edit['aktif']!='Ya') echo 'checked'; ?>> Tidak</label>
              </td></tr>
            </tbody>
          </table>
          <div class='box-footer'>
            <button type='submit' name='update' class='btn btn-info'>Update</button>
            <a href='index.php?view=tahunpelajaran' class='btn btn-default pull-right'>Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php
} elseif ($_GET['act'] == 'tambah') {
    if (isset($_POST['tambah'])) {
        $nama  = mysql_real_escape_string($_POST['nama_tahun']);
        $ket   = mysql_real_escape_string($_POST['keterangan']);
        $aktif = mysql_real_escape_string($_POST['aktif']);
        mysql_query("INSERT INTO rb_tahun_pelajaran (nama_tahun, keterangan, aktif) VALUES ('$nama','$ket','$aktif')");
        echo "<script>document.location='index.php?view=tahunpelajaran';</script>";
    }
?>
  <div class='col-md-6'>
    <div class='box box-info'>
      <div class='box-header with-border'><h3 class='box-title'>Tambah Data Tahun Pelajaran</h3></div>
      <div class='box-body'>
        <form method='POST'>
          <table class='table table-condensed table-bordered'>
            <tbody>
              <tr><th width='160px'>Nama Tahun Pelajaran</th><td><input type='text' class='form-control' name='nama_tahun' required placeholder='Contoh: 2025/2026'></td></tr>
              <tr><th>Keterangan</th><td><input type='text' class='form-control' name='keterangan' placeholder='Opsional'></td></tr>
              <tr><th>Aktif</th><td>
                <label><input type='radio' name='aktif' value='Ya'> Ya</label>&nbsp;&nbsp;
                <label><input type='radio' name='aktif' value='Tidak' checked> Tidak</label>
              </td></tr>
            </tbody>
          </table>
          <div class='box-footer'>
            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
            <a href='index.php?view=tahunpelajaran' class='btn btn-default pull-right'>Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php } ?>