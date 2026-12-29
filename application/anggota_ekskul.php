<?php if ($_GET['act'] == '') { ?>
    <!-- ======================= LIST DATA ======================= -->
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Data Anggota Ekstrakulikuler</h3>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                    <a class='pull-right btn btn-primary btn-sm'
                        href='index.php?view=master_anggota_ekstrakulikuler&act=tambah'>Tambahkan Data</a>
                <?php } ?>
            </div>
            <div class="box-body table-responsive">
                <table id="example1" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style='width:40px'>No</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th>Ekstrakulikuler</th>
                            <th>Dibuat Pada</th>
                            <th>Diperbarui</th>
                            <?php if ($_SESSION['level'] != 'kepala') { ?>
                                <th style='width:70px'>Action</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $nip_pembina = mysql_real_escape_string($_SESSION['id']); // ambil nip dari session
                    
                        // cek apakah pembina punya ekskul
                        $qPembina = mysql_query("SELECT id_ekstrakulikuler 
                                                 FROM rb_pembina_ekstrakulikuler 
                                                 WHERE nip_pembina = '$nip_pembina'") or die(mysql_error());

                        if (mysql_num_rows($qPembina) > 0) {
                            $rowPembina = mysql_fetch_assoc($qPembina);
                            $idEkskul = $rowPembina['id_ekstrakulikuler'];

                            // ambil anggota ekskul sesuai ekskul pembina
                            $tampil = mysql_query("
                                SELECT a.*, s.nama AS nama_siswa, e.nama_ekstrakulikuler
                                FROM rb_anggota_ekstrakulikuler a
                                LEFT JOIN rb_siswa s 
                                       ON a.nisn = s.nisn
                                LEFT JOIN rb_ekstrakulikuler e 
                                       ON a.id_ekstrakulikuler = e.id_ekstrakulikuler
                                WHERE s.status_siswa = 'Aktif'
                                  AND a.id_ekstrakulikuler = '$idEkskul'
                                ORDER BY a.id_anggota_ekstrakulikuler DESC
                            ") or die(mysql_error());
                        } else {
                            echo "Pembina belum terdaftar pada ekskul manapun.";
                        }

                        $no = 1;
                        while ($r = mysql_fetch_array($tampil)) {
                            echo "<tr>
                                <td>$no</td>
                                <td>$r[nisn]</td>
                                <td>$r[nama_siswa]</td>
                                <td>$r[nama_ekstrakulikuler]</td>
                                <td>$r[created_at]</td>
                                <td>$r[updated_at]</td>";
                            if ($_SESSION['level'] != 'kepala') {
                                echo "<td><center>
                                <a class='btn btn-success btn-xs' title='Edit Data'
                                   href='index.php?view=master_anggota_ekstrakulikuler&act=edit&id=$r[id_anggota_ekstrakulikuler]'>
                                   <span class='glyphicon glyphicon-edit'></span></a>
                                <a class='btn btn-info btn-xs' title='Rekap Absen Ekskul'
                                   href='index.php?view=rekap_absen_ekskul_siswa&nisn=$r[nisn]&id_ekskul=$r[id_ekstrakulikuler]'>
                                   <span class='glyphicon glyphicon-calendar'></span></a>
                                <a class='btn btn-danger btn-xs' title='Hapus Data'
                                   href='index.php?view=master_anggota_ekstrakulikuler&hapus=$r[id_anggota_ekstrakulikuler]'
                                   onclick=\"return confirm('Yakin ingin menghapus data ini?')\">
                                   <span class='glyphicon glyphicon-remove'></span></a>
                            </center></td>";
                            }
                            echo "</tr>";
                            $no++;
                        }

                        if (isset($_GET['hapus'])) {
                            mysql_query("DELETE FROM rb_anggota_ekstrakulikuler 
                                     WHERE id_anggota_ekstrakulikuler='$_GET[hapus]'");
                            echo "<script>document.location='index.php?view=master_anggota_ekstrakulikuler';</script>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php
        // ======================= EDIT DATA =======================
    } elseif ($_GET['act'] == 'edit') {

        if (isset($_POST['update'])) {
            // Cek duplikat
            $cek = mysql_query("SELECT 1 FROM rb_anggota_ekstrakulikuler 
                            WHERE nisn='$_POST[nisn]' 
                              AND id_ekstrakulikuler='$_POST[id_ekstrakulikuler]' 
                              AND id_anggota_ekstrakulikuler!='$_POST[id]'");
            if (mysql_num_rows($cek) > 0) {
                echo "<script>alert('Data anggota dengan kombinasi ini sudah ada!');
                  window.history.back();</script>";
            } else {
                mysql_query("UPDATE rb_anggota_ekstrakulikuler SET
                         nisn='$_POST[nisn]',
                         id_ekstrakulikuler='$_POST[id_ekstrakulikuler]',
                         updated_at=NOW()
                         WHERE id_anggota_ekstrakulikuler='$_POST[id]'") or die(mysql_error());
                echo "<script>document.location='index.php?view=master_anggota_ekstrakulikuler';</script>";
            }
        }

        $edit = mysql_query("SELECT * FROM rb_anggota_ekstrakulikuler 
                         WHERE id_anggota_ekstrakulikuler='$_GET[id]'");
        $s = mysql_fetch_array($edit);
        ?>
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

    <div class="col-md-12">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Edit Data Anggota Ekstrakulikuler</h3>
            </div>
            <form method="POST" class="form-horizontal" action="">
                <input type="hidden" name="id" value="<?= $s['id_anggota_ekstrakulikuler'] ?>">
                <div class="box-body">
                    <table class="table table-condensed table-bordered">
                        <tbody>
                            <tr>
                                <th width="150px">Siswa (Aktif)</th>
                                <td>
                                    <select id="select-siswa" class="form-control" name="nisn" required>
                                        <option value="">-- Pilih Siswa Aktif --</option>
                                        <?php
                                        // Ambil nisn siswa yang sedang di-edit (misalnya dari data edit)
                                        $nisn_edit = isset($row['nisn']) ? $row['nisn'] : '';

                                        // Ambil semua kelas
                                        $kelas_q = mysql_query("
                SELECT k.kode_kelas, k.nama_kelas
                FROM rb_kelas k
                ORDER BY k.nama_kelas ASC
            ");

                                        while ($k = mysql_fetch_array($kelas_q)) {
                                            echo "<optgroup label='📕 Kelas $k[nama_kelas]'>";

                                            // Ambil semua siswa aktif berdasarkan kelas
                                            $siswa_q = mysql_query("
                    SELECT s.nisn, s.nama
                    FROM rb_siswa s
                    WHERE s.status_siswa = 'Aktif'
                      AND s.kode_kelas = '$k[kode_kelas]'
                      AND (
                          s.nisn = '$nisn_edit' OR 
                          s.nisn NOT IN (SELECT a.nisn FROM rb_anggota_ekstrakulikuler a)
                      )
                    ORDER BY s.nama ASC
                ");

                                            while ($s = mysql_fetch_array($siswa_q)) {
                                                // Tandai siswa yang sedang di-edit
                                                $sel = ($s['nisn'] == $nisn_edit) ? 'selected' : '';
                                                echo "<option value='{$s['nisn']}' $sel>{$s['nisn']} - {$s['nama']}</option>";
                                            }

                                            echo "</optgroup>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>

                            <!-- TomSelect untuk dropdown search -->
                            <script>
                                document.addEventListener("DOMContentLoaded", function () {
                                    new TomSelect("#select-siswa", {
                                        create: false,
                                        sortField: { field: "text", direction: "asc" },
                                        placeholder: "Cari siswa aktif...",
                                        maxOptions: false, // biar semua data tetap muncul
                                        dropdownParent: 'body'
                                    });
                                });
                            </script>

                            <tr>
                                <th>Ekstrakulikuler</th>
                                <td>
                                    <select class="form-control" name="id_ekstrakulikuler" required>
                                        <option value="">-- Pilih Ekstrakulikuler --</option>
                                        <?php
                                        $id_pembina = mysql_real_escape_string($_SESSION['id']);

                                        $eskul = mysql_query("
                                           SELECT *
                                           FROM rb_pembina_ekstrakulikuler pe
                                           LEFT JOIN rb_ekstrakulikuler eks
                                               ON pe.id_ekstrakulikuler = eks.id_ekstrakulikuler
                                           WHERE pe.nip_pembina = '$id_pembina'
                                           ORDER BY eks.nama_ekstrakulikuler ASC
                                       ") or die(mysql_error());

                                        while ($e = mysql_fetch_array($eskul)) {
                                            $sel = ($s['id_ekstrakulikuler'] == $e['id_ekstrakulikuler']) ? 'selected' : '';
                                            echo "<option value='$e[id_ekstrakulikuler]' $sel>$e[nama_ekstrakulikuler]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    <button type="submit" name="update" class="btn btn-info">Update</button>
                    <a href="index.php?view=master_anggota_ekstrakulikuler" class="btn btn-default pull-right">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new TomSelect("#select-siswa", {
                create: false,
                sortField: { field: "text", direction: "asc" },
                placeholder: "Cari siswa aktif...",
                searchField: ["text"]
            });
        });
    </script>

    <?php
        // ======================= TAMBAH DATA =======================
    } elseif ($_GET['act'] == 'tambah') {

        if (isset($_POST['tambah'])) {
            // Cek duplikat
            $cek = mysql_query("SELECT 1 FROM rb_anggota_ekstrakulikuler
                            WHERE nisn='$_POST[nisn]' 
                              AND id_ekstrakulikuler='$_POST[id_ekstrakulikuler]'");
            if (mysql_num_rows($cek) > 0) {
                echo "<script>alert('Data anggota dengan kombinasi ini sudah ada!');
                  window.history.back();</script>";
            } else {
                mysql_query("INSERT INTO rb_anggota_ekstrakulikuler
                         (nisn, id_ekstrakulikuler, created_at, updated_at)
                         VALUES ('$_POST[nisn]','$_POST[id_ekstrakulikuler]',NOW(),NOW())");
                echo "<script>document.location='index.php?view=master_anggota_ekstrakulikuler';</script>";
            }
        }
        ?>
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

    <div class="col-md-12">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Tambah Data Anggota Ekstrakulikuler</h3>
            </div>
            <form method="POST" class="form-horizontal" action="">
                <div class="box-body">
                    <table class="table table-condensed table-bordered">
                        <tbody>
                            <tr>
                                <th width="150px">Siswa (Aktif)</th>
                                <td>
                                    <select id="select-siswa" class="form-control" name="nisn" required>
                                        <option value="">-- Pilih Siswa Aktif --</option>
                                        <?php
                                        // Ambil semua kelas
                                        $kelas_q = mysql_query("
                SELECT k.kode_kelas, k.nama_kelas
                FROM rb_kelas k
                ORDER BY k.nama_kelas ASC
            ");

                                        while ($k = mysql_fetch_array($kelas_q)) {
                                            echo "<optgroup label='📕 Kelas $k[nama_kelas]'>";

                                            // Ambil semua siswa aktif berdasarkan kelas
                                            $siswa_q = mysql_query("
                    SELECT s.nisn, s.nama
                    FROM rb_siswa s
                    WHERE s.status_siswa = 'Aktif'
                      AND s.kode_kelas = '$k[kode_kelas]'
                    ORDER BY s.nama ASC
                ");

                                            while ($s = mysql_fetch_array($siswa_q)) {
                                                echo "<option value='{$s['nisn']}'>{$s['nisn']} - {$s['nama']}</option>";
                                            }

                                            echo "</optgroup>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>

                            <!-- TomSelect -->
                            <script>
                                document.addEventListener("DOMContentLoaded", function () {
                                    new TomSelect("#select-siswa", {
                                        create: false,
                                        sortField: {
                                            field: "text",
                                            direction: "asc"
                                        },
                                        placeholder: "Cari siswa aktif...",
                                        maxOptions: false, // biar tidak kepotong kalau datanya banyak
                                        render: {
                                            option: function (data, escape) {
                                                return '<div>' + escape(data.text) + '</div>';
                                            }
                                        },
                                        dropdownParent: 'body' // hindari dropdown terpotong jika di dalam modal
                                    });
                                });
                            </script>

                            <tr>
                                <th>Ekstrakulikuler</th>
                                <td>
                                    <select class="form-control" name="id_ekstrakulikuler" required>
                                        <option value="">-- Pilih Ekstrakulikuler --</option>
                                        <?php
                                        $id_pembina = mysql_real_escape_string($_SESSION['id']);

                                        $eskul = mysql_query("
                                            SELECT *
                                            FROM rb_pembina_ekstrakulikuler pe
                                            LEFT JOIN rb_ekstrakulikuler eks
                                                ON pe.id_ekstrakulikuler = eks.id_ekstrakulikuler
                                            WHERE pe.nip_pembina = '$id_pembina'
                                            ORDER BY eks.nama_ekstrakulikuler ASC
                                        ") or die(mysql_error());

                                        while ($e = mysql_fetch_array($eskul)) {
                                            echo "<option value='$e[id_ekstrakulikuler]'>$e[nama_ekstrakulikuler]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    <button type="submit" name="tambah" class="btn btn-info">Tambahkan</button>
                    <a href="index.php?view=master_anggota_ekstrakulikuler" class="btn btn-default pull-right">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new TomSelect("#select-siswa", {
                create: false,
                sortField: { field: "text", direction: "asc" },
                placeholder: "Cari siswa aktif...",
                searchField: ["text"]
            });
        });
    </script>
<?php } ?>