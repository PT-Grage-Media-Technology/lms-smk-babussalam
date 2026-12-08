<?php
if ($_GET['act'] == '') {
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));

  // Get the filter values for month and year, default to current month and year
  $filterBulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
  $filterTahun = isset($_GET['tahun']) ? (strlen($_GET['tahun']) == 2 ? '20' . $_GET['tahun'] : $_GET['tahun']) : date('Y');
  $jumlahHari = date('t', strtotime($filterTahun . '-' . $filterBulan . '-01'));

  $startDateMonth = $filterTahun . '-' . $filterBulan . '-01';
  $endDateMonth = $filterTahun . '-' . $filterBulan . '-' . str_pad($jumlahHari, 2, '0', STR_PAD_LEFT);
  $tanggalSekarang = date('Y-m-d');

  echo "<div class='col-md-12 print-page'>
              <div class='box box-info'>
                <div class='box-header with-border print-none'>
                  <h3 class='box-title'>Rekap Data Absensi Guru Tahun $filterTahun Bulan $filterBulan</h3>
              </div>
              
              <div class='box-body'>

              <div class='col-md-12'>
                <form method='GET' action=''>
                  <input type='hidden' name='view' value='rekapguru'>
                  <div class='form-group col-md-4'>
                    <label for='bulan'>Pilih Bulan:</label>
                    <select name='bulan' class='form-control'>
                      <option value='01' " . ($filterBulan == '01' ? 'selected' : '') . ">Januari</option>
                      <option value='02' " . ($filterBulan == '02' ? 'selected' : '') . ">Februari</option>
                      <option value='03' " . ($filterBulan == '03' ? 'selected' : '') . ">Maret</option>
                      <option value='04' " . ($filterBulan == '04' ? 'selected' : '') . ">April</option>
                      <option value='05' " . ($filterBulan == '05' ? 'selected' : '') . ">Mei</option>
                      <option value='06' " . ($filterBulan == '06' ? 'selected' : '') . ">Juni</option>
                      <option value='07' " . ($filterBulan == '07' ? 'selected' : '') . ">Juli</option>
                      <option value='08' " . ($filterBulan == '08' ? 'selected' : '') . ">Agustus</option>
                      <option value='09' " . ($filterBulan == '09' ? 'selected' : '') . ">September</option>
                      <option value='10' " . ($filterBulan == '10' ? 'selected' : '') . ">Oktober</option>
                      <option value='11' " . ($filterBulan == '11' ? 'selected' : '') . ">November</option>
                      <option value='12' " . ($filterBulan == '12' ? 'selected' : '') . ">Desember</option>
                    </select>
                  </div>
                  <div class='form-group col-md-4'>
                    <label for='tahun'>Pilih Tahun:</label>
                    <input type='number' name='tahun' value='$filterTahun' class='form-control'>
                  </div>
                  <div class='form-group col-md-4'>
                    <button type='submit' class='btn btn-primary' style='margin-top: 25px;'>Filter</button>
                    <button type='button' class='btn btn-success' style='margin-top: 25px;' onclick='window.print()'>Print</button>
                  </div>
                </form>
              </div>

              <div class='col-md-12'>
                <h4>Data Absensi Guru Periode: $filterBulan - $filterTahun</h4>
              </div>

              <table border='1' class='print-none' style='border-collapse: collapse; width: 20%; margin-left: 15px;'>
                <thead>
                    <tr>
                        <th align='center' style='text-align: center;'>Warna</th>
                        <th align='center'  style='text-align: center;'>Keterangan</th> 
                    </tr>
                </thead>
                  <tbody>
                      <tr>
                          <td style='background-color: rgba(0, 128, 0, 0.2);'></td>
                          <td align='center'>Hadir</td>
                      </tr>
                      <tr>
                          <td style='background-color: rgba(0, 192, 239, 0.2);'></td>
                          <td align='center'>Hadir (Kegiatan)</td>
                      </tr>
                      <tr>
                          <td style='background-color: rgba(255, 255, 0, 0.2);'></td>
                          <td align='center'>Sakit</td>
                      </tr>
                      <tr>
                          <td style='background-color: rgba(0, 0, 255, 0.2);'></td>
                          <td align='center'>Izin</td>
                      </tr>
                      <tr>
                          <td style='background-color: rgba(128, 128, 128, 0.2);'></td>
                          <td align='center'>Alpa</td>
                      </tr>
                  </tbody>
              </table>


              <div class='col-md-12'>
                  <table id='example-absen' class='table table-condensed table-bordered table-striped table-hover'>
                    <thead>
                      <tr>
                        <th rowspan='2' style='text-align: center;'>No</th>
                        <th rowspan='2' style='text-align: center;'>Nip</th>
                        <th rowspan='2' style='text-align: center;'>Nama Guru</th>
                        <th colspan='$jumlahHari' style='text-align: center;'>Tanggal</th>
                        <th colspan='1' rowspan='2' align='center' style='text-align: center;'>H</th>
                        <th colspan='1' rowspan='2' align='center' style='text-align: center;'>S</th>
                        <th colspan='1' rowspan='2' align='center' style='text-align: center;'>I</th>
                        <th colspan='1' rowspan='2' align='center' style='text-align: center;'>A</th>
                      </tr>
                      <tr>";

  for ($i = 1; $i <= $jumlahHari; $i++) {
    echo "<th align='center'>$i</th>";
  }
  
  echo "</tr>
      </thead>
      <tbody>";

  // === HIGH PERFORMANCE PRE-FETCHING (SOLVES N+1 QUERY PERFORMANCES) ===
  // 1. Pre-fetch Master Poin & Tahun Akademik Aktif
  $poinPembelajaranAlpa = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
  $poinCleanId = $poinPembelajaranAlpa ? $poinPembelajaranAlpa['id_poin'] : null;
  $taAktifAlpa = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' LIMIT 1"));
  if (!$taAktifAlpa) { $taAktifAlpa = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1")); }
  $idTAAlpa = $taAktifAlpa ? $taAktifAlpa['id_tahun_akademik'] : '20261';

  // 2. Pre-fetch Hari Libur Nasional
  $liburNasionalMap = array();
  $qLibur = mysql_query("SELECT DISTINCT DATE(tanggal) as tgl FROM hari_libur_nasional WHERE DATE(tanggal) BETWEEN '$startDateMonth' AND '$endDateMonth'");
  if ($qLibur) {
      while ($l = mysql_fetch_assoc($qLibur)) {
          $liburNasionalMap[$l['tgl']] = true;
      }
  }

  // 3. Pre-fetch Agenda Kegiatan Kurikulum & Mapping Guru
  $agendaKegiatanList = array();
  $qAgenda = mysql_query("SELECT a.id_agenda, a.nama_kegiatan, a.tanggal, a.tanggal_selesai, a.tipe_guru FROM rb_agenda_kegiatan_kurikulum a");
  if ($qAgenda) {
      while ($rowAg = mysql_fetch_assoc($qAgenda)) {
          $tMulaiRaw = str_replace('/', '-', trim($rowAg['tanggal']));
          $tsMulai = strtotime($tMulaiRaw);
          if (!$tsMulai || $tsMulai <= 0) continue;
          $tglMulai = date('Y-m-d', $tsMulai);

          $tSelesaiRaw = (!empty($rowAg['tanggal_selesai']) && $rowAg['tanggal_selesai'] != '0000-00-00 00:00:00' && $rowAg['tanggal_selesai'] != '0000-00-00') ? str_replace('/', '-', trim($rowAg['tanggal_selesai'])) : $tMulaiRaw;
          $tsSelesai = strtotime($tSelesaiRaw);
          $tglSelesai = ($tsSelesai && $tsSelesai > 0) ? date('Y-m-d', $tsSelesai) : $tglMulai;

          if ($tglMulai <= $endDateMonth && $tglSelesai >= $startDateMonth) {
              $rowAg['tgl_mulai'] = $tglMulai;
              $rowAg['tgl_selesai'] = $tglSelesai;
              $agendaKegiatanList[] = $rowAg;
          }
      }
  }

  $agendaGuruNipMap = array();
  if (!empty($agendaKegiatanList)) {
      $qAgendaGuru = @mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum_guru");
      if ($qAgendaGuru) {
          while ($agNip = mysql_fetch_assoc($qAgendaGuru)) {
              $id_ag = isset($agNip['id_agenda_kegiatan']) ? $agNip['id_agenda_kegiatan'] : (isset($agNip['id_agenda']) ? $agNip['id_agenda'] : 0);
              $agendaGuruNipMap[$id_ag][$agNip['nip']] = true;
          }
      }
  }


  // 4. Pre-fetch Rekap Absen Guru & Check-In Agenda Kegiatan Guru
  $rekapAbsenMap = array(); // [tgl][nip] => assoc
  $cekAbgMap = array();    // [tgl][nip] => id_absensi (status=1)
  $qRekap = mysql_query("SELECT nip, DATE(tanggal) as tgl, kode_kehadiran, keterangan, status, id_absensi FROM rb_rekap_absen_guru WHERE tanggal BETWEEN '$startDateMonth' AND '$endDateMonth' ORDER BY id_absensi ASC");
  if ($qRekap) {
      while ($rk = mysql_fetch_assoc($qRekap)) {
          if (!isset($rekapAbsenMap[$rk['tgl']][$rk['nip']]) || strpos($rekapAbsenMap[$rk['tgl']][$rk['nip']]['keterangan'], 'Auto:') === 0) {
              $rekapAbsenMap[$rk['tgl']][$rk['nip']] = $rk;
          }
          if ($rk['status'] == 1 || $rk['status'] == '1') {
              $cekAbgMap[$rk['tgl']][$rk['nip']] = $rk['id_absensi'];
          }
      }
  }

  $cekAbgKegMap = array(); // [id_agenda][nip][tgl] => id
  $qAbgKeg = mysql_query("SELECT id_absensi_kegiatan_guru, id_agenda_kegiatan, nip, DATE(tanggal) as tgl FROM rb_absensi_kegiatan_guru WHERE DATE(tanggal) BETWEEN '$startDateMonth' AND '$endDateMonth'");
  if ($qAbgKeg) {
      while ($akg = mysql_fetch_assoc($qAbgKeg)) {
          $cekAbgKegMap[$akg['id_agenda_kegiatan']][$akg['nip']][$akg['tgl']] = $akg['id_absensi_kegiatan_guru'];
      }
  }

  // 5. Pre-fetch Jadwal Mengajar (Jadwal Pelajaran)
  $jadwalMengajarMap = array(); // [nip][hariIndo] => count
  $qJadwal = mysql_query("SELECT a.nip, a.hari, b.hari as hari2 FROM rb_jadwal_pelajaran a LEFT JOIN rb_jadwal_hari_pelajaran b ON a.kodejdwl = b.kodejdwl");
  if ($qJadwal) {
      while ($jdw = mysql_fetch_assoc($qJadwal)) {
          if (!empty($jdw['hari'])) {
              if (!isset($jadwalMengajarMap[$jdw['nip']][$jdw['hari']])) {
                  $jadwalMengajarMap[$jdw['nip']][$jdw['hari']] = 0;
              }
              $jadwalMengajarMap[$jdw['nip']][$jdw['hari']]++;
          }
          if (!empty($jdw['hari2']) && $jdw['hari2'] != $jdw['hari']) {
              if (!isset($jadwalMengajarMap[$jdw['nip']][$jdw['hari2']])) {
                  $jadwalMengajarMap[$jdw['nip']][$jdw['hari2']] = 0;
              }
              $jadwalMengajarMap[$jdw['nip']][$jdw['hari2']]++;
          }
      }
  }

  // 6. Pre-fetch Absensi Guru (Mengajar)
  $absensiGuruMap = array(); // [tgl][nip] => kode_kehadiran
  $qAbsenGuru = mysql_query("SELECT nip, DATE(tanggal) as tgl, kode_kehadiran FROM rb_absensi_guru WHERE tanggal BETWEEN '$startDateMonth' AND '$endDateMonth'");
  if ($qAbsenGuru) {
      while ($ag = mysql_fetch_assoc($qAbsenGuru)) {
          $absensiGuruMap[$ag['tgl']][$ag['nip']] = $ag['kode_kehadiran'];
      }
  }

  // 7. Pre-fetch Jadwal Guru Piket & Agenda Guru Piket
  $jadwalPiketMap = array(); // [nip][hariIndo] => count
  $qPiket = mysql_query("SELECT nip, hari FROM rb_jadwal_guru_piket");
  if ($qPiket) {
      while ($pk = mysql_fetch_assoc($qPiket)) {
          if (!isset($jadwalPiketMap[$pk['nip']][$pk['hari']])) {
              $jadwalPiketMap[$pk['nip']][$pk['hari']] = 0;
          }
          $jadwalPiketMap[$pk['nip']][$pk['hari']]++;
      }
  }

  $agendaPiketMap = array(); // [tgl][nip] => count
  $qAgPiket = mysql_query("SELECT nip, DATE(tanggal) as tgl FROM rb_agenda_guru_piket WHERE tanggal BETWEEN '$startDateMonth' AND '$endDateMonth'");
  if ($qAgPiket) {
      while ($ap = mysql_fetch_assoc($qAgPiket)) {
          if (!isset($agendaPiketMap[$ap['tgl']][$ap['nip']])) {
              $agendaPiketMap[$ap['tgl']][$ap['nip']] = 0;
          }
          $agendaPiketMap[$ap['tgl']][$ap['nip']]++;
      }
  }

  // 8. Pre-fetch Poin Minus Existing Map
  $poinMinusExistingMap = array(); // [tgl][nip] => true
  if ($poinCleanId) {
      $qPoin = mysql_query("SELECT nip, DATE(created_at) as tgl FROM rb_guru_poin_kinerja WHERE id_poin='$poinCleanId' AND DATE(created_at) BETWEEN '$startDateMonth' AND '$endDateMonth'");
      if ($qPoin) {
          while ($pn = mysql_fetch_assoc($qPoin)) {
              $poinMinusExistingMap[$pn['tgl']][$pn['nip']] = true;
          }
      }
  }

  $namaHariIndo = array('Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu');

  $no = 1;
  $tampil = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
            <td>$no</td>
            <td>$r[nip]</td>
            <td>$r[nama_guru]</td>";

    $totalHadir = 0;
    $totalSakit = 0;
    $totalIzin = 0;
    $totalAlpa = 0;

    // Isi data absensi per tanggal
    for ($i = 1; $i <= $jumlahHari; $i++) {
      $tanggal = $filterTahun . '-' . $filterBulan . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);

      // 1. PRIORITY #1: Cek agenda kegiatan kurikulum
      $cekAgendaKeg = null;
      if (!empty($agendaKegiatanList)) {
          foreach ($agendaKegiatanList as $agItem) {
              if ($tanggal >= $agItem['tgl_mulai'] && $tanggal <= $agItem['tgl_selesai']) {
                  if ($agItem['tipe_guru'] == 'semua' || isset($agendaGuruNipMap[$agItem['id_agenda']][$r['nip']])) {
                      $cekAgendaKeg = $agItem;
                      break;
                  }
              }
          }
      }

      if ($cekAgendaKeg) {
          // Hapus auto-alpa dan minus poin jika sebelumnya sempat ter-insert sebelum guru dimasukkan ke agenda
          if (isset($rekapAbsenMap[$tanggal][$r['nip']]) && strpos($rekapAbsenMap[$tanggal][$r['nip']]['keterangan'], 'Auto:') === 0) {
              mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip='$r[nip]' AND tanggal='$tanggal' AND keterangan LIKE 'Auto:%'");
              unset($rekapAbsenMap[$tanggal][$r['nip']]);
          }
          if ($poinCleanId && isset($poinMinusExistingMap[$tanggal][$r['nip']])) {
              mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip='$r[nip]' AND id_poin='$poinCleanId' AND DATE(created_at)='$tanggal'");
              unset($poinMinusExistingMap[$tanggal][$r['nip']]);
          }

          $cekAbg = isset($cekAbgMap[$tanggal][$r['nip']]);
          $cekAbgKeg = isset($cekAbgKegMap[$cekAgendaKeg['id_agenda']][$r['nip']][$tanggal]);
          $sudahCheckInKeg = ($cekAbg || $cekAbgKeg);

          $nama_keg_tooltip = htmlspecialchars($cekAgendaKeg['nama_kegiatan'], ENT_QUOTES);

          if ($sudahCheckInKeg) {
              echo "<td align='center' style='background-color:rgba(0, 192, 239, 0.2); color:black; cursor:pointer;' data-toggle='tooltip' data-placement='top' title='Kegiatan: $nama_keg_tooltip (Sudah Check-In)'><b>H</b></td>";
              $totalHadir++;
          } else {
              echo "<td align='center' style='background-color:rgba(0, 192, 239, 0.12); color:#555; cursor:pointer;' data-toggle='tooltip' data-placement='top' title='Kegiatan: $nama_keg_tooltip (Belum Check-In)'><b>-</b></td>";
          }
          continue;
      }

      // 2. Cek Sabtu, Minggu, atau Hari Libur Nasional
      $dayOfWeek = date('N', strtotime($tanggal));
      $isWeekend = ($dayOfWeek == 6 || $dayOfWeek == 7);
      $isNationalHoliday = isset($liburNasionalMap[$tanggal]);

      if ($isWeekend || $isNationalHoliday) {
        echo "<td align='center' style='background-color:rgba(255, 0, 0, 0.2); color:black;'><b>-</b></td>";
        continue;
      }

      // 3. Cek apakah tanggal melebihi hari ini
      if ($tanggal > $tanggalSekarang) {
        echo "<td align='center'></td>";
        continue;
      }

      $hariInggris = date('l', strtotime($tanggal));
      $hariIndo = $namaHariIndo[$hariInggris];

      $cekJadwal = isset($jadwalMengajarMap[$r['nip']][$hariIndo]) ? $jadwalMengajarMap[$r['nip']][$hariIndo] : 0;
      $absen = isset($absensiGuruMap[$tanggal][$r['nip']]) ? $absensiGuruMap[$tanggal][$r['nip']] : null;
      $halangan = isset($rekapAbsenMap[$tanggal][$r['nip']]) ? $rekapAbsenMap[$tanggal][$r['nip']] : null;

      $status = $absen ? 'Hadir' : '-';
      $halanganStatus = $halangan ? strtolower($halangan['kode_kehadiran']) : '-';

      $cekJadwalPiket = isset($jadwalPiketMap[$r['nip']][$hariIndo]) ? $jadwalPiketMap[$r['nip']][$hariIndo] : 0;
      $cekAgendaPiket = isset($agendaPiketMap[$tanggal][$r['nip']]) ? $agendaPiketMap[$tanggal][$r['nip']] : 0;

      // === CEK AUTO-ALPA & MINUS POIN ===
      $isBulanIni = ($filterBulan == date('m') && $filterTahun == date('Y'));
      $bolehInsertMinus = false;
      if ($isBulanIni) {
          if ($tanggal < date('Y-m-d')) {
              $bolehInsertMinus = true;
          } elseif ($tanggal == date('Y-m-d') && (int)date('H') >= 16) {
              $bolehInsertMinus = true;
          }
      }

      $isAlpaMengajar = ($cekJadwal > 0 && $status != 'Hadir');
      $isAlpaPiket = ($cekJadwal == 0 && $cekJadwalPiket > 0 && $cekAgendaPiket == 0);

      if ($bolehInsertMinus && ($isAlpaMengajar || $isAlpaPiket) && $halanganStatus == '-') {
          mysql_query("INSERT INTO rb_rekap_absen_guru (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) VALUES ('$r[nip]', 'Alpa', '', 'Auto: Tidak mengisi agenda', '$tanggal', '" . date('Y-m-d H:i:s') . "', '1')");
          $halanganStatus = 'alpa';
          $rekapAbsenMap[$tanggal][$r['nip']] = array('kode_kehadiran' => 'Alpa', 'keterangan' => 'Auto: Tidak mengisi agenda', 'status' => '1');
      }

      if ($halanganStatus == 'alpa' && ($cekJadwal > 0 || $cekJadwalPiket > 0)) {
          if ($poinPembelajaranAlpa && !isset($poinMinusExistingMap[$tanggal][$r['nip']])) {
              $nilai_minus = -abs($poinPembelajaranAlpa['poin']);
              mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, created_at) VALUES ('$r[nip]','$poinPembelajaranAlpa[id_poin]','$nilai_minus','$idTAAlpa', '$tanggal 16:01:00')");
              $poinMinusExistingMap[$tanggal][$r['nip']] = true;
          }
      }
      // === END CEK AUTO-ALPA ===

      // Tampilkan hasil absensi
      if ($halanganStatus == 'sakit') {
          echo "<td align='center' style='background-color:rgba(255, 255, 0, 0.2); color:black;'><b>S</b></td>";
          $totalSakit++;
      } elseif ($halanganStatus == 'izin') {
          echo "<td align='center' style='background-color:rgba(0, 0, 255, 0.2); color:black;'><b>I</b></td>";
          $totalIzin++;
      } elseif ($halanganStatus == 'alpa') {
          echo "<td align='center' style='background-color:rgba(128, 128, 128, 0.2); color:black;'><b>A</b></td>";
          $totalAlpa++;
      } else {
          if ($status == 'Hadir') {
              echo "<td align='center' style='background-color:rgba(0, 128, 0, 0.2); color:black;'><b>H</b></td>";
              $totalHadir++;
          } elseif ($cekJadwalPiket > 0 && $cekAgendaPiket > 0) {
              echo "<td align='center' style='background-color:rgba(0, 128, 0, 0.2); color:black;' title='Hadir sebagai guru piket'><b>H</b></td>";
              $totalHadir++;
          } elseif ($cekJadwal > 0 || $cekJadwalPiket > 0) {
              echo "<td align='center' style='background-color:rgba(128, 128, 128, 0.2); color:black;'><b>A</b></td>";
              $totalAlpa++;
          } else {
              echo "<td align='center' style='color:black;'><b>-</b></td>";
          }
      }
    }

    echo "<td align='center'>$totalHadir</td>";
    echo "<td align='center'>$totalSakit</td>";
    echo "<td align='center'>$totalIzin</td>";
    echo "<td align='center'>$totalAlpa</td>";

    echo "</tr>";
    $no++;
  }

  echo "</tbody>
                  </table>
              </div>
            </div>";
}
?>
<script>
$(document).ready(function() {
    if ($.fn.DataTable.isDataTable('#example-absen')) {
        $('#example-absen').DataTable().destroy();
    }
    $('#example-absen').DataTable({
        "scrollX": true,
        "autoWidth": false,
        "drawCallback": function() {
            $('[data-toggle="tooltip"]').tooltip({ container: 'body' });
        }
    });
    $('[data-toggle="tooltip"]').tooltip({ container: 'body' });
});
</script>

<style>
  @media print {

    .btn,
    .box-header,
    .box-title,
    .with-border,
    form {
      display: none;
      /* Sembunyikan elemen yang tidak perlu */
    }


    .print-none {
      display: none;
    }

    @page {
      size: A4 landscape;
      /* Ukuran halaman A4 dalam mode landscape */
      margin: 0;
      /* Hapus margin default */
    }

    /* Skala konten agar muat di halaman A4 landscape */
    .print-page {
      transform-origin: top center;
      /* Skala dari atas-tengah */
      width: 100%;
      /* Pastikan lebar 100% */
      margin: 0;
      /* Hapus margin */
      page-break-after: avoid;
      /* Hindari pemisahan halaman setelah elemen ini */
    }

    /* Tambahkan aturan untuk tabel jika diperlukan */
    table {
      width: 100%;
      /* Pastikan tabel menggunakan lebar penuh */
      border-collapse: collapse;
      /* Gabungkan border tabel */
    }

    th,
    td {
      border: 1px solid #000;
      /* Tambahkan border untuk sel */
      padding: 5px;
      /* Tambahkan padding untuk sel */
    }
  }
</style>