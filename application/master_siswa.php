<?php
if (!function_exists('get_tingkat_kelas_angka')) {
  function get_tingkat_kelas_angka($nama_kelas) {
    $nama = trim($nama_kelas);
    if (preg_match('/^XII\b/i', $nama) || preg_match('/^12\b/', $nama)) return 12;
    if (preg_match('/^XI\b/i', $nama) || preg_match('/^11\b/', $nama)) return 11;
    if (preg_match('/^X\b/i', $nama) || preg_match('/^10\b/', $nama)) return 10;
    return 0;
  }
}

if ($_GET['act'] == '') {
  cek_session_admin();
  if (isset($_POST['pindahkelas'])) {
    $kelas = $_POST['kelaspindah'];
    
    // Kumpulkan semua NISN yang dipilih dari checkbox
    $list_nisn = [];
    foreach ($_POST as $k => $v) {
      if (preg_match('/^pilih\d+$/', $k) && !empty($v)) {
        $list_nisn[] = mysql_real_escape_string($v);
      }
    }

    if (empty($kelas)) {
      echo "<script>
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Silahkan pilih kelas tujuan terlebih dahulu!'
          }).then(function() { history.back(); });
        } else {
          alert('Silahkan pilih kelas tujuan terlebih dahulu!');
          history.back();
        }
      </script>";
      exit;
    }

    if (empty($list_nisn)) {
      echo "<script>
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih minimal satu siswa untuk diproses!'
          }).then(function() { history.back(); });
        } else {
          alert('Pilih minimal satu siswa untuk diproses!');
          history.back();
        }
      </script>";
      exit;
    }

    // Ambil info nama kelas dan jurusan tujuan
    $q_kls_tujuan = mysql_query("SELECT nama_kelas, kode_jurusan FROM rb_kelas WHERE kode_kelas = '$kelas'");
    $d_tujuan = mysql_fetch_array($q_kls_tujuan);
    $nama_kelas_tujuan = $d_tujuan ? $d_tujuan['nama_kelas'] : '';
    $jurusan_tujuan    = $d_tujuan ? $d_tujuan['kode_jurusan'] : '';
    $tingkat_tujuan    = get_tingkat_kelas_angka($nama_kelas_tujuan);

    // Include archive logic
    include_once "application/arsip/proses_kenaikan_kelas.php";

    // Statistik hasil arsip
    $arsip_berhasil = 0;
    $arsip_skip     = 0;
    $arsip_gagal    = 0;
    $arsip_errors   = [];

    $count_naik   = 0;
    $count_pindah = 0;
    $count_turun  = 0;
    $count_skip_sama = 0;

    foreach ($list_nisn as $nisn) {
      // Ambil kode dan nama kelas siswa saat ini dari database
      $q_kls_asal = mysql_query("SELECT s.kode_kelas, k.nama_kelas FROM rb_siswa s JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas WHERE s.nisn = '$nisn'");
      $d_asal = mysql_fetch_array($q_kls_asal);
      $kode_kelas_asal = $d_asal ? $d_asal['kode_kelas'] : '';
      $nama_kelas_asal = $d_asal ? $d_asal['nama_kelas'] : '';
      $tingkat_asal    = get_tingkat_kelas_angka($nama_kelas_asal);

      // CEGAH PINDAH KE KELAS YANG SAMA
      if ($kode_kelas_asal == $kelas) {
        $count_skip_sama++;
        continue;
      }

      // Otomatis tentukan status berdasarkan tingkat:
      // - X ke X (sama tingkat) => 'Pindah'
      // - X ke XI / XI ke XII (naik tingkat) => 'Naik Kelas'
      // - XI ke X / XII ke XI (turun tingkat) => 'Tinggal Kelas'
      $status_arsip = 'Naik Kelas';
      if ($tingkat_asal > 0 && $tingkat_tujuan > 0) {
        if ($tingkat_tujuan == $tingkat_asal) {
          $status_arsip = 'Pindah';
          $count_pindah++;
        } elseif ($tingkat_tujuan > $tingkat_asal) {
          $status_arsip = 'Naik Kelas';
          $count_naik++;
        } else {
          $status_arsip = 'Tinggal Kelas';
          $count_turun++;
        }
      } else {
        $count_naik++;
      }

      // Arsipkan siswa dan tangkap hasilnya (sertakan $kelas tujuan untuk auto-detect batal/koreksi pindah)
      if (function_exists('arsipkan_siswa')) {
        $hasil = arsipkan_siswa($nisn, isset($_SESSION['id']) ? $_SESSION['id'] : 'System', $status_arsip, $kelas);
        if (is_array($hasil) && isset($hasil['sukses']) && $hasil['sukses'] === true) {
          $arsip_berhasil++;
        } elseif (is_array($hasil) && isset($hasil['status']) && $hasil['status'] === 'skip') {
          $arsip_skip++;
        } else {
          $arsip_gagal++;
          $arsip_errors[] = (is_array($hasil) && isset($hasil['detail'])) ? addslashes($hasil['detail']) : 'Error';
        }
      }

      // Pindahkan siswa ke kelas baru dan update kode_jurusan jika tersedia
      if ($kelas != '') {
        if (!empty($jurusan_tujuan)) {
          mysql_query("UPDATE rb_siswa SET kode_kelas='$kelas', kode_jurusan='$jurusan_tujuan' WHERE nisn='$nisn'");
        } else {
          mysql_query("UPDATE rb_siswa SET kode_kelas='$kelas' WHERE nisn='$nisn'");
        }
      }
    }

    // Bangun pesan SweetAlert
    $pesan_detail = "";
    if ($arsip_berhasil > 0) {
      $pesan_detail .= "✅ $arsip_berhasil siswa berhasil diproses & diarsipkan:\\n";
      if ($count_naik > 0)   $pesan_detail .= "  • ⬆️ Naik Kelas: $count_naik siswa\\n";
      if ($count_pindah > 0) $pesan_detail .= "  • 🔄 Pindah Kelas: $count_pindah siswa\\n";
      if ($count_turun > 0)  $pesan_detail .= "  • ⬇️ Tinggal/Turun Kelas: $count_turun siswa\\n";
    }
    if ($count_skip_sama > 0) {
      $pesan_detail .= "⚠️ $count_skip_sama siswa dilewati karena sudah berada di kelas tujuan.\\n";
    }
    if ($arsip_skip > 0)     $pesan_detail .= "⏭️ $arsip_skip siswa sudah diarsipkan sebelumnya (dilewati).\\n";
    if ($arsip_gagal > 0) {
      $pesan_detail .= "❌ $arsip_gagal siswa GAGAL diarsipkan.\\n";
      foreach ($arsip_errors as $err) {
        $pesan_detail .= "→ $err\\n";
      }
    }

    $icon_alert  = ($arsip_gagal > 0) ? 'error' : (($arsip_berhasil > 0) ? 'success' : (($count_skip_sama > 0) ? 'warning' : 'info'));
    $title_alert = ($arsip_gagal > 0) ? 'Ada Yang Gagal!' : (($arsip_berhasil > 0) ? 'Proses Selesai!' : (($count_skip_sama > 0) ? 'Kelas Sama Dilewati' : 'Proses Selesai'));
    $redirect_url = 'index.php?view=siswa'
      . (!empty($_POST['angkatan']) ? '&angkatan=' . $_POST['angkatan'] : '')
      . (!empty($kelas) ? '&kelas=' . $kelas : '')
      . (!empty($_POST['cari']) ? '&cari=' . urlencode($_POST['cari']) : '');

    echo "<script>
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: '$icon_alert',
          title: '$title_alert',
          html: '<pre style=\"text-align:left; font-size:13px; white-space:pre-wrap;\">" . addslashes(str_replace(["\r","\n"], "\\n", $pesan_detail)) . "</pre>',
          confirmButtonText: 'OK'
        }).then(function() {
          document.location = '$redirect_url';
        });
      } else {
        document.location = '$redirect_url';
      }
    </script>";
    exit;
  }

  // --- Fitur Pindah Sekolah ---
  if (isset($_POST['pindahsekolah'])) {
    cek_session_admin();
    
    $list_nisn = [];
    foreach ($_POST as $k => $v) {
      if (preg_match('/^pilih\d+$/', $k) && !empty($v)) {
        $list_nisn[] = mysql_real_escape_string($v);
      }
    }

    include_once "application/arsip/proses_kenaikan_kelas.php";
    
    $arsip_berhasil = 0;
    $arsip_skip     = 0;
    $arsip_gagal    = 0;
    $arsip_errors   = [];

    foreach ($list_nisn as $nisn) {
      // Arsipkan sebagai Pindah
      if (function_exists('arsipkan_siswa')) {
        $hasil = arsipkan_siswa($nisn, isset($_SESSION['id']) ? $_SESSION['id'] : 'System', 'Pindah');
        if (is_array($hasil) && isset($hasil['sukses']) && $hasil['sukses'] === true) {
          $arsip_berhasil++;
        } elseif (is_array($hasil) && isset($hasil['status']) && $hasil['status'] === 'skip') {
          $arsip_skip++;
        } else {
          $arsip_gagal++;
          $arsip_errors[] = (is_array($hasil) && isset($hasil['detail'])) ? addslashes($hasil['detail']) : 'Error';
        }
      }
      // Ubah status_siswa jadi Pindah
      mysql_query("UPDATE rb_siswa SET status_siswa='Pindah' WHERE nisn='$nisn'");
    }

    $pesan_detail = "";
    if ($arsip_berhasil > 0) $pesan_detail .= "✅ $arsip_berhasil siswa berhasil dipindahkan & diarsipkan.\\n";
    if ($arsip_skip > 0)     $pesan_detail .= "⏭️ $arsip_skip siswa sudah diarsipkan sebelumnya (dilewati).\\n";
    if ($arsip_gagal > 0) {
      $pesan_detail .= "❌ $arsip_gagal siswa GAGAL diarsipkan.\\n";
      foreach ($arsip_errors as $err) {
        $pesan_detail .= "→ $err\\n";
      }
    }

    $icon_alert  = ($arsip_gagal > 0) ? 'error' : (($arsip_berhasil > 0) ? 'success' : 'info');
    $title_alert = ($arsip_gagal > 0) ? 'Ada Yang Gagal!' : (($arsip_berhasil > 0) ? 'Pindah Berhasil!' : 'Selesai');
    $redirect_url = 'index.php?view=siswa'
      . (!empty($_POST['angkatan']) ? '&angkatan=' . $_POST['angkatan'] : '')
      . (!empty($_POST['kelas']) ? '&kelas=' . $_POST['kelas'] : '')
      . (!empty($_POST['cari']) ? '&cari=' . urlencode($_POST['cari']) : '');

    echo "<script>
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: '$icon_alert',
          title: '$title_alert',
          html: '<pre style=\"text-align:left; font-size:13px; white-space:pre-wrap;\">" . addslashes(str_replace(["\r","\n"], "\\n", $pesan_detail)) . "</pre>',
          confirmButtonText: 'OK'
        }).then(function() {
          document.location = '$redirect_url';
        });
      } else {
        alert('Proses Pindah Sekolah Selesai!');
        document.location = '$redirect_url';
      }
    </script>";
    exit;
  }

  // --- Fitur Luluskan Siswa ---
  if (isset($_POST['luluskansiswa'])) {
    cek_session_admin();
    
    $list_nisn = [];
    foreach ($_POST as $k => $v) {
      if (preg_match('/^pilih\d+$/', $k) && !empty($v)) {
        $list_nisn[] = mysql_real_escape_string($v);
      }
    }

    include_once "application/arsip/proses_kenaikan_kelas.php";
    
    $arsip_berhasil = 0;
    $arsip_skip     = 0;
    $arsip_gagal    = 0;
    $arsip_errors   = [];
    $non_twelve_skipped = 0;

    foreach ($list_nisn as $nisn) {
      // Validasi apakah siswa kelas 12
      $q_check_class = mysql_query("SELECT k.nama_kelas FROM rb_siswa s JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas WHERE s.nisn = '$nisn'");
      $class_info = mysql_fetch_array($q_check_class);
      
      if ($class_info && (stripos($class_info['nama_kelas'], 'XII') !== false || stripos($class_info['nama_kelas'], '12') !== false)) {
          // Arsipkan sebagai Lulus
          if (function_exists('arsipkan_siswa')) {
              $hasil = arsipkan_siswa($nisn, isset($_SESSION['id']) ? $_SESSION['id'] : 'System', 'Lulus');
              if (is_array($hasil) && isset($hasil['sukses']) && $hasil['sukses'] === true) {
                  $arsip_berhasil++;
              } elseif (is_array($hasil) && isset($hasil['status']) && $hasil['status'] === 'skip') {
                  $arsip_skip++;
              } else {
                  $arsip_gagal++;
                  $arsip_errors[] = (is_array($hasil) && isset($hasil['detail'])) ? addslashes($hasil['detail']) : 'Error';
              }
          }
          // Ubah status_siswa
          mysql_query("UPDATE rb_siswa SET status_siswa='Lulus' WHERE nisn='$nisn'");
      } else {
          $non_twelve_skipped++;
      }
    }

    $pesan_detail = "";
    if ($arsip_berhasil > 0) $pesan_detail .= "✅ $arsip_berhasil siswa berhasil diluluskan & diarsipkan.\\n";
    if ($arsip_skip > 0)     $pesan_detail .= "⏭️ $arsip_skip siswa sudah diarsipkan sebelumnya (dilewati).\\n";
    if ($non_twelve_skipped > 0) $pesan_detail .= "⚠️ $non_twelve_skipped siswa dilewati karena BUKAN kelas 12.\\n";
    if ($arsip_gagal > 0) {
        $pesan_detail .= "❌ $arsip_gagal siswa GAGAL diarsipkan.\\n";
        foreach ($arsip_errors as $err) {
            $pesan_detail .= "→ $err\\n";
        }
    }

    $icon_alert  = ($arsip_gagal > 0) ? 'error' : (($arsip_berhasil > 0) ? 'success' : 'info');
    $title_alert = ($arsip_gagal > 0) ? 'Ada Yang Gagal!' : (($arsip_berhasil > 0) ? 'Lulus Berhasil!' : 'Selesai');
    $redirect_url = 'index.php?view=siswa'
      . (!empty($_POST['angkatan']) ? '&angkatan=' . $_POST['angkatan'] : '')
      . (!empty($_POST['kelas']) ? '&kelas=' . $_POST['kelas'] : '')
      . (!empty($_POST['cari']) ? '&cari=' . urlencode($_POST['cari']) : '');

    echo "<script>
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: '$icon_alert',
          title: '$title_alert',
          html: '<pre style=\"text-align:left; font-size:13px; white-space:pre-wrap;\">" . addslashes(str_replace(["\r","\n"], "\\n", $pesan_detail)) . "</pre>',
          confirmButtonText: 'OK'
        }).then(function() {
          document.location = '$redirect_url';
        });
      } else {
        alert('Proses Lulus Selesai!');
        document.location = '$redirect_url';
      }
    </script>";
    exit;
  }

  if (isset($_POST['ubahstatus'])) {
    cek_session_admin();

    $list_nisn = [];
    foreach ($_POST as $k => $v) {
      if (preg_match('/^pilih\d+$/', $k) && !empty($v)) {
        $list_nisn[] = mysql_real_escape_string($v);
      }
    }

    $status = $_POST['status_baru']; // misalnya "Aktif", "Tidak Aktif", atau "Lulus"
    $non_twelve_skipped = false;

    foreach ($list_nisn as $nisn) {
      if ($status === 'Lulus') {
        // Cek apakah siswa berada di kelas 12 (nama kelas mengandung XII atau 12)
        $q_check_class = mysql_query("
            SELECT k.nama_kelas 
            FROM rb_siswa s 
            JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas 
            WHERE s.nisn = '$nisn'
        ");
        $class_info = mysql_fetch_array($q_check_class);
        if ($class_info && (stripos($class_info['nama_kelas'], 'XII') !== false || stripos($class_info['nama_kelas'], '12') !== false)) {
          // Update status_siswa ke Lulus
          mysql_query("UPDATE rb_siswa SET status_siswa='Lulus' WHERE nisn='$nisn'");
          
          // Arsipkan siswa ke riwayat_kelas dengan status Lulus
          include_once "application/arsip/proses_kenaikan_kelas.php";
          if (function_exists('arsipkan_siswa')) {
              arsipkan_siswa($nisn, 'System', 'Lulus');
          }
        } else {
          $non_twelve_skipped = true;
        }
      } else {
        // Update status biasa (Aktif / Tidak Aktif)
        mysql_query("UPDATE rb_siswa SET status_siswa='$status' WHERE nisn='$nisn'");
      }
    }

    $redirect_url = 'index.php?view=siswa'
      . (!empty($_POST['angkatan']) ? '&angkatan=' . $_POST['angkatan'] : '')
      . (!empty($_POST['kelas']) ? '&kelas=' . $_POST['kelas'] : '')
      . (!empty($_POST['cari']) ? '&cari=' . urlencode($_POST['cari']) : '');

    if ($non_twelve_skipped) {
      echo "<script>
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Sebagian Dilewati',
            text: 'Beberapa siswa non-kelas 12 dilewati karena status Lulus hanya untuk kelas 12.'
          }).then(function() {
            document.location = '$redirect_url';
          });
        } else {
          alert('Beberapa siswa non-kelas 12 dilewati karena status Lulus hanya untuk kelas 12.');
          document.location = '$redirect_url';
        }
      </script>";
    } else {
      echo "<script>document.location='$redirect_url';</script>";
    }
  }
