<?php
$id_jadwal = isset($_GET['id']) ? $_GET['id'] : '';

if ($_GET['act'] == '') {
    // Migrate: Add foto column if not exists
    @mysql_query("ALTER TABLE rb_agenda_ekstrakulikuler ADD COLUMN foto VARCHAR(255) DEFAULT NULL");

    // Info Ekstrakurikuler
    $d = mysql_fetch_array(mysql_query("SELECT a.*, b.nama_ekstrakulikuler, c.nama_guru 
                                        FROM rb_jadwal_ekstrakulikuler a 
                                        JOIN rb_ekstrakulikuler b ON a.id_ekstrakulikuler=b.id_ekstrakulikuler 
                                        JOIN rb_guru c ON a.nip_pembina=c.nip 
                                        WHERE a.id_jadwal_ekstrakulikuler='$id_jadwal'"));

    // Pengecekan akses
    if ($_SESSION['id'] != $d['nip_pembina'] && $_SESSION['level'] != 'kepala' && $_SESSION['level'] != 'admin') {
        echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Akses Ditolak',
                    text: 'Anda tidak memiliki akses ke jadwal ini.',
                    confirmButtonColor: '#3085d6'
                }).then(function() {
                    history.back();
                });
              </script>";
        exit;
    }

    // Handle Delete - PRG Pattern (harus sebelum render HTML)
    if (isset($_GET['hapus'])) {
        mysql_query("DELETE FROM rb_agenda_ekstrakulikuler WHERE id_agenda_ekstrakulikuler='$_GET[hapus]'");
        echo "<script>document.location='index.php?view=agenda_ekskul&id=$id_jadwal&status=hapus_sukses';</script>";
        exit;
    }

    if (isset($_POST['tambah'])) {
        $tgl = tgl_simpan($_POST['d']);
        
        $foto = '';
        if (isset($_FILES['foto']) && $_FILES['foto']['name'] != '') {
            if (is_video_or_audio_file($_FILES['foto']['name'], $_FILES['foto']['tmp_name'])) {
                show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
            }
            $foto = date('YmdHis') . '-' . basename($_FILES['foto']['name']);
            move_uploaded_file($_FILES['foto']['tmp_name'], 'foto_agenda/' . $foto);
        }

        $result = mysql_query("INSERT INTO rb_agenda_ekstrakulikuler (id_jadwal_ekstrakulikuler, nip_pembina, id_ekstrakulikuler, tanggal, hari, tujuan_pembelajaran, materi, pertemuan, jam_mulai, jam_selesai, foto, created_at) 
                     VALUES ('$id_jadwal', '$_SESSION[id]', '$d[id_ekstrakulikuler]', '$tgl', '$_POST[c]', '$_POST[tujuan_pembelajaran]', '$_POST[f]', '$_POST[pertemuan]', '$_POST[jam_mulai]', '$_POST[jam_selesai]', '$foto', '" . date('Y-m-d H:i:s') . "')");
        $status = $result ? 'tambah_sukses' : 'tambah_gagal';
        echo "<script>document.location='index.php?view=agenda_ekskul&id=$id_jadwal&status=$status';</script>";
        exit;
    }

    // Handle update agenda (inline form) - PRG Pattern
    if (isset($_POST['update'])) {
        $tgl = tgl_simpan($_POST['d']);
        
        $update_foto = "";
        if (isset($_FILES['foto']) && $_FILES['foto']['name'] != '') {
            if (is_video_or_audio_file($_FILES['foto']['name'], $_FILES['foto']['tmp_name'])) {
                show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
            }
            $foto = date('YmdHis') . '-' . basename($_FILES['foto']['name']);
            if (move_uploaded_file($_FILES['foto']['tmp_name'], 'foto_agenda/' . $foto)) {
                $update_foto = ", foto='$foto'";
            }
        }

        $result = mysql_query("UPDATE rb_agenda_ekstrakulikuler SET 
                        hari = '$_POST[c]',
                        tanggal = '$tgl',
                        jam_mulai = '$_POST[jam_mulai]',
                        jam_selesai = '$_POST[jam_selesai]',
                        pertemuan = '$_POST[pertemuan]',
                        tujuan_pembelajaran = '$_POST[tujuan_pembelajaran]',
                        materi = '$_POST[f]'
                        $update_foto
                     WHERE id_agenda_ekstrakulikuler = '$_POST[id]'");
        $status = $result ? 'update_sukses' : 'update_gagal';
        echo "<script>document.location='index.php?view=agenda_ekskul&id=$id_jadwal&status=$status';</script>";
        exit;
    }

    // Tampilkan SweetAlert berdasarkan status redirect
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    if ($status == 'tambah_sukses') {
        echo "<script>
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Agenda berhasil ditambahkan.', showConfirmButton: false, timer: 1500 });
              </script>";
    } elseif ($status == 'tambah_gagal') {
        echo "<script>
                Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Agenda gagal ditambahkan. Silakan coba lagi.', confirmButtonColor: '#d33' });
              </script>";
    } elseif ($status == 'update_sukses') {
        echo "<script>
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Agenda berhasil diupdate.', showConfirmButton: false, timer: 1500 });
              </script>";
    } elseif ($status == 'update_gagal') {
        echo "<script>
                Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Agenda gagal diupdate. Silakan coba lagi.', confirmButtonColor: '#d33' });
              </script>";
    } elseif ($status == 'hapus_sukses') {
        echo "<script>
                Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Data agenda berhasil dihapus.', showConfirmButton: false, timer: 1500 });
              </script>";
    }

    $pertemuan_ke = mysql_num_rows(mysql_query("SELECT * FROM rb_agenda_ekstrakulikuler WHERE id_jadwal_ekstrakulikuler='$id_jadwal'")) + 1;

    echo "<div class='col-xs-12 col-md-12'>  
            <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Agenda Ekstrakurikuler</h3>
                  <button type='button' class='pull-right btn btn-primary btn-sm' onclick='toggleFormAgenda()'><i class='fa fa-plus'></i> Tambahkan Agenda</button>
                </div>
                <div class='box-body'>
                    <div class='table-responsive'>
                        <table class='table table-condensed table-hover'>
                          <tbody>
                            <tr><th width='120px' scope='row'>Ekstrakurikuler</th> <td>$d[nama_ekstrakulikuler]</td></tr>
                            <tr><th scope='row'>Nama Pembina</th> <td>$d[nama_guru]</td></tr>
                            <tr><th scope='row'>Hari / Jam</th> <td>$d[hari] / " . substr($d['jam_mulai'], 0, 5) . " - " . substr($d['jam_selesai'], 0, 5) . " WIB</td></tr>
                          </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class='box'>
                <div class='box-body'>
                    <div class='table-responsive'>
                        <table id='example' class='table table-bordered table-striped text-center'>
                            <thead>
                              <tr>
                                <th style='width:20px'>No</th>
                                <th>Hari</th>
                                <th style='width:90px'>Tanggal</th>
                                <th style='width:70px'>Mulai</th>
                                <th style='width:70px'>Selesai</th>
                                <th>Tujuan Pembelajaran</th>
                                <th style='width:70px'>Pertemuan</th>
                                <th>Materi</th>
                                <th>Foto/Bukti</th>
                                <th>Action</th>
                              </tr>
                            </thead>
                            <tbody>";
    
    $tampil = mysql_query("SELECT * FROM rb_agenda_ekstrakulikuler WHERE id_jadwal_ekstrakulikuler='$id_jadwal' ORDER BY tanggal ASC");
    $no = 1;
    
    if (mysql_num_rows($tampil) == 0) {
        echo "<tr><td colspan='9' style='text-align:center;'>Tidak ada data</td></tr>";
    } else {
        while ($r = mysql_fetch_array($tampil)) {
            // Escape data for JS data attributes
            $tujuan_escaped = htmlspecialchars($r['tujuan_pembelajaran'], ENT_QUOTES);
            $materi_escaped = htmlspecialchars($r['materi'], ENT_QUOTES);
            $tanggal_view = tgl_view($r['tanggal']);
            
            echo "<tr>
                    <td>{$no}</td>
                    <td>{$r['hari']}</td>
                    <td>" . tgl_indo($r['tanggal']) . "</td>
                    <td align='center'>" . substr($r['jam_mulai'], 0, 5) . "</td>
                    <td align='center'>" . substr($r['jam_selesai'], 0, 5) . "</td>
                    <td>{$r['tujuan_pembelajaran']}</td>
                    <td>{$r['pertemuan']}</td>
                    <td>{$r['materi']}</td>
                    <td>" . (!empty($r['foto']) ? "<a href='foto_agenda/{$r['foto']}' target='_blank' class='btn btn-xs btn-info'><i class='fa fa-image'></i> Lihat</a>" : "Tidak ada") . "</td>
                    <td style='width: 200px; !important'><center>
                        <a class='btn btn-success btn-xs' title='Absen' href='index.php?view=absen_ekskul&id_agenda={$r['id_agenda_ekstrakulikuler']}'><span class='glyphicon glyphicon-check'>Absen</span></a>
                        <a class='btn btn-warning btn-xs' title='Edit Data' href='javascript:void(0)' 
                           onclick='editAgenda(this)'
                           data-id='{$r['id_agenda_ekstrakulikuler']}'
                           data-hari='{$r['hari']}'
                           data-tanggal='{$tanggal_view}'
                           data-jam_mulai='" . substr($r['jam_mulai'], 0, 5) . "'
                           data-jam_selesai='" . substr($r['jam_selesai'], 0, 5) . "'
                           data-pertemuan='{$r['pertemuan']}'
                           data-tujuan='{$tujuan_escaped}'
                           data-materi='{$materi_escaped}'
                        ><span class='glyphicon glyphicon-edit'>Edit</span></a>
                        <a class='btn btn-danger btn-xs' title='Delete Data' href='javascript:void(0)' onclick='hapusAgenda({$r['id_agenda_ekstrakulikuler']}, $id_jadwal)'><span class='glyphicon glyphicon-remove'>Hapus</span></a>
                    </center></td>
                  </tr>";
            $no++;
        }
    }
    
    echo "                  </tbody>
                        </table>
                    </div>
                </div>
            </div>
          </div>

          <!-- FORM TAMBAH AGENDA (Hidden by default) -->
          <div class='col-xs-12 col-md-12' id='formAgendaContainer' style='display:none;'>
            <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'><i class='fa fa-plus-circle'></i> Tambah Agenda Ekstrakurikuler</h3>
                  <button type='button' class='btn btn-default btn-sm pull-right' onclick='toggleFormAgenda()'><i class='fa fa-times'></i> Tutup</button>
                </div>
                <form method='POST' class='form-horizontal' id='formTambahAgenda' action='' enctype='multipart/form-data'>
                <div class='box-body'>
                    <div class='col-md-12'>
                      <table class='table table-condensed table-bordered'>
                      <tbody>
                        <tr>
                          <th scope='row' width='150px'>Hari</th>
                          <td>
                              <select class='form-control' name='c'>
                                  <option value='Senin'" . ($d['hari'] == 'Senin' ? ' selected' : '') . ">Senin</option>
                                  <option value='Selasa'" . ($d['hari'] == 'Selasa' ? ' selected' : '') . ">Selasa</option>
                                  <option value='Rabu'" . ($d['hari'] == 'Rabu' ? ' selected' : '') . ">Rabu</option>
                                  <option value='Kamis'" . ($d['hari'] == 'Kamis' ? ' selected' : '') . ">Kamis</option>
                                  <option value='Jumat'" . ($d['hari'] == 'Jumat' ? ' selected' : '') . ">Jumat</option>
                                  <option value='Sabtu'" . ($d['hari'] == 'Sabtu' ? ' selected' : '') . ">Sabtu</option>
                                  <option value='Minggu'" . ($d['hari'] == 'Minggu' ? ' selected' : '') . ">Minggu</option>
                              </select>
                          </td>
                        </tr>
                        <tr><th scope='row'>Tanggal</th>  <td><input type='text' style='border-radius:0px; padding-left:12px' class='datepicker form-control' id='datepicker_tambah' value='" . date('d-m-Y') . "' name='d' data-date-format='dd-mm-yyyy'></td></tr>
                        <tr><th scope='row'>Jam Mulai</th>  <td><input type='time' class='form-control' value='" . substr($d['jam_mulai'], 0, 5) . "' name='jam_mulai'></td></tr>
                        <tr><th scope='row'>Jam Selesai</th>  <td><input type='time' class='form-control' value='" . substr($d['jam_selesai'], 0, 5) . "' name='jam_selesai'></td></tr>
                        <tr><th scope='row'>Pertemuan Ke-</th>  <td><input type='number' class='form-control' value='$pertemuan_ke' name='pertemuan'></td></tr>
                        <tr><th scope='row'>Tujuan Pembelajaran</th>  <td><textarea style='height:60px' class='form-control' name='tujuan_pembelajaran'></textarea></td></tr>
                        <tr><th scope='row'>Materi</th>  <td><textarea style='height:80px' class='form-control' name='f'></textarea></td></tr>
                        <tr><th scope='row'>Foto / Bukti</th>  <td><input type='file' class='form-control' name='foto' accept='.png,.jpg,.jpeg,.gif,.webp'><small style='display:block; color:#777;'>Mendukung Foto/Gambar (PNG, JPG, WEBP). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small></td></tr>
                      </tbody>
                      </table>
                    </div>
                </div>
                <div class='box-footer'>
                    <button type='button' class='btn btn-info' onclick='konfirmasiTambah()'><i class='fa fa-save'></i> Tambahkan</button>
                    <button type='button' class='btn btn-default pull-right' onclick='toggleFormAgenda()'>Cancel</button>
                </div>
                <input type='hidden' name='tambah' value='1'>
                </form>
            </div>
          </div>

          <!-- FORM EDIT AGENDA (Hidden by default) -->
          <div class='col-xs-12 col-md-12' id='formEditContainer' style='display:none;'>
            <div class='box box-warning'>
                <div class='box-header with-border'>
                  <h3 class='box-title'><i class='fa fa-pencil'></i> Edit Agenda Ekstrakurikuler</h3>
                  <button type='button' class='btn btn-default btn-sm pull-right' onclick='tutupFormEdit()'><i class='fa fa-times'></i> Tutup</button>
                </div>
                <form method='POST' class='form-horizontal' id='formEditAgenda' action='' enctype='multipart/form-data'>
                <input type='hidden' name='id' id='edit_id' value=''>
                <div class='box-body'>
                    <div class='col-md-12'>
                      <table class='table table-condensed table-bordered'>
                      <tbody>
                        <tr>
                          <th scope='row' width='150px'>Hari</th>
                          <td>
                              <select class='form-control' name='c' id='edit_hari'>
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
                        <tr><th scope='row'>Tanggal</th>  <td><input type='text' style='border-radius:0px; padding-left:12px' class='form-control' id='edit_tanggal' value='' name='d' data-date-format='dd-mm-yyyy'></td></tr>
                        <tr><th scope='row'>Jam Mulai</th>  <td><input type='time' class='form-control' id='edit_jam_mulai' value='' name='jam_mulai'></td></tr>
                        <tr><th scope='row'>Jam Selesai</th>  <td><input type='time' class='form-control' id='edit_jam_selesai' value='' name='jam_selesai'></td></tr>
                        <tr><th scope='row'>Pertemuan Ke-</th>  <td><input type='number' class='form-control' id='edit_pertemuan' value='' name='pertemuan'></td></tr>
                        <tr><th scope='row'>Tujuan Pembelajaran</th>  <td><textarea style='height:60px' class='form-control' id='edit_tujuan' name='tujuan_pembelajaran'></textarea></td></tr>
                        <tr><th scope='row'>Materi</th>  <td><textarea style='height:80px' class='form-control' id='edit_materi' name='f'></textarea></td></tr>
                        <tr><th scope='row'>Foto / Bukti (Baru)</th>  <td><input type='file' class='form-control' name='foto' accept='.png,.jpg,.jpeg,.gif,.webp'><small style='display:block; color:#777;'>Kosongkan jika tidak ingin mengubah foto lama. Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small></td></tr>
                      </tbody>
                      </table>
                    </div>
                </div>
                <div class='box-footer'>
                    <button type='button' class='btn btn-warning' onclick='konfirmasiUpdate()'><i class='fa fa-save'></i> Update</button>
                    <button type='button' class='btn btn-default pull-right' onclick='tutupFormEdit()'>Cancel</button>
                </div>
                <input type='hidden' name='update' value='1'>
                </form>
            </div>
          </div>

          <script>
          // ========== TOGGLE FORM TAMBAH ==========
          function toggleFormAgenda() {
              var form = document.getElementById('formAgendaContainer');
              var editForm = document.getElementById('formEditContainer');
              if (form.style.display === 'none' || form.style.display === '') {
                  // Tutup form edit jika terbuka
                  editForm.style.display = 'none';
                  form.style.display = 'block';
                  form.scrollIntoView({behavior: 'smooth', block: 'start'});
                  // Re-initialize datepicker
                  if (typeof $ !== 'undefined' && $.fn.datepicker) {
                      $('#datepicker_tambah').datepicker({format: 'dd-mm-yyyy', autoclose: true});
                  }
              } else {
                  form.style.display = 'none';
              }
          }

          // ========== KONFIRMASI TAMBAH AGENDA ==========
          function konfirmasiTambah() {
              Swal.fire({
                  title: 'Tambahkan Agenda?',
                  text: 'Apakah Anda yakin ingin menambahkan agenda ini?',
                  icon: 'question',
                  showCancelButton: true,
                  confirmButtonColor: '#00c0ef',
                  cancelButtonColor: '#6c757d',
                  confirmButtonText: 'Ya, tambahkan!',
                  cancelButtonText: 'Batal'
              }).then(function(result) {
                  if (result.isConfirmed) {
                      document.getElementById('formTambahAgenda').submit();
                  }
              });
          }

          // ========== EDIT AGENDA (populate form & show) ==========
          function editAgenda(el) {
              var formTambah = document.getElementById('formAgendaContainer');
              var formEdit = document.getElementById('formEditContainer');

              // Tutup form tambah jika terbuka
              formTambah.style.display = 'none';

              // Populate form edit dari data attributes
              document.getElementById('edit_id').value = el.getAttribute('data-id');
              document.getElementById('edit_hari').value = el.getAttribute('data-hari');
              document.getElementById('edit_tanggal').value = el.getAttribute('data-tanggal');
              document.getElementById('edit_jam_mulai').value = el.getAttribute('data-jam_mulai');
              document.getElementById('edit_jam_selesai').value = el.getAttribute('data-jam_selesai');
              document.getElementById('edit_pertemuan').value = el.getAttribute('data-pertemuan');
              document.getElementById('edit_tujuan').value = el.getAttribute('data-tujuan');
              document.getElementById('edit_materi').value = el.getAttribute('data-materi');

              // Tampilkan form edit
              formEdit.style.display = 'block';
              formEdit.scrollIntoView({behavior: 'smooth', block: 'start'});

              // Re-initialize datepicker
              if (typeof $ !== 'undefined' && $.fn.datepicker) {
                  $('#edit_tanggal').datepicker({format: 'dd-mm-yyyy', autoclose: true});
              }
          }

          // ========== TUTUP FORM EDIT ==========
          function tutupFormEdit() {
              document.getElementById('formEditContainer').style.display = 'none';
          }

          // ========== KONFIRMASI UPDATE AGENDA ==========
          function konfirmasiUpdate() {
              Swal.fire({
                  title: 'Update Agenda?',
                  text: 'Apakah Anda yakin ingin mengupdate agenda ini?',
                  icon: 'question',
                  showCancelButton: true,
                  confirmButtonColor: '#f39c12',
                  cancelButtonColor: '#6c757d',
                  confirmButtonText: 'Ya, update!',
                  cancelButtonText: 'Batal'
              }).then(function(result) {
                  if (result.isConfirmed) {
                      document.getElementById('formEditAgenda').submit();
                  }
              });
          }

          // ========== HAPUS AGENDA ==========
          function hapusAgenda(idAgenda, idJadwal) {
              Swal.fire({
                  title: 'Yakin hapus?',
                  text: 'Data agenda yang dihapus tidak dapat dikembalikan!',
                  icon: 'warning',
                  showCancelButton: true,
                  confirmButtonColor: '#d33',
                  cancelButtonColor: '#6c757d',
                  confirmButtonText: 'Ya, hapus!',
                  cancelButtonText: 'Batal'
              }).then(function(result) {
                  if (result.isConfirmed) {
                      document.location = 'index.php?view=agenda_ekskul&hapus=' + idAgenda + '&id=' + idJadwal;
                  }
              });
          }
          </script>";

} elseif ($_GET['act'] == 'tambah') {
    // Redirect ke halaman utama (form sekarang inline)
    echo "<script>document.location='index.php?view=agenda_ekskul&id=$id_jadwal';</script>";

} elseif ($_GET['act'] == 'edit') {
    // Redirect ke halaman utama (form edit sekarang inline)
    $jdwl = isset($_GET['jdwl']) ? $_GET['jdwl'] : $id_jadwal;
    echo "<script>document.location='index.php?view=agenda_ekskul&id=$jdwl';</script>";
}
?>
