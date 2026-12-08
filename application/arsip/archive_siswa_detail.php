<?php 
// Halaman ini diakses dari archive_siswa dengan parameter: nisn, angkatan, kelas, id_riwayat
// Guru harus input Tahun Akademik dulu sebelum raport ditampilkan

if (isset($_GET['nisn'])) {
    $nisn     = mysql_real_escape_string($_GET['nisn']);
    $angkatan = isset($_GET['angkatan']) ? mysql_real_escape_string($_GET['angkatan']) : '';
    $kelas    = isset($_GET['kelas'])    ? mysql_real_escape_string($_GET['kelas'])    : '';
    $id_riwayat = isset($_GET['id_riwayat']) ? mysql_real_escape_string($_GET['id_riwayat']) : '';

    if ($_SESSION['level'] == 'guru') {
        $nip_guru = mysql_real_escape_string($_SESSION['id']);
        $cek_wali = mysql_query("SELECT 1 FROM rb_riwayat_kelas_siswa WHERE nisn='$nisn' AND nip_wali_kelas='$nip_guru'");
        if (mysql_num_rows($cek_wali) == 0) {
            echo "<script>alert('Akses Ditolak! Anda tidak memiliki hak akses untuk melihat arsip rapot siswa ini.'); window.location='index.php?view=archive_siswa';</script>";
            exit;
        }
    }

    // Cek apakah guru sudah memilih tahun akademik
    $tahun_dipilih = isset($_GET['tahun']) && $_GET['tahun'] != '' ? mysql_real_escape_string($_GET['tahun']) : '';

    // Ambil info siswa
    $q_siswa = mysql_query("SELECT s.nama, s.nipd FROM rb_siswa s WHERE s.nisn='$nisn'");
    $siswa = mysql_fetch_array($q_siswa);
?>
<div class="col-xs-12">  
  <div class="box">
    <div class="box-header">
      <h3 class="box-title">Detail Arsip Rapot - <?php echo htmlspecialchars($siswa['nama']); ?> (NISN: <?php echo $nisn; ?>)</h3>
      <?php 
        $back_view = (isset($_GET['from']) && $_GET['from'] == 'admin') ? 'archive_siswa_admin' : 'archive_siswa';
      ?>
      <a href="index.php?view=<?php echo $back_view; ?>&angkatan=<?php echo $angkatan; ?>&kelas=<?php echo $kelas; ?>" class='btn btn-default pull-right'>Kembali</a>
    </div>
    <div class="box-body">

      <?php if ($tahun_dipilih == ''): ?>
      <!-- Form pilih tahun akademik sebelum tampilkan raport -->
      <div class="row">
        <div class="col-md-6 col-md-offset-3">
          <div class="panel panel-info" style="margin-top:30px;">
            <div class="panel-heading">
              <h3 class="panel-title"><i class="fa fa-calendar"></i> Pilih Tahun Akademik</h3>
            </div>
            <div class="panel-body" style="padding:30px;">
              <p class="text-muted" style="margin-bottom:20px;">Silahkan pilih tahun akademik untuk menampilkan arsip rapot siswa ini.</p>
              <form action="" method="GET">
                <input type="hidden" name="view" value="archive_siswa_detail">
                <input type="hidden" name="nisn" value="<?php echo $nisn; ?>">
                <input type="hidden" name="angkatan" value="<?php echo $angkatan; ?>">
                <input type="hidden" name="kelas" value="<?php echo $kelas; ?>">
                <input type="hidden" name="id_riwayat" value="<?php echo $id_riwayat; ?>">
                <?php if (isset($_GET['from']) && $_GET['from'] == 'admin'): ?>
                <input type="hidden" name="from" value="admin">
                <?php endif; ?>
                <div class="form-group">
                  <label>Tahun Akademik</label>
                  <select name="tahun" class="form-control" required>
                    <option value="">-- Pilih Tahun Akademik --</option>
                    <?php
                      $q_tahun = mysql_query("
                          SELECT DISTINCT t.id_tahun_akademik, t.nama_tahun 
                          FROM rb_tahun_akademik t
                          JOIN rb_jadwal_pelajaran jp ON t.id_tahun_akademik = jp.id_tahun_akademik
                          JOIN rb_nilai_pengetahuan np ON jp.kodejdwl = np.kodejdwl
                          WHERE np.nisn = '$nisn'
                          ORDER BY t.id_tahun_akademik DESC
                      ");
                      while ($t = mysql_fetch_array($q_tahun)) {
                          echo "<option value='$t[id_tahun_akademik]'>$t[nama_tahun]</option>";
                      }
                    ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-info btn-block"><i class="fa fa-search"></i> Tampilkan Rapot</button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <?php else: 
        // Tahun sudah dipilih, cari data arsip rapot
        $q = mysql_query("SELECT * FROM rb_arsip_rapot WHERE nisn='$nisn' AND id_tahun_akademik='$tahun_dipilih'");
        $rapot = mysql_fetch_array($q);

        if ($rapot) {
            $id_arsip_rapot = $rapot['id_arsip_rapot'];
            // Ambil nama tahun akademik
            $q_thn = mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$tahun_dipilih'");
            $nama_tahun = mysql_fetch_array($q_thn);
      ?>

      <!-- Info tahun yang dipilih + tombol ganti tahun -->
      <div class="alert alert-info" style="margin-bottom:15px;">
        <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
          <span><i class="fa fa-calendar"></i> Menampilkan Rapot Tahun Akademik: <strong><?php echo $nama_tahun['nama_tahun']; ?></strong></span>
          <a href="index.php?view=archive_siswa_detail&nisn=<?php echo $nisn; ?>&angkatan=<?php echo $angkatan; ?>&kelas=<?php echo $kelas; ?>&id_riwayat=<?php echo $id_riwayat; ?><?php echo (isset($_GET['from']) && $_GET['from'] == 'admin') ? '&from=admin' : ''; ?>" class="btn btn-xs btn-warning"><i class="fa fa-refresh"></i> Ganti Tahun</a>

          <span style="border-left: 1px solid #ccc; height: 20px; margin: 0 5px;"></span>
          <a target='_BLANK' class='btn btn-info btn-xs' href='print_raport/print-hal.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kelas; ?>&tahun=<?php echo $tahun_dipilih; ?>'><span class='glyphicon glyphicon-print'></span> Cover</a>

          <a target='_BLANK' class='btn btn-primary btn-xs' href='print_raport/print-raport-lengkap.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kelas; ?>&tahun=<?php echo $tahun_dipilih; ?>&jenis_raport=Umum'><span class='glyphicon glyphicon-print'></span> Rapot Umum</a>
          <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-raport-lengkap.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kelas; ?>&tahun=<?php echo $tahun_dipilih; ?>&jenis_raport=Khusus'><span class='glyphicon glyphicon-print'></span> Rapot Agama Khusus</a>
        </div>
      </div>

      

      <h4>Informasi Siswa (Snapshot)</h4>
      <table class='table table-condensed table-bordered'>
          <tr><th width='150px'>Kelas</th><td><?php echo $rapot['nama_kelas_snapshot']; ?></td></tr>
          <tr><th>Jurusan</th><td><?php echo $rapot['nama_jurusan_snapshot']; ?></td></tr>
          <tr><th>Tingkat</th><td><?php echo $rapot['tingkat']; ?></td></tr>
          <tr><th>Wali Kelas</th><td><?php echo $rapot['nama_wali_kelas_snapshot']; ?></td></tr>
          <tr><th>Status Kenaikan</th><td>
            <?php
            $st_kenaikan = $rapot['status_kenaikan'];
            if ($st_kenaikan == 'Pindah') {
                $q_s_info = mysql_query("SELECT s.status_siswa, k.nama_kelas FROM rb_siswa s LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas WHERE s.nisn='$nisn'");
                $d_s_info = mysql_fetch_array($q_s_info);
                if ($d_s_info && $d_s_info['status_siswa'] == 'Pindah') {
                    echo "<span class='label label-danger'><i class='fa fa-building-o'></i> Pindah Sekolah (Keluar)</span>";
                } elseif ($d_s_info && $d_s_info['status_siswa'] == 'Aktif') {
                    $kls_tujuan = !empty($d_s_info['nama_kelas']) ? " ke " . htmlspecialchars($d_s_info['nama_kelas']) : "";
                    echo "<span class='label label-info'><i class='fa fa-exchange'></i> Pindah Kelas" . $kls_tujuan . "</span>";
                } else {
                    echo "<span class='label label-info'>Pindah</span>";
                }
            } else {
                echo "<b>" . htmlspecialchars($st_kenaikan) . "</b>";
            }
            ?>
          </td></tr>
          <tr><th>Catatan Wali Kelas</th><td><?php echo $rapot['catatan_wali_kelas']; ?></td></tr>
      </table>

      <h4 style="margin-top:20px;">Nilai Pengetahuan</h4>
      <table class='table table-bordered table-striped'>
        <thead>
          <tr>
            <th>No</th>
            <th>Mata Pelajaran</th>
            <th>Guru Pengampu</th>
            <th>KKTP</th>
            <th>UH</th>
            <th>STS</th>
            <th>SAS</th>
            <th>Nilai Akhir</th>
            <th>Predikat / Deskripsi</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $q_nilai = mysql_query("
              SELECT np.*, g.nama_guru 
              FROM rb_arsip_nilai_pengetahuan np
              LEFT JOIN rb_guru g ON np.nip_guru_snapshot = g.nip
              WHERE np.id_arsip_rapot='$id_arsip_rapot'
          ");
          $no = 1;
          while ($n = mysql_fetch_array($q_nilai)) {
              $nama_guru = $n['nama_guru'] ? $n['nama_guru'] : $n['nip_guru_snapshot'];
              
              // Ambil Nilai Akhir dan Deskripsi dari rb_nilai_sas agar sama persis (termasuk pembulatannya) dengan Cetak Semua
              $q_sas = mysql_query("SELECT nilai, deskripsi, deskripsi_terendah FROM rb_nilai_sas WHERE kodejdwl='$n[kodejdwl]' AND nisn='$nisn'");
              $sas = $q_sas ? mysql_fetch_array($q_sas) : null;
              
              $nilai_akhir = $sas && isset($sas['nilai']) ? number_format($sas['nilai']) : number_format($n['nilai_akhir']);
              $desk_t = $sas && isset($sas['deskripsi']) ? $sas['deskripsi'] : $n['deskripsi_tertinggi'];
              $desk_r = $sas && isset($sas['deskripsi_terendah']) ? $sas['deskripsi_terendah'] : $n['deskripsi_terendah'];

              echo "<tr>
                      <td>$no</td>
                      <td>$n[nama_mapel_snapshot]</td>
                      <td>$nama_guru</td>
                      <td>$n[kktp_snapshot]</td>
                      <td>$n[nilai_ulangan_harian]</td>
                      <td>$n[nilai_sts]</td>
                      <td>$n[nilai_sas]</td>
                      <td><b>$nilai_akhir</b></td>
                      <td>Tertinggi: $desk_t<br>Terendah: $desk_r</td>
                    </tr>";
              $no++;
          }
          if (mysql_num_rows($q_nilai) == 0) {
              echo "<tr><td colspan='9' align='center'>Belum ada data nilai tersimpan.</td></tr>";
          }
        ?>
        </tbody>
      </table>

      <h4 style="margin-top:20px;">Ekstrakurikuler</h4>
      <table class='table table-bordered table-striped'>
        <thead>
          <tr>
            <th width='50px'>No</th>
            <th>Kegiatan</th>
            <th>Deskripsi / Nilai</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $q_eskul = mysql_query("SELECT * FROM rb_arsip_nilai_eskul WHERE id_arsip_rapot='$id_arsip_rapot'") or die(mysql_error());
          
          $no = 1;
          while ($e = mysql_fetch_array($q_eskul)) {
      
              echo "<tr>
                      <td>$no</td>
                      <td>$e[kegiatan]</td>
                      <td>$e[deskripsi]</td>
                    </tr>";
              $no++;
          }
          if (mysql_num_rows($q_eskul) == 0) {
              echo "<tr><td colspan='3' align='center'>Tidak ada data ekstrakurikuler.</td></tr>";
          }
        ?>
        </tbody>
      </table>

      <?php 
        } else {
            // Data tidak ditemukan di rb_arsip_rapot, fallback ke live data rb_nilai_pengetahuan
            $q_thn2 = mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$tahun_dipilih'");
            $nama_tahun2 = mysql_fetch_array($q_thn2);
            
            // Cek apakah ada nilai di rb_nilai_pengetahuan
            $cek_live = mysql_query("SELECT jp.kode_kelas FROM rb_nilai_pengetahuan np JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl WHERE np.nisn='$nisn' AND jp.id_tahun_akademik='$tahun_dipilih' LIMIT 1");
            if (mysql_num_rows($cek_live) > 0) {
                $kd_kls = mysql_fetch_array($cek_live);
                $kode_kelas_live = $kd_kls['kode_kelas'];
                
                $q_kelas = mysql_query("SELECT k.nama_kelas, j.nama_jurusan, g.nama_guru as wali_kelas FROM rb_kelas k LEFT JOIN rb_jurusan j ON k.kode_jurusan = j.kode_jurusan LEFT JOIN rb_guru g ON k.nip = g.nip WHERE k.kode_kelas = '$kode_kelas_live'");
                $kelas_info = mysql_fetch_array($q_kelas);
      ?>
      <div class="alert alert-info" style="margin-bottom:15px;">
        <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
          <span><i class="fa fa-calendar"></i> Menampilkan Rapot Tahun Akademik: <strong><?php echo $nama_tahun2['nama_tahun']; ?> (Data Sinkronisasi)</strong></span>
          <a href="index.php?view=archive_siswa_detail&nisn=<?php echo $nisn; ?>&angkatan=<?php echo $angkatan; ?>&kelas=<?php echo $kelas; ?>&id_riwayat=<?php echo $id_riwayat; ?><?php echo (isset($_GET['from']) && $_GET['from'] == 'admin') ? '&from=admin' : ''; ?>" class="btn btn-xs btn-warning"><i class="fa fa-refresh"></i> Ganti Tahun</a>

          <span style="border-left: 1px solid #ccc; height: 20px; margin: 0 5px;"></span>
          <?php 
            $kode_kelas_untuk_print = !empty($kode_kelas_live) ? $kode_kelas_live : $kelas;
          ?>
          <a target='_BLANK' class='btn btn-info btn-xs' href='print_raport/print-hal.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kode_kelas_untuk_print; ?>&tahun=<?php echo $tahun_dipilih; ?>'><span class='glyphicon glyphicon-print'></span> Cover</a>

          <a target='_BLANK' class='btn btn-primary btn-xs' href='print_raport/print-raport-lengkap.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kode_kelas_untuk_print; ?>&tahun=<?php echo $tahun_dipilih; ?>&jenis_raport=Umum'><span class='glyphicon glyphicon-print'></span> Rapot Umum</a>
          <a target='_BLANK' class='btn btn-success btn-xs' href='print_raport/print-raport-lengkap.php?id=<?php echo $nisn; ?>&kelas=<?php echo $kode_kelas_untuk_print; ?>&tahun=<?php echo $tahun_dipilih; ?>&jenis_raport=Khusus'><span class='glyphicon glyphicon-print'></span> Rapot Agama Khusus</a>

          
        </div>
      </div>

      <h4>Informasi Siswa (Berdasarkan Jadwal Pelajaran)</h4>
      <table class='table table-condensed table-bordered'>
          <tr><th width='150px'>Kelas</th><td><?php echo $kelas_info['nama_kelas']; ?></td></tr>
          <tr><th>Jurusan</th><td><?php echo $kelas_info['nama_jurusan']; ?></td></tr>
          <tr><th>Wali Kelas</th><td><?php echo $kelas_info['wali_kelas']; ?></td></tr>
      </table>

      <h4 style="margin-top:20px;">Nilai Pengetahuan</h4>
      <table class='table table-bordered table-striped'>
        <thead>
          <tr>
            <th>No</th>
            <th>Mata Pelajaran</th>
            <th>Guru Pengampu</th>
            <th>KKTP</th>
            <th>UH</th>
            <th>STS</th>
            <th>SAS</th>
            <th>Nilai Akhir</th>
            <th>Predikat / Deskripsi</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $q_nilai = mysql_query("
              SELECT np.*, mp.namamatapelajaran, jp.nip, jp.kktp, g.nama_guru 
              FROM rb_nilai_pengetahuan np 
              JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl 
              JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran 
              LEFT JOIN rb_guru g ON jp.nip = g.nip
              WHERE np.nisn='$nisn' AND jp.id_tahun_akademik='$tahun_dipilih'
          ");
          $no = 1;
          while ($n = mysql_fetch_array($q_nilai)) {
              $nama_guru = $n['nama_guru'] ? $n['nama_guru'] : $n['nip'];
              
              // Ambil Nilai Akhir dan Deskripsi dari rb_nilai_sas agar sama persis (termasuk pembulatannya) dengan Cetak Semua
              $q_sas = mysql_query("SELECT nilai, deskripsi, deskripsi_terendah FROM rb_nilai_sas WHERE kodejdwl='$n[kodejdwl]' AND nisn='$nisn'");
              $sas = $q_sas ? mysql_fetch_array($q_sas) : null;
              
              $nilai_akhir = $sas && isset($sas['nilai']) ? number_format($sas['nilai']) : number_format($n['nilai_akhir']);
              $desk_t = $sas && isset($sas['deskripsi']) ? $sas['deskripsi'] : $n['deskripsi_tertinggi'];
              $desk_r = $sas && isset($sas['deskripsi_terendah']) ? $sas['deskripsi_terendah'] : $n['deskripsi_terendah'];

              echo "<tr>
                      <td>$no</td>
                      <td>$n[namamatapelajaran]</td>
                      <td>$nama_guru</td>
                      <td>$n[kktp]</td>
                      <td>$n[nilai_ulangan_harian]</td>
                      <td>$n[nilai_sts]</td>
                      <td>$n[nilai_sas]</td>
                      <td><b>$nilai_akhir</b></td>
                      <td>Tertinggi: $desk_t<br>Terendah: $desk_r</td>
                    </tr>";
              $no++;
          }
        ?>
        </tbody>
      </table>
      <?php 
            } else {
      ?>
      <div class='alert alert-warning'>
        <i class="fa fa-exclamation-triangle"></i> Data arsip rapot untuk siswa ini pada tahun akademik <strong><?php echo $nama_tahun2['nama_tahun']; ?></strong> tidak ditemukan.
        <br><br>
        <a href="index.php?view=archive_siswa_detail&nisn=<?php echo $nisn; ?>&angkatan=<?php echo $angkatan; ?>&kelas=<?php echo $kelas; ?>&id_riwayat=<?php echo $id_riwayat; ?><?php echo (isset($_GET['from']) && $_GET['from'] == 'admin') ? '&from=admin' : ''; ?>" class="btn btn-warning btn-sm"><i class="fa fa-refresh"></i> Pilih Tahun Lain</a>
      </div>
      <?php 
            }
        } 
      endif; 
      ?>

    </div>
  </div>
</div>
<?php 
} else {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Parameter tidak lengkap. NISN tidak ditemukan.</div></div>";
}
?>
