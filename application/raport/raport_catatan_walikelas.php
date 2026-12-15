<?php
// Validasi: Catatan Wali Kelas hanya diperbolehkan untuk mata pelajaran Agama Khusus (is_agama_khusus = 'Ya')
$jdwl_esc_cek = isset($_GET['jdwl']) ? mysql_real_escape_string($_GET['jdwl']) : '';
$kelas_esc_cek = isset($_GET['id']) ? mysql_real_escape_string($_GET['id']) : '';
$tahun_esc_cek = isset($_GET['tahun']) ? mysql_real_escape_string($_GET['tahun']) : '';

$q_mapel_cek = mysql_query("SELECT mp.kode_pelajaran, mp.namamatapelajaran, mp.is_agama_khusus
                            FROM rb_jadwal_pelajaran jp
                            JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                            WHERE jp.kodejdwl = '$jdwl_esc_cek' LIMIT 1");
$info_mapel = ($q_mapel_cek && mysql_num_rows($q_mapel_cek) > 0) ? mysql_fetch_assoc($q_mapel_cek) : null;
$kd_back = !empty($info_mapel['kode_pelajaran']) ? $info_mapel['kode_pelajaran'] : (isset($_GET['kd']) ? $_GET['kd'] : '');
$back_url = "index.php?view=raport&act=listsiswa&jdwl=" . urlencode(isset($_GET['jdwl']) ? $_GET['jdwl'] : '')
          . "&kd=" . urlencode($kd_back)
          . "&id=" . urlencode(isset($_GET['id']) ? $_GET['id'] : '')
          . "&tahun=" . urlencode(isset($_GET['tahun']) ? $_GET['tahun'] : '');

$is_agama_khusus_page = ($info_mapel && !empty($info_mapel['is_agama_khusus']) && strtolower(trim($info_mapel['is_agama_khusus'])) == 'ya');
if (!$is_agama_khusus_page) {
  if (function_exists('show_sweetalert_warning')) {
    show_sweetalert_warning(
      'Khusus Mapel Agama Khusus',
      'Halaman Catatan Wali Kelas hanya tersedia untuk mata pelajaran Agama Khusus.',
      $back_url
    );
  }
  echo "<script>alert('Halaman Catatan Wali Kelas hanya tersedia untuk mata pelajaran Agama Khusus.'); document.location='" . addslashes($back_url) . "';</script>";
  exit;
}

// Proses simpan catatan
if (isset($_POST['simpan-catatan-walikelas'])) {
  $kelas_id = $kelas_esc_cek;
  $tahun_id = $tahun_esc_cek;
  $kode_jdwl = $jdwl_esc_cek;
  $user_akses = mysql_real_escape_string($_SESSION['id']);
  $waktu = date('Y-m-d H:i:s');
  
  $jumls = mysql_num_rows(mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas = '$kelas_id' AND status_siswa = 'Aktif'"));
  
  for ($ia = 1; $ia <= $jumls; $ia++) {
    $nisn = isset($_POST['nisn_catatan' . $ia]) ? mysql_real_escape_string($_POST['nisn_catatan' . $ia]) : '';
    $catatan = isset($_POST['catatan_wali' . $ia]) ? mysql_real_escape_string($_POST['catatan_wali' . $ia]) : '';
    
    if (!empty($nisn)) {
      $cek = mysql_query("SELECT id_nilai_pengetahuan FROM rb_nilai_pengetahuan WHERE nisn='$nisn' AND kodejdwl='$kode_jdwl'");
      if ($cek && mysql_num_rows($cek) > 0) {
        mysql_query("UPDATE rb_nilai_pengetahuan SET catatan_walikelas='$catatan', user_akses='$user_akses', waktu='$waktu' WHERE nisn='$nisn' AND kodejdwl='$kode_jdwl'");
      } else {
        mysql_query("INSERT INTO rb_nilai_pengetahuan (kodejdwl, nisn, catatan_walikelas, user_akses, waktu) VALUES ('$kode_jdwl', '$nisn', '$catatan', '$user_akses', '$waktu')");
      }
    }
  }
  
  if (function_exists('show_sweetalert_success')) {
    show_sweetalert_success('Berhasil!', 'Catatan Wali Kelas berhasil disimpan!', $back_url);
  }
  echo "<script>
    alert('Catatan Wali Kelas berhasil disimpan!');
    document.location='" . addslashes($back_url) . "';
  </script>";
  exit;
}

$d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$kelas_esc_cek'"));
?>

<div class='col-md-12'>
  <div class='box box-info'>
    <div class='box-header with-border'>
      <h3 class='box-title'>Tambahkan Catatan Wali Kelas - Kelas <?php echo htmlspecialchars($d['nama_kelas']); ?> (<?php echo htmlspecialchars($info_mapel['namamatapelajaran']); ?>)</h3>
    </div>
    
    <div class='panel-body' style='overflow-x: auto; display: block;'>
      <a href="<?php echo htmlspecialchars($back_url, ENT_QUOTES); ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
      <br><br>
      
      <form action="index.php?view=raport&act=catatanwalikelas&jdwl=<?php echo urlencode($_GET['jdwl']); ?>&kd=<?php echo urlencode($kd_back); ?>&id=<?php echo urlencode($_GET['id']); ?>&tahun=<?php echo urlencode($_GET['tahun']); ?>" method="POST">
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

            // Sinkronkan nilai UH agar sama dengan Input Nilai Raport
            $srlMap = function_exists('hitung_dan_sync_nilai_srl') ? hitung_dan_sync_nilai_srl($_GET['jdwl'], $_GET['id']) : array();

            $tampil_siswa = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='$kelas_esc_cek' and status_siswa='Aktif' ORDER BY id_siswa");
            $no_s = 1;
            while ($rs = mysql_fetch_array($tampil_siswa)) {
              $nisn = trim($rs['nisn']);
              $nisn_esc = mysql_real_escape_string($nisn);

              // Ambil catatan wali kelas
              $q_cat = mysql_query("SELECT catatan_walikelas FROM rb_nilai_pengetahuan WHERE nisn='$nisn_esc' AND kodejdwl='$jdwl_esc_cek' ORDER BY id_nilai_pengetahuan DESC LIMIT 1");
              $catatan = ($q_cat && mysql_num_rows($q_cat) > 0) ? mysql_fetch_array($q_cat) : array('catatan_walikelas' => '');

              // Ambil nilai UH, STS, SAS
              $nilaiUH  = isset($srlMap[$nisn]) ? $srlMap[$nisn] : mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='$jdwl_esc_cek' AND nisn='$nisn_esc'"));
              $nilaiSTS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_uts WHERE kodejdwl='$jdwl_esc_cek' AND nisn='$nisn_esc'"));
              $nilaiSAS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_sas WHERE kodejdwl='$jdwl_esc_cek' AND nisn='$nisn_esc'"));

              $valUH  = (isset($nilaiUH['nilai']) && $nilaiUH['nilai'] !== '') ? (float)$nilaiUH['nilai'] : 0;
              $valSTS = (isset($nilaiSTS['angka_pengetahuan']) && $nilaiSTS['angka_pengetahuan'] !== '') ? (float)$nilaiSTS['angka_pengetahuan'] : 0;
              $valSAS = (isset($nilaiSAS['nilai']) && $nilaiSAS['nilai'] !== '') ? (float)$nilaiSAS['nilai'] : 0;

              // Hitung nilai akhir / nilai rapor (konsisten)
              $nilaiAkhir = (($bobotHarian['bobot'] / 100) * $valUH)
                          + (($bobotSTS['bobot'] / 100) * $valSTS)
                          + (($bobotSAS['bobot'] / 100) * $valSAS);

              $rapor_val = round($nilaiAkhir);
              $catatan_val = htmlspecialchars(isset($catatan['catatan_walikelas']) ? $catatan['catatan_walikelas'] : '', ENT_QUOTES);

              echo "<tr>
                      <td>$no_s</td>
                      <td>" . htmlspecialchars($rs['nama']) . "<input type='hidden' name='nisn_catatan$no_s' value='$nisn'></td>
                      <td align='center'><input type='number' value='$rapor_val' style='width:45px; text-align:center; border:1px solid #e3e3e3;' disabled></td>
                      <td><textarea name='catatan_wali$no_s' class='form-control' rows='2'>$catatan_val</textarea></td>
                    </tr>";
              $no_s++;
            }
            ?>
          </tbody>
        </table>
        
        <div style="text-align: right; margin-top: 10px;">
          <a href="<?php echo htmlspecialchars($back_url, ENT_QUOTES); ?>" class="btn btn-default">Batal</a>
          <button type="submit" name="simpan-catatan-walikelas" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Catatan</button>
        </div>
      </form>
      
    </div>
  </div>
</div>