?>
  <style>
    /* HEADER TOOLBAR RESPONSIVE */
    .box-header-responsive {
      padding: 14px 16px !important;
      border-bottom: 1px solid #eef2f5 !important;
    }
    .box-header-responsive:before,
    .box-header-responsive:after {
      display: none !important;
    }
    .header-toolbar-container {
      display: flex;
      flex-direction: column;
      gap: 12px;
      width: 100%;
    }
    .header-title-actions {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      width: 100%;
    }
    .header-title-actions .box-title {
      float: none !important;
      margin: 0 !important;
      font-size: 18px;
      font-weight: 700;
      color: #2c3e50;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .header-action-buttons {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }
    .header-action-buttons .btn {
      font-size: 12px;
      height: 34px;
      padding: 6px 14px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-weight: 600;
      border-radius: 4px;
      box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }
    .header-filter-form {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      padding: 10px 14px;
      border-radius: 6px;
      margin: 0 !important;
      width: 100%;
    }
    .filter-input-wrap {
      position: relative;
      flex: 1 1 220px;
      min-width: 180px;
    }
    .filter-input-wrap .filter-icon {
      position: absolute;
      left: 10px;
      top: 10px;
      color: #94a3b8;
      font-size: 13px;
    }
    .input-search-clean {
      padding-left: 32px !important;
      height: 34px !important;
      border-radius: 4px;
      border: 1px solid #cbd5e1;
      width: 100%;
      font-size: 12px;
      background-color: #ffffff;
      color: #334155;
    }
    .select-filter-clean {
      height: 34px !important;
      width: auto !important;
      min-width: 160px;
      border-radius: 4px;
      border: 1px solid #cbd5e1;
      font-size: 12px;
      background-color: #ffffff;
      color: #334155;
    }
    .btn-filter-submit {
      height: 34px;
      font-weight: 600;
      padding: 6px 14px;
      font-size: 12px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 4px;
    }
    .btn-reset-filter {
      height: 34px;
      font-weight: 600;
      padding: 6px 12px;
      font-size: 12px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 4px;
      color: #64748b;
      background: #ffffff;
      border: 1px solid #cbd5e1;
    }
    .btn-reset-filter:hover {
      background: #f1f5f9;
      color: #334155;
    }

    /* TABLE ROW SELECTION */
    #myTable tbody tr {
      cursor: pointer;
      transition: background-color 0.15s ease;
    }
    #myTable tbody tr:hover > td {
      background-color: #f0f7fd !important;
    }
    #myTable tbody tr.row-selected,
    #myTable tbody tr.row-selected > td {
      background-color: #d8eefc !important;
    }
    #myTable tbody tr.row-selected:hover > td {
      background-color: #c7e5fa !important;
    }

    /* RESPONSIVE MEDIA QUERIES FOR HEADER */
    @media (max-width: 991px) {
      .header-title-actions {
        flex-direction: column;
        align-items: stretch;
      }
      .header-action-buttons {
        width: 100%;
        justify-content: flex-start;
      }
    }
    @media (max-width: 767px) {
      .header-action-buttons .btn {
        flex: 1 1 auto;
        justify-content: center;
      }
      .header-filter-form {
        flex-direction: column;
        align-items: stretch;
      }
      .filter-input-wrap,
      .select-filter-clean,
      .btn-filter-submit,
      .btn-reset-filter {
        width: 100% !important;
        min-width: 100% !important;
        justify-content: center;
      }
    }
  </style>

  <div class="col-xs-12">
    <div class="box">
      <div class="box-header box-header-responsive">
        <div class="header-toolbar-container">
          
          <!-- Baris 1: Judul dan Tombol Aksi Tambah & Print -->
          <div class="header-title-actions">
            <h3 class="box-title">
              <i class="fa fa-users text-primary"></i> Semua Data Siswa
            </h3>
            <?php if ($_SESSION['level'] != 'kepala') { ?>
              <div class="header-action-buttons">
                <a class='btn btn-primary btn-sm' href='index.php?view=siswa&act=tambahsiswa' title='Tambah Siswa Baru'>
                  <i class='fa fa-user-plus'></i> Tambahkan Data Siswa
                </a>
                <?php if ($_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin') { ?>
                <a class='btn btn-success btn-sm' href='index.php?view=siswa&act=import_siswa' title='Import Siswa Baru dari Excel'>
                  <i class='fa fa-upload'></i> Import Excel
                </a>
                <a class='btn btn-info btn-sm' href='index.php?view=siswa&act=import_pindah' title='Perpindahan Kelas Siswa dari Excel'>
                  <i class='fa fa-exchange'></i> Perpindahan Excel
                </a>
                <a class='btn btn-warning btn-sm' href='index.php?view=siswa&act=import_update' title='Update & Rekonsiliasi Data Siswa dari Excel'>
                  <i class='fa fa-file-excel-o'></i> Update Excel
                </a>
                <?php } ?>
                <a class='btn btn-success btn-sm' target='_BLANK' href='print-siswa.php?kelas=<?php echo $_GET['kelas']; ?>&angkatan=<?php echo $_GET['angkatan']; ?>' title='Cetak Data Siswa'>
                  <i class='fa fa-print'></i> Print Siswa
                </a>
              </div>
            <?php } ?>
          </div>

          <!-- Baris 2: Toolbar Filter & Pencarian Siswa -->
          <form class="header-filter-form" action='' method='GET'>
            <input type="hidden" name='view' value='siswa'>

            <div class="filter-input-wrap">
              <i class="fa fa-search filter-icon"></i>
              <input type="text" name='cari' class="form-control input-search-clean" value='<?php echo isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : ''; ?>' placeholder='Cari Nama / NISN / NIPD...'>
            </div>

            <select name='angkatan' class="form-control select-filter-clean">
              <option value=''>-- Semua Angkatan --</option>
              <?php
              $angkatan_query = mysql_query("SELECT * FROM rb_angkatan ORDER BY tahun_angkatan DESC");
              while ($angkatan = mysql_fetch_array($angkatan_query)) {
                $selected = ($_GET['angkatan'] == $angkatan['tahun_angkatan']) ? 'selected' : '';
                echo "<option value='$angkatan[tahun_angkatan]' $selected>$angkatan[tahun_angkatan]</option>";
              }
              ?>
            </select>

            <select name='kelas' class="form-control select-filter-clean">
              <option value=''>-- Filter Kelas --</option>
              <?php
              $kelas_q = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
              while ($k = mysql_fetch_array($kelas_q)) {
                $selected = ($_GET['kelas'] == $k['kode_kelas']) ? 'selected' : '';
                echo "<option value='$k[kode_kelas]' $selected>$k[kode_kelas] - $k[nama_kelas]</option>";
              }
              ?>
            </select>

            <button type="submit" class='btn btn-info btn-filter-submit'>
              <i class="fa fa-filter"></i> Filter / Cari
            </button>

            <?php if (!empty($_GET['cari']) || !empty($_GET['angkatan']) || !empty($_GET['kelas'])) { ?>
              <a href="index.php?view=siswa" class="btn btn-reset-filter" title="Reset Filter">
                <i class="fa fa-refresh"></i> Reset
              </a>
            <?php } ?>
          </form>

        </div>
      </div><!-- /.box-header -->
      <form action='' method='POST' id='formSiswaAction'>
        <input type="hidden" name='angkatan' value='<?php echo isset($_GET['angkatan']) ? htmlspecialchars($_GET['angkatan']) : ''; ?>'>
        <input type="hidden" name='kelas' value='<?php echo isset($_GET['kelas']) ? htmlspecialchars($_GET['kelas']) : ''; ?>'>
        <input type="hidden" name='cari' value='<?php echo isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : ''; ?>'>

        <div class="box-body">
          <?php
          $filter_kelas    = isset($_GET['kelas']) ? mysql_real_escape_string($_GET['kelas']) : '';
          $filter_angkatan = isset($_GET['angkatan']) ? mysql_real_escape_string($_GET['angkatan']) : '';
          $filter_cari     = isset($_GET['cari']) ? mysql_real_escape_string(trim($_GET['cari'])) : '';

          $has_filter    = ($filter_kelas != '' || $filter_angkatan != '' || $filter_cari != '');
          $show_checkbox = ($filter_kelas != '' || $filter_cari != '');

          if ($show_checkbox) {
            echo "<div class='table-responsive'>
                    <table id='myTable' class='table table-bordered table-striped'>
                            <thead>
                            <tr><th><input type='checkbox' id='checkall'></th>";
          } else {
            echo "<div class='table-responsive'>
                    <table id='example' class='table table-bordered table-striped'>
                            <thead>
                              <tr>";
          }
          echo "<th>No</th>
                        <th>NIPD</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Angkatan</th>
                        <th>Jurusan</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>";

          if ($has_filter) {
            $where_clauses = ["a.status_siswa NOT IN ('Lulus', 'Pindah')"];
            if ($filter_kelas != '') {
              $where_clauses[] = "a.kode_kelas='$filter_kelas'";
            }
            if ($filter_angkatan != '') {
              $where_clauses[] = "a.angkatan='$filter_angkatan'";
            }
            if ($filter_cari != '') {
              $where_clauses[] = "(a.nama LIKE '%$filter_cari%' OR a.nisn LIKE '%$filter_cari%' OR a.nipd LIKE '%$filter_cari%')";
            }
            $where_sql = implode(' AND ', $where_clauses);

            $tampil = mysql_query("SELECT a.*, b.nama_kelas, c.jenis_kelamin, d.nama_jurusan 
                                   FROM rb_siswa a 
                                   LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                   LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                   LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan 
                                   WHERE $where_sql 
                                   ORDER BY a.nama ASC");
          }
          $no = 1;
          if (isset($tampil) && $tampil) {
            while ($r = mysql_fetch_array($tampil)) {
              echo "<tr>";
              if ($show_checkbox) {
                $tingkat_row = get_tingkat_kelas_angka($r['nama_kelas']);
                echo "<td><input type='checkbox' class='check-siswa' name='pilih" . $no . "' value='$r[nisn]' data-kelas='$r[kode_kelas]' data-namakelas='$r[nama_kelas]' data-tingkat='$tingkat_row'/></td>";
              }
              echo "<td>$no</td>
                                <td>$r[nipd]</td>
                                <td>$r[nisn]</td>
                                <td>$r[nama]</td>
                                <td>$r[angkatan]</td>
                                <td>$r[nama_jurusan]</td>
                                <td>$r[nama_kelas]</td>
                                <td>$r[status_siswa]</td>
                                
                                ";
              if ($_SESSION['level'] != 'kepala') {
                echo "<td><center>
                                    <a class='btn btn-default btn-xs' title='Lihat Detail' href='?view=siswa&act=detailsiswa&id=$r[nisn]'><span class='glyphicon glyphicon-search'></span></a>
                                    <a class='btn btn-info btn-xs' title='Edit Siswa' href='?view=siswa&act=editsiswa&id=$r[id_siswa]'><span class='glyphicon glyphicon-edit'></span></a>
                                    <a class='btn btn-success btn-xs' title='Penilaian Diri' href='?view=siswa&act=penilaiandiri&id=$r[nisn]'><span class='glyphicon glyphicon-th-list'></span></a>
                                    <a class='btn btn-warning btn-xs' title='Penilaian Teman' href='?view=siswa&act=penilaianteman&id=$r[nisn]'><span class='glyphicon glyphicon-list'></span></a>
                                    <a class='btn btn-danger btn-xs btn-hapus-siswa' title='Delete Siswa' href='?view=siswa&hapus=$r[nisn]' data-nama='" . htmlspecialchars($r['nama']) . "'><span class='glyphicon glyphicon-remove'></span></a>
                                  </center></td>";
              } else {
                echo "<td><center>
                                    <a class='btn btn-default btn-xs' title='Lihat Detail' href='?view=siswa&act=detailsiswa&id=$r[id_siswa]'><span class='glyphicon glyphicon-search'></span></a>
                                    <a class='btn btn-success btn-xs' title='Penilaian Diri' href='?view=siswa&act=penilaiandiri&id=$r[nisn]'><span class='glyphicon glyphicon-th-list'></span></a>
                                    <a class='btn btn-warning btn-xs' title='Penilaian Teman' href='?view=siswa&act=penilaianteman&id=$r[nisn]'><span class='glyphicon glyphicon-list'></span></a>
                                  </center></td>";
              }
              echo "</tr>";
              $no++;
            }
          }
          if (isset($_GET['hapus'])) {
            mysql_query("DELETE FROM rb_siswa where nisn='$_GET[hapus]'");
            echo "<script>document.location='index.php?view=siswa';</script>";
          }
          ?>
          </tbody>
          </table>
          </div><!-- /.table-responsive -->
        <?php
        if (!$has_filter) {
          echo "<center style='padding:60px; color:red'>Silahkan Input Angkatan, Memilih Kelas, atau Cari Nama Siswa Terlebih dahulu...</center>";
        }
        ?>
      </div><!-- /.box-body -->
    <?php if ($_SESSION['level'] != 'kepala') {
      if ($show_checkbox) { ?>
        <style>
          .action-footer-responsive {
            background: #ffffff;
            border-top: 2px solid #eef2f5;
            padding: 14px 18px;
            border-radius: 0 0 4px 4px;
            box-shadow: 0 -2px 6px rgba(0,0,0,0.02);
          }
          .action-toolbar-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
          }
          .action-col-primary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
          }
          .action-input-cluster {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            background: #fbfcfd;
            border: 1px solid #d9e0e7;
            padding: 6px 12px;
            border-radius: 6px;
          }
          .cluster-label {
            white-space: nowrap;
            font-size: 13px;
            font-weight: 600;
            color: #333;
          }
          .select-kelas-target {
            width: auto !important;
            min-width: 210px;
            max-width: 260px;
            height: 32px;
            display: inline-block;
            font-size: 12px;
          }
          .btn-action-proses {
            font-weight: 600;
            white-space: nowrap;
            height: 32px;
            padding: 5px 12px;
            font-size: 12px;
            transition: all 0.2s ease;
          }
          .action-col-secondary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
          }
          .btn-group-cluster {
            display: flex;
            align-items: center;
            gap: 6px;
          }
          .btn-group-cluster .btn {
            height: 32px;
            padding: 5px 10px;
            font-size: 12px;
            white-space: nowrap;
          }
          .input-status-wrap {
            display: inline-flex;
            align-items: center;
            gap: 4px;
          }
          .input-status-wrap select {
            width: auto !important;
            height: 32px;
            padding: 4px 6px;
            font-size: 12px;
            display: inline-block;
          }
          .input-status-wrap button {
            height: 32px;
            padding: 5px 10px;
            font-size: 12px;
          }
          .action-helper-callout {
            margin-top: 10px;
            font-size: 12px;
            color: #495057;
            background: #f1f6fa;
            border-left: 3px solid #3c8dbc;
            padding: 7px 12px;
            border-radius: 0 4px 4px 0;
            display: flex;
            align-items: center;
            gap: 8px;
          }

          /* RESPONSIVE BREAKPOINTS */
          @media (max-width: 1200px) {
            .action-toolbar-grid {
              flex-direction: column;
              align-items: stretch;
            }
            .action-col-primary,
            .action-col-secondary {
              width: 100%;
              justify-content: flex-start;
            }
          }
          @media (max-width: 767px) {
            .action-input-cluster {
              width: 100%;
              flex-direction: column;
              align-items: stretch;
            }
            .select-kelas-target {
              max-width: 100% !important;
              width: 100% !important;
            }
            .btn-action-proses {
              width: 100%;
            }
            .action-col-secondary {
              flex-direction: column;
              align-items: stretch;
            }
            .btn-group-cluster {
              width: 100%;
              justify-content: stretch;
            }
            .btn-group-cluster .btn {
              flex: 1 1 auto;
              text-align: center;
            }
            .input-status-wrap {
              width: 100%;
            }
            .input-status-wrap select {
              flex: 1 1 auto;
            }
          }
        </style>

        <div class='box-footer action-footer-responsive'>
          <div class='action-toolbar-grid'>
            <!-- Grup Utama: Proses Otomatis Kelas (Naik / Pindah / Turun) -->
            <div class='action-col-primary'>
              <div class='action-input-cluster'>
                <span class='cluster-label'>
                  <i class='fa fa-exchange text-primary'></i> Proses Kelas:
                </span>
                <select name='kelaspindah' id='kelaspindah' class='form-control select-kelas-target'>
                  <?php
                  echo "<option value='' data-tingkat='0' data-namakelas=''>-- Pilih Kelas Tujuan --</option>";
                  $kelas_q = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
                  while ($k = mysql_fetch_array($kelas_q)) {
                    $tk = get_tingkat_kelas_angka($k['nama_kelas']);
                    echo "<option value='$k[kode_kelas]' data-tingkat='$tk' data-namakelas='$k[nama_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
                  }
                  ?>
                </select>
                <button type='button' id='btnProsesKelas' class='btn btn-sm btn-info btn-action-proses'>
                  <span id='labelProsesKelas'>&#x21C5; Simpan / Proses Kelas</span>
                </button>
              </div>
            </div>

            <!-- Grup Aksi Tambahan: Pindah Sekolah, Luluskan, Status Akun -->
            <div class='action-col-secondary'>
              <div class='btn-group-cluster'>
                <button type='button' id='btnPindahSekolah' class='btn btn-sm btn-danger' title='Proses Siswa Keluar / Pindah Sekolah'>
                  <i class='fa fa-building-o'></i> Pindah Sekolah
                </button>

                <button type='button' id='btnLuluskanSiswa' class='btn btn-sm btn-success' title='Luluskan Siswa Kelas 12'>
                  <i class='fa fa-graduation-cap'></i> Luluskan
                </button>
              </div>

              <div class='btn-group-cluster'>
                <div class='input-status-wrap'>
                  <select name="status_baru" id="status_baru" class='form-control'>
                    <option value="">- Status Akun -</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                  </select>
                  <button type='button' id='btnUbahStatus' class='btn btn-sm btn-warning' title='Ubah Status Akun Siswa'>
                    Ubah
                  </button>
                </div>

                <a href='index.php?view=siswa' class='btn btn-sm btn-default' title='Batal dan reset pilihan'>
                  Cancel
                </a>
              </div>
            </div>
          </div>

          <!-- Helper Text Dinamis (Penjelasan Otomatis) -->
          <div id='infoHelperKelas' class='action-helper-callout'>
            <i class='fa fa-info-circle text-info'></i>
            <span id='textHelperKelas'>Pilih siswa di tabel dan tentukan kelas tujuan. Sistem akan mendeteksi status <b>Naik Kelas</b>, <b>Pindah Kelas</b>, atau <b>Tinggal Kelas</b> secara otomatis.</span>
          </div>
        </div><!-- /.box-footer -->
    <?php }
    } ?>

      </form>
    </div><!-- /.box -->

    <?php if ($show_checkbox) { ?>
      <!-- Pastikan SweetAlert2 terload -->
      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
      <script>
      (function() {
        function initMasterSiswa() {
          var $ = window.jQuery;
          if (!$) return;

          // Toggle checkall
          $('#checkall').off('click change').on('click change', function() {
            var isChecked = this.checked;
            $('.check-siswa').prop('checked', isChecked);
            $('#myTable tbody tr').toggleClass('row-selected', isChecked);
            updateActionState();
          });

          // Toggle checkbox individual
          $(document).off('change', '.check-siswa').on('change', '.check-siswa', function() {
            $(this).closest('tr').toggleClass('row-selected', this.checked);
            updateActionState();
          });

          // Klik 1 row tabel untuk mencentang / toggle checkbox
          $(document).off('click', '#myTable tbody tr').on('click', '#myTable tbody tr', function(e) {
            // Jangan trigger jika klik link, tombol aksi, input teks, select, dropdown
            if ($(e.target).closest('a, button, input[type="text"], select, .btn, .dropdown-menu').length > 0) {
              return;
            }

            var cb = $(this).find('.check-siswa');
            if (cb.length === 0) return;

            // Jika yang diklik adalah checkbox itu sendiri, biarkan event native change sinkronkan
            if ($(e.target).is('.check-siswa')) {
              $(this).toggleClass('row-selected', cb.prop('checked'));
              updateActionState();
              return;
            }

            // Jika mengklik sel td lainnya, toggle nilai checkbox
            var newState = !cb.prop('checked');
            cb.prop('checked', newState);
            $(this).toggleClass('row-selected', newState);
            updateActionState();
          });

          $('#kelaspindah').off('change').on('change', function() {
            updateActionState();
          });

          function getSelectedInfo() {
            var checkedBoxes = $('.check-siswa:checked');
            var totalChecked = checkedBoxes.length;
            var targetSelect = $('#kelaspindah');
            var selectedOpt  = targetSelect.find('option:selected');
            var targetVal    = targetSelect.val();
            var targetTingkat = parseInt(selectedOpt.data('tingkat')) || 0;
            var targetNama   = selectedOpt.data('namakelas') || '';

            var tingkats = [];
            var sameClassCount = 0;
            checkedBoxes.each(function() {
              var tk = parseInt($(this).data('tingkat')) || 0;
              var currentKls = String($(this).data('kelas') || '');
              if (targetVal !== '' && currentKls === String(targetVal)) {
                sameClassCount++;
              }
              if (tingkats.indexOf(tk) === -1) {
                tingkats.push(tk);
              }
            });

            return {
              checkedBoxes: checkedBoxes,
              totalChecked: totalChecked,
              targetVal: targetVal,
              targetTingkat: targetTingkat,
              targetNama: targetNama,
              tingkats: tingkats,
              sameClassCount: sameClassCount,
              allSameClass: (totalChecked > 0 && targetVal !== '' && sameClassCount === totalChecked)
            };
          }

          function updateActionState() {
            var info = getSelectedInfo();
            var btn = $('#btnProsesKelas');
            var label = $('#labelProsesKelas');
            var helper = $('#textHelperKelas');

            btn.removeClass('btn-info btn-success btn-warning btn-primary btn-default');
            btn.prop('disabled', false);

            if (info.totalChecked === 0 && info.targetVal === '') {
              btn.addClass('btn-info');
              label.html('&#x21C5; Simpan / Proses Kelas');
              helper.html('Centang siswa di tabel dan pilih kelas tujuan untuk memproses kenaikan/pemindahan.');
              return;
            }

            if (info.targetVal === '') {
              btn.addClass('btn-info');
              label.html('&#x21C5; Pilih Kelas Tujuan (' + info.totalChecked + ' Siswa)');
              helper.html('<b>' + info.totalChecked + ' siswa dipilih.</b> Silakan pilih kelas tujuan di dropdown.');
              return;
            }

            if (info.totalChecked === 0) {
              btn.addClass('btn-info');
              label.html('&#x21C5; Centang Siswa Terlebih Dahulu');
              helper.html('Kelas tujuan dipilih: <b>' + info.targetNama + '</b>. Silakan centang minimal satu siswa di tabel.');
              return;
            }

            // CEK JIKA SEMUA SISWA TERPILIH SUDAH DI KELAS TUJUAN (KELAS SAMA)
            if (info.allSameClass) {
              btn.prop('disabled', true).addClass('btn-default');
              label.html('&#x274C; Kelas Tujuan Sama (' + info.totalChecked + ' Siswa)');
              helper.html('<b class="text-danger"><i class="fa fa-ban"></i> Tidak Dapat Diproses:</b> Semua siswa yang dipilih (' + info.totalChecked + ' siswa) sudah berada di kelas <b>' + info.targetNama + '</b>. Silakan pilih kelas tujuan yang berbeda.');
              return;
            }

            if (info.tingkats.length === 1 && info.tingkats[0] > 0 && info.targetTingkat > 0) {
              var sourceTingkat = info.tingkats[0];
              if (info.targetTingkat > sourceTingkat) {
                // NAIK KELAS
                btn.addClass('btn-success');
                label.html('&#x2B06; <b>Naik Kelas</b> (' + info.totalChecked + ' Siswa)');
                helper.html('<b class=\"text-success\"><i class=\"fa fa-arrow-up\"></i> Kenaikan Kelas:</b> ' + info.totalChecked + ' siswa akan dinaikkan tingkatnya ke <b>' + info.targetNama + '</b> dan status diarsipkan sebagai <b>Naik Kelas</b>.');
              } else if (info.targetTingkat === sourceTingkat) {
                // PINDAH KELAS
                btn.addClass('btn-info');
                label.html('&#x21C4; <b>Pindah Kelas</b> (' + info.totalChecked + ' Siswa)');
                helper.html('<b class=\"text-info\"><i class=\"fa fa-exchange\"></i> Pindah Kelas:</b> Tingkat sama. ' + info.totalChecked + ' siswa akan dipindahkan ke rombel/jurusan <b>' + info.targetNama + '</b> dan status diarsipkan sebagai <b>Pindah</b>.');
              } else {
                // TINGGAL / TURUN KELAS
                btn.addClass('btn-warning');
                label.html('&#x2B07; <b>Tinggal Kelas</b> (' + info.totalChecked + ' Siswa)');
                helper.html('<b class=\"text-warning\"><i class=\"fa fa-warning\"></i> Perhatian (Tinggal/Turun Kelas):</b> Kelas tujuan (' + info.targetNama + ') berada di tingkat lebih rendah. Siswa akan diarsipkan dengan status <b>Tinggal Kelas</b>.');
              }
            } else {
              // MULTI TINGKAT
              btn.addClass('btn-primary');
              label.html('&#x21C5; <b>Proses Otomatis</b> (' + info.totalChecked + ' Siswa)');
              helper.html('<b class=\"text-primary\"><i class=\"fa fa-cogs\"></i> Multi-Tingkat:</b> Siswa berasal dari tingkat berbeda. Sistem akan mendeteksi Naik/Pindah/Tinggal Kelas secara otomatis ke <b>' + info.targetNama + '</b>.');
            }

            // Jika ada sebagian siswa yang kelasnya sama
            if (info.sameClassCount > 0) {
              helper.append('<br><span class="text-muted"><i class="fa fa-info-circle text-warning"></i> Catatan: ' + info.sameClassCount + ' siswa sudah berada di kelas ini dan akan otomatis dilewati saat pemrosesan.</span>');
            }
          }

          // ===================== SWEETALERT UNTUK PROSES KELAS =====================
          $('#btnProsesKelas').off('click').on('click', function(e) {
            e.preventDefault();
            var info = getSelectedInfo();

            if (info.totalChecked === 0) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Belum Ada Siswa Dipilih',
                  text: 'Silakan centang minimal satu siswa di tabel terlebih dahulu.',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan centang minimal satu siswa di tabel terlebih dahulu.');
              }
              return;
            }

            if (info.targetVal === '') {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Kelas Tujuan Belum Dipilih',
                  text: 'Silakan pilih kelas tujuan terlebih dahulu.',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan pilih kelas tujuan terlebih dahulu.');
              }
              return;
            }

            // CEGAH JIKA SEMUA SISWA DI KELAS YANG SAMA
            if (info.allSameClass) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'error',
                  title: 'Kelas Tujuan Sama',
                  html: 'Semua siswa yang dipilih sudah berada di kelas <b>' + info.targetNama + '</b>.<br>Silakan pilih kelas tujuan yang berbeda.',
                  confirmButtonColor: '#d33'
                });
              } else {
                alert('Semua siswa yang dipilih sudah berada di kelas ' + info.targetNama);
              }
              return;
            }

            var noteSameClass = '';
            if (info.sameClassCount > 0) {
              noteSameClass = '<div style="margin-top:10px; padding:8px 12px; background:#fff3cd; color:#856404; border-radius:4px; font-size:12px; text-align:left;"><b>⚠️ Catatan:</b> Sebanyak <b>' + info.sameClassCount + '</b> dari ' + info.totalChecked + ' siswa sudah berada di kelas ' + info.targetNama + ' dan akan otomatis dilewati saat pemrosesan.</div>';
            }

            var swalTitle = 'Konfirmasi Proses Kelas';
            var swalHtml = 'Yakin ingin memproses <b>' + info.totalChecked + ' siswa</b> ke kelas <b>' + info.targetNama + '</b>?' + noteSameClass;
            var swalIcon = 'question';
            var confirmBtnColor = '#3085d6';
            var confirmBtnText = 'Ya, Simpan Proses';

            if (info.tingkats.length === 1 && info.tingkats[0] > 0 && info.targetTingkat > 0) {
              var sourceTingkat = info.tingkats[0];
              if (info.targetTingkat > sourceTingkat) {
                swalTitle = 'Konfirmasi Naik Kelas';
                swalHtml = 'Anda akan <b>MENAIKKAN KELAS</b> sebanyak <b>' + info.totalChecked + ' siswa</b> terpilih ke kelas <b>' + info.targetNama + '</b>.' + noteSameClass + '<br><br><small class="text-muted">Data nilai berjalan akan otomatis diarsipkan dengan status <b>Naik Kelas</b>.</small>';
                swalIcon = 'success';
                confirmBtnColor = '#28a745';
                confirmBtnText = 'Ya, Naikkan Kelas!';
              } else if (info.targetTingkat === sourceTingkat) {
                swalTitle = 'Konfirmasi Pindah Kelas';
                swalHtml = 'Anda akan <b>MEMINDAHKAN KELAS</b> sebanyak <b>' + info.totalChecked + ' siswa</b> terpilih ke <b>' + info.targetNama + '</b> (tingkat sama).' + noteSameClass + '<br><br><small class="text-muted">Data berjalan akan otomatis diarsipkan dengan status <b>Pindah</b>.</small>';
                swalIcon = 'info';
                confirmBtnColor = '#17a2b8';
                confirmBtnText = 'Ya, Pindahkan Kelas!';
              } else {
                swalTitle = 'PERINGATAN: Tinggal / Turun Kelas';
                swalHtml = '<div style="color:#d9534f; font-weight:bold; margin-bottom:8px;">Perhatian! Anda memilih kelas tingkat LEBIH RENDAH.</div>Sebanyak <b>' + info.totalChecked + ' siswa</b> akan dipindahkan ke <b>' + info.targetNama + '</b>.' + noteSameClass + '<br><br><small class="text-muted">Data berjalan akan diarsipkan dengan status <b>Tinggal Kelas</b>.</small>';
                swalIcon = 'warning';
                confirmBtnColor = '#f0ad4e';
                confirmBtnText = 'Ya, Lanjutkan (Tinggal Kelas)';
              }
            }

            if (window.Swal) {
              Swal.fire({
                title: swalTitle,
                html: swalHtml,
                icon: swalIcon,
                showCancelButton: true,
                confirmButtonColor: confirmBtnColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Batal'
              }).then(function(result) {
                if (result.isConfirmed) {
                  doSubmitProsesKelas();
                }
              });
            } else {
              if (confirm('Yakin ingin memproses ' + info.totalChecked + ' siswa ke kelas ' + info.targetNama + '?')) {
                doSubmitProsesKelas();
              }
            }
          });

          function doSubmitProsesKelas() {
            var form = $('#formSiswaAction');
            if ($('#hidden_pindahkelas').length === 0) {
              form.append('<input type="hidden" id="hidden_pindahkelas" name="pindahkelas" value="1">');
            }
            form.submit();
          }

          // ===================== SWEETALERT UNTUK PINDAH SEKOLAH =====================
          $('#btnPindahSekolah').off('click').on('click', function(e) {
            e.preventDefault();
            var info = getSelectedInfo();

            if (info.totalChecked === 0) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Belum Ada Siswa Dipilih',
                  text: 'Silakan centang siswa yang akan diproses pindah sekolah.',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan centang siswa yang akan diproses pindah sekolah.');
              }
              return;
            }

            if (window.Swal) {
              Swal.fire({
                title: 'Konfirmasi Pindah Sekolah',
                html: 'Yakin ingin memproses <b>' + info.totalChecked + ' siswa</b> terpilih untuk <b>PINDAH SEKOLAH</b>?<br><br><small class="text-danger">Siswa akan diarsipkan dengan status <b>Pindah</b> dan status aktif siswa dinonaktifkan.</small>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d9534f',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Proses Pindah Sekolah',
                cancelButtonText: 'Batal'
              }).then(function(result) {
                if (result.isConfirmed) {
                  doSubmitPindahSekolah();
                }
              });
            } else {
              if (confirm('Yakin ingin memproses ' + info.totalChecked + ' siswa terpilih untuk PINDAH SEKOLAH?')) {
                doSubmitPindahSekolah();
              }
            }
          });

          function doSubmitPindahSekolah() {
            var form = $('#formSiswaAction');
            if ($('#hidden_pindahsekolah').length === 0) {
              form.append('<input type="hidden" id="hidden_pindahsekolah" name="pindahsekolah" value="1">');
            }
            form.submit();
          }

          // ===================== SWEETALERT UNTUK LULUSKAN SISWA =====================
          $('#btnLuluskanSiswa').off('click').on('click', function(e) {
            e.preventDefault();
            var info = getSelectedInfo();

            if (info.totalChecked === 0) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Belum Ada Siswa Dipilih',
                  text: 'Silakan centang siswa kelas 12 yang akan diluluskan.',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan centang siswa kelas 12 yang akan diluluskan.');
              }
              return;
            }

            if (window.Swal) {
              Swal.fire({
                title: 'Konfirmasi Luluskan Siswa',
                html: 'Yakin ingin meluluskan <b>' + info.totalChecked + ' siswa</b> terpilih?<br><br><small class="text-muted">Khusus untuk siswa Kelas 12. Data kelulusan dan nilai akan diarsipkan secara permanen.</small>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Luluskan Siswa!',
                cancelButtonText: 'Batal'
              }).then(function(result) {
                if (result.isConfirmed) {
                  doSubmitLuluskanSiswa();
                }
              });
            } else {
              if (confirm('Yakin ingin meluluskan ' + info.totalChecked + ' siswa terpilih?')) {
                doSubmitLuluskanSiswa();
              }
            }
          });

          function doSubmitLuluskanSiswa() {
            var form = $('#formSiswaAction');
            if ($('#hidden_luluskansiswa').length === 0) {
              form.append('<input type="hidden" id="hidden_luluskansiswa" name="luluskansiswa" value="1">');
            }
            form.submit();
          }

          // ===================== SWEETALERT UNTUK UBAH STATUS =====================
          $('#btnUbahStatus').off('click').on('click', function(e) {
            e.preventDefault();
            var info = getSelectedInfo();
            var statusVal = $('#status_baru').val();

            if (info.totalChecked === 0) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Belum Ada Siswa Dipilih',
                  text: 'Silakan centang siswa yang ingin diubah status akunnya.',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan centang siswa yang ingin diubah status akunnya.');
              }
              return;
            }

            if (!statusVal) {
              if (window.Swal) {
                Swal.fire({
                  icon: 'warning',
                  title: 'Status Belum Dipilih',
                  text: 'Silakan pilih status baru (Aktif / Tidak Aktif).',
                  confirmButtonColor: '#3085d6'
                });
              } else {
                alert('Silakan pilih status baru (Aktif / Tidak Aktif).');
              }
              return;
            }

            if (window.Swal) {
              Swal.fire({
                title: 'Konfirmasi Ubah Status',
                html: 'Ubah status akun <b>' + info.totalChecked + ' siswa</b> terpilih menjadi <b>' + statusVal + '</b>?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Ubah Status',
                cancelButtonText: 'Batal'
              }).then(function(result) {
                if (result.isConfirmed) {
                  doSubmitUbahStatus();
                }
              });
            } else {
              if (confirm('Ubah status akun ' + info.totalChecked + ' siswa terpilih menjadi ' + statusVal + '?')) {
                doSubmitUbahStatus();
              }
            }
          });

          function doSubmitUbahStatus() {
            var form = $('#formSiswaAction');
            if ($('#hidden_ubahstatus').length === 0) {
              form.append('<input type="hidden" id="hidden_ubahstatus" name="ubahstatus" value="1">');
            }
            form.submit();
          }

          // ===================== SWEETALERT UNTUK HAPUS DATA SISWA =====================
          $(document).off('click', '.btn-hapus-siswa').on('click', '.btn-hapus-siswa', function(e) {
            e.preventDefault();
            var href = $(this).attr('href');
            var nama = $(this).data('nama') || 'siswa ini';
            if (window.Swal) {
              Swal.fire({
                title: 'Hapus Data Siswa?',
                html: 'Apakah Anda yakin ingin menghapus <b>' + nama + '</b>?<br><br><small class="text-danger">Perhatian: Data yang dihapus tidak dapat dikembalikan!</small>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal'
              }).then(function(result) {
                if (result.isConfirmed) {
                  window.location.href = href;
                }
              });
            } else {
              if (confirm('Apakah Anda yakin ingin menghapus ' + nama + '?')) {
                window.location.href = href;
              }
            }
          });

          // Panggil sekali di awal untuk set initial state
          updateActionState();
        }

        // Jalankan saat jQuery ready dan saat window load
        if (typeof jQuery !== 'undefined') {
          jQuery(document).ready(initMasterSiswa);
        }
        window.addEventListener('load', initMasterSiswa);
      })();
      </script>
    <?php } ?>
  </div>
