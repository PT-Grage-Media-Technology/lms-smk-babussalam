<section class="sidebar">
  <!-- Sidebar user panel -->
  <div class="user-panel">
    <div class="pull-left image">
      <img src="<?php echo $foto; ?>" class="img-circle" alt="User Image" loading="lazy">
    </div>
    <div class="pull-left info">
      <p><?php echo $nama; ?></p>
      <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
    </div>
  </div>

  <!-- sidebar menu: : style can be found in sidebar.less -->
  <ul class="sidebar-menu">
    <li class="header" style='color:#fff; text-transform:uppercase; border-bottom:2px solid #00c0ef'>MENU
      <?php echo $level; ?>
    </li>
    <li class="<?= (empty($_GET['view']) || $_GET['view'] == 'home') ? 'active' : '' ?>"><a href="index.php"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a></li>
    <?php
    $nisn = $_SESSION['id'];
    $isPkl = mysql_query("SELECT * FROM rb_anggota_kelompok_pkl akl WHERE akl.nisn = '$nisn'");
    $hasPkl = (mysql_num_rows($isPkl) > 0);

    if ($hasPkl) {
      echo "<li><a href='https://pkl.smki-diponegoro.com/siswa/login' target='_blank'><i class='fa fa-briefcase'></i> <span>Halaman PKL</span></a></li>";
    }
    ?>

    <li><a href='https://bk.smki-diponegoro.com/siswa/login' target='_blank'><i class='fa fa-user'></i> <span>Halaman BK</span></a></li>

    <li class="<?= ($_GET['view'] == 'bahantugas') ? 'active' : '' ?>"><a href="index.php?view=bahantugas&act=listbahantugassiswa"><i class="fa fa-file-text"></i><span>Bahan dan Tugas</span></a></li>
    <?php
    $jml_rem_belum = 0;
    $nisn_clean_sb = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn)));
    $q_cnt_rem = @mysql_query("SELECT COUNT(*) AS jml FROM rb_remedial_peserta WHERE REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_clean_sb' AND status='belum'");
    if ($q_cnt_rem) {
      $r_cnt_rem = mysql_fetch_assoc($q_cnt_rem);
      $jml_rem_belum = intval($r_cnt_rem['jml']);
    }
    ?>
    <li class="<?= ($_GET['view'] == 'soal') ? 'active' : '' ?>"><a href="index.php?view=soal&act=detailsiswa"><i class="fa fa-list-alt" aria-hidden="true"></i><span>Quiz & Ujian</span></a></li>
    <li class="<?= ($_GET['view'] == 'remedial') ? 'active' : '' ?>"><a href="index.php?view=remedial"><i class="fa fa-repeat" aria-hidden="true"></i><span>Tugas Remedial</span><?php if ($jml_rem_belum > 0): ?><span class="pull-right-container"><span class="label label-danger pull-right" style="border-radius:10px; font-size:10px; padding:2px 6px;"><?= $jml_rem_belum ?></span></span><?php endif; ?></a></li>
    
    <li class="treeview <?= ($_GET['view'] == 'sumatifharian' || $_GET['view'] == 'raportuts' || $_GET['view'] == 'raport') ? 'active' : '' ?>">
      <a href="#"><i class="fa fa-calendar"></i> <span>Laporan Nilai Siswa</span><i class="fa fa-angle-left pull-right"></i></a>
      <ul class="treeview-menu">
        <li class="<?= ($_GET['view'] == 'sumatifharian') ? 'active' : '' ?>"><a href="index.php?view=sumatifharian"><i class="fa fa-circle-o"></i> Sumatif Harian</a></li>
        <li class="<?= ($_GET['view'] == 'raportuts' && $_GET['act'] == 'detailsiswa') ? 'active' : '' ?>"><a href="index.php?view=raportuts&act=detailsiswa"><i class="fa fa-circle-o"></i> Sumatif Tengah Semester</a></li>
        <li class="<?= ($_GET['view'] == 'raport' && $_GET['act'] == 'detailsiswa') ? 'active' : '' ?>"><a href="index.php?view=raport&act=detailsiswa"><i class="fa fa-circle-o"></i> Sumatif Akhir Semester</a></li>
        <li class="transkrip-nilai">
          <a href="/application/raport/raport_arsip_cetak.php?id=<?= $_SESSION['id'] ?>" target="_blank">
            <i class="fa fa-circle-o"></i> Cetak Transkrip Nilai
          </a>
        </li>
      </ul>
    </li>
    <li class="<?= ($_GET['view'] == 'dokumentasisiswa') ? 'active' : '' ?>"><a href="index.php?view=dokumentasisiswa"><i class="fa fa-book"></i> <span>Documentation</span></a></li>

  </ul>
