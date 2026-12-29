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
        <?php
        $can_manage_status = (!empty($_SESSION['is_kurikulum']) || $_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin');
        $kelas_param_redir = (!$mode_wali_kelas && !empty($kelas_dipilih)) ? "&kelas=" . urlencode($kelas_dipilih) : "";
        $redir_ak = "index.php?view=aktivitaspembelajaran&tab=umum&tahun=" . urlencode($tahun_dipilih) . "&bulan=" . urlencode($bulan_dipilih) . "&tanggal=" . urlencode($tanggal_dipilih) . $kelas_param_redir;

        if ($can_manage_status && isset($_POST['simpan_status_kurikulum'])) {
          $id_j_k = isset($_POST['id_journal_kurikulum']) ? (int)$_POST['id_journal_kurikulum'] : 0;
          $ket_k = isset($_POST['keterangan_kurikulum']) ? trim($_POST['keterangan_kurikulum']) : '';
          $alasan_k = isset($_POST['alasan_kurikulum']) ? trim($_POST['alasan_kurikulum']) : '';
          $allowed_ket_k = array('Sakit', 'Izin', 'Ada Keperluan');

          $q_ck = mysql_query("SELECT jl.id_journal, jl.kodejdwl, jl.tanggal, jl.status_pelaksanaan,
                                      (SELECT COUNT(*) FROM rb_absensi_siswa s WHERE s.kodejdwl=jl.kodejdwl AND s.tanggal=jl.tanggal) AS cnt_absen
                               FROM rb_journal_list jl WHERE jl.id_journal='$id_j_k' LIMIT 1");
          $row_ck = $q_ck ? mysql_fetch_assoc($q_ck) : null;
          if (!$row_ck) {
            show_sweetalert_error('Gagal!', 'Data agenda tidak ditemukan.', $redir_ak);
            exit;
          }
          if ($row_ck['status_pelaksanaan'] !== 'tidak_terlaksana' && (int)$row_ck['cnt_absen'] > 0) {
            show_sweetalert_warning('Tidak Dapat Diubah', 'Pertemuan sudah berstatus Terlaksana (Hadir) dan tidak dapat diubah.', $redir_ak);
            exit;
          }
          if (!in_array($ket_k, $allowed_ket_k)) {
            show_sweetalert_warning('Peringatan!', 'Pilih keterangan: Sakit, Izin, atau Ada Keperluan.', $redir_ak);
            exit;
          }
          if ($ket_k === 'Ada Keperluan' && $alasan_k === '') {
            show_sweetalert_warning('Peringatan!', 'Mohon isi alasan atau rincian keperluan.', $redir_ak);
            exit;
          }
          $ket_k_esc = mysql_real_escape_string($ket_k);
          $alasan_k_esc = mysql_real_escape_string($alasan_k);
          mysql_query("UPDATE rb_journal_list
                       SET status_pelaksanaan = 'tidak_terlaksana',
                           keterangan_tidak_mengajar = '$ket_k_esc',
                           alasan_tidak_mengajar = '$alasan_k_esc',
                           waktu_konfirmasi_absen = NOW()
                       WHERE id_journal = '$id_j_k'");
          show_sweetalert_success('Berhasil!', "Status agenda diperbarui menjadi Tidak Terlaksana ($ket_k).", $redir_ak);
          exit;
        }

        if ($can_manage_status && isset($_POST['batal_status_kurikulum'])) {
          $id_j_k = isset($_POST['id_journal_kurikulum']) ? (int)$_POST['id_journal_kurikulum'] : 0;
          if ($id_j_k > 0) {
            mysql_query("UPDATE rb_journal_list
                         SET status_pelaksanaan = NULL,
                             keterangan_tidak_mengajar = NULL,
                             alasan_tidak_mengajar = NULL,
                             waktu_konfirmasi_absen = NULL
                         WHERE id_journal = '$id_j_k'");
          }
          show_sweetalert_success('Berhasil!', 'Status Tidak Terlaksana berhasil dibatalkan.', $redir_ak);
          exit;
        }

        $umum_rows = array();
        $cnt_terlaksana = 0;
        $cnt_tidak_terlaksana = 0;
        $cnt_belum = 0;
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

          if ($tampil) {
            while ($row_u = mysql_fetch_array($tampil)) {
              $is_tidak = (isset($row_u['status_pelaksanaan']) && $row_u['status_pelaksanaan'] === 'tidak_terlaksana');
              $is_hadir = (!empty($row_u['kode_kehadiran']) && strtolower($row_u['kode_kehadiran']) == 'hadir')
                          || (!empty($row_u['cnt_absen_siswa']) && $row_u['cnt_absen_siswa'] > 0);
              if ($is_tidak) {
                $cnt_tidak_terlaksana++;
              } elseif ($is_hadir) {
                $cnt_terlaksana++;
              } else {
                $cnt_belum++;
              }
              $umum_rows[] = $row_u;
            }
          }
        }
        $cnt_total_umum = count($umum_rows);
        ?>
        <style>
          @media (max-width: 767px) {
            #tbl_umum, #tbl_eskul { min-width: 760px; }
          }
        </style>
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
          <span class="label label-primary" style="font-size:12.5px; padding:6px 10px;">Total Agenda: <?php echo $cnt_total_umum; ?></span>
          <span class="label label-success" style="font-size:12.5px; padding:6px 10px;"><i class="fa fa-check-circle"></i> Terlaksana: <?php echo $cnt_terlaksana; ?></span>
          <span class="label label-danger" style="font-size:12.5px; padding:6px 10px;"><i class="fa fa-times-circle"></i> Tidak Terlaksana: <?php echo $cnt_tidak_terlaksana; ?></span>
          <span class="label label-default" style="font-size:12.5px; padding:6px 10px;"><i class="fa fa-clock-o"></i> Belum Absen: <?php echo $cnt_belum; ?></span>
        </div>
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
              <th>Status / Kehadiran</th>
              <?php if ($can_manage_status): ?>
              <th style='width:110px; text-align:center;'>Ubah Status</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($is_admin_or_kurikulum || $is_wali_kelas) {
              $no = 1;
              $colspan_umum = $can_manage_status ? 11 : 10;
              if ($cnt_total_umum == 0) {
                echo "<tr><td colspan='$colspan_umum' style='text-align:center; padding:20px; color:#999;'>Tidak ada data aktivitas pembelajaran untuk filter yang dipilih.</td></tr>";
              }
              foreach ($umum_rows as $r) {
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
                $is_tidak_terlaksana = (isset($r['status_pelaksanaan']) && $r['status_pelaksanaan'] === 'tidak_terlaksana');
                $sudah_absen = (!empty($r['kode_kehadiran']) && strtolower($r['kode_kehadiran']) == 'hadir') 
                               || (!empty($r['cnt_absen_siswa']) && $r['cnt_absen_siswa'] > 0)
                               || (!empty($pe['is_read']) && $pe['is_read'] == 1);

                echo "<td>";
                if ($is_tidak_terlaksana) {
                  $ket_t = !empty($r['keterangan_tidak_mengajar']) ? htmlspecialchars($r['keterangan_tidak_mengajar']) : 'Tidak Mengajar';
                  $alasan_t = !empty($r['alasan_tidak_mengajar']) ? "<div style='font-size:11.5px; color:#555; margin-top:2px;'><em>" . nl2br(htmlspecialchars($r['alasan_tidak_mengajar'])) . "</em></div>" : "";
                  echo "<span class='label label-danger' style='font-size:11.5px; padding:3px 8px; display:inline-block;'><i class='fa fa-times-circle'></i> Tidak Terlaksana</span>";
                  echo "<div style='font-size:12px; margin-top:3px;'><b>$ket_t</b>$alasan_t</div>";
                } elseif ($sudah_absen) {
                  echo "<span class='label label-success' style='font-size:12px; padding:3px 8px; display:inline-block;'><i class='fa fa-check-circle'></i> Terlaksana (Hadir)</span>";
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
                echo "</td>";

                if ($can_manage_status) {
                  echo "<td style='text-align:center; vertical-align:middle;'>";
                  if ($is_tidak_terlaksana) {
                    echo "<button type='button' class='btn btn-warning btn-xs btn-ubah-status-kurikulum'"
                       . " data-id-journal='" . (int)$r['id_journal'] . "'"
                       . " data-guru='" . htmlspecialchars($r['nama_guru'], ENT_QUOTES, 'UTF-8') . "'"
                       . " data-mapel='" . htmlspecialchars($r['namamatapelajaran'] . ' (' . $r['nama_kelas'] . ')', ENT_QUOTES, 'UTF-8') . "'"
                       . " data-tanggal='" . htmlspecialchars($r['hari'] . ', ' . tgl_indo($r['tanggal']) . ' — Jam ke-' . $r['jam_ke'], ENT_QUOTES, 'UTF-8') . "'"
                       . " data-ket='" . htmlspecialchars((string)$r['keterangan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                       . " data-alasan='" . htmlspecialchars((string)$r['alasan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                       . "><i class='fa fa-pencil'></i> Ubah Status</button>";
                  } elseif ($sudah_absen) {
                    echo "<span class='text-muted' style='font-size:12px;' title='Sudah Terlaksana (Hadir), status terkunci'><i class='fa fa-lock'></i> Terkunci</span>";
                  } else {
                    echo "<span class='text-muted'>-</span>";
                  }
                  echo "</td>";
                }

                echo "</tr>";
                $no++;

                if (isset($_POST['peringatkan']) && $_POST['users'] == $r['users'] &&
                    $_POST['kodejdwl'] == $r['kodejdwl'] && $_POST['jam_ke'] == $r['jam_ke']) {
                  $nip = mysql_real_escape_string($_POST['users']);
                  mysql_query("INSERT INTO rb_pemberitahuan_guru VALUES (
                    NULL,'$nip','Segera Absen Muridnya',0,'{$r['kode_kelas']}','{$r['kode_pelajaran']}',
                    '{$r['kodejdwl']}','{$r['id_journal']}','{$r['tanggal']}','{$r['jam_ke']}','" . date('Y-m-d H:i:s') . "'
                  )") or die("MySQL Error: " . mysql_error());
                  echo "<script>document.location='$redir_ak';</script>";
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

<?php if (!empty($can_manage_status)): ?>
<div class="modal fade" id="modalUbahStatusKurikulum" tabindex="-1" role="dialog" aria-labelledby="modalUbahStatusKurikulumLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:8px; overflow:hidden;">
      <div class="modal-header" style="background:#f39c12; color:#fff;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.9;"><span>&times;</span></button>
        <h4 class="modal-title" id="modalUbahStatusKurikulumLabel"><i class="fa fa-edit"></i> Ubah Status Kehadiran Guru (Kurikulum)</h4>
      </div>
      <form method="POST" action="" id="formUbahStatusKurikulum">
        <div class="modal-body">
          <input type="hidden" name="id_journal_kurikulum" id="uk_id_journal" value="">
          <div style="background:#fdf8ee; border:1px solid #f0dcae; border-radius:6px; padding:10px 14px; margin-bottom:14px; font-size:13px;">
            <div><b>Guru:</b> <span id="uk_guru">-</span></div>
            <div><b>Mapel / Kelas:</b> <span id="uk_mapel">-</span></div>
            <div><b>Waktu:</b> <span id="uk_tanggal">-</span></div>
          </div>

          <div class="form-group">
            <label for="uk_ket">Keterangan Tidak Mengajar <span style="color:red;">*</span></label>
            <select class="form-control" name="keterangan_kurikulum" id="uk_ket">
              <option value="Sakit">Sakit</option>
              <option value="Izin">Izin</option>
              <option value="Ada Keperluan">Ada Keperluan</option>
            </select>
          </div>
          <div class="form-group">
            <label for="uk_alasan">Alasan / Catatan Tambahan <small class="text-muted">(wajib untuk Ada Keperluan)</small></label>
            <textarea class="form-control" name="alasan_kurikulum" id="uk_alasan" rows="3" placeholder="Masukkan alasan atau catatan..."></textarea>
          </div>
        </div>
        <div class="modal-footer" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
          <button type="button" id="btnBatalStatusKurikulum" class="btn btn-default">
            <i class="fa fa-undo"></i> Batalkan Status (Kembalikan)
          </button>
          <div>
            <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
            <button type="submit" name="simpan_status_kurikulum" class="btn btn-warning">
              <i class="fa fa-save"></i> Simpan Perubahan
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  $(document).on('click', '.btn-ubah-status-kurikulum', function() {
    var b = $(this);
    $('#uk_id_journal').val(b.data('id-journal'));
    $('#uk_guru').text(b.data('guru') || '-');
    $('#uk_mapel').text(b.data('mapel') || '-');
    $('#uk_tanggal').text(b.data('tanggal') || '-');
    $('#uk_ket').val(b.data('ket') || 'Sakit');
    $('#uk_alasan').val(b.data('alasan') || '');
    $('#modalUbahStatusKurikulum').modal('show');
  });
  $(document).on('click', '#btnBatalStatusKurikulum', function() {
    var form = $('#formUbahStatusKurikulum');
    function submitBatal() {
      form.find('input[name="batal_status_kurikulum"]').remove();
      $('<input>').attr({ type: 'hidden', name: 'batal_status_kurikulum', value: '1' }).appendTo(form);
      form.trigger('submit');
    }
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'warning',
        title: 'Batalkan Status?',
        text: 'Batalkan status Tidak Terlaksana agar guru dapat mengisi absensi kembali?',
        showCancelButton: true,
        confirmButtonColor: '#d9534f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Tidak'
      }).then(function(result) {
        if (result.isConfirmed) {
          submitBatal();
        }
      });
    } else if (confirm('Batalkan status Tidak Terlaksana agar guru dapat mengisi absensi kembali?')) {
      submitBatal();
    }
  });
  $(document).on('click', '#formUbahStatusKurikulum button[name="simpan_status_kurikulum"]', function(e) {
    if ($('#uk_ket').val() === 'Ada Keperluan' && $.trim($('#uk_alasan').val()) === '') {
      e.preventDefault();
      if (typeof Swal !== 'undefined') {
        Swal.fire('Isi Alasan', 'Mohon isi alasan atau rincian keperluan.', 'warning');
      } else {
        alert('Mohon isi alasan atau rincian keperluan.');
      }
      $('#uk_alasan').focus();
      return false;
    }
  });
</script>
<?php endif; ?>