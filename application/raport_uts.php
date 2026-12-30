<?php 
session_start();
$_SESSION['akses_agenda'] = true;
if ($_GET['act']==''){
// cek_session_admin();
cek_session_guru();

?>
            <div class="col-xs-12">  
              <div class="box">
                <div class="box-header">
                  <h3 class="box-title"><?php if (isset($_GET['kelas']) AND isset($_GET['tahun'])){ echo "Jadwal Pelajaran"; }else{ echo "Jadwal Pelajaran Pada Tahun ".date('Y'); } ?></h3>
                  <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name='view' value='raportuts'>
                    <select name='tahun' style='padding:4px'>
                        <?php 
                            echo "<option value=''>- Pilih Tahun Akademik -</option>";
                            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
                            while ($k = mysql_fetch_array($tahun)){
                              if ($_GET['tahun']==$k['id_tahun_akademik']){
                                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
                              }else{
                                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
                              }
                            }
                        ?>
                    </select>
                    <select name='kelas' style='padding:4px'>
                        <?php 
                            echo "<option value=''>- Pilih Kelas -</option>";
                            $kelas = mysql_query("SELECT * FROM rb_kelas");
                            while ($k = mysql_fetch_array($kelas)){
                              if ($_GET['kelas']==$k['kode_kelas']){
                                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
                              }else{
                                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                              }
                            }
                        ?>
                    </select>
                    <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
                  </form>

                </div><!-- /.box-header -->
                <div class="box-body">
                  <div class="table-responsive">
                  <table id="example" class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th style='width:20px'>No</th>
                        <th>Jadwal Pelajaran</th>
                        <th>Kelas</th>
                        <th>Guru</th>
                        <th>Hari</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Ruangan</th>
                        <th>Aktif</th>
                        <?php
                        if (isset($_GET['tahun']) AND isset($_GET['tahun'])){ 
                          if($_SESSION['level']!='kepala'){ 
                            echo "<th>Action</th>";
                          }
                        }  
                        ?>
                      </tr>
                    </thead>
                    <tbody>
                  <?php
                    if (isset($_GET['kelas']) AND isset($_GET['tahun'])){
                      $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                  where a.kode_kelas='$_GET[kelas]' 
                                                    AND a.id_tahun_akademik='$_GET[tahun]' 
                                                      AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' ORDER BY a.hari DESC");
                    
                    }
                    $no = 1;
                    while($r=mysql_fetch_array($tampil)){
                    echo "<tr><td>$no</td>
                              <td>$r[namamatapelajaran]</td>
                              <td>$r[nama_kelas]</td>
                              <td>$r[nama_guru]</td>
                              <td>$r[hari]</td>
                              <td>$r[jam_mulai]</td>
                              <td>$r[jam_selesai]</td>
                              <td>$r[nama_ruangan]</td>
                              <td>$r[aktif]</td>";
                              if (isset($_GET['tahun']) AND isset($_GET['kelas'])){
                                if($_SESSION['level']!='kepala'){
                                  echo "<td style='width:70px !important'><center>
                                          <a class='btn btn-success btn-xs' title='Lihat Siswa' href='index.php?view=raportuts&act=listsiswa&jdwl=$r[kodejdwl]&kd=$r[kode_pelajaran]&id=$r[kode_kelas]&tahun=$_GET[tahun]'><span class='glyphicon glyphicon-th-list'></span> Input Nilai</a>
                                        </center></td>";
                                }
                              }
                            echo "</tr>";
                      $no++;
                      }
                  ?>
                    </tbody>
                  </table>
                  </div>
                </div><!-- /.box-body -->
                <?php 
                    if ($_GET['kelas'] == '' AND $_GET['tahun'] == ''){
                        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
                    }
                ?>
                </div>
            </div>                               
<?php
}elseif($_GET['act']=='detailguru'){
cek_session_guru();
    include "raport/raport_uts_halaman_guru.php";

}elseif($_GET['act']=='listsiswa'){
cek_session_guru();
    $jdwl_get = isset($_GET['jdwl']) ? mysql_real_escape_string($_GET['jdwl']) : '';
    $kd_get = isset($_GET['kd']) ? mysql_real_escape_string($_GET['kd']) : '';
    $kode_kelas_raw = isset($_GET['kode_kelas']) && $_GET['kode_kelas'] !== '' ? $_GET['kode_kelas'] : (isset($_GET['id']) ? $_GET['id'] : '');
    $kode_kelas_get = mysql_real_escape_string($kode_kelas_raw);
    $tahun_get = isset($_GET['tahun']) ? $_GET['tahun'] : '';

    if (isset($_POST['simpan'])){
        $jdwl_post = isset($_POST['jdwl']) && $_POST['jdwl'] !== '' ? mysql_real_escape_string($_POST['jdwl']) : $jdwl_get;
        $q_cnt = mysql_fetch_row(mysql_query("SELECT COUNT(*) FROM rb_siswa WHERE kode_kelas='$kode_kelas_get' AND status_siswa='Aktif'"));
        $jumls = $q_cnt ? (int)$q_cnt[0] : 0;

        // 1 Query: Ambil semua nilai STS yang sudah ada untuk jadwal ini
        $existing_uts = array();
        $q_exist = mysql_query("SELECT id_nilai_uts, nisn, angka_pengetahuan, deskripsi FROM rb_nilai_uts WHERE kodejdwl='$jdwl_post'");
        if ($q_exist) {
            while ($ex = mysql_fetch_assoc($q_exist)) {
                $existing_uts[$ex['nisn']][] = $ex;
            }
        }

        $now = date('Y-m-d H:i:s');
        $to_insert = array();
        $update_ids = array();
        $case_angka = array();
        $case_desk  = array();

        for ($ia = 1; $ia <= $jumls; $ia++){
            if (!isset($_POST['nisn' . $ia])) continue;
            $nisn_raw = trim((string)$_POST['nisn' . $ia]);
            if ($nisn_raw === '') continue;

            $a_raw = (isset($_POST['a' . $ia]) && $_POST['a' . $ia] !== '') ? $_POST['a' . $ia] : 0;
            $a_num = is_numeric($a_raw) ? (float)$a_raw : 0;
            // $b_raw = isset($_POST['b' . $ia]) ? (string)$_POST['b' . $ia] : '';

            if ($a_raw !== ''){
                $nisn_esc = mysql_real_escape_string($nisn_raw);
                // $b_esc    = mysql_real_escape_string($b_raw);

                if (isset($existing_uts[$nisn_raw])) {
                    // Hanya update jika nilai benar-benar berubah (kolom deskripsi dinonaktifkan sementara)
                    foreach ($existing_uts[$nisn_raw] as $ex_row) {
                        if ((float)$ex_row['angka_pengetahuan'] != $a_num) {
                            $id_uts = (int)$ex_row['id_nilai_uts'];
                            $update_ids[] = $id_uts;
                            $case_angka[] = "WHEN $id_uts THEN '$a_num'";
                            // $case_desk[]  = "WHEN $id_uts THEN '$b_esc'";
                        }
                    }
                } else {
                    // $to_insert[] = "(NULL,'$jdwl_post','$nisn_esc','$a_num','$b_esc','$now')";
                    $to_insert[] = "(NULL,'$jdwl_post','$nisn_esc','$a_num','','$now')";
                }
            }
        }

        // Batch UPDATE (1 query menggunakan Primary Key)
        if (!empty($update_ids)) {
            $sql_upd = "UPDATE rb_nilai_uts SET "
                     . "angka_pengetahuan = CASE id_nilai_uts " . implode(' ', $case_angka) . " END "
                     // . ", deskripsi = CASE id_nilai_uts " . implode(' ', $case_desk) . " END "
                     . "WHERE id_nilai_uts IN (" . implode(',', $update_ids) . ")";
            $res_upd = mysql_query($sql_upd);
            if (!$res_upd) {
                echo "<script>alert('Data gagal diperbarui, silakan coba lagi.');</script>";
                die('MySQL Error: ' . mysql_error());
            }
        }

        // Batch INSERT (1 query multi-row)
        if (!empty($to_insert)) {
            $sql_ins = "INSERT INTO rb_nilai_uts (id_nilai_uts, kodejdwl, nisn, angka_pengetahuan, deskripsi, waktu_input_uts) VALUES " . implode(',', $to_insert);
            $result = mysql_query($sql_ins);
            if (!$result) {
                echo "<script>alert('Data gagal tersimpan, silakan coba lagi.');</script>";
                die('MySQL Error: ' . mysql_error());
            }
        }

        $redirect_url = "index.php?view=raportuts&act=listsiswa&jdwl=" . urlencode($_GET['jdwl'])
                      . "&kd=" . urlencode($_GET['kd'])
                      . "&kode_kelas=" . urlencode($kode_kelas_raw)
                      . "&tahun=" . urlencode($tahun_get);
        echo "<script>document.location='" . addslashes($redirect_url) . "';</script>";
        exit;
    }

    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$kode_kelas_get'"));
    $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$kd_get'"));
    echo "<div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Input Nilai STS Siswa</b></h3>
          <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='POST'>
            <input type='hidden' name='id' value='" . htmlspecialchars($kode_kelas_raw, ENT_QUOTES) . "'>
            <input type='hidden' name='jdwl' value='" . htmlspecialchars($_GET['jdwl'], ENT_QUOTES) . "'>
        </div>
        <div class='box-body'>

          <div class='col-md-12'>
            <table class='table table-condensed table-hover'>
              <tbody>
                <input type='hidden' name='id' value='$s[kodekelas]'>
                <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                <tr><th scope='row'>Mata Pelajaran</th>           <td>$m[namamatapelajaran]</td></tr>
              </tbody>
            </table>
          </div>

          <div class='col-md-12'>
            <button type='button' class='btn btn-success' data-toggle='modal' data-target='#importModal'>
            Import Excel
        </button>
        <a href='sts/export_sts.php?kodejdwl=$_GET[jdwl]&kode_kelas=$kode_kelas_raw&kelas=$d[nama_kelas]' class='btn btn-success'>Export Data</a>
            <div class='table-responsive'>
              <table class='table table-bordered table-striped'>
                <tr>
                  <th style='border:1px solid #e3e3e3' width='30px' rowspan='2'>No</th>
                  <th style='border:1px solid #e3e3e3' width='90px' rowspan='2'>NISN</th>
                  <th style='border:1px solid #e3e3e3' width='190px' rowspan='2'>Nama Lengkap</th>
                  <th style='border:1px solid #e3e3e3' colspan='2'><center>Nilai Akhir</center></th>
                  <!-- <th style='border:1px solid #e3e3e3' colspan='2'><center>Deskripsi</center></th> -->
                </tr>
            
                <tbody>";
                $no = 1;
                $tampil = mysql_query("SELECT * FROM rb_siswa where kode_kelas='$kode_kelas_get' AND status_siswa='Aktif' ORDER BY id_siswa");

                // Preload semua nilai STS untuk jadwal ini (1 query, bukan per siswa)
                $nilai_uts_map = array();
                $q_uts_all = mysql_query("SELECT nisn, angka_pengetahuan, deskripsi FROM rb_nilai_uts WHERE kodejdwl='$jdwl_get'");
                if ($q_uts_all) {
                  while ($u_row = mysql_fetch_assoc($q_uts_all)) {
                    $nilai_uts_map[$u_row['nisn']] = $u_row;
                  }
                }

                // Preload nilai quiz STS jika ada (1 query, bukan per siswa)
                $cekQuiz = mysql_fetch_array(mysql_query(
                  "SELECT * FROM rb_quiz_ujian WHERE kodejdwl='$jdwl_get' AND id_kategori_quiz_ujian=3 LIMIT 1"
                ));
                $nilai_quiz_map = array();
                if ($cekQuiz && !empty($cekQuiz['id_quiz_ujian'])) {
                  $id_quiz_esc = mysql_real_escape_string($cekQuiz['id_quiz_ujian']);
                  $q_quiz_all = mysql_query("SELECT nisn, nilai FROM rb_nilai_quiz WHERE kodejdwl='$jdwl_get' AND kategori_quiz=3 AND id_quiz='$id_quiz_esc'");
                  if ($q_quiz_all) {
                    while ($qz_row = mysql_fetch_assoc($q_quiz_all)) {
                      $nilai_quiz_map[$qz_row['nisn']] = $qz_row;
                    }
                  }
                }

                while($r=mysql_fetch_array($tampil)){
                  $n = isset($nilai_uts_map[$r['nisn']]) ? $nilai_uts_map[$r['nisn']] : array('angka_pengetahuan' => '', 'deskripsi' => '');
                  $nilaiQuiz = isset($nilai_quiz_map[$r['nisn']]) ? $nilai_quiz_map[$r['nisn']] : null;

                    echo "<tr>
                          <td>$no</td>
                          <td>$r[nisn]</td>
                          <td>$r[nama]</td>
                          <input type='hidden' name='nisn".$no."' value='$r[nisn]'>
                          <td align=center colspan='2'>
                          ";

                          if($cekQuiz && $nilaiQuiz){
                            $val_angka = htmlspecialchars($nilaiQuiz['nilai'], ENT_QUOTES);
                            echo "<input type='number' name='a".$no."' value='$val_angka' style='width:90px; text-align:center; padding:0px' placeholder='-'>";
                          }else{
                            $val_angka = htmlspecialchars($n['angka_pengetahuan'], ENT_QUOTES);
                            echo "<input type='number' name='a".$no."' value='$val_angka' style='width:90px; text-align:center; padding:0px' placeholder='-'>";
                          }
                          echo "</td>";

                          /*
                          if($cekQuiz && $nilaiQuiz){
                            echo "<td align=center colspan='3'><textarea type='text' name='b".$no."' style='width:350px; text-align:center; padding:20px' placeholder='-'></textarea></td>";
                          }else{
                            $val_desk = htmlspecialchars($n['deskripsi'], ENT_QUOTES);
                            echo "<td align=center colspan='3'><textarea type='text' name='b".$no."' style='width:350px; text-align:center; padding:20px' placeholder='-'>$val_desk</textarea></td>";
                          }
                          */
                        echo "</tr>";
                  $no++;
                  }

                echo "</tbody>
              </table>
            </div>
          </div>

          <div style='clear:both'></div>
          <div class='box-footer'>
            <button type='submit' name='simpan' class='btn btn-info'>Simpan</button>
          </div>
          </form>

      </div>";

}elseif($_GET['act']=='detailsiswa'){
cek_session_siswa();
    include "raport/raport_uts_halaman_siswa.php";
}
?>

