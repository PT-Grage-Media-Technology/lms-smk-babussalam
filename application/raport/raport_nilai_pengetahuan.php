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
    $nisn = isset($_POST['nisn' . $ia]) ? mysql_real_escape_string(trim($_POST['nisn' . $ia])) : '';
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
      // Cek apakah data sudah ada (abaikan karakter \r/\n sisa import)
      $query = mysql_query("SELECT id_nilai_pengetahuan FROM rb_nilai_pengetahuan WHERE kodejdwl='$kode_jdwl' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn' LIMIT 1");

      if ($query && mysql_num_rows($query) > 0) {
        $existing_np = mysql_fetch_assoc($query);
        $target_np_id = (int)$existing_np['id_nilai_pengetahuan'];
        // Update data yang ada sekaligus rapikan nilai nisn
        $update_query = "UPDATE rb_nilai_pengetahuan 
                             SET nisn='$nisn',
                                 nilai_ulangan_harian='$nilai_uh', 
                                 nilai_sts='$sts', 
                                 nilai_sas='$sas', 
                                 nilai_akhir='$nilai_akhir', 
                                 nilai_tertinggi='$nilai_tertinggi', 
                                 nilai_terendah='$nilai_terendah', 
                                 deskripsi_tertinggi='$deskripsi_tertinggi', 
                                 deskripsi_terendah='$deskripsi_terendah', 
                                 user_akses='$user_akses', 
                                 waktu='$waktu' 
                             WHERE id_nilai_pengetahuan = '$target_np_id'";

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
  ? "<a href='index.php?view=raport&act=catatanwalikelas&jdwl=" . urlencode($_GET['jdwl']) . "&kd=$kd_param&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($_GET['tahun']) . "' class='btn btn-warning'><i class='fa fa-pencil'></i> Tambahkan Catatan Walikelas</a>"
  : "";

echo "<style>
        .rp-toolbar { display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-bottom:10px; }
        #nilaiRaport input[type='text'] { min-width:220px; }
        @media (max-width: 767px) {
          .rp-toolbar .btn { flex:1 1 auto; font-size:12px; padding:8px 8px; }
          #nilaiRaport { min-width:0 !important; width:100% !important; border:0 !important; background:transparent !important; margin-bottom:0; }
          #nilaiRaport tr.rp-head-row { display:none !important; }
          #nilaiRaport tbody { display:block; width:100%; }
          #nilaiRaport tr.rp-student-row {
            display:grid;
            grid-template-columns:repeat(4, 1fr);
            gap:6px;
            background:#fff !important;
            border:1px solid #dce4ec;
            border-radius:8px;
            padding:10px 12px;
            margin-bottom:10px;
            box-shadow:0 1px 3px rgba(0,0,0,0.05);
          }
          #nilaiRaport tr.rp-student-row > td {
            display:block;
            border:0 !important;
            padding:0 !important;
            background:transparent !important;
            text-align:center !important;
            width:auto !important;
          }
          #nilaiRaport tr.rp-student-row > td.rp-no { display:none; }
          #nilaiRaport tr.rp-student-row > td.rp-nama {
            grid-column:1 / -1;
            text-align:left !important;
            font-size:13.5px !important;
            font-weight:700;
            color:#222d32;
            padding-bottom:6px !important;
            margin-bottom:2px;
            border-bottom:1px dashed #e2e8ee !important;
          }
          #nilaiRaport tr.rp-student-row > td.rp-nama::before {
            content:'#' attr(data-no) '  ';
            color:#3c8dbc;
            font-weight:700;
          }
          #nilaiRaport tr.rp-student-row > td.rp-score::before,
          #nilaiRaport tr.rp-student-row > td.rp-desk::before {
            content:attr(data-label);
            display:block;
            font-size:10px;
            font-weight:600;
            color:#6b7b86;
            text-transform:uppercase;
            margin-bottom:3px;
          }
          #nilaiRaport tr.rp-student-row > td.rp-score input[type='number'] {
            width:100% !important;
            height:30px;
            border:1px solid #d2d6de !important;
            border-radius:4px;
            background:#f6f8fa !important;
            font-weight:600;
          }
          #nilaiRaport tr.rp-student-row > td.rp-hi-score { grid-column:1 / 2; margin-top:4px; }
          #nilaiRaport tr.rp-student-row > td.rp-hi-desk { grid-column:2 / -1; margin-top:4px; text-align:left !important; }
          #nilaiRaport tr.rp-student-row > td.rp-lo-score { grid-column:1 / 2; }
          #nilaiRaport tr.rp-student-row > td.rp-lo-desk { grid-column:2 / -1; text-align:left !important; }
          #nilaiRaport tr.rp-student-row > td.rp-desk input[type='text'] {
            width:100% !important;
            min-width:0 !important;
            height:32px;
            padding:4px 8px !important;
            border:1px solid #cfd7df;
            border-radius:4px;
            font-size:12px;
          }
          .rp-save-bar {
            position:sticky;
            bottom:0;
            background:rgba(255,255,255,0.96);
            padding:8px 0;
            margin-top:8px;
            border-top:1px solid #e2e8ee;
            z-index:20;
          }
          .rp-save-bar input[type='submit'] {
            width:100% !important;
            padding:9px 14px;
            font-size:14px;
            font-weight:600;
          }
        }
      </style>
      <div class='col-xs-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Input Nilai Raport Siswa Kelas $d[nama_kelas]</b></h3>
                </div>
            
        <div class='panel-body'>
         <div class='rp-toolbar'>
           <button class='btn btn-success' onclick='exportTableToExcel()'><i class='fa fa-file-excel-o'></i> Export ke Excel</button>
           <button type='button' class='btn btn-info' id='btn-generate-deskripsi' style='display:none;'><i class='fa fa-magic'></i> Generate Deskripsi Otomatis</button>
           $btn_catatan_wali
         </div>
         <div class='table-responsive' style='-webkit-overflow-scrolling:touch;'>
              <table id='nilaiRaport' class='table table-bordered table-striped'>
                                <tr class='rp-head-row'>
                                  <th style='border:1px solid #e3e3e3' width='30px' rowspan='2'>No</th>
                                  <th style='border:1px solid #e3e3e3' width='170px' rowspan='2'>Nama Lengkap</th>
                                  <th style='border:1px solid #e3e3e3' colspan='3'><center>Penilaian</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Rapor</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Tertinggi</center></th>
                                  <th style='border:1px solid #e3e3e3' rowspan='2'><center>Deskripsi</center></th>
                                  <th style='border:1px solid #e3e3e3; width:55px' rowspan='2'><center>Nilai Terendah</center></th>
                                  <th style='border:1px solid #e3e3e3' rowspan='2'><center>Deskripsi</center></th>
                                </tr>
                                <tr class='rp-head-row'>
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
                              $autoDeskData = function_exists('generate_deskripsi_raport_map') ? generate_deskripsi_raport_map($_GET['jdwl'], $_GET['id'], $srlMap) : array('items' => array(), 'sumber' => 'kosong', 'jumlah_tp' => 0);
                              $autoDeskMap = isset($autoDeskData['items']) ? $autoDeskData['items'] : array();
                              $autoDeskJsRows = array();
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
                              
                                  // --- Ambil nilai rapor sebelumnya (abaikan \r/\n sisa import) ---
                                  $nisn_clean_esc = mysql_real_escape_string($nisn);
                                  $nilaiResult = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_pengetahuan 
                                                                                WHERE kodejdwl='" . $_GET['jdwl'] . "' 
                                                                                  AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='" . $nisn_clean_esc . "' LIMIT 1"));

                                  $autoHi = isset($autoDeskMap[$nisn]['deskripsi_tertinggi']) ? $autoDeskMap[$nisn]['deskripsi_tertinggi'] : '';
                                  $autoLo = isset($autoDeskMap[$nisn]['deskripsi_terendah']) ? $autoDeskMap[$nisn]['deskripsi_terendah'] : '';
                                  if ($autoHi !== '' || $autoLo !== '') {
                                    $autoDeskJsRows[$no] = array('hi' => $autoHi, 'lo' => $autoLo);
                                  }

                                  $valDeskHiRaw = (!empty($nilaiResult['deskripsi_tertinggi']))
                                    ? $nilaiResult['deskripsi_tertinggi']
                                    : ($autoHi !== '' ? $autoHi : (isset($nilaiSAS['deskripsi']) ? $nilaiSAS['deskripsi'] : ''));
                                  $valDeskLoRaw = (!empty($nilaiResult['deskripsi_terendah']))
                                    ? $nilaiResult['deskripsi_terendah']
                                    : ($autoLo !== '' ? $autoLo : (isset($nilaiSAS['deskripsi_terendah']) ? $nilaiSAS['deskripsi_terendah'] : ''));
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
                                  echo "<tr class='rp-student-row'>
                                          <td class='rp-no'>$no</td>
                                          <td class='rp-nama' data-no='$no' style='font-size:12px' id='" . $r['nisn'] . "'>" . $r['nama'] . "</td>
                              
                                          <input type='hidden' name='nisn$no' value='" . $nisn . "'>
                                          <input type='hidden' name='id$no' value='" . (isset($nilaiResult['id_nilai_pengetahuan']) ? $nilaiResult['id_nilai_pengetahuan'] : 0) . "'>
                                          <input type='hidden' name='status' value='$name'>
                              
                                          <td class='rp-score' data-label='UH' align=center>
                                            <input type='number' value='$valUH' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='nilai_uh$no' value='" . (int)round($valUH) . "'>
                                          </td>
                              
                                          <td class='rp-score' data-label='STS' align=center>
                                            <input type='number' value='$valSTS' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='sts$no' value='" . (int)round($valSTS) . "'>
                                          </td>
                                          
                                          <td class='rp-score' data-label='SAS' align=center>
                                            <input type='number' value='$valSAS' style='width:35px; text-align:center;' disabled>
                                            <input type='hidden' name='sas$no' value='" . (int)round($valSAS) . "'>
                                          </td>
                              
                                          <td class='rp-score' data-label='Rapor' align=center>
                                            <input type='number' value='$nilaiAkhirBulat' style='width:35px; text-align:center; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_akhir$no' value='$nilaiAkhirBulat'>
                                          </td>
                              
                                          <td class='rp-score rp-hi-score' data-label='Tertinggi' align=center>
                                            <input type='number' value='$valMax' style='width:35px; text-align:center; background:#e3e3e3; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_tertinggi$no' value='$valMax'>
                                          </td>
                              
                                          <td class='rp-desk rp-hi-desk' data-label='Deskripsi Tertinggi' align=center>
                                            <input type='text' name='deskripsi_tertinggi$no' value='" . htmlspecialchars($valDeskHi, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'>
                                          </td>
                              
                                          <td class='rp-score rp-lo-score' data-label='Terendah' align=center>
                                            <input type='number' value='$valMin' style='width:35px; text-align:center; background:#e3e3e3; border:1px solid #e3e3e3;' disabled>
                                            <input type='hidden' name='nilai_terendah$no' value='$valMin'>
                                          </td>
                              
                                          <td class='rp-desk rp-lo-desk' data-label='Deskripsi Terendah' align=center>
                                            <input type='text' name='deskripsi_terendah$no' value='" . htmlspecialchars($valDeskLo, ENT_QUOTES, 'ISO-8859-1') . "' style='width:100%; padding:0px'>
                                          </td>
                                        </tr>";
                              
                                  $no++;
                              }
                              
                              // --- Tutup form ---
                              echo "  </tbody>
                                      </table>
                                      </div>";
                              if ($ada_perubahan_belum_simpan && $no > 1) {
                                echo "<div class='alert alert-warning' style='margin:10px 0; padding:8px 12px;'><i class='fa fa-exclamation-triangle'></i> <b>Perhatian:</b> Terdapat nilai/deskripsi raport yang belum disimpan. Silakan klik tombol <b>Simpan</b> terlebih dahulu sebelum meninggalkan halaman ini.</div>";
                              }
                              echo "  <div class='rp-save-bar' style='margin-top:8px;'><input type='submit' value='Simpan' name='simpan-pengetahuan' class='btn btn-sm btn-primary' style='min-width:95px;'></div>
                                    </form>
                                  </div>
                                </div>
                              </div>";
                              if ($ada_perubahan_belum_simpan && $no > 1) {
                                echo "<script>window.__forceUnsavedChanges = true;</script>";
                              }
                              echo "<script>
                              (function(){
                                var autoMap = " . json_encode($autoDeskJsRows) . ";
                                var sumber = " . json_encode($autoDeskData['sumber']) . ";
                                var btn = document.getElementById('btn-generate-deskripsi');
                                if (!btn) return;
                                btn.addEventListener('click', function(){
                                  var keys = Object.keys(autoMap);
                                  if (keys.length === 0) {
                                    if (typeof Swal !== 'undefined') {
                                      Swal.fire('Belum Ada Data Rencana', 'Isi Kerangka Pembelajaran atau Agenda Mengajar terlebih dahulu agar deskripsi otomatis dapat dibuat.', 'warning');
                                    } else {
                                      alert('Isi Kerangka Pembelajaran atau Agenda Mengajar terlebih dahulu.');
                                    }
                                    return;
                                  }
                                  function applyAll(){
                                    var filled = 0;
                                    keys.forEach(function(no){
                                      var hiEl = document.querySelector('input[name=\"deskripsi_tertinggi' + no + '\"]');
                                      var loEl = document.querySelector('input[name=\"deskripsi_terendah' + no + '\"]');
                                      if (hiEl && autoMap[no].hi) { hiEl.value = autoMap[no].hi; hiEl.dispatchEvent(new Event('input', {bubbles:true})); }
                                      if (loEl && autoMap[no].lo) { loEl.value = autoMap[no].lo; loEl.dispatchEvent(new Event('input', {bubbles:true})); }
                                      filled++;
                                    });
                                    var info = sumber === 'kerangka_agenda' ? 'Kerangka Pembelajaran + Agenda Mengajar + Nilai Siswa + Predikat Nilai' : (sumber === 'agenda' ? 'Agenda Mengajar + Nilai Siswa + Predikat Nilai' : 'Kerangka Pembelajaran + Nilai Siswa + Predikat Nilai');
                                    if (typeof Swal !== 'undefined') {
                                      Swal.fire('Berhasil Di-generate!', filled + ' siswa diperbarui otomatis berdasarkan ' + info + '. Silakan cek lalu klik tombol Simpan.', 'success');
                                    } else {
                                      alert(filled + ' deskripsi siswa berhasil dibuat otomatis. Jangan lupa klik Simpan.');
                                    }
                                  }
                                  if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                      icon: 'question',
                                      title: 'Generate Deskripsi Otomatis?',
                                      text: 'Deskripsi semua siswa pada tabel akan diisi ulang sesuai Rencana Pembelajaran, Agenda Mengajar, Nilai masing-masing siswa, dan Predikat Nilai. Lanjutkan?',
                                      showCancelButton: true,
                                      confirmButtonText: 'Ya, Generate',
                                      cancelButtonText: 'Batal'
                                    }).then(function(r){ if (r.isConfirmed) applyAll(); });
                                  } else if (confirm('Generate ulang deskripsi otomatis untuk semua siswa?')) {
                                    applyAll();
                                  }
                                });
                              })();
                              </script>";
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