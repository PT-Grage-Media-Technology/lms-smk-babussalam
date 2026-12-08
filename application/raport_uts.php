<?php 
session_start();
$_SESSION['akses_agenda'] = true;
if ($_GET[act]==''){
// cek_session_admin();
cek_session_guru();

?>
            <div class="col-xs-12">  
              <div class="box">
                <div class="box-header">
                  <h3 class="box-title"><?php if (isset($_GET[kelas]) AND isset($_GET[tahun])){ echo "Jadwal Pelajaran"; }else{ echo "Jadwal Pelajaran Pada Tahun ".date('Y'); } ?></h3>
                  <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name='view' value='raportuts'>
                    <select name='tahun' style='padding:4px'>
                        <?php 
                            echo "<option value=''>- Pilih Tahun Akademik -</option>";
                            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
                            while ($k = mysql_fetch_array($tahun)){
                              if ($_GET[tahun]==$k[id_tahun_akademik]){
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
                              if ($_GET[kelas]==$k[kode_kelas]){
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
                        if (isset($_GET[tahun]) AND isset($_GET[tahun])){ 
                          if($_SESSION[level]!='kepala'){ 
                            echo "<th>Action</th>";
                          }
                        }  
                        ?>
                      </tr>
                    </thead>
                    <tbody>
                  <?php
                    if (isset($_GET[kelas]) AND isset($_GET[tahun])){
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
                              if (isset($_GET[tahun]) AND isset($_GET[kelas])){
                                if($_SESSION[level]!='kepala'){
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
                    if ($_GET[kelas] == '' AND $_GET[tahun] == ''){
                        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
                    }
                ?>
                </div>
            </div>                               
<?php
}elseif($_GET[act]=='detailguru'){
cek_session_guru();
    include "raport/raport_uts_halaman_guru.php";

}elseif($_GET[act]=='listsiswa'){
cek_session_guru();
    if (isset($_POST['simpan'])){
        $jumls = mysql_num_rows(mysql_query("SELECT * FROM rb_siswa where kode_kelas='$_GET[kode_kelas]' AND status_siswa='Aktif' "));
        for ($ia=1; $ia<=$jumls; $ia++){
         $a = isset($_POST['a' . $ia]) && $_POST['a' . $ia] !== '' ? $_POST['a' . $ia] : 0;
          $b  = $_POST['b'.$ia];
          $nisn = $_POST['nisn'.$ia];
          if ($a != '' OR $b != ''){
            $cek = mysql_num_rows(mysql_query("SELECT * FROM rb_nilai_uts where kodejdwl='$_POST[jdwl]' AND nisn='$nisn'"));
            if ($cek >= '1'){
              mysql_query("UPDATE rb_nilai_uts SET angka_pengetahuan='$a', deskripsi='$b' where kodejdwl='$_POST[jdwl]' AND nisn='$nisn'");
            }else{
              // var_dump($POST['simpan']);
              // echo "INSERT INTO rb_nilai_uts VALUES(NULL,'$_POST[jdwl]','$nisn','$a','$b','','','".date('Y-m-d H:i:s')."')";
              $result = mysql_query("INSERT INTO rb_nilai_uts VALUES (NULL,'$_POST[jdwl]','$nisn','$a','$b','".date('Y-m-d H:i:s')."')");
              if (!$result) {
                  echo "<script>alert('Data gagal tersimpan, silakan coba lagi.');</script>";
                  die('MySQL Error: ' . mysql_error());
              }
              // exit;

            }
          }
        }
        echo "<script>document.location='index.php?view=raportuts&act=listsiswa&jdwl=$_GET[jdwl]&kd=$_GET[kd]&kode_kelas=$_GET[kode_kelas]&tahun=$_GET[tahun]';</script>";
    }

    $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[kode_kelas]'"));
    $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='$_GET[kd]'"));
    echo "<div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Input Nilai STS Siswa</b></h3>
          <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='POST'>
            <input type='hidden' name='id' value='$_GET[kode_kelas]'>
            <input type='hidden' name='jdwl' value='$_GET[jdwl]'>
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
        <a href='https://lms.smki-diponegoro.com/sts/export_sts.php?kodejdwl=$_GET[jdwl]&kode_kelas=$_GET[kode_kelas]&kelas=$d[nama_kelas]' class='btn btn-success'>Export Data</a>
            <div class='table-responsive'>
              <table class='table table-bordered table-striped'>
                <tr>
                  <th style='border:1px solid #e3e3e3' width='30px' rowspan='2'>No</th>
                  <th style='border:1px solid #e3e3e3' width='90px' rowspan='2'>NISN</th>
                  <th style='border:1px solid #e3e3e3' width='190px' rowspan='2'>Nama Lengkap</th>
                  <th style='border:1px solid #e3e3e3' colspan='2'><center>Nilai Akhir</center></th>
                  <th style='border:1px solid #e3e3e3' colspan='2'><center>Deskripsi</center></th>
                </tr>
            
                <tbody>";
                $no = 1;
                $tampil = mysql_query("SELECT * FROM rb_siswa where kode_kelas='$_GET[kode_kelas]' AND status_siswa='Aktif' ORDER BY id_siswa");
                $cekQuiz = mysql_fetch_array(mysql_query(
                  "SELECT * FROM rb_quiz_ujian WHERE kodejdwl='$_GET[jdwl]' AND id_kategori_quiz_ujian=3"
                ));
                while($r=mysql_fetch_array($tampil)){
                  $n = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_uts where nisn='$r[nisn]' AND kodejdwl='$_GET[jdwl]'"));
                  $cekpredikat = mysql_num_rows(mysql_query("SELECT * FROM rb_predikat where kode_kelas='$_GET[kode_kelas]'"));
                  if ($cekpredikat >= 1){
                    $grade1 = mysql_fetch_array(mysql_query("SELECT * FROM `rb_predikat` where ($n[angka_pengetahuan] >=nilai_a) AND ($n[angka_pengetahuan] <= nilai_b) AND kode_kelas='$_GET[kode_kelas]'"));
                    $grade2 = mysql_fetch_array(mysql_query("SELECT * FROM `rb_predikat` where ($n[angka_keterampilan] >=nilai_a) AND ($n[angka_keterampilan] <= nilai_b) AND kode_kelas='$_GET[kode_kelas]'"));
                  }else{
                    $grade1 = mysql_fetch_array(mysql_query("SELECT * FROM `rb_predikat` where ($n[angka_pengetahuan] >=nilai_a) AND ($n[angka_pengetahuan] <= nilai_b) AND kode_kelas='0'"));
                    $grade2 = mysql_fetch_array(mysql_query("SELECT * FROM `rb_predikat` where ($n[angka_keterampilan] >=nilai_a) AND ($n[angka_keterampilan] <= nilai_b) AND kode_kelas='0'"));
                  }
                    echo "<tr>
                          <td>$no</td>
                          <td>$r[nisn]</td>
                          <td>$r[nama]</td>
                          <input type='hidden' name='nisn".$no."' value='$r[nisn]'>
                          <td align=center colspan='2'>
                          ";

                          // $cekSTS = mysql_query("SELECT * FROM rb_nilai_sts")
                     
                          $nilaiQuiz = mysql_fetch_array(mysql_query(
                            "SELECT * FROM rb_nilai_quiz where kodejdwl = '$_GET[jdwl]' AND nisn = '$r[nisn]' AND kategori_quiz = 3 AND id_quiz=$cekQuiz[id_quiz_ujian]"
                          ));  
                          
                          if($cekQuiz && $nilaiQuiz ){
                          echo"<input type='number' name='a".$no."' value='$nilaiQuiz[nilai]' style='width:90px; text-align:center; padding:0px' placeholder='-' colspan='2'>";

                          }else{

                            echo"<input type='number' name='a".$no."' value='$n[angka_pengetahuan]' style='width:90px; text-align:center; padding:0px' placeholder='-' colspan='2'>";
                          }
                          echo"</td>";

                          if($cekQuiz && $nilaiQuiz){
                            echo"<td align=center colspan='3'><textarea type='text' name='b".$no."' value='' style='width:350px; text-align:center; padding:20px' placeholder='-' colspan='2'></textarea></td>";

                          }else{
                             echo"<td align=center colspan='3'><textarea type='text' name='b".$no."' value='$n[deskripsi]' style='width:350px; text-align:center; padding:20px' placeholder='-' colspan='2'>$n[deskripsi]</textarea></td>";

                           }
                        echo"</tr>";
                        // var_dump($cekQuiz);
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

}elseif($_GET[act]=='detailsiswa'){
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
    <form action="https://lms.smki-diponegoro.com/sts/import_sts.php?kodejdwl=<?= $_GET['jdwl'] ?>&kode_kelas=<?= $_GET['kode_kelas'] ?>" method="POST" enctype="multipart/form-data">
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
        <a href='https://lms.smki-diponegoro.com/sts/format_import_sts.php?kodejdwl=<?= $_GET['jdwl'] ?>&kode_kelas=<?= $_GET['kode_kelas'] ?>&kelas=<?= $d['nama_kelas'] ?>' class='btn btn-success'>Unduh Format</a>

          <button type="submit" class="btn btn-primary">Import</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        </div>
      </div>
    </form>
  </div>
</div>
