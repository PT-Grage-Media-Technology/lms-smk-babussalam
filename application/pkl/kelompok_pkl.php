<?php if ($_GET['act'] == '') { ?>

    <?php
    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    $tahun_terbaru = mysql_fetch_array($tahun);
    mysql_data_seek($tahun, 0);

    $tahun_dipilih = isset($_GET['tahun']) && $_GET['tahun'] != ''
        ? $_GET['tahun']
        : $tahun_terbaru['id_tahun_akademik'];
    ?>

    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Kelompok PKL</h3>

                <?php if ($_SESSION['level'] != 'kepala') { ?>
                    <a class='pull-right btn btn-primary btn-sm' href='index.php?view=master_kelompok_pkl&act=tambah'>
                        Tambahkan Data
                    </a>
                <?php } ?>

                <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name="view" value="master_kelompok_pkl">

                    <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
                        <option value=''>- Pilih Tahun Akademik -</option>
                        <?php
                        while ($k = mysql_fetch_array($tahun)) {
                            $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
                            echo "<option value='" . $k['id_tahun_akademik'] . "' $selected>" . $k['nama_tahun'] . "</option>";
                        }
                        ?>
                    </select>
                </form>
            </div>

            <div class="box-body">
                <table id="example1" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style='width:40px'>No</th>
                            <th>Tempat PKL</th>
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th>Instruktur</th>
                            <th>Guru Pembimbing</th>
                            <th>Tahun Ajaran</th>
                            <?php if ($_SESSION['level'] != 'kepala') { ?>
                                <th style='width:70px'>Action</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tampil = mysql_query("SELECT k.*, 
                            j.nama_jurusan, 
                            g.nama_guru,
                            c.nama_kelas,
                            im.nama_perusahaan,
                            ta.nama_tahun
                        FROM rb_kelompok_pkl k
                        LEFT JOIN rb_jurusan j ON k.id_jurusan = j.kode_jurusan
                        LEFT JOIN industri_mitra im ON k.tempat_pkl = im.id_industri_mitra
                        LEFT JOIN rb_guru g ON k.nip_guru_pembimbing = g.nip
                        LEFT JOIN rb_kelas c ON k.kode_kelas = c.kode_kelas
                        LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
                        WHERE k.id_tahun_akademik = '$tahun_dipilih'
                        ORDER BY k.id_kelompok_pkl DESC");

                        $no = 1;
                        while ($r = mysql_fetch_array($tampil)) {
                            echo "<tr>
                                <td>$no</td>
                                <td>" . $r['nama_perusahaan'] . "</td>
                                <td>" . $r['mulai_pkl'] . "</td>
                                <td>" . $r['selesai_pkl'] . "</td>
                                <td>" . $r['nama_instruktur_pkl'] . "</td>
                                <td>" . $r['nama_guru'] . "</td>
                                <td>" . $r['nama_tahun'] . "</td>";

                            if ($_SESSION['level'] != 'kepala') {
                                echo "<td><center>
                                    <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=master_kelompok_pkl&act=edit&id=" . $r['id_kelompok_pkl'] . "'>
                                        <span class='glyphicon glyphicon-edit'></span>
                                    </a>
                                    <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=master_kelompok_pkl&hapus=" . $r['id_kelompok_pkl'] . "' onclick=\"return confirm('Yakin ingin menghapus data ini?')\">
                                        <span class='glyphicon glyphicon-remove'></span>
                                    </a>
                                </center></td>";
                            }

                            echo "</tr>";
                            $no++;
                        }

                        if (isset($_GET['hapus'])) {
                            mysql_query("DELETE FROM rb_kelompok_pkl WHERE id_kelompok_pkl='" . $_GET['hapus'] . "'");
                            echo "<script>document.location='index.php?view=master_kelompok_pkl';</script>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php
} elseif ($_GET['act'] == 'edit') {
    if (isset($_POST['update'])) {
        mysql_query("UPDATE rb_kelompok_pkl SET 
                tempat_pkl='" . $_POST['tempat_pkl'] . "',
                mulai_pkl='" . $_POST['mulai_pkl'] . "',
                selesai_pkl='" . $_POST['selesai_pkl'] . "',
                nama_instruktur_pkl='" . $_POST['nama_instruktur_pkl'] . "',
                nip_guru_pembimbing='" . $_POST['nip_guru_pembimbing'] . "',
                id_tahun_akademik='" . $_POST['id_tahun_akademik'] . "'
            WHERE id_kelompok_pkl='" . $_POST['id'] . "'")
            or die(mysql_error());

        echo "<script>document.location='index.php?view=master_kelompok_pkl';</script>";
    }

    $edit = mysql_query("SELECT * FROM rb_kelompok_pkl WHERE id_kelompok_pkl='" . $_GET['id'] . "'");
    $s = mysql_fetch_array($edit);

    echo "<div class='col-md-12'>
                <div class='box box-info'>
                    <div class='box-header with-border'>
                    <h3 class='box-title'>Edit Data Kelompok PKL</h3>
                    </div>
                <div class='box-body'>
                <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                    <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                    <tbody>
                        <input type='hidden' name='id' value='" . $s['id_kelompok_pkl'] . "'>

                        

                        <tr>
  <th>Tempat PKL</th>
  <td>
    <select class='form-control' name='tempat_pkl' required>
      <option value='' disabled selected>-- Pilih Perusahaan --</option>";

    $industri = mysql_query('SELECT * FROM industri_mitra ORDER BY nama_perusahaan ASC');
    while ($i = mysql_fetch_array($industri)) {
        // Cek jika edit data, otomatis pilih yang sesuai
        $selected = ($i[id_industri_mitra] == $s[tempat_pkl]) ? 'selected' : '';
        echo "'<option value='$i[id_industri_mitra]' $selected>$i[nama_perusahaan]</option>";
    }

    echo "</select>
</td>
</tr>

<tr>
    <th>Mulai PKL</th>
    <td><input type='date' class='form-control' name='mulai_pkl' value='" . $s['mulai_pkl'] . "' required></td>
</tr>
<tr>
    <th>Selesai PKL</th>
    <td><input type='date' class='form-control' name='selesai_pkl' value='" . $s['selesai_pkl'] . "' required></td>
</tr>

<tr>
    <th>Nama Instruktur</th>
    <td><input type='text' class='form-control' name='nama_instruktur_pkl' value='" . $s['nama_instruktur_pkl'] . "'
            required></td>
</tr>

<!-- Dropdown Guru Pembimbing -->
<tr>
    <th>NIP Guru Pembimbing</th>
    <td>
        <select class='form-control' name='nip_guru_pembimbing' required>";
    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_status_keaktifan = '1'");
    while ($g = mysql_fetch_array($guru)) {
        $selected = ($s['nip_guru_pembimbing'] == $g['nip']) ? 'selected' : '';
        echo "<option value='" . $g['nip'] . "' $selected>" . $g['nama_guru'] . " (" . $g['nip'] . ")</option>";
    }
    echo "</select>
    </td>
</tr>";

    echo "<tr>
    <th>Tahun Ajaran</th>
    <td>
        <select class='form-control' name='id_tahun_akademik' required>
            <option value=''>-- Pilih Tahun Ajaran --</option>";

    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");

    while ($t = mysql_fetch_array($tahun)) {
        $selected = ($s['id_tahun_akademik'] == $t['id_tahun_akademik']) ? 'selected' : '';

        echo "<option value='" . $t['id_tahun_akademik'] . "' $selected>
            " . $t['nama_tahun'] . "
          </option>";
    }

    echo "</select>
    </td>
</tr>";

    echo " </tbody>
</table>
</div>
</div>
<div class='box-footer'>
    <button type='submit' name='update' class='btn btn-info'>Update</button>
    <a href='index.php?view=master_kelompok_pkl'><button type='button'
            class='btn btn-default pull-right'>Cancel</button></a>
</div>
</form>
</div>";
} elseif ($_GET['act'] == 'tambah') {

    if (isset($_POST['tambah'])) {

        // var_dump($_POST);
        // exit;
        $created_at = date('Y-m-d');

        mysql_query("INSERT INTO rb_kelompok_pkl
    (
        tempat_pkl,
        mulai_pkl,
        selesai_pkl,
        nama_instruktur_pkl,
        nip_guru_pembimbing,
        id_tahun_akademik,
        created_at
    )
    VALUES
    (
        '" . $_POST['tempat_pkl'] . "',
        '" . $_POST['mulai_pkl'] . "',
        '" . $_POST['selesai_pkl'] . "',
        '" . $_POST['nama_instruktur_pkl'] . "',
        '" . $_POST['nip_guru_pembimbing'] . "',
        '" . $_POST['id_tahun_akademik'] . "',
        '" . $created_at . "'
    )") or die(mysql_error());

        echo "<script>document.location = 'index.php?view=master_kelompok_pkl';</script>";
    }


    echo "<div class='col-md-12'>
    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>Tambah Data Kelompok PKL</h3>
        </div>
        <div class='box-body'>
            <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                        <tbody>


                             <tr>
                                <th>Tempat PKL</th>
                                <td>
                                    <select class='form-control' name='tempat_pkl' required>
                                    <option value='' disabled selected>-- Pilih Perusahaan --</option>";

    $industri = mysql_query('SELECT * FROM industri_mitra ORDER BY nama_perusahaan ASC');
    while ($i = mysql_fetch_array($industri)) {
        echo "<option value='" . $i['id_industri_mitra'] . "'>" . $i['nama_perusahaan'] . "</option>";
    }

    echo "</select>
                                </td>
                                </tr>

                            <tr>
                                <th>Mulai PKL</th>
                                <td><input type='date' class='form-control' name='mulai_pkl' required></td>
                            </tr>
                            <tr>
                                <th>Selesai PKL</th>
                                <td><input type='date' class='form-control' name='selesai_pkl' required></td>
                            </tr>

                            <tr>
                                <th>Nama Instruktur</th>
                                <td><input type='text' class='form-control' name='nama_instruktur_pkl' required></td>
                            </tr>

                            <tr>
                                <th>NIP Guru Pembimbing</th>
                                <td>
                                    <select class='form-control' name='nip_guru_pembimbing' required>
                                        <option value='' disabled selected>-- Pilih Guru Pembimbing --</option>";

    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_status_keaktifan = '1'");
    while ($g = mysql_fetch_array($guru)) {
        echo "<option value='" . $g['nip'] . "'>" . $g['nama_guru'] . " (" . $g['nip'] . ")</option>";
    }

    echo "
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <th>Tahun Ajaran</th>
                                <td>
                                    <select class='form-control' name='id_tahun_akademik' required>
                                        <option value='' disabled selected>-- Pilih Tahun Ajaran --</option>";

    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    while ($t = mysql_fetch_array($tahun)) {
        echo "<option value='" . $t['id_tahun_akademik'] . "'>" . $t['nama_tahun'] . "</option>";
    }

    echo "
                                    </select>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>
        </div>
        <div class='box-footer'>
            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
            <a href='index.php?view=master_kelompok_pkl'>
                <button type='button' class='btn btn-default pull-right'>Cancel</button>
            </a>
        </div>
        </form>
    </div>
</div>";
}
?>