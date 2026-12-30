<?php
if ($_GET['act'] == '') {
?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Cetak Buku Induk</h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='bukuinduk'>
          <select name='angkatan' style='padding:4px'>
            <?php
            echo "<option value=''>- Filter Angkatan -</option>";
            $angkatan = mysql_query("SELECT * FROM rb_angkatan ORDER BY tahun_angkatan DESC");
            while ($a = mysql_fetch_array($angkatan)) {
              if ($_GET['angkatan'] == $a['tahun_angkatan']) {
                echo "<option value='$a[tahun_angkatan]' selected>$a[tahun_angkatan]</option>";
              } else {
                echo "<option value='$a[tahun_angkatan]'>$a[tahun_angkatan]</option>";
              }
            }
            ?>
          </select>
          <select name='kelas' style='padding:4px'>
            <?php
            echo "<option value=''>- Filter Kelas -</option>";
            $kelas = mysql_query("SELECT * FROM rb_kelas");
            while ($k = mysql_fetch_array($kelas)) {
              if ($_GET['kelas'] == $k['kode_kelas']) {
                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
              } else {
                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-info btn-sm' value='Lihat'>
        </form>
      </div><!-- /.box-header -->
      <div class="box-body">
        <?php
        echo "<table id='example' class='table table-bordered table-striped'>
                    <thead>
                      <tr><th rowspan='2'>No</th>
                        <th>NIPD</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Jenis Kelamin</th>
                        <th><center>Action</center></th>
                      </tr>
                    </thead>
                    <tbody>";

        if ($_GET['kelas'] != '' and $_GET['angkatan'] != '') {
          $tampil = mysql_query("SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                              LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                                LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan 
                                                  where a.kode_kelas='$_GET[kelas]' AND a.angkatan='$_GET[angkatan]' ORDER BY a.id_siswa");
        }
        $no = 1;
        while ($r = mysql_fetch_array($tampil)) {
          echo "<tr><td>$no</td>
                              <td>$r[nipd]</td>
                              <td>$r[nisn]</td>
                              <td>$r[nama]</td>
                              <td>$r[jenis_kelamin]</td>
                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-success btn-xs'
                                    href='/buku_induk/print_cover.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> Cover
                                  </a>
                              </td>

                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-success btn-xs'
                                    href='/buku_induk/print_identitas.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> Identitas
                                  </a>
                              </td>

                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-success btn-xs'
                                    href='/buku_induk/print_buku_induk_x.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> X
                                  </a>
                              </td>

                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-success btn-xs'
                                    href='/buku_induk/print_buku_induk_xi.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> XI
                                  </a>
                              </td>

                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-success btn-xs'
                                    href='/buku_induk/print_buku_induk_xii.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> XII
                                  </a>
                              </td>

                              <td style='text-align:center; white-space:nowrap;'>
                                  <a target='_blank' class='btn btn-primary btn-xs'
                                    href='/buku_induk/print_buku_induk_all.php?nisn=" . $r['nisn'] . "'>
                                      <span class='glyphicon glyphicon-print'></span> Buku Induk
                                  </a>
                              </td>

                            </tr>";
          $no++;
        }
        ?>
        </tbody>
        </table>
      </div><!-- /.box-body -->
      <?php
      if ($_GET['kelas'] == '' and $_GET['angkatan'] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div><!-- /.box -->

  </div>
<?php }
?>