</section>

<!-- MOBILE BOTTOM NAVIGATION (Khusus Tampilan Siswa di HP) -->
<nav class="mobile-bottom-nav">
  <a href="index.php" class="nav-item <?= (empty($_GET['view']) || $_GET['view'] == 'home') ? 'active' : '' ?>">
    <i class="fa fa-dashboard"></i>
    <span>Beranda</span>
  </a>

  <a href="index.php?view=bahantugas&act=listbahantugassiswa" class="nav-item <?= ($_GET['view'] == 'bahantugas') ? 'active' : '' ?>">
    <i class="fa fa-file-text"></i>
    <span>Tugas</span>
  </a>

  <a href="index.php?view=soal&act=detailsiswa" class="nav-item <?= ($_GET['view'] == 'soal') ? 'active' : '' ?>">
    <i class="fa fa-list-alt"></i>
    <span>Quiz</span>
  </a>

  <button type="button" class="nav-item <?= ($_GET['view'] == 'sumatifharian' || $_GET['view'] == 'raportuts' || $_GET['view'] == 'raport') ? 'active' : '' ?>" id="btnMobileNilai">
    <i class="fa fa-graduation-cap"></i>
    <span>Nilai</span>
  </button>

  <button type="button" class="nav-item" id="btnMobileLainnya">
    <i class="fa fa-bars"></i>
    <span>Lainnya</span>
  </button>
</nav>

<!-- BOTTOM SHEET MODAL: LAPORAN NILAI -->
<div class="mobile-bottom-sheet-backdrop" id="sheetBackdropNilai"></div>
<div class="mobile-bottom-sheet" id="sheetNilai">
  <div class="sheet-header">
    <div class="sheet-handle"></div>
    <h4 class="sheet-title"><i class="fa fa-graduation-cap text-primary"></i> Laporan Nilai Siswa</h4>
    <button type="button" class="sheet-close" id="closeNilai">&times;</button>
  </div>
  <div class="sheet-body">
    <a href="index.php?view=sumatifharian" class="sheet-link <?= ($_GET['view'] == 'sumatifharian') ? 'active' : '' ?>">
      <div class="sheet-icon bg-blue"><i class="fa fa-pencil"></i></div>
      <div class="sheet-text">
        <strong>Sumatif Harian</strong>
        <small>Lihat nilai tugas dan ulangan harian</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>
    <a href="index.php?view=raportuts&act=detailsiswa" class="sheet-link <?= ($_GET['view'] == 'raportuts') ? 'active' : '' ?>">
      <div class="sheet-icon bg-green"><i class="fa fa-file-text-o"></i></div>
      <div class="sheet-text">
        <strong>Sumatif Tengah Semester</strong>
        <small>Nilai evaluasi tengah semester (UTS)</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>
    <a href="index.php?view=raport&act=detailsiswa" class="sheet-link <?= ($_GET['view'] == 'raport') ? 'active' : '' ?>">
      <div class="sheet-icon bg-purple"><i class="fa fa-trophy"></i></div>
      <div class="sheet-text">
        <strong>Sumatif Akhir Semester</strong>
        <small>Nilai capaian akhir semester (Raport)</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>
    <a href="/application/raport/raport_arsip_cetak.php?id=<?= $_SESSION['id'] ?>" target="_blank" class="sheet-link">
      <div class="sheet-icon bg-orange"><i class="fa fa-print"></i></div>
      <div class="sheet-text">
        <strong>Cetak Transkrip Nilai</strong>
        <small>Download / cetak dokumen transkrip nilai</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>
  </div>
</div>

