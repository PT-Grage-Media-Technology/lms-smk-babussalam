<?php
// =====================================================
// AKTIVITAS PEMBELAJARAN - dengan tab Umum & Eskul
// =====================================================

// === Cek status role ===
$is_wali_kelas = (isset($_SESSION['walikelas']) && $_SESSION['walikelas'] == true);
$is_admin_or_kurikulum = (!empty($_SESSION['is_kurikulum']) || $_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin' || $_SESSION['level'] == 'kepala');

// Jika belum diset di session tapi punya level guru, cek langsung ke database rb_kelas
if (!$is_wali_kelas && !$is_admin_or_kurikulum && !empty($_SESSION['id'])) {
  $q_w = mysql_fetch_array(mysql_query("SELECT kode_kelas FROM rb_kelas WHERE nip='" . mysql_real_escape_string($_SESSION['id']) . "' LIMIT 1"));
  if (!empty($q_w['kode_kelas'])) {
    $is_wali_kelas = true;
    $_SESSION['walikelas'] = true;
    $_SESSION['kode_kelas_wali'] = $q_w['kode_kelas'];
  }
}

// Keamanan: Tolak jika bukan admin/kurikulum/kesiswaan/mutu dan bukan wali kelas
if (!$is_admin_or_kurikulum && !$is_wali_kelas && empty($_SESSION['is_kesiswaan']) && empty($_SESSION['is_penjamin_mutu'])) {
  echo "<script>alert('Akses ditolak!'); document.location='index.php';</script>";
  exit;
}

// Jika wali kelas dan BUKAN admin/kurikulum
$mode_wali_kelas = $is_wali_kelas && !$is_admin_or_kurikulum;

if ($mode_wali_kelas) {
  // Wali kelas hanya memiliki akses ke tab umum
  $tab_aktif = 'umum';

  // Dapatkan kode kelas wali
  $kode_kelas_wali = !empty($_SESSION['kode_kelas_wali']) ? $_SESSION['kode_kelas_wali'] : '';
  if (empty($kode_kelas_wali)) {
    $q_w = mysql_fetch_array(mysql_query("SELECT kode_kelas FROM rb_kelas WHERE nip='" . mysql_real_escape_string($_SESSION['id']) . "' LIMIT 1"));
    if (!empty($q_w['kode_kelas'])) {
      $kode_kelas_wali = $q_w['kode_kelas'];
      $_SESSION['kode_kelas_wali'] = $kode_kelas_wali;
    }
  }
  // Kelas selalu default kelas binaan wali kelas
  $kelas_dipilih = $kode_kelas_wali;

  // Nama kelas wali
  $nama_kelas_wali = '';
  if (!empty($kode_kelas_wali)) {
    $d_kls_wali = mysql_fetch_array(mysql_query("SELECT nama_kelas FROM rb_kelas WHERE kode_kelas='" . mysql_real_escape_string($kode_kelas_wali) . "'"));
    if ($d_kls_wali) {
      $nama_kelas_wali = $d_kls_wali['nama_kelas'];
    }
  }
} else {
  $tab_aktif = isset($_GET['tab']) ? $_GET['tab'] : 'umum';
  $kelas_dipilih = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';
  $nama_kelas_wali = '';
}

// Ambil tahun akademik
$tahun_q = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
$tahun_terbaru = mysql_fetch_array($tahun_q);
mysql_data_seek($tahun_q, 0);

$tahun_dipilih = isset($_GET['tahun']) ? $_GET['tahun'] : $tahun_terbaru['id_tahun_akademik'];
$bulan_dipilih  = isset($_GET['bulan'])   ? $_GET['bulan']   : date('n');
$tanggal_dipilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('j');

// Nama tahun dipilih
$nama_tahun_dipilih = '';
while ($k = mysql_fetch_array($tahun_q)) {
  if ($tahun_dipilih == $k['id_tahun_akademik']) $nama_tahun_dipilih = $k['nama_tahun'];
}
mysql_data_seek($tahun_q, 0);
?>

<div class="col-xs-12">
  <div class="box">
    <div class="box-header">
      <h3 class="box-title">
        Aktivitas Pembelajaran <?php echo ($mode_wali_kelas && !empty($nama_kelas_wali)) ? "Kelas " . htmlspecialchars($nama_kelas_wali) . " — " : "— "; ?><?php echo htmlspecialchars($nama_tahun_dipilih); ?>
      </h3>

      <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
        <input type="hidden" name="view" value="aktivitaspembelajaran">
        <input type="hidden" name="tab"  value="<?php echo htmlspecialchars($tab_aktif); ?>">

        <!-- Dropdown Tahun Akademik -->
        <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
          <option value=''>- Pilih Tahun Akademik -</option>
          <?php while ($k = mysql_fetch_array($tahun_q)) {
            $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
            echo "<option value='{$k['id_tahun_akademik']}' $selected>{$k['nama_tahun']}</option>";
          } ?>
        </select>

        <!-- Dropdown Bulan -->
        <select name='bulan' style='padding:4px' onchange='this.form.submit()'>
          <option value=''>- Pilih Bulan -</option>
          <?php
          $bulan_list = ['Januari','Februari','Maret','April','Mei','Juni',
                         'Juli','Agustus','September','Oktober','November','Desember'];
          for ($i=1; $i<=12; $i++) {
            $sel = ($bulan_dipilih == $i) ? 'selected' : '';
            echo "<option value='$i' $sel>{$bulan_list[$i-1]}</option>";
          }
          ?>
        </select>

        <!-- Dropdown Tanggal -->
        <select name='tanggal' style='padding:4px' onchange='this.form.submit()'>
          <option value=''>- Pilih Tanggal -</option>
          <?php for ($i=1; $i<=31; $i++) {
            $sel = ($tanggal_dipilih == $i) ? 'selected' : '';
            echo "<option value='$i' $sel>$i</option>";
          } ?>
        </select>

        <?php if ($tab_aktif == 'umum' && !$mode_wali_kelas): ?>
        <!-- Dropdown Kelas -->
        <select name='kelas' style='padding:4px' onchange='this.form.submit()'>
          <option value=''>- Semua Kelas -</option>
          <?php
          $kelas_q = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
          while ($kls = mysql_fetch_array($kelas_q)) {
            $sel = ($kelas_dipilih == $kls['kode_kelas']) ? 'selected' : '';
            echo "<option value='{$kls['kode_kelas']}' $sel>{$kls['nama_kelas']}</option>";
          }
          ?>
        </select>
        <?php endif; ?>
      </form>
    </div><!-- /.box-header -->

    <div class="box-body">
      <div class="table-responsive">

        <?php if ($tab_aktif == 'umum'): ?>
        <!-- ============================= TAB UMUM ============================= -->
        <table id="tbl_umum" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:20px'>No</th>
              <th>Nip</th>
              <th>Nama Guru</th>
              <th>Hari</th>
              <th>Tanggal</th>
              <th style='width:60px'>Jam ke</th>
              <th>Kelas</th>
              <th>Nama Mapel</th>
              <th style='width:90px'>Aksi</th>
              <th>Kehadiran</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($is_admin_or_kurikulum || $is_wali_kelas) {
              $filter_kelas_sql = "";
              if (!empty($kelas_dipilih)) {
                $filter_kelas_sql = " AND a.kode_kelas = '" . mysql_real_escape_string($kelas_dipilih) . "' ";
              }

              $tampil = mysql_query("
                SELECT jl.*, a.kode_kelas, b.nama_kelas, c.namamatapelajaran, c.kode_pelajaran, d.nama_guru,
                (SELECT kode_kehadiran 
                 FROM rb_absensi_guru ag 
                 WHERE ag.nip = IFNULL(jl.pengganti, jl.users) 
                 AND ag.tanggal = jl.tanggal 
                 AND ag.jam_ke = jl.jam_ke  
                 LIMIT 1) AS kode_kehadiran,
                (SELECT COUNT(*) 
                 FROM rb_absensi_siswa s 
                 WHERE s.kodejdwl = jl.kodejdwl 
                 AND s.tanggal = jl.tanggal) AS cnt_absen_siswa
                FROM rb_journal_list jl 
                JOIN rb_jadwal_pelajaran a ON jl.kodejdwl = a.kodejdwl
                JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas 
                JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran 
                JOIN rb_guru d ON IFNULL(jl.pengganti, jl.users) = d.nip
                WHERE DAY(jl.tanggal) = '$tanggal_dipilih' 
                AND MONTH(jl.tanggal) = '$bulan_dipilih'
                $filter_kelas_sql
                ORDER BY jl.waktu_input DESC
              ");

              $no = 1;
              if (mysql_num_rows($tampil) == 0) {
                echo "<tr><td colspan='10' style='text-align:center; padding:20px; color:#999;'>Tidak ada data aktivitas pembelajaran untuk filter yang dipilih.</td></tr>";
              }
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td>$no</td>";
                echo "<td>" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['users']) . "</td>";
                echo "<td>$r[nama_guru]</td>
                      <td>$r[hari]</td>
                      <td>" . tgl_indo($r['tanggal']) . "</td>
                      <td>$r[jam_ke]</td>
                      <td>$r[nama_kelas]</td>
                      <td>$r[namamatapelajaran]</td>";

                $link_detail = "index.php?view=absensiswa&act=tampilabsen" . 
                               "&id=" . urlencode($r['kode_kelas']) . 
                               "&kd=" . urlencode($r['kode_pelajaran']) . 
                               "&idjr=" . urlencode($r['kodejdwl']) . 
                               "&tgl=" . urlencode($r['tanggal']) . 
                               "&jam=" . urlencode($r['jam_ke']) . 
                               "&id_journal=" . urlencode($r['id_journal']) . 
                               "&tahun=" . urlencode($tahun_dipilih) . 
                               "&readonly=1";

                echo "<td style='text-align:center;'>
                        <a class='btn btn-info btn-xs' title='Lihat Detail' href='$link_detail'>
                          <i class='fa fa-eye'></i> Lihat Detail
                        </a>
                      </td>";

                $pemberitahuan = mysql_query("SELECT * FROM rb_pemberitahuan_guru 
                    WHERE nip_guru='" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['users']) . "' 
                    AND kode_kelas='$r[kode_kelas]' 
                    AND kode_mapel='$r[kode_pelajaran]' 
                    AND id_tujuan_pembelajaran='$r[kodejdwl]' 
                    AND tanggal_absen='$r[tanggal]' 
                    AND id_journal='$r[id_journal]' 
                    AND jam_ke='$r[jam_ke]'");

                $pe = (mysql_num_rows($pemberitahuan) > 0) ? mysql_fetch_array($pemberitahuan) : null;
                $sudah_absen = (!empty($r['kode_kehadiran']) && strtolower($r['kode_kehadiran']) == 'hadir') 
                               || (!empty($r['cnt_absen_siswa']) && $r['cnt_absen_siswa'] > 0)
                               || (!empty($pe['is_read']) && $pe['is_read'] == 1);

                echo "<td>";
                if ($sudah_absen) {
                  echo "<span class='label label-success' style='font-size:12px; padding:3px 8px; display:inline-block;'>Hadir</span>";
                } elseif ($pe !== null) {
                  echo "<span class='label label-warning' style='font-size:11px; padding:3px 8px; display:inline-block;'>Sudah Kirim Pemberitahuan</span>";
                } else {
                  echo "
                  <form method='POST' action='' onsubmit='return submitFormWithAlert()'>
                    <input type='hidden' name='users'    value='{$r['users']}'>
                    <input type='hidden' name='kodejdwl' value='{$r['kodejdwl']}'>
                    <input type='hidden' name='jam_ke'   value='{$r['jam_ke']}'>
                    <button class='btn btn-primary btn-xs' type='submit' name='peringatkan'>Peringatkan</button>
                  </form>";
                }
                echo "</td></tr>";
                $no++;

                if (isset($_POST['peringatkan']) && $_POST['users'] == $r['users'] &&
                    $_POST['kodejdwl'] == $r['kodejdwl'] && $_POST['jam_ke'] == $r['jam_ke']) {
                  $nip = mysql_real_escape_string($_POST['users']);
                  mysql_query("INSERT INTO rb_pemberitahuan_guru VALUES (
                    NULL,'$nip','Segera Absen Muridnya',0,'{$r['kode_kelas']}','{$r['kode_pelajaran']}',
                    '{$r['kodejdwl']}','{$r['id_journal']}','{$r['tanggal']}','{$r['jam_ke']}','" . date('Y-m-d H:i:s') . "'
                  )") or die("MySQL Error: " . mysql_error());
                  $kelas_param = (!$mode_wali_kelas && !empty($kelas_dipilih)) ? "&kelas=" . urlencode($kelas_dipilih) : "";
                  echo "<script>document.location='index.php?view=aktivitaspembelajaran&tab=umum&tahun=" . urlencode($tahun_dipilih) . "&bulan=" . urlencode($bulan_dipilih) . "&tanggal=" . urlencode($tanggal_dipilih) . $kelas_param . "';</script>";
                }
              }
            }
            ?>
          </tbody>
        </table>

        <?php else: ?>
        <!-- ============================= TAB ESKUL ============================= -->
        <table id="tbl_eskul" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:20px'>No</th>
              <th>NIP</th>
              <th>Nama Pembina</th>
              <th>Hari</th>
              <th>Tanggal</th>
              <th>Jam Mulai</th>
              <th>Jam Selesai</th>
              <th>Nama Eskul</th>
              <th>Tujuan Pembelajaran</th>
              <th>Materi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $tampil_eskul = mysql_query("
              SELECT 
                ag.id_agenda_ekstrakulikuler,
                ag.nip_pembina,
                g.nama_guru,
                ag.hari,
                ag.tanggal,
                ag.jam_mulai,
                ag.jam_selesai,
                e.nama_ekstrakulikuler,
                ag.tujuan_pembelajaran,
                ag.materi
              FROM rb_agenda_ekstrakulikuler ag
              JOIN rb_jadwal_ekstrakulikuler jek ON ag.id_jadwal_ekstrakulikuler = jek.id_jadwal_ekstrakulikuler
              JOIN rb_ekstrakulikuler e ON ag.id_ekstrakulikuler = e.id_ekstrakulikuler
              JOIN rb_guru g ON ag.nip_pembina = g.nip
              WHERE DAY(ag.tanggal) = '$tanggal_dipilih'
                AND MONTH(ag.tanggal) = '$bulan_dipilih'
                AND (jek.id_tahun_akademik = '$tahun_dipilih' OR jek.id_tahun_akademik IS NULL)
              ORDER BY ag.tanggal ASC, ag.jam_mulai ASC
            ");

            $no = 1;
            if (mysql_num_rows($tampil_eskul) == 0) {
              echo "<tr><td colspan='10' style='text-align:center; color:#999; padding:30px;'>
                      Tidak ada data aktivitas eskul untuk tanggal yang dipilih.
                    </td></tr>";
            } else {
              while ($r = mysql_fetch_array($tampil_eskul)) {
                echo "<tr>
                  <td>$no</td>
                  <td>$r[nip_pembina]</td>
                  <td>$r[nama_guru]</td>
                  <td>$r[hari]</td>
                  <td>" . tgl_indo($r['tanggal']) . "</td>
                  <td align='center'>" . substr($r['jam_mulai'], 0, 5) . "</td>
                  <td align='center'>" . substr($r['jam_selesai'], 0, 5) . "</td>
                  <td>$r[nama_ekstrakulikuler]</td>
                  <td>$r[tujuan_pembelajaran]</td>
                  <td>$r[materi]</td>
                </tr>";
                $no++;
              }
            }
            ?>
          </tbody>
        </table>
        <?php endif; ?>

      </div><!-- /.table-responsive -->
    </div><!-- /.box-body -->
  </div>
</div>

<script>
  function submitFormWithAlert() {
    const confirmSubmit = confirm("Apakah Anda yakin ingin mengirimkan peringatan?");
    return confirmSubmit;
  }
</script>