<?php if ($_GET['act'] == '') { ?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Data Ekstrakurikuler</h3>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                    <a class='pull-right btn btn-primary btn-sm' href='index.php?view=master_ekstrakulikuler&act=tambah'>Tambahkan Data</a>
                <?php } ?>
            </div><!-- /.box-header -->

            <div class="box-body">
                <table id="example1" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style='width:40px'>No</th>
                            <th>Nama Ekstrakurikuler</th>
                            <th>Keterangan</th>
                            <th>Dibuat Pada</th>
                            <?php if ($_SESSION['level'] != 'kepala') { ?>
                                <th style='width:70px'>Action</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tampil = mysql_query("SELECT * FROM rb_ekstrakulikuler ORDER BY id_ekstrakulikuler DESC");
                        $no = 1;
                        while ($r = mysql_fetch_array($tampil)) {
                            echo "<tr>
                                    <td>$no</td>
                                    <td>$r[nama_ekstrakulikuler]</td>
                                    <td>$r[keterangan]</td>
                                    <td>$r[created_at]</td>";
                            if ($_SESSION['level'] != 'kepala') {
                                echo "<td><center>
                                    <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=master_ekstrakulikuler&act=edit&id=$r[id_ekstrakulikuler]'><span class='glyphicon glyphicon-edit'></span></a>
                                    <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=master_ekstrakulikuler&hapus=$r[id_ekstrakulikuler]' onclick=\"return confirm('Yakin ingin menghapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                                </center></td>";
                            }
                            echo "</tr>";
                            $no++;
                        }

                        if (isset($_GET['hapus'])) {
                            mysql_query("DELETE FROM rb_ekstrakulikuler WHERE id_ekstrakulikuler='$_GET[hapus]'");
                            echo "<script>document.location='index.php?view=master_ekstrakulikuler';</script>";
                        }
                        ?>
                    </tbody>
                </table>
            </div><!-- /.box-body -->
        </div><!-- /.box -->
    </div>

<?php
// ================= EDIT =================
} elseif ($_GET['act'] == 'edit') {
    if (isset($_POST['update'])) {
        mysql_query("UPDATE rb_ekstrakulikuler SET 
                        nama_ekstrakulikuler='$_POST[nama_ekstrakulikuler]',
                        keterangan='$_POST[keterangan]'
                     WHERE id_ekstrakulikuler='$_POST[id]'") or die(mysql_error());
        echo "<script>document.location='index.php?view=master_ekstrakulikuler';</script>";
    }

    $edit = mysql_query("SELECT * FROM rb_ekstrakulikuler WHERE id_ekstrakulikuler='$_GET[id]'");
    $s = mysql_fetch_array($edit);

    echo "<div class='col-md-12'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Edit Data Ekstrakurikuler</h3>
                </div>
                <div class='box-body'>
                <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                    <div class='col-md-12'>
                        <table class='table table-condensed table-bordered'>
                            <tbody>
                                <input type='hidden' name='id' value='$s[id_ekstrakulikuler]'>

                                <tr>
                                    <th width='150px'>Nama Ekstrakurikuler</th>
                                    <td><input type='text' class='form-control' name='nama_ekstrakulikuler' value='$s[nama_ekstrakulikuler]' required></td>
                                </tr>

                                <tr>
                                    <th>Keterangan</th>
                                    <td><textarea class='form-control' name='keterangan' rows='3'>$s[keterangan]</textarea></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=master_ekstrakulikuler'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                </div>
                </form>
            </div>
          </div>";

// ================= TAMBAH =================
} elseif ($_GET['act'] == 'tambah') {
    if (isset($_POST['tambah'])) {
        mysql_query("INSERT INTO rb_ekstrakulikuler 
                        (nama_ekstrakulikuler, keterangan, created_at)
                     VALUES
                        ('$_POST[nama_ekstrakulikuler]',
                         '$_POST[keterangan]',
                         NOW())") or die(mysql_error());
        echo "<script>document.location='index.php?view=master_ekstrakulikuler';</script>";
    }

    echo "<div class='col-md-12'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Tambah Data Ekstrakurikuler</h3>
                </div>
                <div class='box-body'>
                    <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                        <div class='col-md-12'>
                            <table class='table table-condensed table-bordered'>
                                <tbody>
                                    <tr>
                                        <th width='150px'>Nama Ekstrakurikuler</th>
                                        <td><input type='text' class='form-control' name='nama_ekstrakulikuler' required></td>
                                    </tr>

                                    <tr>
                                        <th>Keterangan</th>
                                        <td><textarea class='form-control' name='keterangan' rows='3'></textarea></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                </div>
                <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=master_ekstrakulikuler'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                </div>
                    </form>
            </div>
          </div>";
}
?>
