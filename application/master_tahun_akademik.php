<?php if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Tahun Akademik </h3>
        <?php if ($_SESSION['level'] != 'kepala') { ?>
          <a class='pull-right btn btn-primary btn-sm' href='index.php?view=tahunakademik&act=tambah'>Tambahkan Data</a>
        <?php } ?>
      </div><!-- /.box-header -->
      <div class="box-body">
        <div class="table-responsive"> <!-- Menambahkan kelas table-responsive di sini -->
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Kode Tahun Akademik</th>
                <th>Nama Tahun</th>
                <th>Keterangan</th>
                <th>Aktif</th>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                  <th style='width:70px'>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC;
");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td>$no</td>
                          <td>$r[id_tahun_akademik]</td>
                          <td>$r[nama_tahun]</td>
                          <td>$r[keterangan]</td>
                          <td>$r[aktif]</td>";
                if ($_SESSION['level'] != 'kepala') {
                  echo "<td><center>
                          <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=tahunakademik&act=edit&id=$r[id_tahun_akademik]'><span class='glyphicon glyphicon-edit'></span></a>
                          <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=tahunakademik&hapus=$r[id_tahun_akademik]' onclick=\"return confirm('Yakin ingin menghapus Tahun Akademik $r[id_tahun_akademik] ($r[nama_tahun])?')\"><span class='glyphicon glyphicon-remove'></span></a>
                        </center></td>";
                }
                echo "</tr>";
                $no++;
              }
              if (isset($_GET['hapus'])) {
                $hapusId = mysql_real_escape_string($_GET['hapus']);
                $cekDipakai = mysql_query("SELECT COUNT(*) AS jml FROM rb_jadwal_pelajaran WHERE id_tahun_akademik='$hapusId'");
                $rowDipakai = $cekDipakai ? mysql_fetch_assoc($cekDipakai) : array('jml' => 0);
                if ((int)$rowDipakai['jml'] > 0) {
                  echo "<script>alert('Tahun Akademik $hapusId tidak dapat dihapus karena sudah digunakan pada {$rowDipakai['jml']} jadwal pelajaran. Silakan ubah status Aktif menjadi Tidak.'); document.location='index.php?view=tahunakademik';</script>";
                } else {
                  mysql_query("DELETE FROM rb_tahun_akademik WHERE id_tahun_akademik='$hapusId'");
                  echo "<script>document.location='index.php?view=tahunakademik';</script>";
                }
              }
              ?>
            </tbody>
          </table>
        </div> <!-- Akhir div table-responsive -->
      </div><!-- /.box-body -->
    </div><!-- /.box -->
  </div>

