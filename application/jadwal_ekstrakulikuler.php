<?php
// Migrate: Add id_tahun_akademik column if not exists
@mysql_query("ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN id_tahun_akademik INT DEFAULT NULL AFTER id_ekstrakulikuler");

// Handle Tambah
if (isset($_POST['tambah'])) {
    $result = mysql_query("INSERT INTO rb_jadwal_ekstrakulikuler 
                    (id_ekstrakulikuler, id_tahun_akademik, hari, jam_mulai, jam_selesai, tempat, nip_pembina, created_at)
                 VALUES
                    ('$_POST[id_ekstrakulikuler]',
                     '$_POST[id_tahun_akademik]',
                     '$_POST[hari]',
                     '$_POST[jam_mulai]',
                     '$_POST[jam_selesai]',
                     '$_POST[tempat]',
                     '$_POST[nip_pembina]',
                     NOW())") or die("Gagal Insert: " . mysql_error());
    $status = $result ? 'tambah_sukses' : 'tambah_gagal';
    echo "<script>document.location='index.php?view=jadwal_ekstrakulikuler&status=$status';</script>";
    exit;
}

// Handle Update
if (isset($_POST['update'])) {
    $result = mysql_query("UPDATE rb_jadwal_ekstrakulikuler SET 
                    id_ekstrakulikuler='$_POST[id_ekstrakulikuler]',
                    id_tahun_akademik='$_POST[id_tahun_akademik]',
                    hari='$_POST[hari]',
                    jam_mulai='$_POST[jam_mulai]',
                    jam_selesai='$_POST[jam_selesai]',
                    tempat='$_POST[tempat]',
                    nip_pembina='$_POST[nip_pembina]'
                 WHERE id_jadwal_ekstrakulikuler='$_POST[id]'");
    $status = $result ? 'update_sukses' : 'update_gagal';
    echo "<script>document.location='index.php?view=jadwal_ekstrakulikuler&status=$status';</script>";
    exit;
}

// Handle Hapus
if (isset($_GET['hapus'])) {
    $result = mysql_query("DELETE FROM rb_jadwal_ekstrakulikuler WHERE id_jadwal_ekstrakulikuler='$_GET[hapus]'");
    $status = $result ? 'hapus_sukses' : 'hapus_gagal';
    echo "<script>document.location='index.php?view=jadwal_ekstrakulikuler&status=$status';</script>";
    exit;
}

// Menyiapkan data relasi eskul -> pembina untuk JavaScript
$relasi_pembina = array();
$q_relasi = mysql_query("SELECT p.id_ekstrakulikuler, p.nip_pembina, g.nama_guru, g.id_status_keaktifan FROM rb_pembina_ekstrakulikuler p LEFT JOIN rb_guru g ON p.nip_pembina=g.nip");
while ($r_rel = mysql_fetch_assoc($q_relasi)) {
    $nama_guru = $r_rel['nama_guru'];
    if ($r_rel['id_status_keaktifan'] == 2) {
        $nama_guru .= " (Tidak Aktif)";
    }
    $relasi_pembina[$r_rel['id_ekstrakulikuler']] = array(
        'nip' => $r_rel['nip_pembina'],
        'nama' => $nama_guru
    );
}
$json_relasi = json_encode($relasi_pembina);
?>

<div class="col-xs-12">
    <?php
    // Tampilkan notifikasi
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    if ($status == 'tambah_sukses') {
        echo "<script>Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Jadwal berhasil ditambahkan.', showConfirmButton: false, timer: 1500 });</script>";
    } elseif ($status == 'tambah_gagal') {
        echo "<script>Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Jadwal gagal ditambahkan.', confirmButtonColor: '#d33' });</script>";
    } elseif ($status == 'update_sukses') {
        echo "<script>Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Jadwal berhasil diupdate.', showConfirmButton: false, timer: 1500 });</script>";
    } elseif ($status == 'update_gagal') {
        echo "<script>Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Jadwal gagal diupdate.', confirmButtonColor: '#d33' });</script>";
    } elseif ($status == 'hapus_sukses') {
        echo "<script>Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Data jadwal berhasil dihapus.', showConfirmButton: false, timer: 1500 });</script>";
    }
    ?>

    <!-- BAGIAN TABEL DATA -->
    <div class="box">
        <div class="box-header">
            <h3 class="box-title">Jadwal Ekstrakurikuler</h3>
            <?php if ($_SESSION['level'] != 'kepala') { ?>
                <button type='button' class='pull-right btn btn-primary btn-sm' onclick='toggleFormTambah()'><i class='fa fa-plus'></i> Tambahkan Data</button>
            <?php } ?>
        </div>
        <div class="box-body">
            <table id="example1" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th style='width:40px'>No</th>
                        <th>Ekstrakurikuler</th>
                        <th>Tahun Akademik</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Tempat</th>
                        <th>Pembina</th>
                        <?php if ($_SESSION['level'] != 'kepala') { ?>
                            <th style='width:70px'>Action</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $tampil = mysql_query("SELECT a.*, b.nama_ekstrakulikuler, c.nama_guru, c.id_status_keaktifan, t.nama_tahun FROM rb_jadwal_ekstrakulikuler a 
                                          LEFT JOIN rb_ekstrakulikuler b ON a.id_ekstrakulikuler=b.id_ekstrakulikuler
                                          LEFT JOIN rb_guru c ON a.nip_pembina=c.nip
                                          LEFT JOIN rb_tahun_akademik t ON a.id_tahun_akademik=t.id_tahun_akademik
                                          ORDER BY a.id_jadwal_ekstrakulikuler DESC");
                    $no = 1;
                    while ($r = mysql_fetch_array($tampil)) {
                        $nama_tahun = $r['nama_tahun'] ? $r['nama_tahun'] : '-';
                        $nama_guru_tampil = $r['nama_guru'];
                        $nama_guru_edit = $r['nama_guru'];
                        if ($r['id_status_keaktifan'] == 2) {
                            $nama_guru_tampil .= " <span class='text-danger'>(Tidak Aktif)</span>";
                            $nama_guru_edit .= " (Tidak Aktif)";
                        }
                        echo "<tr>
                                <td>$no</td>
                                <td>$r[nama_ekstrakulikuler]</td>
                                <td>$nama_tahun</td>
                                <td>$r[hari]</td>
                                <td>" . date('H:i', strtotime($r['jam_mulai'])) . " - " . date('H:i', strtotime($r['jam_selesai'])) . " WIB</td>
                                <td>$r[tempat]</td>
                                <td>$nama_guru_tampil</td>";
                        if ($_SESSION['level'] != 'kepala') {
                            echo "<td><center>
                                <a class='btn btn-warning btn-xs' title='Edit Data' href='javascript:void(0)' 
                                   onclick='editJadwal(this)'
                                   data-id='$r[id_jadwal_ekstrakulikuler]'
                                   data-ekskul='$r[id_ekstrakulikuler]'
                                   data-tahun='$r[id_tahun_akademik]'
                                   data-hari='$r[hari]'
                                   data-mulai='" . substr($r['jam_mulai'], 0, 5) . "'
                                   data-selesai='" . substr($r['jam_selesai'], 0, 5) . "'
                                   data-tempat='" . htmlspecialchars($r['tempat'], ENT_QUOTES) . "'
                                   data-pembina='$r[nip_pembina]'
                                   data-pembina-nama='$nama_guru_edit'
                                ><span class='glyphicon glyphicon-edit'></span></a>
                                <a class='btn btn-danger btn-xs' title='Delete Data' href='javascript:void(0)' onclick='hapusJadwal($r[id_jadwal_ekstrakulikuler])'><span class='glyphicon glyphicon-remove'></span></a>
                            </center></td>";
                        }
                        echo "</tr>";
                        $no++;
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- FORM TAMBAH (Hidden by default) -->
    <div class='box box-info' id='formTambahContainer' style='display:none;'>
        <div class='box-header with-border'>
            <h3 class='box-title'><i class='fa fa-plus-circle'></i> Tambah Jadwal Ekstrakurikuler</h3>
            <button type='button' class='btn btn-default btn-sm pull-right' onclick='toggleFormTambah()'><i class='fa fa-times'></i> Tutup</button>
        </div>
        <form method='POST' class='form-horizontal' id='formTambahJadwal'>
            <div class='box-body'>
                <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                        <tbody>
                            <tr>
                                <th width='150px'>Tahun Akademik</th>
                                <td>
                                    <select name='id_tahun_akademik' id='tambah_tahun' class='form-control' required>
                                        <option value=''>- Pilih Tahun Akademik -</option>
                                        <?php
                                        $q_tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                                        while ($ty = mysql_fetch_array($q_tahun)) {
                                            $sel = ($ty['aktif'] == 'Ya') ? " selected" : "";
                                            echo "<option value='$ty[id_tahun_akademik]'$sel>$ty[nama_tahun]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th width='150px'>Ekstrakurikuler</th>
                                <td>
                                    <select name='id_ekstrakulikuler' id='tambah_ekskul' class='form-control' required onchange='autoSelectPembina(this.value, "tambah_pembina_nama", "tambah_pembina_nip")'>
                                        <option value=''>- Pilih -</option>
                                        <?php
                                        $ekskul = mysql_query("SELECT * FROM rb_ekstrakulikuler");
                                        while ($e = mysql_fetch_array($ekskul)) {
                                            echo "<option value='$e[id_ekstrakulikuler]'>$e[nama_ekstrakulikuler]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th>Hari</th>
                                <td>
                                    <select name='hari' class='form-control' required>
                                        <option value=''>- Pilih Hari -</option>
                                        <option value='Senin'>Senin</option>
                                        <option value='Selasa'>Selasa</option>
                                        <option value='Rabu'>Rabu</option>
                                        <option value='Kamis'>Kamis</option>
                                        <option value='Jumat'>Jumat</option>
                                        <option value='Sabtu'>Sabtu</option>
                                        <option value='Minggu'>Minggu</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th>Jam Mulai</th>
                                <td><input type='time' class='form-control' name='jam_mulai' required></td>
                            </tr>
                            <tr>
                                <th>Jam Selesai</th>
                                <td><input type='time' class='form-control' name='jam_selesai' required></td>
                            </tr>
                            <tr>
                                <th>Tempat</th>
                                <td><input type='text' class='form-control' name='tempat' required></td>
                            </tr>
                            <tr>
                                <th>Pembina (Guru)</th>
                                <td>
                                    <input type='text' id='tambah_pembina_nama' class='form-control' style='background-color:#eee;' readonly placeholder='- Otomatis Terisi -' required>
                                    <input type='hidden' name='nip_pembina' id='tambah_pembina_nip'>
                                    <small class='text-muted'>* Pembina otomatis terisi sesuai dengan data pembina ekstrakurikuler.</small>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class='box-footer'>
                <button type='submit' name='tambah' class='btn btn-info'><i class='fa fa-save'></i> Tambahkan</button>
                <button type='button' class='btn btn-default pull-right' onclick='toggleFormTambah()'>Cancel</button>
            </div>
        </form>
    </div>

    <!-- FORM EDIT (Hidden by default) -->
    <div class='box box-warning' id='formEditContainer' style='display:none;'>
        <div class='box-header with-border'>
            <h3 class='box-title'><i class='fa fa-pencil'></i> Edit Jadwal Ekstrakurikuler</h3>
            <button type='button' class='btn btn-default btn-sm pull-right' onclick='tutupFormEdit()'><i class='fa fa-times'></i> Tutup</button>
        </div>
        <form method='POST' class='form-horizontal'>
            <input type='hidden' name='id' id='edit_id'>
            <div class='box-body'>
                <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                        <tbody>
                            <tr>
                                <th width='150px'>Tahun Akademik</th>
                                <td>
                                    <select name='id_tahun_akademik' id='edit_tahun' class='form-control' required>
                                        <option value=''>- Pilih Tahun Akademik -</option>
                                        <?php
                                        $q_tahun2 = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                                        while ($ty2 = mysql_fetch_array($q_tahun2)) {
                                            echo "<option value='$ty2[id_tahun_akademik]'>$ty2[nama_tahun]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th width='150px'>Ekstrakurikuler</th>
                                <td>
                                    <select name='id_ekstrakulikuler' id='edit_ekskul' class='form-control' required onchange='autoSelectPembina(this.value, "edit_pembina_nama", "edit_pembina_nip")'>
                                        <option value=''>- Pilih -</option>
                                        <?php
                                        $ekskul = mysql_query("SELECT * FROM rb_ekstrakulikuler");
                                        while ($e = mysql_fetch_array($ekskul)) {
                                            echo "<option value='$e[id_ekstrakulikuler]'>$e[nama_ekstrakulikuler]</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th>Hari</th>
                                <td>
                                    <select name='hari' id='edit_hari' class='form-control' required>
                                        <option value=''>- Pilih Hari -</option>
                                        <option value='Senin'>Senin</option>
                                        <option value='Selasa'>Selasa</option>
                                        <option value='Rabu'>Rabu</option>
                                        <option value='Kamis'>Kamis</option>
                                        <option value='Jumat'>Jumat</option>
                                        <option value='Sabtu'>Sabtu</option>
                                        <option value='Minggu'>Minggu</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th>Jam Mulai</th>
                                <td><input type='time' class='form-control' id='edit_mulai' name='jam_mulai' required></td>
                            </tr>
                            <tr>
                                <th>Jam Selesai</th>
                                <td><input type='time' class='form-control' id='edit_selesai' name='jam_selesai' required></td>
                            </tr>
                            <tr>
                                <th>Tempat</th>
                                <td><input type='text' class='form-control' id='edit_tempat' name='tempat' required></td>
                            </tr>
                            <tr>
                                <th>Pembina (Guru)</th>
                                <td>
                                    <input type='text' id='edit_pembina_nama' class='form-control' style='background-color:#eee;' readonly placeholder='- Otomatis Terisi -' required>
                                    <input type='hidden' name='nip_pembina' id='edit_pembina_nip'>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class='box-footer'>
                <button type='submit' name='update' class='btn btn-warning'><i class='fa fa-save'></i> Update</button>
                <button type='button' class='btn btn-default pull-right' onclick='tutupFormEdit()'>Cancel</button>
            </div>
        </form>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Tampilkan Notifikasi dengan baik
    document.addEventListener("DOMContentLoaded", function() {
        <?php
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        if ($status == 'tambah_sukses') {
            echo "Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Jadwal berhasil ditambahkan.', showConfirmButton: false, timer: 1500 });";
        } elseif ($status == 'tambah_gagal') {
            echo "Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Jadwal gagal ditambahkan.', confirmButtonColor: '#d33' });";
        } elseif ($status == 'update_sukses') {
            echo "Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Jadwal berhasil diupdate.', showConfirmButton: false, timer: 1500 });";
        } elseif ($status == 'update_gagal') {
            echo "Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Jadwal gagal diupdate.', confirmButtonColor: '#d33' });";
        } elseif ($status == 'hapus_sukses') {
            echo "Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Data jadwal berhasil dihapus.', showConfirmButton: false, timer: 1500 });";
        }
        ?>
    });

    // Data relasi ekstrakurikuler ke pembina (berasal dari PHP)
    var mapPembina = <?php echo $json_relasi; ?>;

    function autoSelectPembina(idEkskul, targetNamaId, targetNipId) {
        var targetNama = document.getElementById(targetNamaId);
        var targetNip = document.getElementById(targetNipId);
        if (idEkskul && mapPembina[idEkskul]) {
            targetNama.value = mapPembina[idEkskul].nama;
            targetNip.value = mapPembina[idEkskul].nip;
        } else {
            targetNama.value = '';
            targetNip.value = '';
        }
    }

    function toggleFormTambah() {
        var formTambah = document.getElementById('formTambahContainer');
        var formEdit = document.getElementById('formEditContainer');
        
        if (formTambah.style.display === 'none' || formTambah.style.display === '') {
            formEdit.style.display = 'none';
            formTambah.style.display = 'block';
            formTambah.scrollIntoView({behavior: 'smooth', block: 'start'});
        } else {
            formTambah.style.display = 'none';
        }
    }

    function tutupFormEdit() {
        document.getElementById('formEditContainer').style.display = 'none';
    }

    function editJadwal(el) {
        var formTambah = document.getElementById('formTambahContainer');
        var formEdit = document.getElementById('formEditContainer');

        formTambah.style.display = 'none';

        // Set values
        document.getElementById('edit_id').value = el.getAttribute('data-id');
        document.getElementById('edit_ekskul').value = el.getAttribute('data-ekskul');
        document.getElementById('edit_tahun').value = el.getAttribute('data-tahun');
        document.getElementById('edit_hari').value = el.getAttribute('data-hari');
        document.getElementById('edit_mulai').value = el.getAttribute('data-mulai');
        document.getElementById('edit_selesai').value = el.getAttribute('data-selesai');
        document.getElementById('edit_tempat').value = el.getAttribute('data-tempat');
        document.getElementById('edit_pembina_nip').value = el.getAttribute('data-pembina');
        document.getElementById('edit_pembina_nama').value = el.getAttribute('data-pembina-nama');

        // Show form
        formEdit.style.display = 'block';
        formEdit.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function hapusJadwal(idJadwal) {
        Swal.fire({
            title: 'Yakin hapus jadwal ini?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.location = 'index.php?view=jadwal_ekstrakulikuler&hapus=' + idJadwal;
            }
        });
    }
</script>