<!-- BOTTOM SHEET MODAL: LAINNYA -->
<div class="mobile-bottom-sheet-backdrop" id="sheetBackdropLainnya"></div>
<div class="mobile-bottom-sheet" id="sheetLainnya">
  <div class="sheet-header">
    <div class="sheet-handle"></div>
    <h4 class="sheet-title"><i class="fa fa-th-large text-primary"></i> Menu Lainnya</h4>
    <button type="button" class="sheet-close" id="closeLainnya">&times;</button>
  </div>
  <div class="sheet-body">
    <div class="user-quick-profile">
      <img src="<?php echo $foto; ?>" alt="User Image">
      <div>
        <div class="user-name"><?php echo $nama; ?></div>
        <div class="user-role"><i class="fa fa-circle text-success" style="font-size:10px"></i> Siswa / Murid Online</div>
      </div>
    </div>
    <hr style="margin: 10px 0;">

    <a href="https://bk.smki-diponegoro.com/siswa/login" target="_blank" class="sheet-link">
      <div class="sheet-icon bg-teal"><i class="fa fa-user-md"></i></div>
      <div class="sheet-text">
        <strong>Halaman BK</strong>
        <small>Layanan bimbingan konseling siswa</small>
      </div>
      <i class="fa fa-external-link sheet-arrow"></i>
    </a>

    <?php if ($hasPkl): ?>
    <a href="https://pkl.smki-diponegoro.com/siswa/login" target="_blank" class="sheet-link">
      <div class="sheet-icon bg-maroon"><i class="fa fa-briefcase"></i></div>
      <div class="sheet-text">
        <strong>Halaman PKL</strong>
        <small>Portal Praktik Kerja Lapangan</small>
      </div>
      <i class="fa fa-external-link sheet-arrow"></i>
    </a>
    <?php endif; ?>

    <a href="index.php?view=remedial" class="sheet-link <?= ($_GET['view'] == 'remedial') ? 'active' : '' ?>">
      <div class="sheet-icon bg-red"><i class="fa fa-repeat"></i></div>
      <div class="sheet-text">
        <strong>Tugas Remedial<?php if ($jml_rem_belum > 0): ?> <span class="label label-danger" style="font-size:10px;"><?= $jml_rem_belum ?></span><?php endif; ?></strong>
        <small>Kerjakan tugas perbaikan nilai Anda</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>

    <a href="index.php?view=dokumentasisiswa" class="sheet-link <?= ($_GET['view'] == 'dokumentasisiswa') ? 'active' : '' ?>">
      <div class="sheet-icon bg-yellow"><i class="fa fa-book"></i></div>
      <div class="sheet-text">
        <strong>Documentation</strong>
        <small>Panduan dan petunjuk penggunaan LMS</small>
      </div>
      <i class="fa fa-chevron-right sheet-arrow"></i>
    </a>
  </div>
</div>

<style>
/* Modern Mobile Bottom Navigation Styles */
.mobile-bottom-nav {
  display: none;
}
.mobile-bottom-sheet,
.mobile-bottom-sheet-backdrop {
  display: none;
}

/* Global Light Background untuk Area Konten Siswa */
.content-wrapper,
.content {
  background-color: #ecf0f5 !important;
}

/* Pastikan background sidebar penuh sampai bawah di Desktop */
@media (min-width: 768px) {
  .wrapper {
    background-color: #222d32 !important;
  }
}

