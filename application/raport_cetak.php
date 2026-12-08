<?php if ($_GET['act'] == '') {
  $filter_kelas = isset($_GET['id']) ? mysql_real_escape_string(trim($_GET['id'])) : '';
  $filter_tahun = isset($_GET['tahun']) ? mysql_real_escape_string(trim($_GET['tahun'])) : '';

  $k = $filter_kelas !== '' ? mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$filter_kelas'")) : null;
  $t = $filter_tahun !== '' ? mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$filter_tahun'")) : null;

  // Cek tahun akademik terbaru (aktif)
  $ta_latest_row = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
  $id_tahun_terbaru = $ta_latest_row ? $ta_latest_row['id_tahun_akademik'] : '';

  // Hanya guru biasa (bukan wali kelas, bukan penjamin mutu) yang dibatasi
  $is_admin_level = in_array($_SESSION['level'], array('superuser', 'admin', 'kepala'));
  $is_staff_khusus = (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
    || (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true)
    || (isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true)
    || (isset($_SESSION['walikelas']) && $_SESSION['walikelas'] == true);
  if (!$is_admin_level && !$is_staff_khusus && ($k['nip'] != $_SESSION['id'] && $_SESSION['level'] == 'guru')) {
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
      <div class="box-header rc-header-bar">
        <div class="rc-header-flex">
          <h3 class="box-title rc-title">
            <i class="fa fa-print text-primary"></i>
            Cetak Raport Siswa<?php echo ($t && !empty($t['nama_tahun'])) ? ' &mdash; <span class="text-primary">' . htmlspecialchars($t['nama_tahun']) . '</span>' : ''; ?>
          </h3>
          <div class="rc-controls-wrap">
            <form class="rc-filter-form" action='' method='GET'>
              <input type="hidden" name='view' value='raportcetak'>
              <select name='tahun' class="form-control input-sm rc-select">
                <?php
                echo "<option value=''>- Pilih Tahun Akademik -</option>";
                $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
                while ($th = mysql_fetch_array($tahun)) {
                  if ($filter_tahun == $th['id_tahun_akademik']) {
                    echo "<option value='$th[id_tahun_akademik]' selected>$th[nama_tahun]</option>";
                  } else {
                    echo "<option value='$th[id_tahun_akademik]'>$th[nama_tahun]</option>";
                  }
                }
                ?>
              </select>

              <select name='id' class="form-control input-sm rc-select">
                <?php if ($_SESSION['level'] == 'superuser' || $_SESSION['is_penjamin_mutu'] == true || $_SESSION['level'] == 'kepala' || $_SESSION['is_kurikulum'] == true || $_SESSION['is_kesiswaan'] == true) { ?>

                  <?php
                  echo "<option value=''>- Filter Kelas -</option>";
                  $kelas = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
                  while ($kl = mysql_fetch_array($kelas)) {
                    if ($filter_kelas == $kl['kode_kelas']) {
                      echo "<option value='$kl[kode_kelas]' selected>$kl[nama_kelas]</option>";
                    } else {
                      echo "<option value='$kl[kode_kelas]'>$kl[nama_kelas]</option>";
                    }
                  }
                  ?>
                <?php } elseif ($_SESSION['walikelas'] == true) { ?>
                  <?php
                  echo "<option value=''>- Filter Kelas -</option>";

                  $kelas = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '" . mysql_real_escape_string($_SESSION['kode_kelas_wali']) . "'"));
                  if ($kelas) {
                    $selected = ($filter_kelas == $kelas['kode_kelas']) ? 'selected' : '';
                    echo "<option value='{$kelas['kode_kelas']}' $selected>{$kelas['nama_kelas']}</option>";
                  }
                  ?>
                <?php } ?>

              </select>
              <?php $jenis_raport = isset($_GET['jenis_raport']) ? $_GET['jenis_raport'] : 'Umum'; ?>
              <select name='jenis_raport' class="form-control input-sm rc-select">
                  <option value='Umum' <?php if($jenis_raport=='Umum') echo 'selected'; ?>>Umum</option>
                  <option value='Khusus' <?php if($jenis_raport=='Khusus') echo 'selected'; ?>>Khusus</option>
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
            </form>
            
            <?php if ($_SESSION['level'] == 'superuser') { ?>
            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalTanggalCetak">
              <span class="glyphicon glyphicon-cog"></span> Setting Tanggal Cetak
            </button>
            <?php } ?>

          </div>
        </div>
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
        <?php if ($filter_kelas == '' || $filter_tahun == '') { ?>
          <div class="text-center" style="padding: 50px 15px; color: #c0392b;">
            <i class="fa fa-info-circle fa-2x" style="margin-bottom:8px; display:block;"></i>
            Silahkan memilih <b>Tahun Akademik</b> dan <b>Kelas</b> terlebih dahulu...
          </div>
        <?php } else { ?>
        <div class="table-responsive">
          <table id="example" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th width="40px">No</th>
                <th>NIPD</th>
                <th>NISN</th>
                <th>Nama Siswa</th>
                <th>Jenis Kelamin</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $is_tahun_aktif = ($filter_tahun == $id_tahun_terbaru);

              if ($is_tahun_aktif) {
                // Tahun akademik aktif: tampilkan seluruh siswa aktif di kelas tersebut
                // ATAU siswa yang sudah memiliki nilai pengetahuan pada kelas & tahun tersebut
                $tampil = mysql_query("
                  SELECT DISTINCT a.*, b.jenis_kelamin
                  FROM rb_siswa a
                  LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin = b.id_jenis_kelamin
                  WHERE a.status_siswa = 'Aktif' AND (
                      a.kode_kelas = '$filter_kelas'
                      OR a.nisn IN (
                          SELECT DISTINCT n.nisn
                          FROM rb_nilai_pengetahuan n
                          JOIN rb_jadwal_pelajaran j ON n.kodejdwl = j.kodejdwl
                          WHERE j.kode_kelas = '$filter_kelas' AND j.id_tahun_akademik = '$filter_tahun'
                      )
                  )
                  ORDER BY a.nama ASC
                ");
              } else {
                // Tahun akademik sebelumnya: ambil dari nilai pengetahuan atau riwayat arsip kelas
                $tampil = mysql_query("
                  SELECT DISTINCT a.*, b.jenis_kelamin
                  FROM rb_siswa a
                  LEFT JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin = b.id_jenis_kelamin
                  WHERE a.nisn IN (
                      SELECT DISTINCT n.nisn
                      FROM rb_nilai_pengetahuan n
                      JOIN rb_jadwal_pelajaran j ON n.kodejdwl = j.kodejdwl
                      WHERE j.kode_kelas = '$filter_kelas' AND j.id_tahun_akademik = '$filter_tahun'
                  )
                  OR a.nisn IN (
                      SELECT DISTINCT r.nisn
                      FROM rb_riwayat_kelas_siswa r
                      WHERE r.kode_kelas = '$filter_kelas' AND r.id_tahun_akademik = '$filter_tahun'
                  )
                  ORDER BY a.nama ASC
                ");
              }

              $no = 1;
              if ($tampil && mysql_num_rows($tampil) > 0) {
                while ($r = mysql_fetch_array($tampil)) {
                  $url_params = "id=$r[nisn]&kelas=$filter_kelas&tahun=$filter_tahun&jenis_raport=" . urlencode($jenis_raport);
                  $jk_text    = !empty($r['jenis_kelamin']) ? $r['jenis_kelamin'] : '-';
                  echo "<tr>
                                <td class='text-center'>$no</td>
                                <td>$r[nipd]</td>
                                <td>$r[nisn]</td>
                                <td>$r[nama]</td>
                                <td>$jk_text</td>
                                <td width='430px' class='text-center'>
                                  <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal.php?$url_params'><span class='glyphicon glyphicon-print'></span> Cover</a>
                                  <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal1.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 1</a>
                                  <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal2.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 2</a>
                                  <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal4.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 3</a>
                                  <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-hal6.php?$url_params'><span class='glyphicon glyphicon-print'></span> Hal 4</a>
                                  <a target='_BLANK' class='btn btn-primary btn-xs' href='print_raport/print-raport-lengkap.php?$url_params'><span class='glyphicon glyphicon-print'></span> Cetak Semua</a>
                                </td>
                              </tr>";
                  $no++;
                }
              } else {
                echo "<tr><td colspan='6' class='text-center text-muted' style='padding:25px;'>Belum ada data siswa pada kelas dan tahun akademik yang dipilih.</td></tr>";
              }
              ?>
            </tbody>
          </table>
        </div>
        <?php } ?>
      </div><!-- /.box-body -->
    </div>
  </div>

<?php } ?>

<style>
  .rc-header-bar {
    padding: 12px 15px !important;
    border-bottom: 1px solid #eef2f5;
  }
  .rc-header-bar:before,
  .rc-header-bar:after {
    display: none !important;
  }
  .rc-header-flex {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .rc-title {
    float: none !important;
    margin: 0 !important;
    font-size: 17px !important;
    font-weight: 600;
  }
  .rc-controls-wrap {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .rc-filter-form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin: 0;
  }
  .rc-select {
    width: auto !important;
    height: 30px !important;
    padding: 4px 8px !important;
    font-size: 12px !important;
  }
  .table-responsive {
    overflow-x: auto;
  }
  @media (max-width: 767px) {
    .rc-controls-wrap,
    .rc-filter-form,
    .rc-select {
      width: 100% !important;
    }
  }
</style>