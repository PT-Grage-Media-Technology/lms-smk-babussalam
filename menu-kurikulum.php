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
    <?php
    if ($_SESSION['level'] == 'guru') {
      echo "<li><a href='index.php'><i class='fa fa-dashboard'></i> <span>Dashboard</span></a></li>";
    }
    ?>

    <!-- <li><a href="index.php?view=jadwalguru"><i class="fa fa-clipboard"></i><span>Aktivitas Mengajar</span></a></li> -->

    <?php 
    $tahun_akademik = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    
    ?>

    <?php
    $cur_view = isset($_GET['view']) ? $_GET['view'] : '';
    $cur_tab  = isset($_GET['tab']) ? $_GET['tab'] : '';
    $is_akademik = in_array($cur_view, array('jadwalpelajaran', 'raport_arsip', 'hari_libur_nasional', 'remedial'));
    $is_refleksi = in_array($cur_view, array('refleksiguru', 'refleksimengajar'));
    $is_aktivitas = ($cur_view == 'aktivitaspembelajaran');
    $is_rekap = in_array($cur_view, array('rekap_absen_pertemuan', 'rekapguru', 'rekapkinerjaguru', 'rekapabsensiswa'));
    $is_kegiatan = in_array($cur_view, array('agenda_kegiatan_guru', 'absensi_kegiatan_siswa', 'download_foto_kegiatan'));
    $is_pkl = in_array($cur_view, array('master_kelompok_pkl', 'master_mapel_pkl', 'industrimitra'));
    ?>

    <li class="treeview <?php echo $is_akademik ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-graduation-cap"></i>
        <span>Akademik</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($cur_view == 'jadwalpelajaran') ? 'active' : ''; ?>">
          <a href="index.php?view=jadwalpelajaran"><i class="fa fa-circle-o"></i> Data Jadwal Pelajaran</a>
        </li>
        <li class="<?php echo ($cur_view == 'raport_arsip') ? 'active' : ''; ?>">
          <a href="index.php?view=raport_arsip"><i class="fa fa-circle-o"></i> Transkip Nilai Siswa</a>
        </li>
        <li class="<?php echo ($cur_view == 'hari_libur_nasional') ? 'active' : ''; ?>">
          <a href="index.php?view=hari_libur_nasional"><i class="fa fa-circle-o"></i> Hari Libur Nasional</a>
        </li>
        <li class="<?php echo ($cur_view == 'remedial') ? 'active' : ''; ?>">
          <a href="index.php?view=remedial"><i class="fa fa-circle-o"></i> Remedial</a>
        </li>
      </ul>
    </li>

    <li class="treeview <?php echo $is_refleksi ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-thumbs-up" aria-hidden="true"></i>
        <span>Refleksi</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($cur_view == 'refleksiguru') ? 'active' : ''; ?>">
          <a href="index.php?view=refleksiguru&tahun=<?= $tahun_akademik['id_tahun_akademik'] ?>">
            <i class="fa fa-circle-o"></i> Hasil Refleksi
          </a>
        </li>
        <li class="<?php echo ($cur_view == 'refleksimengajar') ? 'active' : ''; ?>">
          <a href="index.php?view=refleksimengajar&tahun=<?= $tahun_akademik['id_tahun_akademik'] ?>">
            <i class="fa fa-circle-o"></i> Refleksi Mengajar Guru
          </a>
        </li>
      </ul>
    </li>

    <li class="treeview <?php echo $is_aktivitas ? 'active' : ''; ?>">
      <a href="#">
        <i class="glyphicon glyphicon-align-justify"></i>
        <span>Aktivitas Pembelajaran</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($is_aktivitas && ($cur_tab == '' || $cur_tab == 'umum')) ? 'active' : ''; ?>">
          <a href="index.php?view=aktivitaspembelajaran&tab=umum">
            <i class="fa fa-circle-o"></i> Umum
          </a>
        </li>
        <li class="<?php echo ($is_aktivitas && $cur_tab == 'eskul') ? 'active' : ''; ?>">
          <a href="index.php?view=aktivitaspembelajaran&tab=eskul">
            <i class="fa fa-circle-o"></i> Eskul
          </a>
        </li>
      </ul>
    </li>
    <!-- Disembunyikan sementara: <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'absensi_kehadiran_guru') ? 'active' : ''; ?>"><a href="index.php?view=absensi_kehadiran_guru"><i class="fa fa-map-marker" aria-hidden="true"></i> <span>Absensi Kehadiran Guru</span></a></li> -->
    <li><a href="index.php?view=rekap_absen_pertemuan"><i class="fa fa-list" aria-hidden="true"></i> <span>Rekap Absensi Pertemuan Guru</span></a></li>
    <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'rekap_absen_guru_sesi') ? 'active' : ''; ?>"><a href="index.php?view=rekap_absen_guru_sesi"><i class="fa fa-calendar-check-o" aria-hidden="true"></i> <span>Rekap Absen Guru per Sesi</span></a></li>
    <li><a href="index.php?view=rekapguru"><i class="fa fa-list" aria-hidden="true"></i> <span>Rekap Absensi Guru</span></a></li>

    <li><a href="index.php?view=rekapkinerjaguru"><i class="fa fa-bar-chart" aria-hidden="true"></i> <span>Rekap Kinerja Guru</span></a></li>
    <li><a href="index.php?view=rekapabsensiswa"><i class="fa fa-th-large"></i> <span>Rekap Absensi Siswa</span></a></li>
    <li><a href="index.php?view=raport_arsip"><i class="fa fa-th-large"></i> <span>Transkip Nilai Siswa</span></a></li>
    <li><a href="index.php?view=hari_libur_nasional"><i class="fa fa-th-large"></i> <span>Hari Libur Nasional</span></a></li>
    <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'agenda_kegiatan_guru') ? 'active' : ''; ?>"><a href="index.php?view=agenda_kegiatan_guru"><i class="fa fa-calendar"></i> <span>Agenda Kegiatan Guru</span></a></li>
    <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'absensi_kegiatan_siswa') ? 'active' : ''; ?>"><a href="index.php?view=absensi_kegiatan_siswa"><i class="fa fa-calendar-check-o"></i> <span>Agenda Kegiatan</span></a></li>
    <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'download_foto_kegiatan') ? 'active' : ''; ?>"><a href="index.php?view=download_foto_kegiatan"><i class="fa fa-camera"></i> <span>Foto Kegiatan Guru</span></a></li>
    <?php $is_kokurikuler = (isset($_GET['view']) && in_array($_GET['view'], array('master_kokurikuler', 'master_rubrik_kokurikuler', 'absensi_kokurikuler', 'nilai_kokurikuler'))); ?>
    <li class="treeview <?php echo $is_kokurikuler ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-puzzle-piece" aria-hidden="true"></i>
        <span>Kokurikuler</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'master_kokurikuler') ? 'active' : ''; ?>">
          <a href="index.php?view=master_kokurikuler"><i class="fa fa-circle-o"></i> Data Master Kokurikuler</a>
        </li>
        <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'master_rubrik_kokurikuler') ? 'active' : ''; ?>">
          <a href="index.php?view=master_rubrik_kokurikuler"><i class="fa fa-circle-o"></i> Master Rubrik Penilaian</a>
        </li>
        <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'absensi_kokurikuler') ? 'active' : ''; ?>">
          <a href="index.php?view=absensi_kokurikuler"><i class="fa fa-circle-o"></i> Absensi Kokurikuler</a>
        </li>
        <li class="<?php echo (isset($_GET['view']) && $_GET['view'] == 'nilai_kokurikuler') ? 'active' : ''; ?>">
          <a href="index.php?view=nilai_kokurikuler"><i class="fa fa-circle-o"></i> Nilai Kokurikuler</a>
        </li>
      </ul>
    </li>
    <li><a href="index.php?view=master_kelompok_pkl"><i class="fa fa-clipboard"></i> <span>Master Kelompok PKL</span></a></li>
    <li><a href="index.php?view=master_mapel_pkl"><i class="glyphicon glyphicon-book"></i> <span>Master Mata Pelajaran PKL</span></a></li>
    <li><a href="index.php?view=industrimitra"><i class="fa fa-building" aria-hidden="true"></i><span>Industri Mitra</span></a></li>
    <li class="treeview <?php echo $is_rekap ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-bar-chart" aria-hidden="true"></i>
        <span>Rekap &amp; Laporan</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($cur_view == 'rekap_absen_pertemuan') ? 'active' : ''; ?>">
          <a href="index.php?view=rekap_absen_pertemuan"><i class="fa fa-circle-o"></i> Rekap Absensi Pertemuan Guru</a>
        </li>
        <li class="<?php echo ($cur_view == 'rekapguru') ? 'active' : ''; ?>">
          <a href="index.php?view=rekapguru"><i class="fa fa-circle-o"></i> Rekap Absensi Guru</a>
        </li>
        <li class="<?php echo ($cur_view == 'rekapkinerjaguru') ? 'active' : ''; ?>">
          <a href="index.php?view=rekapkinerjaguru"><i class="fa fa-circle-o"></i> Rekap Kinerja Guru</a>
        </li>
        <li class="<?php echo ($cur_view == 'rekapabsensiswa') ? 'active' : ''; ?>">
          <a href="index.php?view=rekapabsensiswa"><i class="fa fa-circle-o"></i> Rekap Absensi Siswa</a>
        </li>
      </ul>
    </li>

    <li class="treeview <?php echo $is_kegiatan ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-calendar"></i>
        <span>Agenda &amp; Kegiatan</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($cur_view == 'agenda_kegiatan_guru') ? 'active' : ''; ?>">
          <a href="index.php?view=agenda_kegiatan_guru"><i class="fa fa-circle-o"></i> Agenda Kegiatan Guru</a>
        </li>
        <li class="<?php echo ($cur_view == 'absensi_kegiatan_siswa') ? 'active' : ''; ?>">
          <a href="index.php?view=absensi_kegiatan_siswa"><i class="fa fa-circle-o"></i> Agenda Kegiatan</a>
        </li>
        <li class="<?php echo ($cur_view == 'download_foto_kegiatan') ? 'active' : ''; ?>">
          <a href="index.php?view=download_foto_kegiatan"><i class="fa fa-circle-o"></i> Foto Kegiatan Guru</a>
        </li>
      </ul>
    </li>

    <li class="treeview <?php echo $is_pkl ? 'active' : ''; ?>">
      <a href="#">
        <i class="fa fa-building" aria-hidden="true"></i>
        <span>PKL</span>
        <i class="fa fa-angle-left pull-right"></i>
      </a>
      <ul class="treeview-menu">
        <li class="<?php echo ($cur_view == 'master_kelompok_pkl') ? 'active' : ''; ?>">
          <a href="index.php?view=master_kelompok_pkl"><i class="fa fa-circle-o"></i> Master Kelompok PKL</a>
        </li>
        <li class="<?php echo ($cur_view == 'master_mapel_pkl') ? 'active' : ''; ?>">
          <a href="index.php?view=master_mapel_pkl"><i class="fa fa-circle-o"></i> Master Mata Pelajaran PKL</a>
        </li>
        <li class="<?php echo ($cur_view == 'industrimitra') ? 'active' : ''; ?>">
          <a href="index.php?view=industrimitra"><i class="fa fa-circle-o"></i> Industri Mitra</a>
        </li>
      </ul>
    </li>
    <!-- <li style="display:none;"><a href="index.php?view=nilai"><i class="glyphicon glyphicon-align-justify"></i> <span>Master Nilai</span></a></li> -->
    <!-- <li><a href="index.php?view=bahantugas&act=listbahantugasguru"><i class="fa fa-file"></i><span>Bahan dan
          Tugas</span></a></li> -->
    <!-- <li><a href="index.php?view=soal&act=detailguru"><i class="fa fa-users"></i><span>Quiz / Ujian Online</span></a></li> -->
    <!-- <li><a href="index.php?view=forum&act=detailguru"><i class="fa fa-th-list"></i> <span>Forum Diskusi</span></a></li> -->
    <!-- <li><a href="index.php?view=kompetensiguru"><i class="fa fa-tags"></i> <span>Kompetensi Dasar</span></a></li> -->
    <!-- <li><a href="index.php?view=journalguru"><i class="fa fa-list"></i> <span>Journal KBM</span></a></li> -->
    <!-- <li class="treeview">
      <a href="#"><i class="fa fa-calendar"></i> <span>Laporan Nilai Siswa</span>
          class="fa fa-angle-left pull-right"></i></a>
      <ul class="treeview-menu">
        <li><a href="index.php?view=raportuts&act=detailguru"><i class="fa fa-circle-o"></i> Input Nilai UTS</a></li>
        <li><a href="index.php?view=raport&act=detailguru"><i class="fa fa-circle-o"></i> Input Nilai Raport</a></li>
      </ul>
    </li> -->
    <!-- <li><a href="index.php?view=dokumentasiguru"><i class="fa fa-book"></i> <span>Documentation</span></a></li> -->
  </ul>
</section>