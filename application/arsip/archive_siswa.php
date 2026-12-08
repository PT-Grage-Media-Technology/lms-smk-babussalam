<?php 
if ($_GET['act']==''){ 
?>
            <div class="col-xs-12">  
              <div class="box">
                <div class="box-header">
                  <h3 class="box-title">Data Archive Siswa</h3>
                  <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name='view' value='archive_siswa'>
                    <select name='angkatan' style='padding:4px'>
                        <?php 
                            echo "<option value=''>- Semua Angkatan -</option>";
                            $angkatan_q = mysql_query("SELECT * FROM rb_angkatan ORDER BY tahun_angkatan DESC");
                            while ($a = mysql_fetch_array($angkatan_q)){
                              $selected = ($_GET['angkatan'] == $a['tahun_angkatan']) ? 'selected' : '';
                              echo "<option value='$a[tahun_angkatan]' $selected>$a[tahun_angkatan]</option>";
                            }
                        ?>
                    </select>
                    <select name='kelas' style='padding:4px'>
                        <?php 
                            echo "<option value=''>- Filter Kelas -</option>";
                            if ($_SESSION['level'] == 'guru') {
                                $nip_guru = mysql_real_escape_string($_SESSION['id']);
                                $kelas = mysql_query("SELECT DISTINCT r.kode_kelas, k.nama_kelas 
                                                      FROM rb_riwayat_kelas_siswa r 
                                                      JOIN rb_kelas k ON r.kode_kelas=k.kode_kelas 
                                                      WHERE r.nip_wali_kelas='$nip_guru'");
                            } else {
                                $kelas = mysql_query("SELECT * FROM rb_kelas");
                            }

                            while ($k = mysql_fetch_array($kelas)){
                              if ($_GET['kelas']==$k['kode_kelas']){
                                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
                              }else{
                                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                              }
                            }
                        ?>
                    </select>
                    <input type="submit" style='margin-top:-4px' class='btn btn-info btn-sm' value='Lihat'>
                  </form>
                </div><!-- /.box-header -->
                <div class="box-body table-responsive">
                <?php 
                  echo "<table id='example1' class='table table-bordered table-striped'>
                    <thead>
                      <tr>
                        <th>No</th>
                        <th>NIPD</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Angkatan</th>
                        <th>Jurusan</th>
                        <th>Kelas (Arsip)</th>
                        <th>Status</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>";

                  $filter_kelas    = isset($_GET['kelas'])    ? $_GET['kelas']    : '';
                  $filter_angkatan = isset($_GET['angkatan']) ? $_GET['angkatan'] : '';

                    if ($filter_kelas != '') {
                    // Bangun WHERE clause
                    $where = "r.kode_kelas='" . mysql_real_escape_string($filter_kelas) . "'";
                    if ($filter_angkatan != '') {
                        $where .= " AND s.angkatan='" . mysql_real_escape_string($filter_angkatan) . "'";
                    }

                    if ($_SESSION['level'] == 'guru') {
                        $nip_guru = mysql_real_escape_string($_SESSION['id']);
                        $where .= " AND r.nip_wali_kelas='$nip_guru'";
                    }

                    $tampil = mysql_query("SELECT r.nisn, s.nipd, s.nama, s.angkatan as nama_angkatan, 
                                                  j.nama_jurusan, k.nama_kelas, r.status, r.id_riwayat,
                                                  s.status_siswa, s.kode_kelas as kode_kelas_sekarang,
                                                  k_now.nama_kelas as nama_kelas_sekarang
                                              FROM rb_riwayat_kelas_siswa r 
                                              JOIN rb_siswa s ON r.nisn = s.nisn 
                                              LEFT JOIN rb_kelas k ON r.kode_kelas = k.kode_kelas
                                              LEFT JOIN rb_jurusan j ON r.kode_jurusan = j.kode_jurusan
                                              LEFT JOIN rb_kelas k_now ON s.kode_kelas = k_now.kode_kelas
                                              WHERE $where
                                              ORDER BY s.angkatan DESC, s.nama ASC");

                    $no = 1;
                    while($r=mysql_fetch_array($tampil)){
                        if ($r['status'] == 'Naik Kelas') {
                            $badge_status = "<span class='label label-success'><i class='fa fa-arrow-up'></i> Naik Kelas</span>";
                        } elseif ($r['status'] == 'Tinggal Kelas') {
                            $badge_status = "<span class='label label-warning'><i class='fa fa-arrow-down'></i> Tinggal Kelas</span>";
                        } elseif ($r['status'] == 'Lulus') {
                            $badge_status = "<span class='label label-primary'><i class='fa fa-graduation-cap'></i> Lulus</span>";
                        } elseif ($r['status'] == 'Pindah') {
                            // Bedakan secara jelas antara Pindah Sekolah (Keluar) vs Pindah Kelas (Rombel Baru)
                            if ($r['status_siswa'] == 'Pindah') {
                                $badge_status = "<span class='label label-danger' title='Siswa telah keluar / pindah dari SMK Diponegoro'><i class='fa fa-building-o'></i> Pindah Sekolah</span>";
                            } elseif ($r['status_siswa'] == 'Aktif') {
                                $badge_status = "<span class='label label-info' title='Pindah kelas ke " . htmlspecialchars($r['nama_kelas_sekarang']) . "'><i class='fa fa-exchange'></i> Pindah Kelas</span>";
                                if (!empty($r['nama_kelas_sekarang'])) {
                                    $badge_status .= "<br><small class='text-muted' style='font-size:11px; display:inline-block; margin-top:2px;'>Ke: <b>" . htmlspecialchars($r['nama_kelas_sekarang']) . "</b></small>";
                                }
                            } else {
                                $badge_status = "<span class='label label-info'><i class='fa fa-exchange'></i> Pindah</span>";
                            }
                        } else {
                            $badge_status = "<span class='label label-default'>$r[status]</span>";
                        }

                        echo "<tr>
                                <td>$no</td>
                                <td>$r[nipd]</td>
                                <td>$r[nisn]</td>
                                <td>$r[nama]</td>
                                <td>$r[nama_angkatan]</td>
                                <td>$r[nama_jurusan]</td>
                                <td>$r[nama_kelas]</td>
                                <td>$badge_status</td>
                                <td align=center>
                                  <a href='index.php?view=archive_siswa_detail&id_riwayat=$r[id_riwayat]&nisn=$r[nisn]&angkatan=$r[nama_angkatan]&kelas=$filter_kelas' class='btn btn-xs btn-info'><span class='glyphicon glyphicon-search'></span> Detail</a>
                                </td>
                              </tr>";
                        $no++;
                    }

                    // DataTables akan otomatis menampilkan pesan empty state jika tbody kosong
                    // Tidak perlu menambahkan <tr><td colspan='9'> manual karena memicu warning
                  }
                  ?>
                    </tbody>
                  </table>
                </div><!-- /.box-body -->
                <?php 
                    if ($filter_kelas == ''){
                        echo "<center style='padding:60px; color:red'>Silahkan Memilih Kelas Terlebih dahulu...</center>";
                    }
                ?>
              </div><!-- /.box -->
            </div>
<?php } ?>
