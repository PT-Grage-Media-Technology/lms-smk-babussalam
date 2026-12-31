<?php
date_default_timezone_set('Asia/Jakarta');
if (is_dir('/tmp')) {
  ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000); // 1 tahun
ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
session_start();
echo '<!DOCTYPE html>';
error_reporting(0);
include_once "config/koneksi.php";
include_once "config/library.php";
include_once "config/fungsi_indotgl.php";
include_once "config/fungsi_seo.php";
include_once "Classes/PHPExcel.php";

if (isset($_SESSION['id'])) {
  $id_mutu = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE jenis_ptk LIKE '%jamin%' "));
  $id_bk = mysql_fetch_array(mysql_query("SELECT * FROM rb_jenis_ptk WHERE LOWER(jenis_ptk) LIKE LOWER('%BK%') "));
  if ($_SESSION['level'] == 'superuser') {
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_users where id_user='$_SESSION[id]'"));
    $nama = $iden['nama_lengkap'];
    $level = 'Administrator';
    $foto = 'dist/img/user2-160x160.jpg';
  } elseif ($_SESSION['level'] == 'kepala') {
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_users where id_user='$_SESSION[id]'"));
    $gu = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru where nip='$iden[username]'"));
    $nama = $iden['nama_lengkap'];
    $level = 'Kepala Sekolah';
    $foto = (trim($gu['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $gu['foto'];
  } elseif ($_SESSION['level'] == 'guru') {
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]'"));
    $nama = $iden['nama_guru'];
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $iden['foto'];

    // Default level
    $level = 'Guru / Pengajar';

    // Cek apakah guru juga memiliki jabatan kurikulum
    $kurikulum = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=6"));
    if ($kurikulum) {
      $_SESSION['is_kurikulum'] = true;
      $level = 'Guru / Waka Kurikulum';
    }

    // Cek kesiswaan
    $kesiswaan = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=7"));
    if ($kesiswaan) {
      $_SESSION['is_kesiswaan'] = true;
      $level = 'Waka Kesiswaan';
    }

    // Cek penjamin mutu (pastikan $id_mutu tersedia sebelumnya)
    $penjamin_mutu = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=$id_mutu[id_jenis_ptk]"));
    if ($penjamin_mutu) {
      $_SESSION['is_penjamin_mutu'] = true;
      $level = 'Penjamin Mutu';
    }

    // Cek guru BK
    $nip_bk = $_SESSION['id'] . '12';
    $is_bk = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=3"));

    // Cek guru BK yang Login sebagai Mapel
    $bk = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$nip_bk' AND id_jenis_ptk=3"));

    if ($is_bk) {
      $_SESSION['is_bk'] = true;
      $level = 'Guru BK';
      $_SESSION['bk'] = [
        'nip' => $bk['nip']
      ];
    } elseif ($bk) {
      $_SESSION['bk'] = [
        'nip' => $bk['nip']
      ];
    }


    // ✅ Tambahan: Cek apakah guru adalah wali kelas
    $cek_wali = mysql_query("SELECT * FROM rb_kelas WHERE nip='$_SESSION[id]'");
    if (mysql_num_rows($cek_wali) > 0) {
      $data_wali = mysql_fetch_array($cek_wali);
      $_SESSION['walikelas'] = true;
      $_SESSION['kode_kelas_wali'] = $data_wali['kode_kelas']; // ✅ simpan kode kelas wali ke session
      $level = 'Wali Kelas';
    } else {
      unset($_SESSION['walikelas']);
      unset($_SESSION['kode_kelas_wali']); // ✅ pastikan juga unset jika bukan wali
    }
  } elseif ($_SESSION['is_kurikulum'] == true) {
    // Jika guru juga kurikulum, kita bisa beri label tambahan
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=6"));
    $nama = $iden['nama_guru'];
    $level = 'Guru / Waka Kurikulum'; // Gabungkan role guru dan kurikulum
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $iden['foto'];
  } elseif ($_SESSION['is_kesiswaan'] == true) {
    // Jika guru juga kesiswaan, kita bisa beri label tambahan
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=6"));
    $nama = $iden['nama_guru'];
    $level = 'Waka kesiswaan'; // Gabungkan role guru dan kurikulum
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $iden['foto'];
  } elseif ($_SESSION['is_penjamin_mutu'] == true) {

    // Jika guru juga kesiswaan, kita bisa beri label tambahan
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=$id_mutu[id_jenis_ptk]"));
    $nama = $iden['nama_guru'];
    $level = 'Penjamin Mutu'; // Gabungkan role guru dan kurikulum
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $iden['foto'];

    // guru bk
  } elseif ($_SESSION['is_bk'] == true) {

    // Jika guru juga kesiswaan, kita bisa beri label tambahan
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$_SESSION[id]' AND id_jenis_ptk=3"));
    $nama = $iden['nama_guru'];
    $level = 'Guru BK'; // Gabungkan role guru dan kurikulum
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $iden['foto'];
  } elseif ($_SESSION['level'] == 'siswa') {
    $iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_SESSION[id]' AND status_siswa='Aktif'"));
    $nama = $iden['nama'];
    $level = 'Siswa / Murid';
    $foto = (trim($iden['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_siswa/' . $iden['foto'];
  }

  // Ambil data kurikulum aktif
  $kurikulum = mysql_fetch_array(mysql_query("SELECT * FROM rb_kurikulum WHERE status_kurikulum='Ya'"));
?>


<!DOCTYPE html>
  <html>

  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Sistem Informasi Akademik Sekolah</title>
    <meta name="author" content="lokomedia.web.id">
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <!-- Bootstrap 3.3.5 -->
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <!-- AdminLTE Skins. Choose a skin from the css/skins
         folder instead of downloading all of them to reduce the load. -->
    <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
    <!-- iCheck -->
    <link rel="stylesheet" href="plugins/iCheck/flat/blue.css">
    <!-- Morris chart -->
    <link rel="stylesheet" href="plugins/morris/morris.css">
    <!-- jvectormap -->
    <link rel="stylesheet" href="plugins/jvectormap/jquery-jvectormap-1.2.2.css">
    <!-- Date Picker -->
    <link rel="stylesheet" href="plugins/datepicker/datepicker3.css">
    <!-- Daterange picker -->
    <link rel="stylesheet" href="plugins/daterangepicker/daterangepicker-bs3.css">
    <!-- bootstrap wysihtml5 - text editor -->
    <link rel="stylesheet" href="plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style type="text/css">
      .files {
        position: absolute;
        z-index: 2;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
        filter: alpha(opacity=0);
        -ms-filter: "progid:DXImageTransform.Microsoft.Alpha(Opacity=0)";
        opacity: 0;
        background-color: transparent;
        color: transparent;
      }

      /* ===== Global Mobile-Friendly Sidebar Overlay (khusus layar <= 767px) ===== */
      #sidebarMobileBackdrop {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.48);
        z-index: 1045;
      }
      .mobile-drawer-head {
        display: none;
      }
      @media (max-width: 767px) {
        html,
        body,
        .wrapper {
          overflow-x: hidden !important;
          max-width: 100% !important;
        }
        /* Header lebih ringkas dan rapi di HP */
        .main-header .logo {
          height: 44px;
          line-height: 44px;
          font-size: 16px;
        }
        .main-header .navbar {
          min-height: 44px;
        }
        .main-header .sidebar-toggle,
        .main-header .navbar .nav > li > a {
          padding-top: 12px;
          padding-bottom: 12px;
        }
        /* Sidebar jadi overlay drawer modern (tidak mendorong/memotong konten) */
        .main-sidebar,
        .left-side {
          position: fixed !important;
          top: 0 !important;
          bottom: 0 !important;
          left: 0 !important;
          padding-top: 0 !important;
          width: 260px !important;
          max-width: 84vw !important;
          height: 100vh !important;
          overflow-y: auto !important;
          overflow-x: hidden !important;
          -webkit-overflow-scrolling: touch;
          z-index: 1050 !important;
          transform: translate3d(-105%, 0, 0) !important;
          -webkit-transform: translate3d(-105%, 0, 0) !important;
          transition: transform 0.25s ease !important;
          box-shadow: none;
        }
        body.sidebar-open .main-sidebar,
        body.sidebar-open .left-side {
          transform: translate3d(0, 0, 0) !important;
          -webkit-transform: translate3d(0, 0, 0) !important;
          box-shadow: 4px 0 24px rgba(0, 0, 0, 0.35);
        }
        body.sidebar-open #sidebarMobileBackdrop {
          display: block;
        }
        body.sidebar-open {
          overflow: hidden !important;
        }
        /* Konten tetap penuh & tidak tergeser/terpotong saat sidebar terbuka */
        .content-wrapper,
        .right-side,
        .main-footer {
          margin-left: 0 !important;
          transform: none !important;
          -webkit-transform: none !important;
          width: 100% !important;
          max-width: 100% !important;
          background-color: #ecf0f5;
        }
        .content-wrapper::after,
        .content::after {
          content: "";
          display: table;
          clear: both;
        }
        .content-header {
          padding: 10px 12px 0 12px !important;
        }
        .content-header > h1 {
          font-size: 19px !important;
        }
        .content {
          padding: 10px 8px 16px 8px !important;
        }
        .box-body {
          padding: 10px !important;
        }
        .table-responsive {
          border: 0;
          margin-bottom: 10px;
          -webkit-overflow-scrolling: touch;
        }
        /* Bar atas khusus mobile drawer */
        .mobile-drawer-head {
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 10px 12px;
          background: #367fa9;
          color: #fff;
          position: sticky;
          top: 0;
          z-index: 1040;
          border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .mobile-drawer-brand {
          font-size: 14px;
          font-weight: 700;
          letter-spacing: 0.3px;
        }
        .mobile-drawer-close {
          background: rgba(255, 255, 255, 0.15);
          border: 0;
          color: #fff;
          width: 30px;
          height: 30px;
          border-radius: 4px;
          font-size: 18px;
          line-height: 1;
          padding: 0;
          cursor: pointer;
        }
        .main-sidebar .sidebar-menu > li > a {
          padding: 11px 12px 11px 14px;
        }
        .main-sidebar .treeview-menu > li > a {
          padding: 8px 8px 8px 18px;
        }
        /* Modal Bootstrap & SweetAlert tetap di atas drawer */
        .modal {
          z-index: 1060;
        }
        .modal-backdrop {
          z-index: 1055;
        }
        .modal-dialog {
          margin: 10px !important;
          width: auto !important;
        }
        .swal2-container {
          z-index: 1080 !important;
        }
        /* ===== Global Mobile Safety Net untuk Semua Menu & Halaman Guru ===== */
        .box-header {
          display: flex;
          flex-direction: column;
          align-items: stretch;
          gap: 8px;
        }
        .box-header > .box-title {
          font-size: 15px !important;
          line-height: 1.3;
          white-space: normal !important;
        }
        .box-header > .pull-right,
        .box-header > form.pull-right,
        .box-header > div.pull-right,
        .box-header > a.pull-right,
        .box-header > button.pull-right {
          float: none !important;
          margin: 0 !important;
          width: 100%;
        }
        .box-header > form.pull-right {
          display: flex;
          flex-direction: column;
          gap: 6px;
        }
        .box-header > form.pull-right select,
        .box-header > form.pull-right input[type="text"],
        .box-header > form.pull-right input[type="date"],
        .box-header > form.pull-right input[type="submit"],
        .box-header > form.pull-right .btn {
          width: 100% !important;
          margin: 0 !important;
          min-height: 34px;
        }
        .box-header > a.btn,
        .box-header > button.btn {
          width: 100%;
          text-align: center;
          padding: 7px 10px;
          font-size: 12.5px;
        }
        .form-inline {
          display: flex !important;
          flex-wrap: wrap;
          gap: 6px;
          align-items: stretch;
        }
        .form-inline .form-group {
          width: 100% !important;
          margin-bottom: 4px !important;
        }
        .form-inline select,
        .form-inline input[type="text"],
        .form-inline input[type="number"],
        .form-inline input[type="date"] {
          width: 100% !important;
          max-width: 100% !important;
          margin-left: 0 !important;
        }
        .nav-tabs {
          display: flex;
          flex-wrap: nowrap;
          overflow-x: auto;
          overflow-y: hidden;
          -webkit-overflow-scrolling: touch;
        }
        .nav-tabs > li {
          float: none;
          flex: 0 0 auto;
        }
        .nav-tabs > li.pull-right {
          float: none !important;
          margin-left: auto;
        }
        .box-body > table:not(.pr-table):not(.hg-jadwal-table):not(#nilaiRaport):not(.rm-table),
        .panel-body > table:not(.pr-table):not(.hg-jadwal-table):not(#nilaiRaport):not(.rm-table),
        .box-body > form > table:not(.pr-table):not(.hg-jadwal-table):not(#nilaiRaport):not(.rm-table) {
          display: block;
          width: 100% !important;
          overflow-x: auto;
          -webkit-overflow-scrolling: touch;
        }
        .box-body > table th,
        .box-body > table td,
        .table-responsive > table th,
        .table-responsive > table td {
          font-size: 12.5px;
        }
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
          text-align: center !important;
          float: none !important;
          margin-top: 6px;
        }
        .dataTables_wrapper .dataTables_filter input {
          width: 100% !important;
          margin-left: 0 !important;
          margin-top: 4px;
          display: block;
        }
        .dataTables_wrapper .pagination {
          flex-wrap: wrap;
          justify-content: center;
          display: flex;
        }
        .box-footer .btn {
          margin-bottom: 5px;
        }
      }
    </style>
    <script type="text/javascript" src="plugins/jQuery/jquery-1.12.3.min.js"></script>
    <script language="javascript" type="text/javascript">
      var maxAmount = 160;

      function textCounter(textField, showCountField) {
        if (textField.value.length > maxAmount) {
          textField.value = textField.value.substring(0, maxAmount);
        } else {
          showCountField.value = maxAmount - textField.value.length;
        }
      }
    </script>
  </head>

  <body class="hold-transition skin-blue sidebar-mini">



    <div class="wrapper">
      <header class="main-header">
        <?php include "main-header.php"; ?>
      </header>

      <aside class="main-sidebar">
        <div class="mobile-drawer-head">
          <span class="mobile-drawer-brand"><i class="fa fa-graduation-cap"></i> SISFO AKADEMIK</span>
          <button type="button" class="mobile-drawer-close" id="btnCloseMobileSidebar" aria-label="Tutup menu">&times;</button>
        </div>
        <?php include "application/global_search_widget.php"; ?>
        <?php
        if ($_SESSION['level'] == 'siswa') {
          include "menu-siswa.php";
        } elseif ($_SESSION['level'] == 'guru') {
          // Jika guru juga merangkap kurikulum, tampilkan menu kurikulum
          if (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) {
            include "menu-kurikulum.php"; // Menu untuk Waka Kurikulum

          } elseif (isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true) {
            include "menu-kesiswaan.php";
          } elseif (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true) {
            include "menu-mutu.php";
          } elseif (isset($_SESSION['is_bk']) && $_SESSION['is_bk'] == true) {
            include "menu-bk.php";
            // include "menu-kurikulum.php"; // Include file menu-kurikulum     // Include file menu-mutu
            // renderMenuKurikulum();
          } else {
            include "menu-guru.php"; // Menu reguler untuk Guru
          }
        } elseif ($_SESSION['level'] == 'kepala') {
          include "menu-kepsek.php";
        } elseif ($_SESSION['level'] == 'superuser') {
          include "menu-admin.php"; // Menu untuk Admin atau Superuser
        } else {
          // Jika tidak ada level yang cocok, default ke menu admin
          include "menu-admin.php";
        }
        ?>
      </aside>
      <div id="sidebarMobileBackdrop"></div>


      <div class="content-wrapper">
        <section class="content-header">
          <h1> Dashboard <small>Control panel</small> </h1>
        </section>

        <section class="content">
          <?php
          if ($_GET['view'] == 'home' or $_GET['view'] == '') {
            if ($_SESSION['level'] == 'siswa') {
              include "application/home_siswa.php";
            } elseif ($_SESSION['level'] == 'guru') {
              $_GET['id'] = $_SESSION['id'];
              $_GET['act'] = 'detailguru';
              echo "<div class='row'>";
              include "application/master_guru.php";
              echo "</div>";
            } else {
              echo "<div class='row'>";
              include "application/home_admin_row1.php";
              echo "</div>
                        <div class='row'>";
              include "application/home_admin_row2.php";
              echo "</div>";
            }
          } elseif ($_GET['view'] == 'master_kelompok_pkl') {
            $_SESSION['is_kurikulum'];
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/pkl/kelompok_pkl.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_mapel_pkl') {
            $_SESSION['is_kurikulum'];
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/pkl/master_mata_pelajaran_pkl.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'hari_libur_nasional') {
            $_SESSION['is_kurikulum'];
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/pkl/hari_libur_nasional.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'agenda_kegiatan_guru') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/agenda_kegiatan_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absen_manual_kegiatan_guru') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/absen_manual_kegiatan_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absensi_kegiatan_siswa') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_kegiatan_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absensi_kehadiran_guru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_kehadiran_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbmenu') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_menu.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbhalaman') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_halaman.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbsma') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_pendaftaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbsmk') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_pendaftaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbsmp') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_pendaftaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'psbaktivasi') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/psb_aktivasi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'jadwalgurupiket') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/jadwal_guru_piket.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'journalkbm') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/journal_semua.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'journalguru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/journal_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kerangkapembelajaran') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/kerangka_pembelajaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kompetensiguru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/kompetensidasar_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'siswa') {
            echo "<div class='row'>";
            include "application/master_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'guru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/master_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'masterpoinkinerja') {
            echo "<div class='row'>";
            include "application/master_poinkegiatan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'inputpoinkinerja') {
            echo "<div class='row'>";
            include "application/guru_inputkinerja.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekapkinerjaguru') {
            echo "<div class='row'>";
            include "application/rekap_kinerja_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_kokurikuler') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/master_kokurikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_rubrik_kokurikuler') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/master_rubrik_kokurikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'nilai_kokurikuler') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/nilai_kokurikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absensi_kokurikuler') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_kokurikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'wakilkepala') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_wakilkepala.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'admin') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_admin.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kelas') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_kelas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'tahunakademik') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_tahun_akademik.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'angkatan') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master-angkatan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'gedung') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_gedung.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'ruangan') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_ruangan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'nilai') {

            // Periksa apakah user memiliki level 'admin' atau 'kurikulum'
            if ($_SESSION['level'] == 'admin') {
              // Fungsi untuk validasi session admin
              // cek_session_admin();

              // Render halaman untuk admin atau kurikulum
              echo "<div class='row'>";
              include "application/master_nilai.php";
              echo "</div>";
            } elseif ($_SESSION['is_kurikulum'] === true) {
              $_SESSION['is_kurikulum'];
              // Jika bukan admin atau kurikulum, arahkan ke halaman lain atau tampilkan pesan
              echo "<div class='row'>";
              include "application/master_nilai.php";
              echo "</div>";
            } else {
              echo "<script> window.location.href = 'index.php'; // Redirect ke halaman login</script>";
            }
          } elseif ($_GET['view'] == 'golongan') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_golongan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'ptk') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_ptk.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'matapelajaran') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_matapelajaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'jadwalpelajaran') {
            if ($_SESSION['level'] === 'superuser' || $_SESSION['level'] === 'kepala' || $_SESSION['is_kurikulum'] == 'true' || $_SESSION['is_penjamin_mutu'] == 'true') {
              echo "<div class='row'>";
              include "application/master_jadwalpelajaran.php";
              echo "</div>";
            } else {
            }
            // } elseif ($_GET[view] == 'jadwalpelajaran') {
            //   cek_session_guru();
            //   echo "<div class='row'>";
            //   include "application/master_jadwalpelajaran.php";
            //   echo "</div>";
          } elseif ($_GET['view'] == 'jurusan') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_jurusan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kurikulum') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_kurikulum.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'predikat') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_predikat.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'statuspegawai') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_statuspegawai.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'identitas') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_identitas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'datarating') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_rating.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kelompokmapel') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_kelompokmapel.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'kompetensidasar') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_kompetensidasar.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'penilaiandiri') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_penilaiandiri.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'pertanyaanrefleksi') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_pertanyaanrefleksi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'persentasebobotrapot') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/persentasebobotrapot.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'penilaianteman') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/master_penilaianteman.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'jadwalguru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/home_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'aktivitaspembelajaran') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/aktivitas_pembelajaran.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekap_absen_pertemuan') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/rekap_absen_guru_pertemuan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekap_absen_guru_sesi') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/rekap_absen_guru_sesi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'download_foto_kegiatan') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/download_foto_kegiatan.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absensiswa') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'exportsrl') {
            // cek_session_guru();
            echo "<div class='row'>";
            if (file_exists("application/export_srl.php")) {
              include "application/export_srl.php";
            }
          } elseif ($_GET['view'] == 'rekapsrl') {
            // cek_session_guru();
            echo "<div class='row'>";
            if (file_exists("application/rekap_srl.php")) {
              include "application/rekap_srl.php";
            } else {
              echo "File rekap_srl.php tidak ditemukan.";
            }
            echo "</div>";
          } elseif ($_GET['view'] == 'rekapguru') {
            $_SESSION['is_kurikulum'];
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_siswa_detail.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'refleksiguru') {
            $_SESSION['is_kurikulum'];
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/refleksi_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'refleksi_teman_sejawat') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/refleksi_teman_sejawat.php";
          } elseif ($_GET['view'] == 'refleksimengajar') {
            echo "<div class='row'>";
            include "application/refleksi_mengajar_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'remedial') {
            echo "<div class='row'>";
            include "application/remedial.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'industrimitra') {
            $_SESSION['is_kurikulum'];
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/industri_mitra.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekapabsenkelas') {
            // if($_SESSION['is_kesiswaan'] == true){
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/rekap_absen_kelas.php";
            echo "</div>";
            // }
          } elseif ($_GET['view'] == 'rekapabsensiswa') {
            // if($_SESSION['is_kesiswaan'] == true){
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_siswa_rekap.php";
            echo "</div>";
            // }
          } elseif ($_GET['view'] == 'rekapabsensiswa_hari_mengajar') {
            // if($_SESSION['is_kesiswaan'] == true){
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/absensi_rekap_sesuai_tupel.php";

            echo "</div>";
            // }
          } elseif ($_GET['view'] == 'rekap_absen_siswa_pertemuan') {
            // if($_SESSION['is_kesiswaan'] == true){
            // cek_session_guru();
            echo "<div class='row'>";
            include "application/rekap_absen_siswa_pertemuan.php";
            echo "</div>";
            // }
          } elseif ($_GET['view'] == 'export_to_excel') {
            echo "<div class='row'>";
            include "application/export_to_excel.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absenguru') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/absensi_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'bahantugas') {
            echo "<div class='row'>";
            include "application/bahan_tugas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'soal') {
            echo "<div class='row'>";
            include "application/quiz_ujian_soal.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'forum') {
            echo "<div class='row'>";
            include "application/forum_diskusi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rating') {
            echo "<div class='row'>";
            include "application/rating.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'penilaiandirisiswa') {
            echo "<div class='row'>";
            include "application/penilaiandiri_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'penilaiantemansiswa') {
            echo "<div class='row'>";
            include "application/penilaianteman_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'sumatifharian') {
            echo "<div class='row'>";
            include "application/raport/raport_sumatif_harian.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raport') {
            echo "<div class='row'>";
            include "application/raport.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raportuts') {
            echo "<div class='row'>";
            include "application/raport_uts.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raportsas') {
            echo "<div class='row'>";
            include "application/raport_sas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raportcetak') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport_cetak.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rankingsiswa') {
            echo "<div class='row'>";
            include "application/raport_ranking.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raport_arsip') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport_arsip.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raportcetakuts') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport_cetak_uts.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'capaianhasilbelajar') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport/raport_capaian_hasil_belajar.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'extrakulikuler') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport/raport_extrakulikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'prestasi') {
            // cek_session_admin();
            echo "<div class='row'>";
            include "application/raport/raport_prestasi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'archive_siswa_admin') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/arsip/archive_siswa_admin.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'archive_siswa') {
            echo "<div class='row'>";
            include "application/arsip/archive_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'archive_siswa_detail') {
            echo "<div class='row'>";
            include "application/arsip/archive_siswa_detail.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'arsip_walikelas') {
            echo "<div class='row'>";
            include "application/master_arsip_walikelas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raport_ekskul_pembina') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/raport/raport_eskul_pembina.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'proses_kenaikan') {
            echo "<div class='row'>";
            include "application/arsip/proses_kenaikan_kelas.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'bukuinduk') {
            cek_walikelas();
            echo "<div class='row'>";
            include "application/buku_induk.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'dokumentasi') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/dokumentasi.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absensiguru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/guru_piket.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'dokumentasiguru') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/dokumentasi_guru.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'dokumentasisiswa') {
            cek_session_siswa();
            echo "<div class='row'>";
            include "application/dokumentasi_siswa.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'sms') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/sms/sms.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'broadcast') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/sms/broadcast.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'autoreply') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/sms/autoreply.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'smstoweb') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/sms/sms_to_web.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'outboxautoreply') {
            cek_session_admin();
            echo "<div class='row'>";
            include "application/sms/outbox_autoreply.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_pembina_ekstrakulikuler') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/pembina_ekstrakulikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_ekstrakulikuler') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/master_ekstrakulikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'jadwal_ekstrakulikuler') {
            cek_session_adminkhusus();
            echo "<div class='row'>";
            include "application/jadwal_ekstrakulikuler.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'master_anggota_ekstrakulikuler') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/anggota_ekskul.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'raport_ekskul_pembina') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/raport/raport_eskul_pembina.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'jadwal_ekskul_pembina') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/jadwal_ekskul_pembina.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'agenda_ekskul') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/agenda_ekskul.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'absen_ekskul') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/absen_ekskul.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekap_absen_ekskul_pembina') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/rekap_absen_ekskul_pembina.php";
            echo "</div>";
          } elseif ($_GET['view'] == 'rekap_absen_ekskul_siswa') {
            cek_session_guru();
            echo "<div class='row'>";
            include "application/rekap_absen_ekskul_siswa.php";
            echo "</div>";
          }
          ?>
        </section>
      </div><!-- /.content-wrapper -->
      <footer class="main-footer">
        <?php include "footer.php"; ?>
      </footer>
    </div><!-- ./wrapper -->
    <!-- jQuery 2.1.4 -->
    <script src="plugins/jQuery/jQuery-2.1.4.min.js"></script>
    <!-- jQuery UI 1.11.4 -->
    <script src="https://code.jquery.com/ui/1.11.4/jquery-ui.min.js"></script>
    <!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
    <script>
      $.widget.bridge('uibutton', $.ui.button);
    </script>
    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/data.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
    <!-- Bootstrap 3.3.5 -->
    <script src="bootstrap/js/bootstrap.min.js"></script>
    <!-- DataTables -->
    <script src="plugins/datatables/jquery.dataTables.min.js"></script>
    <script src="plugins/datatables/dataTables.bootstrap.min.js"></script>
    <!-- Morris.js charts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/raphael/2.1.0/raphael-min.js"></script>
    <script src="plugins/morris/morris.min.js"></script>
    <!-- Sparkline -->
    <script src="plugins/sparkline/jquery.sparkline.min.js"></script>
    <!-- jvectormap -->
    <script src="plugins/jvectormap/jquery-jvectormap-1.2.2.min.js"></script>
    <script src="plugins/jvectormap/jquery-jvectormap-world-mill-en.js"></script>
    <!-- jQuery Knob Chart -->
    <script src="plugins/knob/jquery.knob.js"></script>
    <!-- daterangepicker -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.10.2/moment.min.js"></script>
    <script src="plugins/daterangepicker/daterangepicker.js"></script>
    <!-- datepicker -->
    <script src="plugins/datepicker/bootstrap-datepicker.js"></script>
    <!-- Bootstrap WYSIHTML5 -->
    <script src="plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.all.min.js"></script>
    <!-- Slimscroll -->
    <script src="plugins/slimScroll/jquery.slimscroll.min.js"></script>
    <!-- FastClick -->
    <script src="plugins/fastclick/fastclick.min.js"></script>
    <!-- AdminLTE App -->
    <script src="dist/js/app.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
      $(function() {
        $("#example1").DataTable();
        $('#example2').DataTable({
          "paging": true,
          "lengthChange": false,
          "searching": false,
          "ordering": true,
          "info": true,
          "autoWidth": false
        });

        $('#example3').DataTable({
          "paging": true,
          "lengthChange": false,
          "searching": false,
          "ordering": false,
          "info": false,
          "autoWidth": false,
          "pageLength": 200
        });
      });
      $('.datepicker').datepicker();
    </script>


    <div class="modal fade" id="nilaiessai" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Berikan Siswa Nilai Essai</h4>
          </div>
          <form method='POST'
            action='index.php?view=soal&act=semuajawabansiswa&jdwl=<?php echo $_GET['jdwl']; ?>&idsoal=<?php echo $_GET['idsoal']; ?>&id=<?php echo $_GET['id']; ?>&kd=<?php echo $_GET['kd']; ?>&noinduk=<?php echo $_GET['noinduk']; ?>'
            class="form-horizontal">
            <div class="modal-body">
              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Nilai Essai</label>
                <div class="col-sm-10">
                  <input type="number" name='a' class="form-control">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
              <button type="submit" name='nilaiessai' class="btn btn-primary">Submit</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="essai" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Tambahkan Soal Essai</h4>
          </div>
          <form method='POST'
            action='index.php?view=soal&act=semuasoal&jdwl=<?php echo $_GET['jdwl']; ?>&idsoal=<?php echo $_GET['idsoal']; ?>&kode_kelas=<?php echo $_GET['kode_kelas']; ?>&kd=<?php echo $_GET['kd']; ?>'
            class="form-horizontal">
            <div class="modal-body">


              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Soal</label>
                <div class="col-sm-10">
                  <textarea rows='6' name='a' class="form-control" placeholder="Tuliskan Soal Essai..."></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
              <button type="submit" name='essai' class="btn btn-primary">Tambahkan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="objektif" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Tambahkan Soal Objektif</h4>
          </div>
          <form method='POST'
            action='index.php?view=soal&act=semuasoal&jdwl=<?php echo $_GET['jdwl']; ?>&idsoal=<?php echo $_GET['idsoal']; ?>&kode_kelas=<?php echo $_GET['kode_kelas']; ?>&kd=<?php echo $_GET['kd']; ?>'
            class="form-horizontal">
            <div class="modal-body">
              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Soal</label>
                <div class="col-sm-10">
                  <textarea rows='3' name='a' class="form-control" placeholder="Tuliskan Soal Objektif..."></textarea>
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Jawab A</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='b' class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Jawab B</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='c' class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Jawab C</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='d' class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Jawab D</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='e' class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Jawab E</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='f' class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label for="inputEmail3" class="col-sm-2 control-label">Kunci</label>
                <div class="col-sm-10">
                  <input style='width:50%' type="text" name='g' class="form-control"
                    placeholder="Kunci Jawaban harus menggunakan huruf kecil">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
              <button type="submit" name='objektif' class="btn btn-primary">Tambahkan</button>
            </div>
          </form>
        </div>
      </div>
    </div>







    <!-- ===== GLOBAL SWEETALERT2 HANDLER ===== -->
    <script>
    (function() {
      // Global override untuk alert bawaan browser -> SweetAlert2
      window.alert = function(message) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            title: 'Pemberitahuan',
            text: message,
            icon: 'info',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
          });
        }
      };

      // Tunggu sampai halaman + semua script lain selesai load
      document.addEventListener('DOMContentLoaded', function() {

        // -------------------------------------------------------
        // 1. LOADING saat FORM SUBMIT (semua form POST)
        // -------------------------------------------------------
        document.addEventListener('submit', function(e) {
          // Jangan tampilkan loading jika submit dibatalkan oleh validasi / dialog konfirmasi JS
          if (e.defaultPrevented) return;
          var form = e.target;
          // Hindari form yang pakai AJAX sendiri atau sudah punya handler khusus
          if (form.dataset.noSweet) return;

          Swal.fire({
            title: 'Memproses...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: function() {
              Swal.showLoading();
            }
          });
        });

        // -------------------------------------------------------
        // Tutup modal loading SweetAlert jika halaman dipulihkan dari bfcache (tombol Back)
        window.addEventListener('pageshow', function(e) {
          if (e.persisted && typeof Swal !== 'undefined') {
            Swal.close();
          }
        });

        // 2. KONFIRMASI HAPUS (tombol dengan class btn-delete)
        // -------------------------------------------------------
        document.addEventListener('click', function(e) {
          var btn = e.target.closest('.btn-delete');
          if (!btn) return;

          e.preventDefault();
          var url = btn.getAttribute('data-url') || btn.getAttribute('href');

          Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus!',
            cancelButtonText: 'Batal'
          }).then(function(result) {
            if (result.isConfirmed) {
              Swal.fire({
                title: 'Menghapus...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: function() {
                  Swal.showLoading();
                }
              });
              window.location.href = url;
            }
          });
        });

        // -------------------------------------------------------
        // 3. KONFIRMASI & LOADING saat klik LINK AKSI (hapus/delete)
        // -------------------------------------------------------
        document.addEventListener('click', function(e) {
          var link = e.target.closest('a');
          if (!link || link.classList.contains('btn-delete')) return;
          var hrefAttr = link.getAttribute('href') || '';
          var onclickAttr = link.getAttribute('onclick') || '';
          if (hrefAttr === '#' || hrefAttr === 'javascript:;' || !hrefAttr) return;

          var isDelete = hrefAttr.indexOf('hapus') !== -1 || 
                         hrefAttr.indexOf('deletekomentar') !== -1 || 
                         hrefAttr.indexOf('deletetopic') !== -1 || 
                         hrefAttr.indexOf('delete') !== -1 ||
                         onclickAttr.indexOf('confirm(') !== -1 ||
                         onclickAttr.indexOf('confirmDeleteKomentar(') !== -1;

          if (isDelete) {
            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) e.stopImmediatePropagation();

            var url = link.href;
            var isKomentar = hrefAttr.indexOf('deletekomentar') !== -1 || onclickAttr.indexOf('Komentar') !== -1;

            Swal.fire({
              title: isKomentar ? 'Hapus Komentar?' : 'Hapus Data?',
              text: isKomentar ? 'Komentar yang dihapus tidak dapat dikembalikan!' : 'Data yang dihapus tidak dapat dikembalikan!',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonColor: '#d33',
              cancelButtonColor: '#6c757d',
              confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus!',
              cancelButtonText: 'Batal'
            }).then(function(result) {
              if (result.isConfirmed) {
                Swal.fire({
                  title: 'Menghapus...',
                  text: 'Mohon tunggu sebentar',
                  allowOutsideClick: false,
                  allowEscapeKey: false,
                  showConfirmButton: false,
                  didOpen: function() { Swal.showLoading(); }
                });
                window.location.href = url;
              }
            });
          }
        }, true);

        // -------------------------------------------------------
        // 4. KONFIRMASI LOGOUT
        // -------------------------------------------------------
        var logoutLink = document.querySelector('a[href="logout.php"]');
        if (logoutLink) {
          logoutLink.removeAttribute('onclick'); // hapus confirm() lama
          logoutLink.addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
              title: 'Keluar dari Sistem?',
              text: 'Apakah Anda yakin ingin logout?',
              icon: 'question',
              showCancelButton: true,
              confirmButtonColor: '#3085d6',
              cancelButtonColor: '#6c757d',
              confirmButtonText: 'Ya, Keluar',
              cancelButtonText: 'Batal'
            }).then(function(result) {
              if (result.isConfirmed) {
                Swal.fire({
                  title: 'Logging out...',
                  allowOutsideClick: false,
                  allowEscapeKey: false,
                  showConfirmButton: false,
                  didOpen: function() { Swal.showLoading(); }
                });
                window.location.href = 'logout.php';
              }
            });
          });
        }

        // -------------------------------------------------------
        // 5. TOAST REMINDER SIMPAN - Halaman Input Nilai / Raport
        // -------------------------------------------------------
        // Daftar nama tombol submit yang menandai halaman input
        var submitNames = [
          'simpan-pengetahuan',
          'simpan-keterampilan',
          'simpan-sikap',
          'simpan-catatan-walikelas',
          'simpan'
        ];

        // Cek apakah halaman ini punya form input nilai
        var adaFormInput = false;
        submitNames.forEach(function(nm) {
          if (document.querySelector('[name="' + nm + '"]')) {
            adaFormInput = true;
          }
        });

        // Cek URL: hanya aktif di halaman raport/nilai/bahan tugas/journal
        var urlAktif = /view=(raport|bahantugas|journalguru|soal|sumatifharian)/.test(window.location.search);

        if (adaFormInput && urlAktif) {

          // === TOAST muncul otomatis saat masuk halaman ===
          var ToastReminder = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 6000,
            timerProgressBar: true,
            didOpen: function(toast) {
              toast.addEventListener('mouseenter', Swal.stopTimer);
              toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
          });

          ToastReminder.fire({
            icon: 'info',
            title: 'Jangan lupa simpan perubahan!',
            html: '<small>Klik tombol <b>Simpan</b> sebelum pindah halaman.</small>'
          });

          // === Intercept navigasi WAJIB SIMPAN jika ada perubahan belum disimpan ===
          var sudahSimpanGlobal = false;
          var formIsDirty = !!window.__forceUnsavedChanges;
          var historyGuardPushed = false;

          function getPrimarySubmitBtn() {
            for (var i = 0; i < submitNames.length; i++) {
              var b = document.querySelector('[name="' + submitNames[i] + '"]');
              if (b) return b;
            }
            return document.querySelector('form [type="submit"]');
          }

          function activateHistoryGuard() {
            if (!historyGuardPushed && window.history && window.history.pushState) {
              historyGuardPushed = true;
              window.history.pushState({ unsavedGuard: true }, '', window.location.href);
            }
          }

          function showWajibSimpanAlert() {
            var btnSimpan = getPrimarySubmitBtn();
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'warning',
                title: 'Wajib Simpan Terlebih Dahulu!',
                html: '<b>Ada perubahan data yang belum disimpan.</b><br><span style="color:#666;font-size:13px">Anda tidak dapat meninggalkan halaman ini sebelum menekan tombol <b>Simpan</b>.</span>',
                showCancelButton: true,
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fa fa-save"></i> Simpan Sekarang',
                cancelButtonText: 'Kembali ke Halaman',
                reverseButtons: true
              }).then(function(result) {
                if (result.isConfirmed && btnSimpan) {
                  btnSimpan.click();
                } else if (btnSimpan) {
                  btnSimpan.scrollIntoView({ behavior: 'smooth', block: 'center' });
                  btnSimpan.focus();
                }
              });
            } else {
              alert('Ada perubahan data yang belum disimpan! Silakan klik tombol Simpan terlebih dahulu sebelum meninggalkan halaman.');
              if (btnSimpan) btnSimpan.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
          }

          if (formIsDirty) {
            activateHistoryGuard();
          }

          // Tandai form dirty jika ada input yang diubah oleh user
          document.addEventListener('input', function(e) {
            var tag = e.target.tagName.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') {
              formIsDirty = true;
              activateHistoryGuard();
            }
          });
          document.addEventListener('change', function(e) {
            var tag = e.target.tagName.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') {
              formIsDirty = true;
              activateHistoryGuard();
            }
          });

          // Tandai sudah simpan hanya saat form benar-benar terkirim (tidak dibatalkan validasi)
          document.addEventListener('submit', function(e) {
            if (!e.defaultPrevented) {
              sudahSimpanGlobal = true;
            }
          });

          // Cegah tombol Back browser saat masih ada perubahan belum disimpan
          window.addEventListener('popstate', function() {
            if (formIsDirty && !sudahSimpanGlobal) {
              window.history.pushState({ unsavedGuard: true }, '', window.location.href);
              showWajibSimpanAlert();
            }
          });

          // Cegah tutup tab / refresh / ketik URL baru saat masih ada perubahan belum disimpan
          window.addEventListener('beforeunload', function(e) {
            if (formIsDirty && !sudahSimpanGlobal) {
              e.preventDefault();
              e.returnValue = '';
              return '';
            }
          });

          // Intercept klik link navigasi — PAKSA SIMPAN (tidak ada opsi keluar tanpa simpan)
          document.addEventListener('click', function(e) {
            if (!formIsDirty || sudahSimpanGlobal) return;

            var link = e.target.closest('a[href]');
            if (!link) return;

            var href = link.getAttribute('href');
            var target = (link.getAttribute('target') || '').toLowerCase();
            // Skip link non-navigasi, tab baru, atau download/export file
            if (!href || href === '#' || href === '' || href.indexOf('#') === 0 || href.indexOf('javascript') === 0) return;
            if (target === '_blank') return;
            if (/export|download/.test(href)) return;
            if (link.classList.contains('btn-delete')) return;

            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) e.stopImmediatePropagation();

            showWajibSimpanAlert();
          }, true); // capture phase

        } // end if adaFormInput

      }); // end DOMContentLoaded
    })();
    </script>
    <?php 
    // Automatic Geolocation popup on login disabled - converted to manual button click on Agenda Kegiatan Guru page.
    ?>
    <!-- ===== END GEOLOCATION AGENDA CHECK ===== -->

    <?php
    // Popup notifikasi berderet ke bawah (maks. 5 refleksi terbaru) saat guru login
    if (
      isset($_SESSION['level']) && $_SESSION['level'] == 'guru' &&
      !empty($_SESSION['id']) &&
      empty($_SESSION['refleksi_popup_shown'])
    ) {
      $nip_pop_esc = mysql_real_escape_string($_SESSION['id']);
      $q_pop_ptk2 = mysql_query("SELECT nip FROM rb_guru WHERE nip = '$nip_pop_esc' AND id_jenis_ptk = '2' LIMIT 1");
      if ($q_pop_ptk2 && mysql_num_rows($q_pop_ptk2) > 0) {
        $q_pop_cnt = mysql_query("SELECT COUNT(*) as jml FROM rb_refleksi_teman_sejawat WHERE nip_dinilai = '$nip_pop_esc' AND is_read = 0");
        $jml_pop_ref = 0;
        if ($q_pop_cnt) {
          $r_pop_cnt = mysql_fetch_assoc($q_pop_cnt);
          $jml_pop_ref = intval($r_pop_cnt['jml']);
        }
        if ($jml_pop_ref > 0) {
          $q_pop_list = mysql_query("SELECT r.*, g.nama_guru AS nama_penilai, g.foto AS foto_penilai
                                     FROM rb_refleksi_teman_sejawat r
                                     LEFT JOIN rb_guru g ON r.nip_penilai = g.nip
                                     WHERE r.nip_dinilai = '$nip_pop_esc' AND r.is_read = 0
                                     ORDER BY r.created_at DESC, r.id_refleksi DESC
                                     LIMIT 5");
          if ($q_pop_list && mysql_num_rows($q_pop_list) > 0) {
            $_SESSION['refleksi_popup_shown'] = true;
            $items_html = '';
            while ($pr = mysql_fetch_assoc($q_pop_list)) {
              $p_nama = !empty($pr['nama_penilai']) ? $pr['nama_penilai'] : $pr['nip_penilai'];
              $p_foto = (isset($pr['foto_penilai']) && trim($pr['foto_penilai']) != '')
                ? 'foto_pegawai/' . $pr['foto_penilai']
                : 'foto_siswa/no-image.jpg';
              $p_snip = trim(preg_replace('/\s+/', ' ', strip_tags($pr['catatan'])));
              if (strlen($p_snip) > 80) $p_snip = substr($p_snip, 0, 80) . '...';
              $items_html .= "<a href='index.php?view=refleksi_teman_sejawat&tab=diterima' style='display:flex; align-items:flex-start; gap:10px; background:#fff; border-left:4px solid #1e3c72; border-radius:8px; padding:10px 12px; box-shadow:0 4px 14px rgba(0,0,0,0.16); text-decoration:none; color:#333;'>
                <img src='" . htmlspecialchars($p_foto, ENT_QUOTES) . "' alt='Foto' style='width:40px; height:40px; border-radius:50%; object-fit:cover; flex-shrink:0; border:1px solid #ddd;'>
                <div style='flex:1; min-width:0;'>
                  <div style='font-size:13px; font-weight:700; color:#1e3c72; line-height:1.25;'>" . htmlspecialchars($p_nama) . "</div>
                  <div style='font-size:12px; color:#555; margin-top:3px; line-height:1.35;'>" . htmlspecialchars($p_snip) . "</div>
                  <div style='font-size:10px; color:#888; margin-top:3px;'>" . htmlspecialchars($pr['nilai_penilaian']) . " &bull; Refleksi Teman Sejawat</div>
                </div>
              </a>";
            }
            $sisa_info = ($jml_pop_ref > 5)
              ? "<div style='text-align:right; font-size:11px; color:#fff; background:rgba(30,60,114,0.92); padding:4px 10px; border-radius:6px;'><a href='index.php?view=refleksi_teman_sejawat&tab=diterima' style='color:#ffd700; font-weight:600;'>+ " . ($jml_pop_ref - 5) . " refleksi lainnya &rarr; Lihat semua</a></div>"
              : "";
            echo "<div id='refleksi-toast-stack' style='position:fixed; top:62px; right:16px; z-index:99999; width:330px; max-width:calc(100vw - 32px); display:flex; flex-direction:column; gap:8px;'>
              <div style='display:flex; justify-content:space-between; align-items:center; background:#1e3c72; color:#fff; padding:6px 10px; border-radius:8px; box-shadow:0 3px 10px rgba(0,0,0,0.2); font-size:12px;'>
                <span><i class='fa fa-bell'></i> <b>{$jml_pop_ref}</b> Refleksi Baru Masuk</span>
                <button type='button' id='close-refleksi-stack' style='background:none; border:none; color:#fff; font-size:16px; line-height:1; cursor:pointer; padding:0 4px;'>&times;</button>
              </div>
              {$items_html}
              {$sisa_info}
            </div>
            <script>
              (function() {
                var box = document.getElementById('refleksi-toast-stack');
                if (!box) return;
                var btn = document.getElementById('close-refleksi-stack');
                var hideBox = function() {
                  box.style.transition = 'opacity 0.4s ease';
                  box.style.opacity = '0';
                  setTimeout(function() { if (box.parentNode) box.parentNode.removeChild(box); }, 420);
                };
                if (btn) btn.addEventListener('click', hideBox);
                var timer = setTimeout(hideBox, 8000);
                box.addEventListener('mouseenter', function() { clearTimeout(timer); });
                box.addEventListener('mouseleave', function() { timer = setTimeout(hideBox, 4000); });
              })();
            </script>";
          }
        }
      }
    }
    ?>

    <script>
      // Tutup overlay sidebar mobile saat klik backdrop atau tombol X
      (function() {
        function closeMobileSidebar() {
          document.body.classList.remove('sidebar-open');
        }
        var backdrop = document.getElementById('sidebarMobileBackdrop');
        var closeBtn = document.getElementById('btnCloseMobileSidebar');
        if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);
        document.addEventListener('keydown', function(e) {
          if (e.keyCode === 27 && window.innerWidth <= 767 && document.body.classList.contains('sidebar-open')) {
            closeMobileSidebar();
          }
        });
      })();
    </script>
  </body>

  </html>

<?php
} else {
  include "login.php";
}
?>