<?php
} elseif ($_GET['act'] == 'edit') {
  $errorEdit = '';
  if (isset($_POST['update'])) {
    $idAsli = mysql_real_escape_string(trim($_POST['id']));
    $namaTahun = mysql_real_escape_string(trim($_POST['b']));
    $keterangan = mysql_real_escape_string(trim($_POST['c']));
    $aktif = (isset($_POST['d']) && $_POST['d'] == 'Ya') ? 'Ya' : 'Tidak';

    if ($namaTahun === '' || $keterangan === '') {
      $errorEdit = 'Nama Tahun dan Keterangan tidak boleh kosong.';
    } else {
      if ($aktif === 'Ya') {
        mysql_query("UPDATE rb_tahun_akademik SET aktif = 'Tidak'");
      }
      $qUpd = mysql_query("UPDATE rb_tahun_akademik SET
                             nama_tahun = '$namaTahun',
                             keterangan = '$keterangan',
                             aktif = '$aktif'
                           WHERE id_tahun_akademik = '$idAsli'");
      if ($qUpd) {
        echo "<script>document.location='index.php?view=tahunakademik';</script>";
      } else {
        $errorEdit = 'Gagal menyimpan perubahan: ' . mysql_error();
      }
    }
  }
  $getId = mysql_real_escape_string($_GET['id']);
  $edit = mysql_query("SELECT * FROM rb_tahun_akademik WHERE id_tahun_akademik='$getId'");
  $s = mysql_fetch_array($edit);
  echo "<div class='col-md-12'>
            <div class='box box-info'>
              <div class='box-header with-border'>
                <h3 class='box-title'>Edit Data Tahun Akademik</h3>
              </div>
            <div class='box-body'>";
  if ($errorEdit !== '') {
    echo "<div class='alert alert-danger'>" . htmlspecialchars($errorEdit) . "</div>";
  }
  echo "<form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
              <div class='col-md-12'>
                <div class='table-responsive'> <!-- Menambahkan kelas table-responsive di sini -->
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                    <input type='hidden' name='id' value='" . htmlspecialchars($s['id_tahun_akademik']) . "'>
                    <tr><th width='140px' scope='row'>Kode Tahun</th> <td><input type='text' class='form-control' name='a' value='" . htmlspecialchars($s['id_tahun_akademik']) . "' readonly><small class='text-muted'>Kode Tahun dikunci agar relasi jadwal, absensi, dan raport tidak terputus.</small></td></tr>
                    <tr><th scope='row'>Nama Tahun</th>           <td><input type='text' class='form-control' name='b' value='" . htmlspecialchars($s['nama_tahun']) . "' required></td></tr>
                    <tr><th scope='row'>Keterangan</th>           <td><input type='text' class='form-control' name='c' value='" . htmlspecialchars($s['keterangan']) . "' required><small class='text-muted'>Format tahun ajaran untuk cetak raport (contoh: 2025/2026).</small></td></tr>
                    <tr><th scope='row'>Aktif</th>                <td>";
  if ($s['aktif'] == 'Ya') {
    echo "<input type='radio' name='d' value='Ya' checked> Ya &nbsp;
          <input type='radio' name='d' value='Tidak'> Tidak";
  } else {
    echo "<input type='radio' name='d' value='Ya'> Ya &nbsp;
          <input type='radio' name='d' value='Tidak' checked> Tidak";
  }
  echo "<br><small class='text-muted'>Memilih <b>Ya</b> otomatis menonaktifkan tahun akademik lainnya.</small></td></tr>
                    </tbody>
                  </table>
                </div> <!-- Akhir div table-responsive -->
              </div>
            </div>
            <div class='box-footer'>
                  <button type='submit' name='update' class='btn btn-info'>Update</button>
                  <a href='index.php?view=tahunakademik' class='btn btn-default pull-right'>Cancel</a>
            </div>
            </form>
          </div>";
} elseif ($_GET['act'] == 'tambah') {
  $errorTambah = '';
  $valKode = isset($_POST['a']) ? trim($_POST['a']) : '';
  $valNama = isset($_POST['b']) ? trim($_POST['b']) : '';
  $valKet = isset($_POST['c']) ? trim($_POST['c']) : '';
  $valAktif = isset($_POST['d']) ? $_POST['d'] : 'Tidak';

  if (isset($_POST['tambah'])) {
    if (preg_match('/^(\d{4})([12])$/', $valKode, $mKode)) {
      $thAwal = (int)$mKode[1];
      $thAkhir = $thAwal + 1;
      $smtLabel = ($mKode[2] === '1') ? 'Ganjil' : 'Genap';
      if ($valNama === '') {
        $valNama = "Semester $smtLabel $thAwal/$thAkhir";
      }
      if ($valKet === '') {
        $valKet = "$thAwal/$thAkhir";
      }
    }

    if ($valKode === '') {
      $errorTambah = 'Kode Tahun wajib diisi (contoh: 20261 untuk Ganjil, 20262 untuk Genap).';
    } elseif (!preg_match('/^\d{4}[12]$/', $valKode)) {
      $errorTambah = 'Format Kode Tahun harus 5 digit: YYYY1 (Ganjil) atau YYYY2 (Genap), contoh: 20261 atau 20262.';
    } elseif ($valNama === '' || $valKet === '') {
      $errorTambah = 'Nama Tahun dan Keterangan wajib diisi.';
    } else {
      $kodeEsc = mysql_real_escape_string($valKode);
      $namaEsc = mysql_real_escape_string($valNama);
      $ketEsc = mysql_real_escape_string($valKet);
      $aktifEsc = ($valAktif === 'Ya') ? 'Ya' : 'Tidak';

      $cekAda = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE id_tahun_akademik='$kodeEsc' LIMIT 1");
      if ($cekAda && mysql_num_rows($cekAda) > 0) {
        $errorTambah = "Kode Tahun Akademik <b>" . htmlspecialchars($valKode) . "</b> sudah terdaftar! Gunakan kode lain atau edit data yang sudah ada.";
      } else {
        if ($aktifEsc === 'Ya') {
          mysql_query("UPDATE rb_tahun_akademik SET aktif = 'Tidak'");
        }
        $qIns = mysql_query("INSERT INTO rb_tahun_akademik (id_tahun_akademik, nama_tahun, keterangan, aktif) VALUES ('$kodeEsc','$namaEsc','$ketEsc','$aktifEsc')");
        if ($qIns) {
          echo "<script>document.location='index.php?view=tahunakademik';</script>";
        } else {
          $errorTambah = 'Gagal menambahkan data: ' . mysql_error();
        }
      }
    }
  }

  echo "<div class='col-md-12'>
                    <div class='box box-info'>
                      <div class='box-header with-border'>
                        <h3 class='box-title'>Tambah Data Tahun Akademik</h3>
                      </div>
                    <div class='box-body'>";
  if ($errorTambah !== '') {
    echo "<div class='alert alert-danger'><i class='fa fa-exclamation-triangle'></i> $errorTambah</div>";
  }
  echo "<form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                      <div class='col-md-12'>
                        <div class='table-responsive'> <!-- Menambahkan kelas table-responsive di sini -->
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr>
                              <th width='140px' scope='row'>Kode Tahun</th>
                              <td>
                                <input type='text' class='form-control' name='a' id='ta_kode' maxlength='5' placeholder='Contoh: 20261 (Ganjil) atau 20262 (Genap)' value='" . htmlspecialchars($valKode) . "' required>
                                <small class='text-muted'>Ketik 5 digit (<b>YYYY1</b> = Ganjil, <b>YYYY2</b> = Genap). Nama Tahun &amp; Keterangan akan terisi otomatis.</small>
                              </td>
                            </tr>
                            <tr>
                              <th scope='row'>Nama Tahun</th>
                              <td><input type='text' class='form-control' name='b' id='ta_nama' placeholder='Otomatis: Semester Ganjil 2026/2027' value='" . htmlspecialchars($valNama) . "' required></td>
                            </tr>
                            <tr>
                              <th scope='row'>Keterangan</th>
                              <td>
                                <input type='text' class='form-control' name='c' id='ta_keterangan' placeholder='Otomatis: 2026/2027' value='" . htmlspecialchars($valKet) . "' required>
                                <small class='text-muted'>Format tahun ajaran yang dicetak di raport (contoh: 2026/2027).</small>
                              </td>
                            </tr>
                            <tr>
                              <th scope='row'>Aktif</th>
                              <td>
                                <input type='radio' name='d' value='Ya' " . ($valAktif === 'Ya' ? 'checked' : '') . "> Ya &nbsp;
                                <input type='radio' name='d' value='Tidak' " . ($valAktif !== 'Ya' ? 'checked' : '') . "> Tidak
                                <br><small class='text-muted'>Memilih <b>Ya</b> otomatis menonaktifkan tahun akademik lainnya.</small>
                              </td>
                            </tr>
                          </tbody>
                          </table>
                        </div> <!-- Akhir div table-responsive -->
                      </div>
                    </div>
                    <div class='box-footer'>
                          <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                          <a href='index.php?view=tahunakademik' class='btn btn-default pull-right'>Cancel</a>
                    </div>
                    </form>
                  </div>
                  <script>
                    (function() {
                      var kodeEl = document.getElementById('ta_kode');
                      var namaEl = document.getElementById('ta_nama');
                      var ketEl = document.getElementById('ta_keterangan');
                      if (!kodeEl || !namaEl || !ketEl) return;

                      function autoFillTahunAkademik() {
                        var val = (kodeEl.value || '').replace(/[^0-9]/g, '');
                        if (val !== kodeEl.value) kodeEl.value = val;
                        if (/^(\d{4})([12])$/.test(val)) {
                          var thAwal = parseInt(val.substring(0, 4), 10);
                          var thAkhir = thAwal + 1;
                          var smt = val.charAt(4) === '1' ? 'Ganjil' : 'Genap';
                          namaEl.value = 'Semester ' + smt + ' ' + thAwal + '/' + thAkhir;
                          ketEl.value = thAwal + '/' + thAkhir;
                        }
                      }

                      kodeEl.addEventListener('input', autoFillTahunAkademik);
                      kodeEl.addEventListener('change', autoFillTahunAkademik);
                    })();
                  </script>";
}
?>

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