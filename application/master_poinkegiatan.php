<?php if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Master Poin Kinerja Guru</h3>
        <?php if ($_SESSION['level'] != 'kepala') { ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=masterpoinkinerja&act=tambah'>Tambahkan Data</a>
        <?php } ?>
      </div>
      <div class="box-body">
        <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Nama Kegiatan</th>
                <th>Poin</th>
                <th>Tipe Input</th>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                  <th style='width:70px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("SELECT * FROM rb_master_poin_kinerja ORDER BY id_poin DESC");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                // Cek apakah sudah ada guru yang menginput poin ini
                $cek_poin_exist = mysql_fetch_array(mysql_query("SELECT COUNT(*) as total FROM rb_guru_poin_kinerja WHERE id_poin='$r[id_poin]'"));
                $ada_poin = ($cek_poin_exist && $cek_poin_exist['total'] > 0) ? 1 : 0;
                
                echo "<tr>
                        <td>$no</td>
                        <td>$r[nama_kegiatan]</td>
                        <td>$r[poin]</td>
                        <td>$r[tipe_input]</td>";
                if ($_SESSION['level'] != 'kepala') {
                  if ($r['tipe_input'] == 'Sistem') {
                    echo "<td><center>
                            <a class='btn btn-success btn-xs' title='Edit Data' href='javascript:void(0)' onclick=\"editSistem('$r[id_poin]')\"><span class='glyphicon glyphicon-edit'></span></a>
                            <a class='btn btn-danger btn-xs' title='Delete Data' href='javascript:void(0)' onclick=\"hapusKegiatan('$r[id_poin]', 'sistem', $ada_poin)\"><span class='glyphicon glyphicon-remove'></span></a>
                          </center></td>";
                  } else {
                    echo "<td><center>
                            <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=masterpoinkinerja&act=edit&id=$r[id_poin]'><span class='glyphicon glyphicon-edit'></span></a>
                            <a class='btn btn-danger btn-xs' title='Delete Data' href='javascript:void(0)' onclick=\"hapusKegiatan('$r[id_poin]', 'manual', $ada_poin)\"><span class='glyphicon glyphicon-remove'></span></a>
                          </center></td>";
                  }
                }
                echo "</tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

<?php 
} elseif ($_GET['act'] == 'tambah') {
  if (isset($_POST['tambah'])) {
    mysql_query("INSERT INTO rb_master_poin_kinerja (nama_kegiatan, poin, tipe_input) VALUES('$_POST[a]','$_POST[b]','$_POST[c]')");
    echo "<script>document.location='index.php?view=masterpoinkinerja';</script>";
  }
?>
  <div class="col-md-12">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Tambah Data Poin Kinerja</h3>
      </div>
      <div class="box-body">
        <form method="POST" class="form-horizontal" action="" enctype="multipart/form-data">
          <div class="col-md-12">
            <table class="table table-condensed table-bordered">
              <tbody>
                <tr>
                  <th width="120px" scope="row">Nama Kegiatan</th>
                  <td><input type="text" class="form-control" name="a" required></td>
                </tr>
                <tr>
                  <th scope="row">Poin</th>
                  <td><input type="number" class="form-control" name="b" required></td>
                </tr>
                <tr>
                  <th scope="row">Tipe Input</th>
                  <td>
                    <select class="form-control" name="c" required>
                      <option value="Sistem">Sistem (Otomatis)</option>
                      <option value="Manual">Manual</option>
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="box-footer">
            <button type="submit" name="tambah" class="btn btn-info">Tambahkan</button>
            <a href="index.php?view=masterpoinkinerja"><button type="button" class="btn btn-default pull-right">Cancel</button></a>
          </div>
        </form>
      </div>
    </div>
  </div>

<?php
} elseif ($_GET['act'] == 'edit') {
  if (isset($_POST['update'])) {
    mysql_query("UPDATE rb_master_poin_kinerja SET nama_kegiatan = '$_POST[a]', poin = '$_POST[b]', tipe_input = '$_POST[c]' WHERE id_poin = '$_POST[id]'");
    echo "<script>document.location='index.php?view=masterpoinkinerja';</script>";
  }
  $edit = mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE id_poin='$_GET[id]'");
  $s = mysql_fetch_array($edit);
?>
  <div class="col-md-12">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Edit Data Poin Kinerja</h3>
      </div>
      <div class="box-body">
        <form method="POST" class="form-horizontal" action="" enctype="multipart/form-data">
          <div class="col-md-12">
            <table class="table table-condensed table-bordered">
              <tbody>
                <input type="hidden" name="id" value="<?php echo $s['id_poin']; ?>">
                <tr>
                  <th width="120px" scope="row">Nama Kegiatan</th>
                  <td><input type="text" class="form-control" name="a" value="<?php echo $s['nama_kegiatan']; ?>" required></td>
                </tr>
                <tr>
                  <th scope="row">Poin</th>
                  <td><input type="number" class="form-control" name="b" value="<?php echo $s['poin']; ?>" required></td>
                </tr>
                <tr>
                  <th scope="row">Tipe Input</th>
                  <td>
                    <select class="form-control" name="c" required>
                      <option value="Sistem" <?php if($s['tipe_input']=='Sistem'){ echo 'selected'; } ?>>Sistem (Otomatis)</option>
                      <option value="Manual" <?php if($s['tipe_input']=='Manual'){ echo 'selected'; } ?>>Manual</option>
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="box-footer">
            <button type="submit" name="update" class="btn btn-info">Update</button>
            <a href="index.php?view=masterpoinkinerja"><button type="button" class="btn btn-default pull-right">Cancel</button></a>
          </div>
        </form>
      </div>
    </div>
  </div>

<?php 
} elseif ($_GET['act'] == 'hapus') {
  mysql_query("DELETE FROM rb_master_poin_kinerja WHERE id_poin='$_GET[id]'");
  echo "<script>document.location='index.php?view=masterpoinkinerja';</script>";
}
?>

<script>
function editSistem(id) {
    Swal.fire({
        title: 'Peringatan!',
        text: 'Apakah anda ingin mengubah data yang tipe inputnya Sistem? Jika diubah maka semua poin yang tipe inputnya Sistem akan tidak berjalan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, ubah!',
        cancelButtonText: 'Batal'
    }).then(function(result) {
        if (result.isConfirmed) {
            document.location = 'index.php?view=masterpoinkinerja&act=edit&id=' + id;
        }
    });
}

function hapusKegiatan(id, tipe, ada_poin) {
    let titleMsg = 'Peringatan!';
    let textMsg = '';
    
    if (ada_poin === 1) {
        textMsg = 'Apakah yakin ingin anda hapus? karna sudah ada guru yang menginput poin tersebut.';
    } else {
        if (tipe === 'sistem') {
            textMsg = 'Apakah yakin ingin anda hapus? Sudah ada guru yang menginput poin tersebut.';
        } else {
            titleMsg = 'Apakah yakin ingin anda hapus?';
            textMsg = 'Sudah ada guru yang menginput poin tersebut.';
        }
    }

    Swal.fire({
        title: titleMsg,
        text: textMsg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
    }).then(function(result) {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Anda tidak bisa menghapus data ini.',
                text: 'Karna data tersebut tidak bisa Anda hapus.',
                icon: 'error',
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            });
        }
    });
}
</script>
