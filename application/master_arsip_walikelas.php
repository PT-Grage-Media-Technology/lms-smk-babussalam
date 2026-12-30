<?php if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Arsip Walikelas </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name="view" value="arsip_walikelas">
          <select name='tahun' style='padding:4px'>
            <option value=''>- Filter Tahun Akademik -</option>
            <?php
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value="Lihat">
        </form>
      </div><!-- /.box-header -->
      <div class="box-body">
        <table id="example1" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:40px'>No</th>
              <th>NIP</th>
              <th>Nama Walikelas</th>
              <th>Kelas</th>
              <th>Tahun Akademik</th>
              <th style='width:70px'>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (isset($_GET['tahun']) && $_GET['tahun'] != '') {
              $filter = " WHERE a.id_tahun_akademik='$_GET[tahun]'";
            } else {
              $filter = "";
            }
            $tampil = mysql_query("SELECT a.*, b.nama_guru, c.nama_kelas, d.nama_tahun 
                                          FROM rb_arsip_walikelas a 
                                          LEFT JOIN rb_guru b ON a.nip=b.nip 
                                          LEFT JOIN rb_kelas c ON a.kode_kelas=c.kode_kelas 
                                          LEFT JOIN rb_tahun_akademik d ON a.id_tahun_akademik=d.id_tahun_akademik 
                                          $filter ORDER BY a.id_arsip_walikelas DESC");
            $no = 1;
            while ($r = mysql_fetch_array($tampil)) {
              echo "<tr><td>$no</td>
                              <td>$r[nip]</td>
                              <td>$r[nama_guru]</td>
                              <td>$r[nama_kelas]</td>
                              <td>$r[nama_tahun]</td>
                              <td><center>
                                <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=arsip_walikelas&hapus=$r[id_arsip_walikelas]'><span class='glyphicon glyphicon-remove'></span></a>
                              </center></td>
                          </tr>";
              $no++;
            }
            if (isset($_GET['hapus'])) {
              mysql_query("DELETE FROM rb_arsip_walikelas WHERE id_arsip_walikelas='$_GET[hapus]'");
              echo "<script>document.location='index.php?view=arsip_walikelas';</script>";
            }
            ?>
          </tbody>
        </table>
      </div><!-- /.box-body -->
    </div><!-- /.box -->
  </div>
<?php } ?>
