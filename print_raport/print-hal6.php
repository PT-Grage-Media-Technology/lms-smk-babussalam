<?php
header('Content-Type: text/html; charset=utf-8');
session_start();
error_reporting(0);
include "../config/koneksi.php";
include "../config/fungsi_indotgl.php";
$skp = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_sikap_semester where id_tahun_akademik='$_GET[tahun]' AND nisn='$_GET[id]' AND kode_kelas='$_GET[kelas]'"));
?>
<html>

<head>
  <title>Hal 6 - Raport Siswa</title>
  <script>
    function handlePrint() {
      // Membuka dialog cetak
      window.print();

      // Setelah dialog cetak ditutup, kembali ke halaman sebelumnya
      setTimeout(() => {
        // window.close();
      }, 500); // Tambahkan sedikit jeda untuk memastikan dialog selesai ditutup
    }
  </script>
  <link rel="stylesheet" href="../bootstrap/css/printer.css">
</head>

<body onload="handlePrint()">
  <?php
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$_GET[tahun]'"));
  $s = mysql_fetch_array(mysql_query("SELECT a.*, b.*, c.nama_guru as walikelas, c.nip FROM rb_siswa a 
                                      JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                        LEFT JOIN rb_guru c ON b.nip=c.nip where a.nisn='$_GET[id]'"));
  $kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users where level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC"));
  $identitas = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah"));
  if (substr($_GET['tahun'], 4, 5) == '1') {
    $semester = 'Ganjil';
  } else {
    $semester = 'Genap';
  }
  $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
  echo "<table width=100%>
        <tr><td>Nama Peserta Didik</td>       <td> : <b>$s[nama]</b> </td>       <td width=140px>Kelas </td>   <td>: $s[nama_kelas]</td></tr>
        <tr><td>NIPD/NISN</td>                 <td> : $s[nipd]/$s[nisn]</td>        <td>Fase </td> <td>: $s[fase]</td></tr>
        <tr><td width=140px>Sekolah</td> <td> : $iden[nama_sekolah] </td>     <td>Semester </td> <td>: $semester</td></tr>
        <tr>   <td>Alamat</td>                <td> : $iden[alamat_sekolah] </td>         <td>Tahun Ajaran </td> <td>: $t[keterangan]</td></tr>
      </table><br>";

  $q_tahun_koku = mysql_real_escape_string(isset($_GET['tahun']) ? $_GET['tahun'] : '');
  $q_nisn_koku  = mysql_real_escape_string(isset($_GET['id']) ? $_GET['id'] : '');
  $q_kelas_koku = mysql_real_escape_string(isset($_GET['kelas']) ? $_GET['kelas'] : '');

  echo "<b>C. Kokurikuler</b>
      <table id='tablemodul1' width=100% border=1>
          <tr>
            <th>Deskripsi</th>
          </tr>";

  $q_koku_raport = "SELECT k.id_kokurikuler, k.nama_kegiatan, a.nama_aspek, n.predikat, n.deskripsi
                    FROM rb_kokurikuler_nilai n
                    JOIN rb_kokurikuler k ON n.id_kokurikuler = k.id_kokurikuler
                    JOIN rb_kokurikuler_aspek a ON n.id_aspek = a.id_aspek
                    WHERE n.nisn = '$q_nisn_koku'
                      AND k.kode_kelas = '$q_kelas_koku'
                      AND (k.id_tahun_akademik = '$q_tahun_koku' OR k.id_tahun_akademik IS NULL OR k.id_tahun_akademik = '')
                    ORDER BY k.id_kokurikuler ASC, a.urutan ASC, a.id_aspek ASC";
  $res_koku = mysql_query($q_koku_raport);
  $koku_grouped = array();
  if ($res_koku && mysql_num_rows($res_koku) > 0) {
    while ($kr = mysql_fetch_array($res_koku)) {
      $idk_grp = $kr['id_kokurikuler'];
      if (!isset($koku_grouped[$idk_grp])) {
        $koku_grouped[$idk_grp] = array(
          'nama_kegiatan' => $kr['nama_kegiatan'],
          'items' => array()
        );
      }
      $koku_grouped[$idk_grp]['items'][] = array(
        'nama_aspek' => trim($kr['nama_aspek']),
        'predikat'   => trim($kr['predikat']),
        'deskripsi'  => trim($kr['deskripsi'])
      );
    }
  }

  if (!empty($koku_grouped)) {
    foreach ($koku_grouped as $kg) {
      $items_k = $kg['items'];
      $jml_item = count($items_k);

      if ($jml_item === 1) {
        $desk_k = nl2br(htmlspecialchars($items_k[0]['deskripsi']));
      } else {
        $kalimat_list = array();
        foreach ($items_k as $it) {
          $desk_clean = rtrim($it['deskripsi'], ". \t\n\r");
          if ($desk_clean !== '') {
            $kalimat_list[] = "Pada aspek " . $it['nama_aspek'] . " (" . $it['predikat'] . "), " . $desk_clean . ".";
          } else {
            $kalimat_list[] = "Pada aspek " . $it['nama_aspek'] . " memperoleh predikat " . $it['predikat'] . ".";
          }
        }
        $desk_k = htmlspecialchars(implode(' ', $kalimat_list));
      }

      echo "<tr>
              <td style='text-align:justify;'>$desk_k</td>
            </tr>";
    }
  } else {
    echo "<tr>
            <td align='center'>-</td>
          </tr>";
  }
  echo "</table><br/>";

  echo "<b>D. Ekstrakurikuler</b>
      <table id='tablemodul1' width=100% border=1>
          <tr>
            <th width='40px'>No</th>
            <th width='30%'>Ekstrakurikuler</th>
            <th>Keterangan</th>
          </tr>";

  // Debugging: tampilkan query dan parameter
  $q_extra = "SELECT * FROM rb_nilai_extrakulikuler 
              WHERE id_tahun_akademik='$_GET[tahun]' 
                AND nisn='$_GET[id]' 
                AND kode_kelas='$_GET[kelas]'";

  $extra = mysql_query($q_extra) or die("MySQL Error: " . mysql_error());
  if (mysql_num_rows($extra) > 0) {
    $no = 1;
    while ($ex = mysql_fetch_array($extra)) {
      echo "<tr>
              <td align='center'>$no</td>
              <td>$ex[kegiatan]</td>
              <td style='text-align:justify;'>$ex[deskripsi]</td>
            </tr>";
      $no++;
    }
  } else {
    echo "<tr>
            <td align='center'>-</td>
            <td align='center'>-</td>
            <td align='center'>-</td>
          </tr>";
  }
  echo "</table>";

  // Commented out Prestasi section
  //             <th width='40px'>No</th>
  //             <th width='30%'>Jenis Kegiatan</th>
  //             <th>Keterangan</th>
  //           </tr>";

  //           $prestasi = mysql_query("SELECT * FROM rb_nilai_prestasi where id_tahun_akademik='$_GET[tahun]' AND nisn='$_GET[id]' AND kode_kelas='$_GET[kelas]'");
  //           $no = 1;
  //           while ($pr = mysql_fetch_array($prestasi)){
  //             echo "<tr>
  //                     <td>$no</td>
  //                     <td>$pr[jenis_kegiatan]</td>
  //                     <td>$pr[keterangan]</td>
  //                   </tr>";
  //               $no++;
  //           }
  //       echo "</table>";
  $rekapAbsen = mysql_fetch_array(mysql_query("
    SELECT 
        SUM(CASE WHEN kode_kehadiran = 'S' THEN 1 ELSE 0 END) AS sakit,
        SUM(CASE WHEN kode_kehadiran = 'I' THEN 1 ELSE 0 END) AS izin,
        SUM(CASE WHEN kode_kehadiran = 'A' THEN 1 ELSE 0 END) AS alpa
    FROM (
        SELECT DISTINCT tanggal, kode_kehadiran 
        FROM rb_absensi_siswa 
        WHERE id_tahun_akademik = '$_GET[tahun]' 
        AND nisn = '$_GET[id]'
    ) AS distinct_absen
  ")) or die(mysql_error());

  // var_dump($rekapAbsen);
  // exit;



  echo "<b>E. Ketidakhadiran</b>
      <table id='tablemodul1' width=85% border=1>
        <tr><td width='70%'>Sakit</td>  <td width='30px' align=center>{$rekapAbsen['sakit']}</td> <td align=center>Hari</td> </tr>
        <tr><td>Izin</td>               <td align=center>{$rekapAbsen['izin']}</td> <td align=center>Hari</td> </tr>
        <tr><td>Tanpa Keterangan</td>   <td align=center>{$rekapAbsen['alpa']}</td> <td align=center>Hari</td> </tr>
      </table>";

  // echo "<b>E. Catatan Wali Kelas</b>
  //       <table id='tablemodul1' width=100% height=80px border=1>
  //         <tr><td></td></tr>
  //       </table>";

  // echo "<b>G. Tanggapan Orang tua / Wali</b>
  //       <table id='tablemodul1' width=100% height=80px border=1>
  //         <tr><td></td></tr>
  //       </table><br/>";

  ?>
  <?php
  if (strpos($t['nama_tahun'], 'Genap') !== false) {
    echo "<table border='0' width='100%'>";
    if (strpos($s['nama_kelas'], 'XII') !== false) {
      echo "<tr>
                <td>Berdasarkan hasil pencapaian kompetensi peserta didik dinyatakan: Lulus / Tidak Lulus</td>
            </tr>";
    } else {
      echo "<tr>
                <td>Berdasarkan hasil pencapaian kompetensi peserta didik dinyatakan: Naik / Tinggal di Kelas X / XI / XII</td>
            </tr>";
    }
    echo "<tr>
                <td>*) Coret yang tidak perlu.</td>
            </tr>
          </table><br/>";
  }
  ?>
  <!-- Orang Tua & Wali Kelas -->
  <div style="width:100%; display:flex; justify-content:space-between;">

    <!-- Orang Tua / Wali -->
    <div style="width:30%; text-align:left;">
      Orang Tua / Wali
      <br><br><br><br><br><br>
      ...................................
    </div>

    <!-- Wali Kelas -->
    <div style="width:30%; text-align:left;">
      <!-- Brebes, <?php echo tgl_raport(date("Y-12-19")); ?><br> -->
      Brebes, <?php echo tgl_raport(date('Y-m-d', strtotime($identitas['tanggal_cetak_identitas_raport']))); ?><br>
      Wali Kelas
      <br><br><br><br><br>
      <b><?php echo $s['walikelas']; ?></b><br>
      NIP : -
    </div>

  </div>

  <!-- Kepala Sekolah -->
  <div style="width:90%; text-align:center; margin-top:60px;">
    Mengetahui<br>
    Kepala <?php echo $identitas['nama_sekolah']; ?>
    <br><br><br><br><br>
    <div style="display:inline-block; text-align:left;">
      <b><?php echo $kepsek['nama_lengkap']; ?></b><br>
      NIP : -
    </div>
  </div>




</body>

</html>