<style>
  .table-responsive {
    overflow-x: auto; /* Hanya aktifkan scroll horizontal jika diperlukan */
}

@media (min-width: 768px) {
    .table-responsive {
        overflow-x: visible; /* Nonaktifkan scroll horizontal di desktop */
    }
}
</style>

<!-- <th style='border:1px solid #e3e3e3'><center>Angka</center></th>
                  <th style='border:1px solid #e3e3e3'><center>Predikat</center></th>
                  <th style='border:1px solid #e3e3e3'><center>Angka</center></th>
                  <th style='border:1px solid #e3e3e3'><center>Predikat</center></th> -->


                  <!-- <input type='hidden' name='nisn".$no."' value='$r[nisn]'>
                          <td align=center><input type='number' name='a".$no."' value='$n[angka_pengetahuan]' style='width:90px; text-align:center; padding:0px' placeholder='-'></td>
                          <td align=center><input type='text' value='$grade1[grade]' style='width:90px; text-align:center; padding:0px' placeholder='-' disabled></td>
                          <td align=center><input type='number' name='b".$no."' value='$n[angka_keterampilan]' style='width:90px; text-align:center; padding:0px' placeholder='-'></td>
                          <td align=center><input type='text' value='$grade2[grade]' style='width:90px; text-align:center; padding:0px' placeholder='-' disabled></td> -->


                          <!-- Modal -->
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form action="sts/import_sts.php?kodejdwl=<?= $_GET['jdwl'] ?>&kode_kelas=<?= $_GET['kode_kelas'] ?>" method="POST" enctype="multipart/form-data">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="importModalLabel">Import Data Excel</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Pilih File Excel (.xlsx)</label>
            <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls" required>
          </div>
        </div>
        <div class="modal-footer">
        <a href='sts/format_import_sts.php?kodejdwl=<?= $_GET['jdwl'] ?>&kode_kelas=<?= $_GET['kode_kelas'] ?>&kelas=<?= $d['nama_kelas'] ?>' class='btn btn-success'>Unduh Format</a>

          <button type="submit" class="btn btn-primary">Import</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        </div>
      </div>
    </form>
  </div>
</div>
