<?php if ($_GET['act'] == '') { ?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Data Pembina Ekstrakulikuler</h3>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                    <a class='pull-right btn btn-primary btn-sm'
                        href='index.php?view=master_pembina_ekstrakulikuler&act=tambah'>Tambahkan Data</a>
                <?php } ?>
            </div><!-- /.box-header -->

            <div class="box-body">
                <table id="example1" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style='width:40px'>No</th>
                            <th>NIP Pembina</th>
                            <th>Nama Pembina</th>
                            <th>Nama Ekstrakulikuler</th>
                            <th>Dibuat Pada</th>
                            <?php if ($_SESSION['level'] != 'kepala') { ?>
                                <th style='width:70px'>Action</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // ✅ join ke rb_ekstrakulikuler supaya ambil nama eskul
                        $tampil = mysql_query("SELECT p.*, g.nama_guru, e.nama_ekstrakulikuler AS nama_eskul
                                               FROM rb_pembina_ekstrakulikuler p
                                               LEFT JOIN rb_guru g ON p.nip_pembina = g.nip
                                               LEFT JOIN rb_ekstrakulikuler e ON p.id_ekstrakulikuler = e.id_ekstrakulikuler
                                               ORDER BY p.id_pembina_ekstrakulikuler DESC");
                        $no = 1;
                        while ($r = mysql_fetch_array($tampil)) {
                            echo "<tr>
                                    <td>$no</td>
                                    <td>$r[nip_pembina]</td>
                                    <td>$r[nama_guru]</td>
                                    <td>$r[nama_eskul]</td>
                                    <td>$r[created_at]</td>";
                            if ($_SESSION['level'] != 'kepala') {
                                echo "<td><center>
                                    <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=master_pembina_ekstrakulikuler&act=edit&id=$r[id_pembina_ekstrakulikuler]'><span class='glyphicon glyphicon-edit'></span></a>
                                    <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=master_pembina_ekstrakulikuler&hapus=$r[id_pembina_ekstrakulikuler]' onclick=\"return confirm('Yakin ingin menghapus data ini?')\"><span class='glyphicon glyphicon-remove'></span></a>
                                </center></td>";
                            }
                            echo "</tr>";
                            $no++;
                        }

                        if (isset($_GET['hapus'])) {
                            mysql_query("DELETE FROM rb_pembina_ekstrakulikuler 
                                         WHERE id_pembina_ekstrakulikuler='$_GET[hapus]'");
                            echo "<script>document.location='index.php?view=master_pembina_ekstrakulikuler';</script>";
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
            mysql_query("UPDATE rb_pembina_ekstrakulikuler SET 
                        nip_pembina='$_POST[nip_pembina]',
                        id_ekstrakulikuler='$_POST[id_ekstrakulikuler]'
                     WHERE id_pembina_ekstrakulikuler='$_POST[id]'") or die(mysql_error());
            echo "<script>document.location='index.php?view=master_pembina_ekstrakulikuler';</script>";
        }

        $edit = mysql_query("SELECT * FROM rb_pembina_ekstrakulikuler 
                         WHERE id_pembina_ekstrakulikuler='$_GET[id]'");
        $s = mysql_fetch_array($edit);

        echo "<div class='col-md-12'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Edit Data Pembina Ekstrakulikuler</h3>
                </div>
                <div class='box-body'>
                <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                    <div class='col-md-12'>
                        <table class='table table-condensed table-bordered'>
                            <tbody>
                                <input type='hidden' name='id' value='$s[id_pembina_ekstrakulikuler]'>

                                <tr>
                                    <th width='150px'>NIP Pembina</th>
                                    <td>
                                        <select class='form-control' name='nip_pembina' required>
                                            <option value='' disabled>-- Pilih Guru --</option>";
        $guru = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk IN (2,3) AND id_status_keaktifan = '1' ORDER BY nama_guru ASC");
        while ($g = mysql_fetch_array($guru)) {
            $selected = ($s['nip_pembina'] == $g['nip']) ? 'selected' : '';
            echo "<option value='$g[nip]' $selected>$g[nip] - $g[nama_guru]</option>";
        }
        echo "</select>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Nama Ekstrakulikuler</th>
                                    <td>
                                        <select class='form-control' name='id_ekstrakulikuler' required>
                                            <option value='' disabled>-- Pilih Ekstrakulikuler --</option>";
        $eskul = mysql_query("SELECT * FROM rb_ekstrakulikuler ORDER BY id_ekstrakulikuler ASC");
        while ($e = mysql_fetch_array($eskul)) {
            $selected = ($s['id_ekstrakulikuler'] == $e['id_ekstrakulikuler']) ? 'selected' : '';
            echo "<option value='$e[id_ekstrakulikuler]' $selected>$e[nama_ekstrakulikuler]</option>";
        }
        echo "</select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=master_pembina_ekstrakulikuler'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                </div>
                </form>
            </div>
          </div>";

        // ================= TAMBAH =================
    } elseif ($_GET['act'] == 'tambah') {
        if (isset($_POST['tambah'])) {
            $nip_pembina = mysql_real_escape_string($_POST['nip_pembina']);
            $id_ekstrakulikuler = mysql_real_escape_string($_POST['id_ekstrakulikuler']);

            // 🔎 Cek apakah NIP sudah terdaftar sebagai pembina
            $cek_nip = mysql_query("SELECT 1 FROM rb_pembina_ekstrakulikuler 
                                    WHERE nip_pembina='$nip_pembina' LIMIT 1");

            // 🔎 Cek apakah ekskul sudah memiliki pembina
            $cek_ekskul = mysql_query("SELECT 1 FROM rb_pembina_ekstrakulikuler 
                                       WHERE id_ekstrakulikuler='$id_ekstrakulikuler' LIMIT 1");

            if (mysql_num_rows($cek_nip) > 0) {
                echo "<script>alert('NIP pembina sudah terdaftar, gunakan NIP lain!'); 
                      document.location='index.php?view=master_pembina_ekstrakulikuler';</script>";
            } elseif (mysql_num_rows($cek_ekskul) > 0) {
                echo "<script>alert('Ekskul ini sudah memiliki pembina!'); 
                      document.location='index.php?view=master_pembina_ekstrakulikuler';</script>";
            } else {
                // ✅ Lolos semua cek → Insert
                mysql_query("INSERT INTO rb_pembina_ekstrakulikuler 
                                (nip_pembina, id_ekstrakulikuler, created_at)
                             VALUES
                                ('$nip_pembina',
                                 '$id_ekstrakulikuler',
                                 NOW())") or die(mysql_error());

                echo "<script>document.location='index.php?view=master_pembina_ekstrakulikuler';</script>";
            }
        }


        echo "<div class='col-md-12'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                    <h3 class='box-title'>Tambah Data Pembina Ekstrakulikuler</h3>
                </div>
                <div class='box-body'>
                    <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                        <div class='col-md-12'>
                            <table class='table table-condensed table-bordered'>
                                <tbody>
                                    <tr>
                                        <th width='150px'>NIP Pembina</th>
                                        <td>
                                            <select class='form-control' name='nip_pembina' required>
                                                <option value='' disabled selected>-- Pilih Guru --</option>";
        $guru = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk IN (2,3) AND id_status_keaktifan = '1' ORDER BY nama_guru ASC");
        while ($g = mysql_fetch_array($guru)) {
            echo "<option value='$g[nip]'>$g[nip] - $g[nama_guru]</option>";
        }
        echo "</select>
                                        </td>
                                    </tr>

                                    <tr>
                                        <th>Nama Ekstrakulikuler</th>
                                        <td>
                                            <select class='form-control' name='id_ekstrakulikuler' required>
                                                <option value='' disabled selected>-- Pilih Ekstrakulikuler --</option>";
        $eskul = mysql_query("SELECT * FROM rb_ekstrakulikuler ORDER BY id_ekstrakulikuler ASC");
        while ($e = mysql_fetch_array($eskul)) {
            echo "<option value='$e[id_ekstrakulikuler]'>$e[nama_ekstrakulikuler]</option>";
        }
        echo "</select>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                </div>
                <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=master_pembina_ekstrakulikuler'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                </div>
                    </form>
            </div>
          </div>";
    }
    ?>