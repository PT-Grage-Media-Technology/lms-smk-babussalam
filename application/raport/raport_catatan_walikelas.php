<?php
// Proses simpan catatan
if (isset($_POST['simpan-catatan-walikelas'])) {
  $kelas_id = mysql_real_escape_string($_GET['id']);
  $tahun_id = mysql_real_escape_string($_GET['tahun']);
  $kode_jdwl = mysql_real_escape_string($_GET['jdwl']);
  $user_akses = mysql_real_escape_string($_SESSION['id']);
  $waktu = date('Y-m-d H:i:s');
  
  $jumls = mysql_num_rows(mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas = '$kelas_id' AND status_siswa = 'Aktif'"));
  
  for ($ia = 1; $ia <= $jumls; $ia++) {
    $nisn = isset($_POST['nisn_catatan' . $ia]) ? mysql_real_escape_string($_POST['nisn_catatan' . $ia]) : '';
    $catatan = isset($_POST['catatan_wali' . $ia]) ? mysql_real_escape_string($_POST['catatan_wali' . $ia]) : '';
    
    if (!empty($nisn)) {
      $cek = mysql_query("SELECT * FROM rb_nilai_pengetahuan WHERE nisn='$nisn' AND kodejdwl='$kode_jdwl'");
      if (mysql_num_rows($cek) > 0) {
        mysql_query("UPDATE rb_nilai_pengetahuan SET catatan_walikelas='$catatan', user_akses='$user_akses', waktu='$waktu' WHERE nisn='$nisn' AND kodejdwl='$kode_jdwl'");
      } else {
        mysql_query("INSERT INTO rb_nilai_pengetahuan (kodejdwl, nisn, catatan_walikelas, user_akses, waktu) VALUES ('$kode_jdwl', '$nisn', '$catatan', '$user_akses', '$waktu')");
      }
    }
  }
  
  echo "<script>
    alert('Catatan Wali Kelas berhasil disimpan!');
    document.location='index.php?view=raport&act=listsiswa&jdwl=" . mysql_real_escape_string($_GET['jdwl']) . "&id=" . mysql_real_escape_string($_GET['id']) . "&tahun=" . mysql_real_escape_string($_GET['tahun']) . "';
  </script>";
  exit;
}

$d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
?>

<div class='col-md-12'>
  <div class='box box-info'>
    <div class='box-header with-border'>
      <h3 class='box-title'>Tambahkan Catatan Wali Kelas - Kelas <?php echo $d['nama_kelas']; ?></h3>
    </div>
    
    <div class='panel-body' style='overflow-x: auto; display: block;'>
      <a href="index.php?view=raport&act=listsiswa&jdwl=<?php echo $_GET['jdwl']; ?>&id=<?php echo $_GET['id']; ?>&tahun=<?php echo $_GET['tahun']; ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
      <br><br>
      
      <form action="index.php?view=raport&act=catatanwalikelas&jdwl=<?php echo $_GET['jdwl']; ?>&id=<?php echo $_GET['id']; ?>&tahun=<?php echo $_GET['tahun']; ?>" method="POST">
        <table class="table table-bordered table-striped">
          <thead>
            <tr>
              <th width="30px">No</th>
              <th width="170px">Nama Lengkap</th>
              <th style="text-align:center; width:80px;">Nilai Rapor</th>
              <th>Catatan Walikelas (Khusus Raport Agama Khusus)</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // Ambil bobot raport
            $bobotHarian = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=1"));
            $bobotSTS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=2"));
            $bobotSAS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=3"));

            $tampil_siswa = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='" . $_GET['id'] . "' and status_siswa='Aktif' ORDER BY id_siswa");
            $no_s = 1;
            while ($rs = mysql_fetch_array($tampil_siswa)) {
              $nisn = trim($rs['nisn']);

              // Ambil catatan wali kelas
              $catatan = mysql_fetch_array(mysql_query("SELECT catatan_walikelas FROM rb_nilai_pengetahuan WHERE nisn='$nisn' AND kodejdwl='$_GET[jdwl]'"));

              // Ambil nilai UH, STS, SAS
              $nilaiUH  = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='$_GET[jdwl]' AND nisn='$nisn'"));
              $nilaiSTS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_uts WHERE kodejdwl='$_GET[jdwl]' AND nisn='$nisn'"));
              $nilaiSAS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_sas WHERE kodejdwl='$_GET[jdwl]' AND nisn='$nisn'"));

              // Hitung nilai akhir / nilai rapor
              $nilaiAkhir = 0;
              if (!empty($nilaiUH['nilai']))              $nilaiAkhir += ($bobotHarian['bobot'] / 100) * $nilaiUH['nilai'];
              if (!empty($nilaiSTS['angka_pengetahuan'])) $nilaiAkhir += ($bobotSTS['bobot'] / 100) * $nilaiSTS['angka_pengetahuan'];
              if (!empty($nilaiSAS['nilai']))             $nilaiAkhir += ($bobotSAS['bobot'] / 100) * $nilaiSAS['nilai'];

              $rapor_val = round($nilaiAkhir, 2);

              echo "<tr>
                      <td>$no_s</td>
                      <td>" . $rs['nama'] . "<input type='hidden' name='nisn_catatan$no_s' value='$nisn'></td>
                      <td align='center'><input type='number' value='$rapor_val' style='width:35px; text-align:center; border:1px solid #e3e3e3;' disabled></td>
                      <td><textarea name='catatan_wali$no_s' class='form-control' rows='2'>" . (isset($catatan['catatan_walikelas']) ? $catatan['catatan_walikelas'] : '') . "</textarea></td>
                    </tr>";
              $no_s++;
            }
            ?>
          </tbody>
        </table>
        
        <div style="text-align: right; margin-top: 10px;">
          <a href="index.php?view=raport&act=listsiswa&jdwl=<?php echo $_GET['jdwl']; ?>&id=<?php echo $_GET['id']; ?>&tahun=<?php echo $_GET['tahun']; ?>" class="btn btn-default">Batal</a>
          <button type="submit" name="simpan-catatan-walikelas" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Catatan</button>
        </div>
      </form>
      
    </div>
  </div>
</div>