@media (max-width: 767px) {
  html,
  body,
  .wrapper {
    background-color: #ecf0f5 !important;
  }

  /* 1. Sembunyikan isi Sidebar Kiri Desktop AdminLTE untuk Siswa */
  .main-sidebar .sidebar {
    display: none !important;
  }

  /* Reset container main-sidebar agar tidak menutupi/menggeser layar */
  .main-sidebar {
    width: 0 !important;
    min-height: 0 !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    transform: none !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  /* 2. Sembunyikan Tombol Toggle Hamburger di Header Top */
  .main-header .sidebar-toggle {
    display: none !important;
  }

  /* 3. Atur Content Wrapper & Header agar 100% Full Width & punya Padding Bawah */
  .content-wrapper,
  .main-footer,
  .main-header {
    margin-left: 0 !important;
    transform: none !important;
  }

  .content-wrapper {
    padding-bottom: 65px !important;
  }

  .content {
    padding-bottom: 10px !important;
  }

  .main-footer {
    display: none !important;
  }

  /* Cegah AdminLTE pergeseran canvas saat sidebar-open */
  body.sidebar-open .content-wrapper,
  body.sidebar-open .main-footer,
  body.sidebar-open .main-header {
    transform: translate(0, 0) !important;
    margin-left: 0 !important;
  }

  body.sidebar-open {
    overflow-x: hidden;
  }

  /* 4. Fixed Bottom Navigation Bar (Terlihat di paling bawah HP) */
  .mobile-bottom-nav {
    display: flex !important;
    position: fixed !important;
    bottom: 0 !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    height: 62px !important;
    background: #ffffff !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    border-top: 1px solid rgba(0, 0, 0, 0.08) !important;
    box-shadow: none !important;
    -webkit-box-shadow: none !important;
    z-index: 99999 !important;
    justify-content: space-around !important;
    align-items: center !important;
    padding: 4px 6px 6px 6px !important;
  }

  .mobile-bottom-nav .nav-item {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    background: transparent;
    border: none;
    color: #747d8c;
    font-size: 11px;
    font-weight: 500;
    padding: 6px 2px;
    border-radius: 8px;
    transition: all 0.2s ease;
    cursor: pointer;
    outline: none;
    -webkit-tap-highlight-color: transparent;
  }

  .mobile-bottom-nav .nav-item i {
    font-size: 18px;
    margin-bottom: 3px;
    transition: transform 0.2s ease, color 0.2s ease;
  }

  .mobile-bottom-nav .nav-item:active {
    transform: scale(0.92);
  }

  .mobile-bottom-nav .nav-item.active {
    color: #3c8dbc;
    font-weight: 700;
  }

  .mobile-bottom-nav .nav-item.active i {
    transform: translateY(-2px);
    color: #3c8dbc;
  }

  /* 5. Bottom Sheet Overlay */
  .mobile-bottom-sheet-backdrop {
    display: block !important;
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    background: rgba(0, 0, 0, 0.4) !important;
    z-index: 100000 !important;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
  }

  .mobile-bottom-sheet-backdrop.show {
    opacity: 1 !important;
    pointer-events: auto !important;
  }

  /* 6. Bottom Sheet Container (Tanpa Bayangan/Shadow) */
  .mobile-bottom-sheet {
    display: block !important;
    position: fixed !important;
    bottom: 0 !important;
    left: 0 !important;
    right: 0 !important;
    background: #ffffff !important;
    border-top-left-radius: 20px !important;
    border-top-right-radius: 20px !important;
    z-index: 100005 !important;
    transform: translateY(100%);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    max-height: 82vh;
    overflow-y: auto;
    border-top: 1px solid rgba(0, 0, 0, 0.08) !important;
    box-shadow: none !important;
    -webkit-box-shadow: none !important;
  }

  .mobile-bottom-sheet.show {
    transform: translateY(0) !important;
  }

  .sheet-header {
    position: relative;
    padding: 12px 18px 10px 18px;
    border-bottom: 1px solid #f1f2f6;
    text-align: center;
  }

  .sheet-handle {
    width: 40px;
    height: 4px;
    background: #dfe4ea;
    border-radius: 3px;
    margin: 0 auto 10px auto;
  }

  .sheet-title {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: #2f3542;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }

  .sheet-close {
    position: absolute;
    right: 14px;
    top: 12px;
    background: #f1f2f6;
    border: none;
    font-size: 20px;
    line-height: 1;
    color: #747d8c;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
  }

  .sheet-body {
    padding: 12px 16px 24px 16px;
  }

  .user-quick-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 4px 6px 8px 6px;
  }

  .user-quick-profile img {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #3c8dbc;
  }

  .user-quick-profile .user-name {
    font-weight: 700;
    font-size: 14px;
    color: #2f3542;
  }

  .user-quick-profile .user-role {
    font-size: 12px;
    color: #747d8c;
  }

  .sheet-link {
    display: flex;
    align-items: center;
    padding: 12px 14px;
    margin-bottom: 8px;
    border-radius: 12px;
    background: #f8f9fa;
    text-decoration: none !important;
    color: #2f3542;
    transition: background 0.2s ease, transform 0.15s ease;
  }

  .sheet-link:active {
    background: #e9ecef;
    transform: scale(0.98);
  }

  .sheet-link.active {
    background: #ebf5fb;
    border: 1px solid #aed6f1;
  }

  .sheet-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 16px;
    margin-right: 14px;
    flex-shrink: 0;
  }

  .sheet-text {
    flex: 1;
    display: flex;
    flex-direction: column;
  }

  .sheet-text strong {
    font-size: 13px;
    color: #2f3542;
  }

  .sheet-text small {
    font-size: 11px;
    color: #747d8c;
    margin-top: 2px;
  }

  .sheet-arrow {
    color: #a4b0be;
    font-size: 12px;
  }
}
</style>

