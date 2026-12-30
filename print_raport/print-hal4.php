<?php
header('Content-Type: text/html; charset=utf-8');

session_start();
error_reporting(0);
include "../config/koneksi.php";
include "../config/fungsi_indotgl.php";
$frt = mysql_fetch_array(mysql_query("SELECT * FROM rb_header_print ORDER BY id_header_print DESC LIMIT 1"));
$jenis_raport = isset($_GET['jenis_raport']) ? $_GET['jenis_raport'] : 'Umum';
?>

<head>
  <title>Hal 4 - Raport Siswa</title>
  <link rel="stylesheet" href="../bootstrap/css/printer.css">
</head>

<body onload="handlePrint()">
  <?php
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$_GET[tahun]'"));
  $s = mysql_fetch_array(mysql_query("SELECT a.*, b.*, c.nama_guru as walikelas, c.nip FROM rb_siswa a 
                                      JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                        LEFT JOIN rb_guru c ON b.nip=c.nip where a.nisn='$_GET[id]'"));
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

  if ($jenis_raport == 'Khusus') {
    echo "<br><center><b>LAPORAN HASIL BELAJAR<br>AGAMA</b></center><br>";
    echo "<table id='tablemodul1' width='100%' border='1'>
            <thead>
            <tr>
              <th width='40px' style='text-align:center;'>No.</th>
              <th style='text-align:center;'>Mata Pelajaran</th>
              <th width='100px' style='text-align:center;'>Nilai Akhir</th>
              <th style='text-align:center;'>Capaian Kompetensi</th>
            </tr>
            </thead>
            <tbody>";

    $mapel = mysql_query("SELECT * FROM rb_jadwal_pelajaran a 
                          JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran 
                          WHERE a.kode_kelas='$_GET[kelas]' 
                          AND a.id_tahun_akademik='$_GET[tahun]' 
                          AND b.is_agama_khusus='Ya' ORDER BY b.urutan ASC");
    $no = 1;
    while ($m = mysql_fetch_array($mapel)) {
      $q_rapot = mysql_query("SELECT * FROM rb_nilai_pengetahuan WHERE kodejdwl='$m[kodejdwl]' AND nisn='$s[nisn]' ORDER BY id_nilai_pengetahuan DESC LIMIT 1");
      $rapot = ($q_rapot && mysql_num_rows($q_rapot) > 0) ? mysql_fetch_array($q_rapot) : null;
      $nilai_akhir = ($rapot && isset($rapot['nilai_akhir']) && $rapot['nilai_akhir'] !== '') ? (float)$rapot['nilai_akhir'] : 0;
      $desk_hi = ($rapot && isset($rapot['deskripsi_tertinggi'])) ? $rapot['deskripsi_tertinggi'] : '';
      echo "<tr>
              <td align='center'>$no</td>
              <td>$m[namamatapelajaran]</td>
              <td align='center'>" . number_format($nilai_akhir) . "</td>
              <td style='text-align:justify;'>$desk_hi</td>
            </tr>";
      $no++;
    }
    echo "</tbody></table><br/>";
  } else {
    echo "<table id='tablemodul1' width='100%' border='1'>
            <thead>
            <tr>
              <th width='40px' rowspan='2' style='text-align:center;'>No</th>
              <th colspan='2' rowspan='2' style='text-align:center;'>Mata Pelajaran</th>
              <th colspan='1' rowspan='2' style='text-align:center;'>Nilai Akhir</th>
              <th colspan='1' rowspan='2' style='text-align:center;'>Capaian Kompetensi</th>
            </tr>
            </thead>
            <tbody>";

  $kelompok = mysql_query("SELECT * FROM rb_kelompok_mata_pelajaran WHERE nama_kelompok_mata_pelajaran != 'Agama Khusus'");



  while ($k = mysql_fetch_array($kelompok)) {
    // Semua kelompok mapel (termasuk Mata Pelajaran Pilihan untuk Fase E) ditampilkan



    echo "<tr>
    
  <td colspan='6'><b>$k[nama_kelompok_mata_pelajaran]</b></td>
  </tr>";
    $mapel = mysql_query("SELECT * FROM rb_jadwal_pelajaran a 
                          JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran 
                          WHERE a.kode_kelas='$_GET[kelas]' 
                          AND a.id_tahun_akademik='$_GET[tahun]' 
                          AND (b.is_agama_khusus='Tidak' OR b.is_agama_khusus IS NULL OR b.is_agama_khusus='')
                          AND b.id_kelompok_mata_pelajaran='$k[id_kelompok_mata_pelajaran]' ORDER BY b.urutan ASC");
    $no = 1;
    while ($m = mysql_fetch_array($mapel)) {
      $q_rapot = mysql_query("SELECT * FROM rb_nilai_pengetahuan WHERE kodejdwl='$m[kodejdwl]' AND nisn='$s[nisn]' ORDER BY id_nilai_pengetahuan DESC LIMIT 1");
      $rapot = ($q_rapot && mysql_num_rows($q_rapot) > 0) ? mysql_fetch_array($q_rapot) : null;
      $nilai_akhir = ($rapot && isset($rapot['nilai_akhir']) && $rapot['nilai_akhir'] !== '') ? (float)$rapot['nilai_akhir'] : 0;
      $desk_hi = ($rapot && isset($rapot['deskripsi_tertinggi'])) ? $rapot['deskripsi_tertinggi'] : '';
      $desk_lo = ($rapot && isset($rapot['deskripsi_terendah'])) ? $rapot['deskripsi_terendah'] : '';

      echo "<tr>
              <td rowspan='2' align='center'>$no</td>
              <td colspan='2' align='justify' rowspan='2'>$m[namamatapelajaran]</td>";

      // Periksa apakah nilai raport kurang dari KKTp
      // if ($rapot['nilai_akhir'] <= $m['kktp']) {
      //     echo "<script>
      //         alert('Nilai raport mapel $m[namamatapelajaran] kurang dari KKTp. Harap periksa kembali.');
      //         window.close();
      //     </script>";
      //     exit;
      // }
  
      // Nilai akhir & capaian kompetensi dari rb_nilai_pengetahuan (hasil simpan Wali Kelas / Guru / Admin)
      echo "<td rowspan='2' align='center'>
              " . number_format($nilai_akhir) . "
            </td>
            <td style='text-align:justify;'>$desk_hi</td>
          </tr>
          <tr>
            <td style='text-align:justify;'>$desk_lo</td>
          </tr>";

      $no++;
    }
  }
  echo "</tbody></table><br/>";
  } // End of else block for Umum
  ?>


  <!-- tanda tangan ada di raport halaman teralkhir -->
  <!-- <table border=0 width=100%>
  <tr>
    <td width="260" align="left">Orang Tua / Wali</td>
    <td width="520"align="center">Mengetahui <br> Kepala SMA Negeri 1 Padang</td>
    <td width="260" align="left">Padang, <?php echo tgl_raport(date("Y-m-d")); ?> <br> Wali Kelas</td>
  </tr>
  <tr>
    <td align="left"><br /><br /><br /><br /><br />
      ................................... <br /><br /></td>

    <td align="center" valign="top"><br /><br /><br /><br /><br />
      <b>DRS. AMRI JUNA, M.Pd<br>
      NIP : 196209051987031007</b>
    </td>

    <td align="left" valign="top"><br /><br /><br /><br /><br />
      <b><?php echo $s['walikelas']; ?><br />
      NIP : <?php echo $s['nip']; ?></b>
    </td>
  </tr>
</table>  -->
</body>

<script>
  function handlePrint() {
    // Membuka dialog cetak
    window.print();

    // Setelah dialog cetak ditutup, kembali ke halaman sebelumnya
    setTimeout(() => {
      window.close();
    }, 500); // Tambahkan sedikit jeda untuk memastikan dialog selesai ditutup
  }
</script>