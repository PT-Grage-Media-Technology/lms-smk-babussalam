<?php
if ($_GET['act'] == '') {

    // Migrate: Add nilai column if not exists
    

    if (isset($_POST['simpan'])) {
        $query = "SELECT * FROM rb_tahun_akademik 
          ORDER BY id_tahun_akademik DESC 
          LIMIT 1";

        $result = mysql_query($query) or die("MySQL Error: " . mysql_error());
        $data = mysql_fetch_assoc($result);
        
        $jumlah_siswa = isset($_POST['jumlah_siswa']) ? (int)$_POST['jumlah_siswa'] : 0;

        for ($i = 1; $i <= $jumlah_siswa; $i++) {
            $nisn = isset($_POST['nisn'.$i]) ? mysql_real_escape_string($_POST['nisn'.$i]) : '';
            $kegiatan = isset($_POST['a'.$i]) ? mysql_real_escape_string($_POST['a'.$i]) : '';
            $deskripsi = isset($_POST['c'.$i]) ? mysql_real_escape_string(trim($_POST['c'.$i])) : '';
            $kode_kelas = isset($_POST['kode_kelas'.$i]) ? mysql_real_escape_string($_POST['kode_kelas'.$i]) : '';
            $id = isset($_POST['id'.$i]) ? mysql_real_escape_string($_POST['id'.$i]) : '';

            if ($nisn != '' && $deskripsi != '') {
                if ($id != '') {
                    mysql_query("UPDATE rb_nilai_extrakulikuler SET deskripsi='$deskripsi' WHERE id_nilai_extrakulikuler='$id'");
                } else {
                    $cek = mysql_query("SELECT id_nilai_extrakulikuler FROM rb_nilai_extrakulikuler WHERE id_tahun_akademik='$data[id_tahun_akademik]' AND nisn='$nisn' AND kegiatan='$kegiatan' ORDER BY id_nilai_extrakulikuler DESC LIMIT 1");
                    if (mysql_num_rows($cek) > 0) {
                        $r_cek = mysql_fetch_array($cek);
                        mysql_query("UPDATE rb_nilai_extrakulikuler SET deskripsi='$deskripsi' WHERE id_nilai_extrakulikuler='$r_cek[id_nilai_extrakulikuler]'");
                    } else {
                        mysql_query("INSERT INTO rb_nilai_extrakulikuler (id_tahun_akademik, nisn, kode_kelas, kegiatan, deskripsi, user_akses, waktu_input)
                                  VALUES('$data[id_tahun_akademik]', '$nisn', '$kode_kelas', '$kegiatan', '$deskripsi', '$_SESSION[id]', '" . date('Y-m-d H:i:s') . "')");
                    }
                }
            }
        }

        echo "<script>document.location='index.php?view=raport_ekskul_pembina';</script>";
    }

    if (isset($_POST['hapus'])) {
        $qTa = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
        $ta = mysql_fetch_assoc($qTa);
        $id_ta_aktif = $ta['id_tahun_akademik'];

        $jumlah_siswa = isset($_POST['jumlah_siswa']) ? (int)$_POST['jumlah_siswa'] : 0;
        for ($i = 1; $i <= $jumlah_siswa; $i++) {
            if (isset($_POST['check'.$i])) {
                $nisn = isset($_POST['nisn'.$i]) ? mysql_real_escape_string($_POST['nisn'.$i]) : '';
                $kegiatan = isset($_POST['a'.$i]) ? mysql_real_escape_string($_POST['a'.$i]) : '';
                $id = isset($_POST['id'.$i]) ? mysql_real_escape_string($_POST['id'.$i]) : '';

                if ($id != '') {
                    mysql_query("DELETE FROM rb_nilai_extrakulikuler WHERE id_nilai_extrakulikuler='$id'");
                } elseif ($nisn != '' && $kegiatan != '') {
                    mysql_query("DELETE FROM rb_nilai_extrakulikuler WHERE id_tahun_akademik='$id_ta_aktif' AND nisn='$nisn' AND kegiatan='$kegiatan'");
                }
            }
        }

        echo "<script>document.location='index.php?view=raport_ekskul_pembina';</script>";
    }

    if (isset($_GET['delete'])) {
        mysql_query("DELETE FROM rb_nilai_extrakulikuler WHERE id_nilai_extrakulikuler='$_GET[delete]'");
        echo "<script>document.location='index.php?view=raport_ekskul_pembina#$_GET[nisn]';</script>";
    }
    ?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Input Ekstrakulikuler Siswa</h3>
            </div>
            <div class="box-body">
                <?php
                $id_pembina = $_SESSION['id'];

                $sql = "
                    SELECT a.*, b.nama_ekstrakulikuler
                    FROM rb_siswa a
                    INNER JOIN rb_anggota_ekstrakulikuler e ON a.nisn = e.nisn
                    INNER JOIN rb_pembina_ekstrakulikuler f ON e.id_ekstrakulikuler = f.id_ekstrakulikuler
                    INNER JOIN rb_ekstrakulikuler b ON e.id_ekstrakulikuler = b.id_ekstrakulikuler
                    WHERE f.nip_pembina = '$id_pembina'
                    AND status_siswa='Aktif'
                    ORDER BY a.nisn
                ";

                $tampil = mysql_query($sql) or die("<b>MYSQL ERROR:</b> " . mysql_error());

                echo "<form action='index.php?view=raport_ekskul_pembina' method='POST'>
                <input type='hidden' name='jumlah_siswa' value='" . mysql_num_rows($tampil) . "'>
                <div class='table-responsive'>
                <table id='example' class='table table-bordered table-striped'>
                <thead>
                  <tr>
                    <th width='30px' style='text-align:center;'><input type='checkbox' id='check-all'></th>
                    <th>No</th>
                    <th>NISN</th>
                    <th>Nama Siswa</th>
                    <th>H</th><th>S</th><th>I</th><th>A</th>
                    <th>Kegiatan Ekstrakulikuler</th>
                    <th>Deskripsi</th>
                  </tr>
                </thead>
                <tbody>";

                // Ambil tahun akademik aktif
                $qTa = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
                $ta = mysql_fetch_assoc($qTa);
                $id_ta_aktif = $ta['id_tahun_akademik'];

                $no = 1;
                while ($r = mysql_fetch_array($tampil)) {
                    $kegiatan = $r['nama_ekstrakulikuler'];

                    $cek_nilai = mysql_query("SELECT * FROM rb_nilai_extrakulikuler WHERE nisn='$r[nisn]' AND id_tahun_akademik='$id_ta_aktif' AND kegiatan='$kegiatan' ORDER BY id_nilai_extrakulikuler DESC LIMIT 1");
                    $n_aktif = mysql_fetch_array($cek_nilai);

                    $deskripsi = isset($n_aktif['deskripsi']) ? $n_aktif['deskripsi'] : '';
                    $id_nilai = isset($n_aktif['id_nilai_extrakulikuler']) ? $n_aktif['id_nilai_extrakulikuler'] : '';

                    // Hitung rekap absen
                    $qAbsen = mysql_query("SELECT kode_kehadiran, COUNT(*) as total FROM rb_absen_ekstrakulikuler WHERE nisn='$r[nisn]' AND id_tahun_akademik='$id_ta_aktif' GROUP BY kode_kehadiran");
                    $rekap = array('H'=>0, 'S'=>0, 'I'=>0, 'A'=>0);
                    while($ab = mysql_fetch_array($qAbsen)){
                        if (array_key_exists($ab['kode_kehadiran'], $rekap)) {
                            $rekap[$ab['kode_kehadiran']] = $ab['total'];
                        }
                    }

                    echo "<tr>
                      <td align='center'><input type='checkbox' class='check-item' name='check$no' value='1'></td>
                      <td>$no</td>
                      <td>$r[nisn]</td>
                      <td id='$r[nisn]'>$r[nama]</td>
                      <td>$rekap[H]</td>
                      <td>$rekap[S]</td>
                      <td>$rekap[I]</td>
                      <td>$rekap[A]</td>
                      <input type='hidden' name='nisn$no' value='$r[nisn]'>
                      <input type='hidden' name='kode_kelas$no' value='$r[kode_kelas]'>
                      <input type='hidden' name='id$no' value='$id_nilai'>
                      <td><input type='text' name='a$no' class='form-control' placeholder='Tuliskan Kegiatan...' value='$kegiatan' readonly></td>
                      <td><input type='text' name='c$no' class='form-control' placeholder='Tuliskan Deskripsi...' value='$deskripsi'></td>
                    </tr>";

                    $no++;
                }

                echo "</tbody></table>
                </div>
                <div class='box-footer clearfix'>
                    <button type='submit' name='simpan' class='btn btn-primary pull-right' style='margin-left: 5px;' onclick='return validateSimpanSemuaSubmit()'>Simpan Semua</button>
                    <button type='button' name='btn_hapus' class='btn btn-danger pull-right' onclick='confirmHapusSelected(this)'>Hapus</button>
                </div>
                </form>";
                ?>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var checkAll = document.getElementById('check-all');
        if (checkAll) {
            checkAll.addEventListener('change', function() {
                var checkboxes = document.querySelectorAll('.check-item');
                for (var i = 0; i < checkboxes.length; i++) {
                    checkboxes[i].checked = this.checked;
                }
            });
        }
    });

    function confirmHapusSelected(btn) {
        var checkedItems = document.querySelectorAll('.check-item:checked');
        if (checkedItems.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Pilih minimal satu siswa yang ingin dihapus!',
                    confirmButtonColor: '#3085d6'
                });
            } else {
                alert('Pilih minimal satu siswa yang ingin dihapus!');
            }
            return false;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: 'Apakah Anda yakin ingin menghapus data ekstrakulikuler siswa yang dipilih?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    var form = btn.closest('form');
                    var hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'hapus';
                    hiddenInput.value = '1';
                    form.appendChild(hiddenInput);
                    form.submit();
                }
            });
            return false;
        } else {
            if (confirm('Apakah Anda yakin ingin menghapus data ekstrakulikuler siswa yang dipilih?')) {
                var form = btn.closest('form');
                var hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'hapus';
                hiddenInput.value = '1';
                form.appendChild(hiddenInput);
                form.submit();
            }
        }
    }

    function validateSimpanSemuaSubmit() {
        var allInputs = document.querySelectorAll('input[name^="c"]');
        var adaIsi = false;
        for (var i = 0; i < allInputs.length; i++) {
            allInputs[i].setCustomValidity('');
            if (allInputs[i].value.trim() !== '') {
                adaIsi = true;
            }
        }

        if (!adaIsi) {
            if (allInputs.length > 0) {
                allInputs[0].setCustomValidity('Silakan isi setidaknya satu deskripsi siswa.');
                allInputs[0].reportValidity();
            }
            return false;
        }
        return true;
    }

    document.addEventListener('input', function(e) {
        if (e.target && e.target.name && e.target.name.indexOf('c') === 0) {
            e.target.setCustomValidity('');
        }
    });
    </script>

    <style>
        .table-responsive {
            overflow-x: auto;
            margin-bottom: 10px;
        }

        .box-footer {
            padding: 10px 15px;
            background-color: #fff;
            border-top: 1px solid #f4f4f4;
        }

        @media (max-width: 767px) {
            .box-footer {
                display: flex;
                flex-direction: row-reverse;
                justify-content: flex-start;
                gap: 8px;
            }
            .box-footer .btn {
                float: none !important;
                margin-left: 0 !important;
            }
        }
    </style>
<?php } ?>