<?php
} elseif ($_GET['act'] == 'tambahsiswa') {
  cek_session_admin();
  if (isset($_POST['tambah'])) {
    $nipd_add_raw = trim((string)(isset($_POST['aa']) ? $_POST['aa'] : ''));
    $nisn_add_raw = trim((string)(isset($_POST['ab']) ? $_POST['ab'] : ''));
    $nik_add_raw  = trim((string)(isset($_POST['ba']) ? $_POST['ba'] : ''));

    if ($nipd_add_raw !== '' && !preg_match('/^[0-9.]+$/', $nipd_add_raw)) {
      show_sweetalert_error('Validasi Gagal!', 'NIPD hanya boleh berisi angka dan titik (.), tidak boleh mengandung huruf, spasi, atau karakter lainnya.');
    }
    if ($nisn_add_raw !== '' && !ctype_digit($nisn_add_raw)) {
      show_sweetalert_error('Validasi Gagal!', 'NISN hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.');
    }
    if ($nik_add_raw !== '' && !ctype_digit($nik_add_raw)) {
      show_sweetalert_error('Validasi Gagal!', 'NIK hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.');
    }
    if ($nisn_add_raw !== '') {
      $nisn_add_cek = mysql_real_escape_string($nisn_add_raw);
      $cek_dup_add = mysql_fetch_array(mysql_query("SELECT id_siswa, nama FROM rb_siswa WHERE TRIM(nisn)='$nisn_add_cek' LIMIT 1"));
      if ($cek_dup_add) {
        show_sweetalert_error('Gagal Menambah Siswa!', "NISN $nisn_add_raw sudah digunakan oleh siswa lain ({$cek_dup_add['nama']}).");
      }
    }
    $nipd_add_val = mysql_real_escape_string($nipd_add_raw);
    $nisn_add_val = mysql_real_escape_string($nisn_add_raw);
    $nik_add_val  = mysql_real_escape_string($nik_add_raw);
   
    $rtrw = explode('/', $_POST['ai']);
    $rt = $rtrw[0];
    $rw = $rtrw[1];
    $dir_gambar = 'foto_siswa/';
    $filename = basename($_FILES['ao']['name']);
    $filenamee = date("YmdHis") . '-' . basename($_FILES['ao']['name']);
    $uploadfile = $dir_gambar . $filenamee;
    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['ao']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
      }
      if (move_uploaded_file($_FILES['ao']['tmp_name'], $uploadfile)) {
        $query = mysql_query("INSERT INTO rb_siswa VALUES(NULL,'$nipd_add_val','$_POST[ac]','$_POST[ad]','$_POST[bd]','$nisn_add_val',
                               '$_POST[bb]','$_POST[bc]','$nik_add_val','$_POST[be]','$_POST[bf]','$_POST[ah]','$rt','$rw',
                               '$_POST[aj]','$_POST[ak]','$_POST[al]','$_POST[am]','$_POST[bg]','$_POST[bh]','$_POST[bi]',
                               '$_POST[bj]','$_POST[bk]','$_POST[bl]','$_POST[bm]','$_POST[bn]','$filenamee','$_POST[ca]',
                               '$_POST[cb]','$_POST[cc]','$_POST[cd]','$_POST[ce]','$_POST[cf]','$_POST[cg]','$_POST[ch]',
                               '$_POST[ci]','$_POST[cj]','$_POST[ck]','$_POST[cl]','$_POST[cm]','$_POST[cn]','$_POST[co]',
                               '$_POST[cp]','$_POST[cq]','$_POST[cr]','$_POST[cs]','$_POST[af]','$_POST[an]','$_POST[bo]',
                               '','$_POST[ae]','$_POST[ag]','0')");
        if (!$query) {
    die('MySQL Error: ' . mysql_error());
}
      } else {
        die('Gagal mengunggah foto siswa. Silakan periksa izin tulis pada folder foto_siswa/.');
      }
    } else {

      $query = mysql_query("INSERT INTO rb_siswa VALUES(NULL,'$nipd_add_val','$_POST[ac]','$_POST[ad]','$_POST[bd]','$nisn_add_val',
                               '$_POST[bb]','$_POST[bc]','$nik_add_val','$_POST[be]','$_POST[bf]','$_POST[ah]','$rt','$rw',
                               '$_POST[aj]','$_POST[ak]','$_POST[al]','$_POST[am]','$_POST[bg]','$_POST[bh]','$_POST[bi]',
                               '$_POST[bj]','$_POST[bk]','$_POST[bl]','$_POST[bm]','$_POST[bn]','','$_POST[ca]',
                               '$_POST[cb]','$_POST[cc]','$_POST[cd]','$_POST[ce]','$_POST[cf]','$_POST[cg]','$_POST[ch]',
                               '$_POST[ci]','$_POST[cj]','$_POST[ck]','$_POST[cl]','$_POST[cm]','$_POST[cn]','$_POST[co]',
                               '$_POST[cp]','$_POST[cq]','$_POST[cr]','$_POST[cs]','$_POST[af]','$_POST[an]','$_POST[bo]',
                               '','$_POST[ae]','$_POST[ag]','0')");
    }
    if (!$query) {
    die('MySQL Error: ' . mysql_error());
}
    echo "<script>document.location='index.php?view=siswa&act=detailsiswa&id=" . urlencode($nisn_add_raw) . "';</script>";
  }

  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Tambah Data Siswa</h3>
                </div>
                <div class='box-body'>

                  <div class='panel-body'>
                    <ul id='myTabs' class='nav nav-tabs' role='tablist'>
                      <li role='presentation' class='active'><a href='#siswa' id='siswa-tab' role='tab' data-toggle='tab' aria-controls='siswa' aria-expanded='true'>Data Siswa </a></li>
                      <li role='presentation' class=''><a href='#ortu' role='tab' id='ortu-tab' data-toggle='tab' aria-controls='ortu' aria-expanded='false'>Data Orang Tua / Wali</a></li>
                    </ul><br>

                    <div id='myTabContent' class='tab-content'>
                      <div role='tabpanel' class='tab-pane fade active in' id='siswa' aria-labelledby='siswa-tab'>
                          <form id='formTambahSiswa' data-no-sweet='true' action='' method='POST' enctype='multipart/form-data' class='form-horizontal'>
                          <div class='col-md-6'>
                            <table class='table table-condensed table-bordered'>
                            <tbody>
                              <tr><th width='130px' scope='row'>NIPD</th> <td><input type='text' inputmode='decimal' pattern='[0-9.]*' class='form-control' name='aa' oninput=\"this.value = this.value.replace(/[^0-9.]/g, '')\"></td></tr>
                              <tr><th scope='row'>NISN</th> <td><input type='text' id='input-nisn-tambah' inputmode='numeric' pattern='[0-9]*' class='form-control' name='ab' autocomplete='off' oninput=\"this.value = this.value.replace(/[^0-9]/g, '')\"><div id='nisn-add-feedback' style='margin-top:5px; font-size:12px; display:none;'></div></td></tr>
                              <tr><th scope='row'>Password</th> <td><input type='text' class='form-control' name='ac'></td></tr>
                              <tr><th scope='row'>Nama Siswa</th> <td><input type='text' class='form-control' name='ad'></td></tr>
                              <tr><th scope='row'>Kelas</th> <td><select class='form-control' name='ae'> 
                                                                            <option value='0' selected>- Pilih Kelas -</option>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    echo "<option value='$a[kode_kelas]'>$a[nama_kelas]</option>";
  }
  echo "</select></td></tr>
                              <tr><th scope='row'>Angkatan</th> 
