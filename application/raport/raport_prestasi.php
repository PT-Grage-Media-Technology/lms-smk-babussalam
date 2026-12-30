
<?php 
if ($_GET['act']==''){ 
    if (isset($_POST['simpan'])){
            if ($_POST['status']=='Update'){
              mysql_query("UPDATE rb_nilai_prestasi SET jenis_kegiatan='$_POST[a]', keterangan='$_POST[b]' where id_nilai_prestasi='$_POST[id]'");
            }else{
              mysql_query("INSERT INTO rb_nilai_prestasi VALUES(NULL,'$_GET[tahun]','$_POST[nisn]','$_GET[kelas]','$_POST[a]','$_POST[b]','$_SESSION[id]','".date('Y-m-d H:i:s')."')");
            }
        echo "<script>document.location='index.php?view=prestasi&tahun=$_GET[tahun]&kelas=$_GET[kelas]#$_POST[nisn]';</script>";
    }

    if (isset($_GET['delete'])){
        mysql_query("DELETE FROM rb_nilai_prestasi where id_nilai_prestasi='$_GET[delete]'");
        echo "<script>document.location='index.php?view=prestasi&tahun=$_GET[tahun]&kelas=$_GET[kelas]#$_POST[nisn]';</script>";
    }
?> 
            <style>
              .pr-filter-form {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                align-items: center;
                margin-top: 6px;
              }
              .pr-filter-form select {
                padding: 4px 6px;
                border: 1px solid #d2d6de;
                border-radius: 4px;
                height: 30px;
              }
              @media (max-width: 767px) {
                .pr-header {
                  display: flex;
                  flex-direction: column;
                  align-items: stretch;
                  gap: 8px;
                }
                .pr-filter-form {
                  float: none !important;
                  margin-right: 0 !important;
                  flex-direction: column;
                  align-items: stretch;
                }
                .pr-filter-form select,
                .pr-filter-form .btn {
                  width: 100%;
                  margin-top: 0 !important;
                  height: 34px;
                }
                .pr-table {
                  border: 0 !important;
                  background: transparent !important;
                  margin-bottom: 0;
                }
                .pr-table thead {
                  display: none;
                }
                .pr-table tbody {
                  display: block;
                  width: 100%;
                }
                .pr-table tr.pr-student-row {
                  display: block;
                  background: #fff !important;
                  border: 1px solid #dce4ec;
                  border-radius: 8px;
                  padding: 10px 12px;
                  margin-bottom: 10px;
                  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
                }
                .pr-table tr.pr-student-row > td {
                  display: block;
                  border: 0 !important;
                  padding: 3px 0 !important;
                  text-align: left !important;
                  width: 100% !important;
                  background: transparent !important;
                }
                .pr-table tr.pr-student-row > td.pr-no,
                .pr-table tr.pr-student-row > td.pr-nisn {
                  display: none;
                }
                .pr-table tr.pr-student-row > td.pr-nama {
                  font-size: 13.5px !important;
                  font-weight: 700;
                  color: #222d32;
                  padding-bottom: 6px !important;
                  margin-bottom: 4px;
                  border-bottom: 1px dashed #e2e8ee !important;
                }
                .pr-table tr.pr-student-row > td.pr-nama::before {
                  content: "#" attr(data-no) "  ";
                  color: #3c8dbc;
                }
                .pr-table tr.pr-student-row > td.pr-nama::after {
                  content: "NISN: " attr(data-nisn);
                  display: block;
                  font-size: 11px;
                  font-weight: 400;
                  color: #777;
                  margin-top: 2px;
                }
                .pr-table tr.pr-student-row > td.pr-field::before {
                  content: attr(data-label);
                  display: block;
                  font-size: 10.5px;
                  font-weight: 600;
                  color: #6b7b86;
                  text-transform: uppercase;
                  margin-bottom: 3px;
                }
                .pr-table tr.pr-student-row > td.pr-field input.form-control {
                  height: 34px;
                  font-size: 13px;
                }
                .pr-table tr.pr-student-row > td.pr-action {
                  margin-top: 6px;
                }
                .pr-table tr.pr-student-row > td.pr-action .btn {
                  width: 100% !important;
                  padding: 7px 10px;
                  font-size: 13px;
                  font-weight: 600;
                }
                .pr-table tr.pr-item-row {
                  display: block;
                  background: #f2f8fc !important;
                  border: 1px solid #d4e6f2;
                  border-radius: 6px;
                  padding: 8px 10px;
                  margin: -6px 0 10px 0;
                }
                .pr-table tr.pr-item-row > td {
                  display: block;
                  border: 0 !important;
                  padding: 2px 0 !important;
                  text-align: left !important;
                  width: 100% !important;
                  background: transparent !important;
                }
                .pr-table tr.pr-item-row > td.pr-empty {
                  display: none;
                }
                .pr-table tr.pr-item-row > td[data-label]::before {
                  content: attr(data-label) ": ";
                  font-weight: 600;
                  color: #4a6b82;
                  font-size: 11.5px;
                }
                .pr-table tr.pr-item-row > td.pr-item-action {
                  margin-top: 4px;
                  display: flex;
                  gap: 6px;
                }
                .pr-table tr.pr-item-row > td.pr-item-action .btn {
                  flex: 1;
                  padding: 5px 8px;
                }
              }
            </style>
            <div class="col-xs-12">  
              <div class="box">
                <div class="box-header pr-header">
                  <h3 class="box-title">Input Prestasi Siswa</h3>
                  <form class='pull-right pr-filter-form' action='' method='GET'>
                    <input type="hidden" name='view' value='prestasi'>
                    <select name='tahun'>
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
                    <select name='kelas'>
                        <?php 
                            echo "<option value=''>- Filter Kelas -</option>";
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
                    <input type="submit" class='btn btn-info btn-sm' value='Lihat'>
                  </form>
                </div><!-- /.box-header -->
                <div class="box-body table-responsive">
                <?php 
                  echo "<table id='example' class='table table-bordered table-striped pr-table'>
                    <thead>
                      <tr><th rowspan='2'>No</th>
                        <th>NISN</th>
                        <th width='170px'>Nama Siswa</th>
                        <th width='270px'><center>Jenis Kegiatan</center></th>
                        <th><center>Keterangan</center></th>
                        <th><center>Action</center></th>
                      </tr>
                    </thead>
                    <tbody>";

                  if ($_GET['kelas'] != '' AND $_GET['tahun'] != ''){
                    $tampil = mysql_query("SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                              LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                                LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan
                                                
                                                  where a.kode_kelas='$_GET[kelas]' AND status_siswa='Aktif' ORDER BY a.id_siswa"  
                                                );
                  }
                    $no = 1;
                    while($r=mysql_fetch_array($tampil)){
                      if (isset($_GET['edit'])){
                          $e = mysql_fetch_array(mysql_query("SELECT * FROM rb_nilai_prestasi where id_nilai_prestasi='$_GET[edit]'"));
                          $name = 'Update';
                      }else{
                          $name = 'Simpan';
                      }

                  if ($_GET['nisn']==$r['nisn']){   
                    echo "<form action='index.php?view=prestasi&tahun=$_GET[tahun]&kelas=$_GET[kelas]' method='POST'>
                            <tr class='pr-student-row'><td class='pr-no'>$no</td>
                              <td class='pr-nisn'>$r[nisn]</td>
                              <td class='pr-nama' data-no='$no' data-nisn='$r[nisn]' style='font-size:12px' id='$r[nisn]'>$r[nama]</td>
                              <input type='hidden' name='nisn' value='$r[nisn]'>
                              <input type='hidden' name='id' value='$e[id_nilai_prestasi]'>
                              <input type='hidden' name='status' value='$name'>
                              <td class='pr-field' data-label='Jenis Kegiatan'><input type='text' name='a' class='form-control' style='width:100%; color:blue' placeholder='Tuliskan Kegiatan...' value='$e[jenis_kegiatan]'></td>
                              <td class='pr-field' data-label='Keterangan'><input type='text' name='b' class='form-control' style='width:100%; color:blue' placeholder='Tuliskan Keterangan...' value='$e[keterangan]'></td>
                              <td class='pr-action' align=center><input type='submit' name='simpan' class='btn btn-xs btn-primary' style='width:65px' value='$name'></td>
                            </tr>
                          </form>";
                  }else{
                    echo "<form action='index.php?view=prestasi&tahun=$_GET[tahun]&kelas=$_GET[kelas]' method='POST'>
                            <tr class='pr-student-row'><td class='pr-no'>$no</td>
                              <td class='pr-nisn'>$r[nisn]</td>
                              <td class='pr-nama' data-no='$no' data-nisn='$r[nisn]' style='font-size:12px' id='$r[nisn]'>$r[nama]</td>
                              <input type='hidden' name='nisn' value='$r[nisn]'>
                              <input type='hidden' name='nisn' value='$r[nisn]'>
                              <td class='pr-field' data-label='Jenis Kegiatan'><input type='text' name='a' class='form-control' style='width:100%; color:blue' placeholder='Tuliskan Kegiatan...'></td>
                              <td class='pr-field' data-label='Keterangan'><input type='text' name='b' class='form-control' style='width:100%; color:blue' placeholder='Tuliskan Keterangan...'></td>
                              <td class='pr-action' align=center><input type='submit' name='simpan' class='btn btn-xs btn-primary' style='width:65px' value='$name'></td>
                            </tr>
                          </form>";
                  }

                            $pe = mysql_query("SELECT * FROM rb_nilai_prestasi where id_tahun_akademik='$_GET[tahun]' AND nisn='$r[nisn]' AND kode_kelas='$_GET[kelas]'");
                            while ($n = mysql_fetch_array($pe)){
                                echo "<tr class='pr-item-row'>
                                        <td class='pr-empty'></td>
                                        <td class='pr-empty'></td>
                                        <td class='pr-empty'></td>
                                        <td data-label='Kegiatan'>$n[jenis_kegiatan]</td>
                                        <td data-label='Keterangan'>$n[keterangan]</td>
                                        <td class='pr-item-action' width='90px' align=center><a href='index.php?view=prestasi&tahun=".$_GET['tahun']."&kelas=".$_GET['kelas']."&edit=".$n['id_nilai_prestasi']."&nisn=".$r['nisn']."#$r[nisn]' class='btn btn-xs btn-success'><span class='glyphicon glyphicon-edit'></span></a>
                                                        <a href='index.php?view=prestasi&tahun=".$_GET['tahun']."&kelas=".$_GET['kelas']."&delete=".$n['id_nilai_prestasi']."&nisn=".$r['nisn']."' class='btn btn-xs btn-danger' onclick=\"return confirm('Apa anda yakin untuk hapus Data ini?')\"><span class='glyphicon glyphicon-remove'></span></a></td>
                                      </tr>";
                            }
                      $no++;
                      }
                  ?>
                    </tbody>
                  </table>
                </div><!-- /.box-body -->
                <?php 
                    if ($_GET['kelas'] == '' AND $_GET['tahun'] == ''){
                        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
                    }
                ?>
              </div><!-- /.box -->
              
            </div>
<?php }  ?>