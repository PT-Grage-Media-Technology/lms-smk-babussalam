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
    $nilai_uh = isset($_POST['nilai_uh' . $ia]) ? mysql_real_escape_string($_POST['nilai_uh' . $ia]) : 0;
    $sts = isset($_POST['sts' . $ia]) ? mysql_real_escape_string($_POST['sts' . $ia]) : 0;
    $sas = isset($_POST['sas' . $ia]) ? mysql_real_escape_string($_POST['sas' . $ia]) : 0;
    $nilai_akhir = isset($_POST['nilai_akhir' . $ia]) ? mysql_real_escape_string($_POST['nilai_akhir' . $ia]) : '';
    $nilai_tertinggi = isset($_POST['nilai_tertinggi' . $ia]) ? mysql_real_escape_string($_POST['nilai_tertinggi' . $ia]) : '';
    $nilai_terendah = isset($_POST['nilai_terendah' . $ia]) ? mysql_real_escape_string($_POST['nilai_terendah' . $ia]) : '';
    $deskripsi_tertinggi = isset($_POST['deskripsi_tertinggi' . $ia]) ? mysql_real_escape_string($_POST['deskripsi_tertinggi' . $ia]) : '';
    $deskripsi_terendah = isset($_POST['deskripsi_terendah' . $ia]) ? mysql_real_escape_string($_POST['deskripsi_terendah' . $ia]) : '';

    // Pastikan data tidak kosong sebelum diproses
    if (!empty($nisn)) {

      // Cek apakah data sudah ada
      $query = mysql_query("SELECT * FROM rb_nilai_pengetahuan 
                          WHERE kodejdwl='$kode_jdwl' AND nisn='$nisn'");

      // DEBUG isi data dari SELECT
      $data_select = mysql_fetch_assoc($query);

      // echo "<h3>DEBUG SELECT untuk NISN: $nisn</h3>";
      // echo "<pre>";
      // var_dump($data_select);
      // echo "</pre>";

      // exit; // STOP di sini agar kamu bisa lihat hasilnya
      // -----------------------------------------------

      if ($data_select) {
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
                         WHERE id_nilai_pengetahuan = '" . $data_select['id_nilai_pengetahuan'] . "'
                         AND kodejdwl='$kode_jdwl'
                         AND nisn='$nisn'";

        // DEBUG UPDATE QUERY
        // echo "<h3>DEBUG UPDATE QUERY:</h3>";
        // echo "<pre>$update_query</pre>";
        // exit;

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

        // DEBUG INSERT
        // echo "<h3>DEBUG INSERT QUERY:</h3>";
        // echo "<pre>$insert_query</pre>";
        // exit;

        $result = mysql_query($insert_query);
        if (!$result) {
          die('Query Error insert: ' . mysql_error() . '<br>Query: ' . htmlspecialchars($insert_query));
        }
      }
    }
  }

  // Redirect setelah semua data diproses
  echo "<script>document.location='index.php?view=raport&act=siswa&jdwl=$kode_jdwl&id=" . mysql_real_escape_string($_GET['id']) . "&tahun=" . mysql_real_escape_string($_GET['tahun']) . "';</script>";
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

$d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
$m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Data Nilai Raport Siswa Kelas $d[nama_kelas]</b></h3>
                  </div>
                  
                  <div class='panel-body' style='overflow-x: auto; display: block;'>
                  <button class='btn btn-success' onclick='exportTableToExcel()'>Export ke Excel</button>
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
$tampil = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='" . $_GET['id'] . "' AND status_siswa='Aktif' ORDER BY id_siswa")
  or die("Error tampil siswa: " . mysql_error());

// --- Ambil bobot sekali saja ---
$bobotHarian = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=1"));
$bobotSTS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=2"));
$bobotSAS    = mysql_fetch_array(mysql_query("SELECT * FROM rb_bobot_raport WHERE id=3"));

// --- Sinkronkan & ambil nilai UH (SRL) secara konsisten ---
$srlMap = function_exists('hitung_dan_sync_nilai_srl') ? hitung_dan_sync_nilai_srl($_GET['jdwl'], $_GET['id']) : array();
$ada_perubahan_belum_simpan = false;

// --- Buka form sekali saja ---
echo "<form action='index.php?view=raport&act=siswa&jdwl=" . $_GET['jdwl'] . "&kd=" . $_GET['kd'] . "&id=" . $_GET['id'] . "&tahun=" . $_GET['tahun'] . "' method='POST'>
                                      <tbody>";

