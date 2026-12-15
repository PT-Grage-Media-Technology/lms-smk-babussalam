<?php
if ($_GET['act'] == '') {

    // Migrate: Add nilai column if not exists
    

    if (isset($_POST['simpan'])) {
        $query = "SELECT * FROM rb_tahun_akademik 
          ORDER BY id_tahun_akademik DESC 
          LIMIT 1";

        $result = mysql_query($query) or die("MySQL Error: " . mysql_error());
        $data = mysql_fetch_assoc($result);
        $now = date('Y-m-d H:i:s');

        $items_to_save = array();
        if (!empty($_POST['payload_simpan'])) {
            $decoded = json_decode($_POST['payload_simpan'], true);
            if (is_array($decoded)) {
                $items_to_save = $decoded;
            }
        } else {
            // Fallback jika payload JSON tidak dikirim
            $jumlah_siswa = isset($_POST['jumlah_siswa']) ? (int)$_POST['jumlah_siswa'] : 0;
            for ($i = 1; $i <= $jumlah_siswa; $i++) {
                $items_to_save[] = array(
                    'nisn'       => isset($_POST['nisn'.$i]) ? $_POST['nisn'.$i] : '',
                    'kegiatan'   => isset($_POST['a'.$i]) ? $_POST['a'.$i] : '',
                    'deskripsi'  => isset($_POST['c'.$i]) ? $_POST['c'.$i] : '',
                    'kode_kelas' => isset($_POST['kode_kelas'.$i]) ? $_POST['kode_kelas'.$i] : '',
                    'id'         => isset($_POST['id'.$i]) ? $_POST['id'.$i] : ''
                );
            }
        }

        // Hanya simpan baris yang deskripsinya diisi; yang kosong dilewati
        foreach ($items_to_save as $item) {
            $nisn       = isset($item['nisn']) ? mysql_real_escape_string(trim($item['nisn'])) : '';
            $kegiatan   = isset($item['kegiatan']) ? mysql_real_escape_string(trim($item['kegiatan'])) : '';
            $deskripsi  = isset($item['deskripsi']) ? mysql_real_escape_string(trim($item['deskripsi'])) : '';
            $kode_kelas = isset($item['kode_kelas']) ? mysql_real_escape_string(trim($item['kode_kelas'])) : '';
            $id         = isset($item['id']) ? mysql_real_escape_string(trim($item['id'])) : '';

            if ($nisn != '' && $deskripsi != '') {
                if ($id != '') {
                    mysql_query("UPDATE rb_nilai_extrakulikuler SET deskripsi='$deskripsi' WHERE id_nilai_extrakulikuler='$id'");
                } else {
                    $cek = mysql_query("SELECT id_nilai_extrakulikuler FROM rb_nilai_extrakulikuler WHERE id_tahun_akademik='$data[id_tahun_akademik]' AND nisn='$nisn' AND kegiatan='$kegiatan' ORDER BY id_nilai_extrakulikuler DESC LIMIT 1");
                    if ($cek && mysql_num_rows($cek) > 0) {
                        $r_cek = mysql_fetch_array($cek);
                        mysql_query("UPDATE rb_nilai_extrakulikuler SET deskripsi='$deskripsi' WHERE id_nilai_extrakulikuler='$r_cek[id_nilai_extrakulikuler]'");
                    } else {
                        mysql_query("INSERT INTO rb_nilai_extrakulikuler (id_tahun_akademik, nisn, kode_kelas, kegiatan, deskripsi, user_akses, waktu_input)
                                  VALUES('$data[id_tahun_akademik]', '$nisn', '$kode_kelas', '$kegiatan', '$deskripsi', '$_SESSION[id]', '$now')");
                    }
                }
            }
        }

        $page_redirect = isset($_POST['current_page']) ? (int)$_POST['current_page'] : (isset($_GET['page']) ? (int)$_GET['page'] : 1);
        if ($page_redirect < 1) $page_redirect = 1;
        echo "<script>document.location='index.php?view=raport_ekskul_pembina&page=" . $page_redirect . "';</script>";
        exit;
    }

    if (isset($_POST['hapus'])) {
        $qTa = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
        $ta = mysql_fetch_assoc($qTa);
        $id_ta_aktif = $ta['id_tahun_akademik'];

        $items_to_delete = array();
        if (!empty($_POST['payload_hapus'])) {
            $decoded_del = json_decode($_POST['payload_hapus'], true);
            if (is_array($decoded_del)) {
                $items_to_delete = $decoded_del;
            }
        } else {
            $jumlah_siswa = isset($_POST['jumlah_siswa']) ? (int)$_POST['jumlah_siswa'] : 0;
            for ($i = 1; $i <= $jumlah_siswa; $i++) {
                if (isset($_POST['check'.$i])) {
                    $items_to_delete[] = array(
                        'nisn'     => isset($_POST['nisn'.$i]) ? $_POST['nisn'.$i] : '',
                        'kegiatan' => isset($_POST['a'.$i]) ? $_POST['a'.$i] : '',
                        'id'       => isset($_POST['id'.$i]) ? $_POST['id'.$i] : ''
                    );
                }
            }
        }

        foreach ($items_to_delete as $del) {
            $nisn     = isset($del['nisn']) ? mysql_real_escape_string(trim($del['nisn'])) : '';
            $kegiatan = isset($del['kegiatan']) ? mysql_real_escape_string(trim($del['kegiatan'])) : '';
            $id       = isset($del['id']) ? mysql_real_escape_string(trim($del['id'])) : '';

            if ($id != '') {
                mysql_query("DELETE FROM rb_nilai_extrakulikuler WHERE id_nilai_extrakulikuler='$id'");
            } elseif ($nisn != '' && $kegiatan != '') {
                mysql_query("DELETE FROM rb_nilai_extrakulikuler WHERE id_tahun_akademik='$id_ta_aktif' AND nisn='$nisn' AND kegiatan='$kegiatan'");
            }
        }

        $page_redirect = isset($_POST['current_page']) ? (int)$_POST['current_page'] : (isset($_GET['page']) ? (int)$_GET['page'] : 1);
        if ($page_redirect < 1) $page_redirect = 1;
        echo "<script>document.location='index.php?view=raport_ekskul_pembina&page=" . $page_redirect . "';</script>";
        exit;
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
                $id_pembina = mysql_real_escape_string($_SESSION['id']);

                // Pagination per 30 data
                $limit = 30;
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                if ($page < 1) $page = 1;

                $q_total = mysql_query("
                    SELECT COUNT(*) AS total
                    FROM rb_siswa a
                    INNER JOIN rb_anggota_ekstrakulikuler e ON a.nisn = e.nisn
                    INNER JOIN rb_pembina_ekstrakulikuler f ON e.id_ekstrakulikuler = f.id_ekstrakulikuler
                    INNER JOIN rb_ekstrakulikuler b ON e.id_ekstrakulikuler = b.id_ekstrakulikuler
                    WHERE f.nip_pembina = '$id_pembina'
                    AND a.status_siswa = 'Aktif'
                ") or die("<b>MYSQL ERROR:</b> " . mysql_error());
                $row_total = mysql_fetch_assoc($q_total);
                $total_data = $row_total ? (int)$row_total['total'] : 0;
                $total_pages = ($total_data > 0) ? (int)ceil($total_data / $limit) : 1;
                if ($page > $total_pages) $page = $total_pages;
                $offset = ($page - 1) * $limit;

                $sql = "
                    SELECT a.*, b.nama_ekstrakulikuler
                    FROM rb_siswa a
                    INNER JOIN rb_anggota_ekstrakulikuler e ON a.nisn = e.nisn
                    INNER JOIN rb_pembina_ekstrakulikuler f ON e.id_ekstrakulikuler = f.id_ekstrakulikuler
                    INNER JOIN rb_ekstrakulikuler b ON e.id_ekstrakulikuler = b.id_ekstrakulikuler
                    WHERE f.nip_pembina = '$id_pembina'
                    AND a.status_siswa = 'Aktif'
                    ORDER BY a.nisn
                    LIMIT $offset, $limit
                ";

                $tampil = mysql_query($sql) or die("<b>MYSQL ERROR:</b> " . mysql_error());

                echo "<form id='formEskulPembina' action='index.php?view=raport_ekskul_pembina&page=$page' method='POST'>
                <input type='hidden' name='jumlah_siswa' value='" . mysql_num_rows($tampil) . "'>
                <input type='hidden' name='current_page' value='$page'>
                <input type='hidden' name='payload_simpan' id='payload_simpan' value=''>
                <input type='hidden' name='payload_hapus' id='payload_hapus' value=''>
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

                $no = $offset + 1;
                $row_idx = 1;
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

                    $kegiatan_esc = htmlspecialchars($kegiatan, ENT_QUOTES);
                    $deskripsi_esc = htmlspecialchars($deskripsi, ENT_QUOTES);

                    echo "<tr class='row-eskul-siswa'>
                      <td align='center'><input type='checkbox' class='check-item' name='check$row_idx' value='1'></td>
                      <td>$no</td>
                      <td>$r[nisn]</td>
                      <td id='$r[nisn]'>$r[nama]</td>
                      <td>$rekap[H]</td>
                      <td>$rekap[S]</td>
                      <td>$rekap[I]</td>
                      <td>$rekap[A]</td>
                      <td>
                        <input type='hidden' class='input-nisn' name='nisn$row_idx' value='$r[nisn]'>
                        <input type='hidden' class='input-kode-kelas' name='kode_kelas$row_idx' value='$r[kode_kelas]'>
                        <input type='hidden' class='input-id-nilai' name='id$row_idx' value='$id_nilai'>
                        <input type='text' name='a$row_idx' class='form-control input-kegiatan' placeholder='Tuliskan Kegiatan...' value='$kegiatan_esc' readonly>
                      </td>
                      <td><input type='text' name='c$row_idx' class='form-control input-deskripsi' placeholder='Tuliskan Deskripsi...' value='$deskripsi_esc'></td>
                    </tr>";

                    $no++;
                    $row_idx++;
                }

                echo "</tbody></table>
                </div>";

                // Pagination per 30 data
                $start_item = ($total_data > 0) ? ($offset + 1) : 0;
                $end_item   = min($offset + $limit, $total_data);
                echo "<div class='clearfix' style='padding: 8px 5px 12px 5px; border-top: 1px solid #f4f4f4;'>
                    <div class='pull-left' style='margin-top: 5px; color: #666; font-size: 13px;'>
                        Menampilkan <strong>$start_item - $end_item</strong> dari <strong>$total_data</strong> siswa (Halaman $page / $total_pages)
                    </div>";

                if ($total_pages > 1) {
                    $base_url = "index.php?view=raport_ekskul_pembina&page=";
                    echo "<ul class='pagination pagination-sm no-margin pull-right'>";
                    if ($page > 1) {
                        echo "<li><a href='{$base_url}" . ($page - 1) . "'>&laquo; Sebelumnya</a></li>";
                    } else {
                        echo "<li class='disabled'><span>&laquo; Sebelumnya</span></li>";
                    }

                    $start_page = max(1, $page - 2);
                    $end_page   = min($total_pages, $page + 2);

                    if ($start_page > 1) {
                        echo "<li><a href='{$base_url}1'>1</a></li>";
                        if ($start_page > 2) {
                            echo "<li class='disabled'><span>...</span></li>";
                        }
                    }

                    for ($p = $start_page; $p <= $end_page; $p++) {
                        $active_cls = ($p == $page) ? " class='active'" : "";
                        echo "<li$active_cls><a href='{$base_url}$p'>$p</a></li>";
                    }

                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo "<li class='disabled'><span>...</span></li>";
                        }
                        echo "<li><a href='{$base_url}$total_pages'>$total_pages</a></li>";
                    }

                    if ($page < $total_pages) {
                        echo "<li><a href='{$base_url}" . ($page + 1) . "'>Selanjutnya &raquo;</a></li>";
                    } else {
                        echo "<li class='disabled'><span>Selanjutnya &raquo;</span></li>";
                    }
                    echo "</ul>";
                }
                echo "</div>";

                echo "<div class='box-footer clearfix'>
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

    function disableRowInputs(form) {
        var rowInputs = form.querySelectorAll('.row-eskul-siswa input, input[name="jumlah_siswa"]');
        for (var i = 0; i < rowInputs.length; i++) {
            rowInputs[i].disabled = true;
        }
    }

    function submitHapusPayload(btn) {
        var form = btn.closest('form');
        var rows = form.querySelectorAll('tr.row-eskul-siswa');
        var payload = [];
        for (var i = 0; i < rows.length; i++) {
            var chk = rows[i].querySelector('.check-item');
            if (chk && chk.checked) {
                var nisnEl = rows[i].querySelector('.input-nisn');
                var kegEl  = rows[i].querySelector('.input-kegiatan');
                var idEl   = rows[i].querySelector('.input-id-nilai');
                payload.push({
                    nisn: nisnEl ? nisnEl.value : '',
                    kegiatan: kegEl ? kegEl.value : '',
                    id: idEl ? idEl.value : ''
                });
            }
        }
        var payloadHapusEl = document.getElementById('payload_hapus');
        if (payloadHapusEl) payloadHapusEl.value = JSON.stringify(payload);
        disableRowInputs(form);
        var hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'hapus';
        hiddenInput.value = '1';
        form.appendChild(hiddenInput);
        form.submit();
    }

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
                    submitHapusPayload(btn);
                }
            });
            return false;
        } else {
            if (confirm('Apakah Anda yakin ingin menghapus data ekstrakulikuler siswa yang dipilih?')) {
                submitHapusPayload(btn);
            }
        }
    }

    function validateSimpanSemuaSubmit() {
        var form = document.getElementById('formEskulPembina');
        var rows = form ? form.querySelectorAll('tr.row-eskul-siswa') : [];
        var allInputs = document.querySelectorAll('.input-deskripsi');
        var payload = [];

        for (var i = 0; i < rows.length; i++) {
            var descEl = rows[i].querySelector('.input-deskripsi');
            if (!descEl) continue;
            descEl.setCustomValidity('');
            var descVal = descEl.value.trim();
            // Hanya ambil baris yang deskripsinya diisi (yang kosong diabaikan)
            if (descVal !== '') {
                var nisnEl = rows[i].querySelector('.input-nisn');
                var klsEl  = rows[i].querySelector('.input-kode-kelas');
                var kegEl  = rows[i].querySelector('.input-kegiatan');
                var idEl   = rows[i].querySelector('.input-id-nilai');
                payload.push({
                    nisn: nisnEl ? nisnEl.value : '',
                    kode_kelas: klsEl ? klsEl.value : '',
                    kegiatan: kegEl ? kegEl.value : '',
                    deskripsi: descVal,
                    id: idEl ? idEl.value : ''
                });
            }
        }

        if (payload.length === 0) {
            if (allInputs.length > 0) {
                allInputs[0].setCustomValidity('Silakan isi setidaknya satu deskripsi siswa.');
                allInputs[0].reportValidity();
            }
            return false;
        }

        // Kirim hanya baris yang diisi dalam 1 field JSON agar tidak terkena batas max_input_vars
        var payloadSimpanEl = document.getElementById('payload_simpan');
        if (payloadSimpanEl) {
            payloadSimpanEl.value = JSON.stringify(payload);
        }
        if (form) {
            disableRowInputs(form);
        }
        return true;
    }

    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('input-deskripsi')) {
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