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
          <?php if (isset($_GET[tahun])) {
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
              if ($_GET[tahun] == $k[id_tahun_akademik]) {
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
              if (isset($_GET[tahun])) {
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

    $id_parent_journal = empty($_POST['id_parent_journal']) ? "NULL" : "'" . mysql_real_escape_string($_POST['id_parent_journal']) . "'";
    $hari = mysql_real_escape_string($_POST['c']);
    $jam_ke = mysql_real_escape_string($_POST['e']);
    $sampai_jam_ke = mysql_real_escape_string($_POST['ee']);
    $materi = mysql_real_escape_string($_POST['f']);
    $tujuan = mysql_real_escape_string($_POST['tujuan_pembelajaran']);
    $target_file_escaped = mysql_real_escape_string($target_file);
    $nip_users = mysql_real_escape_string($_POST['nip_users']);
    $kodejdwl = mysql_real_escape_string($_GET['id']);
    $tgl_d = mysql_real_escape_string($d);

    $query = "INSERT INTO rb_journal_list VALUES(
      NULL,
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
      $id_parent_journal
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
    if ($e[kode_kelas] == $a[kode_kelas]) {
      echo "<option value='$a[kode_kelas]' selected hidden>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                                          </td></tr>
                                          <tr hidden><th scope='row' hidden>Mata Pelajaran</th>  <td hidden><select class='form-control' name='b' hidden>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e[kode_pelajaran] == $a[kode_pelajaran]) {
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
          <tr><th scope='row'>Sampai Jam Ke-</th>  <td><input type='number' class='form-control' value='$sampai_jam_ke' name='ee'></td></tr>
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
                          <td><textarea style='height:80px' class='form-control' name='f'></textarea></td></tr>
                          <tr><th width=120px scope='row'> File</th>             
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
                        <th style='width:220px'>Tujuan Pembelajaran</th>
                        <th style='width:70px'>Pertemuan</th>
                        <th style='width:220px'>Materi</th>";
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

  $tampil = mysql_query("SELECT jl.*, g.nama_guru 
                      FROM rb_journal_list jl 
                      LEFT JOIN rb_guru g ON jl.users = g.nip 
                      WHERE jl.kodejdwl='$_GET[id]' 
                      ORDER BY jl.tanggal ASC");
  $no = 1;
  $Pertemuan = 1; // ⬅️ Pindahkan ke luar loop utama
  $today = date('Y-m-d');
  $row_count = 0;

  if (mysql_num_rows($tampil) == 0) {
    echo "<tr><td colspan='10' style='text-align:center;'>Tidak ada data</td></tr>";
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

        // Cek filter tanggal
        $r_tgl_ymd = !empty($r['tanggal']) ? date('Y-m-d', strtotime(str_replace('/', '-', $r['tanggal']))) : '';
        $show_parent = empty($filter_tgl_ymd) || ($r['tanggal'] == $filter_tgl) || ($r_tgl_ymd == $filter_tgl_ymd);

        // Data utama
        if ($show_parent) {
          echo "<tr>
              <td>{$no}</td>
              <td>{$r['hari']}</td>
              <td>" . tgl_indo($r['tanggal']) . "</td>
              <td align='center'>{$r['jam_ke']}</td>
              <td align='center'>{$r['sampai_jam_ke']}</td>
              <td align='center'>" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['nama_guru']) . "</td>
              <td>{$r['tujuan_pembelajaran']}</td>
              <td>{$Pertemuan}</td>
              <td>{$r['materi']}</td>";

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

            echo "<td style='width: 200px; !important'><center>
                      $fileLink
                      <a class='btn btn-success btn-xs' title='Absen' href='$absenLink'><span class='glyphicon glyphicon-edit'>Absen</span></a>
                      <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=journalguru&act=edit&id={$r['id_journal']}&jdwl={$_GET['id']}'><span class='glyphicon glyphicon-edit'>Edit</span></a>
                      $btnHapus
                  </center></td>";
          }
          echo "</tr>";
          $no++;
          $row_count++;
        }

        $Pertemuan++; // ⬅️ Increment setelah data utama dihitung

        // Sub-data
        $tampilSub = mysql_query("SELECT jl.*, g.nama_guru 
          FROM rb_journal_list jl 
          LEFT JOIN rb_guru g ON jl.users = g.nip 
          WHERE id_parent_journal = '{$r['id_journal']}'
          ORDER BY jl.tanggal ASC, jl.jam_ke ASC");

        while ($sub = mysql_fetch_array($tampilSub)) {
          $hasAbsenSub = (!empty($absen_dates[$sub['tanggal']]) || !empty($poin_journals[$sub['id_journal']]));
          $sub_tgl_ymd = !empty($sub['tanggal']) ? date('Y-m-d', strtotime(str_replace('/', '-', $sub['tanggal']))) : '';
          $show_sub = empty($filter_tgl_ymd) || ($sub['tanggal'] == $filter_tgl) || ($sub_tgl_ymd == $filter_tgl_ymd);

          if ($show_sub) {
            $sub_no_col = $show_parent ? "" : $no;
            echo "<tr style='background-color: #f9f9f9;'>
                  <td>$sub_no_col</td>
                  <td>{$sub['hari']}</td>
                  <td>" . tgl_indo($sub['tanggal']) . "</td>
                  <td align='center'>{$sub['jam_ke']}</td>
                  <td align='center'>{$sub['sampai_jam_ke']}</td>
                  <td align='center'>" . (!empty($sub['pengganti']) ? $sub['pengganti'] : $sub['nama_guru']) . "</td>
                  <td>{$sub['tujuan_pembelajaran']}</td>
                  <td>{$Pertemuan}</td>
                  <td>{$sub['materi']}</td>";

            if ($_SESSION['level'] != 'kepala') {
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

              echo "<td style='width: 200px; !important'><center>
                        $fileLinkSub
                        <a class='btn btn-success btn-xs' title='Absen' href='index.php?view=absensiswa&act=tampilabsen&id={$d['kode_kelas']}&kd={$d['kode_pelajaran']}&idjr={$_GET['id']}&tgl={$sub['tanggal']}&jam={$sub['jam_ke']}&id_journal={$sub['id_journal']}&tahun={$_GET['tahun']}'><span class='glyphicon glyphicon-edit'>Absen</span></a>
                        <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=journalguru&act=edit&id={$sub['id_journal']}&jdwl={$_GET['id']}'><span class='glyphicon glyphicon-edit'>Edit</span></a>
                        $btnHapusSub
                    </center></td>";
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
      echo "<tr><td colspan='10' style='text-align:center;'>$pesan_kosong</td></tr>";
    }
  }


  echo "</tbody>
                  </table>
                  </div>
                </div>
            </div>";
} elseif ($_GET[act] == 'tambah') {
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

    mysql_query("INSERT INTO rb_journal_list VALUES(NULL,'$jdwl','$hari','$tgl_d','$jam_ke','$sampai_jam_ke','$materi','$tujuan','','" . date('Y-m-d H:i:s') . "','$nip_users',NULL,NULL)");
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
    if ($e[kode_kelas] == $a[kode_kelas]) {
      echo "<option value='$a[kode_kelas]' selected hidden>$a[nama_kelas]</option>";
    }
  }
  echo "</select>
                    </td></tr>
                    <tr hidden><th scope='row' hidden>Mata Pelajaran</th>  <td hidden><select class='form-control' name='b' hidden>";
  $mapel = mysql_query("SELECT * FROM rb_mata_pelajaran");
  while ($a = mysql_fetch_array($mapel)) {
    if ($e[kode_pelajaran] == $a[kode_pelajaran]) {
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

} elseif ($_GET[act] == 'edit') {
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
              WHERE id_journal = '$id_journal_post'";

    // Eksekusi query
    if (mysql_query($query)) {
      show_sweetalert_success('Berhasil!', 'Data berhasil diperbarui!', 'index.php?view=journalguru&act=lihat&id=' . $_POST['jdwl']);
    } else {
      show_sweetalert_error('Gagal!', 'Gagal memperbarui data: ' . mysql_error());
    }
  }


  $e = mysql_fetch_array(mysql_query("SELECT a.*, b.kode_pelajaran, b.kode_kelas FROM rb_journal_list a JOIN rb_jadwal_pelajaran b ON a.kodejdwl=b.kodejdwl where a.id_journal='$_GET[id]'"));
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

  echo "</td>
                    </tr>
                    <tr>
                      <th scope='row'>Tanggal</th>  
                      <td>
                        <input type='hidden' name='d' value='" . tgl_view($e['tanggal']) . "'>
                        <input type='text' style='border-radius:0px; padding-left:12px; background-color: #eee; cursor: not-allowed;' class='form-control' value='" . tgl_view($e['tanggal']) . "' disabled>
                      </td>
                    </tr>
                    <tr><th scope='row'>Dari Jam Ke-</th>  <td><input type='number' class='form-control' value='$e[jam_ke]' name='e'></td></tr>
                    <tr><th scope='row'>Sampai Jam Ke-</th>  <td><input type='number' class='form-control' value='$e[sampai_jam_ke]' name='ee'></td></tr>";
  echo "
                      <tr>
                          <th scope='row'>Tujuan Pembelajaran</th>
                          <td>
                              <input type='hidden' name='id_parent_journal' id='id_parent_journal_edit' 
                                    value='" . (isset($e['id_parent_journal']) ? $e['id_parent_journal'] : '') . "'>
                              <input type='hidden' name='tujuan_pembelajaran' 
                                    value='" . (isset($e['tujuan_pembelajaran']) ? htmlspecialchars($e['tujuan_pembelajaran'], ENT_QUOTES) : '') . "'>
                              <input type='text' id='search_tujuan_edit' class='form-control' 
                                    value='" . (isset($e['tujuan_pembelajaran']) ? htmlspecialchars($e['tujuan_pembelajaran'], ENT_QUOTES) : '') . "' 
                                    style='background-color: #eee; cursor: not-allowed;' disabled>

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
                    <tr><th scope='row'>Materi</th>  <td><textarea style='height:80px' class='form-control' name='f'>$e[materi]</textarea></td></tr>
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
                    </td></tr>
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

    // Tampilkan SweetAlert Loading saat form disimpan/diupdate jika valid
    $('form').on('submit', function(e) {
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