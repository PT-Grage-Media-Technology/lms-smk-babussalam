<link rel="stylesheet"
  href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.18/css/bootstrap-select.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.18/js/bootstrap-select.min.js"></script>
<?php
// Ketika halaman Agenda Mengajar diakses, aktifkan flag di session
@session_start();
$_SESSION['akses_agenda'] = true;

// Trigger auto-penalty
if (function_exists('cek_penalti_agenda_bulk') && isset($_SESSION['id'])) {
    $tahun_q = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
    $tahun_terbaru = mysql_fetch_array($tahun_q);
    $tahun_dipilih = isset($_GET['tahun']) ? $_GET['tahun'] : $tahun_terbaru['id_tahun_akademik'];
    
    cek_penalti_agenda_bulk($_SESSION['id'], $tahun_dipilih);
}

// Param pencarian
$search_term = isset($_GET['search_term']) ? $_GET['search_term'] : '';
$id_jdwl = isset($_GET['id']) ? $_GET['id'] : '';

$tampilInput = mysql_query("SELECT jl.*, g.nama_guru 
                       FROM rb_journal_list jl 
                       LEFT JOIN rb_guru g ON jl.users = g.nip 
                       WHERE jl.kodejdwl='$id_jdwl' 
                       AND jl.tujuan_pembelajaran LIKE '%$search_term%' 
                       ORDER BY jl.id_journal DESC");

// Param ID jadwal untuk penentuan hari
$id_jdwl_param = '';
if (isset($_GET['jdwl'])) {
    $id_jdwl_param = $_GET['jdwl'];
} elseif (isset($_GET['id'])) {
    $id_jdwl_param = $_GET['id'];
}

$hari_list = array();
if (!empty($id_jdwl_param)) {
    // 1. Ambil dari rb_jadwal_pelajaran
    $q_jdwl_main = mysql_query("SELECT hari FROM rb_jadwal_pelajaran WHERE kodejdwl = '$id_jdwl_param'");
    if ($q_jdwl_main) {
        while ($r_main = mysql_fetch_array($q_jdwl_main)) {
            if (!empty($r_main['hari']) && !in_array($r_main['hari'], $hari_list)) {
                $hari_list[] = trim($r_main['hari']);
            }
        }
    }
    // 2. Ambil dari rb_jadwal_hari_pelajaran jika ada multi-hari
    $q_hari_jdwl = mysql_query("SELECT DISTINCT hari FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$id_jdwl_param'");
    if ($q_hari_jdwl) {
        while ($h_row = mysql_fetch_array($q_hari_jdwl)) {
            if (!empty($h_row['hari']) && !in_array($h_row['hari'], $hari_list)) {
                $hari_list[] = trim($h_row['hari']);
            }
        }
    }
}

$map_hari_js = array(
    'Minggu' => 0,
    'Senin' => 1,
    'Selasa' => 2,
    'Rabu' => 3,
    'Kamis' => 4,
    'Jumat' => 5,
    'Sabtu' => 6
);

$allowed_days_js = array();
foreach ($hari_list as $hl) {
    if (isset($map_hari_js[$hl])) {
        $allowed_days_js[] = $map_hari_js[$hl];
    }
}

$disabled_days_js = array();
for ($i = 0; $i <= 6; $i++) {
    if (!in_array($i, $allowed_days_js)) {
        $disabled_days_js[] = $i;
    }
}
$disabled_days_json = json_encode($disabled_days_js);

$act_val = isset($_GET['act']) ? $_GET['act'] : '';
?>

<?php if ($act_val == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET['tahun'])) {
            echo "Tujuan Belajar Mengajar anda ";
          } else {
            echo "Tujuan Belajar Mengajar anda pada " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='journalguru'>
          <select name='tahun' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
        </form>
      </div><!-- /.box-header -->

      <!-- Tabel dibungkus dengan table-responsive untuk scroll-x -->
      <div class="box-body">
        <div class="table-responsive"> <!-- Tambahkan div ini -->
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
                <th>Kode Pelajaran</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Guru</th>
                <th>Hari</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Ruangan</th>
                <th>Semester</th>
                <th>Pertemuan</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET['tahun'])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                              JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                                JOIN rb_guru c ON a.nip=c.nip 
                                                  JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                    JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                    where a.nip='$_SESSION[id]' AND a.id_tahun_akademik='$_GET[tahun]' ORDER BY a.hari DESC");
              } else {
                $tahun_terbaru_query = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
                $tahun_terbaru_row = mysql_fetch_array($tahun_terbaru_query);
                $tahun_terbaru_id = $tahun_terbaru_row ? $tahun_terbaru_row['id_tahun_akademik'] : '';
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                                              JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                                                JOIN rb_guru c ON a.nip=c.nip 
                                                  JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                                                     where a.nip='$_SESSION[id]' AND a.id_tahun_akademik = '$tahun_terbaru_id' ORDER BY a.hari DESC");
              }
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td>$no</td>
                                <td>$r[kode_pelajaran]</td>
                                <td>$r[namamatapelajaran]</td>
                                <td>$r[nama_kelas]</td>
                                <td>$r[nama_guru]</td>
                                <td>$r[hari]</td>
                                <td>$r[jam_mulai]</td>
                                <td>$r[jam_selesai]</td>
                                <td>$r[nama_ruangan]</td>
                                <td>$r[id_tahun_akademik]</td>
                                <td>$r[pertemuan]</td>
                                <td style='width:80px !important'><center>
                                          <a class='btn btn-success btn-xs' title='Lihat Journal' href='index.php?view=journalguru&act=lihat&id=$r[kodejdwl]'><span class='glyphicon glyphicon-search'></span> Lihat Journal</a>
                                        </center></td>
                            </tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div> <!-- Akhir div table-responsive -->
      </div><!-- /.box-body -->
    </div>
  </div>


  <?php
} elseif ($_GET['act'] == 'lihat') {

  $d = mysql_fetch_array(mysql_query("SELECT a.kode_kelas, b.nama_kelas, c.namamatapelajaran, c.kode_pelajaran, d.nama_guru, d.nip, a.id_tahun_akademik
  FROM `rb_jadwal_pelajaran` a 
  JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
  JOIN rb_mata_pelajaran c ON a.kode_pelajaran=c.kode_pelajaran 
  JOIN rb_guru d ON a.nip=d.nip 
  WHERE a.kodejdwl='$_GET[id]'"));

  $journal_list = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list WHERE kodejdwl='$_GET[id]' AND users='$d[nip]' AND pengganti IS NOT NULL"));
  if ($_SESSION['id'] != $d['nip'] && !$journal_list && $_SESSION['level'] != 'superuser' && !$_SESSION['is_kurikulum'] && $_SESSION['level'] != 'kepala') {
    show_sweetalert_error('Akses Ditolak!', 'Anda tidak memiliki akses ke jadwal ini.');
  }

  // ==========================================
  // PROSES KONFIRMASI TIDAK MENGAJAR GURU
  // ==========================================
  $can_edit_status_absen = (!empty($_SESSION['is_kurikulum']) || $_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin');

  if (isset($_POST['simpan_konfirmasi_tidak_mengajar'])) {
    $id_j_konf = isset($_POST['id_journal_konfirmasi']) ? (int)$_POST['id_journal_konfirmasi'] : 0;
    $kode_jdwl_konf = mysql_real_escape_string($_GET['id']);
    $ket_konf = isset($_POST['keterangan_tidak_mengajar']) ? trim($_POST['keterangan_tidak_mengajar']) : '';
    $alasan_konf = isset($_POST['alasan_tidak_mengajar']) ? trim($_POST['alasan_tidak_mengajar']) : '';

    $kode_kls = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
    $thn_akd = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
    $tgl_param = !empty($_GET['tanggal']) ? "&tanggal=" . urlencode($_GET['tanggal']) : '';
    $redirect_url = "index.php?view=journalguru&act=lihat&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($thn_akd) . (!empty($kode_kls) ? "&kode_kelas=" . urlencode($kode_kls) : "") . $tgl_param;

    $allowed_ket = array('Sakit', 'Izin', 'Ada Keperluan');
    if ($id_j_konf <= 0) {
      show_sweetalert_error('Gagal!', 'Data agenda tidak valid.', $redirect_url);
      exit;
    }

    $q_row_konf = mysql_query("SELECT id_journal, kodejdwl, tanggal, status_pelaksanaan FROM rb_journal_list WHERE id_journal = '$id_j_konf' AND kodejdwl = '$kode_jdwl_konf' LIMIT 1");
    $row_konf = $q_row_konf ? mysql_fetch_assoc($q_row_konf) : null;
    if (!$row_konf) {
      show_sweetalert_error('Gagal!', 'Agenda tidak ditemukan.', $redirect_url);
      exit;
    }

    // Tolak jika sudah Terlaksana (sudah ada absensi siswa / poin kinerja)
    $tgl_konf_esc = mysql_real_escape_string($row_konf['tanggal']);
    $cek_sudah_absen = mysql_num_rows(mysql_query("SELECT id_absensi_siswa FROM rb_absensi_siswa WHERE kodejdwl = '$kode_jdwl_konf' AND tanggal = '$tgl_konf_esc' LIMIT 1"));
    $cek_sudah_poin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE id_journal = '$id_j_konf' LIMIT 1"));
    if ($cek_sudah_absen > 0 || $cek_sudah_poin > 0) {
      show_sweetalert_warning('Tidak Dapat Diubah', 'Pertemuan ini sudah berstatus Terlaksana (Hadir) sehingga statusnya tidak dapat diubah.', $redirect_url);
      exit;
    }

    // Kunci: jika sudah Tidak Terlaksana, guru biasa tidak bisa mengubah lagi (hanya Kurikulum/Admin)
    if ($row_konf['status_pelaksanaan'] === 'tidak_terlaksana' && !$can_edit_status_absen) {
      show_sweetalert_warning('Status Terkunci', 'Status Tidak Terlaksana tidak dapat diubah dari akun guru. Silakan hubungi Waka Kurikulum jika perlu diubah.', $redirect_url);
      exit;
    }

    if (!in_array($ket_konf, $allowed_ket)) {
      show_sweetalert_warning('Peringatan!', 'Pilih salah satu keterangan: Sakit, Izin, atau Ada Keperluan.', $redirect_url);
      exit;
    }
    if ($ket_konf === 'Ada Keperluan' && $alasan_konf === '') {
      show_sweetalert_warning('Peringatan!', 'Mohon isi alasan atau rincian keperluan Anda.', $redirect_url);
      exit;
    }

    $ket_esc = mysql_real_escape_string($ket_konf);
    $alasan_esc = mysql_real_escape_string($alasan_konf);
    $upd_konf = mysql_query("UPDATE rb_journal_list
                             SET status_pelaksanaan = 'tidak_terlaksana',
                                 keterangan_tidak_mengajar = '$ket_esc',
                                 alasan_tidak_mengajar = '$alasan_esc',
                                 waktu_konfirmasi_absen = NOW()
                             WHERE id_journal = '$id_j_konf' AND kodejdwl = '$kode_jdwl_konf'");
    if ($upd_konf) {
      show_sweetalert_success('Terkonfirmasi!', "Status pertemuan dicatat sebagai Tidak Terlaksana ($ket_konf) dan masuk ke rekap agenda mengajar.", $redirect_url);
    } else {
      show_sweetalert_error('Gagal!', 'Gagal menyimpan konfirmasi: ' . mysql_error(), $redirect_url);
    }
    exit;
  }

  if (isset($_POST['batal_konfirmasi_tidak_mengajar'])) {
    $id_j_konf = isset($_POST['id_journal_konfirmasi']) ? (int)$_POST['id_journal_konfirmasi'] : 0;
    $kode_jdwl_konf = mysql_real_escape_string($_GET['id']);
    $kode_kls = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
    $thn_akd = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
    $tgl_param = !empty($_GET['tanggal']) ? "&tanggal=" . urlencode($_GET['tanggal']) : '';
    $redirect_url = "index.php?view=journalguru&act=lihat&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($thn_akd) . (!empty($kode_kls) ? "&kode_kelas=" . urlencode($kode_kls) : "") . $tgl_param;

    if (!$can_edit_status_absen) {
      show_sweetalert_warning('Akses Dibatasi', 'Hanya Waka Kurikulum / Admin yang dapat membatalkan status Tidak Terlaksana.', $redirect_url);
      exit;
    }

    if ($id_j_konf > 0) {
      mysql_query("UPDATE rb_journal_list
                   SET status_pelaksanaan = NULL,
                       keterangan_tidak_mengajar = NULL,
                       alasan_tidak_mengajar = NULL,
                       waktu_konfirmasi_absen = NULL
                   WHERE id_journal = '$id_j_konf' AND kodejdwl = '$kode_jdwl_konf'");
    }
    show_sweetalert_success('Dibatalkan', 'Konfirmasi ketidakhadiran dibatalkan.', $redirect_url);
    exit;
  }

  // ==========================================
  // PROSES HAPUS AGENDA
  // ==========================================
  if (isset($_GET['hapus'])) {
    $id_hapus = mysql_real_escape_string($_GET['hapus']);
    $query = mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='$id_hapus'");
    $data = mysql_fetch_assoc($query);

    $kode_kls = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
    $thn_akd = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
    $tgl_param = !empty($_GET['tanggal']) ? "&tanggal=" . urlencode($_GET['tanggal']) : '';
    $redirect_url = "index.php?view=journalguru&act=lihat&id=" . urlencode($_GET['id']) . "&tahun=" . urlencode($thn_akd) . (!empty($kode_kls) ? "&kode_kelas=" . urlencode($kode_kls) : "") . $tgl_param;

    if ($data) {
      $kodejdwl_del = $data['kodejdwl'];
      $tanggal_del = $data['tanggal'];

      // Cek apakah sudah ada absen di rb_absensi_siswa untuk jadwal dan tanggal ini
      $cek_absen_siswa = mysql_num_rows(mysql_query("SELECT id_absensi_siswa FROM rb_absensi_siswa WHERE kodejdwl='$kodejdwl_del' AND tanggal='$tanggal_del' LIMIT 1"));

      // Cek apakah sudah ada poin kinerja guru untuk agenda ini
      $cek_poin_guru = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE id_journal='$id_hapus' LIMIT 1"));

      // Cek apakah ada sub-agenda di bawah agenda ini yang sudah diabsen
      $cek_sub_absen = 0;
      $q_sub = mysql_query("SELECT id_journal, tanggal FROM rb_journal_list WHERE id_parent_journal='$id_hapus'");
      if ($q_sub) {
        while ($row_sub = mysql_fetch_array($q_sub)) {
          $c_sub_absen = mysql_num_rows(mysql_query("SELECT id_absensi_siswa FROM rb_absensi_siswa WHERE kodejdwl='$kodejdwl_del' AND tanggal='{$row_sub['tanggal']}' LIMIT 1"));
          $c_sub_poin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE id_journal='{$row_sub['id_journal']}' LIMIT 1"));
          if ($c_sub_absen > 0 || $c_sub_poin > 0) {
            $cek_sub_absen++;
            break;
          }
        }
      }

      if ($cek_absen_siswa > 0 || $cek_poin_guru > 0 || $cek_sub_absen > 0) {
        show_sweetalert_warning('Peringatan!', 'Agenda tidak dapat dihapus karena sudah ada data absensi siswa dan poin kinerja!', $redirect_url);
        exit;
      }

      // Jika belum ada absen, proses penghapusan
      // Hapus file utama jika ada
      if (!empty($data['file']) && file_exists($data['file'])) {
        unlink($data['file']);
      }

      // Hapus sub-agenda jika ada (beserta file sub-agenda)
      $q_sub_del = mysql_query("SELECT id_journal, file, materi FROM rb_journal_list WHERE id_parent_journal='$id_hapus'");
      if ($q_sub_del) {
        while ($sub_del = mysql_fetch_array($q_sub_del)) {
          if (!empty($sub_del['file']) && file_exists($sub_del['file'])) {
            unlink($sub_del['file']);
          }
          $sub_materi_esc = mysql_real_escape_string($sub_del['materi']);
          mysql_query("DELETE FROM rb_forum_topic WHERE judul_topic='$sub_materi_esc'");
          mysql_query("DELETE FROM rb_pemberitahuan_guru WHERE id_journal='{$sub_del['id_journal']}'");
          mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE id_journal='{$sub_del['id_journal']}'");
        }
        mysql_query("DELETE FROM rb_journal_list WHERE id_parent_journal='$id_hapus'");
      }

      // Hapus data utama
      $materi_esc = mysql_real_escape_string($data['materi']);
      mysql_query("DELETE FROM rb_journal_list WHERE id_journal='$id_hapus'");
      mysql_query("DELETE FROM rb_forum_topic WHERE judul_topic='$materi_esc'");
      mysql_query("DELETE FROM rb_pemberitahuan_guru WHERE id_journal='$id_hapus'");
      mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE id_journal='$id_hapus'");

      show_sweetalert_success('Berhasil!', 'Data agenda berhasil dihapus!', $redirect_url);
      exit;
    } else {
      show_sweetalert_error('Gagal!', 'Data agenda tidak ditemukan!', $redirect_url);
      exit;
    }
  }

  $filter_tgl = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : '';
  $filter_tgl_ymd = '';
  if (!empty($filter_tgl)) {
    $time_parsed = strtotime(str_replace('/', '-', $filter_tgl));
    $filter_tgl_ymd = $time_parsed ? date('Y-m-d', $time_parsed) : $filter_tgl;
  }
  $filter_title = !empty($filter_tgl_ymd) ? " — Tanggal " . tgl_indo($filter_tgl_ymd) : "";

  echo "<div class='col-xs-12 col-md-12'>
              <style>
                @media (max-width: 767px) {
                  .jg-header-actions {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 6px;
                    width: 100%;
                    margin-top: 8px;
                  }
                  .jg-header-actions .pull-right,
                  .box-header > a.pull-right {
                    float: none !important;
                    margin-left: 0 !important;
                    margin-top: 6px;
                    display: inline-block;
                  }
                  .table-responsive > table#example {
                    min-width: 820px;
                  }
                  .table-responsive > table#example td .btn {
                    margin: 2px 1px;
                  }
                }
              </style>
              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Tujuan Belajar Mengajar$filter_title</h3>";
  if (!empty($filter_tgl_ymd)) {
    $kembali_tahun = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
    $kembali_url = "index.php?view=aktivitaspembelajaran&tab=umum&tahun=" . urlencode($kembali_tahun) . 
                   "&bulan=" . date('n', strtotime($filter_tgl_ymd)) . 
                   "&tanggal=" . date('j', strtotime($filter_tgl_ymd));
    $semua_url = "index.php?view=journalguru&act=lihat&id=" . urlencode($_GET['id']) . 
                 "&tahun=" . urlencode($kembali_tahun) . 
                 (!empty($d['kode_kelas']) ? "&kode_kelas=" . urlencode($d['kode_kelas']) : "");
    echo "<a style='margin-left:5px;' class='pull-right btn btn-warning btn-sm' href='$kembali_url'><i class='fa fa-arrow-left'></i> Kembali ke Aktivitas Pembelajaran</a>";
    echo "<a class='pull-right btn btn-default btn-sm' href='$semua_url'><i class='fa fa-list'></i> Tampilkan Semua Tanggal</a>";
  }
  echo "<a style='margin-left:5px;display:none;' class='pull-right btn btn-success btn-sm' href='index.php?view=kompetensidasar&act=lihat&id=$_GET[id]'>Lihat Kompetensi Dasar</a>";
  $kp_tahun_btn = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
  echo "<a style='margin-left:5px;' class='pull-right btn btn-warning btn-sm' href='index.php?view=kerangkapembelajaran&jdwl=" . urlencode($_GET['id']) . "&tahun=" . urlencode($kp_tahun_btn) . "'><i class='fa fa-list-alt'></i> Kerangka Pembelajaran</a>";
  if ($_SESSION['level'] != 'kepala') {
    // echo "<a class='pull-right btn btn-primary btn-sm' href='index.php?view=journalguru&act=tambah&jdwl=$_GET[id]'>Tambahkan Tujuan Pembelajaran</a>";
  }
  echo "</div>
                <div class='box-body'>
  <div class='table-responsive'>
    <table class='table table-condensed table-hover'>
      <tbody>
        <tr><th width='120px' scope='row'>Nama Kelas</th> <td>$d[nama_kelas]</td></tr>
        <tr><th scope='row'>Nama Guru</th> <td>$d[nama_guru]</td></tr>
        <tr><th scope='row'>Mata Pelajaran</th> <td>$d[namamatapelajaran]</td></tr>
      </tbody>
    </table>";

  if (isset($_POST['tambah'])) {
    if (empty($_POST['d']) || trim($_POST['d']) == '') {
      show_sweetalert_error('Peringatan!', 'Tanggal agenda wajib dipilih!');
    }
    $d = tgl_simpan($_POST['d']);
    $target_dir = "files/"; // Direktori tujuan
    $target_file = "";

    // Cek apakah file diupload
    if (isset($_FILES['file']) && $_FILES['file']['name'] != '') {
      // Cek error dari PHP (misal melebihi upload_max_filesize)
      if ($_FILES['file']['error'] == UPLOAD_ERR_INI_SIZE || $_FILES['file']['error'] == UPLOAD_ERR_FORM_SIZE || $_FILES['file']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_error('Upload Gagal!', 'Ukuran file terlalu besar! Maksimal 2MB.');
      }

      if ($_FILES['file']['size'] > 0 && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
        $file_name = basename($_FILES['file']['name']);
        $target_file = $target_dir . $file_name;

        // Pastikan direktori ada
        if (!file_exists($target_dir)) {
          mkdir($target_dir, 0777, true);
        }

        // Validasi Ekstensi dan MIME
        $allowed_ext = array('png', 'jpg', 'jpeg', 'pdf', 'doc', 'docx');
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (is_video_or_audio_file($file_name, $_FILES['file']['tmp_name']) || !in_array($file_ext, $allowed_ext)) {
          show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Format yang diizinkan: Foto (PNG, JPG), PDF, atau Word.');
        }

        if (!move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
          show_sweetalert_error('Upload Gagal!', 'Gagal mengunggah file. Format atau file tidak sesuai!');
        }
      }
    }

    $id_parent_raw = empty($_POST['id_parent_journal']) ? "" : trim($_POST['id_parent_journal']);
    $hari = mysql_real_escape_string($_POST['c']);
    $jam_ke = mysql_real_escape_string($_POST['e']);
    $sampai_jam_ke = mysql_real_escape_string($_POST['ee']);
    $materi_raw = isset($_POST['f']) ? $_POST['f'] : '';
    $tujuan_raw = isset($_POST['tujuan_pembelajaran']) ? $_POST['tujuan_pembelajaran'] : '';
    $target_file_escaped = mysql_real_escape_string($target_file);
    $nip_users = mysql_real_escape_string($_POST['nip_users']);
    $kodejdwl = mysql_real_escape_string($_GET['id']);
    $tgl_d = mysql_real_escape_string($d);

    // Jika memilih dari Kerangka Pembelajaran, ambil TP & Materi resmi yang dipilih dari kerangka
    $id_kerangka_detail_sql = "NULL";
    if (!empty($_POST['id_kerangka_detail'])) {
      $id_kd_post = (int)$_POST['id_kerangka_detail'];
      $q_kd = mysql_query("SELECT tujuan_pembelajaran, materi FROM rb_kerangka_pembelajaran_detail WHERE id_detail = '$id_kd_post' LIMIT 1");
      if ($q_kd && mysql_num_rows($q_kd) > 0) {
        $row_kd = mysql_fetch_assoc($q_kd);
        $tujuan_raw = $row_kd['tujuan_pembelajaran'];

        $official_materi = array();
        foreach (preg_split("/\r\n|\r|\n/", trim((string)$row_kd['materi'])) as $om) {
          $om_t = trim($om);
          if ($om_t !== '') {
            $official_materi[] = $om_t;
          }
        }

        $chosen_materi = array();
        if (isset($_POST['materi_pilih']) && is_array($_POST['materi_pilih'])) {
          foreach ($_POST['materi_pilih'] as $mp_val) {
            $mp_t = trim((string)$mp_val);
            if ($mp_t !== '' && in_array($mp_t, $official_materi) && !in_array($mp_t, $chosen_materi)) {
              $chosen_materi[] = $mp_t;
            }
          }
        }

        if (count($official_materi) > 0 && count($chosen_materi) == 0) {
          show_sweetalert_warning('Materi Wajib Dipilih', 'Silakan pilih minimal 1 materi dari Kerangka Pembelajaran terlebih dahulu!');
          exit;
        }

        $materi_raw = (count($chosen_materi) > 0) ? implode("\n", $chosen_materi) : $row_kd['materi'];
        $id_kerangka_detail_sql = "'" . $id_kd_post . "'";
      }
    }

    $materi = mysql_real_escape_string($materi_raw);
    $tujuan = mysql_real_escape_string($tujuan_raw);

    // ===== PROSES DROPDOWN UPLOAD QUIZ / INSTRUMEN PENILAIAN (CBT) =====
    $upload_quiz_flag = (isset($_POST['upload_quiz']) && $_POST['upload_quiz'] === 'iya') ? 1 : 0;
    $id_quiz_baru = 0;
    $file_instrumen_path = '';
    $jenis_nilai_quiz = '';
    $pg_valid = array();
    $essai_valid = array();

    if ($upload_quiz_flag === 1) {
      $jenis_nilai_raw = isset($_POST['quiz_jenis_nilai']) ? strtolower(trim((string)$_POST['quiz_jenis_nilai'])) : 'pengetahuan';
      $jenis_nilai_quiz = ($jenis_nilai_raw === 'keterampilan') ? 'keterampilan' : 'pengetahuan';

      // Validasi: per 1 materi dalam 1 jadwal, 1 jenis penilaian hanya boleh digunakan 1 kali
      $materi_new_raw = isset($_POST['f']) ? (string)$_POST['f'] : '';
      $materi_new_arr = array_filter(array_map(function($s) { return strtolower(trim($s)); }, preg_split('/\r\n|\r|\n/', $materi_new_raw)), 'strlen');
      if (count($materi_new_arr) > 0) {
        $jdwl_chk_esc = mysql_real_escape_string($_POST['jdwl']);
        $jn_chk_esc   = mysql_real_escape_string($jenis_nilai_quiz);
        $q_used_m = mysql_query("SELECT materi FROM rb_journal_list WHERE kodejdwl='$jdwl_chk_esc' AND has_quiz=1 AND jenis_nilai_quiz='$jn_chk_esc'");
        if ($q_used_m) {
          while ($rum = mysql_fetch_assoc($q_used_m)) {
            $old_arr = array_filter(array_map(function($s) { return strtolower(trim($s)); }, preg_split('/\r\n|\r|\n/', (string)$rum['materi'])), 'strlen');
            $dup = array_intersect($materi_new_arr, $old_arr);
            if (count($dup) > 0) {
              $dup_txt = htmlspecialchars(implode(', ', $dup));
              $lbl_jn = ($jenis_nilai_quiz === 'keterampilan') ? 'Nilai Keterampilan' : 'Nilai Pengetahuan';
              show_sweetalert_warning('Jenis Penilaian Sudah Digunakan', "$lbl_jn untuk materi \"$dup_txt\" sudah digunakan pada pertemuan sebelumnya. Silakan pilih jenis penilaian lain atau pilih Tidak (hanya absen).");
              exit;
            }
          }
        }
      }

      $jenis_soal_raw = isset($_POST['quiz_jenis_soal']) ? strtolower(trim((string)$_POST['quiz_jenis_soal'])) : 'pg';
      $jenis_soal = in_array($jenis_soal_raw, array('pg', 'essai', 'keduanya')) ? $jenis_soal_raw : 'pg';
      $allow_pg = ($jenis_soal === 'pg' || $jenis_soal === 'keduanya');
      $allow_essai = ($jenis_soal === 'essai' || $jenis_soal === 'keduanya');

      // 1. Kumpulkan soal manual dari builder
      if ($allow_pg && isset($_POST['quiz_pg_pertanyaan']) && is_array($_POST['quiz_pg_pertanyaan'])) {
        foreach ($_POST['quiz_pg_pertanyaan'] as $idx_pg => $q_txt) {
          $qt = trim((string)$q_txt);
          if ($qt === '') continue;
          $ja = isset($_POST['quiz_pg_a'][$idx_pg]) ? trim((string)$_POST['quiz_pg_a'][$idx_pg]) : '';
          $jb = isset($_POST['quiz_pg_b'][$idx_pg]) ? trim((string)$_POST['quiz_pg_b'][$idx_pg]) : '';
          $jc = isset($_POST['quiz_pg_c'][$idx_pg]) ? trim((string)$_POST['quiz_pg_c'][$idx_pg]) : '';
          $jd = isset($_POST['quiz_pg_d'][$idx_pg]) ? trim((string)$_POST['quiz_pg_d'][$idx_pg]) : '';
          $je = isset($_POST['quiz_pg_e'][$idx_pg]) ? trim((string)$_POST['quiz_pg_e'][$idx_pg]) : '';
          $kj = isset($_POST['quiz_pg_kunci'][$idx_pg]) ? strtoupper(trim((string)$_POST['quiz_pg_kunci'][$idx_pg])) : 'A';
          if (!in_array($kj, array('A', 'B', 'C', 'D', 'E'))) $kj = 'A';
          $pg_valid[] = array('q' => $qt, 'a' => $ja, 'b' => $jb, 'c' => $jc, 'd' => $jd, 'e' => $je, 'kunci' => $kj);
        }
      }

      if ($allow_essai && isset($_POST['quiz_essai_pertanyaan']) && is_array($_POST['quiz_essai_pertanyaan'])) {
        foreach ($_POST['quiz_essai_pertanyaan'] as $e_txt) {
          $et = trim((string)$e_txt);
          if ($et !== '') $essai_valid[] = $et;
        }
      }

      require_once __DIR__ . '/../Classes/SimpleXLSX.php';
      $dir_ins = 'files/instrumen';
      $saved_files = array();

      // 2A. Validasi ketat & auto-import Excel Pilihan Ganda
      if ($allow_pg && isset($_FILES['file_instrumen_pg']) && $_FILES['file_instrumen_pg']['error'] !== UPLOAD_ERR_NO_FILE && !empty($_FILES['file_instrumen_pg']['name'])) {
        if ($_FILES['file_instrumen_pg']['error'] !== UPLOAD_ERR_OK) {
          show_sweetalert_error('Gagal Upload', 'Terjadi kesalahan saat mengunggah file Excel Pilihan Ganda.');
          exit;
        }
        $ext_pg = strtolower(pathinfo($_FILES['file_instrumen_pg']['name'], PATHINFO_EXTENSION));
        if ($ext_pg !== 'xlsx') {
          show_sweetalert_warning('Format File Ditolak', 'File soal Pilihan Ganda wajib berformat Excel (.xlsx) sesuai template resmi!');
          exit;
        }
        if ((int)$_FILES['file_instrumen_pg']['size'] > 2 * 1024 * 1024) {
          show_sweetalert_warning('Ukuran File Terlalu Besar', 'Ukuran file Excel Pilihan Ganda maksimal 2MB.');
          exit;
        }
        $xlsx_pg = \Shuchkin\SimpleXLSX::parse($_FILES['file_instrumen_pg']['tmp_name']);
        if (!$xlsx_pg) {
          show_sweetalert_warning('File Excel Tidak Valid', 'File Excel Pilihan Ganda tidak dapat dibaca atau rusak. Silakan unduh ulang template resmi.');
          exit;
        }
        $rows_pg = $xlsx_pg->rows();
        if (!is_array($rows_pg) || count($rows_pg) < 1) {
          show_sweetalert_warning('Template Tidak Sesuai', 'File Excel Pilihan Ganda kosong.');
          exit;
        }
        $hdr_pg = array();
        foreach ($rows_pg[0] as $hv) {
          $hdr_pg[] = strtoupper(trim((string)$hv));
        }
        $expected_pg = array('NO', 'PERTANYAAN', 'PILIHAN_A', 'PILIHAN_B', 'PILIHAN_C', 'PILIHAN_D', 'PILIHAN_E', 'KUNCI_JAWABAN');
        if (array_slice($hdr_pg, 0, count($expected_pg)) !== $expected_pg) {
          show_sweetalert_warning('Template Pilihan Ganda Ditolak!', 'Header Excel tidak sesuai template Pilihan Ganda! Wajib berurutan: NO, PERTANYAAN, PILIHAN_A, PILIHAN_B, PILIHAN_C, PILIHAN_D, PILIHAN_E, KUNCI_JAWABAN.');
          exit;
        }
        $pg_excel_count = 0;
        for ($ri = 1; $ri < count($rows_pg); $ri++) {
          $rw = $rows_pg[$ri];
          $qt = isset($rw[1]) ? trim((string)$rw[1]) : '';
          $ja = isset($rw[2]) ? trim((string)$rw[2]) : '';
          $jb = isset($rw[3]) ? trim((string)$rw[3]) : '';
          $jc = isset($rw[4]) ? trim((string)$rw[4]) : '';
          $jd = isset($rw[5]) ? trim((string)$rw[5]) : '';
          $je = isset($rw[6]) ? trim((string)$rw[6]) : '';
          $kj = isset($rw[7]) ? strtoupper(trim((string)$rw[7])) : '';
          if ($qt === '' && $ja === '' && $jb === '' && $jc === '' && $jd === '' && $je === '') continue;
          if ($qt === '' || $ja === '' || $jb === '') {
            show_sweetalert_warning('Isi Template PG Kurang Lengkap', 'Baris ke-' . ($ri + 1) . ' pada Excel Pilihan Ganda wajib mengisi PERTANYAAN, PILIHAN_A, dan PILIHAN_B.');
            exit;
          }
          if (!in_array($kj, array('A', 'B', 'C', 'D', 'E'))) {
            show_sweetalert_warning('Kunci Jawaban Tidak Valid', 'Baris ke-' . ($ri + 1) . ' memiliki KUNCI_JAWABAN "' . $kj . '". Wajib diisi A, B, C, D, atau E.');
            exit;
          }
          $pg_valid[] = array('q' => $qt, 'a' => $ja, 'b' => $jb, 'c' => $jc, 'd' => $jd, 'e' => $je, 'kunci' => $kj);
          $pg_excel_count++;
        }
        if ($pg_excel_count === 0) {
          show_sweetalert_warning('Soal Excel PG Kosong', 'File template Pilihan Ganda belum berisi soal apa pun.');
          exit;
        }
        if (!is_dir($dir_ins)) @mkdir($dir_ins, 0775, true);
        $dest_pg = $dir_ins . '/soal_pg_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.xlsx';
        if (@move_uploaded_file($_FILES['file_instrumen_pg']['tmp_name'], $dest_pg)) {
          $saved_files[] = $dest_pg;
        }
      }

      // 2B. Validasi ketat & auto-import Excel Essay
      if ($allow_essai && isset($_FILES['file_instrumen_essai']) && $_FILES['file_instrumen_essai']['error'] !== UPLOAD_ERR_NO_FILE && !empty($_FILES['file_instrumen_essai']['name'])) {
        if ($_FILES['file_instrumen_essai']['error'] !== UPLOAD_ERR_OK) {
          show_sweetalert_error('Gagal Upload', 'Terjadi kesalahan saat mengunggah file Excel Essay.');
          exit;
        }
        $ext_es = strtolower(pathinfo($_FILES['file_instrumen_essai']['name'], PATHINFO_EXTENSION));
        if ($ext_es !== 'xlsx') {
          show_sweetalert_warning('Format File Ditolak', 'File soal Essay wajib berformat Excel (.xlsx) sesuai template resmi!');
          exit;
        }
        if ((int)$_FILES['file_instrumen_essai']['size'] > 2 * 1024 * 1024) {
          show_sweetalert_warning('Ukuran File Terlalu Besar', 'Ukuran file Excel Essay maksimal 2MB.');
          exit;
        }
        $xlsx_es = \Shuchkin\SimpleXLSX::parse($_FILES['file_instrumen_essai']['tmp_name']);
        if (!$xlsx_es) {
          show_sweetalert_warning('File Excel Tidak Valid', 'File Excel Essay tidak dapat dibaca atau rusak. Silakan unduh ulang template resmi.');
          exit;
        }
        $rows_es = $xlsx_es->rows();
        if (!is_array($rows_es) || count($rows_es) < 1) {
          show_sweetalert_warning('Template Tidak Sesuai', 'File Excel Essay kosong.');
          exit;
        }
        $hdr_es = array();
        foreach ($rows_es[0] as $hv) {
          $hdr_es[] = strtoupper(trim((string)$hv));
        }
        $expected_es = array('NO', 'PERTANYAAN_ESSAY');
        if (array_slice($hdr_es, 0, count($expected_es)) !== $expected_es) {
          show_sweetalert_warning('Template Essay Ditolak!', 'Header Excel tidak sesuai template Essay! Wajib berurutan: NO, PERTANYAAN_ESSAY.');
          exit;
        }
        $es_excel_count = 0;
        for ($ri = 1; $ri < count($rows_es); $ri++) {
          $rw = $rows_es[$ri];
          $et = isset($rw[1]) ? trim((string)$rw[1]) : '';
          if ($et === '') continue;
          $essai_valid[] = $et;
          $es_excel_count++;
        }
        if ($es_excel_count === 0) {
          show_sweetalert_warning('Soal Excel Essay Kosong', 'File template Essay belum berisi soal apa pun.');
          exit;
        }
        if (!is_dir($dir_ins)) @mkdir($dir_ins, 0775, true);
        $dest_es = $dir_ins . '/soal_essai_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.xlsx';
        if (@move_uploaded_file($_FILES['file_instrumen_essai']['tmp_name'], $dest_es)) {
          $saved_files[] = $dest_es;
        }
      }

      if (count($saved_files) > 0) {
        $file_instrumen_path = $saved_files[0];
      }

      // Kewajiban soal sesuai pilihan Jenis Soal (hanya untuk Nilai Pengetahuan)
      if ($jenis_nilai_quiz !== 'keterampilan') {
        if ($jenis_soal === 'pg' && count($pg_valid) === 0) {
          show_sweetalert_warning('Soal Pilihan Ganda Wajib Diisi', 'Silakan unggah file Excel template Pilihan Ganda atau tambahkan minimal 1 soal Pilihan Ganda.');
          exit;
        }
        if ($jenis_soal === 'essai' && count($essai_valid) === 0) {
          show_sweetalert_warning('Soal Essay Wajib Diisi', 'Silakan unggah file Excel template Essay atau tambahkan minimal 1 soal Essay.');
          exit;
        }
        if ($jenis_soal === 'keduanya' && (count($pg_valid) === 0 || count($essai_valid) === 0)) {
          show_sweetalert_warning('Kedua Jenis Soal Wajib Diisi', 'Karena memilih Keduanya (Pilihan Ganda & Essay), wajib ada minimal 1 soal Pilihan Ganda DAN 1 soal Essay.');
          exit;
        }
      }

      // Buat record rb_quiz_ujian otomatis (kategori = 1 / Ulangan Harian, judul mencantumkan Pengetahuan/Keterampilan, durasi default 60 menit)
      $quiz_kat_id = 1;
      $jn_prefix = ($jenis_nilai_quiz === 'keterampilan') ? '[Keterampilan] ' : '[Pengetahuan] ';
      $quiz_ket_base = trim($tujuan_raw) !== '' ? trim($tujuan_raw) : trim($materi_raw);
      if (strlen($quiz_ket_base) > 105) {
        $quiz_ket_base = substr($quiz_ket_base, 0, 105) . '...';
      }
      $quiz_ket_raw = $jn_prefix . ($quiz_ket_base !== '' ? $quiz_ket_base : 'Quiz Pembelajaran');
      $waktu_mulai_raw = isset($_POST['quiz_waktu_mulai']) ? trim((string)$_POST['quiz_waktu_mulai']) : '';
      $tgl_mulai_q = isset($_POST['quiz_tanggal_mulai']) ? trim((string)$_POST['quiz_tanggal_mulai']) : '';
      $jam_mulai_q = isset($_POST['quiz_jam_mulai']) ? trim((string)$_POST['quiz_jam_mulai']) : '';
      if ($tgl_mulai_q !== '' && $jam_mulai_q !== '') {
        $waktu_mulai_raw = $tgl_mulai_q . ' ' . $jam_mulai_q . ':00';
      }
      $durasi_quiz_val = isset($_POST['quiz_durasi']) ? (int)$_POST['quiz_durasi'] : 30;
      if ($durasi_quiz_val < 1) $durasi_quiz_val = 30;
      if ($durasi_quiz_val > 300) $durasi_quiz_val = 300;
      $waktu_mulai_sql_val = '';
      if ($waktu_mulai_raw !== '') {
        $wm_ts = strtotime(str_replace('T', ' ', $waktu_mulai_raw));
        if ($wm_ts) {
          $waktu_mulai_sql_val = date('Y-m-d H:i:s', $wm_ts);
          $batas_waktu_q = date('Y-m-d H:i:s', $wm_ts + ($durasi_quiz_val * 60));
        } else {
          $batas_waktu_q = date('Y-m-d H:i:s', time() + ($durasi_quiz_val * 60));
        }
      } else {
        $batas_waktu_q = date('Y-m-d H:i:s', time() + ($durasi_quiz_val * 60));
      }
      $waktu_selesai_sql_val = '';
      $tgl_selesai_q = isset($_POST['quiz_tanggal_selesai']) ? trim((string)$_POST['quiz_tanggal_selesai']) : '';
      $jam_selesai_q = isset($_POST['quiz_jam_selesai']) ? trim((string)$_POST['quiz_jam_selesai']) : '';
      if ($tgl_selesai_q !== '' && $jam_selesai_q !== '') {
        $ws_ts = strtotime($tgl_selesai_q . ' ' . $jam_selesai_q . ':00');
        if ($ws_ts) {
          $waktu_selesai_sql_val = date('Y-m-d H:i:s', $ws_ts);
          $batas_waktu_q = $waktu_selesai_sql_val;
        }
      }
      $quiz_ket_esc = mysql_real_escape_string($quiz_ket_raw);

      $ins_quiz = mysql_query("INSERT INTO rb_quiz_ujian (id_kategori_quiz_ujian, kodejdwl, keterangan, batas_waktu)
                               VALUES ('$quiz_kat_id', '$kodejdwl', '$quiz_ket_esc', '$batas_waktu_q')");
      if ($ins_quiz) {
        $id_quiz_baru = (int)mysql_insert_id();
        foreach ($pg_valid as $pg) {
          $pq = mysql_real_escape_string($pg['q']);
          $pa = mysql_real_escape_string($pg['a']);
          $pb = mysql_real_escape_string($pg['b']);
          $pc = mysql_real_escape_string($pg['c']);
          $pd = mysql_real_escape_string($pg['d']);
          $pe = mysql_real_escape_string($pg['e']);
          $pk = mysql_real_escape_string($pg['kunci']);
          mysql_query("INSERT INTO rb_pertanyaan_objektif
                       (id_quiz_ujian, pertanyaan_objektif, jawab_a, jawab_b, jawab_c, jawab_d, jawab_e, kunci_jawaban)
                       VALUES ('$id_quiz_baru', '$pq', '$pa', '$pb', '$pc', '$pd', '$pe', '$pk')");
        }
        foreach ($essai_valid as $es_txt) {
          $es_esc = mysql_real_escape_string($es_txt);
          mysql_query("INSERT INTO rb_pertanyaan_essai (id_quiz_ujian, pertanyaan_essai) VALUES ('$id_quiz_baru', '$es_esc')");
        }
      } else {
        show_sweetalert_error('Gagal Menyimpan Quiz', 'Gagal membuat quiz CBT: ' . mysql_error());
        exit;
      }
    }
    $id_quiz_sql = ($id_quiz_baru > 0) ? "'$id_quiz_baru'" : "NULL";
    $file_ins_esc = mysql_real_escape_string($file_instrumen_path);
    $jenis_nilai_sql = ($jenis_nilai_quiz !== '') ? "'" . mysql_real_escape_string($jenis_nilai_quiz) . "'" : "NULL";
    $waktu_mulai_q_sql = (isset($waktu_mulai_sql_val) && $waktu_mulai_sql_val !== '') ? "'" . mysql_real_escape_string($waktu_mulai_sql_val) . "'" : "NULL";
    $waktu_selesai_q_sql = (isset($waktu_selesai_sql_val) && $waktu_selesai_sql_val !== '') ? "'" . mysql_real_escape_string($waktu_selesai_sql_val) . "'" : "NULL";
    $durasi_q_sql = (isset($durasi_quiz_val) && (int)$durasi_quiz_val > 0) ? (int)$durasi_quiz_val : 30;
    $aspek_ket_arr = array();
    if ($upload_quiz_flag == 1 && strtolower(trim((string)$jenis_nilai_quiz)) === 'keterampilan' && isset($_POST['keterampilan_materi']) && is_array($_POST['keterampilan_materi'])) {
      foreach ($_POST['keterampilan_materi'] as $km_item) {
        $km_trim = trim((string)$km_item);
        if ($km_trim !== '') {
          $aspek_ket_arr[] = $km_trim;
        }
      }
    }
    $aspek_ket_sql = !empty($aspek_ket_arr) ? "'" . mysql_real_escape_string(json_encode($aspek_ket_arr)) . "'" : "NULL";

    // Auto-link parent journal jika TP sama sudah pernah diajarkan di jadwal ini
    if ($id_parent_raw === '' && trim($tujuan_raw) !== '') {
      $q_cek_parent = mysql_query("SELECT id_journal FROM rb_journal_list
                                   WHERE kodejdwl = '$kodejdwl'
                                     AND tujuan_pembelajaran = '$tujuan'
                                     AND (id_parent_journal IS NULL OR id_parent_journal = 0)
                                   ORDER BY id_journal ASC LIMIT 1");
      if ($q_cek_parent && mysql_num_rows($q_cek_parent) > 0) {
        $row_parent = mysql_fetch_assoc($q_cek_parent);
        $id_parent_raw = $row_parent['id_journal'];
      }
    }
    $id_parent_journal = ($id_parent_raw === '') ? "NULL" : "'" . mysql_real_escape_string($id_parent_raw) . "'";

    $query = "INSERT INTO rb_journal_list
      (kodejdwl, hari, tanggal, jam_ke, sampai_jam_ke, materi, tujuan_pembelajaran, file, waktu_input, users, pengganti, id_parent_journal, id_kerangka_detail, has_quiz, id_quiz_ujian, file_instrumen, jenis_nilai_quiz, waktu_mulai_quiz, waktu_selesai_quiz, durasi_quiz, aspek_keterampilan)
      VALUES(
        '$kodejdwl',
        '$hari',
        '$tgl_d',
        '$jam_ke',
        '$sampai_jam_ke',
        '$materi',
        '$tujuan',
        '$target_file_escaped',
        '" . date('Y-m-d H:i:s') . "',
        '$nip_users',
        NULL,
        $id_parent_journal,
        $id_kerangka_detail_sql,
        '$upload_quiz_flag',
        $id_quiz_sql,
        '$file_ins_esc',
        $jenis_nilai_sql,
        $waktu_mulai_q_sql,
        $waktu_selesai_q_sql,
        '$durasi_q_sql',
        $aspek_ket_sql
      )";

    mysql_query("INSERT INTO rb_forum_topic VALUES (NULL,'$kodejdwl','$materi','$materi','" . date('Y-m-d H:i:s') . "')");

    if (mysql_query($query)) {
      $id_journal = mysql_insert_id();
      $tahun = $_GET['tahun'];
      echo "<script>document.location='index.php?view=journalguru&act=lihat&id=$_GET[id]&tahun=$tahun';</script>";
      exit;
    } else {
      show_sweetalert_error('Gagal!', 'Gagal menyimpan ke database: ' . mysql_error());
    }
  }


  $e = mysql_fetch_array(mysql_query("SELECT * FROM rb_jadwal_pelajaran where kodejdwl='$_GET[jdwl]'"));
  $jam = mysql_num_rows(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='$_GET[jdwl]'")) + 1;
  echo "<div class='col-md-12'>
                <div class='box box-info'>
                  <div class='box-header with-border'>
                    <h3 class='box-title'>Tambah Tujuan Belajar Mengajar</h3>
                  </div>
                <div class='box-body'>
                <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                  <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                    <tbody>
                    <input type='hidden' name='jdwl' value='$_GET[jdwl]'>
                      <tr hidden><th width='140px' scope='row' hidden>Kelas </th>   <td hidden><select class='form-control' name='a' hidden>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    if ($e['kode_kelas'] == $a['kode_kelas']) {
      echo "<option value='$a[kode_kelas]' selected hidden>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                                          </td></tr>
                                          <tr hidden><th scope='row' hidden>Mata Pelajaran</th>  <td hidden><select class='form-control' name='b' hidden>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e['kode_pelajaran'] == $a['kode_pelajaran']) {
      echo "<option value='$a[kode_pelajaran]' selected hidden>$a[namamatapelajaran]</option>";
    }
  }
  echo "</td></tr>
        <tr>
          <th scope='row'>Hari</th>
          <td>
              <select class='form-control' name='c' id='select_hari_agenda'>";
  if (!empty($hari_list)) {
      foreach ($hari_list as $hl) {
          echo "<option value='$hl'>$hl</option>";
      }
  } else {
      echo "<option value='Senin'>Senin</option>";
      echo "<option value='Selasa'>Selasa</option>";
      echo "<option value='Rabu'>Rabu</option>";
      echo "<option value='Kamis'>Kamis</option>";
      echo "<option value='Jumat'>Jumat</option>";
      echo "<option value='Sabtu'>Sabtu</option>";
  }
  echo "      </select>
          </td>
        </tr>";

  if ($_SESSION['is_kurikulum']) {
    echo " <tr>
              <th scope='row'>Pilih Guru</th>   
              <td>
              <small style='display: block; text-align: center; color: red;'>Pilih Nama Guru</small>
                  <select style='color: #ffff' class='selectpicker form-control' name='nip_users' data-live-search='true' data-show-subtext='true'>";
    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
    while ($g = mysql_fetch_array($guru)) {
      echo "<option value='$g[nip]'>$g[nama_guru]</option>";
    }
    echo "</select>
              </td>
          </tr>";
  } else {
    echo "<input type='hidden' class='form-control' value='$_SESSION[id]' name='nip_users'>";
  }

  $default_d = !empty($filter_tgl_ymd) ? date('d-m-Y', strtotime($filter_tgl_ymd)) : '';
  $sampai_jam_ke = isset($sampai_jam_ke) ? $sampai_jam_ke : $jam;

  // Muat kerangka pembelajaran bersama (1 semester, tingkat & mapel yang sama)
  $kp_ctx = function_exists('get_kerangka_by_jadwal') ? get_kerangka_by_jadwal($_GET['id']) : null;
  $kp_status_cur = ($kp_ctx && !empty($kp_ctx['kerangka']['status'])) ? $kp_ctx['kerangka']['status'] : '';
  $kp_details = ($kp_ctx && !empty($kp_ctx['details'])) ? $kp_ctx['details'] : array();
  $kp_is_final = ($kp_status_cur === 'final' && count($kp_details) > 0);
  $kp_has_items = $kp_is_final;
  $kp_url_form = "index.php?view=kerangkapembelajaran&jdwl=" . urlencode($_GET['id']) . "&tahun=" . urlencode($kp_tahun_btn);

  echo " <tr>
            <th scope='row'>Tanggal <span style='color: red;'>*</span></th>  
            <td>
              <input type='text' style='border-radius:0px; padding-left:12px; background-color: #fff; cursor: pointer;' class='datepicker form-control' value='$default_d' placeholder='-- Pilih Tanggal Agenda --' name='d' data-date-format='dd-mm-yyyy' autocomplete='off' readonly='readonly' required>
              <small class='help-block' style='color: #8a6d3b; margin-top: 5px;'>
                <i class='fa fa-info-circle'></i> Tanggal yang dapat dipilih hanya tanggal yang sesuai dengan jadwal mengajar yang diatur oleh <strong>Kurikulum</strong>. Jika terdapat ketidaksesuaian jadwal, silakan hubungi pihak Kurikulum.
              </small>
            </td>
          </tr>
          <tr><th scope='row'>Dari Jam Ke-</th>  <td><input type='number' class='form-control' value='$jam' name='e'></td></tr>
          <tr><th scope='row'>Sampai Jam Ke-</th>  <td><input type='number' class='form-control' value='$sampai_jam_ke' name='ee'></td></tr>";

  if ($kp_has_items) {
    $pembuat_nama = !empty($kp_ctx['kerangka']['nama_pembuat']) ? htmlspecialchars($kp_ctx['kerangka']['nama_pembuat']) : htmlspecialchars($kp_ctx['kerangka']['nip_pembuat']);
    echo "<tr>
            <th scope='row'>Capaian Pembelajaran (CP) <span style='color: red;'>*</span></th>
            <td>
              <select name='id_kerangka_detail' id='pilih_kerangka_detail' class='form-control' required>
                <option value=''>-- Pilih Capaian Pembelajaran (CP) --</option>";
    foreach ($kp_details as $kpd) {
      $cp_label_src = trim((string)$kpd['capaian_pembelajaran']) !== '' ? $kpd['capaian_pembelajaran'] : $kpd['tujuan_pembelajaran'];
      $opt_label = $cp_label_src;
      if (strlen($opt_label) > 130) {
        $opt_label = substr($opt_label, 0, 130) . "...";
      }
      $materi_lines_arr = array();
      foreach (preg_split("/\r\n|\r|\n/", trim((string)$kpd['materi'])) as $ml_item) {
        $ml_trim = trim($ml_item);
        if ($ml_trim !== '') {
          $materi_lines_arr[] = $ml_trim;
        }
      }
      $materi_json_attr = htmlspecialchars(json_encode($materi_lines_arr), ENT_QUOTES);
      echo "<option value='" . (int)$kpd['id_detail'] . "'
                    data-cp='" . htmlspecialchars($kpd['capaian_pembelajaran'], ENT_QUOTES) . "'
                    data-tp='" . htmlspecialchars($kpd['tujuan_pembelajaran'], ENT_QUOTES) . "'
                    data-materi-json='" . $materi_json_attr . "'>"
           . htmlspecialchars($opt_label) . "</option>";
    }
    echo "    </select>
              <small class='help-block' style='margin-top:4px; margin-bottom:0; color:#3c763d;'>
                <i class='fa fa-check-circle'></i> Acuan bersama tingkat <b>" . htmlspecialchars($kp_ctx['tingkat']) . "</b> (dibuat oleh <b>$pembuat_nama</b>).
                Tujuan Pembelajaran terisi otomatis, lalu <b>pilih satu atau lebih Materi</b> di bawah.
                <a href='$kp_url_form' style='text-decoration:underline;'>Lihat Kerangka</a>
              </small>
            </td>
          </tr>
          <tr>
            <th scope='row'>Tujuan Pembelajaran</th>
            <td>
              <input type='hidden' name='id_parent_journal' id='id_parent_journal'>
              <input type='text' id='search_tujuan' name='tujuan_pembelajaran' class='form-control' placeholder='Otomatis terisi saat memilih Capaian Pembelajaran (CP)...' style='background-color:#f9f9f9;' readonly required>
            </td>
          </tr>
          <tr>
            <th scope='row'>Materi <span style='color: red;'>*</span></th>
            <td>
              <div id='materi_picker_box' style='border:1px solid #d2d6de; border-radius:4px; background:#f9f9f9; padding:10px 12px;'>
                <div id='materi_picker_toolbar' style='display:none; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:8px; padding-bottom:6px; border-bottom:1px solid #e2e8f0;'>
                  <span style='font-size:12px; color:#334155;'>
                    <i class='fa fa-check-square-o text-primary'></i> Pilih materi yang diajarkan <span id='materi_picker_count' class='label label-primary' style='margin-left:4px;'>0 / 0</span>
                  </span>
                  <span>
                    <button type='button' id='btn-materi-select-all' class='btn btn-default btn-xs' style='margin-right:4px;'>Pilih Semua</button>
                    <button type='button' id='btn-materi-clear-all' class='btn btn-default btn-xs'>Kosongkan</button>
                  </span>
                </div>
                <div id='materi_picker_list' style='color:#777; font-size:13px;'>
                  <i>Pilih Capaian Pembelajaran (CP) terlebih dahulu untuk memilih materi...</i>
                </div>
              </div>
              <small class='help-block' style='margin-top:4px; margin-bottom:0; color:#666;'>Bisa centang <b>lebih dari satu</b> materi sesuai yang dibahas pada pertemuan ini.</small>
            </td>
          </tr>";
  } else {
    $tkt_info = $kp_ctx ? htmlspecialchars($kp_ctx['tingkat']) : '';
    if ($kp_status_cur === 'draft') {
      $pembuat_draft = !empty($kp_ctx['kerangka']['nama_pembuat']) ? htmlspecialchars($kp_ctx['kerangka']['nama_pembuat']) : htmlspecialchars($kp_ctx['kerangka']['nip_pembuat']);
      $is_draft_owner = ($kp_ctx['kerangka']['nip_pembuat'] == $_SESSION['id'] || $_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin' || !empty($_SESSION['is_kurikulum']));
      $draft_action = $is_draft_owner
        ? "<a href='$kp_url_form' class='btn btn-warning btn-xs' style='margin-left:6px;'><i class='fa fa-pencil'></i> Lanjutkan &amp; Terbitkan</a>"
        : "<a href='$kp_url_form' class='btn btn-default btn-xs' style='margin-left:6px;'><i class='fa fa-eye'></i> Lihat Draft</a>";
      $draft_msg = "<i class='fa fa-hourglass-half'></i> Kerangka pembelajaran Tingkat <b>$tkt_info</b> masih berstatus <b>DRAFT</b> (" . count($kp_details) . " item) oleh <b>$pembuat_draft</b>. $draft_action
                    <br><small>Dropdown otomatis aktif setelah kerangka diterbitkan menjadi <b>Final</b>. Sementara pengisian manual tetap tersedia di bawah.</small>";
    } else {
      $draft_msg = "<i class='fa fa-info-circle'></i> Kerangka pembelajaran 1 semester untuk mapel ini (Tingkat <b>$tkt_info</b>) belum diisi.
                    <a href='$kp_url_form' class='btn btn-warning btn-xs' style='margin-left:6px;'><i class='fa fa-plus'></i> Isi Kerangka Pembelajaran</a>
                    <br><small>Sementara Anda masih dapat mengisi Tujuan Pembelajaran dan Materi secara manual di bawah.</small>";
    }
    echo "<tr>
            <th scope='row'>Kerangka Pembelajaran</th>
            <td>
              <div class='alert alert-warning' style='margin-bottom:0; padding:8px 12px;'>$draft_msg</div>
            </td>
          </tr>
          <tr>
            <th scope='row'>Tujuan Pembelajaran </th>  
             <td>
                  <input type='hidden' name='id_parent_journal' id='id_parent_journal'>
                  <input type='text' id='search_tujuan' name='tujuan_pembelajaran' class='form-control' placeholder='Cari tujuan pembelajaran...'>
                  <button type='button' id='clear_search' class='btn btn-danger btn-sm ml-2' style='display: none;'>Hapus</button>
                  <select id='result_tujuan' class='form-control' style='display: none;'>
                      <option value=''>Pilih Tujuan Pembelajaran111..</option>";
    while ($row = mysql_fetch_array($tampilInput)) {
      if ($row['id_parent_journal'] == null) {
        echo "<option value='{$row['id_journal']}'>{$row['tujuan_pembelajaran']}</option>";
      }
    }
    echo "
                              </select>
                          </td>
                      </tr>
                          
                          <th scope='row'>Materi</th>
                          <td><textarea style='height:80px' id='input_materi_agenda' class='form-control' name='f'></textarea></td></tr>";
  }

  echo "                  <tr><th width=120px scope='row'> File</th>             
                          <td><div style='position:relative;'>
                              <a class='btn btn-primary' href='javascript:;'>
                                <span class='glyphicon glyphicon-search'></span> Cari File Materi atau Tugas (Opsional)...";
  ?>
  <input type='file' class='files' accept=".png,.jpg,.jpeg,.pdf,.doc,.docx" name='file'
    onchange='$("#upload-file-info").html($(this).val());'>
  <?php
  include_once('config/library.php');

  // Mendapatkan waktu saat ini dalam format yang sesuai
  $currentDateTime = date('Y-m-d\TH:i');

  // Tampilkan form dalam satu pernyataan echo
  echo "</a> 
                                      <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                                      <p class='help-block' style='margin-top: 5px; margin-bottom: 0;'>Mendukung Foto (PNG, JPG), PDF, atau Word. Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></p>
                                        </div>
                                      </td>
                                      </tr>";

  // ===== PETA JENIS PENILAIAN TERPAKAI PER CAPAIAN PEMBELAJARAN (CP) & MATERI =====
  $used_quiz_by_materi = array();
  $used_quiz_by_cp = array();
  $jdwl_um_esc = mysql_real_escape_string($_GET['id']);
  $q_um_list = mysql_query("SELECT id_kerangka_detail, materi, jenis_nilai_quiz FROM rb_journal_list WHERE kodejdwl='$jdwl_um_esc' AND has_quiz=1 AND jenis_nilai_quiz IN ('pengetahuan','keterampilan')");
  if ($q_um_list) {
    while ($umr = mysql_fetch_assoc($q_um_list)) {
      $jn_u = strtolower(trim((string)$umr['jenis_nilai_quiz']));
      $kd_u = !empty($umr['id_kerangka_detail']) ? (string)(int)$umr['id_kerangka_detail'] : '';
      if ($kd_u !== '') {
        if (!isset($used_quiz_by_cp[$kd_u])) $used_quiz_by_cp[$kd_u] = array('pengetahuan' => false, 'keterampilan' => false);
        $used_quiz_by_cp[$kd_u][$jn_u] = true;
      }
      $lines_u = array_filter(array_map(function($s) { return strtolower(trim($s)); }, preg_split('/\r\n|\r|\n/', (string)$umr['materi'])), 'strlen');
      foreach ($lines_u as $lu) {
        if (!isset($used_quiz_by_materi[$lu])) $used_quiz_by_materi[$lu] = array('pengetahuan' => false, 'keterampilan' => false);
        $used_quiz_by_materi[$lu][$jn_u] = true;
      }
    }
  }
  $used_quiz_json = json_encode($used_quiz_by_materi);
  $used_quiz_cp_json = json_encode($used_quiz_by_cp);

  // Cek apakah Nilai Sikap sudah penuh untuk seluruh siswa aktif per CP
  $sikap_full_by_cp = array();
  $kode_kls_sk = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : (isset($d['kode_kelas']) ? $d['kode_kelas'] : '');
  $kode_kls_sk_esc = mysql_real_escape_string($kode_kls_sk);
  $q_cnt_sw_sk = mysql_query("SELECT COUNT(*) AS jml FROM rb_siswa WHERE kode_kelas='$kode_kls_sk_esc' AND status_siswa='Aktif'");
  $r_cnt_sw_sk = $q_cnt_sw_sk ? mysql_fetch_assoc($q_cnt_sw_sk) : array('jml' => 0);
  $total_sw_sk = (int)$r_cnt_sw_sk['jml'];
  if ($total_sw_sk > 0) {
    $q_sk_cp_cnt = mysql_query("SELECT jl.id_kerangka_detail, COUNT(DISTINCT TRIM(a.nisn)) AS jml_dinilai
                                FROM rb_absensi_siswa a
                                JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                                WHERE jl.kodejdwl='$jdwl_um_esc'
                                  AND jl.id_kerangka_detail IS NOT NULL AND jl.id_kerangka_detail > 0
                                  AND a.nilai_sikap IS NOT NULL AND a.nilai_sikap != '' AND a.nilai_sikap != 0
                                GROUP BY jl.id_kerangka_detail");
    if ($q_sk_cp_cnt) {
      while ($rskc = mysql_fetch_assoc($q_sk_cp_cnt)) {
        if ((int)$rskc['jml_dinilai'] >= $total_sw_sk) {
          $sikap_full_by_cp[(string)(int)$rskc['id_kerangka_detail']] = true;
        }
      }
    }
  }
  $sikap_full_cp_json = json_encode($sikap_full_by_cp);

  // ===== DROPDOWN UPLOAD QUIZ / INSTRUMEN PENILAIAN (CBT) =====
  echo "<tr>
          <th scope='row'>Upload Quiz / Instrumen Penilaian?</th>
          <td>
            <select name='upload_quiz' id='pilih_upload_quiz' class='form-control' style='max-width:420px;'>
              <option value='tidak'>Tidak — Hanya Absensi &amp; Nilai Sikap</option>
              <option value='iya'>Iya — Penilaian Pengetahuan (CBT) / Keterampilan</option>
            </select>
            <small id='note_quiz_materi_lock' class='help-block' style='margin-top:4px; margin-bottom:0; color:#d97706; display:none;'></small>
            <small class='help-block' style='margin-top:4px; margin-bottom:0; color:#666;'>
              Khusus penilaian <b>pengetahuan &amp; keterampilan</b>, pilih <b>Iya</b> untuk mengunggah soal CBT menggunakan template Excel.
            </small>
            <script>
            (function() {
              var usedMap = $used_quiz_json || {};
              var usedCpMap = $used_quiz_cp_json || {};
              var sikapFullCpMap = $sikap_full_cp_json || {};
              function refreshQuizMateriLock() {
                var selUp = document.getElementById('pilih_upload_quiz');
                var selJn = document.getElementById('pilih_jenis_nilai');
                var selCp = document.getElementById('pilih_kerangka_detail');
                var noteEl = document.getElementById('note_quiz_materi_lock');
                if (!selUp || !selJn) return;

                var usedP = false, usedK = false;
                var cpId = (selCp && selCp.value) ? String(selCp.value) : '';
                if (cpId !== '' && usedCpMap[cpId]) {
                  if (usedCpMap[cpId].pengetahuan) usedP = true;
                  if (usedCpMap[cpId].keterampilan) usedK = true;
                } else {
                  var chosen = [];
                  var cbs = document.querySelectorAll('input[type=\"checkbox\"][name=\"materi_pilih[]\"]:checked, .chk-materi:checked');
                  for (var i = 0; i < cbs.length; i++) {
                    var v = (cbs[i].value || '').toLowerCase().trim();
                    if (v) chosen.push(v);
                  }
                  if (chosen.length === 0) {
                    var mf = document.querySelector('textarea[name=\"f\"], input[name=\"f\"]');
                    if (mf && mf.value) {
                      var lines = mf.value.split(/\\r?\\n/);
                      for (var j = 0; j < lines.length; j++) {
                        var lv = lines[j].toLowerCase().trim();
                        if (lv) chosen.push(lv);
                      }
                    }
                  }
                  for (var k = 0; k < chosen.length; k++) {
                    var info = usedMap[chosen[k]];
                    if (info) {
                      if (info.pengetahuan) usedP = true;
                      if (info.keterampilan) usedK = true;
                    }
                  }
                }

                var optTidak = selUp.querySelector('option[value=\"tidak\"]');
                var optIya = selUp.querySelector('option[value=\"iya\"]');
                var optP = selJn.querySelector('option[value=\"pengetahuan\"]');
                var optK = selJn.querySelector('option[value=\"keterampilan\"]');

                var sikapFull = (cpId !== '' && !!sikapFullCpMap[cpId]);
                if (optTidak) {
                  optTidak.textContent = sikapFull ? 'Tidak — Hanya Absensi' : 'Tidak — Hanya Absensi & Nilai Sikap';
                }

                if (optP) {
                  optP.disabled = usedP;
                  optP.textContent = usedP ? 'Nilai Pengetahuan (Sudah digunakan)' : 'Nilai Pengetahuan';
                }
                if (optK) {
                  optK.disabled = usedK;
                  optK.textContent = usedK ? 'Nilai Keterampilan (Sudah digunakan)' : 'Nilai Keterampilan';
                }

                if (usedP && usedK) {
                  selUp.value = 'tidak';
                  if (optIya) optIya.disabled = true;
                  var panel = document.getElementById('row_panel_upload_quiz');
                  if (panel) panel.style.display = 'none';
                  if (noteEl) {
                    noteEl.style.display = 'block';
                    noteEl.innerHTML = '<i class=\"fa fa-lock\"></i> Semua aspek penilaian (<b>Pengetahuan &amp; Keterampilan</b>) untuk <b>Capaian Pembelajaran (CP)</b> ini sudah dinilai/digunakan. Pertemuan ini hanya untuk <b>' + (sikapFull ? 'absensi saja' : 'absensi &amp; nilai sikap') + '</b>.';
                  }
                } else {
                  if (optIya) optIya.disabled = false;
                  if (usedP && selJn.value === 'pengetahuan') selJn.value = 'keterampilan';
                  if (usedK && selJn.value === 'keterampilan') selJn.value = 'pengetahuan';
                  if (noteEl) {
                    if (usedP || usedK) {
                      noteEl.style.display = 'block';
                      noteEl.innerHTML = '<i class=\"fa fa-info-circle\"></i> <b>' + (usedP ? 'Nilai Pengetahuan' : 'Nilai Keterampilan') + '</b> sudah digunakan untuk materi ini. Yang tersedia: <b>' + (usedP ? 'Nilai Keterampilan' : 'Nilai Pengetahuan') + '</b>.';
                    } else {
                      noteEl.style.display = 'none';
                      noteEl.innerHTML = '';
                    }
                  }
                }
              }

              document.addEventListener('change', function(e) {
                var t = e.target;
                if (t && (t.type === 'checkbox' || t.name === 'f' || t.id === 'pilih_kerangka_detail')) {
                  setTimeout(refreshQuizMateriLock, 50);
                }
              });
              if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', refreshQuizMateriLock);
              } else {
                setTimeout(refreshQuizMateriLock, 100);
              }
            })();
            </script>
          </td>
        </tr>
        <tr id='row_panel_upload_quiz' style='display:none;'>
          <th scope='row' style='vertical-align:top;'>Detail Quiz / Instrumen <span style='color:red;'>*</span></th>
          <td>
            <div style='background:#f4f9ff; border:1px solid #bcd8f5; border-radius:6px; padding:12px 14px;'>
              <div class='alert alert-info' style='padding:8px 12px; margin-bottom:12px; font-size:12.5px;'>
                <i class='fa fa-shield'></i> Soal yang diunggah dari <b>template Excel (.xlsx)</b> otomatis masuk ke <b>CBT (ExamBro Mode)</b> siswa — siswa <b>tidak dapat keluar layar / ganti tab</b> selama pengerjaan (langsung muncul peringatan &amp; penguncian ujian). File yang tidak sesuai template ditolak otomatis.
              </div>
              <div class='row'>
                <div class='col-sm-6 col-xs-12' style='margin-bottom:10px;'>
                  <label style='font-size:12px;'>Jenis Penilaian <span style='color:red;'>*</span></label>
                  <select name='quiz_jenis_nilai' id='pilih_jenis_nilai' class='form-control input-sm'>
                    <option value='pengetahuan'>Nilai Pengetahuan</option>
                    <option value='keterampilan'>Nilai Keterampilan</option>
                  </select>
                </div>
                <div class='col-sm-6 col-xs-12' style='margin-bottom:10px;' id='wrap_jenis_soal_field'>
                  <label style='font-size:12px;'>Jenis Soal <span style='color:red;'>*</span></label>
                  <select name='quiz_jenis_soal' id='pilih_jenis_soal' class='form-control input-sm'>
                    <option value='pg'>Pilihan Ganda</option>
                    <option value='essai'>Essay</option>
                    <option value='keduanya'>Keduanya (Pilihan Ganda &amp; Essay)</option>
                  </select>
                </div>
                <div class='col-sm-4 col-xs-12 quiz-pengetahuan-only' style='margin-bottom:10px;'>
                  <label style='font-size:12px;'>Waktu Mulai Soal <small class='text-muted'>(jam isi sendiri)</small></label>
                  <div style='display:flex; gap:4px;'>
                    <input type='date' name='quiz_tanggal_mulai' id='input_quiz_tanggal_mulai' class='form-control input-sm' value='" . date('Y-m-d') . "' style='flex:1.2;'>
                    <input type='time' name='quiz_jam_mulai' id='input_quiz_jam_mulai' class='form-control input-sm' style='flex:1;'>
                  </div>
                </div>
                <div class='col-sm-4 col-xs-12 quiz-pengetahuan-only' style='margin-bottom:10px;'>
                  <label style='font-size:12px;'>Waktu Tutup Soal <small class='text-muted'>(tidak bisa diakses lagi)</small></label>
                  <div style='display:flex; gap:4px;'>
                    <input type='date' name='quiz_tanggal_selesai' id='input_quiz_tanggal_selesai' class='form-control input-sm' value='" . date('Y-m-d') . "' style='flex:1.2;'>
                    <input type='time' name='quiz_jam_selesai' id='input_quiz_jam_selesai' class='form-control input-sm' style='flex:1;'>
                  </div>
                </div>
                <div class='col-sm-4 col-xs-12 quiz-pengetahuan-only' style='margin-bottom:10px;'>
                  <label style='font-size:12px;'>Waktu Pengerjaan (Menit) <span style='color:red;'>*</span></label>
                  <input type='number' name='quiz_durasi' id='input_quiz_durasi' class='form-control input-sm' value='30' min='1' max='300'>
                </div>
              </div>

              <div id='wrap_quiz_pengetahuan'>

              <!-- Panel Upload Template Excel Pilihan Ganda -->
              <div id='panel_excel_pg' style='background:#fff; border:1px solid #cfe7d5; border-radius:6px; padding:10px 12px; margin-bottom:10px;'>
                <div style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:6px;'>
                  <label style='margin:0; font-size:12px; color:#166534;'><i class='fa fa-check-square-o'></i> <b>Upload Template Excel Pilihan Ganda (.xlsx)</b></label>
                  <a href='export_template_quiz.php?jenis=pg' class='btn btn-success btn-xs'>
                    <i class='fa fa-download'></i> Download Template PG
                  </a>
                </div>
                <input type='file' name='file_instrumen_pg' id='input_file_pg' class='form-control input-sm' accept='.xlsx'>
                <small class='help-block' style='margin:4px 0 0 0; color:#555;'>
                  Kolom wajib: <code>NO, PERTANYAAN, PILIHAN_A, PILIHAN_B, PILIHAN_C, PILIHAN_D, PILIHAN_E, KUNCI_JAWABAN</code>
                </small>
              </div>

              <!-- Panel Upload Template Excel Essay -->
              <div id='panel_excel_essai' style='display:none; background:#fff; border:1px solid #f2dfc0; border-radius:6px; padding:10px 12px; margin-bottom:10px;'>
                <div style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:6px;'>
                  <label style='margin:0; font-size:12px; color:#9a3412;'><i class='fa fa-pencil-square-o'></i> <b>Upload Template Excel Essay (.xlsx)</b></label>
                  <a href='export_template_quiz.php?jenis=essai' class='btn btn-warning btn-xs'>
                    <i class='fa fa-download'></i> Download Template Essay
                  </a>
                </div>
                <input type='file' name='file_instrumen_essai' id='input_file_essai' class='form-control input-sm' accept='.xlsx'>
                <small class='help-block' style='margin:4px 0 0 0; color:#555;'>
                  Kolom wajib: <code>NO, PERTANYAAN_ESSAY</code>
                </small>
              </div>

              <div style='border-top:1px dashed #b9d1ea; padding-top:10px;'>
                <div style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:8px;'>
                  <span style='font-size:12.5px; font-weight:600; color:#1f4e79;'>
                    <i class='fa fa-list-ol'></i> Atau Tambah Soal Manual
                    <span id='quiz_count_badge' class='label label-primary' style='margin-left:4px;'>0 PG · 0 Essai</span>
                  </span>
                  <div style='display:flex; gap:6px; flex-wrap:wrap;'>
                    <button type='button' id='btn_add_soal_pg' class='btn btn-success btn-xs'><i class='fa fa-plus'></i> Tambah Soal PG (A-E)</button>
                    <button type='button' id='btn_add_soal_essai' class='btn btn-warning btn-xs' style='display:none;'><i class='fa fa-plus'></i> Tambah Soal Essai</button>
                  </div>
                </div>
                <div id='quiz_builder_list'></div>
              </div>
              </div>

              <!-- Panel Materi / Kriteria Penilaian Keterampilan -->
              <div id='wrap_instrumen_keterampilan' style='display:none; background:#fff; border:1px solid #cbd5e1; border-radius:6px; padding:10px 12px;'>
                <div style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:8px;'>
                  <label style='margin:0; font-size:12.5px; color:#1e293b;'><i class='fa fa-list-ul'></i> <b>Materi / Aspek Penilaian Keterampilan</b></label>
                  <button type='button' id='btn_add_keterampilan_item' class='btn btn-success btn-xs'>
                    <i class='fa fa-plus'></i> Tambah Materi / Aspek
                  </button>
                </div>
                <div id='keterampilan_items_list'>
                  <div class='input-group input-group-sm keterampilan-item-row' style='margin-bottom:6px;'>
                    <input type='text' name='keterampilan_materi[]' class='form-control' placeholder='Contoh: Praktik membuat jurnal penyesuaian...'>
                    <span class='input-group-btn'>
                      <button type='button' class='btn btn-danger btn-hapus-keterampilan-item' title='Hapus'><i class='fa fa-trash'></i></button>
                    </span>
                  </div>
                </div>
                <small class='help-block' style='margin:4px 0 0 0; color:#64748b;'>Tambahkan satu atau lebih materi/aspek praktik sesuai kebutuhan penilaian keterampilan.</small>
              </div>
            </div>
          </td>
        </tr>
                                    </tbody>
                                    </table>
                                  </div>
                                </div>
                                <div class='box-footer'>
                                      <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                                      
                                    </div>
                                </form>
                              </div>";

  // <!-- Container grid dengan margin dan padding yang seragam -->
  echo "<div class='container' style='max-width: 200px; padding: 10px;'>
  <style>
    @media (min-width: 1024px) { .container { margin: 10px; } }
    @media (max-width: 1024px) { .container { margin: 10px auto; } }
  </style>
</div>
  </div>
</div>
                  <div class='table-responsive'>
                  <table id='example' class='table table-bordered table-striped text-center'>
                    <thead>
                      <tr>
                        <th style='width:20px'>No</th>
                        <th>Hari</th>
                        <th style='width:90px'>Tanggal</th>
                        <th style='width:90px'>Dari Jam Ke</th>
                        <th style='width:70px'>Sampai Jam Ke</th>
                        <th style='width:200px' align=center>Guru</th>
                        <th style='width:200px'>CP</th>
                        <th style='width:220px'>Tujuan Pembelajaran</th>
                        <th style='width:70px'>Pertemuan</th>
                        <th style='width:220px'>Materi</th>
                        <th style='width:145px'>Status</th>";
  if ($_SESSION['level'] != 'kepala') {
    echo "<th>Action</th>";
  }
  echo "</tr>
                    </thead>
                    <tbody>";
  // $tampil = mysql_query("SELECT * FROM rb_journal_list where kodejdwl='$_GET[id]' ORDER BY id_journal DESC");
  // $no = 1;
  // $today = date('Y-m-d');

  // Cek tanggal-tanggal yang sudah ada absensi siswa untuk jadwal ini
  $kodejdwl_cur = mysql_real_escape_string($_GET['id']);
  $absen_dates = array();
  $q_absen = mysql_query("SELECT DISTINCT tanggal FROM rb_absensi_siswa WHERE kodejdwl='$kodejdwl_cur'");
  if ($q_absen) {
    while ($at = mysql_fetch_array($q_absen)) {
      $absen_dates[$at['tanggal']] = true;
    }
  }

  // Cek agenda-agenda yang sudah memiliki poin kinerja guru (menandakan absensi sudah terisi)
  $poin_journals = array();
  $q_poin = mysql_query("SELECT DISTINCT pk.id_journal FROM rb_guru_poin_kinerja pk 
                         JOIN rb_journal_list jl ON pk.id_journal = jl.id_journal 
                         WHERE jl.kodejdwl='$kodejdwl_cur'");
  if ($q_poin) {
    while ($pj = mysql_fetch_array($q_poin)) {
      $poin_journals[$pj['id_journal']] = true;
    }
  }

  $tampil = mysql_query("SELECT jl.*, g.nama_guru, kpd.capaian_pembelajaran AS kp_cp
                      FROM rb_journal_list jl 
                      LEFT JOIN rb_guru g ON jl.users = g.nip 
                      LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON jl.id_kerangka_detail = kpd.id_detail
                      WHERE jl.kodejdwl='$_GET[id]' 
                      ORDER BY jl.tanggal ASC");
  $no = 1;
  $Pertemuan = 1; // ⬅️ Pindahkan ke luar loop utama
  $today = date('Y-m-d');
  $row_count = 0;

  if (mysql_num_rows($tampil) == 0) {
    echo "<tr><td colspan='12' style='text-align:center;'>Tidak ada data</td></tr>";
  } else {

    while ($r = mysql_fetch_array($tampil)) {

      if ($r['id_parent_journal'] == NULL || $r['id_parent_journal'] == '') {
        // Cek apakah data utama atau sub-datanya sudah ada absen
        $hasAbsen = (!empty($absen_dates[$r['tanggal']]) || !empty($poin_journals[$r['id_journal']]));
        if (!$hasAbsen) {
          $cekSubQ = mysql_query("SELECT id_journal, tanggal FROM rb_journal_list WHERE id_parent_journal='{$r['id_journal']}'");
          if ($cekSubQ) {
            while ($subRow = mysql_fetch_array($cekSubQ)) {
              if (!empty($absen_dates[$subRow['tanggal']]) || !empty($poin_journals[$subRow['id_journal']])) {
                $hasAbsen = true;
                break;
              }
            }
          }
        }
        $hasAbsenSelf = (!empty($absen_dates[$r['tanggal']]) || !empty($poin_journals[$r['id_journal']]));

        // Cek filter tanggal
        $r_tgl_ymd = !empty($r['tanggal']) ? date('Y-m-d', strtotime(str_replace('/', '-', $r['tanggal']))) : '';
        $show_parent = empty($filter_tgl_ymd) || ($r['tanggal'] == $filter_tgl) || ($r_tgl_ymd == $filter_tgl_ymd);

        // Status pelaksanaan
        $isTidakMengajar = (isset($r['status_pelaksanaan']) && $r['status_pelaksanaan'] === 'tidak_terlaksana');
        if ($isTidakMengajar) {
          $ket_lbl = !empty($r['keterangan_tidak_mengajar']) ? htmlspecialchars($r['keterangan_tidak_mengajar']) : 'Tidak Mengajar';
          $alasan_lbl = !empty($r['alasan_tidak_mengajar']) ? "<small style='display:block; color:#555; margin-top:3px; line-height:1.25;'><em>" . nl2br(htmlspecialchars($r['alasan_tidak_mengajar'])) . "</em></small>" : "";
          $statusHtml = "<span class='label label-danger' style='display:inline-block;'><i class='fa fa-times-circle'></i> Tidak Terlaksana</span>
                         <div style='margin-top:3px; font-size:12px;'><b>$ket_lbl</b>$alasan_lbl</div>";
        } elseif ($hasAbsenSelf) {
          $statusHtml = "<span class='label label-success' style='display:inline-block;'><i class='fa fa-check-circle'></i> Terlaksana</span>";
        } else {
          $statusHtml = "<span class='label label-default' style='display:inline-block;'>Belum Absen</span>";
        }

        // Dropdown tunggal Quiz CBT / File Instrumen (diletakkan di kolom Aksi)
        $quizDropdownHtml = '';
        if (!empty($r['id_quiz_ujian']) || !empty($r['file_instrumen'])) {
          $kode_kls_q = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
          $jn_lbl = 'Quiz';
          $jn_btn = 'btn-info';
          if (!empty($r['jenis_nilai_quiz'])) {
            $jn_lbl = ($r['jenis_nilai_quiz'] === 'keterampilan') ? 'Keterampilan' : 'Pengetahuan';
            $jn_btn = ($r['jenis_nilai_quiz'] === 'keterampilan') ? 'btn-warning' : 'btn-primary';
          }
          $quizDropdownHtml .= "<div class='btn-group dropup btn-block' style='margin:0;'>";
          $quizDropdownHtml .= "<button type='button' class='btn $jn_btn btn-xs btn-block dropdown-toggle' data-toggle='dropdown' aria-haspopup='true' aria-expanded='false' style='width:100%;'><i class='fa fa-laptop'></i> $jn_lbl <span class='caret'></span></button>";
          $quizDropdownHtml .= "<ul class='dropdown-menu dropdown-menu-right' style='min-width:155px; font-size:12px;'>";
          if (!empty($r['id_quiz_ujian'])) {
            $idq_cur = (int)$r['id_quiz_ujian'];
            $url_soal_q = "index.php?view=soal&act=semuasoal&jdwl=" . urlencode($_GET['id']) . "&idsoal=$idq_cur&kode_kelas=" . urlencode($kode_kls_q) . "&kd=" . urlencode($d['kode_pelajaran']);
            $thn_q_url = (isset($_GET['tahun']) && $_GET['tahun'] !== '') ? $_GET['tahun'] : (isset($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
            $url_jwb_q  = "index.php?view=remedial&tab=jawaban_quiz&tahun=" . urlencode($thn_q_url) . "&jdwl=" . urlencode($_GET['id']) . "&id_quiz=$idq_cur";
            $quizDropdownHtml .= "<li><a href='$url_soal_q' target='_blank' rel='noopener'><i class='fa fa-laptop text-primary'></i> Soal CBT</a></li>";
            $quizDropdownHtml .= "<li><a href='$url_jwb_q' target='_blank' rel='noopener'><i class='fa fa-check-square-o text-success'></i> Jawaban</a></li>";
          }
          $quizDropdownHtml .= "</ul></div>";
        }

        // Data utama
        if ($show_parent) {
          $materi_preview = preg_replace('/\s+/', ' ', implode(', ', array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$r['materi'])), 'strlen')));
          echo "<tr>
              <td>{$no}</td>
              <td>{$r['hari']}</td>
              <td>" . tgl_indo($r['tanggal']) . "</td>
              <td align='center'>{$r['jam_ke']}</td>
              <td align='center'>{$r['sampai_jam_ke']}</td>
              <td align='center'>" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['nama_guru']) . "</td>
              <td style='text-align:left;'>" . (!empty($r['kp_cp']) ? nl2br(htmlspecialchars($r['kp_cp'])) : '-') . "</td>
              <td>{$r['tujuan_pembelajaran']}</td>
              <td>{$Pertemuan}</td>
              <td style='text-align:left;'>" . nl2br(htmlspecialchars($r['materi'])) . "</td>
              <td style='text-align:center;'>$statusHtml</td>";

          if ($_SESSION['level'] != 'kepala') {
            $absenLink = "index.php?view=absensiswa&act=tampilabsen&id=$d[kode_kelas]&kd=$d[kode_pelajaran]&idjr={$_GET['id']}&tgl={$r['tanggal']}&jam={$r['jam_ke']}&id_journal={$r['id_journal']}&tahun={$_GET['tahun']}";
            $fileLink = "";
            if (!empty($r['file']) && file_exists($r['file'])) {
              $fileLink = "<a class='btn btn-info btn-xs' title='Lihat File' href='{$r['file']}' target='_blank'><span class='glyphicon glyphicon-file'></span> File</a> ";
            }

            $kode_kls = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
            $thn_akd = !empty($_GET['tahun']) ? $_GET['tahun'] : (!empty($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
            $del_tgl_param = !empty($filter_tgl_ymd) ? "&tanggal=" . urlencode($filter_tgl_ymd) : "";

            if ($hasAbsen) {
              $btnHapus = "<a class='btn btn-danger btn-xs' title='Tidak dapat dihapus (Sudah ada absensi)' href='javascript:void(0)' onclick='Swal.fire(\"Peringatan\", \"Agenda tidak dapat dihapus karena sudah ada data absensi siswa dan poin kinerja. Silakan gunakan fitur Edit.\", \"warning\");'><span class='glyphicon glyphicon-remove'>Hapus</span></a>";
            } else {
              $delLink = "index.php?view=journalguru&act=lihat&id={$_GET['id']}&tahun={$thn_akd}&kode_kelas={$kode_kls}&hapus={$r['id_journal']}&tgl={$r['tanggal']}{$del_tgl_param}";
              $btnHapus = "<a class='btn btn-danger btn-xs' title='Hapus Data' href='$delLink' onclick=\"return confirm('Apakah Anda yakin ingin menghapus agenda ini?');\"><span class='glyphicon glyphicon-remove'>Hapus</span></a>";
            }

            if ($hasAbsenSelf && !$isTidakMengajar) {
              $btnAbsen = "<a class='btn btn-success btn-xs' title='Pertemuan sudah Terlaksana — Buka Absensi Siswa' href='$absenLink'><span class='glyphicon glyphicon-edit'></span> Absen</a>";
            } elseif ($isTidakMengajar && !$can_edit_status_absen) {
              $btnAbsen = "<button type='button' class='btn btn-default btn-xs' title='Status sudah dikunci. Hubungi Waka Kurikulum untuk mengubah.' onclick='Swal.fire(\"Status Terkunci\", \"Status Tidak Terlaksana tidak dapat diubah dari akun guru. Silakan hubungi Waka Kurikulum melalui menu Aktivitas Pembelajaran.\", \"info\");'><i class='fa fa-lock'></i> Terkunci</button>";
            } else {
              $btnAbsen = "<button type='button' class='btn " . ($isTidakMengajar ? "btn-warning" : "btn-success") . " btn-xs btn-konfirmasi-absen' title='Absen / Konfirmasi Pelaksanaan'"
                        . " data-id-journal='" . (int)$r['id_journal'] . "'"
                        . " data-url='" . htmlspecialchars($absenLink, ENT_QUOTES, 'UTF-8') . "'"
                        . " data-tanggal='" . htmlspecialchars($r['hari'] . ', ' . tgl_indo($r['tanggal']), ENT_QUOTES, 'UTF-8') . "'"
                        . " data-jam='" . htmlspecialchars($r['jam_ke'] . (!empty($r['sampai_jam_ke']) ? ' - ' . $r['sampai_jam_ke'] : ''), ENT_QUOTES, 'UTF-8') . "'"
                        . " data-materi='" . htmlspecialchars($materi_preview, ENT_QUOTES, 'UTF-8') . "'"
                        . " data-status='" . htmlspecialchars((string)$r['status_pelaksanaan'], ENT_QUOTES, 'UTF-8') . "'"
                        . " data-ket='" . htmlspecialchars((string)$r['keterangan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                        . " data-alasan='" . htmlspecialchars((string)$r['alasan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                        . " data-has-absen='" . ($hasAbsenSelf ? '1' : '0') . "'"
                        . "><span class='glyphicon glyphicon-edit'></span> Absen</button>";
            }

            echo "<td style='width:140px; vertical-align:middle;'>
                      <div style='display:flex; flex-direction:column; gap:4px; min-width:120px;'>
                        $fileLink
                        $btnAbsen
                        <div style='display:flex; gap:4px;'>
                          <a class='btn btn-success btn-xs' style='flex:1;' title='Edit Data' href='index.php?view=journalguru&act=edit&id={$r['id_journal']}&jdwl={$_GET['id']}'><span class='glyphicon glyphicon-edit'></span> Edit</a>
                          <span style='flex:1; display:flex;'>$btnHapus</span>
                        </div>
                        $quizDropdownHtml
                        <a class='btn btn-default btn-xs' style='width:100%; font-weight:600;' title='Rekap Semua Nilai (Sikap, Pengetahuan, Keterampilan)' href='index.php?view=journalguru&act=rekapnilai&jdwl={$_GET['id']}&id_journal={$r['id_journal']}&tahun={$thn_akd}&kode_kelas={$kode_kls}'><i class='fa fa-bar-chart'></i> Rekap Nilai</a>
                      </div>
                  </td>";
          }
          echo "</tr>";
          $no++;
          $row_count++;
        }

        $Pertemuan++; // ⬅️ Increment setelah data utama dihitung

        // Sub-data
        $tampilSub = mysql_query("SELECT jl.*, g.nama_guru, kpd.capaian_pembelajaran AS kp_cp
          FROM rb_journal_list jl 
          LEFT JOIN rb_guru g ON jl.users = g.nip 
          LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON jl.id_kerangka_detail = kpd.id_detail
          WHERE id_parent_journal = '{$r['id_journal']}'
          ORDER BY jl.tanggal ASC, jl.jam_ke ASC");

        while ($sub = mysql_fetch_array($tampilSub)) {
          $hasAbsenSub = (!empty($absen_dates[$sub['tanggal']]) || !empty($poin_journals[$sub['id_journal']]));
          $sub_tgl_ymd = !empty($sub['tanggal']) ? date('Y-m-d', strtotime(str_replace('/', '-', $sub['tanggal']))) : '';
          $show_sub = empty($filter_tgl_ymd) || ($sub['tanggal'] == $filter_tgl) || ($sub_tgl_ymd == $filter_tgl_ymd);

          if ($show_sub) {
            $isTidakMengajarSub = (isset($sub['status_pelaksanaan']) && $sub['status_pelaksanaan'] === 'tidak_terlaksana');
            if ($isTidakMengajarSub) {
              $ket_lbl_s = !empty($sub['keterangan_tidak_mengajar']) ? htmlspecialchars($sub['keterangan_tidak_mengajar']) : 'Tidak Mengajar';
              $alasan_lbl_s = !empty($sub['alasan_tidak_mengajar']) ? "<small style='display:block; color:#555; margin-top:3px; line-height:1.25;'><em>" . nl2br(htmlspecialchars($sub['alasan_tidak_mengajar'])) . "</em></small>" : "";
              $statusHtmlSub = "<span class='label label-danger' style='display:inline-block;'><i class='fa fa-times-circle'></i> Tidak Terlaksana</span>
                                <div style='margin-top:3px; font-size:12px;'><b>$ket_lbl_s</b>$alasan_lbl_s</div>";
            } elseif ($hasAbsenSub) {
              $statusHtmlSub = "<span class='label label-success' style='display:inline-block;'><i class='fa fa-check-circle'></i> Terlaksana</span>";
            } else {
              $statusHtmlSub = "<span class='label label-default' style='display:inline-block;'>Belum Absen</span>";
            }

            $quizDropdownSub = '';
            if (!empty($sub['id_quiz_ujian']) || !empty($sub['file_instrumen'])) {
              $kode_kls_qs = !empty($_GET['kode_kelas']) ? $_GET['kode_kelas'] : $d['kode_kelas'];
              $jn_lbl_s = 'Quiz';
              $jn_btn_s = 'btn-info';
              if (!empty($sub['jenis_nilai_quiz'])) {
                $jn_lbl_s = ($sub['jenis_nilai_quiz'] === 'keterampilan') ? 'Keterampilan' : 'Pengetahuan';
                $jn_btn_s = ($sub['jenis_nilai_quiz'] === 'keterampilan') ? 'btn-warning' : 'btn-primary';
              }
              $quizDropdownSub .= "<div class='btn-group dropup btn-block' style='margin:0;'>";
              $quizDropdownSub .= "<button type='button' class='btn $jn_btn_s btn-xs btn-block dropdown-toggle' data-toggle='dropdown' aria-haspopup='true' aria-expanded='false' style='width:100%;'><i class='fa fa-laptop'></i> $jn_lbl_s <span class='caret'></span></button>";
              $quizDropdownSub .= "<ul class='dropdown-menu dropdown-menu-right' style='min-width:155px; font-size:12px;'>";
              if (!empty($sub['id_quiz_ujian'])) {
                $idq_sub = (int)$sub['id_quiz_ujian'];
                $url_soal_qs = "index.php?view=soal&act=semuasoal&jdwl=" . urlencode($_GET['id']) . "&idsoal=$idq_sub&kode_kelas=" . urlencode($kode_kls_qs) . "&kd=" . urlencode($d['kode_pelajaran']);
                $thn_qs_url = (isset($_GET['tahun']) && $_GET['tahun'] !== '') ? $_GET['tahun'] : (isset($d['id_tahun_akademik']) ? $d['id_tahun_akademik'] : '');
                $url_jwb_qs  = "index.php?view=remedial&tab=jawaban_quiz&tahun=" . urlencode($thn_qs_url) . "&jdwl=" . urlencode($_GET['id']) . "&id_quiz=$idq_sub";
                $quizDropdownSub .= "<li><a href='$url_soal_qs' target='_blank' rel='noopener'><i class='fa fa-laptop text-primary'></i> Soal CBT</a></li>";
                $quizDropdownSub .= "<li><a href='$url_jwb_qs' target='_blank' rel='noopener'><i class='fa fa-check-square-o text-success'></i> Jawaban</a></li>";
              }
              $quizDropdownSub .= "</ul></div>";
            }

            $materi_preview_sub = preg_replace('/\s+/', ' ', implode(', ', array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$sub['materi'])), 'strlen')));
            $sub_no_col = $show_parent ? "" : $no;
            echo "<tr style='background-color: #f9f9f9;'>
                  <td>$sub_no_col</td>
                  <td>{$sub['hari']}</td>
                  <td>" . tgl_indo($sub['tanggal']) . "</td>
                  <td align='center'>{$sub['jam_ke']}</td>
                  <td align='center'>{$sub['sampai_jam_ke']}</td>
                  <td align='center'>" . (!empty($sub['pengganti']) ? $sub['pengganti'] : $sub['nama_guru']) . "</td>
                  <td style='text-align:left;'>" . (!empty($sub['kp_cp']) ? nl2br(htmlspecialchars($sub['kp_cp'])) : '-') . "</td>
                  <td>{$sub['tujuan_pembelajaran']}</td>
                  <td>{$Pertemuan}</td>
                  <td style='text-align:left;'>" . nl2br(htmlspecialchars($sub['materi'])) . "</td>
                  <td style='text-align:center;'>$statusHtmlSub</td>";

            if ($_SESSION['level'] != 'kepala') {
              $absenLinkSub = "index.php?view=absensiswa&act=tampilabsen&id={$d['kode_kelas']}&kd={$d['kode_pelajaran']}&idjr={$_GET['id']}&tgl={$sub['tanggal']}&jam={$sub['jam_ke']}&id_journal={$sub['id_journal']}&tahun={$_GET['tahun']}";
              $fileLinkSub = "";
              if (!empty($sub['file']) && file_exists($sub['file'])) {
                $fileLinkSub = "<a class='btn btn-info btn-xs' title='Lihat File' href='{$sub['file']}' target='_blank'><span class='glyphicon glyphicon-file'></span> File</a> ";
              }

              $del_sub_tgl_param = !empty($filter_tgl_ymd) ? "&tanggal=" . urlencode($filter_tgl_ymd) : "";
              if ($hasAbsenSub) {
                $btnHapusSub = "<a class='btn btn-danger btn-xs' title='Tidak dapat dihapus (Sudah ada absensi)' href='javascript:void(0)' onclick='Swal.fire(\"Peringatan\", \"Agenda tidak dapat dihapus karena sudah ada data absensi siswa dan poin kinerja. Silakan gunakan fitur Edit.\", \"warning\");'><span class='glyphicon glyphicon-remove'>Hapus</span></a>";
              } else {
                $delLinkSub = "index.php?view=journalguru&act=lihat&id={$_GET['id']}&tahun={$thn_akd}&kode_kelas={$kode_kls}&hapus={$sub['id_journal']}&tgl={$sub['tanggal']}{$del_sub_tgl_param}";
                $btnHapusSub = "<a class='btn btn-danger btn-xs' title='Hapus Data' href='$delLinkSub' onclick=\"return confirm('Apakah Anda yakin ingin menghapus agenda ini?');\"><span class='glyphicon glyphicon-remove'>Hapus</span></a>";
              }

              if ($hasAbsenSub && !$isTidakMengajarSub) {
                $btnAbsenSub = "<a class='btn btn-success btn-xs' title='Pertemuan sudah Terlaksana — Buka Absensi Siswa' href='$absenLinkSub'><span class='glyphicon glyphicon-edit'></span> Absen</a>";
              } elseif ($isTidakMengajarSub && !$can_edit_status_absen) {
                $btnAbsenSub = "<button type='button' class='btn btn-default btn-xs' title='Status sudah dikunci. Hubungi Waka Kurikulum untuk mengubah.' onclick='Swal.fire(\"Status Terkunci\", \"Status Tidak Terlaksana tidak dapat diubah dari akun guru. Silakan hubungi Waka Kurikulum melalui menu Aktivitas Pembelajaran.\", \"info\");'><i class='fa fa-lock'></i> Terkunci</button>";
              } else {
                $btnAbsenSub = "<button type='button' class='btn " . ($isTidakMengajarSub ? "btn-warning" : "btn-success") . " btn-xs btn-konfirmasi-absen' title='Absen / Konfirmasi Pelaksanaan'"
                             . " data-id-journal='" . (int)$sub['id_journal'] . "'"
                             . " data-url='" . htmlspecialchars($absenLinkSub, ENT_QUOTES, 'UTF-8') . "'"
                             . " data-tanggal='" . htmlspecialchars($sub['hari'] . ', ' . tgl_indo($sub['tanggal']), ENT_QUOTES, 'UTF-8') . "'"
                             . " data-jam='" . htmlspecialchars($sub['jam_ke'] . (!empty($sub['sampai_jam_ke']) ? ' - ' . $sub['sampai_jam_ke'] : ''), ENT_QUOTES, 'UTF-8') . "'"
                             . " data-materi='" . htmlspecialchars($materi_preview_sub, ENT_QUOTES, 'UTF-8') . "'"
                             . " data-status='" . htmlspecialchars((string)$sub['status_pelaksanaan'], ENT_QUOTES, 'UTF-8') . "'"
                             . " data-ket='" . htmlspecialchars((string)$sub['keterangan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                             . " data-alasan='" . htmlspecialchars((string)$sub['alasan_tidak_mengajar'], ENT_QUOTES, 'UTF-8') . "'"
                             . " data-has-absen='" . ($hasAbsenSub ? '1' : '0') . "'"
                             . "><span class='glyphicon glyphicon-edit'></span> Absen</button>";
              }

              echo "<td style='width:140px; vertical-align:middle;'>
                        <div style='display:flex; flex-direction:column; gap:4px; min-width:120px;'>
                          $fileLinkSub
                          $btnAbsenSub
                          <div style='display:flex; gap:4px;'>
                            <a class='btn btn-success btn-xs' style='flex:1;' title='Edit Data' href='index.php?view=journalguru&act=edit&id={$sub['id_journal']}&jdwl={$_GET['id']}'><span class='glyphicon glyphicon-edit'></span> Edit</a>
                            <span style='flex:1; display:flex;'>$btnHapusSub</span>
                          </div>
                          $quizDropdownSub
                        </div>
                    </td>";
            }
            echo "</tr>";
            if (!$show_parent) {
              $no++;
            }
            $row_count++;
          }

          $Pertemuan++; // ⬅️ Increment setiap sub-data juga
        }
      }
    }

    if ($row_count == 0) {
      $pesan_kosong = !empty($filter_tgl_ymd) 
        ? "Tidak ada data aktivitas pembelajaran pada tanggal " . tgl_indo($filter_tgl_ymd) . "."
        : "Tidak ada data";
      echo "<tr><td colspan='12' style='text-align:center;'>$pesan_kosong</td></tr>";
    }
  }


  echo "</tbody>
                  </table>
                  </div>
                </div>
            </div>";

  // Modal Konfirmasi Kehadiran / Ketidakhadiran Guru
  if ($_SESSION['level'] != 'kepala') {
    echo "
    <div class='modal fade' id='modalKonfirmasiAbsen' tabindex='-1' role='dialog' aria-labelledby='modalKonfirmasiAbsenLabel'>
      <div class='modal-dialog' role='document'>
        <div class='modal-content' style='border-radius:8px; overflow:hidden;'>
          <div class='modal-header' style='background:#3c8dbc; color:#fff;'>
            <button type='button' class='close' data-dismiss='modal' aria-label='Close' style='color:#fff; opacity:0.9;'><span>&times;</span></button>
            <h4 class='modal-title' id='modalKonfirmasiAbsenLabel'><i class='fa fa-check-square-o'></i> Konfirmasi Pelaksanaan Pembelajaran</h4>
          </div>
          <div class='modal-body'>
            <div style='background:#f4f8fb; border:1px solid #d6e4ee; border-radius:6px; padding:10px 14px; margin-bottom:14px; font-size:13px;'>
              <div><b>Tanggal:</b> <span id='ka_tanggal'>-</span> &nbsp;|&nbsp; <b>Jam ke-:</b> <span id='ka_jam'>-</span></div>
              <div style='margin-top:4px;'><b>Materi:</b> <span id='ka_materi'>-</span></div>
            </div>

            <div id='ka_info_sudah_absen' class='alert alert-success' style='display:none; padding:8px 12px; font-size:12.5px; margin-bottom:12px;'>
              <i class='fa fa-check-circle'></i> Absensi siswa pada pertemuan ini sudah terisi (<b>Terlaksana</b>).
            </div>

            <p style='margin-bottom:10px; font-weight:600;'>Apakah pembelajaran pada pertemuan ini dapat dilaksanakan?</p>

            <a id='btnLanjutAbsen' href='#' class='btn btn-success btn-block' style='padding:10px 14px; font-size:14px; font-weight:600; margin-bottom:8px;'>
              <i class='fa fa-check-circle'></i> Ya, Mengajar — Lanjut Absen Siswa
            </a>

            <button type='button' id='btnToggleTidakMengajar' class='btn btn-danger btn-block' style='padding:9px 14px; font-size:13.5px;'>
              <i class='fa fa-times-circle'></i> Tidak Dapat Mengajar (Sakit / Izin / Ada Keperluan)
            </button>

            <div id='formTidakMengajarWrap' style='display:none; margin-top:14px; padding-top:14px; border-top:1px dashed #ccc;'>
              <form id='formTidakMengajar' method='POST' action=''>
                <input type='hidden' name='id_journal_konfirmasi' id='ka_id_journal' value=''>
                <div class='form-group'>
                  <label style='display:block; margin-bottom:6px;'>Pilih Keterangan Ketidakhadiran <span style='color:red;'>*</span></label>
                  <div class='row' style='margin:0 -4px;'>
                    <div class='col-xs-4' style='padding:0 4px;'>
                      <label class='btn btn-default btn-block ka-radio-btn' style='padding:8px 4px; font-weight:600; border-radius:6px;'>
                        <input type='radio' name='keterangan_tidak_mengajar' value='Sakit' style='display:none;'> <i class='fa fa-medkit text-danger'></i> Sakit
                      </label>
                    </div>
                    <div class='col-xs-4' style='padding:0 4px;'>
                      <label class='btn btn-default btn-block ka-radio-btn' style='padding:8px 4px; font-weight:600; border-radius:6px;'>
                        <input type='radio' name='keterangan_tidak_mengajar' value='Izin' style='display:none;'> <i class='fa fa-envelope-o text-warning'></i> Izin
                      </label>
                    </div>
                    <div class='col-xs-4' style='padding:0 4px;'>
                      <label class='btn btn-default btn-block ka-radio-btn' style='padding:8px 4px; font-weight:600; border-radius:6px;'>
                        <input type='radio' name='keterangan_tidak_mengajar' value='Ada Keperluan' style='display:none;'> <i class='fa fa-briefcase text-primary'></i> Keperluan
                      </label>
                    </div>
                  </div>
                </div>
                <div class='form-group'>
                  <label for='ka_alasan'>Alasan / Keterangan Tambahan <small id='ka_alasan_req' class='text-muted'>(opsional untuk Sakit/Izin, wajib untuk Ada Keperluan)</small></label>
                  <textarea class='form-control' name='alasan_tidak_mengajar' id='ka_alasan' rows='3' placeholder='Contoh: Demam / menghadiri rapat dinas / urusan keluarga mendadak...'></textarea>
                </div>
                <div style='display:flex; gap:8px; flex-wrap:wrap;'>
                  <button type='submit' name='simpan_konfirmasi_tidak_mengajar' class='btn btn-danger' style='flex:1;'>
                    <i class='fa fa-save'></i> Simpan Konfirmasi
                  </button>
                  <button type='button' id='btnBatalKonfirmasi' class='btn btn-default' style='display:none;'>
                    <i class='fa fa-undo'></i> Batalkan Status
                  </button>
                </div>
              </form>
            </div>
          </div>
          <div class='modal-footer' style='padding:10px 15px;'>
            <button type='button' class='btn btn-default btn-sm' data-dismiss='modal'>Tutup</button>
          </div>
        </div>
      </div>
    </div>
    <style>
      .ka-radio-btn.active-ket {
        background-color: #d9534f !important;
        border-color: #d43f3a !important;
        color: #fff !important;
      }
      .ka-radio-btn.active-ket i { color: #fff !important; }
    </style>";
  }
} elseif ($_GET['act'] == 'rekapnilai') {
  $jdwl_rn = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
  $id_j_rn = isset($_GET['id_journal']) ? (int)$_GET['id_journal'] : 0;
  $thn_rn  = isset($_GET['tahun']) ? trim((string)$_GET['tahun']) : '';
  $kls_rn  = isset($_GET['kode_kelas']) ? trim((string)$_GET['kode_kelas']) : '';

  $q_jd = mysql_query("SELECT a.*, b.nama_kelas, c.namamatapelajaran, d.nama_guru
                       FROM rb_jadwal_pelajaran a
                       LEFT JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas
                       LEFT JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran
                       LEFT JOIN rb_guru d ON a.nip = d.nip
                       WHERE a.kodejdwl = '$jdwl_rn' LIMIT 1");
  $jd = $q_jd ? mysql_fetch_assoc($q_jd) : array();
  if ($kls_rn === '' && !empty($jd['kode_kelas'])) $kls_rn = $jd['kode_kelas'];
  if ($thn_rn === '' && !empty($jd['id_tahun_akademik'])) $thn_rn = $jd['id_tahun_akademik'];

  $q_jp = mysql_query("SELECT jl.*, kpd.capaian_pembelajaran AS kp_cp
                       FROM rb_journal_list jl
                       LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON jl.id_kerangka_detail = kpd.id_detail
                       WHERE jl.id_journal = '$id_j_rn' LIMIT 1");
  $jp = $q_jp ? mysql_fetch_assoc($q_jp) : array();
  $tp_lbl = !empty($jp['tujuan_pembelajaran']) ? $jp['tujuan_pembelajaran'] : '-';
  $cp_lbl = !empty($jp['kp_cp']) ? $jp['kp_cp'] : '-';

  // Kumpulkan seluruh tanggal pertemuan dalam grup sub-header (parent + sub-pertemuan / CP sama)
  $tgl_list_rn = array();
  $id_kd_rn = !empty($jp['id_kerangka_detail']) ? (int)$jp['id_kerangka_detail'] : 0;
  if ($id_kd_rn > 0) {
    $q_tg = mysql_query("SELECT DISTINCT tanggal FROM rb_journal_list WHERE kodejdwl='$jdwl_rn' AND (id_kerangka_detail='$id_kd_rn' OR id_journal='$id_j_rn' OR id_parent_journal='$id_j_rn')");
  } else {
    $q_tg = mysql_query("SELECT DISTINCT tanggal FROM rb_journal_list WHERE kodejdwl='$jdwl_rn' AND (id_journal='$id_j_rn' OR id_parent_journal='$id_j_rn')");
  }
  if ($q_tg) {
    while ($rtg = mysql_fetch_assoc($q_tg)) {
      if (!empty($rtg['tanggal'])) $tgl_list_rn[] = "'" . mysql_real_escape_string($rtg['tanggal']) . "'";
    }
  }

  $nilai_map_rn = array();
  if (!empty($tgl_list_rn)) {
    $in_tgl = implode(',', $tgl_list_rn);
    $q_ab = mysql_query("SELECT TRIM(nisn) AS nisn_k, nilai_sikap, nilai_pengetahuan, nilai_keterampilan
                         FROM rb_absensi_siswa
                         WHERE kodejdwl='$jdwl_rn' AND tanggal IN ($in_tgl)");
    if ($q_ab) {
      while ($rab = mysql_fetch_assoc($q_ab)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rab['nisn_k']));
        if ($nk === '') continue;
        if (!isset($nilai_map_rn[$nk])) {
          $nilai_map_rn[$nk] = array('sikap' => array(), 'pengetahuan' => array(), 'keterampilan' => array());
        }
        if ($rab['nilai_sikap'] !== '' && $rab['nilai_sikap'] !== null && is_numeric($rab['nilai_sikap']) && (float)$rab['nilai_sikap'] > 0) {
          $nilai_map_rn[$nk]['sikap'][] = (float)$rab['nilai_sikap'];
        }
        if ($rab['nilai_pengetahuan'] !== '' && $rab['nilai_pengetahuan'] !== null && is_numeric($rab['nilai_pengetahuan']) && (float)$rab['nilai_pengetahuan'] > 0) {
          $nilai_map_rn[$nk]['pengetahuan'][] = (float)$rab['nilai_pengetahuan'];
        }
        if ($rab['nilai_keterampilan'] !== '' && $rab['nilai_keterampilan'] !== null && is_numeric($rab['nilai_keterampilan']) && (float)$rab['nilai_keterampilan'] > 0) {
          $nilai_map_rn[$nk]['keterampilan'][] = (float)$rab['nilai_keterampilan'];
        }
      }
    }
  }

  $back_url_rn = "index.php?view=journalguru&act=lihat&id=" . urlencode($jdwl_rn) . "&tahun=" . urlencode($thn_rn) . "&kode_kelas=" . urlencode($kls_rn);
  echo "<div class='col-xs-12'>
          <div class='box box-primary'>
            <div class='box-header with-border' style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;'>
              <h3 class='box-title'><i class='fa fa-bar-chart'></i> Rekap Nilai (Sikap, Pengetahuan &amp; Keterampilan)</h3>
              <div style='display:flex; gap:6px;'>
                <button type='button' class='btn btn-danger btn-sm' id='btnExportRekapPDF'><i class='fa fa-file-pdf-o'></i> Export PDF</button>
                <a href='$back_url_rn' class='btn btn-warning btn-sm'><i class='fa fa-arrow-left'></i> Kembali</a>
              </div>
            </div>
            <div class='box-body'>
              <table class='table table-condensed table-bordered' style='margin-bottom:14px;'>
                <tr><th style='width:200px;'>Mata Pelajaran</th><td>" . htmlspecialchars(isset($jd['namamatapelajaran']) ? $jd['namamatapelajaran'] : '-') . "</td></tr>
                <tr><th>Kelas</th><td>" . htmlspecialchars(isset($jd['nama_kelas']) ? $jd['nama_kelas'] : '-') . "</td></tr>
                <tr><th>Capaian Pembelajaran (CP)</th><td>" . htmlspecialchars($cp_lbl) . "</td></tr>
                <tr><th>Tujuan Pembelajaran</th><td>" . htmlspecialchars($tp_lbl) . "</td></tr>
              </table>
              <div class='table-responsive'>
                <table id='tblRekapNilaiPDF' class='table table-bordered table-striped table-hover'>
                  <thead>
                    <tr style='background:#f4f6f9;'>
                      <th style='width:45px; text-align:center;'>No</th>
                      <th style='width:120px;'>NISN</th>
                      <th>Nama Siswa</th>
                      <th style='width:130px; text-align:center;'>Nilai Sikap</th>
                      <th style='width:150px; text-align:center;'>Nilai Pengetahuan</th>
                      <th style='width:150px; text-align:center;'>Nilai Keterampilan</th>
                      <th style='width:130px; text-align:center;'>Nilai Akhir</th>
                    </tr>
                  </thead>
                  <tbody>";
  $kls_esc = mysql_real_escape_string($kls_rn);
  $q_sw_rn = mysql_query("SELECT nisn, nama FROM rb_siswa WHERE kode_kelas='$kls_esc' AND status_siswa='Aktif' ORDER BY nama ASC");
  $no_rn = 1;
  if ($q_sw_rn && mysql_num_rows($q_sw_rn) > 0) {
    while ($sw = mysql_fetch_assoc($q_sw_rn)) {
      $nk = trim(str_replace(array("\r", "\n"), '', (string)$sw['nisn']));
      $m = isset($nilai_map_rn[$nk]) ? $nilai_map_rn[$nk] : array('sikap' => array(), 'pengetahuan' => array(), 'keterampilan' => array());
      $avg_sk = !empty($m['sikap']) ? round(array_sum($m['sikap']) / count($m['sikap'])) : null;
      $avg_pg = !empty($m['pengetahuan']) ? round(array_sum($m['pengetahuan']) / count($m['pengetahuan'])) : null;
      $avg_kt = !empty($m['keterampilan']) ? round(array_sum($m['keterampilan']) / count($m['keterampilan'])) : null;
      $parts = array();
      if ($avg_sk !== null) $parts[] = $avg_sk;
      if ($avg_pg !== null) $parts[] = $avg_pg;
      if ($avg_kt !== null) $parts[] = $avg_kt;
      $avg_all = !empty($parts) ? round(array_sum($parts) / count($parts)) : null;

      echo "<tr>
              <td style='text-align:center;'>$no_rn</td>
              <td>" . htmlspecialchars($sw['nisn']) . "</td>
              <td>" . htmlspecialchars($sw['nama']) . "</td>
              <td style='text-align:center;'>" . ($avg_sk !== null ? $avg_sk : '-') . "</td>
              <td style='text-align:center;'>" . ($avg_pg !== null ? $avg_pg : '-') . "</td>
              <td style='text-align:center;'>" . ($avg_kt !== null ? $avg_kt : '-') . "</td>
              <td style='text-align:center; font-weight:700;'>" . ($avg_all !== null ? $avg_all : '-') . "</td>
            </tr>";
      $no_rn++;
    }
  } else {
    echo "<tr><td colspan='7' style='text-align:center;'>Tidak ada data siswa.</td></tr>";
  }
  echo "          </tbody>
                </table>
              </div>
              <small class='help-block' style='margin-bottom:0; color:#64748b;'><b>Keterangan:</b> Nilai Akhir dihitung dari rata-rata komponen yang sudah terisi (Sikap, Pengetahuan, dan Keterampilan).</small>
            </div>
          </div>
        </div>
        <script src='https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'></script>
        <script src='https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js'></script>
        <script>
        (function(){
          var btn = document.getElementById('btnExportRekapPDF');
          if (!btn) return;
          btn.addEventListener('click', function(){
            if (!window.jspdf || !window.jspdf.jsPDF) {
              alert('Library PDF belum selesai dimuat. Coba beberapa detik lagi.');
              return;
            }
            var doc = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
            var mapel = " . json_encode(isset($jd['namamatapelajaran']) ? $jd['namamatapelajaran'] : '-') . ";
            var kelas = " . json_encode(isset($jd['nama_kelas']) ? $jd['nama_kelas'] : '-') . ";
            var cp    = " . json_encode($cp_lbl) . ";
            var tp    = " . json_encode($tp_lbl) . ";

            doc.setFontSize(14);
            doc.setFont(undefined, 'bold');
            doc.text('Rekap Nilai (Sikap, Pengetahuan & Keterampilan)', 14, 15);
            doc.setFontSize(10);
            doc.setFont(undefined, 'normal');
            doc.text('Mata Pelajaran', 14, 23);
            doc.text(': ' + mapel, 58, 23);
            doc.text('Kelas', 14, 28);
            doc.text(': ' + kelas, 58, 28);
            doc.text('Capaian Pembelajaran', 14, 33);
            doc.text(': ' + cp, 58, 33, { maxWidth: 138 });
            doc.text('Tujuan Pembelajaran', 14, 38);
            doc.text(': ' + tp, 58, 38, { maxWidth: 138 });

            doc.autoTable({
              html: '#tblRekapNilaiPDF',
              startY: 44,
              theme: 'grid',
              styles: { fontSize: 8.5, cellPadding: 2.2 },
              headStyles: { fillColor: [44, 62, 80], textColor: 255, halign: 'center' },
              columnStyles: {
                0: { halign: 'center', cellWidth: 10 },
                3: { halign: 'center' },
                4: { halign: 'center' },
                5: { halign: 'center' },
                6: { halign: 'center', fontStyle: 'bold' }
              }
            });

            var fname = ('Rekap_Nilai_' + mapel + '_' + kelas).replace(/[^a-zA-Z0-9_-]+/g, '_') + '.pdf';
            doc.save(fname);
          });
        })();
        </script>";
} elseif ($_GET['act'] == 'tambah') {
  if (isset($_POST['tambah'])) {
    if (empty($_POST['d']) || trim($_POST['d']) == '') {
      show_sweetalert_error('Peringatan!', 'Tanggal agenda wajib dipilih!');
    }
    $d = tgl_simpan($_POST['d']);
    $jdwl = mysql_real_escape_string($_POST['jdwl']);
    $hari = mysql_real_escape_string($_POST['c']);
    $tgl_d = mysql_real_escape_string($d);
    $jam_ke = mysql_real_escape_string($_POST['e']);
    $sampai_jam_ke = mysql_real_escape_string($_POST['ee']);
    $materi = mysql_real_escape_string($_POST['f']);
    $tujuan = isset($_POST['tujuan_pembelajaran']) ? mysql_real_escape_string($_POST['tujuan_pembelajaran']) : '';
    $nip_users = mysql_real_escape_string($_POST['nip_users']);

    mysql_query("INSERT INTO rb_journal_list (kodejdwl, hari, tanggal, jam_ke, sampai_jam_ke, materi, tujuan_pembelajaran, file, waktu_input, users, pengganti, id_parent_journal, id_kerangka_detail) VALUES('$jdwl','$hari','$tgl_d','$jam_ke','$sampai_jam_ke','$materi','$tujuan','','" . date('Y-m-d H:i:s') . "','$nip_users',NULL,NULL,NULL)");
    mysql_query("INSERT INTO rb_forum_topic VALUES (NULL,'$jdwl','$materi','$materi','" . date('Y-m-d H:i:s') . "')");
    echo "<script>document.location='index.php?view=journalguru&act=lihat&id=$jdwl';</script>";
    exit;
  }

  $e = mysql_fetch_array(mysql_query("SELECT * FROM rb_jadwal_pelajaran where kodejdwl='$_GET[jdwl]'"));
  $jam = mysql_num_rows(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='$_GET[jdwl]'")) + 1;
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Tujuan Belajar Mengajar</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                  <input type='hidden' name='jdwl' value='$_GET[jdwl]'>
                    <tr hidden><th width='140px' scope='row' hidden>Kelas</th>   <td hidden><select class='form-control' name='a' hidden>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    if ($e['kode_kelas'] == $a['kode_kelas']) {
      echo "<option value='$a[kode_kelas]' selected hidden>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr hidden><th scope='row' hidden>Mata Pelajaran</th>  <td hidden><select class='form-control' name='b' hidden>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e['kode_pelajaran'] == $a['kode_pelajaran']) {
      echo "<option value='$a[kode_pelajaran]' selected hidden>$a[namamatapelajaran]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                   
                    <tr>
                      <th scope='row'>Hari</th>
                      <td>
                          <select class='form-control' name='c' id='select_hari_agenda_2'>";
  if (!empty($hari_list)) {
    foreach ($hari_list as $hl) {
      echo "<option value='$hl'>$hl</option>";
    }
  } else {
    echo "<option value='Senin'>Senin</option>";
    echo "<option value='Selasa'>Selasa</option>";
    echo "<option value='Rabu'>Rabu</option>";
    echo "<option value='Kamis'>Kamis</option>";
    echo "<option value='Jumat'>Jumat</option>";
    echo "<option value='Sabtu'>Sabtu</option>";
  }
  echo "</select>
                      </td>
                    </tr>";

  if ($_SESSION['is_kurikulum']) {
    echo " <tr>
                        <th scope='row'>Pilih Guru</th>   
                        <td>
                        <small style='display: block; text-align: center; color: red;'>Pilih Nama Guru</small>
                            <select style='color: #ffff' class='selectpicker form-control' name='nip_users' data-live-search='true' data-show-subtext='true'>";
    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
    while ($g = mysql_fetch_array($guru)) {
      echo "<option value='$g[nip]'>$g[nama_guru]</option>";
    }
    echo "</select>
                                    </td>
                                </tr>";
  } else {
    echo "<input type='hidden' class='form-control' value='$_SESSION[id]' name='nip_users'>";
  }

  echo " <tr>
            <th scope='row'>Tanggal <span style='color: red;'>*</span></th>  
            <td>
              <input type='text' style='border-radius:0px; padding-left:12px; background-color: #fff; cursor: pointer;' class='datepicker form-control' value='' placeholder='-- Pilih Tanggal Agenda --' name='d' data-date-format='dd-mm-yyyy' autocomplete='off' readonly='readonly' required>
              <small class='help-block' style='color: #8a6d3b; margin-top: 5px;'>
                <i class='fa fa-info-circle'></i> Tanggal yang dapat dipilih hanya tanggal yang sesuai dengan jadwal mengajar yang diatur oleh <strong>Kurikulum</strong>. Jika terdapat ketidaksesuaian jadwal, silakan hubungi pihak Kurikulum.
              </small>
            </td>
          </tr>
                    <tr><th scope='row'>Dari Jam Ke-</th>  <td><input type='number' class='form-control' value='$jam' name='e'></td></tr>
                    <tr><th scope='row'>Sampai Jam Ke-</th>  <td><input type='number' class='form-control' value='$sampai_jam_ke' name='ee'></td></tr>
                    <tr><th scope='row'>Materi</th>  <td><textarea style='height:80px' class='form-control' name='f'></textarea></td></tr>
                    <tr>
                        <th scope='row'>Tujuan Pembelajaran</th>
                        
                    </tr>
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                    <a href='index.php?view=journalguru&act=lihat&id=$e[kodejdwl]'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                  </div>
              </form>
            </div>";

} elseif ($_GET['act'] == 'edit') {
  // if (isset($_POST[update])) {
  //   $d = tgl_simpan($_POST[d]);
  //   mysql_query("UPDATE rb_journal_list SET hari = '$_POST[c]',
  //                                               tanggal = '$d',
  //                                               jam_ke = '$_POST[e]',
  //                                               materi = '$_POST[f]',
  //                                               keterangan = '$_POST[g]',
  //                                               users = '$_POST[nip_users]' where id_journal='$_POST[id]'");
  //   echo "<script>document.location='index.php?view=journalguru&act=lihat&id=$_POST[jdwl]';</script>";
  // }
  if (isset($_POST['update'])) {
    if (empty($_POST['d']) || trim($_POST['d']) == '') {
      show_sweetalert_error('Peringatan!', 'Tanggal agenda wajib dipilih!');
    }
    // Konversi tanggal
    $d = tgl_simpan($_POST['d']);

    // Tentukan direktori tujuan
    $target_dir = "files/";

    // Ambil file lama dari database
    $query_file = mysql_query("SELECT file FROM rb_journal_list WHERE id_journal = '$_POST[id]'");
    $data_file = mysql_fetch_assoc($query_file);
    $old_file = $data_file['file'];

    // Cek apakah ada file baru diunggah
    if (isset($_FILES['file']) && $_FILES['file']['name'] != '') {
      
      if ($_FILES['file']['error'] == UPLOAD_ERR_INI_SIZE || $_FILES['file']['error'] == UPLOAD_ERR_FORM_SIZE || $_FILES['file']['size'] > 2 * 1024 * 1024) {
        show_sweetalert_error('Upload Gagal!', 'Ukuran file terlalu besar! Maksimal 2MB.');
      }

      if ($_FILES['file']['size'] > 0 && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
        $new_file_name = basename($_FILES['file']['name']);
        $target_file = $target_dir . $new_file_name;

        // Pastikan direktori ada
        if (!file_exists($target_dir)) {
          mkdir($target_dir, 0777, true);
        }

        // 🔒 Validasi Ekstensi file
        $allowed_ext = array('png', 'jpg', 'jpeg', 'pdf', 'doc', 'docx');
        $file_ext = strtolower(pathinfo($new_file_name, PATHINFO_EXTENSION));

        if (is_video_or_audio_file($new_file_name, $_FILES['file']['tmp_name']) || !in_array($file_ext, $allowed_ext)) {
          show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Format yang diizinkan: Foto (PNG, JPG), PDF, atau Word.');
        }

        // Hapus file lama jika ada
        if (!empty($old_file) && file_exists($old_file)) {
          unlink($old_file);
        }

        // Pindahkan file baru ke direktori tujuan
        if (move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
          echo "File berhasil diunggah ke: $target_file<br>";
        } else {
          show_sweetalert_error('Upload Gagal!', 'Gagal mengunggah file. Format atau file tidak sesuai!');
        }
      } else {
          $target_file = $old_file;
      }
    } else {
      // Jika tidak ada file baru, tetap pakai file lama
      $target_file = $old_file;
    }

    // Query update
    $id_parent_journal = empty($_POST['id_parent_journal']) ? "NULL" : "'" . mysql_real_escape_string($_POST['id_parent_journal']) . "'";
    $hari = mysql_real_escape_string($_POST['c']);
    $tgl_d = mysql_real_escape_string($d);
    $jam_ke = mysql_real_escape_string($_POST['e']);
    $sampai_jam_ke = mysql_real_escape_string($_POST['ee']);
    $materi = mysql_real_escape_string($_POST['f']);
    $tujuan = mysql_real_escape_string($_POST['tujuan_pembelajaran']);
    $target_file_escaped = mysql_real_escape_string($target_file);
    $nip_users = mysql_real_escape_string($_POST['nip_users']);
    $id_journal_post = mysql_real_escape_string($_POST['id']);
    $jenis_nilai_upd_sql = "";
    $jenis_nilai_upd_sql = "";
    if (isset($_POST['jenis_nilai_quiz']) && in_array($_POST['jenis_nilai_quiz'], array('pengetahuan', 'keterampilan'))) {
      $jn_upd_esc = mysql_real_escape_string($_POST['jenis_nilai_quiz']);
      $jenis_nilai_upd_sql .= ", jenis_nilai_quiz = '$jn_upd_esc'";
    }
    if (!empty($_POST['id_kerangka_detail'])) {
      $id_kd_upd = (int)$_POST['id_kerangka_detail'];
      $jenis_nilai_upd_sql .= ", id_kerangka_detail = '$id_kd_upd'";
    }

    $e_abs_chk = mysql_fetch_array(mysql_query("SELECT kodejdwl, tanggal FROM rb_journal_list WHERE id_journal = '$id_journal_post'"));
    if ($e_abs_chk) {
      $q_abs_cnt = mysql_query("SELECT COUNT(*) AS jml FROM rb_absensi_siswa WHERE kodejdwl = '" . mysql_real_escape_string($e_abs_chk['kodejdwl']) . "' AND tanggal = '" . mysql_real_escape_string($e_abs_chk['tanggal']) . "'");
      $r_abs_cnt = $q_abs_cnt ? mysql_fetch_assoc($q_abs_cnt) : array('jml' => 0);
      if ((int)$r_abs_cnt['jml'] > 0) {
        $tgl_d = $e_abs_chk['tanggal'];
      }
    }

    $query = "UPDATE rb_journal_list SET 
                hari = '$hari',
                tanggal = '$tgl_d',
                jam_ke = '$jam_ke',
                sampai_jam_ke = '$sampai_jam_ke',
                materi = '$materi',
                users = '$nip_users',
                tujuan_pembelajaran = '$tujuan',
                id_parent_journal = $id_parent_journal,
                file = '$target_file_escaped'
                $jenis_nilai_upd_sql
              WHERE id_journal = '$id_journal_post'";

    // Eksekusi query
    if (mysql_query($query)) {
      show_sweetalert_success('Berhasil!', 'Data berhasil diperbarui!', 'index.php?view=journalguru&act=lihat&id=' . $_POST['jdwl']);
    } else {
      show_sweetalert_error('Gagal!', 'Gagal memperbarui data: ' . mysql_error());
    }
  }


  $e = mysql_fetch_array(mysql_query("SELECT a.*, b.kode_pelajaran, b.kode_kelas, kpd.capaian_pembelajaran AS kp_cp FROM rb_journal_list a JOIN rb_jadwal_pelajaran b ON a.kodejdwl=b.kodejdwl LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON a.id_kerangka_detail=kpd.id_detail where a.id_journal='$_GET[id]'"));
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Tujuan Belajar Mengajar</h3>
                </div>
              <div class='box-body'>
              <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                  <table class='table table-condensed table-bordered'>
                  <tbody>
                  <input type='hidden' name='jdwl' value='$_GET[jdwl]'>
                  <input type='hidden' name='id' value='$_GET[id]'>
                    <tr hidden><th width='140px' scope='row' hidden>Kelas</th>   <td><select class='form-control' name='a' hidden>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    if ($e['kode_kelas'] == $a['kode_kelas']) {
      echo "<option value='$a[kode_kelas]' selected hidden>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr hidden><th scope='row' hidden>Mata Pelajaran</th>   <td hidden><select class='form-control' name='b' hidden>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e['kode_pelajaran'] == $a['kode_pelajaran']) {
      echo "<option value='$a[kode_pelajaran]' selected hidden>$a[namamatapelajaran]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                   
                    <tr>
                      <th scope='row'>Hari</th>
                      <td>
                          <input type='hidden' name='c' value='{$e['hari']}'>
                          <select class='form-control' disabled style='background-color: #eee; cursor: not-allowed;'>
                              <option value='Senin'" . ($e['hari'] == 'Senin' ? ' selected' : '') . ">Senin</option>
                              <option value='Selasa'" . ($e['hari'] == 'Selasa' ? ' selected' : '') . ">Selasa</option>
                              <option value='Rabu'" . ($e['hari'] == 'Rabu' ? ' selected' : '') . ">Rabu</option>
                              <option value='Kamis'" . ($e['hari'] == 'Kamis' ? ' selected' : '') . ">Kamis</option>
                              <option value='Jumat'" . ($e['hari'] == 'Jumat' ? ' selected' : '') . ">Jumat</option>
                              <option value='Sabtu'" . ($e['hari'] == 'Sabtu' ? ' selected' : '') . ">Sabtu</option>
                          </select>
                      </td>
                    </tr>
                   
                    <tr>
                      <td>";

  if ($_SESSION['is_kurikulum']) {
    echo " <tr>
                            <th scope='row'>Pilih Guru</th>   
                            <td>
                            <small style='display: block; text-align: center; color: red;'>Pilih Nama Guru</small>
                                <select style='color: #ffff' class='selectpicker form-control' name='nip_users' data-live-search='true' data-show-subtext='true'>";
    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
    while ($g = mysql_fetch_array($guru)) {
      echo "<option value='$g[nip]'" . ($e['users'] == $g['nip'] ? ' selected' : '') . ">$g[nama_guru]</option>";
    }
    echo "</select>
                            </td>
                        </tr>";
  } else {
    echo "<input type='hidden' class='form-control' value='$_SESSION[id]' name='nip_users'>";
  }

  $q_sudah_absen = mysql_query("SELECT COUNT(*) AS jml FROM rb_absensi_siswa WHERE kodejdwl = '" . mysql_real_escape_string($e['kodejdwl']) . "' AND tanggal = '" . mysql_real_escape_string($e['tanggal']) . "'");
  $r_sudah_absen = $q_sudah_absen ? mysql_fetch_assoc($q_sudah_absen) : array('jml' => 0);
  $sudah_absen_edit = ((int)$r_sudah_absen['jml'] > 0);
  echo "</td>
                    </tr>
                    <tr>
                      <th scope='row'>Tanggal</th>  
                      <td>" . ($sudah_absen_edit
                        ? "<input type='hidden' name='d' value='" . tgl_view($e['tanggal']) . "'>
                           <input type='text' style='border-radius:0px; padding-left:12px; background-color:#eee; cursor:not-allowed;' class='form-control' value='" . tgl_view($e['tanggal']) . "' readonly disabled>
                           <small class='help-block' style='margin-bottom:0; color:#a94442;'><i class='fa fa-lock'></i> Tanggal tidak dapat diubah karena sudah ada absensi siswa.</small>"
                        : "<input type='text' id='datepicker' name='d' style='border-radius:0px; padding-left:12px;' class='form-control' value='" . tgl_view($e['tanggal']) . "' required>") . "
                      </td>
                    </tr>
                    <tr><th scope='row'>Dari Jam Ke-</th>  <td><input type='number' class='form-control' value='$e[jam_ke]' name='e'></td></tr>
                    <tr><th scope='row'>Sampai Jam Ke-</th>  <td><input type='number' class='form-control' value='$e[sampai_jam_ke]' name='ee'></td></tr>";
  $kp_edit_ctx = function_exists('get_kerangka_by_jadwal') ? get_kerangka_by_jadwal($e['kodejdwl']) : null;
  $kp_edit_details = ($kp_edit_ctx && !empty($kp_edit_ctx['details'])) ? $kp_edit_ctx['details'] : array();
  if (!empty($kp_edit_details)) {
    echo "<tr>
            <th scope='row'>Capaian Pembelajaran (CP) <span style='color: red;'>*</span></th>
            <td>
              <select name='id_kerangka_detail' id='pilih_kerangka_edit' class='form-control' required>
                <option value=''>-- Pilih Capaian Pembelajaran (CP) --</option>";
    foreach ($kp_edit_details as $kpd) {
      $cp_label_src = trim((string)$kpd['capaian_pembelajaran']) !== '' ? $kpd['capaian_pembelajaran'] : $kpd['tujuan_pembelajaran'];
      $opt_label = (strlen($cp_label_src) > 130) ? substr($cp_label_src, 0, 130) . "..." : $cp_label_src;
      $sel_attr = (!empty($e['id_kerangka_detail']) && (int)$e['id_kerangka_detail'] == (int)$kpd['id_detail']) ? " selected" : "";
      echo "<option value='" . (int)$kpd['id_detail'] . "'
                    data-tp='" . htmlspecialchars($kpd['tujuan_pembelajaran'], ENT_QUOTES) . "'
                    data-materi='" . htmlspecialchars($kpd['materi'], ENT_QUOTES) . "'$sel_attr>"
           . htmlspecialchars($opt_label) . "</option>";
    }
    echo "    </select>
              <script>
              (function(){
                var sel = document.getElementById('pilih_kerangka_edit');
                if (!sel) return;
                sel.addEventListener('change', function(){
                  var opt = this.options[this.selectedIndex];
                  var tpEl = document.getElementById('search_tujuan_edit');
                  var mEl = document.getElementById('materi_edit');
                  if (opt && opt.value) {
                    if (tpEl) tpEl.value = opt.getAttribute('data-tp') || '';
                    if (mEl) mEl.value = opt.getAttribute('data-materi') || '';
                  }
                });
              })();
              </script>
            </td>
          </tr>";
  }
  echo "
                      <tr>
                          <th scope='row'>Tujuan Pembelajaran</th>
                          <td>
                              <input type='hidden' name='id_parent_journal' id='id_parent_journal_edit' 
                                    value='" . (isset($e['id_parent_journal']) ? $e['id_parent_journal'] : '') . "'>
                              <input type='text' id='search_tujuan_edit' name='tujuan_pembelajaran' class='form-control' 
                                    value='" . (isset($e['tujuan_pembelajaran']) ? htmlspecialchars($e['tujuan_pembelajaran'], ENT_QUOTES) : '') . "' 
                                    style='background-color: #eee; cursor: not-allowed;' readonly required>" .
                              (!empty($e['kp_cp']) ? "<small class='help-block' style='margin-bottom:0; color:#555;'><b>CP (Kerangka):</b> " . htmlspecialchars($e['kp_cp']) . "</small>" : "") . "

                              <select id='result_tujuan_edit' class='form-control' style='display: none;'>
                                  <option value=''>Pilih Tujuan Pembelajaran..</option>";

  // Koneksi ke database dan query pencarian jika ada
  $search_terms = isset($_GET['search_term']) ? $_GET['search_term'] : '';
  $id_jdwls = isset($_GET['jdwl']) ? $_GET['jdwl'] : '';  // Mendapatkan kodejdwl dari query string

  // Query untuk mencari tujuan pembelajaran berdasarkan search term
  $tampilInputs = mysql_query("SELECT jl.*, g.nama_guru 
                                                        FROM rb_journal_list jl 
                                                        LEFT JOIN rb_guru g ON jl.users = g.nip 
                                                        WHERE jl.kodejdwl='$id_jdwls' 
                                                        AND jl.tujuan_pembelajaran LIKE '%$search_terms%' 
                                                        ORDER BY jl.id_journal DESC");

  // var_dump('coba aja');
  if (mysql_num_rows($tampilInputs) > 0) {
    while ($rows = mysql_fetch_array($tampilInputs)) {
      if ($rows['id_parent_journal'] == null) {
        echo "<option value='{$rows['id_journal']}'>{$rows['tujuan_pembelajaran']}</option>";
      }
    }
  } else {
    echo "<option value=''>Data tidak ditemukan</option>";
  }

  $file_preview_html = "";
  if (!empty($e['file']) && file_exists($e['file'])) {
    $file_ext = strtolower(pathinfo($e['file'], PATHINFO_EXTENSION));
    if (in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
      $file_preview_html = "<img src='{$e['file']}' alt='foto materi' class='img-fluid mb-2' style='max-width: 150px; height: auto;'>";
    } else {
      $file_preview_html = "<div class='mb-2'><a href='{$e['file']}' class='btn btn-default btn-sm' target='_blank'><span class='glyphicon glyphicon-file'></span> Lihat Dokumen (" . strtoupper($file_ext) . ")</a></div>";
    }
  }

  echo "</select>
                          </td>
                      </tr>
                    <tr><th scope='row'>Materi</th>  <td><textarea id='materi_edit' style='height:80px; background-color:#eee; cursor:not-allowed;' class='form-control' name='f' readonly>$e[materi]</textarea><small class='help-block' style='margin-bottom:0; color:#666;'>Materi mengikuti Tujuan Pembelajaran dan tidak dapat diubah.</small></td></tr>
                    <tr><th width=120px scope='row'> File</th>             
                    <td>
                      <div class='d-flex flex-column align-items-start'>
                        $file_preview_html
                        <!-- File Upload -->
                        <div style='position: relative;' class='w-100'>
                          <a class='btn btn-primary w-100 mb-2' href='javascript:;'>
                            <span class='glyphicon glyphicon-search'></span> Cari File Materi atau Tugas (Opsional)
                            <input type='file' class='files' accept='.png,.jpg,.jpeg,.pdf,.doc,.docx' name='file' onchange=\"$('#upload-file-info').html($(this).val());\">
                          </a>
                          <span class='label label-info' id='upload-file-info'></span>
                          <p class='help-block' style='margin-top: 5px; margin-bottom: 0;'>Mendukung Foto (PNG, JPG), PDF, atau Word. Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></p>
                        </div>
                      </div>
                    </td>

                      </td>
                      </tr>
                    </td></tr>";

  // Pengaturan & shortcut Quiz / Instrumen Penilaian
  if (!empty($e['id_quiz_ujian']) || !empty($e['file_instrumen'])) {
    $idq_ed = !empty($e['id_quiz_ujian']) ? (int)$e['id_quiz_ujian'] : 0;
    $jn_ed = !empty($e['jenis_nilai_quiz']) ? $e['jenis_nilai_quiz'] : 'pengetahuan';
    $url_soal_ed = "index.php?view=soal&act=semuasoal&jdwl=" . urlencode($e['kodejdwl']) . "&idsoal=$idq_ed&kode_kelas=" . urlencode($e['kode_kelas']) . "&kd=" . urlencode($e['kode_pelajaran']);
    $url_jwb_ed  = "index.php?view=remedial&tab=jawaban_quiz&jdwl=" . urlencode($e['kodejdwl']) . "&id_quiz=$idq_ed";
    $btn_ex_ed   = (!empty($e['file_instrumen']) && file_exists($e['file_instrumen']))
      ? "<a href='" . htmlspecialchars($e['file_instrumen'], ENT_QUOTES) . "' target='_blank' class='btn btn-info btn-sm'><i class='fa fa-file-excel-o'></i> Download Soal Excel</a>"
      : "";
    $btns_ed = ($idq_ed > 0)
      ? "<a href='$url_soal_ed' target='_blank' rel='noopener' class='btn btn-primary btn-sm'><i class='fa fa-laptop'></i> Kelola Soal CBT</a> "
        . "<a href='$url_jwb_ed' target='_blank' rel='noopener' class='btn btn-success btn-sm'><i class='fa fa-check-square-o'></i> Jawaban Siswa</a> "
      : "";
    echo "<tr>
            <th scope='row'>Quiz / Instrumen</th>
            <td>
              <div style='display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:8px;'>
                <label style='margin:0; font-weight:600; font-size:12.5px;'>Jenis Penilaian:</label>
                <select name='jenis_nilai_quiz' class='form-control input-sm' style='width:auto; min-width:190px;'>
                  <option value='pengetahuan'" . ($jn_ed === 'pengetahuan' ? ' selected' : '') . ">Nilai Pengetahuan</option>
                  <option value='keterampilan'" . ($jn_ed === 'keterampilan' ? ' selected' : '') . ">Nilai Keterampilan</option>
                </select>
              </div>
              <div style='display:flex; flex-wrap:wrap; gap:6px;'>
                $btns_ed $btn_ex_ed
              </div>
            </td>
          </tr>";
  }

  echo "
                  </tbody>
                  </table>
                </div>
              </div>
              <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=journalguru&act=lihat&id=$e[kodejdwl]'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                    
                  </div>
              </form>

              <script>
    // Fungsi untuk memeriksa apakah teks adalah URL
    function isURL(str) {
        const pattern = new RegExp(
            '^(https?:\\/\\/)?' + // skema opsional
            '((([a-z\\d]([a-z\\d-]*[a-z\\d])*))\\.)+' + // domain
            '[a-z]{2,}' + // ekstensi (misal .com)
            '(\\:\\d+)?(\\/[-a-z\\d%_.~+]*)*' + // port dan path opsional
            '(\\?[;&a-z\\d%_.~+=-]*)?' + // query string opsional
            '(\\#[-a-z\\d_]*)?$', 'i' // fragment locator opsional
        );
        return pattern.test(str);
    }

    // Ambil elemen textarea
    const keteranganField = document.getElementById('keterangan');

    if (keteranganField) {
        // Tambahkan event listener untuk mendeteksi perubahan teks
        keteranganField.addEventListener('input', function () {
            if (isURL(keteranganField.value.trim())) {
                keteranganField.style.color = 'blue'; // Ubah warna teks menjadi biru
            } else {
                keteranganField.style.color = 'black'; // Kembali ke warna hitam
            }
        });
    }
</script>

              <!-- Inisialisasi Bootstrap-select -->
<script>
$(document).ready(function(){
    $('.selectpicker').selectpicker({
        liveSearch: true,
        showSubtext: true,
        size: 10,
        noneResultsText: 'Tidak ada hasil yang cocok {0}',
        liveSearchPlaceholder: 'Cari guru...'
    });
});
</script>


            </div>";
}
?>

<script>
  // Ketika mengetik pada input pencarian
  var searchTujuanEl = document.getElementById('search_tujuan');
  var resultTujuanEl = document.getElementById('result_tujuan');
  var clearSearchEl = document.getElementById('clear_search');

  if (searchTujuanEl && resultTujuanEl) {
    searchTujuanEl.addEventListener('input', function () {
      var searchValue = this.value.toLowerCase();
      var options = resultTujuanEl.getElementsByTagName('option');

      if (searchValue !== '') {
        resultTujuanEl.style.display = 'block';
      } else {
        resultTujuanEl.style.display = 'none';
      }

      var anyMatch = false;
      for (var i = 0; i < options.length; i++) {
        var optionText = options[i].textContent || options[i].innerText;
        if (optionText.toLowerCase().indexOf(searchValue) > -1) {
          options[i].style.display = 'block';
          anyMatch = true;
        } else {
          options[i].style.display = 'none';
        }
      }

      if (!anyMatch) {
        resultTujuanEl.style.display = 'none';
      }
    });

    resultTujuanEl.addEventListener('change', function () {
      var selectedOption = this.options[this.selectedIndex];
      searchTujuanEl.value = selectedOption.text;
      var parentEl = document.getElementById('id_parent_journal');
      if (parentEl) parentEl.value = selectedOption.value;
      resultTujuanEl.style.display = 'none';

      searchTujuanEl.setAttribute('readonly', true);
      if (clearSearchEl) clearSearchEl.style.display = 'inline-block';
    });
  }

  if (clearSearchEl && searchTujuanEl && resultTujuanEl) {
    clearSearchEl.addEventListener('click', function () {
      searchTujuanEl.value = '';
      var parentEl = document.getElementById('id_parent_journal');
      if (parentEl) parentEl.value = '';
      resultTujuanEl.style.display = 'none';
      resultTujuanEl.selectedIndex = 0;

      this.style.display = 'none';
      searchTujuanEl.removeAttribute('readonly');
    });
  }
</script>

<script>
  // edit
  var searchTujuanEditEl = document.getElementById('search_tujuan_edit');
  var resultTujuanEditEl = document.getElementById('result_tujuan_edit');
  var clearSearchEditEl = document.getElementById('clear_search_edit');

  if (searchTujuanEditEl && resultTujuanEditEl) {
    searchTujuanEditEl.addEventListener('input', function () {
      var searchValue = this.value.toLowerCase();
      var options = resultTujuanEditEl.getElementsByTagName('option');

      if (searchValue !== '') {
        resultTujuanEditEl.style.display = 'block';
      } else {
        resultTujuanEditEl.style.display = 'none';
      }

      var anyMatch = false;
      for (var i = 0; i < options.length; i++) {
        var optionText = options[i].textContent || options[i].innerText;
        if (optionText.toLowerCase().indexOf(searchValue) > -1) {
          options[i].style.display = 'block';
          anyMatch = true;
        } else {
          options[i].style.display = 'none';
        }
      }

      if (!anyMatch) {
        resultTujuanEditEl.style.display = 'none';
      }
    });

    resultTujuanEditEl.addEventListener('change', function () {
      var selectedOption = this.options[this.selectedIndex];
      searchTujuanEditEl.value = selectedOption.text;
      var parentEditEl = document.getElementById('id_parent_journal_edit');
      if (parentEditEl) parentEditEl.value = selectedOption.value;
      resultTujuanEditEl.style.display = 'none';
    });
  }
</script>

<script>
  $(document).ready(function() {
    var disabledDays = <?php echo isset($disabled_days_json) ? $disabled_days_json : '[]'; ?>;

    var now = new Date();
    var firstDayOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
    var lastDayOfMonth = new Date(now.getFullYear(), now.getMonth() + 1, 0);

    if ($.fn.datepicker) {
      $('.datepicker').datepicker('destroy');
      $('.datepicker').datepicker({
        format: 'dd-mm-yyyy',
        autoclose: true,
        startDate: firstDayOfMonth,
        endDate: lastDayOfMonth,
        daysOfWeekDisabled: disabledDays,
        daysOfWeekHighlighted: <?php echo json_encode(array_values($allowed_days_js)); ?>
      });

      // Mencegah pengetikan manual tanggal yang tidak sesuai hari jadwal
      $('.datepicker').on('changeDate change', function() {
        var val = $(this).val();
        if (!val) return;
        
        var parts = val.split('-');
        if (parts.length === 3) {
          var selectedDate = new Date(parts[2], parts[1] - 1, parts[0]);
          var dayOfWeek = selectedDate.getDay();
          
          if (disabledDays.indexOf(dayOfWeek) !== -1) {
            if (typeof Swal !== 'undefined') {
              Swal.fire('Tanggal Tidak Valid', 'Tanggal yang Anda pilih bukan merupakan hari jadwal pelajaran ini!', 'warning');
            } else {
              alert('Tanggal yang Anda pilih bukan merupakan hari jadwal pelajaran ini!');
            }
            $(this).val('');
          }
        }
      });
    }

  // Dropdown Kerangka Pembelajaran -> auto-isi CP, Tujuan Pembelajaran, dan daftar checkbox Materi
  var pilihKerangkaEl = document.getElementById('pilih_kerangka_detail');
  var materiPickerList = document.getElementById('materi_picker_list');
  var materiPickerToolbar = document.getElementById('materi_picker_toolbar');
  var materiPickerCount = document.getElementById('materi_picker_count');
  var btnSelectAllMateri = document.getElementById('btn-materi-select-all');
  var btnClearAllMateri = document.getElementById('btn-materi-clear-all');

  function updateMateriCount() {
    if (!materiPickerList || !materiPickerCount) return;
    var allCb = materiPickerList.querySelectorAll('input[type="checkbox"][name="materi_pilih[]"]');
    var checkedCb = materiPickerList.querySelectorAll('input[type="checkbox"][name="materi_pilih[]"]:checked');
    materiPickerCount.textContent = checkedCb.length + ' / ' + allCb.length + ' dipilih';
  }

  function renderMateriChoices(items) {
    if (!materiPickerList) return;
    materiPickerList.innerHTML = '';

    if (!items || items.length === 0) {
      if (materiPickerToolbar) materiPickerToolbar.style.display = 'none';
      materiPickerList.innerHTML = '<i style="color:#777;">Pilih Kerangka Pembelajaran terlebih dahulu untuk memilih materi...</i>';
      return;
    }

    if (materiPickerToolbar) {
      materiPickerToolbar.style.display = (items.length > 1) ? 'flex' : 'none';
    }

    var autoCheck = (items.length === 1);
    for (var i = 0; i < items.length; i++) {
      var lbl = document.createElement('label');
      lbl.style.display = 'flex';
      lbl.style.alignItems = 'flex-start';
      lbl.style.gap = '8px';
      lbl.style.padding = '6px 8px';
      lbl.style.margin = '0 0 4px 0';
      lbl.style.background = '#fff';
      lbl.style.border = '1px solid #d9e2ec';
      lbl.style.borderRadius = '4px';
      lbl.style.cursor = 'pointer';
      lbl.style.fontWeight = 'normal';
      lbl.style.color = '#1e293b';

      var cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.name = 'materi_pilih[]';
      cb.value = items[i];
      cb.style.marginTop = '3px';
      cb.style.flexShrink = '0';
      if (autoCheck) cb.checked = true;
      cb.addEventListener('change', updateMateriCount);

      var span = document.createElement('span');
      span.textContent = items[i];

      lbl.appendChild(cb);
      lbl.appendChild(span);
      materiPickerList.appendChild(lbl);
    }
    updateMateriCount();
  }

  if (btnSelectAllMateri && materiPickerList) {
    btnSelectAllMateri.addEventListener('click', function () {
      var cbs = materiPickerList.querySelectorAll('input[type="checkbox"][name="materi_pilih[]"]');
      for (var i = 0; i < cbs.length; i++) cbs[i].checked = true;
      updateMateriCount();
    });
  }

  if (btnClearAllMateri && materiPickerList) {
    btnClearAllMateri.addEventListener('click', function () {
      var cbs = materiPickerList.querySelectorAll('input[type="checkbox"][name="materi_pilih[]"]');
      for (var i = 0; i < cbs.length; i++) cbs[i].checked = false;
      updateMateriCount();
    });
  }

  if (pilihKerangkaEl) {
    pilihKerangkaEl.addEventListener('change', function () {
      var opt = this.options[this.selectedIndex];
      var tpInput = document.getElementById('search_tujuan');
      var cpWrap = document.getElementById('preview_cp_wrap');
      var cpText = document.getElementById('preview_cp_text');
      var parentEl = document.getElementById('id_parent_journal');

      if (parentEl) parentEl.value = '';

      if (this.value && opt) {
        var cpVal = opt.getAttribute('data-cp') || '';
        var tpVal = opt.getAttribute('data-tp') || '';
        var materiJson = opt.getAttribute('data-materi-json') || '[]';
        var materiArr = [];
        try {
          materiArr = JSON.parse(materiJson);
          if (!Array.isArray(materiArr)) materiArr = [];
        } catch (err) {
          materiArr = [];
        }

        if (tpInput) tpInput.value = tpVal;
        renderMateriChoices(materiArr);

        if (cpWrap && cpText) {
          if (cpVal.trim() !== '') {
            cpText.textContent = cpVal;
            cpWrap.style.display = '';
          } else {
            cpText.textContent = '';
            cpWrap.style.display = 'none';
          }
        }
      } else {
        if (tpInput) tpInput.value = '';
        renderMateriChoices([]);
        if (cpWrap && cpText) {
          cpText.textContent = '';
          cpWrap.style.display = 'none';
        }
      }
    });
    if (pilihKerangkaEl.value) {
      var evInit = document.createEvent('Event');
      evInit.initEvent('change', true, true);
      pilihKerangkaEl.dispatchEvent(evInit);
    }
  }

  // Modal Konfirmasi Pelaksanaan Pembelajaran (klik tombol Absen)
  $(document).on('click', '.btn-konfirmasi-absen', function() {
    var btn = $(this);
    var idJ = btn.data('id-journal');
    var url = btn.data('url');
    var tgl = btn.data('tanggal') || '-';
    var jam = btn.data('jam') || '-';
    var materi = btn.data('materi') || '-';
    var status = btn.data('status') || '';
    var ket = btn.data('ket') || '';
    var alasan = btn.data('alasan') || '';
    var hasAbsen = String(btn.data('has-absen')) === '1';

    $('#ka_id_journal').val(idJ);
    $('#btnLanjutAbsen').attr('href', url);
    $('#ka_tanggal').text(tgl);
    $('#ka_jam').text(jam);
    $('#ka_materi').text(materi);
    $('#ka_alasan').val(alasan);

    if (hasAbsen && status !== 'tidak_terlaksana') {
      $('#ka_info_sudah_absen').show();
    } else {
      $('#ka_info_sudah_absen').hide();
    }

    $('.ka-radio-btn').removeClass('active-ket');
    $('input[name="keterangan_tidak_mengajar"]').prop('checked', false);

    if (status === 'tidak_terlaksana') {
      $('#formTidakMengajarWrap').show();
      $('#btnBatalKonfirmasi').show();
      if (ket) {
        var rEl = $('input[name="keterangan_tidak_mengajar"][value="' + ket + '"]');
        rEl.prop('checked', true);
        rEl.closest('.ka-radio-btn').addClass('active-ket');
      }
    } else {
      $('#formTidakMengajarWrap').hide();
      $('#btnBatalKonfirmasi').hide();
    }

    $('#modalKonfirmasiAbsen').modal('show');
  });

  $(document).on('click', '#btnToggleTidakMengajar', function() {
    $('#formTidakMengajarWrap').slideToggle(180);
  });

  $(document).on('change', 'input[name="keterangan_tidak_mengajar"]', function() {
    $('.ka-radio-btn').removeClass('active-ket');
    $(this).closest('.ka-radio-btn').addClass('active-ket');
  });

  $(document).on('click', '#btnBatalKonfirmasi', function() {
    var form = $('#formTidakMengajar');
    function submitBatalGuru() {
      form.find('input[name="batal_konfirmasi_tidak_mengajar"]').remove();
      $('<input>').attr({ type: 'hidden', name: 'batal_konfirmasi_tidak_mengajar', value: '1' }).appendTo(form);
      form.trigger('submit');
    }
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'warning',
        title: 'Batalkan Status?',
        text: 'Batalkan status Tidak Terlaksana pada pertemuan ini?',
        showCancelButton: true,
        confirmButtonColor: '#d9534f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Tidak'
      }).then(function(result) {
        if (result.isConfirmed) {
          submitBatalGuru();
        }
      });
    } else if (confirm('Batalkan status Tidak Terlaksana pada pertemuan ini?')) {
      submitBatalGuru();
    }
  });

  $(document).on('click', '#formTidakMengajar button[type="submit"][name="simpan_konfirmasi_tidak_mengajar"]', function(e) {
    var selectedKet = $('input[name="keterangan_tidak_mengajar"]:checked').val();
    var alasanVal = $.trim($('#ka_alasan').val());
    if (!selectedKet) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof Swal !== 'undefined') {
        Swal.fire('Pilih Keterangan', 'Silakan pilih Sakit, Izin, atau Ada Keperluan terlebih dahulu.', 'warning');
      } else {
        alert('Silakan pilih Sakit, Izin, atau Ada Keperluan terlebih dahulu.');
      }
      return false;
    }
    if (selectedKet === 'Ada Keperluan' && alasanVal === '') {
      e.preventDefault();
      e.stopPropagation();
      if (typeof Swal !== 'undefined') {
        Swal.fire('Isi Alasan', 'Mohon isi alasan atau rincian keperluan Anda.', 'warning');
      } else {
        alert('Mohon isi alasan atau rincian keperluan Anda.');
      }
      $('#ka_alasan').focus();
      return false;
    }
  });

  // ===== DROPDOWN UPLOAD QUIZ / CBT BUILDER =====
  function updateQuizCount() {
    var nPg = $('#quiz_builder_list .quiz-card-pg').length;
    var nEs = $('#quiz_builder_list .quiz-card-essai').length;
    $('#quiz_count_badge').text(nPg + ' PG \u00B7 ' + nEs + ' Essai');
  }

  $(document).on('change', '#pilih_upload_quiz', function() {
    if ($(this).val() === 'iya') {
      $('#row_panel_upload_quiz').slideDown(180);
      toggleJenisPenilaianUI();
    } else {
      $('#row_panel_upload_quiz').slideUp(180);
    }
  });

  function toggleJenisPenilaianUI() {
    var jn = $('#pilih_jenis_nilai').val();
    if (jn === 'keterampilan') {
      $('#wrap_jenis_soal_field').hide();
      $('.quiz-pengetahuan-only').hide();
      $('#wrap_quiz_pengetahuan').hide();
      $('#wrap_instrumen_keterampilan').show();
    } else {
      $('#wrap_jenis_soal_field').show();
      $('.quiz-pengetahuan-only').show();
      $('#wrap_quiz_pengetahuan').show();
      $('#wrap_instrumen_keterampilan').hide();
    }
  }
  $(document).on('change', '#pilih_jenis_nilai', toggleJenisPenilaianUI);

  $(document).on('click', '#btn_add_keterampilan_item', function() {
    var rowHtml =
      "<div class='input-group input-group-sm keterampilan-item-row' style='margin-bottom:6px;'>" +
      "  <input type='text' name='keterampilan_materi[]' class='form-control' placeholder='Masukkan materi / aspek keterampilan...'>" +
      "  <span class='input-group-btn'>" +
      "    <button type='button' class='btn btn-danger btn-hapus-keterampilan-item' title='Hapus'><i class='fa fa-trash'></i></button>" +
      "  </span>" +
      "</div>";
    $('#keterampilan_items_list').append(rowHtml);
  });

  $(document).on('click', '.btn-hapus-keterampilan-item', function() {
    var list = $('#keterampilan_items_list');
    if (list.find('.keterampilan-item-row').length > 1) {
      $(this).closest('.keterampilan-item-row').remove();
    } else {
      $(this).closest('.keterampilan-item-row').find('input').val('');
    }
  });

  $(document).on('change', '#pilih_jenis_soal', function() {
    var j = $(this).val();
    if (j === 'essai') {
      $('#panel_excel_pg').hide();
      $('#panel_excel_essai').show();
      $('#btn_add_soal_pg').hide();
      $('#btn_add_soal_essai').show();
      $('#quiz_builder_list .quiz-card-pg').remove();
      $('#input_file_pg').val('');
    } else if (j === 'keduanya') {
      $('#panel_excel_pg').show();
      $('#panel_excel_essai').show();
      $('#btn_add_soal_pg').show();
      $('#btn_add_soal_essai').show();
    } else {
      $('#panel_excel_pg').show();
      $('#panel_excel_essai').hide();
      $('#btn_add_soal_pg').show();
      $('#btn_add_soal_essai').hide();
      $('#quiz_builder_list .quiz-card-essai').remove();
      $('#input_file_essai').val('');
    }
    updateQuizCount();
  });

  var pgSeq = 0;
  $(document).on('click', '#btn_add_soal_pg', function() {
    pgSeq++;
    var html =
      "<div class='quiz-card-pg' style='background:#fff; border:1px solid #cbd5e1; border-radius:6px; padding:10px; margin-bottom:8px;'>" +
      "  <div style='display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;'>" +
      "    <b style='font-size:12px; color:#15803d;'><i class='fa fa-check-circle'></i> Soal Pilihan Ganda #" + pgSeq + "</b>" +
      "    <button type='button' class='btn btn-danger btn-xs btn-hapus-soal-item'><i class='fa fa-trash'></i></button>" +
      "  </div>" +
      "  <textarea name='quiz_pg_pertanyaan[" + pgSeq + "]' class='form-control input-sm quiz-pg-q' rows='2' placeholder='Tulis pertanyaan pilihan ganda...' style='margin-bottom:6px;'></textarea>" +
      "  <div class='row'>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'><input type='text' name='quiz_pg_a[" + pgSeq + "]' class='form-control input-sm' placeholder='Pilihan A'></div>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'><input type='text' name='quiz_pg_b[" + pgSeq + "]' class='form-control input-sm' placeholder='Pilihan B'></div>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'><input type='text' name='quiz_pg_c[" + pgSeq + "]' class='form-control input-sm' placeholder='Pilihan C'></div>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'><input type='text' name='quiz_pg_d[" + pgSeq + "]' class='form-control input-sm' placeholder='Pilihan D'></div>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'><input type='text' name='quiz_pg_e[" + pgSeq + "]' class='form-control input-sm' placeholder='Pilihan E (opsional)'></div>" +
      "    <div class='col-sm-6 col-xs-12' style='margin-bottom:4px;'>" +
      "      <select name='quiz_pg_kunci[" + pgSeq + "]' class='form-control input-sm'>" +
      "        <option value='A'>Kunci: A</option><option value='B'>Kunci: B</option><option value='C'>Kunci: C</option><option value='D'>Kunci: D</option><option value='E'>Kunci: E</option>" +
      "      </select>" +
      "    </div>" +
      "  </div>" +
      "</div>";
    $('#quiz_builder_list').append(html);
    updateQuizCount();
  });

  var esSeq = 0;
  $(document).on('click', '#btn_add_soal_essai', function() {
    esSeq++;
    var html =
      "<div class='quiz-card-essai' style='background:#fff; border:1px solid #f0dcae; border-radius:6px; padding:10px; margin-bottom:8px;'>" +
      "  <div style='display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;'>" +
      "    <b style='font-size:12px; color:#b45309;'><i class='fa fa-pencil'></i> Soal Essai #" + esSeq + "</b>" +
      "    <button type='button' class='btn btn-danger btn-xs btn-hapus-soal-item'><i class='fa fa-trash'></i></button>" +
      "  </div>" +
      "  <textarea name='quiz_essai_pertanyaan[" + esSeq + "]' class='form-control input-sm quiz-essai-q' rows='2' placeholder='Tulis pertanyaan essai...'></textarea>" +
      "</div>";
    $('#quiz_builder_list').append(html);
    updateQuizCount();
  });

  $(document).on('click', '.btn-hapus-soal-item', function() {
    $(this).closest('.quiz-card-pg, .quiz-card-essai').remove();
    updateQuizCount();
  });

  // Tampilkan SweetAlert Loading saat form disimpan/diupdate jika valid
    $('form').on('submit', function(e) {
      var uqSelect = $(this).find('#pilih_upload_quiz');
      var jnSelect = $(this).find('#pilih_jenis_nilai');
      if (uqSelect.length > 0 && uqSelect.val() === 'iya' && jnSelect.val() !== 'keterampilan') {
        var jSoal = $(this).find('#pilih_jenis_soal').val() || 'pg';
        var filledPg = 0;
        var filledEs = 0;
        $(this).find('.quiz-pg-q').each(function() { if ($.trim($(this).val()) !== '') filledPg++; });
        $(this).find('.quiz-essai-q').each(function() { if ($.trim($(this).val()) !== '') filledEs++; });
        var fPg = $.trim($(this).find('#input_file_pg').val() || '');
        var fEs = $.trim($(this).find('#input_file_essai').val() || '');

        if ((fPg && !/\.xlsx$/i.test(fPg)) || (fEs && !/\.xlsx$/i.test(fEs))) {
          e.preventDefault();
          Swal.fire({ icon: 'warning', title: 'Format File Ditolak', text: 'File soal wajib berformat Excel (.xlsx) sesuai template yang disediakan!' });
          return false;
        }
        var hasPg = (filledPg > 0 || fPg !== '');
        var hasEs = (filledEs > 0 || fEs !== '');
        if (jSoal === 'pg' && !hasPg) {
          e.preventDefault();
          Swal.fire({ icon: 'warning', title: 'Soal PG Wajib Diisi', text: 'Unggah file Excel template Pilihan Ganda atau tambah minimal 1 soal PG manual.' });
          return false;
        }
        if (jSoal === 'essai' && !hasEs) {
          e.preventDefault();
          Swal.fire({ icon: 'warning', title: 'Soal Essay Wajib Diisi', text: 'Unggah file Excel template Essay atau tambah minimal 1 soal Essay manual.' });
          return false;
        }
        if (jSoal === 'keduanya' && (!hasPg || !hasEs)) {
          e.preventDefault();
          Swal.fire({ icon: 'warning', title: 'Kedua Jenis Soal Wajib Diisi', text: 'Karena memilih Keduanya, wajib unggah/isi minimal 1 soal Pilihan Ganda DAN 1 soal Essay.' });
          return false;
        }
      }
      var kpSelect = $(this).find('#pilih_kerangka_detail');
      if (kpSelect.length > 0 && (!kpSelect.val() || kpSelect.val().trim() === '')) {
        e.preventDefault();
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Kerangka Wajib Dipilih',
            text: 'Silakan pilih rencana / materi dari Kerangka Pembelajaran terlebih dahulu!'
          });
        } else {
          alert('Silakan pilih rencana / materi dari Kerangka Pembelajaran terlebih dahulu!');
        }
        kpSelect.focus();
        return false;
      }
      if (kpSelect.length > 0) {
        var cbAll = $(this).find('input[name="materi_pilih[]"]');
        var cbChecked = $(this).find('input[name="materi_pilih[]"]:checked');
        if (cbAll.length > 0 && cbChecked.length === 0) {
          e.preventDefault();
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: 'Materi Wajib Dipilih',
              text: 'Silakan centang minimal 1 materi dari Kerangka Pembelajaran!'
            });
          } else {
            alert('Silakan centang minimal 1 materi dari Kerangka Pembelajaran!');
          }
          return false;
        }
      }
      var tglInput = $(this).find('input[name="d"]');
      if (tglInput.length > 0) {
        var tglVal = tglInput.val();
        if (!tglVal || tglVal.trim() === '') {
          e.preventDefault();
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: 'Tanggal Wajib Diisi',
              text: 'Silakan pilih tanggal agenda terlebih dahulu!'
            });
          } else {
            alert('Silakan pilih tanggal agenda terlebih dahulu!');
          }
          tglInput.focus();
          return false;
        }
      }

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Memproses Data...',
          text: 'Mohon tunggu sebentar',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          didOpen: function() {
            Swal.showLoading();
          }
        });
      }
    });
  });
</script>