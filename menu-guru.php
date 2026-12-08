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

  <!-- Sidebar menu -->
  <ul class="sidebar-menu">
    <li class="header" style="color:#fff; text-transform:uppercase; border-bottom:2px solid #00c0ef">MENU
      <?php echo $level; ?>
    </li>

    <?php

    $query = mysql_query("SELECT * FROM rb_kelompok_pkl WHERE nip_guru_pembimbing='$_SESSION[id]'");

    $isPembimbing = mysql_num_rows($query) > 0 ? true : false;

    if ($isPembimbing) {
      echo "<li>
      <a href='https://pkl.smki-diponegoro.com/pembimbing/login'>
      <i class='fa fa-user'></i> <span>Halaman Pembimbing PKL</span>
      </a>
      </li>";
    }

    $guruMapelIsBk = $_SESSION['bk'];
    $idGuru = $_SESSION['id'];

    if ($guruMapelIsBk) {
      echo "<li>
            <a href='https://bk.smki-diponegoro.com/bk/login?nip=" . $idGuru . "'>
                <i class='fa fa-user'></i> <span>Halaman (BK)</span>
            </a>
          </li>";
    }


    // Cek Kesiswaan
    $guruMapelIsKesiswaan = $_SESSION['is_kesiswaan'];
    $idGuru = $_SESSION['id'];

    if ($guruMapelIsKesiswaan) {
      echo "<li>
            <a href='https://bk.smki-diponegoro.com/kesiswaan/login?nip=" . $idGuru . "'>
                <i class='fa fa-user'></i> <span>Halaman (BK)</span>
            </a>
          </li>";
    }


    ?>
    <?php



    $query = mysql_query("SELECT * 
    FROM rb_pembina_ekstrakulikuler pe
    JOIN rb_guru g ON pe.nip_pembina = g.nip 
    WHERE pe.nip_pembina = '$_SESSION[id]'");



    $isPembina = mysql_num_rows($query) > 0 ? true : false;
    // var_dump($isPembina);
    // exit;

    if ($isPembina) {

      $active_ekskul = ($_GET['view'] == 'master_anggota_ekstrakulikuler' || $_GET['view'] == 'raport_ekskul_pembina' || $_GET['view'] == 'jadwal_ekskul_pembina' || $_GET['view'] == 'extrakulikuler' || $_GET['view'] == 'agenda_ekskul' || $_GET['view'] == 'rekap_absen_ekskul_pembina' || $_GET['view'] == 'rekap_absen_ekskul_siswa') ? 'active' : '';

      echo "<li class='treeview $active_ekskul'>
      <a href='#'><i class='fa fa-user'></i> <span>Menu Pembina Ekskul</span><i class='fa fa-angle-left pull-right'></i></a>
      <ul class='treeview-menu'>
             <li><a href='index.php?view=jadwal_ekskul_pembina'><i class='fa fa-circle-o'></i>Jadwal Ekstrakurikuler</a></li>
             <li><a href='index.php?view=master_anggota_ekstrakulikuler'><i class='fa fa-circle-o'></i>Master Anggota Ekstrakulikuler</a></li>
             <li><a href='index.php?view=raport_ekskul_pembina'><i class='fa fa-circle-o'></i>Input Nilai Eskul</a></li>
             <li><a href='index.php?view=rekap_absen_ekskul_pembina'><i class='fa fa-circle-o'></i>Rekap Absen Ekskul</a></li>
      </ul>
      </li>";
    }
    ?>


    <?php
    // Dashboard menu
    $activeDashboard = ($_GET['view'] == '' || $_GET['view'] == 'index') ? 'active' : '';
    if ($_SESSION['level'] == 'guru') {
      echo "<li class='$activeDashboard'><a href='index.php'><i class='fa fa-dashboard'></i> <span>Dashboard</span></a></li>";
    }

    // Menu Absensi Kegiatan Siswa (muncul saat guru terpilih dalam agenda kegiatan guru)
    $idGuruSess = mysql_real_escape_string($_SESSION['id']);
    $q_cek_agenda_guru = mysql_query("SELECT a.id_agenda 
                                      FROM rb_agenda_kegiatan_kurikulum a 
                                      LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
                                      WHERE a.tipe_guru = 'semua' OR b.nip = '$idGuruSess'");
    if (mysql_num_rows($q_cek_agenda_guru) > 0) {
      $activeAbsensiKegiatan = ($_GET['view'] == 'absensi_kegiatan_siswa') ? 'active' : '';
      echo "<li class='$activeAbsensiKegiatan'>
              <a href='index.php?view=absensi_kegiatan_siswa'>
                <i class='fa fa-calendar'></i> <span>Agenda Kegiatan</span>
              </a>
            </li>";
    }

    // Menu Wali Kelas
    $tampil = mysql_query("SELECT * FROM rb_kelas ke JOIN rb_guru gu ON ke.nip=gu.nip WHERE ke.nip='$_SESSION[id]'");
    if (mysql_num_rows($tampil) > 0) {
      $tampil = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas ke JOIN rb_guru gu ON ke.nip=gu.nip WHERE ke.nip='$_SESSION[id]'"));
      $tahun = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC;
"));
      echo "<li class='treeview " . ($_GET['view'] == 'archive_siswa' || $_GET['view'] == 'rekapabsensiswa' || $_GET['view'] == 'raportcetakuts' || $_GET['view'] == 'extrakulikuler' || $_GET['view'] == 'prestasi' || $_GET['view'] == 'raport' || $_GET['view'] == 'raportcetak' ? 'active' : '') . "'>
      <a href='#'><i class='fa fa-user'></i> <span>Menu Wali Kelas</span><i class='fa fa-angle-left pull-right'></i></a>
      <ul class='treeview-menu'>
          <li><a href='https://bk.smki-diponegoro.com/wali-kelas/login'><i class='fa fa-circle-o'></i>Halaman (BK)</a></li>
          <li><a href='index.php?view=rekapabsensiswa&tahun=$tahun[id_tahun_akademik]&kelas=$tampil[kode_kelas]'><i class='fa fa-th-large'></i> <span>Rekap Absensi Siswa</span></a></li>
          <li><a href='index.php?view=prestasi&tahun=$tahun[id_tahun_akademik]&kelas=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Data Prestasi</a></li>
          <li><a href='index.php?view=raport&tahun=$tahun[id_tahun_akademik]&kelas=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Data Nilai Raport</a></li>
          <li><a href='index.php?view=raportcetak&tahun=$tahun[id_tahun_akademik]&id=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Cetak Raport</a></li>
          <li><a href='index.php?view=archive_siswa&kelas=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Archive Siswa</a></li>
          </ul>
          </li>";

      // Menu Aktivitas Pembelajaran (Khusus Wali Kelas)
      $active_ak = (isset($_GET['view']) && $_GET['view'] == 'aktivitaspembelajaran') ? 'active' : '';
      echo "<li class='treeview $active_ak'>
        <a href='#'>
          <i class='glyphicon glyphicon-align-justify'></i>
          <span>Aktivitas Pembelajaran</span>
          <i class='fa fa-angle-left pull-right'></i>
        </a>
        <ul class='treeview-menu'>
          <li class='$active_ak'>
            <a href='index.php?view=aktivitaspembelajaran&tab=umum'>
              <i class='fa fa-circle-o'></i> Umum
            </a>
          </li>
        </ul>
      </li>";
      // <li><a href='index.php?view=raportuts&tahun=$tahun[id_tahun_akademik]&kelas=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Data Nilai STS</a></li>
      // <li><a href='index.php?view=raportcetakuts&tahun=$tahun[id_tahun_akademik]&id=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Cetak Raport STS</a></li>
      // <li><a href='index.php?view=raportsas&tahun=$tahun[id_tahun_akademik]&kelas=$tampil[kode_kelas]'><i class='fa fa-circle-o'></i> Data Nilai SAS</a></li>
    }

    // Modul Mengajar
    echo "<li class='treeview" . ($_GET['view'] == 'jadwalguru' ? 'active' : '') . "'>
      <a href='#'><i class='fa fa-user'></i> <span>Modul Mengajar</span><i class='fa fa-angle-left pull-right'></i></a>
      <ul class='treeview-menu'>
        <li><a href='index.php?view=jadwalguru' class='" . ($_GET['view'] == 'jadwalguru' ? 'active' : '') . "'>Aktivitas Mengajar</a></li>";
    if (isset($_GET['view']) && $_GET['view'] == 'journalguru') {
      $idjr = isset($_GET['id']) ? $_GET['id'] : '';
    } else {
      $idjr = isset($_GET['jdwl']) ? $_GET['jdwl'] : '';
    }

    $mapel = array();
    if ($idjr != '') {
      $query_mapel = mysql_query("SELECT * FROM rb_jadwal_pelajaran WHERE kodejdwl='$idjr'");
      if ($query_mapel) {
        $mapel = mysql_fetch_array($query_mapel);
      }
    }
    if (
      // isset($_GET['act']) && $_GET['act'] === 'lihat' &&
      // isset($_GET['id']) &&
      isset($_GET['tahun']) &&
      isset($_GET['kode_kelas']) &&
      ($_GET['view'] == 'journalguru' || $_GET['view'] == 'soal' || $_GET['view'] == 'raportuts' || $_GET['view'] == 'raportsas' || $_GET['view'] == 'raport')
    ) {
      // $idjr = $mapel['kodejdwl'];

      echo "
      <li><a class=' " . ($_GET['view'] === 'raportuts' ? 'active' : '') . "' href='index.php?view=raportuts&act=listsiswa&jdwl={$idjr}&kd={$mapel[kode_pelajaran]}&kode_kelas={$mapel[kode_kelas]}&tahun={$_GET['tahun']}'>Nilai STS</a></li>
      <li><a class= '" . ($_GET['view'] === 'raportsas' ? 'active' : '') . "' href='index.php?view=raportsas&act=listsiswa&jdwl={$idjr}&kd={$mapel[kode_pelajaran]}&kode_kelas={$mapel[kode_kelas]}&tahun={$_GET['tahun']}'>Nilai SAS</a></li>
      <li><a href='index.php?view=soal&act=listsoal&jdwl={$idjr}&kd={$mapel[kode_pelajaran]}&kode_kelas={$mapel[kode_kelas]}&tahun={$_GET['tahun']}'><span>Quiz/Ujian Online</span></a></li>

      ";
    }
    echo "</ul>
    </li>";
    // <li><a href='index.php?view=raport&act=listsiswasikap&jdwl={$_GET['id']}&kd={$mapel[kode_pelajaran]}&id={$mapel[kode_kelas]}&tahun={$_GET['tahun']}'>Nilai Raport</a></li>


    // Menu Guru Piket
    $tampilPiket = mysql_query("SELECT * FROM rb_jadwal_guru_piket a JOIN rb_guru b ON a.nip=b.nip WHERE a.nip = '$_SESSION[id]'");
    if (mysql_num_rows($tampilPiket) > 0) {
      $activePiket = ($_GET['view'] == 'absensiguru') ? 'active' : '';
      $activeAbsensi = ($_GET['view'] == 'absensiguru' && $_GET['act'] != 'agenda') ? 'active' : '';
      $activeAgenda = ($_GET['view'] == 'absensiguru' && $_GET['act'] == 'agenda') ? 'active' : '';
      echo "<li class='treeview $activePiket'>
        <a href='#'><i class='fa fa-user'></i> <span>Menu Guru Piket</span><i class='fa fa-angle-left pull-right'></i></a>
        <ul class='treeview-menu'>
          <li class='$activeAbsensi'><a href='index.php?view=absensiguru'><i class='fa fa-circle-o'></i> Absensi Guru</a></li>
          <li class='$activeAgenda'><a href='index.php?view=absensiguru&act=agenda'><i class='fa fa-circle-o'></i> Agenda Piket</a></li>
        </ul>
      </li>";
    }

    // Input Poin Kinerja
    $activePoinKinerja = ($_GET['view'] == 'inputpoinkinerja') ? 'active' : '';
    echo "<li class='$activePoinKinerja'><a href='index.php?view=inputpoinkinerja'><i class='fa fa-star'></i> <span>Input Poin Kinerja</span></a></li>";
    
    // Documentation
    $activeDocumentation = ($_GET['view'] == 'dokumentasiguru') ? 'active' : '';
    echo "<li class='$activeDocumentation'><a href='index.php?view=dokumentasiguru'><i class='fa fa-book'></i> <span>Documentation</span></a></li>";
    ?>
  </ul>
</section>

<script>
  // Simpan session ke localStorage
  localStorage.setItem("bk_status", "<?php echo $_SESSION['bk']; ?>");
  localStorage.setItem("bk_nip", "<?php echo $_SESSION['id']; ?>");
</script>