while ($r = mysql_fetch_array($tampil)) {
  $nisn = trim($r['nisn']);

  // --- Nilai UH ---
  $nilaiUH = isset($srlMap[$nisn]) ? $srlMap[$nisn] : mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_srl 
                                                                            WHERE kodejdwl='" . $_GET['jdwl'] . "' 
                                                                              AND nisn='" . $nisn . "'"));

  // --- Nilai STS ---
  $nilaiSTS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_uts 
                                                                             WHERE kodejdwl='" . $_GET['jdwl'] . "' 
                                                                               AND nisn='" . $nisn . "'"));

  // --- Nilai SAS ---
  $nilaiSAS = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_sas 
                                                                             WHERE kodejdwl='" . $_GET['jdwl'] . "' 
                                                                               AND nisn='" . $nisn . "'"));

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

  // --- Tentukan tombol ---
  if (isset($_GET['edit_pengetahuan'])) {
    $e = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_pengetahuan WHERE id_nilai_pengetahuan='" . $_GET['edit_pengetahuan'] . "'"));
    $name = 'Update';
  } else {
    $name = 'Simpan';
  }

  // --- Cetak baris siswa ---
  echo "<tr>
                                          <td>$no</td>
                                          <td style='font-size:12px' id='" . $r['nisn'] . "'>" . $r['nama'] . "</td>
                                          <input type='hidden' name='nisn" . $no . "' value='" . $r['nisn'] . "'>
                                          <input type='hidden' name='id" . $no . "' value='" . (isset($nilaiResult['id_nilai_pengetahuan']) ? $nilaiResult['id_nilai_pengetahuan'] : 0) . "'>
                                          <input type='hidden' name='status' value='$name'>
                              
                                          <td align=center><input type='number' value='$valUH' style='width:35px; text-align:center; padding:0px' disabled>
                                          <input type='hidden' name='nilai_uh" . $no . "' value='" . (int)round($valUH) . "'></td>
                              
                                          <td align=center><input type='number' value='$valSTS' style='width:35px; text-align:center; padding:0px' disabled>
                                          <input type='hidden' name='sts" . $no . "' value='" . (int)round($valSTS) . "'></td>
                                          
                                          <td align=center><input type='number' value='$valSAS' style='width:35px; text-align:center; padding:0px' disabled>
                                          <input type='hidden' name='sas" . $no . "' value='" . (int)round($valSAS) . "'></td>
                              
                                          <td align=center><input type='number' value='$nilaiAkhirBulat' style='width:35px; border:1px solid #e3e3e3; text-align:center;' disabled>
                                          <input type='hidden' name='nilai_akhir" . $no . "' value='$nilaiAkhirBulat'></td>
                              
                                          <td align=center><input type='number' value='$valMax' style='width:35px; text-align:center; background:#e3e3e3; border:1px solid #e3e3e3;' disabled>
                                          <input type='hidden' name='nilai_tertinggi" . $no . "' value='$valMax'></td>
                              
                                          <td align=center><input type='text' name='deskripsi_tertinggi" . $no . "' value='" . htmlspecialchars($valDeskHi, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'></td>
                              
                                          <td align=center><input type='number' value='$valMin' style='width:35px; background:#e3e3e3; text-align:center; border:1px solid #e3e3e3;' disabled>
                                          <input type='hidden' name='nilai_terendah" . $no . "' value='$valMin'></td>
                              
                                          <td align=center><input type='text' name='deskripsi_terendah" . $no . "' value='" . htmlspecialchars($valDeskLo, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'></td>
                                        </tr>";

  $no++;
}

// --- Tutup form ---
echo "  </tbody>
                                      </table>";
if ($ada_perubahan_belum_simpan && $no > 1) {
  echo "<div class='alert alert-warning' style='margin:10px 0; padding:8px 12px;'><i class='fa fa-exclamation-triangle'></i> <b>Perhatian:</b> Terdapat nilai/deskripsi raport yang belum disimpan. Silakan klik tombol <b>Simpan</b> terlebih dahulu sebelum meninggalkan halaman ini.</div>";
}
echo "                                <td align=center><input type='submit' value='Simpan' name='simpan-pengetahuan' class='btn btn-xs btn-primary' style='width:65px'></td>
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
  function exportTableToExcel(tableID = 'nilaiRaport', filename = 'nilai_rapor.xlsx') {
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
    ws['!merges'] = [{
        s: {
          r: 0,
          c: 2
        },
        e: {
          r: 0,
          c: 4
        }
      }, // Merge "Penilaian"
      {
        s: {
          r: 0,
          c: 0
        },
        e: {
          r: 1,
          c: 0
        }
      }, // Merge "No"
      {
        s: {
          r: 0,
          c: 1
        },
        e: {
          r: 1,
          c: 1
        }
      }, // Merge "Nama Lengkap"
      {
        s: {
          r: 0,
          c: 5
        },
        e: {
          r: 1,
          c: 5
        }
      }, // Merge "Nilai Rapor"
      {
        s: {
          r: 0,
          c: 6
        },
        e: {
          r: 1,
          c: 6
        }
      }, // Merge "Nilai Tertinggi"
      {
        s: {
          r: 0,
          c: 7
        },
        e: {
          r: 1,
          c: 7
        }
      }, // Merge "Deskripsi"
      {
        s: {
          r: 0,
          c: 8
        },
        e: {
          r: 1,
          c: 8
        }
      }, // Merge "Nilai Terendah"
      {
        s: {
          r: 0,
          c: 9
        },
        e: {
          r: 1,
          c: 9
        }
      }, // Merge "Deskripsi Terendah"
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Nilai Siswa");

    XLSX.writeFile(wb, filename);
  }
</script>

<script>
  // =========================================================
  // PERINGATAN BELUM SIMPAN - SweetAlert (tanpa native dialog)
  // =========================================================
  var sudahSimpan = false;

  // Tandai sudah simpan saat tombol simpan diklik
  document.addEventListener('click', function(e) {
    var btn = e.target.closest('[name="simpan-pengetahuan"]');
    if (btn) { sudahSimpan = true; }
  });

  // Intercept semua klik link/navigasi -> tampilkan SweetAlert
  document.addEventListener('click', function(e) {
    if (sudahSimpan) return;

    var link = e.target.closest('a[href]');
    if (!link) return;

    var href = link.getAttribute('href');
    if (!href || href === '#' || href === '') return;

    e.preventDefault();
    e.stopPropagation();

    Swal.fire({
      icon: 'warning',
      title: 'Belum Disimpan!',
      html: '<b>Simpan dulu sebelum meninggalkan halaman!</b><br><span style="color:#aaa;font-size:13px">Data yang belum disimpan akan hilang.</span>',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Keluar Tanpa Simpan',
      cancelButtonText: 'Kembali & Simpan',
      reverseButtons: true
    }).then(function(result) {
      if (result.isConfirmed) {
        sudahSimpan = true;
        window.location.href = href;
      }
    });
  }, true);
</script>