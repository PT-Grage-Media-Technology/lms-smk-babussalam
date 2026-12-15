<?php
if (isset($_POST['simpan-pengetahuan'])) {
  // Koneksi database harus sudah dibuat sebelumnya

  $kelas_id = mysql_real_escape_string($_GET['id']);
$jumls = mysql_num_rows(
    mysql_query("SELECT * FROM rb_siswa 
                 WHERE kode_kelas = '$kelas_id' 
                   AND status_siswa = 'Aktif'")
);

  $kode_jdwl = mysql_real_escape_string($_GET['jdwl']);
  $user_akses = mysql_real_escape_string($_SESSION['id']);
  $waktu = date('Y-m-d H:i:s');

  for ($ia = 1; $ia <= $jumls; $ia++) {
    // Ambil semua data untuk siswa ke-$ia
    $id_pengetahuan = isset($_POST['id' . $ia]) ? mysql_real_escape_string($_POST['id' . $ia]) : '';
    $nisn = isset($_POST['nisn' . $ia]) ? mysql_real_escape_string($_POST['nisn' . $ia]) : '';
    $nilai_uh = isset($_POST['nilai_uh' . $ia]) ? mysql_real_escape_string($_POST['nilai_uh' . $ia]) : '';
    $sts = isset($_POST['sts' . $ia]) ? mysql_real_escape_string($_POST['sts' . $ia]) : '';
    $sas = isset($_POST['sas' . $ia]) ? mysql_real_escape_string($_POST['sas' . $ia]) : '';
    $nilai_akhir = isset($_POST['nilai_akhir' . $ia]) ? mysql_real_escape_string($_POST['nilai_akhir' . $ia]) : '';
    $nilai_tertinggi = isset($_POST['nilai_tertinggi' . $ia]) ? mysql_real_escape_string($_POST['nilai_tertinggi' . $ia]) : '';
    $nilai_terendah = isset($_POST['nilai_terendah' . $ia]) ? mysql_real_escape_string($_POST['nilai_terendah' . $ia]) : '';
    $deskripsi_tertinggi = isset($_POST['deskripsi_tertinggi' . $ia]) ? mysql_real_escape_string($_POST['deskripsi_tertinggi' . $ia]) : '';
    $deskripsi_terendah = isset($_POST['deskripsi_terendah' . $ia]) ? mysql_real_escape_string($_POST['deskripsi_terendah' . $ia]) : '';

    // Pastikan data tidak kosong sebelum diproses
    if (!empty($nisn)) {
      // Cek apakah data sudah ada
      $query = mysql_query("SELECT * FROM rb_nilai_pengetahuan WHERE kodejdwl='$kode_jdwl' AND nisn='$nisn'");

      if (mysql_num_rows($query) > 0) {
        // Update data yang ada
        $update_query = "UPDATE rb_nilai_pengetahuan 
                             SET nilai_ulangan_harian='$nilai_uh', 
                                 nilai_sts='$sts', 
                                 nilai_sas='$sas', 
                                 nilai_akhir='$nilai_akhir', 
                                 nilai_tertinggi='$nilai_tertinggi', 
                                 nilai_terendah='$nilai_terendah', 
                                 deskripsi_tertinggi='$deskripsi_tertinggi', 
                                 deskripsi_terendah='$deskripsi_terendah', 
                                 user_akses='$user_akses', 
                                 waktu='$waktu' 
                             WHERE id_nilai_pengetahuan = '$id_pengetahuan' 
                             AND kodejdwl='$kode_jdwl' 
                             AND nisn='$nisn'";

        $result = mysql_query($update_query);
        if (!$result) {
          die('Query Error update: ' . mysql_error() . '<br>Query: ' . htmlspecialchars($update_query));
        }
      } else {
        // Insert data baru
        $insert_query = "INSERT INTO rb_nilai_pengetahuan 
                             (kodejdwl, nisn, nilai_ulangan_harian, nilai_sts, nilai_sas, nilai_akhir, 
                              nilai_tertinggi, nilai_terendah, deskripsi_tertinggi, deskripsi_terendah, 
                              user_akses, waktu) 
                             VALUES 
                             ('$kode_jdwl', 
                              '$nisn', 
                              '$nilai_uh', 
                              '$sts', 
                              '$sas', 
                              '$nilai_akhir', 
                              '$nilai_tertinggi', 
                              '$nilai_terendah', 
                              '$deskripsi_tertinggi', 
                              '$deskripsi_terendah', 
                              '$user_akses', 
                              '$waktu')";

        $result = mysql_query($insert_query);
        if (!$result) {
          die('Query Error insert: ' . mysql_error() . '<br>Query: ' . htmlspecialchars($insert_query));
        }
      }
    }
  }

  // Redirect setelah semua data diproses
  $kd_redir = isset($_GET['kd']) ? "&kd=" . urlencode($_GET['kd']) : "";
  echo "<script>document.location='index.php?view=raport&act=listsiswa&jdwl=$kode_jdwl$kd_redir&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($_GET['tahun']) . "';</script>";
  exit;
}



// if ($_POST['status'] == 'Update') {
//     // Update data jika status adalah 'Update'
//     mysql_query("UPDATE rb_nilai_pengetahuan 
//                  SET nilai_uh='$_POST[nilai_uh]', sts='$_POST[sts]', sas='$_POST[sas]', 
//                      nilai_akhir='$_POST[nilai_akhir]', nilai_tertinggi='$_POST[nilai_tertinggi]', 
//                      nilai_terendah='$_POST[nilai_terendah]', deskripsi_tertinggi='$_POST[deskripsi_tertinggi]', 
//                      deskripsi_terendah='$_POST[deskripsi_terendah]', id_user='$_SESSION[id]', 
//                      waktu='" . date('Y-m-d H:i:s') . "' 
//                  WHERE id_nilai_pengetahuan='$_POST[id]'");
// } 

if (isset($_GET['delete_pengetahuan'])) {
  // Debugging: Cek ID yang akan dihapus


  mysql_query("DELETE FROM rb_nilai_pengetahuan where id_nilai_pengetahuan='$_GET[delete_pengetahuan]'");
  echo "<script>document.location='index.php?view=raport&act=listsiswa&jdwl=$_GET[jdwl]&kd=$_GET[kd]&id=$_GET[id]&tahun=$_GET[tahun]#$_GET[nisn]';</script>";
}

$d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'"));
$m = null;
if (!empty($_GET['kd'])) {
  $kd_esc = mysql_real_escape_string($_GET['kd']);
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$kd_esc' LIMIT 1"));
}
if (empty($m) && !empty($_GET['jdwl'])) {
  $jdwl_esc = mysql_real_escape_string($_GET['jdwl']);
  $m = mysql_fetch_array(mysql_query("SELECT mp.* FROM rb_jadwal_pelajaran jp JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran=mp.kode_pelajaran WHERE jp.kodejdwl='$jdwl_esc' LIMIT 1"));
}
$is_agama_khusus = (!empty($m['is_agama_khusus']) && strtolower(trim($m['is_agama_khusus'])) == 'ya');
$kd_param = !empty($m['kode_pelajaran']) ? urlencode($m['kode_pelajaran']) : urlencode(isset($_GET['kd']) ? $_GET['kd'] : '');
$btn_catatan_wali = $is_agama_khusus
  ? "<a href='index.php?view=raport&act=catatanwalikelas&jdwl=" . urlencode($_GET['jdwl']) . "&kd=$kd_param&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($_GET['tahun']) . "' class='btn btn-warning pull-right'><i class='fa fa-pencil'></i> Tambahkan Catatan Walikelas</a>"
  : "";

echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Input Nilai Raport Siswa Kelas $d[nama_kelas]</b></h3>
                </div>
            
        <div class='panel-body' style='overflow-x: auto; display: block;'>
         <button class='btn btn-success' onclick='exportTableToExcel()'>Export ke Excel</button>
         $btn_catatan_wali
              <table id='nilaiRaport' class='table table-bordered table-striped'>
                                <tr>
                                  <th style='border:1px solid #e3e3e3' width='30px' rowspan='2'>No</th>
                                  <th style='border:1px solid #e3e3e3' width='170px' rowspan='2'>Nama Lengkap</th>
                                  <th style='border:1px solid #e3e3e3' colspan='3'><center>Penilaian</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Rapor</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Tertinggi</center></th>
                                  <th style='border:1px solid #e3e3e3' rowspan='2'><center>Deskripsi</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Terendah</center></th>
                                  <th style='border:1px solid #e3e3e3' rowspan='2'><center>Deskripsi</center></th>
                                </tr>
                                <tr>
                                  <th style='border:1px solid #e3e3e3; width:55px'><center>UH</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px'><center>STS</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px'><center>SAS</center></th>
                                </tr>
                              <tbody>";
                              $no = 1;
                              
                              // --- Ambil data siswa ---
                              $tampil = mysql_query("SELECT * FROM rb_siswa 
                                                      WHERE kode_kelas='" . $_GET['id'] . "' and status_siswa='Aktif'
                                                      ORDER BY id_siswa")
                                        or die("Error tampil siswa: " . mysql_error());

                              // ambil data siswa sesuai angkatan
                              // $tampil = mysql_query("SELECT * FROM rb_siswa 
                              //                         WHERE kode_kelas='" . $_GET['id'] . "' 
                              //                           AND angkatan='" . $_GET['angkatan'] . "'
                              //                         ORDER BY id_siswa")
                              //           or die("Error tampil siswa: " . mysql_error());
                              
                              // --- Ambil bobot sekali saja ---
                              $bobotHarian = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=1"));
                              $bobotSTS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=2"));
                              $bobotSAS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=3"));

                              // --- Sinkronkan & ambil nilai UH (SRL) secara konsisten ---
                              $srlMap = function_exists('hitung_dan_sync_nilai_srl') ? hitung_dan_sync_nilai_srl($_GET['jdwl'], $_GET['id']) : array();
                              $ada_perubahan_belum_simpan = false;
                              
                              // --- Buka form sekali saja ---
                              echo "<form action='index.php?view=raport&act=listsiswa&jdwl=" . $_GET['jdwl'] . "&kd=" . $_GET['kd'] . "&id=" . $_GET['id'] . "&tahun=" . $_GET['tahun'] . "' method='POST'>
                                      <tbody>";
                              
                              while ($r = mysql_fetch_array($tampil)) {
                                  $nisn = trim($r['nisn']);
                              
                                  // --- Ambil nilai ---
                                  $nilaiUH  = isset($srlMap[$nisn]) ? $srlMap[$nisn] : mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl WHERE kodejdwl='" . $_GET['jdwl'] . "' AND nisn='" . $nisn . "'"));
                                  $nilaiSTS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_uts WHERE kodejdwl='" . $_GET['jdwl'] . "' AND nisn='" . $nisn . "'"));
                                  $nilaiSAS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_sas WHERE kodejdwl='" . $_GET['jdwl'] . "' AND nisn='" . $nisn . "'"));

                                  $valUH  = (isset($nilaiUH['nilai']) && $nilaiUH['nilai'] !== '') ? (float)$nilaiUH['nilai'] : 0;
                                  $valSTS = (isset($nilaiSTS['angka_pengetahuan']) && $nilaiSTS['angka_pengetahuan'] !== '') ? (float)$nilaiSTS['angka_pengetahuan'] : 0;
                                  $valSAS = (isset($nilaiSAS['nilai']) && $nilaiSAS['nilai'] !== '') ? (float)$nilaiSAS['nilai'] : 0;
                                  $valMax = (isset($nilaiUH['nilai_tertinggi']) && $nilaiUH['nilai_tertinggi'] !== '') ? (int)$nilaiUH['nilai_tertinggi'] : 0;
                                  $valMin = (isset($nilaiUH['nilai_terendah']) && $nilaiUH['nilai_terendah'] !== '') ? (int)$nilaiUH['nilai_terendah'] : 0;
                              
                                  // --- Hitung nilai akhir (konsisten) ---
                                  $nilaiAkhir = (($bobotHarian['bobot'] / 100) * $valUH)
                                              + (($bobotSTS['bobot'] / 100) * $valSTS)
                                              + (($bobotSAS['bobot'] / 100) * $valSAS);
                                  $nilaiAkhirBulat = round($nilaiAkhir);
                              
                                  // --- Ambil nilai rapor sebelumnya ---
                                  $nilaiResult = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_pengetahuan 
                                                                                WHERE kodejdwl='" . $_GET['jdwl'] . "' 
                                                                                  AND nisn='" . $nisn . "'"));

                                  $valDeskHiRaw = (!empty($nilaiResult['deskripsi_tertinggi'])) ? $nilaiResult['deskripsi_tertinggi'] : (isset($nilaiSAS['deskripsi']) ? $nilaiSAS['deskripsi'] : '');
                                  $valDeskLoRaw = (!empty($nilaiResult['deskripsi_terendah'])) ? $nilaiResult['deskripsi_terendah'] : (isset($nilaiSAS['deskripsi_terendah']) ? $nilaiSAS['deskripsi_terendah'] : '');
                                  $valDeskHi = function_exists('clean_raport_text') ? clean_raport_text($valDeskHiRaw) : trim((string)$valDeskHiRaw);
                                  $valDeskLo = function_exists('clean_raport_text') ? clean_raport_text($valDeskLoRaw) : trim((string)$valDeskLoRaw);
                                  $savedDeskHi = function_exists('clean_raport_text') ? clean_raport_text(isset($nilaiResult['deskripsi_tertinggi']) ? $nilaiResult['deskripsi_tertinggi'] : '') : trim((string)(isset($nilaiResult['deskripsi_tertinggi']) ? $nilaiResult['deskripsi_tertinggi'] : ''));
                                  $savedDeskLo = function_exists('clean_raport_text') ? clean_raport_text(isset($nilaiResult['deskripsi_terendah']) ? $nilaiResult['deskripsi_terendah'] : '') : trim((string)(isset($nilaiResult['deskripsi_terendah']) ? $nilaiResult['deskripsi_terendah'] : ''));

                                  // Deteksi otomatis jika belum pernah disimpan atau ada perbedaan nilai/deskripsi dengan rb_nilai_pengetahuan
                                  if (
                                    empty($nilaiResult) ||
                                    (int)$nilaiResult['nilai_ulangan_harian'] !== (int)round($valUH) ||
                                    (int)$nilaiResult['nilai_sts'] !== (int)round($valSTS) ||
                                    (int)$nilaiResult['nilai_sas'] !== (int)round($valSAS) ||
                                    (int)$nilaiResult['nilai_akhir'] !== (int)$nilaiAkhirBulat ||
                                    (int)$nilaiResult['nilai_tertinggi'] !== (int)$valMax ||
                                    (int)$nilaiResult['nilai_terendah'] !== (int)$valMin ||
                                    $savedDeskHi !== $valDeskHi ||
                                    $savedDeskLo !== $valDeskLo
                                  ) {
                                    $ada_perubahan_belum_simpan = true;
                                  }
                              
                                  // 
                                  $name = isset($_GET['edit_pengetahuan']) ? 'Update' : 'Simpan';

                                  // var_dump($nilaiSAS);
                              
                                  // --- cetak baris siswa ---
                                  echo "<tr>
                                          <td>$no</td>
                                          <td style='font-size:12px' id='" . $r['nisn'] . "'>" . $r['nama'] . "</td>
                              
                                          <input type='hidden' name='nisn$no' value='" . $r['nisn'] . "'>
                                          <input type='hidden' name='id$no' value='" . (isset($nilaiResult['id_nilai_pengetahuan']) ? $nilaiResult['id_nilai_pengetahuan'] : 0) . "'>
                                          <input type='hidden' name='status' value='$name'>
                              
                                          <td align=center>
                                            <input type='number' value='$valUH' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='nilai_uh$no' value='" . (int)round($valUH) . "'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='number' value='$valSTS' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='sts$no' value='" . (int)round($valSTS) . "'>
                                          </td>
                                          
                                          <td align=center>
                                            <input type='number' value='$valSAS' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='sas$no' value='" . (int)round($valSAS) . "'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='number' value='$nilaiAkhirBulat' style='width:35px; text-align:center; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_akhir$no' value='$nilaiAkhirBulat'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='number' value='$valMax' style='width:35px; text-align:center; background:#e3e3e3; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_tertinggi$no' value='$valMax'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='text' name='deskripsi_tertinggi$no' value='" . htmlspecialchars($valDeskHi, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='number' value='$valMin' style='width:35px; text-align:center; background:#e3e3e3; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_terendah$no' value='$valMin'>
                                          </td>
                              
                                          <td align=center>
                                            <input type='text' name='deskripsi_terendah$no' value='" . htmlspecialchars($valDeskLo, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'>
                                          </td>
                                        </tr>";
                              
                                  $no++;
                              }
                              
                              // --- Tutup form ---
                              echo "  </tbody>
                                      </table>";
                              if ($ada_perubahan_belum_simpan && $no > 1) {
                                echo "<div class='alert alert-warning' style='margin:10px 0; padding:8px 12px;'><i class='fa fa-exclamation-triangle'></i> <b>Perhatian:</b> Terdapat nilai/deskripsi raport yang belum disimpan. Silakan klik tombol <b>Simpan</b> terlebih dahulu sebelum meninggalkan halaman ini.</div>";
                              }
                              echo "  <td align=center><input type='submit' value='Simpan' name='simpan-pengetahuan' class='btn btn-xs btn-primary' style='width:65px'></td>
                                    </form>
                                  </div>
                                </div>
                              </div>";
                              if ($ada_perubahan_belum_simpan && $no > 1) {
                                echo "<script>window.__forceUnsavedChanges = true;</script>";
                              }
                              ?>
                              

<!-- echo "<tr>
                                              <td></td><td></td>
                                              <td align=center colspan='6'>Nilai Max/Min</td>
                                              <td align=center>".number_format($maxn[rata_rata])."</td>
                                            </tr>
                                            <tr>
                                              <td></td><td></td>
                                              <td align=center colspan='6'>Raport</td>
                                              <td align=center>".number_format($rapn[raport])."</td>
                                            </tr>"; -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
  function exportTableToExcel(tableID = 'nilaiRaport', filename = 'nilai_rapor_<?php echo str_replace(' ', '_', $d['nama_kelas']); ?>_' + '<?php echo str_replace(' ', '_', $m['namamatapelajaran']); ?>' + '_.xlsx') {
    const table = document.getElementById(tableID);
    const data = [];

    // Header 2 baris
    data.push([
      "No", "Nama Lengkap", "Penilaian", "", "", "Nilai Rapor", "Nilai Tertinggi", "Deskripsi", "Nilai Terendah", "Deskripsi Terendah"
    ]);
    data.push([
      "", "", "UH", "STS", "SAS", "", "", "", "", ""
    ]);

    // Ambil data dari tbody
    const rows = table.querySelectorAll('tbody tr');
    let nomor = 1;
    rows.forEach((row) => {
      const cells = row.querySelectorAll('td');
      if (cells.length === 0) return; // Skip baris kosong

      const rowData = [nomor++]; // No
      rowData.push(cells[1]?.innerText.trim()); // Nama Lengkap

      // Penilaian: UH, STS, SAS
      rowData.push(
        cells[2]?.querySelector('input')?.value || "",
        cells[3]?.querySelector('input')?.value || "",
        cells[4]?.querySelector('input')?.value || ""
      );

      // Nilai Rapor, Tertinggi, Deskripsi, Terendah, Deskripsi Terendah
      rowData.push(
        cells[5]?.querySelector('input')?.value || "",
        cells[6]?.querySelector('input')?.value || "",
        cells[7]?.querySelector('input')?.value || "",
        cells[8]?.querySelector('input')?.value || "",
        cells[9]?.querySelector('input')?.value || ""
      );

      data.push(rowData);
    });

    // Buat worksheet dan merge header
    const ws = XLSX.utils.aoa_to_sheet(data);
    ws['!merges'] = [
      { s: { r: 0, c: 2 }, e: { r: 0, c: 4 } }, // Merge "Penilaian"
      { s: { r: 0, c: 0 }, e: { r: 1, c: 0 } }, // Merge "No"
      { s: { r: 0, c: 1 }, e: { r: 1, c: 1 } }, // Merge "Nama Lengkap"
      { s: { r: 0, c: 5 }, e: { r: 1, c: 5 } }, // Merge "Nilai Rapor"
      { s: { r: 0, c: 6 }, e: { r: 1, c: 6 } }, // Merge "Nilai Tertinggi"
      { s: { r: 0, c: 7 }, e: { r: 1, c: 7 } }, // Merge "Deskripsi"
      { s: { r: 0, c: 8 }, e: { r: 1, c: 8 } }, // Merge "Nilai Terendah"
      { s: { r: 0, c: 9 }, e: { r: 1, c: 9 } }, // Merge "Deskripsi Terendah"
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Nilai Siswa");

    XLSX.writeFile(wb, filename);
  }

  // Navigasi warning sudah ditangani global di index.php via SweetAlert2 Toast