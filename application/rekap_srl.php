<style>
  .table-responsive {
    overflow-x: auto;
  }

  @media (min-width: 768px) {
    .table-responsive {
      overflow-x: visible;
    }
  }

  table {
    border-collapse: collapse;
    width: 100%;
    text-align: center;
  }

  th,
  td {
    border: 1px solid black;
    padding: 5px;
    text-align: center;
  }

  th {
    background-color: #f2f2f2;
  }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>


<?php if ($_GET['act'] == '') { ?>
  <?php cek_session_guru(); ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php
          if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
            echo "Rekap Absensi Siswa";
          } else {
            echo "Rekap Sumatif Ruang Lingkup " . date('Y');
          }
          ?>
          <button onclick="exportTableToExcel ('myTable', 'rekap_srl')" class="btn btn-success">Export ke Excel</button>
        </h3>
      </div>
      <div class="box-body">
        <div style="max-width: 100%; overflow-x: auto;">
          <?php $kodejdwl = $_GET['idjr']; ?> 

          <table style="width: 100%; border-collapse: collapse;" id="myTable">
            <thead>
              <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Nama Siswa</th>
                <th rowspan="2">KKTP</th>
                <?php
                $headers = mysql_query("SELECT * FROM rb_journal_list WHERE kodejdwl='$_GET[idjr]' AND id_parent_journal IS NULL ORDER BY tanggal ASC");
                $header_count = mysql_num_rows($headers);

                if ($header_count > 0) {
                  echo "<th colspan='$header_count'>SUMATIF LINGKUP MATERI</th>";
                } else {
                  echo "<th colspan='1'>Tidak ada data</th>"; // Menampilkan pesan jika tidak ada data
                }
                ?>
                <th rowspan="2">Nilai Tertinggi</th>
                <th rowspan="2">Nilai Terendah</th>
                <th rowspan="2">NA SUMATIF (S)</th>
                <th rowspan="2">Status</th>
              </tr>
              <tr>
                <?php
                // $headerCells = ""; // Menyimpan sel header
                while ($header = mysql_fetch_array($headers)) {
                  $tanggalArray[] = $header['tanggal'];
                  echo "<th>{$header['tujuan_pembelajaran']}</th>";
                  $headerCells[] = $header['tujuan_pembelajaran'];
                }
                ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              
              // Optimasi: Ambil semua data siswa sekaligus
              $tampil = mysql_query("SELECT * FROM rb_siswa a JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin WHERE a.kode_kelas='$_GET[id]' AND status_siswa='Aktif' ORDER BY a.id_siswa");
              $kktp = mysql_query("SELECT * FROM rb_jadwal_pelajaran WHERE kodejdwl='$_GET[idjr]'");
              $kk = mysql_fetch_array($kktp);
              
              // Ambil semua data absensi sekaligus untuk optimasi
              $allAbsensiQuery = "SELECT kodejdwl, nisn, tanggal, total FROM rb_absensi_siswa 
                                  WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' 
                                  AND tanggal IN ('" . implode("','", array_map('mysql_real_escape_string', $tanggalArray)) . "')
                                  ORDER BY tanggal ASC";
              $allAbsensiResult = mysql_query($allAbsensiQuery);
              $absensiData = array();
              $nilaiSrlData = array(); // Inisialisasi array untuk data nilai srl
              while ($absRow = mysql_fetch_array($allAbsensiResult)) {
                $absensiData[$absRow['nisn']][$absRow['tanggal']] = $absRow['total'];
              }

              // Ambil riwayat perbaikan nilai remedial (1 query batch, opsional/read-only)
              $remedialRiwayatMap = array();
              $q_rr_srl = @mysql_query("SELECT nisn, absen_sebelum, absen_sesudah, srl_sebelum, srl_sesudah, tanggal_target, created_at
                                        FROM rb_remedial_riwayat
                                        WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "'
                                        ORDER BY created_at DESC, id_riwayat DESC");
              if ($q_rr_srl) {
                while ($rrw = mysql_fetch_assoc($q_rr_srl)) {
                  $nk_rr = trim(str_replace(array("\r", "\n"), '', (string)$rrw['nisn']));
                  if (!isset($remedialRiwayatMap[$nk_rr])) {
                    $remedialRiwayatMap[$nk_rr] = $rrw;
                  }
                }
              }

              while ($r = mysql_fetch_array($tampil)) {
                $totalAbsensi = 0; // Reset total absensi untuk setiap siswa
                echo "
                <tr>
                  <td>$no</td>
                  <td>$r[nama]
                    <input type='hidden' value='$r[nisn]' name='nisn[$no]'>
                  </td>
                  <td>$kk[kktp]</td>";

                // Loop untuk nilai absensi
                for ($i = 0; $i < $header_count; $i++) {
                  $tanggal = $tanggalArray[$i];
                  
                  // Gunakan data yang sudah diambil sebelumnya
                  $absensiValue = isset($absensiData[$r['nisn']][$tanggal]) ? $absensiData[$r['nisn']][$tanggal] : 0;
                  
                  $totalAbsensi += $absensiValue; // Tambahkan absensi
                  $nilaiArray[$i] = $absensiValue; // Simpan nilai absensi ke dalam array
                  echo "<td>" . $absensiValue . "</td>";

                }
                $maxIndex = array_search(max($nilaiArray), $nilaiArray);
                echo "<td class='nilai-max'>";
                echo "<input type='hidden' name='header-nilai-tertinggi' value='{$headerCells[$maxIndex]}'/>";
                $nilaiTertinggi = max($nilaiArray);
                echo $nilaiTertinggi; // Memastikan nilai tertinggi ditampilkan
                echo "</td>";

                $minIndex = array_search(min($nilaiArray), $nilaiArray);
                echo "<td class='nilai-min'>";
                echo "<input type='hidden' name='header-nilai-tertinggi' value='{$headerCells[$minIndex]}'/>";
                $nilaiTerendah = min($nilaiArray);
                echo $nilaiTerendah; // Memastikan nilai tertinggi ditampilkan
                echo "</td>";

                // $minIndex = array_search(min($nilaiArray), $nilaiArray); 
                // echo"<td class='nilai-min'><input type='hidden' name='header-nilai-terendah' value='{$headerCells[$minIndex]}'/>"
            
                // .min($nilaiArray).
                // "</td>";
                // Hitung rata-rata
                echo "<td>";
                if ($header_count > 0) {
                  $rataRata = $totalAbsensi / $header_count;

                  // Kumpulkan data untuk batch operation
                  $nilaiSrlData[] = array(
                    'kodejdwl' => $_GET['idjr'],
                    'nisn' => $r['nisn'],
                    'nilai' => $rataRata,
                    'nilai_tertinggi' => $nilaiTertinggi,
                    'nilai_terendah' => $nilaiTerendah
                  );

                  echo round($rataRata, 2); // Tampilkan nilai rata-rata
                } else {
                  echo "0";
                }
                echo "</td>";

                echo "<td>";
                  $cekNilai = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND nisn='" . mysql_real_escape_string($r['nisn']) . "'"));
                  $nisn_rr_key = trim(str_replace(array("\r", "\n"), '', (string)$r['nisn']));
                  if ($cekNilai && $rataRata < $kk['kktp']) {
                    echo "<a href='index.php?view=remedial&tab=beri&jdwl=" . urlencode($_GET['idjr']) . "' style='color: red;'>Remedial</a>";
                  } elseif ($cekNilai && $cekNilai['nilai'] >= $kk['kktp']) {
                    echo "<span style='color: green;'>Lulus</span>";
                  } else {
                    echo "<span style='color: black;'>0</span>";
                  }
                  if (isset($remedialRiwayatMap[$nisn_rr_key])) {
                    $rr_info = $remedialRiwayatMap[$nisn_rr_key];
                    $rr_tip = "Riwayat perbaikan remedial (" . $rr_info['created_at'] . "): Pertemuan tgl " . $rr_info['tanggal_target'] . ", Nilai TP " . (float)$rr_info['absen_sebelum'] . " -> " . (float)$rr_info['absen_sesudah'];
                    echo "<div style='margin-top:3px;'><span class='label label-info' style='font-size:10px; font-weight:600;' title='" . htmlspecialchars($rr_tip, ENT_QUOTES) . "'><i class='fa fa-history'></i> Rem: " . (float)$rr_info['absen_sebelum'] . "&rarr;" . (float)$rr_info['absen_sesudah'] . "</span></div>";
                  }
                echo "</td>";

                echo "</tr>";

                $no++;
              }
              
              // Batch processing untuk data nilai_srl
              if (!empty($nilaiSrlData)) {
                foreach ($nilaiSrlData as $data) {
                  $kodejdwl = mysql_real_escape_string($data['kodejdwl']);
                  $nisn = mysql_real_escape_string($data['nisn']);
                  $nilai = mysql_real_escape_string($data['nilai']);
                  $nilai_tertinggi = mysql_real_escape_string($data['nilai_tertinggi']);
                  $nilai_terendah = mysql_real_escape_string($data['nilai_terendah']);
                  
                  // Cek apakah data sudah ada
                  $cekData = mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='$kodejdwl' AND nisn='$nisn'");
                  if (mysql_num_rows($cekData) > 0) {
                    // Update data yang sudah ada
                    $queryUpdate = "UPDATE rb_nilai_srl 
                                    SET nilai='$nilai', nilai_tertinggi='$nilai_tertinggi', nilai_terendah='$nilai_terendah', waktu_input=NOW() 
                                    WHERE kodejdwl='$kodejdwl' AND nisn='$nisn'";
                    mysql_query($queryUpdate);
                  } else {
                    // Insert data baru
                    $queryInsert = "INSERT INTO rb_nilai_srl (kodejdwl, nisn, nilai, nilai_tertinggi, nilai_terendah, waktu_input)
                                    VALUES ('$kodejdwl', '$nisn', '$nilai', '$nilai_tertinggi', '$nilai_terendah', NOW())";
                    mysql_query($queryInsert);
                  }
                }
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <?php
} elseif ($_GET['act'] == 'rekapsiswa') {
  cek_session_siswa();
  ?>

  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php
          if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
            echo "Rekap Absensi Siswa";
          } else {
            echo "Rekap Sumatif Ruang Lingkup " . date('Y');
          }
          ?>
        </h3>
      </div>
      <div class="box-body">
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th rowspan="2">No11</th>
                <th rowspan="2">Nama Siswa</th>
                <th rowspan="2">KKTP</th>
                <?php
                $headers = mysql_query("SELECT * FROM rb_journal_list WHERE kodejdwl='$_GET[idjr]' AND id_parent_journal IS NULL ORDER BY tanggal ASC");
                $header_count = mysql_num_rows($headers);

                // if ($header_count > 0) {
                echo "<th colspan='$header_count'>SUMATIF LINGKUP MATERI</th>";
                // } else {
                // echo "<th colspan='1'>Tidak ada data</th>"; // Menampilkan pesan jika tidak ada data
                // }
                ?>
                <th rowspan="2">Nilai Tertinggi</th>
                <th rowspan="2">Nilai Terendah</th>
                <th rowspan="2">NA SUMATIF (S)</th>
                <th rowspan="2">Status</th>
              </tr>
              <tr>
                <?php
                // $headerCells = ""; // Menyimpan sel header
                while ($header = mysql_fetch_array($headers)) {
                  $tanggalArray[] = $header['tanggal'];
                  echo "<th>{$header['tujuan_pembelajaran']}</th>";
                  $headerCells[] = $header['tujuan_pembelajaran'];
                }

                if ($header_count == 0) {
                  echo "<th>Tidak ada tujuan pemb.</th>";
                }

                ?>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              $tampil = mysql_query("SELECT * FROM rb_siswa a JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin WHERE a.nisn='$_SESSION[id]' AND status_siswa='Aktif' ORDER BY a.id_siswa");
              $kktp = mysql_query("SELECT * FROM rb_jadwal_pelajaran WHERE kodejdwl='$_GET[idjr]'");
              $kk = mysql_fetch_array($kktp);

              while ($r = mysql_fetch_array($tampil)) {
                $totalAbsensi = 0; // Reset total absensi untuk setiap siswa
                echo "
                <tr>
                  <td>$no</td>
                  <td>$r[nama]
                    <input type='hidden' value='$r[nisn]' name='nisn[$no]'>
                  </td>
                  <td>$kk[kktp]</td>";
                if ($header_count == 0) {
                  echo "<td>Tidak ada </td>";
                }

                // Loop untuk nilai absensi
                for ($i = 0; $i < $header_count; $i++) {
                  $abs = mysql_fetch_array(mysql_query("SELECT * FROM rb_absensi_siswa 
                                       WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' 
                                       AND nisn='" . mysql_real_escape_string($r['nisn']) . "' 
                                       AND tanggal='" . mysql_real_escape_string($tanggalArray[$i]) . "' ORDER BY tanggal ASC"));
                  $totalAbsensi += (isset($abs['total']) ? $abs['total'] : 0); // Tambahkan absensi
                  $nilaiArray[] = isset($abs['total']) ? $abs['total'] : 0; // Simpan nilai absensi ke dalam array
                  echo "<td>" . (isset($abs['total']) ? $abs['total'] : 0) . "</td>";

                }
                $maxIndex = array_search(max($nilaiArray), $nilaiArray);
                echo "<td class='nilai-max'>";
                echo "<input type='hidden' name='header-nilai-tertinggi' value='{$headerCells[$maxIndex]}'/>";
                $nilaiTertinggi = max($nilaiArray);
                echo isset($nilaiTertinggi) ? $nilaiTertinggi : 0; // Memastikan nilai tertinggi ditampilkan
                echo "</td>";

                $minIndex = array_search(min($nilaiArray), $nilaiArray);
                echo "<td class='nilai-min'>";
                echo "<input type='hidden' name='header-nilai-tertinggi' value='{$headerCells[$minIndex]}'/>";
                $nilaiTerendah = min($nilaiArray);
                echo isset($nilaiTerendah) ? $nilaiTerendah : 0; // Memastikan nilai tertinggi ditampilkan                // Memastikan nilai tertinggi ditampilkan
                echo "</td>";

                // $minIndex = array_search(min($nilaiArray), $nilaiArray); 
                // echo"<td class='nilai-min'><input type='hidden' name='header-nilai-terendah' value='{$headerCells[$minIndex]}'/>"
            
                // .min($nilaiArray).
                // "</td>";
                // Hitung rata-rata
                echo "<td>";
                if ($header_count > 0) {
                  $rataRata = $totalAbsensi / $header_count;


                  echo round($rataRata, 2); // Tampilkan nilai rata-rata
                } else {
                  echo "0";
                }
                echo "</td>";

                echo "<td>";
                $cekNilai = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND nisn='" . mysql_real_escape_string($r['nisn']) . "'"));
                if ($cekNilai && $rataRata < $kk['kktp']) {
                  echo "<a href='#' style='color: red;'>Remedial</a>";
                } else {
                  // var_dump($cekNilai);
                  echo "<span style='color: green;'>Lulus</span>";
                }
                echo "</td>";

                echo "</tr>";

                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  

<?php } ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
  function exportTableToExcel(tableID, filename = 'data') {
    const table = document.getElementById(tableID);
    const workbook = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });
    XLSX.writeFile(workbook, filename + ".xlsx"); // HARUS .xlsx
  }
</script>