<script>
(function() {
  function initMobileNav() {
    var nav = document.querySelector('.mobile-bottom-nav');
    var b1 = document.getElementById('sheetBackdropNilai');
    var s1 = document.getElementById('sheetNilai');
    var b2 = document.getElementById('sheetBackdropLainnya');
    var s2 = document.getElementById('sheetLainnya');

    // Teleport elemen ke body agar tidak terpengaruh CSS/Transform main-sidebar
    if (nav && nav.parentElement !== document.body) document.body.appendChild(nav);
    if (b1 && b1.parentElement !== document.body) document.body.appendChild(b1);
    if (s1 && s1.parentElement !== document.body) document.body.appendChild(s1);
    if (b2 && b2.parentElement !== document.body) document.body.appendChild(b2);
    if (s2 && s2.parentElement !== document.body) document.body.appendChild(s2);

    if (window.innerWidth <= 767) {
      document.body.classList.remove('sidebar-open');
    }

    var btnNilai = document.getElementById('btnMobileNilai');
    var btnLainnya = document.getElementById('btnMobileLainnya');
    var btnLogout = document.getElementById('btnMobileLogout');
    
    var sheetNilai = document.getElementById('sheetNilai');
    var backdropNilai = document.getElementById('sheetBackdropNilai');
    var closeNilai = document.getElementById('closeNilai');

    var sheetLainnya = document.getElementById('sheetLainnya');
    var backdropLainnya = document.getElementById('sheetBackdropLainnya');
    var closeLainnya = document.getElementById('closeLainnya');

    function openSheet(sheet, backdrop) {
      if (!sheet || !backdrop) return;
      backdrop.classList.add('show');
      sheet.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeSheet(sheet, backdrop) {
      if (!sheet || !backdrop) return;
      sheet.classList.remove('show');
      backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }

    if (btnNilai) {
      btnNilai.onclick = function(e) {
        e.preventDefault();
        closeSheet(sheetLainnya, backdropLainnya);
        openSheet(sheetNilai, backdropNilai);
      };
    }

    if (btnLainnya) {
      btnLainnya.onclick = function(e) {
        e.preventDefault();
        closeSheet(sheetNilai, backdropNilai);
        openSheet(sheetLainnya, backdropLainnya);
      };
    }

    if (btnLogout) {
      btnLogout.onclick = function(e) {
        e.preventDefault();
        var targetUrl = this.getAttribute('href') || 'logout.php';

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            title: 'Konfirmasi Keluar',
            text: 'Apakah kamu yakin ingin keluar dari aplikasi?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fa fa-power-off"></i> Ya, Keluar',
            cancelButtonText: 'Batal',
            reverseButtons: true
          }).then(function(result) {
            if (result.isConfirmed) {
              window.location.href = targetUrl;
            }
          });
        } else {
          if (confirm('Apakah kamu yakin ingin keluar dari aplikasi?')) {
            window.location.href = targetUrl;
          }
        }
      };
    }

    if (closeNilai) closeNilai.onclick = function() { closeSheet(sheetNilai, backdropNilai); };
    if (backdropNilai) backdropNilai.onclick = function() { closeSheet(sheetNilai, backdropNilai); };

    if (closeLainnya) closeLainnya.onclick = function() { closeSheet(sheetLainnya, backdropLainnya); };
    if (backdropLainnya) backdropLainnya.onclick = function() { closeSheet(sheetLainnya, backdropLainnya); };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMobileNav);
  } else {
    initMobileNav();
  }
})();
</script>