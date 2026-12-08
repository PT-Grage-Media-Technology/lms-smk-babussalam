<?php if ($_GET[act] == '') {
  $k = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$_GET[tahun]'"));
  // if($k['nip'] != $_SESSION['id'] && $_SESSION['level'] == 'guru' && $_SESSION['is_penjamin_mutu'] != true){
  //   echo "<script>window.location='index.php';</script>";
  // }
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Cetak Transkrip Nilai Siswa</h3>
        <form style="margin-right:5px; margin-top:0px;" class="pull-right" action="" method="GET">
          <input type="hidden" name="view" value="raport_arsip">

          <!-- FILTER ANGKATAN -->
          <select name="angkatan" style="padding:4px">
            <option value="">- Pilih Angkatan -</option>
            <?php
            // Ambil semua data angkatan dari tabel rb_angkatan
            $angkatan_query = mysql_query("SELECT * FROM rb_angkatan ORDER BY tahun_angkatan DESC");
            while ($angkatan = mysql_fetch_array($angkatan_query)) {
              $selected = ($_GET['angkatan'] == $angkatan['tahun_angkatan']) ? 'selected' : '';
              echo "<option value='{$angkatan['tahun_angkatan']}' $selected>{$angkatan['tahun_angkatan']}</option>";
            }
            ?>
          </select>

          <!-- FILTER KELAS -->
          <select name="id" style="padding:4px">
            <?php
            echo "<option value=''>- Pilih Kelas -</option>";

            // Jika user adalah admin, kepala sekolah, atau tim manajemen
            if (
              $_SESSION['level'] == 'superuser' ||
              $_SESSION['is_penjamin_mutu'] == true ||
              $_SESSION['level'] == 'kepala' ||
              $_SESSION['is_kurikulum'] == true ||
              $_SESSION['is_kesiswaan'] == true
            ) {
              $kelas = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
              while ($k = mysql_fetch_array($kelas)) {
                $selected = ($_GET['id'] == $k['kode_kelas']) ? 'selected' : '';
                echo "<option value='{$k['kode_kelas']}' $selected>{$k['nama_kelas']}</option>";
              }
            }
            // Jika user adalah wali kelas
            elseif ($_SESSION['walikelas'] == true) {
              $kelas = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '" . $_SESSION['kode_kelas_wali'] . "'"));
              if ($kelas) {
                $selected = ($_GET['id'] == $kelas['kode_kelas']) ? 'selected' : '';
                echo "<option value='{$kelas['kode_kelas']}' $selected>{$kelas['nama_kelas']}</option>";
              }
            }
            ?>
          </select>

          <input type="submit" style="margin-top:-4px;" class="btn btn-success btn-sm" value="Lihat">
        </form>
        <a href="index.php?view=raport_arsip&act=setting" class="btn btn-primary">
          Setting Nomor Cetak
        </a>
        <?php if (isset($_GET['angkatan']) && isset($_GET['id'])) { ?>
          <a href="/application/raport/cetak_semua_transkrip.php?angkatan=<?php echo $_GET['angkatan']; ?>&id=<?php echo $_GET['id']; ?>"
            class="btn btn-success">
            Cetak Semua
          </a>
        <?php } ?>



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
              $tampil = mysql_query("SELECT * FROM rb_siswa a
                                              JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin                                             
                                                where a.kode_kelas='$_GET[id]' AND a.angkatan = '$_GET[angkatan]' AND status_siswa='Lulus' ORDER BY a.id_siswa");
              $no = 1;                  
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td width=40px>$no</td>
                              <td>$r[nipd]</td>
                              <td>$r[nisn]</td>
                              <td>$r[nama]</td>
                              <td>$r[jenis_kelamin]</td>
                              <td width='420px'><center>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='application/raport/raport_arsip_cetak.php?id=$r[nisn]&kelas=$r[kode_kelas]'><span class='glyphicon glyphicon-print'></span> Cetak Transkrip Nilai</a>
                              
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
      if ($_GET[kelas] == '' and $_GET[tahun] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>

<?php } elseif ($_GET[act] == 'setting') { ?>
  <?php
  // ambil id_identitas_sekolah langsung dari database
  $q = mysql_query("SELECT id_identitas_sekolah FROM rb_identitas_sekolah LIMIT 1");
  $r = mysql_fetch_assoc($q);
  $id = $r['id_identitas_sekolah']; // hasil id dari tabel

  if (isset($_POST['simpan'])) {
    $nomor_cetak = mysql_real_escape_string($_POST['nomor_cetak']);

    mysql_query("UPDATE rb_identitas_sekolah 
               SET nomor_cetak='$nomor_cetak' 
               WHERE id_identitas_sekolah='$id'");

    echo "<script>
    alert('Nomor cetak berhasil diperbarui!');
    window.location.href = window.location.href;
  </script>";
  }

  // ambil nomor cetak saat ini untuk ditampilkan di form
  $data = mysql_fetch_assoc(mysql_query("SELECT nomor_cetak FROM rb_identitas_sekolah WHERE id_identitas_sekolah='$id'"));
  $current = isset($data['nomor_cetak']) ? $data['nomor_cetak'] : '';


  ?>

  <div class="col-xs-12">
    <div class="box box-success">
      <div class="box-header with-border">
        <h3 class="box-title">Setting Nomor Cetak</h3>
      </div>
      <div class="box-body">
        <form action="" method="POST" class="form-horizontal">
          <div class="form-group">
            <label for="nomor_cetak" class="col-sm-2 control-label">Nomor Cetak</label>
            <div class="col-sm-6">
              <input type="text" name="nomor_cetak" id="nomor_cetak" class="form-control"
                placeholder="Masukkan nomor cetak..." value="<?php echo htmlentities($current); ?>" required>
            </div>
          </div>

          <div class="form-group">
            <div class="col-sm-offset-2 col-sm-6">
              <a href="/index.php?view=raport_arsip" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Kembali
              </a>
              <button type="submit" name="simpan" class="btn btn-success">
                <i class="fa fa-save"></i> Simpan
              </button>
            </div>
          </div>
        </form>
      </div>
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