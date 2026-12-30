<?php if ($_GET['act'] == '') {
  $k = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$_GET[tahun]'"));
  if ($k['nip'] != $_SESSION['id'] && $_SESSION['level'] == 'guru' && $_SESSION['is_penjamin_mutu'] != true) {
    echo "<script>window.location='index.php';</script>";
  }
?>

  <?php
  // ===== AMBIL DATA IDENTITAS SEKOLAH =====
  $identitas = mysql_fetch_array(mysql_query("
    SELECT * FROM rb_identitas_sekolah 
    ORDER BY id_identitas_sekolah DESC LIMIT 1
"));

  // ===== HANDLE FORM SUBMIT TANGGAL CETAK =====
  if (isset($_POST['tanggal_cetak_identitas_raport'])) {

    $tanggal = mysql_real_escape_string($_POST['tanggal_cetak_identitas_raport']);
    $id      = intval($identitas['id_identitas_sekolah']);

    // Update hanya 1 kolom
    mysql_query("UPDATE rb_identitas_sekolah SET 
                    tanggal_cetak_identitas_raport = '$tanggal'
                 WHERE id_identitas_sekolah = '$id'");

    echo "<script>
            alert('Tanggal cetak berhasil disimpan!');
            window.location.href = window.location.href;
          </script>";
    exit;
  }
  ?>


  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <div class="clearfix">
          <h3 class="box-title pull-left">Data Arsip Rapot <?php echo $_GET['tahun']; ?></h3>
          <div class="pull-right" style="display: flex; align-items: center; gap: 10px;">
            <form style='margin-right:5px; margin-top:0px' action='' method='GET'>
              <input type="hidden" name='view' value='archive_siswa_admin'>
              <select name='tahun' style='padding:4px'>
                <?php
                echo "<option value=''>- Pilih Tahun Akademik -</option>";
                $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 100 OFFSET 2");
                while ($k = mysql_fetch_array($tahun)) {
                  if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                    echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
                  } else {
                    echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
                  }
                }
                ?>
              </select>

              <select name='id' style='padding:4px'>
                <?php if ($_SESSION['level'] == 'superuser' || $_SESSION['is_penjamin_mutu'] == true || $_SESSION['level'] == 'kepala' || $_SESSION['is_kurikulum'] == true || $_SESSION['is_kesiswaan'] == true) { ?>

                  <?php
                  echo "<option value=''>- Filter Kelas -</option>";
                  $kelas = mysql_query("SELECT * FROM rb_kelas");
                  while ($k = mysql_fetch_array($kelas)) {
                    if ($_GET['id'] == $k['kode_kelas']) {
                      echo "<option value='$k[kode_kelas]' selected>$k[nama_kelas]</option>";
                    } else {
                      echo "<option value='$k[kode_kelas]'>$k[nama_kelas]</option>";
                    }
                  }
                  ?>
                <?php } elseif ($_SESSION['walikelas'] == true) { ?>
                  <?php
                  echo "<option value=''>- Filter Kelas -</option>";

                  $kelas = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '" . $_SESSION['kode_kelas_wali'] . "'"));
                  if ($kelas) {
                    $selected = ($_GET['id'] == $kelas['kode_kelas']) ? 'selected' : '';
                    echo "<option value='{$kelas['kode_kelas']}' $selected>{$kelas['nama_kelas']}</option>";
                  }
                  ?>
                <?php } ?>

              </select>
              <?php $jenis_raport = isset($_GET['jenis_raport']) ? $_GET['jenis_raport'] : 'Umum'; ?>
              <select name='jenis_raport' style='padding:4px'>
                  <option value='Umum' <?php if($jenis_raport=='Umum') echo 'selected'; ?>>Umum</option>
                  <option value='Khusus' <?php if($jenis_raport=='Khusus') echo 'selected'; ?>>Khusus</option>
              </select>
              <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            </form>
            
            <?php if ($_SESSION['level'] == 'superuser') { ?>
            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalTanggalCetak">
              <span class="glyphicon glyphicon-cog"></span> Setting Tanggal Cetak
            </button>
            <?php } ?>

          </div>
        </div>
        <!-- Modal Setting Tanggal Cetak -->
        <!-- Modal Setting Tanggal Cetak -->
        <div class="modal fade" id="modalTanggalCetak" tabindex="-1" role="dialog" aria-labelledby="modalTanggalCetakLabel">
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalTanggalCetakLabel">Setting Tanggal Cetak</h4>
              </div>

              <form id="formTanggalCetak" method="post" action="">
                <div class="modal-body">
                  <div class="form-group">
                    <label for="tanggal_cetak">Tanggal Cetak</label>
                    <input type="text" class="form-control datepicker"
                      id="tanggal_cetak_identitas_raport"
                      name="tanggal_cetak_identitas_raport"
                      value="<?php echo $identitas['tanggal_cetak_identitas_raport']; ?>"
                      placeholder="Pilih tanggal" required>
                  </div>
                </div>

                <div class="modal-footer">
                  <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                  <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
              </form>

            </div>
          </div>
        </div>
      </div><!-- /.box-header -->
      <div class="box-body">
        <div class="table-responsive">
          <table id="example" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>No</th>
                <th>NIPD</th>
                <th>NISN</th>
                <th>Nama Siswa</th>
                <th>Jenis Kelamin</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("
                SELECT DISTINCT a.*, b.jenis_kelamin 
                FROM rb_siswa a 
                JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                WHERE a.nisn IN (
                    SELECT DISTINCT n.nisn 
                    FROM rb_nilai_pengetahuan n 
                    JOIN rb_jadwal_pelajaran j ON n.kodejdwl = j.kodejdwl 
                    WHERE j.kode_kelas = '$_GET[id]' AND j.id_tahun_akademik = '$_GET[tahun]'
                ) 
                ORDER BY a.nama ASC
              ");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                $url_params = "id=$r[nisn]&kelas=$_GET[id]&tahun=$_GET[tahun]&jenis_raport=$jenis_raport";
                echo "<tr><td width=40px>$no</td>
                              <td>$r[nipd]</td>
                              <td>$r[nisn]</td>
                              <td>$r[nama]</td>
                              <td>$r[jenis_kelamin]</td>
                              <td width='420px'><center>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal.php?$url_params'><span class='glyphicon glyphicon-print'></span> Cover</a>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal1.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 1</a>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal2.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 2</a>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal4.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 3</a>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal6.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 4</a>
                               <a target='_BLANK' class='btn btn-primary btn-xs' href='print_raport/print-raport-lengkap.php?$url_params'>
  <span class='glyphicon glyphicon-print'></span> Cetak Semua
</a>

                               
                                </center></td>";
                echo "</tr>";
                $no++;
              }
              // <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal3.php?id=$r[nisn]&kelas=$r[kode_kelas]&tahun=$_GET[tahun]'><span class='glyphicon glyphicon-print'></span> Hal 3</a>
              // <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal5.php?id=$r[nisn]&kelas=$r[kode_kelas]&tahun=$_GET[tahun]'><span class='glyphicon glyphicon-print'></span> Hal 5</a>
              ?>
            </tbody>
          </table>
        </div>
      </div><!-- /.box-body -->
      <?php
      if ($_GET['id'] == '' and $_GET['tahun'] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>

<?php } ?>

<style>
  .table-responsive {
    overflow-x: auto;
    /* Hanya aktifkan scroll horizontal jika diperlukan */
  }

  @media (min-width: 768px) {
    .table-responsive {
      overflow-x: visible;
      /* Nonaktifkan scroll horizontal di desktop */
    }
  }
</style>