<td>
  <select class='form-control' name='af'>
    <option value=''>- Pilih Angkatan -</option>";

  $angkatan_query = mysql_query("SELECT * FROM rb_angkatan");
  while ($angkatan = mysql_fetch_array($angkatan_query)) {
    echo "<option value='$angkatan[tahun_angkatan]'>$angkatan[tahun_angkatan]</option>";
  }
  echo "
  </select>
</td>
</tr>
                              <tr><th scope='row'>Jurusan</th> <td><select class='form-control' name='ag'> 
                                                                            <option value='0' selected>- Pilih Jurusan -</option>";
  $jurusan = mysql_query("SELECT * FROM rb_jurusan");
  while ($a = mysql_fetch_array($jurusan)) {
    echo "<option value='$a[kode_jurusan]'>$a[nama_jurusan]</option>";
  }
  echo "</select></td></tr>
                              <tr><th scope='row'>Alamat Siswa</th> <td><input type='text' class='form-control' name='ah'></td></tr>
                              <tr><th scope='row'>RT/RW</th> <td><input type='text' class='form-control' value='00/00' name='ai'></td></tr>
                              <tr><th scope='row'>Dusun</th> <td><input type='text' class='form-control' name='aj'></td></tr>
                              <tr><th scope='row'>Kelurahan</th> <td><input type='text' class='form-control' name='ak'></td></tr>
                              <tr><th scope='row'>Kecamatan</th> <td><input type='text' class='form-control' name='al'></td></tr>
                              <tr><th scope='row'>Kode Pos</th> <td><input type='text' class='form-control' name='am'></td></tr>
                              <tr><th scope='row'>Status Awal</th> <td><input type='text' class='form-control' name='an'></td></tr>
                              <tr><th scope='row'>Foto</th>             <td><div style='position:relative;''>
                                                                            <a class='btn btn-primary' href='javascript:;'>
                                                                              <span class='glyphicon glyphicon-search'></span> Browse..."; ?>
  <input type='file' class='files' name='ao' accept='.png,.jpg,.jpeg' onchange='$("#upload-file-info").html($(this).val());'>
  <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Foto (PNG, JPG). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                          </div>
                              </td></tr>
                            </tbody>
                            </table>
                          </div>
                          <div class='col-md-6'>
                            <table class='table table-condensed table-bordered'>
                            <tbody>
                              <tr><th width='130px' scope='row'>NIK</th> <td><input type='text' inputmode='numeric' pattern='[0-9]*' class='form-control' name='ba' oninput=\"this.value = this.value.replace(/[^0-9]/g, '')\"></td></tr>
                              <tr><th scope='row'>Tempat Lahir</th> <td><input type='text' class='form-control' name='bb'></td></tr>
                              <tr><th scope='row'>Tanggal Lahir</th> <td><input type='date' class='form-control' name='bc'></td></tr>
                              <tr><th scope='row'>Jenis Kelamin</th> <td><select class='form-control' name='bd'> 
                                                                            <option value='0' selected>- Pilih Jenis Kelamin -</option>";
  $jk = mysql_query("SELECT * FROM rb_jenis_kelamin");
  while ($a = mysql_fetch_array($jk)) {
    echo "<option value='$a[id_jenis_kelamin]'>$a[jenis_kelamin]</option>";
  }
  echo "</select></td></tr>
                              <tr><th scope='row'>Agama</th> <td><select class='form-control' name='be'> 
                                                                            <option value='0' selected>- Pilih Agama -</option>";
  $agama = mysql_query("SELECT * FROM rb_agama");
  while ($a = mysql_fetch_array($agama)) {
    echo "<option value='$a[id_agama]'>$a[nama_agama]</option>";
  }
  echo "</select></td></tr>
                              <tr><th scope='row'>Keb. Khusus</th> <td><input type='text' class='form-control' name='bf'></td></tr>
                              <tr><th scope='row'>Jenis Tinggal</th> <td><input type='text' class='form-control' name='bg'></td></tr>
                              <tr><th scope='row'>Transportasi</th> <td><input type='text' class='form-control' name='bh'></td></tr>
                              <tr><th scope='row'>No Telpon</th> <td><input type='text' class='form-control' name='bi'></td></tr>
                              <tr><th scope='row'>No Handpone</th> <td><input type='text' class='form-control' name='bj'></td></tr>
                              <tr><th scope='row'>Alamat Email</th> <td><input type='text' class='form-control' name='bk'></td></tr>
                              <tr><th scope='row'>SKHUN</th> <td><input type='text' class='form-control' name='bl'></td></tr>
                              <tr><th scope='row'>Penerima KPS</th> <td><input type='text' class='form-control' name='bm'></td></tr>
                              <tr><th scope='row'>No KPS</th> <td><input type='text' class='form-control' name='bn'></td></tr>
                              <tr><th scope='row'>Status Siswa</th> <td><input type='radio' name='bo' value='Aktif' checked> Aktif
                                                                        <input type='radio' name='bo' value='Tidak Aktif'> Tidak Aktif </td></tr>
                            </tbody>
                            </table>
                          </div>  
                          <div style='clear:both'></div>
                          <div class='box-footer'>
                            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                            <a href='index.php?view=siswa'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                          </div> 
                      </div>

                      <div role='tabpanel' class='tab-pane fade' id='ortu' aria-labelledby='ortu-tab'>
                          <div class='col-md-12'>
                            <table class='table table-condensed table-bordered'>
                            <tbody>
                              <tr bgcolor=#e3e3e3><th width='130px' scope='row'>Nama Ayah</th> <td><input type='text' class='form-control' name='ca'></td></tr>
                              <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' name='cb'></td></tr>
                              <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' name='cc'></td></tr>
                              <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' name='cd'></td></tr>
                              <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' name='ce'></td></tr>
                              <tr><th scope='row'>Kebutuhan Khusus</th> <td><input type='text' class='form-control' name='cf'></td></tr>
                              <tr><th scope='row'>No Telpon</th> <td><input type='text' class='form-control' name='cg'></td></tr>
                              <tr><th scope='row' coslpan='2'><br></th></tr>
                              <tr bgcolor=#e3e3e3><th scope='row'>Nama Ibu</th> <td><input type='text' class='form-control' name='ch'></td></tr>
                              <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' name='ci'></td></tr>
                              <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' name='cj'></td></tr>
                              <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' name='ck'></td></tr>
                              <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' name='cl'></td></tr>
                              <tr><th scope='row'>Kebutuhan Khusus</th> <td><input type='text' class='form-control' name='cm'></td></tr>
                              <tr><th scope='row'>No Telpon</th> <td><input type='text' class='form-control' name='cn'></td></tr>
                              <tr><th scope='row' coslpan='2'><br></th></tr>
                              <tr bgcolor=#e3e3e3><th scope='row'>Nama Wali</th> <td><input type='text' class='form-control' name='co'></td></tr>
                              <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' name='cp'></td></tr>
                              <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' name='cq'></td></tr>
                              <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' name='cr'></td></tr>
                              <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' name='cs'></td></tr>
                            </tbody>
                            </table>
                          </div>
                          <div class='box-footer'>
                            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
                            <a href='index.php?view=siswa'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                          </div>
                          </form>
                          <script>
                          (function() {
                            var form = document.getElementById('formTambahSiswa');
                            if (!form) return;

                            var elNisn = form.querySelector('input[name=\"ab\"]');
                            var feedbackEl = document.getElementById('nisn-add-feedback');
                            var submitBtns = form.querySelectorAll('button[type=\"submit\"][name=\"tambah\"]');
                            var nisnIsDuplicate = false;
                            var nisnDuplicateMsg = '';
                            var nisnIsChecking = false;
                            var checkTimer = null;
                            var reqSeq = 0;

                            function escHtmlAdd(str) {
                              return String(str)
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;')
                                .replace(/\"/g, '&quot;')
                                .replace(/'/g, '&#39;');
                            }

                            function setSubmitDisabledAdd(disabled) {
                              for (var i = 0; i < submitBtns.length; i++) {
                                submitBtns[i].disabled = disabled;
                              }
                            }

                            function setNisnStateAdd(state, htmlMsg, plainMsg) {
                              if (!elNisn || !feedbackEl) return;
                              if (state === 'duplicate') {
                                nisnIsDuplicate = true;
                                nisnDuplicateMsg = plainMsg || 'NISN tersebut sudah ada dan tidak bisa ditambahkan ulang.';
                                elNisn.style.borderColor = '#dd4b39';
                                elNisn.style.boxShadow = 'inset 0 1px 1px rgba(0,0,0,.075), 0 0 6px rgba(221,75,57,.4)';
                                feedbackEl.innerHTML = htmlMsg;
                                feedbackEl.style.display = 'block';
                                setSubmitDisabledAdd(true);
                              } else if (state === 'checking') {
                                nisnIsDuplicate = false;
                                nisnDuplicateMsg = '';
                                elNisn.style.borderColor = '';
                                elNisn.style.boxShadow = '';
                                feedbackEl.innerHTML = '<span style=\"color:#666;\"><i class=\"fa fa-spinner fa-spin\"></i> Memeriksa ketersediaan NISN...</span>';
                                feedbackEl.style.display = 'block';
                                setSubmitDisabledAdd(true);
                              } else if (state === 'ok') {
                                nisnIsDuplicate = false;
                                nisnDuplicateMsg = '';
                                elNisn.style.borderColor = '#00a65a';
                                elNisn.style.boxShadow = 'none';
                                feedbackEl.innerHTML = '<span style=\"color:#00a65a;\"><i class=\"fa fa-check-circle\"></i> NISN tersedia dan dapat digunakan.</span>';
                                feedbackEl.style.display = 'block';
                                setSubmitDisabledAdd(false);
                              } else {
                                nisnIsDuplicate = false;
                                nisnDuplicateMsg = '';
                                elNisn.style.borderColor = '';
                                elNisn.style.boxShadow = '';
                                feedbackEl.innerHTML = '';
                                feedbackEl.style.display = 'none';
                                setSubmitDisabledAdd(false);
                              }
                            }

                            function checkNisnAdd() {
                              if (!elNisn) return;
                              var val = elNisn.value.trim();
                              if (val === '') {
                                nisnIsChecking = false;
                                reqSeq++;
                                setNisnStateAdd('idle');
                                return;
                              }
                              if (/[^0-9]/.test(val)) {
                                nisnIsChecking = false;
                                reqSeq++;
                                setNisnStateAdd('duplicate', '<span style=\"color:#dd4b39; font-weight:600;\"><i class=\"fa fa-exclamation-triangle\"></i> NISN hanya boleh berisi angka (0-9).</span>', 'NISN hanya boleh berisi angka (0-9).');
                                return;
                              }

                              var currentSeq = ++reqSeq;
                              nisnIsChecking = true;
                              setNisnStateAdd('checking');

                              var xhr = new XMLHttpRequest();
                              xhr.open('GET', 'application/cek_nisn_duplikat.php?nisn=' + encodeURIComponent(val), true);
                              xhr.onreadystatechange = function() {
                                if (xhr.readyState !== 4 || currentSeq !== reqSeq) return;
                                nisnIsChecking = false;
                                if (xhr.status === 200) {
                                  try {
                                    var res = JSON.parse(xhr.responseText);
                                    if (res && res.duplicate) {
                                      var pemilik = res.nama ? res.nama : 'siswa lain';
                                      var infoKelas = res.kelas ? ' (' + res.kelas + ')' : '';
                                      var plain = 'NISN ' + val + ' sudah ada (digunakan oleh ' + pemilik + infoKelas + ') dan tidak bisa ditambahkan ulang.';
                                      var html = '<span style=\"color:#dd4b39; font-weight:600;\"><i class=\"fa fa-exclamation-triangle\"></i> NISN tersebut sudah ada (digunakan oleh <b>' + escHtmlAdd(pemilik) + '</b>' + escHtmlAdd(infoKelas) + ') dan tidak bisa ditambahkan ulang.</span>';
                                      setNisnStateAdd('duplicate', html, plain);
                                    } else if (res && res.error) {
                                      setNisnStateAdd('idle');
                                    } else {
                                      setNisnStateAdd('ok');
                                    }
                                  } catch (err) {
                                    setNisnStateAdd('idle');
                                  }
                                } else {
                                  setNisnStateAdd('idle');
                                }
                              };
                              xhr.send();
                            }

                            if (elNisn) {
                              elNisn.addEventListener('input', function() {
                                clearTimeout(checkTimer);
                                var val = elNisn.value.trim();
                                if (val === '') {
                                  nisnIsChecking = false;
                                  reqSeq++;
                                  setNisnStateAdd('idle');
                                  return;
                                }
                                checkTimer = setTimeout(checkNisnAdd, 250);
                              });
                              elNisn.addEventListener('blur', function() {
                                clearTimeout(checkTimer);
                                checkNisnAdd();
                              });
                            }

                            form.addEventListener('submit', function(e) {
                              var elNipd = form.querySelector('input[name=\"aa\"]');
                              var elNik  = form.querySelector('input[name=\"ba\"]');
                              var nipdVal = elNipd ? elNipd.value.trim() : '';
                              var nisnVal = elNisn ? elNisn.value.trim() : '';
                              var nikVal  = elNik ? elNik.value.trim() : '';

                              if (nisnIsChecking) {
                                e.preventDefault();
                                return;
                              }

                              if (nisnIsDuplicate) {
                                e.preventDefault();
                                if (elNisn) elNisn.focus();
                                if (typeof Swal !== 'undefined') {
                                  Swal.fire({ icon: 'error', title: 'NISN Sudah Ada!', text: nisnDuplicateMsg, confirmButtonColor: '#d33' });
                                } else {
                                  alert(nisnDuplicateMsg);
                                }
                                return;
                              }

                              if (nipdVal !== '' && /[^0-9.]/.test(nipdVal)) {
                                e.preventDefault();
                                if (typeof Swal !== 'undefined') {
                                  Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NIPD hanya boleh berisi angka dan titik (.), tidak boleh mengandung karakter lain.', confirmButtonColor: '#d33' });
                                } else {
                                  alert('NIPD hanya boleh berisi angka dan titik (.).');
                                }
                                return;
                              }

                              if (nisnVal !== '' && /[^0-9]/.test(nisnVal)) {
                                e.preventDefault();
                                if (typeof Swal !== 'undefined') {
                                  Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NISN hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.', confirmButtonColor: '#d33' });
                                } else {
                                  alert('NISN hanya boleh berisi angka (0-9).');
                                }
                                return;
                              }
                              if (nikVal !== '' && /[^0-9]/.test(nikVal)) {
                                e.preventDefault();
                                if (typeof Swal !== 'undefined') {
                                  Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NIK hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.', confirmButtonColor: '#d33' });
                                } else {
                                  alert('NIK hanya boleh berisi angka (0-9).');
                                }
                                return;
                              }
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                  title: 'Memproses...',
                                  text: 'Mohon tunggu sebentar',
                                  allowOutsideClick: false,
                                  allowEscapeKey: false,
                                  showConfirmButton: false,
                                  didOpen: function() { Swal.showLoading(); }
                                });
                              }
                            });
                          })();
                          </script>
                      </div>
                    </div>
                  </div>

                </div>
            </div>
        </div>";
} elseif ($_GET['act'] == 'editsiswa') {
  // cek_session_siswa();
  if (isset($_POST['update1'])) {
    $get_id_esc = mysql_real_escape_string($_GET['id']);
    $current_siswa = mysql_fetch_array(mysql_query("SELECT id_siswa, nisn, nama, status_siswa, nipd, kode_kelas, angkatan, kode_jurusan FROM rb_siswa WHERE id_siswa='$get_id_esc' LIMIT 1"));
    if (!$current_siswa) {
      $current_siswa = mysql_fetch_array(mysql_query("SELECT id_siswa, nisn, nama, status_siswa, nipd, kode_kelas, angkatan, kode_jurusan FROM rb_siswa WHERE nisn='$get_id_esc' LIMIT 1"));
    }
    if (!$current_siswa) {
      show_sweetalert_error('Gagal!', 'Data siswa tidak ditemukan.');
    }

    $id_siswa_int = (int)$current_siswa['id_siswa'];
    $nisn_lama = trim((string)$current_siswa['nisn']);
    $nisn_berubah = false;
    $nisn_lama_duplikat = false;
    $nisn_baru_raw = $nisn_lama;

    if ($_SESSION['level'] == 'superuser') {
      $nisn_baru_raw = trim((string)$_POST['ab']);
      $nisn_berubah = ($nisn_baru_raw !== $nisn_lama);

      if ($nisn_berubah) {
        // Pengaman 1: NISN baru tidak boleh kosong
        if ($nisn_baru_raw === '') {
          show_sweetalert_error('Gagal Mengubah NISN!', 'NISN baru tidak boleh kosong.');
        }

        // Pengaman 1b: NISN harus angka saja (number only)
        if (!ctype_digit($nisn_baru_raw)) {
          show_sweetalert_error('Gagal Mengubah NISN!', 'NISN hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.');
        }

        // Pengaman 2: Pastikan NISN baru belum dipakai oleh siswa lain
        $nisn_baru_cek = mysql_real_escape_string($nisn_baru_raw);
        $cek_dup_baru = mysql_fetch_array(mysql_query("SELECT id_siswa, nama FROM rb_siswa WHERE nisn='$nisn_baru_cek' AND id_siswa != $id_siswa_int LIMIT 1"));
        if ($cek_dup_baru) {
          show_sweetalert_error('Gagal Mengubah NISN!', "NISN $nisn_baru_raw sudah digunakan oleh siswa lain ({$cek_dup_baru['nama']}). Perubahan dibatalkan agar data tidak bentrok.");
        }

        // Pengaman 3: Cek apakah NISN lama dipakai lebih dari 1 baris siswa (kasus duplikat)
        if ($nisn_lama !== '') {
          $nisn_lama_cek = mysql_real_escape_string($nisn_lama);
          $cek_dup_lama = mysql_fetch_array(mysql_query("SELECT COUNT(*) AS jml FROM rb_siswa WHERE nisn='$nisn_lama_cek'"));
          if ($cek_dup_lama && (int)$cek_dup_lama['jml'] > 1) {
            $nisn_lama_duplikat = true;
          }
        }
      }

      $nisn_val = mysql_real_escape_string($nisn_baru_raw);
      $nama_val = mysql_real_escape_string($_POST['ad']);
    } else {
      $nisn_val = mysql_real_escape_string($current_siswa['nisn']);
      $nama_val = mysql_real_escape_string($current_siswa['nama']);
    }

    $nik_raw = trim((string)(isset($_POST['ba']) ? $_POST['ba'] : ''));
    if ($nik_raw !== '' && !ctype_digit($nik_raw)) {
      show_sweetalert_error('Validasi Gagal!', 'NIK hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.');
    }
    $nik_val = mysql_real_escape_string($nik_raw);
    
    if ($_SESSION['level'] == 'siswa') {
      $status_siswa_val = mysql_real_escape_string($current_siswa['status_siswa']);
      $nipd_val = mysql_real_escape_string($current_siswa['nipd']);
      $kelas_val = mysql_real_escape_string($current_siswa['kode_kelas']);
      $angkatan_val = mysql_real_escape_string($current_siswa['angkatan']);
      $jurusan_val = mysql_real_escape_string($current_siswa['kode_jurusan']);
    } else {
      $status_siswa_val = mysql_real_escape_string($_POST['bo']);
      $nipd_raw = trim((string)(isset($_POST['aa']) ? $_POST['aa'] : ''));
      if ($nipd_raw !== '' && !preg_match('/^[0-9.]+$/', $nipd_raw)) {
        show_sweetalert_error('Validasi Gagal!', 'NIPD hanya boleh berisi angka dan titik (.), tidak boleh mengandung huruf, spasi, atau karakter lainnya.');
      }
      $nipd_val = mysql_real_escape_string($nipd_raw);
      $kelas_val = mysql_real_escape_string($_POST['ae']);
      $angkatan_val = mysql_real_escape_string($_POST['af']);
      $jurusan_val = mysql_real_escape_string($_POST['ag']);
    }

    $rtrw = explode('/', $_POST['ai']);
    $rt = $rtrw[0];
    $rw = $rtrw[1];
    $dir_gambar = 'foto_siswa/';
    $filename = basename($_FILES['ao']['name']);
    $filenamee = date("YmdHis") . '-' . basename($_FILES['ao']['name']);
    $uploadfile = $dir_gambar . $filenamee;
    $update_ok = false;

    if ($filename != '') {
      if (is_video_or_audio_file($filename, $_FILES['ao']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
      }
      if (move_uploaded_file($_FILES['ao']['tmp_name'], $uploadfile)) {
        $result = mysql_query("UPDATE rb_siswa SET 
                               nipd        = '$nipd_val',
                               nisn   = '$nisn_val',
                               password         = '$_POST[ac]',
                               nama       = '$nama_val',
                               kode_kelas    = '$kelas_val',
                               angkatan   = '$angkatan_val',
                               kode_jurusan   = '$jurusan_val',
                               alamat        = '$_POST[ah]',
                               rt         = '$rt',
                               rw   = '$rw',
                               dusun    = '$_POST[aj]',
                               kelurahan       = '$_POST[ak]',
                               kecamatan     = '$_POST[al]',
                               kode_pos      = '$_POST[am]',
                               status_awal   = '$_POST[an]',
                               foto = '$filenamee',

                               nik = '$nik_val',
                               tempat_lahir = '$_POST[bb]',
                               tanggal_lahir = '$_POST[bc]',
                               id_jenis_kelamin = '$_POST[bd]',
                               id_agama = '$_POST[be]',
                               kebutuhan_khusus = '$_POST[bf]',
                               jenis_tinggal = '$_POST[bg]',
                               alat_transportasi = '$_POST[bh]',
                               telepon = '$_POST[bi]',
                               hp = '$_POST[bj]',
                               email = '$_POST[bk]',
                               skhun = '$_POST[bl]',
                               penerima_kps = '$_POST[bm]',
                               no_kps = '$_POST[bn]',
                               status_siswa = '$status_siswa_val' WHERE id_siswa='$id_siswa_int'");
        if (!$result) {
            die('Invalid query111: ' . mysql_error());
        }
        $update_ok = true;
      }
    } else {
      $result = mysql_query("UPDATE rb_siswa SET 
                               nipd        = '$nipd_val',
                               nisn   = '$nisn_val',
                               password         = '$_POST[ac]',
                               nama       = '$nama_val',
                               kode_kelas    = '$kelas_val',
                               angkatan   = '$angkatan_val',
                               kode_jurusan   = '$jurusan_val',
                               alamat        = '$_POST[ah]',
                               rt         = '$rt',
                               rw   = '$rw',
                               dusun    = '$_POST[aj]',
                               kelurahan       = '$_POST[ak]',
                               kecamatan     = '$_POST[al]',
                               kode_pos      = '$_POST[am]',
                               status_awal   = '$_POST[an]',

                               nik = '$nik_val',
                               tempat_lahir = '$_POST[bb]',
                               tanggal_lahir = '$_POST[bc]',
                               id_jenis_kelamin = '$_POST[bd]',
                               id_agama = '$_POST[be]',
                               kebutuhan_khusus = '$_POST[bf]',
                               jenis_tinggal = '$_POST[bg]',
                               alat_transportasi = '$_POST[bh]',
                               telepon = '$_POST[bi]',
                               hp = '$_POST[bj]',
                               email = '$_POST[bk]',
                               skhun = '$_POST[bl]',
                               penerima_kps = '$_POST[bm]',
                               no_kps = '$_POST[bn]',
                               status_siswa = '$status_siswa_val' WHERE id_siswa='$id_siswa_int'");
      if (!$result) {
          die('Invalid query11: ' . mysql_error());
      }
      $update_ok = true;
    }

    // Redirect aman (jika URL awal pakai NISN lama, arahkan ke id_siswa agar tidak kosong)
    $redirect_id = ($nisn_berubah && (string)$_GET['id'] === (string)$nisn_lama) ? $id_siswa_int : $_GET['id'];
    $redirect_url = "index.php?view=siswa&act=editsiswa&id=" . urlencode($redirect_id);

    // Sinkronkan NISN ke seluruh tabel relasi bila NISN berubah dan tidak duplikat
    if ($update_ok && $nisn_berubah) {
      if ($nisn_lama_duplikat) {
        show_sweetalert_warning(
          'NISN Diubah (Tanpa Sinkronisasi Relasi)',
          "NISN siswa berhasil diubah dari $nisn_lama menjadi $nisn_baru_raw di data siswa. Namun karena NISN lama ($nisn_lama) juga dipakai oleh siswa lain, data pada tabel relasi tidak dipindahkan otomatis agar data siswa lain tidak ikut berpindah.",
          $redirect_url
        );
      } else {
        $cascade_res = cascade_update_nisn($nisn_lama, $nisn_baru_raw);
        if (!empty($cascade_res['errors'])) {
          show_sweetalert_warning(
            'NISN Diubah dengan Catatan',
            "NISN berhasil diubah dari $nisn_lama menjadi $nisn_baru_raw ({$cascade_res['total_rows']} data di {$cascade_res['updated_tables']} tabel ikut disinkronkan). Kendala: " . implode('; ', $cascade_res['errors']),
            $redirect_url
          );
        } else {
          show_sweetalert_success(
            'Berhasil!',
            "NISN berhasil diubah dari $nisn_lama menjadi $nisn_baru_raw. Sebanyak {$cascade_res['total_rows']} data pada {$cascade_res['updated_tables']} tabel terkait ikut ter-update otomatis.",
            $redirect_url
          );
        }
      }
    }

    echo "<script>document.location='" . addslashes($redirect_url) . "';</script>";
  }

  if (isset($_POST['update2'])) {
    mysql_query("UPDATE rb_siswa SET 
                               nama_ayah        = '$_POST[ca]',
                               tahun_lahir_ayah   = '$_POST[cb]',
                               pendidikan_ayah         = '$_POST[cc]',
                               pekerjaan_ayah       = '$_POST[cd]',
                               penghasilan_ayah    = '$_POST[ce]',
                               kebutuhan_khusus_ayah   = '$_POST[cf]',
                               no_telpon_ayah   = '$_POST[cg]',

                               nama_ibu        = '$_POST[ch]',
                               tahun_lahir_ibu   = '$_POST[ci]',
                               pendidikan_ibu         = '$_POST[cj]',
                               pekerjaan_ibu       = '$_POST[ck]',
                               penghasilan_ibu    = '$_POST[cl]',
                               kebutuhan_khusus_ibu   = '$_POST[cm]',
                               no_telpon_ibu   = '$_POST[cn]',

                               nama_wali        = '$_POST[co]',
                               tahun_lahir_wali   = '$_POST[cp]',
                               pendidikan_wali         = '$_POST[cq]',
                               pekerjaan_wali       = '$_POST[cr]',
                               penghasilan_wali    = '$_POST[cs]' where nisn='$_POST[nisn]'");

    echo "<script>document.location='index.php?view=siswa&act=editsiswa&id=" . $_POST['nisn'] . "';</script>";
  }
  if ($_SESSION['level'] == 'siswa') {
    $id = $_SESSION['id_siswa'];
    $close = 'readonly=on';
  } else {
    $id = $_GET['id'];
    $close = '';
  }
  
  if ($_SESSION['level'] == 'superuser') {
    $readonly_non_admin = '';
    $lock_icon = '';
  } else {
    $readonly_non_admin = 'readonly="on"';
    $lock_icon = ' <i class="fa fa-lock" style="color: red;" title="Terkunci (Hanya bisa diedit oleh Admin)"></i>';
  }
  
  if ($_SESSION['level'] == 'siswa') {
    $disabled_siswa = 'disabled';
    $lock_status_siswa = ' <i class="fa fa-lock" style="color: red;" title="Terkunci (Hanya bisa diedit oleh Admin/Guru)"></i>';
    $close_siswa = 'readonly="on"';
    $disabled_siswa_select = 'disabled';
    $lock_icon_siswa = ' <i class="fa fa-lock" style="color: red;" title="Terkunci (Hanya bisa diedit oleh Admin/Guru)"></i>';
  } else {
    $disabled_siswa = '';
    $lock_status_siswa = '';
    $close_siswa = '';
    $disabled_siswa_select = '';
    $lock_icon_siswa = '';
  }
  $edit = mysql_query("SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                              LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                  LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan
                                    LEFT JOIN rb_agama e ON a.id_agama=e.id_agama 
                                      where (a.id_siswa='$id' OR a.nisn='$id')");

  $s = mysql_fetch_array($edit);
  // echo $s['id_siswa'];
  // echo "SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
  //                             LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
  //                                 LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan
  //                                   LEFT JOIN rb_agama e ON a.id_agama=e.id_agama 
  //                                     where a.id_siswa='$id'";
  // var_dump($s);
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Edit Data Siswa</h3>
                </div>
                <div class='box-body'>";

  if ($_SESSION['level'] == 'siswa') {
    echo "<div class='alert alert-warning alert-dismissible fade in' role='alert'> 
                          <button type='button' class='close' data-dismiss='alert' aria-label='Close'>
                          <span aria-hidden='true'>×</span></button> <strong>Perhatian!</strong> - Semua Data-data yang ada dibawah ini akan digunakan untuk keperluan pihak sekolah, jadi tolong di isi dengan data sebenarnya dan jika kedapatan data yang diisikan tidak seuai dengan yang sebenarnya, maka pihak sekolah akan memberikan sanksi tegas !!!
                    </div>";
  }

  echo "<div class='panel-body'>
                    <ul id='myTabs' class='nav nav-tabs' role='tablist'>
                      <li role='presentation' class='active'><a href='#siswa' id='siswa-tab' role='tab' data-toggle='tab' aria-controls='siswa' aria-expanded='true'>Data Siswa </a></li>
                      <li role='presentation' class=''><a href='#ortu' role='tab' id='ortu-tab' data-toggle='tab' aria-controls='ortu' aria-expanded='false'>Data Orang Tua / Wali</a></li>
                    </ul><br>

                    <div id='myTabContent' class='tab-content'>
                    <div role='tabpanel' class='tab-pane fade active in' id='siswa' aria-labelledby='siswa-tab'>
                        <form id='formEditSiswa' data-no-sweet='true' action='' method='POST' enctype='multipart/form-data' class='form-horizontal'>
                        <div class='col-md-7'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th style='background-color:#E7EAEC' width='160px' rowspan='17'>";
  if (trim($s['foto']) == '') {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/$s[foto]'>";
  }
  $nisn_help = ($_SESSION['level'] == 'superuser') ? "<small class='text-muted' style='display:block;margin-top:3px;'><i class='fa fa-info-circle'></i> Mengubah NISN akan otomatis memperbarui NISN di seluruh tabel terkait (nilai, absensi, raport, dll).</small>" : "";
  echo "</th></tr>
                            <input type='hidden' value='$s[nipd]' name='id'>
                            <tr><th width='120px' scope='row'>NIPD $lock_icon_siswa</th> <td><input type='text' inputmode='decimal' pattern='[0-9.]*' class='form-control' value='" . htmlspecialchars($s['nipd'], ENT_QUOTES) . "' name='aa' oninput=\"this.value = this.value.replace(/[^0-9.]/g, '')\" $close_siswa></td></tr>
                            <tr><th scope='row'>NISN $lock_icon</th> <td><input type='text' id='input-nisn-edit' data-id-siswa='" . (int)$s['id_siswa'] . "' inputmode='numeric' pattern='[0-9]*' class='form-control' value='" . htmlspecialchars($s['nisn'], ENT_QUOTES) . "' name='ab' autocomplete='off' oninput=\"this.value = this.value.replace(/[^0-9]/g, '')\" $readonly_non_admin><div id='nisn-edit-feedback' style='margin-top:5px; font-size:12px; display:none;'></div>$nisn_help</td></tr>
                            <tr><th scope='row'>Password</th> <td><input type='text' class='form-control' value='$s[password]' name='ac'></td></tr>
                            <tr><th scope='row'>Nama Siswa $lock_icon</th> <td><input type='text' class='form-control' value='$s[nama]' name='ad' $readonly_non_admin></td></tr>
                            <tr><th scope='row'>Kelas $lock_icon_siswa</th> <td><select class='form-control' name='ae' $disabled_siswa_select> 
                                                                          <option value='0' selected>- Pilih Kelas -</option>";
  $kelas = mysql_query("SELECT * FROM rb_kelas");
  while ($a = mysql_fetch_array($kelas)) {
    if ($_SESSION['level'] == 'siswa') {
      if ($a['kode_kelas'] == $s['kode_kelas']) {
        echo "<option value='$a[kode_kelas]' selected>$a[nama_kelas]</option>";
      }
    } else {
      if ($a['kode_kelas'] == $s['kode_kelas']) {
        echo "<option value='$a[kode_kelas]' selected>$a[nama_kelas]</option>";
      } else {
        echo "<option value='$a[kode_kelas]'>$a[nama_kelas]</option>";
      }
    }
  }
  echo "</select></td></tr>";
  if ($_SESSION['level'] == 'superuser') {
    $disabled_angkatan = '';
    $name_select_angkatan = 'af';
    $hidden_angkatan = '';
  } else {
    $disabled_angkatan = 'disabled';
    $name_select_angkatan = '';
    $hidden_angkatan = "<input type='hidden' class='form-control' value='$s[angkatan]' name='af'>";
  }

  echo "
<tr>
  <th scope='row'>Angkatan $lock_icon_siswa</th> 
  <td>
    $hidden_angkatan
    <select class='form-control' name='$name_select_angkatan' $disabled_angkatan>
      <option value=''>- Pilih Angkatan -</option>
";

  $angkatan_query = mysql_query("SELECT * FROM rb_angkatan");
  while ($angkatan = mysql_fetch_array($angkatan_query)) {
    $selected = ($angkatan['tahun_angkatan'] == $s['angkatan']) ? 'selected' : '';
    echo "<option value='{$angkatan['tahun_angkatan']}' $selected>{$angkatan['tahun_angkatan']}</option>";
  }

  echo "
    </select>
  </td>
</tr>
";
  echo " <tr><th scope='row'>Jurusan $lock_icon_siswa</th> <td><select class='form-control' name='ag' $disabled_siswa_select> 
                                                                          <option value='0' selected>- Pilih Jurusan -</option>";
  $jurusan = mysql_query("SELECT * FROM rb_jurusan");
  while ($a = mysql_fetch_array($jurusan)) {
    if ($_SESSION['level'] == 'siswa') {
      if ($a['kode_jurusan'] == $s['kode_jurusan']) {
        echo "<option value='$a[kode_jurusan]' selected>$a[nama_jurusan]</option>";
      }
    } else {
      if ($a['kode_jurusan'] == $s['kode_jurusan']) {
        echo "<option value='$a[kode_jurusan]' selected>$a[nama_jurusan]</option>";
      } else {
        echo "<option value='$a[kode_jurusan]'>$a[nama_jurusan]</option>";
      }
    }
  }
  echo "</select></td></tr>
                            <tr><th scope='row'>Alamat Siswa</th> <td><input type='text' class='form-control' value='$s[alamat]' name='ah'></td></tr>
                            <tr><th scope='row'>RT/RW</th> <td><input type='text' class='form-control' value='$s[rt]/$s[rw]' name='ai'></td></tr>
                            <tr><th scope='row'>Dusun</th> <td><input type='text' class='form-control' value='$s[dusun]' name='aj'></td></tr>
                            <tr><th scope='row'>Kelurahan</th> <td><input type='text' class='form-control' value='$s[kelurahan]' name='ak'></td></tr>
                            <tr><th scope='row'>Kecamatan</th> <td><input type='text' class='form-control' value='$s[kecamatan]' name='al'></td></tr>
                            <tr><th scope='row'>Kode Pos</th> <td><input type='text' class='form-control' value='$s[kode_pos]' name='am'></td></tr>
                            <tr><th scope='row'>Status Awal</th> <td><input type='text' class='form-control' value='$s[status_awal]' name='an' $close></td></tr>
                            <tr><th scope='row'>Ganti Foto</th>             <td><div style='position:relative;''>
                                                                          <a class='btn btn-primary' href='javascript:;'>
                                                                            <span class='glyphicon glyphicon-search'></span> Browse..."; ?>
  <input type='file' class='files' name='ao' accept='.png,.jpg,.jpeg' onchange='$("#upload-file-info").html($(this).val());'>
  <?php echo "</a> <span style='width:155px' class='label label-info' id='upload-file-info'></span>
                  <small style='display:block; color:#777; margin-top:5px;'>Mendukung Foto (PNG, JPG). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small>
                                                                        </div>
                            </td></tr>
                          </tbody>
                          </table>
                        </div>
                        <div class='col-md-5'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th width='120px' scope='row'>NIK</th> <td><input type='text' inputmode='numeric' pattern='[0-9]*' class='form-control' value='" . htmlspecialchars($s['nik'], ENT_QUOTES) . "' name='ba' oninput=\"this.value = this.value.replace(/[^0-9]/g, '')\"></td></tr>
                            <tr><th scope='row'>Tempat Lahir</th> <td><input type='text' class='form-control' value='$s[tempat_lahir]' name='bb'></td></tr>
                            <tr><th scope='row'>Tanggal Lahir</th> <td><input type='text' class='form-control' value='$s[tanggal_lahir]' name='bc'></td></tr>
                            <tr><th scope='row'>Jenis Kelamin</th> <td><select class='form-control' name='bd'> 
                                                                          <option value='0' selected>- Pilih Jenis Kelamin -</option>";
  $jk = mysql_query("SELECT * FROM rb_jenis_kelamin");
  while ($a = mysql_fetch_array($jk)) {
    if ($a['id_jenis_kelamin'] == $s['id_jenis_kelamin']) {
      echo "<option value='$a[id_jenis_kelamin]' selected>$a[jenis_kelamin]</option>";
    } else {
      echo "<option value='$a[id_jenis_kelamin]'>$a[jenis_kelamin]</option>";
    }
  }
  echo "</select></td></tr>
                            <tr><th scope='row'>Agama</th> <td><select class='form-control' name='be'> 
                                                                          <option value='0' selected>- Pilih Agama -</option>";
  $agama = mysql_query("SELECT * FROM rb_agama");
  while ($a = mysql_fetch_array($agama)) {
    if ($a['id_agama'] == $s['id_agama']) {
      echo "<option value='$a[id_agama]' selected>$a[nama_agama]</option>";
    } else {
      echo "<option value='$a[id_agama]'>$a[nama_agama]</option>";
    }
  }
  echo "</select></td></tr>
                            <tr><th scope='row'>Keb. Khusus</th> <td><input type='text' class='form-control' value='$s[kebutuhan_khusus]' name='bf'></td></tr>
                            <tr><th scope='row'>Jenis Tinggal</th> <td><input type='text' class='form-control' value='$s[jenis_tinggal]' name='bg'></td></tr>
                            <tr><th scope='row'>Transportasi</th> <td><input type='text' class='form-control' value='$s[alat_transportasi]' name='bh'></td></tr>
                            <tr><th scope='row'>No Handpone</th> <td><input type='text' class='form-control' value='$s[hp]' name='bj'></td></tr>
                            <tr><th scope='row'>Alamat Email</th> <td><input type='text' class='form-control' value='$s[email]' name='bk'></td></tr>
                            <tr><th scope='row'>SKHUN</th> <td><input type='text' class='form-control' value='$s[skhun]' name='bl'></td></tr>
                            <tr><th scope='row'>Penerima KPS</th> <td><input type='text' class='form-control' value='$s[penerima_kps]' name='bm'></td></tr>
                            <tr><th scope='row'>No KPS</th> <td><input type='text' class='form-control' value='$s[no_kps]' name='bn'></td></tr>
                            <tr><th scope='row'>Status Siswa $lock_status_siswa</th> <td>";
  if ($s['status_siswa'] == 'Aktif') {
    echo "<input type='radio' name='bo' value='Aktif' checked $disabled_siswa> Aktif
                                                                              <input type='radio' name='bo' value='Tidak Aktif' $disabled_siswa> Tidak Aktif";
  } else {
    echo "<input type='radio' name='bo' value='Aktif' $disabled_siswa> Aktif
                                                                              <input type='radio' name='bo' value='Tidak Aktif' checked $disabled_siswa> Tidak Aktif";
  }
  echo "</td></tr>
                          </tbody>
                          </table>
                        </div>  
                        <div style='clear:both'></div>
                        <div class='box-footer'>
                          <button type='submit' name='update1' class='btn btn-info'>Update</button>
                          <a href='index.php?view=siswa'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                        </div> 

                        </form>
                        <script>
                        (function() {
                          var form = document.getElementById('formEditSiswa');
                          if (!form) return;

                          var elNisnEdit = form.querySelector('input[name=\"ab\"]');
                          var feedbackEditEl = document.getElementById('nisn-edit-feedback');
                          var submitEditBtn = form.querySelector('button[type=\"submit\"][name=\"update1\"]');
                          var nisnEditBlocked = false;
                          var nisnEditBlockedMsg = '';
                          var nisnEditChecking = false;
                          var editCheckTimer = null;
                          var editReqSeq = 0;

                          function escHtml(str) {
                            return String(str)
                              .replace(/&/g, '&amp;')
                              .replace(/</g, '&lt;')
                              .replace(/>/g, '&gt;')
                              .replace(/\"/g, '&quot;')
                              .replace(/'/g, '&#39;');
                          }

                          function setEditSubmitDisabled(disabled) {
                            if (submitEditBtn) submitEditBtn.disabled = disabled;
                          }

                          function setNisnStateEdit(state, htmlMsg, plainMsg) {
                            if (!elNisnEdit || !feedbackEditEl) return;
                            if (state === 'error') {
                              nisnEditBlocked = true;
                              nisnEditBlockedMsg = plainMsg || 'NISN tersebut sudah ada dan tidak bisa disimpan.';
                              elNisnEdit.style.borderColor = '#dd4b39';
                              elNisnEdit.style.boxShadow = 'inset 0 1px 1px rgba(0,0,0,.075), 0 0 6px rgba(221,75,57,.4)';
                              feedbackEditEl.innerHTML = htmlMsg;
                              feedbackEditEl.style.display = 'block';
                              setEditSubmitDisabled(true);
                            } else if (state === 'checking') {
                              nisnEditBlocked = false;
                              nisnEditBlockedMsg = '';
                              elNisnEdit.style.borderColor = '';
                              elNisnEdit.style.boxShadow = '';
                              feedbackEditEl.innerHTML = '<span style=\"color:#666;\"><i class=\"fa fa-spinner fa-spin\"></i> Memeriksa ketersediaan NISN...</span>';
                              feedbackEditEl.style.display = 'block';
                              setEditSubmitDisabled(true);
                            } else if (state === 'ok') {
                              nisnEditBlocked = false;
                              nisnEditBlockedMsg = '';
                              elNisnEdit.style.borderColor = '#00a65a';
                              elNisnEdit.style.boxShadow = 'none';
                              feedbackEditEl.innerHTML = '<span style=\"color:#00a65a;\"><i class=\"fa fa-check-circle\"></i> NISN tersedia dan dapat digunakan.</span>';
                              feedbackEditEl.style.display = 'block';
                              setEditSubmitDisabled(false);
                            } else {
                              nisnEditBlocked = false;
                              nisnEditBlockedMsg = '';
                              elNisnEdit.style.borderColor = '';
                              elNisnEdit.style.boxShadow = '';
                              feedbackEditEl.innerHTML = '';
                              feedbackEditEl.style.display = 'none';
                              setEditSubmitDisabled(false);
                            }
                          }

                          function checkNisnEdit(isInitial) {
                            if (!elNisnEdit || elNisnEdit.readOnly) return;
                            var oldVal = elNisnEdit.defaultValue.trim();
                            var newVal = elNisnEdit.value.trim();
                            var excludeId = elNisnEdit.getAttribute('data-id-siswa') || '0';

                            if (newVal === '') {
                              nisnEditChecking = false;
                              editReqSeq++;
                              if (oldVal !== '') {
                                setNisnStateEdit('error', '<span style=\"color:#dd4b39; font-weight:600;\"><i class=\"fa fa-exclamation-triangle\"></i> NISN tidak boleh kosong.</span>', 'NISN tidak boleh kosong.');
                              } else {
                                setNisnStateEdit('idle');
                              }
                              return;
                            }

                            if (/[^0-9]/.test(newVal)) {
                              nisnEditChecking = false;
                              editReqSeq++;
                              setNisnStateEdit('error', '<span style=\"color:#dd4b39; font-weight:600;\"><i class=\"fa fa-exclamation-triangle\"></i> NISN hanya boleh berisi angka (0-9).</span>', 'NISN hanya boleh berisi angka (0-9).');
                              return;
                            }

                            var currentSeq = ++editReqSeq;
                            nisnEditChecking = true;
                            if (!isInitial) {
                              setNisnStateEdit('checking');
                            }

                            var xhr = new XMLHttpRequest();
                            xhr.open('GET', 'application/cek_nisn_duplikat.php?nisn=' + encodeURIComponent(newVal) + '&exclude_id=' + encodeURIComponent(excludeId), true);
                            xhr.onreadystatechange = function() {
                              if (xhr.readyState !== 4 || currentSeq !== editReqSeq) return;
                              nisnEditChecking = false;
                              if (xhr.status === 200) {
                                try {
                                  var res = JSON.parse(xhr.responseText);
                                  if (res && res.duplicate) {
                                    var pemilik = res.nama ? res.nama : 'siswa lain';
                                    var infoKelas = res.kelas ? ' (' + res.kelas + ')' : '';
                                    var plain = 'NISN ' + newVal + ' sudah ada (digunakan oleh ' + pemilik + infoKelas + ') dan tidak bisa disimpan.';
                                    var html = '<span style=\"color:#dd4b39; font-weight:600;\"><i class=\"fa fa-exclamation-triangle\"></i> NISN tersebut sudah ada (digunakan oleh <b>' + escHtml(pemilik) + '</b>' + escHtml(infoKelas) + ') dan tidak bisa disimpan.</span>';
                                    setNisnStateEdit('error', html, plain);
                                  } else if (res && res.error) {
                                    setNisnStateEdit('idle');
                                  } else if (newVal !== oldVal) {
                                    setNisnStateEdit('ok');
                                  } else {
                                    setNisnStateEdit('idle');
                                  }
                                } catch (err) {
                                  setNisnStateEdit('idle');
                                }
                              } else {
                                setNisnStateEdit('idle');
                              }
                            };
                            xhr.send();
                          }

                          if (elNisnEdit && !elNisnEdit.readOnly) {
                            elNisnEdit.addEventListener('input', function() {
                              clearTimeout(editCheckTimer);
                              editCheckTimer = setTimeout(function() { checkNisnEdit(false); }, 250);
                            });
                            elNisnEdit.addEventListener('blur', function() {
                              clearTimeout(editCheckTimer);
                              checkNisnEdit(false);
                            });
                            // Cek saat halaman edit dibuka (jika data lama sudah duplikat)
                            if (elNisnEdit.value.trim() !== '') {
                              checkNisnEdit(true);
                            }
                          }

                          form.addEventListener('submit', function(e) {
                            var elNipd = form.querySelector('input[name=\"aa\"]');
                            var el = elNisnEdit;
                            var elNik = form.querySelector('input[name=\"ba\"]');
                            var nipdVal = elNipd ? elNipd.value.trim() : '';
                            var oldVal = el ? el.defaultValue.trim() : '';
                            var newVal = el ? el.value.trim() : '';
                            var nikVal = elNik ? elNik.value.trim() : '';

                            if (nisnEditChecking) {
                              e.preventDefault();
                              return;
                            }

                            if (nisnEditBlocked) {
                              e.preventDefault();
                              if (el) el.focus();
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'error', title: 'NISN Sudah Ada!', text: nisnEditBlockedMsg, confirmButtonColor: '#d33' });
                              } else {
                                alert(nisnEditBlockedMsg);
                              }
                              return;
                            }

                            if (elNipd && !elNipd.readOnly && nipdVal !== '' && /[^0-9.]/.test(nipdVal)) {
                              e.preventDefault();
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NIPD hanya boleh berisi angka dan titik (.), tidak boleh mengandung karakter lain.', confirmButtonColor: '#d33' });
                              } else {
                                alert('NIPD hanya boleh berisi angka dan titik (.).');
                              }
                              return;
                            }

                            if (el && !el.readOnly && newVal !== '' && /[^0-9]/.test(newVal)) {
                              e.preventDefault();
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NISN hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.', confirmButtonColor: '#d33' });
                              } else {
                                alert('NISN hanya boleh berisi angka (0-9).');
                              }
                              return;
                            }

                            if (elNik && !elNik.readOnly && nikVal !== '' && /[^0-9]/.test(nikVal)) {
                              e.preventDefault();
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'error', title: 'Validasi Gagal!', text: 'NIK hanya boleh berisi angka (0-9), tidak boleh mengandung huruf, spasi, atau karakter khusus.', confirmButtonColor: '#d33' });
                              } else {
                                alert('NIK hanya boleh berisi angka (0-9).');
                              }
                              return;
                            }

                            if (el && !el.readOnly && oldVal !== newVal) {
                              e.preventDefault();
                              if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                  title: 'Konfirmasi Perubahan NISN',
                                  html: 'Anda mengubah NISN dari <b>' + escHtml(oldVal) + '</b> menjadi <b>' + escHtml(newVal) + '</b>.<br><br><span style=\"font-size:13px;color:#555;\">Semua data nilai, absensi, raport, dan tabel terkait milik siswa ini akan ikut diperbarui (<b>tidak ada data yang dihapus</b>). Lanjutkan?</span>',
                                  icon: 'warning',
                                  showCancelButton: true,
                                  confirmButtonColor: '#3085d6',
                                  cancelButtonColor: '#d33',
                                  confirmButtonText: '<i class=\"fa fa-check\"></i> Ya, Lanjutkan',
                                  cancelButtonText: 'Batal',
                                  reverseButtons: true
                                }).then(function(result) {
                                  if (result.isConfirmed) {
                                    Swal.fire({
                                      title: 'Memperbarui NISN...',
                                      text: 'Sedang menyinkronkan data ke seluruh tabel terkait, mohon tunggu sebentar',
                                      allowOutsideClick: false,
                                      allowEscapeKey: false,
                                      showConfirmButton: false,
                                      didOpen: function() { Swal.showLoading(); }
                                    });
                                    var hidden = document.createElement('input');
                                    hidden.type = 'hidden';
                                    hidden.name = 'update1';
                                    hidden.value = '1';
                                    form.appendChild(hidden);
                                    form.submit();
                                  }
                                });
                              } else {
                                if (confirm('Anda mengubah NISN dari ' + oldVal + ' menjadi ' + newVal + '. Lanjutkan?')) {
                                  var hiddenFallback = document.createElement('input');
                                  hiddenFallback.type = 'hidden';
                                  hiddenFallback.name = 'update1';
                                  hiddenFallback.value = '1';
                                  form.appendChild(hiddenFallback);
                                  form.submit();
                                }
                              }
                            } else if (typeof Swal !== 'undefined') {
                              Swal.fire({
                                title: 'Memproses...',
                                text: 'Mohon tunggu sebentar',
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                showConfirmButton: false,
                                didOpen: function() { Swal.showLoading(); }
                              });
                            }
                          });
                        })();
                        </script>
                    </div>


                    <div role='tabpanel' class='tab-pane fade' id='ortu' aria-labelledby='ortu-tab'>
                        <form action='' method='POST' class='form-horizontal'>
                        <div class='col-md-12'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th style='background-color:#E7EAEC' width='160px' rowspan='22'>";
  if (trim($s['foto']) == '') {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/$s[foto]'>";
  }
  if ($_SESSION['level'] != 'kepala') {
    echo "<a href='index.php?view=siswa&act=editsiswa&id=$_GET[id]' class='btn btn-success btn-block'>Edit Profile</a>";
  }
  echo "</th>
                            </tr>
                            <tr bgcolor=#e3e3e3><th width='130px' scope='row'>Nama Ayah</th> <td><input type='text' class='form-control' value='$s[nama_ayah]' name='ca'></td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' value='$s[tahun_lahir_ayah]' name='cb'>
                            <input type='hidden' class='form-control' value='$s[nisn]' name='nisn'>
                            </td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' value='$s[pendidikan_ayah]' name='cc'></td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' value='$s[pekerjaan_ayah]' name='cd'></td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' value='$s[penghasilan_ayah]' name='ce'></td></tr>
                            <tr><th scope='row'>Kebutuhan Khusus</th> <td><input type='text' class='form-control' value='$s[kebutuhan_khusus_ayah]' name='cf'></td></tr>
                            <tr><th scope='row'>No Telpon</th> <td><input type='text' class='form-control' value='$s[no_telpon_ayah]' name='cg'></td></tr>
                            <tr><th scope='row' coslpan='2'><br></th></tr>
                            <tr bgcolor=#e3e3e3><th scope='row'>Nama Ibu</th> <td><input type='text' class='form-control' value='$s[nama_ibu]' name='ch'></td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' value='$s[tahun_lahir_ibu]' name='ci'></td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' value='$s[pendidikan_ibu]' name='cj'></td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' value='$s[pekerjaan_ibu]' name='ck'></td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' value='$s[penghasilan_ibu]' name='cl'></td></tr>
                            <tr><th scope='row'>Kebutuhan Khusus</th> <td><input type='text' class='form-control' value='$s[kebutuhan_khusus_ibu]' name='cm'></td></tr>
                            <tr><th scope='row'>No Telpon</th> <td><input type='text' class='form-control' value='$s[no_telpon_ibu]' name='cn'></td></tr>
                            <tr><th scope='row' coslpan='2'><br></th></tr>
                            <tr bgcolor=#e3e3e3><th scope='row'>Nama Wali</th> <td><input type='text' class='form-control' value='$s[nama_wali]' name='co'></td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td><input type='text' class='form-control' value='$s[tahun_lahir_wali]' name='cp'></td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td><input type='text' class='form-control' value='$s[pendidikan_wali]' name='cq'></td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td><input type='text' class='form-control' value='$s[pekerjaan_wali]' name='cr'></td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td><input type='text' class='form-control' value='$s[penghasilan_wali]' name='cs'></td></tr>
                          </tbody>
                          </table>
                        </div>
                        <div class='box-footer'>
                          <button type='submit' name='update2' class='btn btn-info'>Update</button>
                          <a href='index.php?view=siswa'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                        </div>
                        </form>
                    </div>

                </div>
            </div>";
} elseif ($_GET['act'] == 'detailsiswa') {
  // cek_session_siswa();
  if ($_SESSION['level'] == 'siswa') {
    $nisn = $_SESSION['id'];
  } else {
    $nisn = $_GET['id'];
  }
  $detail = mysql_query("SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                              LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                  LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan
                                    LEFT JOIN rb_agama e ON a.id_agama=e.id_agama 
                                      where (a.id_siswa='$nisn' OR a.nisn='$nisn')");
  $s = mysql_fetch_array($detail);
  echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>Detail Data Siswa</h3>
                </div>
                <div class='box-body'>

                  <div class='panel-body'>
                    <ul id='myTabs' class='nav nav-tabs' role='tablist'>
                      <li role='presentation' class='active'><a href='#siswa' id='siswa-tab' role='tab' data-toggle='tab' aria-controls='siswa' aria-expanded='true'>Data Siswa </a></li>
                      <li role='presentation' class=''><a href='#ortu' role='tab' id='ortu-tab' data-toggle='tab' aria-controls='ortu' aria-expanded='false'>Data Orang Tua / Wali</a></li>
                    </ul><br>

                    <div id='myTabContent' class='tab-content'>
                    <div role='tabpanel' class='tab-pane fade active in' id='siswa' aria-labelledby='siswa-tab'>
                        <form class='form-horizontal'>
                        <div class='col-md-7'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th style='background-color:#E7EAEC' width='160px' rowspan='17'>";
  if (trim($s['foto']) == '') {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/$s[foto]'>";
  }
  if ($_SESSION['level'] != 'kepala') {
    echo "<a href='index.php?view=siswa&act=editsiswa&id=$_GET[id]' class='btn btn-success btn-block'>Edit Profile</a>";
  }
  echo "</th>
                            </tr>
                            <tr><th width='120px' scope='row'>NIPD</th> <td>$s[nipd]</td></tr>
                            <tr><th scope='row'>NISN</th> <td>$s[nisn]</td></tr>
                            <tr><th scope='row'>Password</th> <td>$s[password]</td></tr>
                            <tr><th scope='row'>Nama Siswa</th> <td>$s[nama]</td></tr>
                            <tr><th scope='row'>Kelas</th> <td>$s[nama_kelas]</td></tr>
                            <tr><th scope='row'>Angkatan</th> <td>$s[angkatan]</td></tr>
                            <tr><th scope='row'>Jurusan</th> <td>$s[nama_jurusan]</td></tr>
                            <tr><th scope='row'>Alamat Siswa</th> <td>$s[alamat]</td></tr>
                            <tr><th scope='row'>RT/RW</th> <td>$s[rt]/$s[rw]</td></tr>
                            <tr><th scope='row'>Dusun</th> <td>$s[dusun]</td></tr>
                            <tr><th scope='row'>Kelurahan</th> <td>$s[kelurahan]</td></tr>
                            <tr><th scope='row'>Kecamatan</th> <td>$s[kecamatan]</td></tr>
                            <tr><th scope='row'>Kode Pos</th> <td>$s[kode_pos]</td></tr>
                            <tr><th scope='row'>Status Awal</th> <td>$s[status_awal]</td></tr>
                            <tr><th scope='row'>Status Siswa</th> <td>$s[status_siswa]</td></tr>
                          </tbody>
                          </table>
                        </div>
                        <div class='col-md-5'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th width='120px' scope='row'>NIK</th> <td>$s[nik]</td></tr>
                            <tr><th scope='row'>Tempat Lahir</th> <td>$s[tempat_lahir]</td></tr>
                            <tr><th scope='row'>Tanggal Lahir</th> <td>" . tgl_indo($s['tanggal_lahir']) . "</td></tr>
                            <tr><th scope='row'>Jenis Kelamin</th> <td>$s[jenis_kelamin]</td></tr>
                            <tr><th scope='row'>Agama</th> <td>$s[nama_agama]</td></tr>
                            <tr><th scope='row'>Keb. Khusus</th> <td>$s[kebutuhan_khusus]</td></tr>
                            <tr><th scope='row'>Jenis Tinggal</th> <td>$s[jenis_tinggal]</td></tr>
                            <tr><th scope='row'>Transportasi</th> <td>$s[alat_transportasi]</td></tr>
                            <tr><th scope='row'>No Handpone</th> <td>$s[hp]</td></tr>
                            <tr><th scope='row'>Alamat Email</th> <td>$s[email]</td></tr>
                            <tr><th scope='row'>SKHUN</th> <td>$s[skhun]</td></tr>
                            <tr><th scope='row'>Penerima KPS</th> <td>$s[penerima_kps]</td></tr>
                            <tr><th scope='row'>No KPS</th> <td>$s[no_kps]</td></tr>
                          </tbody>
                          </table>
                        </div>   
                        </form>
                    </div>

                    <div role='tabpanel' class='tab-pane fade' id='ortu' aria-labelledby='ortu-tab'>
                        <form class='form-horizontal'>
                        <div class='col-md-12'>
                          <table class='table table-condensed table-bordered'>
                          <tbody>
                            <tr><th style='background-color:#E7EAEC' width='160px' rowspan='20'>";
  if (trim($s['foto']) == '') {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/no-image.jpg'>";
  } else {
    echo "<img class='img-thumbnail' style='width:155px' src='foto_siswa/$s[foto]'>";
  }
  if ($_SESSION['level'] != 'kepala') {
    echo "<a href='index.php?view=siswa&act=editsiswa&id=$_GET[id]' class='btn btn-success btn-block'>Edit Profile</a>";
  }
  echo "</th>
                            </tr>
                            <tr bgcolor=#e3e3e3><th width='120px' scope='row'>Nama Ayah</th> <td>$s[nama_ayah]</td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td>$s[tahun_lahir_ayah]</td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td>$s[pendidikan_ayah]</td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td>$s[pekerjaan_ayah]</td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td>$s[penghasilan_ayah]</td></tr>
                            <tr><th scope='row'>No Telpon</th> <td>$s[no_telpon_ayah]</td></tr>
                            <tr><th scope='row' coslpan='2'><br></th></tr>
                            <tr bgcolor=#e3e3e3><th scope='row'>Nama Ibu</th> <td>$s[nama_ibu]</td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td>$s[tahun_lahir_ibu]</td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td>$s[pendidikan_ibu]</td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td>$s[pekerjaan_ibu]</td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td>$s[penghasilan_ibu]</td></tr>
                            <tr><th scope='row'>No Telpon</th> <td>$s[no_telpon_ibu]</td></tr>
                            <tr><th scope='row' coslpan='2'><br></th></tr>
                            <tr bgcolor=#e3e3e3><th scope='row'>Nama Wali</th> <td>$s[nama_wali]</td></tr>
                            <tr><th scope='row'>Tahun Lahir</th> <td>$s[tahun_lahir_wali]</td></tr>
                            <tr><th scope='row'>Pendidikan</th> <td>$s[pendidikan_wali]</td></tr>
                            <tr><th scope='row'>Pekerjaan</th> <td>$s[pekerjaan_wali]</td></tr>
                            <tr><th scope='row'>Penghasilan</th> <td>$s[penghasilan_wali]</td></tr>
                          </tbody>
                          </table>
                        </div>
                        </form>
                    </div>

                </div>
            </div>";
} elseif ($_GET['act'] == 'penilaiandiri') {
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa a JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas where a.nisn='$_GET[id]'"));
  echo "<div class='col-xs-12'>  
              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Data Pertanyaan dan Jawaban Penilaian Diri </h3>
                </div>
                <div class='box-body'>

                        <div class='col-md-12'>
                            <table class='table table-condensed table-hover'>
                                <tbody>
                                  <tr><th width='120px' scope='row'>NISN</th> <td>$t[nisn]</td></tr>
                                  <tr><th scope='row'>Nama Siswa</th>           <td>$t[nama]</td></tr>
                                  <tr><th scope='row'>Kelas</th>           <td>$t[nama_kelas]</td></tr>
                                </tbody>
                            </table>
                        </div>

                  <table id='example2' class='table table-bordered table-striped'>
                    <thead>
                      <tr>
                        <th style='width:20px'>No</th>
                        <th>Pertanyaan</th>
                      </tr>
                    </thead>
                    <tbody>";

  $tampil = mysql_query("SELECT * FROM rb_pertanyaan_penilaian where status='diri' ORDER BY id_pertanyaan_penilaian DESC");
  $no = 1;
  while ($r = mysql_fetch_array($tampil)) {
    $jwb = mysql_fetch_array(mysql_query("SELECT * FROM rb_pertanyaan_penilaian_jawab where nisn='$_GET[id]' AND id_pertanyaan_penilaian='$r[id_pertanyaan_penilaian]' AND status='diri' AND kode_kelas='$t[kode_kelas]'"));
    if (trim($jwb['jawaban']) == '') {
      $jawab = "<i style='color:red'>Belum Ada Jawaban...</i>";
    } else {
      $jawab = "<i>$jwb[jawaban]</i>";
    }
    echo "<tr><td>$no</td>
                              <td>$r[pertanyaan] <br> <strong>Jawaban :</strong> <br>$jawab</td>
                          </tr>";
    $no++;
  }
  echo "</tbody>
                  </table>
                </div>
              </div>
            </div>";
} elseif ($_GET['act'] == 'penilaianteman') {
  echo "<div class='col-xs-12'>  
              <div class='box'>
              <form action='' method='POST'>
                <div class='box-header'>
                  <h3 class='box-title'>Semua Data Teman Kelas anda </h3>
                </div>
                <div class='box-body'>
                  <table class='table table-bordered table-striped'>
                    <thead>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>NIPD</th>
                        <th>NISN</th>
                        <th>Nama Siswa</th>
                        <th>Angkatan</th>
                        <th>Jurusan</th>
                        <th>Kelas</th>
                        <th width='135px'></th>
                      </tr>
                    </thead>
                    <tbody>";

  $cs = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_GET[id]'"));
  $tampil = mysql_query("SELECT * FROM rb_siswa a LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
                                              LEFT JOIN rb_jenis_kelamin c ON a.id_jenis_kelamin=c.id_jenis_kelamin 
                                                LEFT JOIN rb_jurusan d ON b.kode_jurusan=d.kode_jurusan 
                                                  where a.kode_kelas='$cs[kode_kelas]' AND a.angkatan='$cs[angkatan]' AND nisn!='$_GET[id]' ORDER BY a.nama ASC");
  $no = 1;
  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr><td>$no</td>
                              <td>$r[nipd]</td>
                              <td>$r[nisn]</td>
                              <td>$r[nama]</td>
                              <td>$r[angkatan]</td>
                              <td>$r[nama_jurusan]</td>
                              <td>$r[nama_kelas]</td>
                              <td align=center><a class='btn btn-success btn-xs' title='Lihat Penilaian' href='index.php?view=siswa&act=pertanyaan&nisn=$r[nisn]&id=$_GET[id]'><span class='glyphicon glyphicon-search'></span> Lihat Penilaian</a></td>
                          </tr>";
    $no++;
  }
  echo "</tbody>
                  </table>
                </div>
              </form>
              </div>
            </div>";
} elseif ($_GET['act'] == 'pertanyaan') { ?>
  <div class="col-xs-12">
    <div class="box">
      <form action='' method='POST'>
        <div class="box-header">
          <h3 class="box-title">Data Pertanyan dan Jawaban Penilaian Teman </h3>
        </div><!-- /.box-header -->
        <div class="box-body">
          <?php
          echo "<input type='hidden' value='$_GET[nisn]' name='nisnteman'>";
          $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_GET[nisn]'"));
          $tt = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_GET[id]'"));
          echo "<div class='col-md-12'>
                            <table class='table table-condensed table-hover'>
                                <tbody>
                                  <tr><th scope='row'>NISN Penilai</th>           <td>$tt[nisn]</td></tr>
                                  <tr><th scope='row'>Nama Penilai</th>           <td>$tt[nama]</td></tr>

                                  <tr bgcolor=#f4f4f4><th width='120px' scope='row'>NISN Teman</th> <td style='color:blue'>$t[nisn]</td></tr>
                                  <tr bgcolor=#f4f4f4><th scope='row'>Nama Teman</th>           <td style='color:blue'>$t[nama]</td></tr>
                                </tbody>
                            </table>
                            </div>";
          ?>
          <table id="example3" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
                <th>Pertanyaan</th>
              </tr>
            </thead>
            <tbody>

              <?php
              $tampil = mysql_query("SELECT * FROM rb_pertanyaan_penilaian where status='teman' ORDER BY id_pertanyaan_penilaian DESC");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                $jwb = mysql_fetch_array(mysql_query("SELECT * FROM rb_pertanyaan_penilaian_jawab where nisn='$_GET[id]' AND nisn_teman='$_GET[nisn]' AND id_pertanyaan_penilaian='$r[id_pertanyaan_penilaian]' AND status='teman' AND kode_kelas='$tt[kode_kelas]'"));
                if (trim($jwb['jawaban']) == '') {
                  $jawab = "<i style='color:red'>Belum Ada Jawaban...</i>";
                } else {
                  $jawab = "<i>$jwb[jawaban]</i>";
                }
                echo "<tr><td>$no</td>
                              <td>$r[pertanyaan] <br> <strong>Jawaban :</strong> <br>$jawab</td>
                          </tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div><!-- /.box-body -->
    </div><!-- /.box -->
  </div>
<?php
} elseif ($_GET['act'] == 'import_update') {
  include __DIR__ . '/import_update_siswa_view.php';
} elseif ($_GET['act'] == 'import_pindah') {
  include __DIR__ . '/import_pindah_kelas_view.php';
} elseif ($_GET['act'] == 'import_siswa') {
  include __DIR__ . '/import_siswa_view.php';
}
?>

<style>
  .table-responsive {
    overflow-x: auto;
    /* Hanya aktifkan scroll horizontal jika diperlukan */
  }

  @media (min-width: 768px) {
    .table-responsive {
      overflow-x: visible;
      /* Nonaktifkan scroll horizontal di desktop */
    }
  }
</style>