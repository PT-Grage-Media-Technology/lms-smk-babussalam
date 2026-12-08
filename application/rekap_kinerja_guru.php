<?php
if ($_GET['act'] == '') {
  // Auto-migrate column if it doesn't exist
  @mysql_query("ALTER TABLE rb_guru_poin_kinerja ADD status_approval ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Approved'");

  // Ambil semua tahun akademik untuk dropdown
  $tahun_query = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  
  if (isset($_GET['tahun'])) {
      $id_tahun = $_GET['tahun'];
  } else {
      // Cari tahun akademik yang aktif, atau ambil yang terbaru sebagai default
      $get_latest = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1"));
      if (!$get_latest) {
          $get_latest = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
      }
      $id_tahun = $get_latest ? $get_latest['id_tahun_akademik'] : '';
  }

  echo "<div class='col-md-12'>
          <div class='box box-info'>
            <div class='box-header with-border'>
              <h3 class='box-title'>Rekapitulasi Poin Kinerja Guru " . ($id_tahun ? "(Tahun Akademik $id_tahun)" : "") . "</h3>
            </div>
            <div class='box-body'>

            <!-- Dropdown Filter Tahun Akademik -->
            <form method='GET' action='' class='form-inline'>
              <input type='hidden' name='view' value='rekapkinerjaguru'>
              <div class='form-group'>
                <label for='tahun'>Tahun Akademik :</label>
                <select name='tahun' id='tahun' class='form-control' style='margin-left:10px;' onchange='this.form.submit()'>
                  <option value=''>- Semua Tahun -</option>";

  while ($t = mysql_fetch_array($tahun_query)) {
    $selected = ($id_tahun == $t['id_tahun_akademik']) ? 'selected' : '';
    echo "<option value='$t[id_tahun_akademik]' $selected>$t[nama_tahun]</option>";
  }

  echo "        </select>
              </div>
              <a href='export_rekap_kinerja_guru.php?tahun=$id_tahun' class='btn btn-success btn-sm' style='margin-left: 10px;'><i class='fa fa-file-excel-o'></i> Export Excel</a>
              <a href='index.php?view=rekapkinerjaguru&act=diagram&tahun=$id_tahun' class='btn btn-primary btn-sm' style='margin-left: 5px;'><i class='fa fa-bar-chart'></i> Lihat Diagram Batang</a>
            </form>

            <hr style='margin-top:10px; margin-bottom:20px;'>";

  // ==================== TABEL DATA ====================
  echo "<div class='table-responsive'>
          <table id='example1' class='table table-condensed table-bordered table-striped'>
            <thead>
              <tr>
                <th style='width:30px' rowspan='2'><center>No</center></th>
                <th rowspan='2'><center>NIP</center></th>
                <th rowspan='2'><center>Nama Guru</center></th>
                <th rowspan='2' style='width:80px;'><center>Diagram</center></th>";
                
  if (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) {
      echo "<th rowspan='2'><center>Aksi Pending</center></th>";
  }

  // Ambil daftar kegiatan untuk header kolom
  $kegiatanArray = [];
  $keg_query = mysql_query("SELECT * FROM rb_master_poin_kinerja ORDER BY id_poin ASC");
  while ($k = mysql_fetch_array($keg_query)) {
    echo "<th colspan='3' style='text-align:center; background-color:#f0f0f0;'>" . htmlspecialchars($k['nama_kegiatan']) . "<br><small style='color:#888;'>Poin Default: " . $k['poin'] . "</small></th>";
    $kegiatanArray[] = array('id_poin' => $k['id_poin'], 'poin' => $k['poin'], 'nama' => $k['nama_kegiatan']);
  }

  echo "        <th rowspan='2' style='background-color:#d9534f; color:#fff; text-align:center;'>TOTAL POIN</th>
              </tr>
              <tr>";

  // Sub-header: Volume, Poin, Total per kegiatan
  foreach ($kegiatanArray as $keg) {
    echo "<th style='text-align:center; font-size:11px; background-color:#fafafa;'>Volume</th>";
    echo "<th style='text-align:center; font-size:11px; background-color:#fafafa;'>Poin</th>";
    echo "<th style='text-align:center; font-size:11px; background-color:#fafafa;'>Total</th>";
  }

  echo "  </tr>
            </thead>
            <tbody>";

  // ==================== EAGER LOADING UNTUK OPTIMASI KECEPATAN ====================
  // 1. Load semua data poin kinerja yang Approved sekaligus dalam 1 query
  $filter_tahun_poin = ($id_tahun != '') ? " AND id_tahun_akademik = '$id_tahun' " : "";
  $poin_map = array();
  $q_all_poin = mysql_query("SELECT nip, id_poin, COUNT(*) as volume, SUM(nilai_poin) as total 
                             FROM rb_guru_poin_kinerja 
                             WHERE status_approval = 'Approved' $filter_tahun_poin 
                             GROUP BY nip, id_poin");
  while ($p = mysql_fetch_assoc($q_all_poin)) {
      $poin_map[$p['nip']][$p['id_poin']] = array(
          'volume' => $p['volume'] ? (int)$p['volume'] : 0,
          'total'  => $p['total'] ? (int)$p['total'] : 0
      );
  }

  // 2. Load semua data pending approval sekaligus dalam 1 query (jika user = kurikulum)
  $pending_map = array();
  if (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) {
      $filter_tahun_pending = ($id_tahun != '') ? " AND a.id_tahun_akademik = '$id_tahun' " : "";
      $q_all_pending = mysql_query("SELECT a.id, a.nip, a.nilai_poin, a.created_at, b.nama_kegiatan 
                                     FROM rb_guru_poin_kinerja a 
                                     JOIN rb_master_poin_kinerja b ON a.id_poin = b.id_poin 
                                     WHERE a.status_approval = 'Pending' $filter_tahun_pending 
                                     ORDER BY a.created_at DESC");
      while ($pend = mysql_fetch_assoc($q_all_pending)) {
          $pending_map[$pend['nip']][] = $pend;
      }
  }

  // Ambil nama tahun akademik untuk modal
  $nama_tahun_selected = "Semua Tahun";
  if ($id_tahun != '') {
      $ta_row = mysql_fetch_array(mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$id_tahun'"));
      if ($ta_row) {
          $nama_tahun_selected = $ta_row['nama_tahun'];
      }
  }

  // Ambil semua guru
  $no = 1;
  $tampil = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
  while ($r = mysql_fetch_array($tampil)) {
    $nip = $r['nip'];
    $totalSemua = 0;
    
    echo "<tr>
            <td align='center'>$no</td>
            <td>$r[nip]</td>
            <td><strong>$r[nama_guru]</strong></td>
            <td align='center'>
              <a href='index.php?view=rekapkinerjaguru&act=diagramguru&nip=$r[nip]&tahun=$id_tahun' 
                 class='btn btn-xs btn-primary' 
                 title='Lihat Diagram Batang Kinerja $r[nama_guru]'>
                <i class='fa fa-bar-chart'></i> Diagram
              </a>
            </td>";
            
    if (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) {
        echo "<td>";
        if (isset($pending_map[$nip]) && count($pending_map[$nip]) > 0) {
            echo "<form method='POST' action='index.php?view=rekapkinerjaguru&act=approve_reject' style='margin:0;'>
                    <select name='id_pending' class='form-control input-sm' style='width:200px; display:inline-block;' required>
                        <option value=''>- Pilih Pending -</option>";
            foreach ($pending_map[$nip] as $p) {
                echo "<option value='$p[id]'>" . date('d/m/Y', strtotime($p['created_at'])) . " - " . htmlspecialchars($p['nama_kegiatan']) . " ($p[nilai_poin] poin)</option>";
            }
            echo "  </select>
                    <button type='submit' name='action' value='approve' class='btn btn-success btn-sm' title='Setujui'><i class='fa fa-check'></i></button>
                    <button type='submit' name='action' value='reject' class='btn btn-danger btn-sm' title='Tolak'><i class='fa fa-times'></i></button>
                  </form>";
        } else {
            echo "<center><span class='text-muted'>Tidak ada</span></center>";
        }
        echo "</td>";
    }

    foreach ($kegiatanArray as $keg) {
      $id_poin = $keg['id_poin'];
      $poin_default = $keg['poin'];
      
      $volume    = isset($poin_map[$nip][$id_poin]) ? $poin_map[$nip][$id_poin]['volume'] : 0;
      $totalPoin = isset($poin_map[$nip][$id_poin]) ? $poin_map[$nip][$id_poin]['total'] : 0;
      
      echo "<td align='center'>$volume</td>";
      echo "<td align='center'>$poin_default</td>";
      echo "<td align='center' style='font-weight:bold;'>$totalPoin</td>";
      $totalSemua += $totalPoin;
    }

    echo "  <td align='center' style='font-weight:bold; color:#fff; background-color:#d9534f; font-size:16px;'>$totalSemua</td>
          </tr>";
    $no++;
  }

  echo "    </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>";
} elseif ($_GET['act'] == 'diagramguru') {
  // ==================== HALAMAN BARU: DIAGRAM BATANG PER GURU ====================
  $nip = isset($_GET['nip']) ? mysql_real_escape_string($_GET['nip']) : '';
  $id_tahun = isset($_GET['tahun']) ? mysql_real_escape_string($_GET['tahun']) : '';

  // Ambil info guru
  $guru_row = mysql_fetch_array(mysql_query("SELECT * FROM rb_guru WHERE nip='$nip'"));
  $nama_guru = $guru_row ? $guru_row['nama_guru'] : 'Guru Tidak Ditemukan';

  // Ambil nama tahun akademik
  $nama_tahun_selected = "Semua Tahun";
  if ($id_tahun != '') {
      $ta_row = mysql_fetch_array(mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$id_tahun'"));
      if ($ta_row) {
          $nama_tahun_selected = $ta_row['nama_tahun'];
      }
  }

  // Ambil master kegiatan
  $kegiatanList = [];
  $keg_query = mysql_query("SELECT * FROM rb_master_poin_kinerja ORDER BY id_poin ASC");
  while ($k = mysql_fetch_array($keg_query)) {
      $kegiatanList[] = array(
          'id_poin' => $k['id_poin'],
          'nama'    => $k['nama_kegiatan'],
          'poin'    => $k['poin']
      );
  }

  // Ambil data poin kinerja guru ini
  $filter_tahun_poin = ($id_tahun != '') ? " AND id_tahun_akademik = '$id_tahun' " : "";
  $poin_guru_map = array();
  $q_poin_guru = mysql_query("SELECT id_poin, COUNT(*) as volume, SUM(nilai_poin) as total 
                              FROM rb_guru_poin_kinerja 
                              WHERE nip='$nip' AND status_approval = 'Approved' $filter_tahun_poin 
                              GROUP BY id_poin");
  while ($pg = mysql_fetch_assoc($q_poin_guru)) {
      $poin_guru_map[$pg['id_poin']] = array(
          'volume' => (int)$pg['volume'],
          'total'  => (int)$pg['total']
      );
  }

  // Siapkan data array untuk diagram
  $categories_guru = [];
  $series_guru = [];
  $total_poin_guru = 0;
  $total_kegiatan_count = 0;
  $table_rows = [];

  foreach ($kegiatanList as $keg) {
      $id_p = $keg['id_poin'];
      $vol = isset($poin_guru_map[$id_p]) ? $poin_guru_map[$id_p]['volume'] : 0;
      $tot = isset($poin_guru_map[$id_p]) ? $poin_guru_map[$id_p]['total'] : 0;
      $total_poin_guru += $tot;
      $total_kegiatan_count += $vol;

      $categories_guru[] = $keg['nama'];

      $barColor = '#3c8dbc';
      if ($tot < 0) $barColor = '#dd4b39';
      elseif ($tot === 0) $barColor = '#d2d6de';
      elseif ($tot > 100) $barColor = '#00a65a';

      $series_guru[] = [
          'name' => $keg['nama'],
          'y' => $tot,
          'color' => $barColor
      ];

      $table_rows[] = [
          'nama'    => $keg['nama'],
          'volume'  => $vol,
          'default' => $keg['poin'],
          'total'   => $tot
      ];
  }

  $json_categories_guru = json_encode($categories_guru);
  $json_series_guru = json_encode($series_guru);
?>

<div class='col-md-12'>
  <!-- HEADER & TOOLBAR -->
  <div class='box box-primary'>
    <div class='box-header with-border'>
      <h3 class='box-title'><i class='fa fa-bar-chart text-primary'></i> Diagram Kinerja Guru: <strong><?= htmlspecialchars($nama_guru) ?></strong> (NIP: <?= htmlspecialchars($nip) ?>)</h3>
      <div class='box-tools pull-right'>
        <button type='button' id='btnTriggerPrintGuru' class='btn btn-info btn-sm' style='margin-right: 3px;'><i class='fa fa-print'></i> Print Diagram</button>
        <a href='index.php?view=rekapkinerjaguru&tahun=<?= $id_tahun ?>' class='btn btn-default btn-sm'><i class='fa fa-table'></i> Kembali ke Tabel Rekap</a>
        <a href='index.php?view=rekapkinerjaguru&act=diagram&tahun=<?= $id_tahun ?>' class='btn btn-primary btn-sm'><i class='fa fa-area-chart'></i> Diagram Semua Guru</a>
      </div>
    </div>
  </div>

  <!-- WIDGET INFO GURU -->
  <div class='row'>
    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-aqua'>
        <span class='info-box-icon'><i class='fa fa-user'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Nama Guru</span>
          <span class='info-box-number' style='font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;' title='<?= htmlspecialchars($nama_guru) ?>'><?= htmlspecialchars($nama_guru) ?></span>
          <span class='progress-description'>NIP: <?= htmlspecialchars($nip) ?></span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-green'>
        <span class='info-box-icon'><i class='fa fa-calendar'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Tahun Akademik</span>
          <span class='info-box-number' style='font-size: 15px;'><?= htmlspecialchars($nama_tahun_selected) ?></span>
          <span class='progress-description'>Semester Berjalan</span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-yellow'>
        <span class='info-box-icon'><i class='fa fa-check-circle'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Frekuensi Kegiatan</span>
          <span class='info-box-number'><?= $total_kegiatan_count ?> <small style='color:#fff;'>Kali</small></span>
          <span class='progress-description'>Total volume kegiatan</span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-red'>
        <span class='info-box-icon'><i class='fa fa-star'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Total Akumulasi Poin</span>
          <span class='info-box-number' style='font-size: 22px;'><?= $total_poin_guru ?></span>
          <span class='progress-description'>Semua kegiatan disetujui</span>
        </div>
      </div>
    </div>
  </div>

  <!-- BOX DIAGRAM BATANG -->
  <div class='box box-info' style='box-shadow: 0 2px 5px rgba(0,0,0,0.08);'>
    <div class='box-header with-border'>
      <h3 class='box-title'><i class='fa fa-bar-chart text-info'></i> Grafik Batang Distribusi Poin Kinerja</h3>
    </div>
    <div class='box-body' style='background-color: #ffffff; padding: 20px;'>
      <div id='containerChartGuru' style='min-width: 100%; height: 550px; margin: 0 auto; background-color: #ffffff;'></div>
    </div>
  </div>

  <!-- TABEL RINCIAN KEGIATAN GURU -->
  <div class='box box-success'>
    <div class='box-header with-border'>
      <h3 class='box-title'><i class='fa fa-list text-green'></i> Rincian Poin per Kegiatan - <?= htmlspecialchars($nama_guru) ?></h3>
    </div>
    <div class='box-body table-responsive'>
      <table class='table table-bordered table-striped table-hover'>
        <thead>
          <tr style='background-color: #f9f9f9;'>
            <th style='width: 40px; text-align: center;'>No</th>
            <th>Nama Kegiatan</th>
            <th style='width: 160px; text-align: center;'>Volume (Frekuensi)</th>
            <th style='width: 140px; text-align: center;'>Poin Default</th>
            <th style='width: 160px; text-align: center; background-color: #d9534f; color: #fff;'>Total Poin</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $no_keg = 1;
          foreach ($table_rows as $tr): 
          ?>
          <tr>
            <td align='center'><?= $no_keg ?></td>
            <td><strong><?= htmlspecialchars($tr['nama']) ?></strong></td>
            <td align='center'><?= $tr['volume'] ?> kali</td>
            <td align='center'><?= $tr['default'] ?></td>
            <td align='center' style='font-weight:bold; font-size:15px; color:<?= ($tr['total'] < 0 ? '#dd4b39' : ($tr['total'] > 0 ? '#00a65a' : '#888')) ?>;'><?= $tr['total'] ?></td>
          </tr>
          <?php 
          $no_keg++;
          endforeach; 
          ?>
        </tbody>
        <tfoot>
          <tr style='background-color: #f0f0f0; font-weight: bold;'>
            <td colspan='2' align='right'>TOTAL AKUMULASI POIN:</td>
            <td align='center'><?= $total_kegiatan_count ?> kali</td>
            <td align='center'>-</td>
            <td align='center' style='font-size: 16px; background-color: #d9534f; color: #fff;'><?= $total_poin_guru ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<!-- HIGHCHARTS SCRIPT UNTUK DIAGRAM GURU -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  var categoriesGuru = <?= $json_categories_guru ?>;
  var seriesDataGuru = <?= $json_series_guru ?>;

  var chartGuru = Highcharts.chart('containerChartGuru', {
    chart: {
      type: 'column',
      backgroundColor: '#ffffff',
      style: { fontFamily: "'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif" }
    },
    title: {
      text: 'Distribusi Poin Kegiatan: <?= addslashes($nama_guru) ?>',
      style: { fontWeight: 'bold', fontSize: '18px', color: '#333333' }
    },
    subtitle: {
      text: 'Total Akumulasi: <?= $total_poin_guru ?> Poin (Tahun Akademik: <?= htmlspecialchars($nama_tahun_selected) ?>)',
      style: { color: '#666666', fontWeight: 'bold' }
    },
    xAxis: {
      categories: categoriesGuru,
      crosshair: true,
      labels: {
        rotation: -45,
        style: { fontSize: '11px', color: '#333333' }
      },
      lineColor: '#ccd6eb',
      tickColor: '#ccd6eb'
    },
    yAxis: {
      gridLineColor: '#f0f0f0',
      title: {
        text: 'Perolehan Poin',
        style: { color: '#333333', fontWeight: 'bold' }
      },
      labels: {
        style: { color: '#333333' }
      }
    },
    legend: {
      enabled: false
    },
    tooltip: {
      backgroundColor: 'rgba(255, 255, 255, 0.95)',
      borderColor: '#3c8dbc',
      style: { color: '#333333' },
      headerFormat: '<span style="font-size:12px"><b>{point.key}</b></span><br>',
      pointFormat: 'Perolehan: <b>{point.y}</b> poin<br/>'
    },
    plotOptions: {
      column: {
        borderRadius: 4,
        pointPadding: 0.1,
        groupPadding: 0.1,
        dataLabels: {
          enabled: true,
          style: { fontWeight: 'bold', fontSize: '11px', color: '#333333', textOutline: '1px contrast' }
        }
      }
    },
    series: [{
      name: 'Poin',
      data: seriesDataGuru
    }],
    exporting: {
      enabled: false
    },
    credits: { enabled: false }
  });

  // Tombol Print di Header memicu print diagram
  $('#btnTriggerPrintGuru').on('click', function() {
    if (chartGuru) {
      chartGuru.print();
    }
  });
});
</script>
<?php
} elseif ($_GET['act'] == 'diagram') {
  // Ambil semua tahun akademik untuk dropdown
  $tahun_query = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  
  if (isset($_GET['tahun'])) {
      $id_tahun = $_GET['tahun'];
  } else {
      $get_latest = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1"));
      if (!$get_latest) {
          $get_latest = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
      }
      $id_tahun = $get_latest ? $get_latest['id_tahun_akademik'] : '';
  }

  // Nama tahun akademik terpilih
  $nama_tahun_selected = "Semua Tahun";
  if ($id_tahun != '') {
      $ta_row = mysql_fetch_array(mysql_query("SELECT nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik='$id_tahun'"));
      if ($ta_row) {
          $nama_tahun_selected = $ta_row['nama_tahun'];
      }
  }

  // 1. Ambil semua kegiatan master
  $kegiatanList = [];
  $keg_query = mysql_query("SELECT * FROM rb_master_poin_kinerja ORDER BY id_poin ASC");
  while ($k = mysql_fetch_array($keg_query)) {
      $kegiatanList[] = array(
          'id_poin' => $k['id_poin'],
          'nama'    => $k['nama_kegiatan'],
          'poin'    => $k['poin']
      );
  }

  // 2. Load agregasi poin kinerja Approved
  $filter_tahun_poin = ($id_tahun != '') ? " AND id_tahun_akademik = '$id_tahun' " : "";
  $poin_map = array();
  $q_all_poin = mysql_query("SELECT nip, id_poin, COUNT(*) as volume, SUM(nilai_poin) as total 
                             FROM rb_guru_poin_kinerja 
                             WHERE status_approval = 'Approved' $filter_tahun_poin 
                             GROUP BY nip, id_poin");
  while ($p = mysql_fetch_assoc($q_all_poin)) {
      $poin_map[$p['nip']][$p['id_poin']] = array(
          'volume' => $p['volume'] ? (int)$p['volume'] : 0,
          'total'  => $p['total'] ? (int)$p['total'] : 0
      );
  }

  // 3. Ambil semua guru aktif dan hitung total poin
  $list_guru = [];
  $tampil = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' GROUP BY nip ORDER BY nama_guru ASC");
  while ($r = mysql_fetch_array($tampil)) {
      $nip = $r['nip'];
      $totalGuru = 0;
      $breakdown = [];
      
      foreach ($kegiatanList as $keg) {
          $id_p = $keg['id_poin'];
          $t_poin = isset($poin_map[$nip][$id_p]) ? $poin_map[$nip][$id_p]['total'] : 0;
          $breakdown[$id_p] = $t_poin;
          $totalGuru += $t_poin;
      }
      
      $list_guru[] = array(
          'nip'        => $nip,
          'nama'       => $r['nama_guru'],
          'total_poin' => $totalGuru,
          'breakdown'  => $breakdown
      );
  }

  // Urutkan guru berdasarkan total poin dari tertinggi ke terendah
  usort($list_guru, function($a, $b) {
      return $b['total_poin'] - $a['total_poin'];
  });

  // Hitung data statistik
  $total_guru_count = count($list_guru);
  $total_akumulasi = 0;
  $max_poin_guru = !empty($list_guru) ? $list_guru[0] : null;
  $all_totals = [];

  foreach ($list_guru as $g) {
      $total_akumulasi += $g['total_poin'];
      $all_totals[] = $g['total_poin'];
  }
  $avg_poin = $total_guru_count > 0 ? round($total_akumulasi / $total_guru_count, 1) : 0;

  // Persiapkan data JSON untuk Highcharts
  $categories_chart = [];
  $series_ranking = [];
  $series_breakdown = [];

  // Inisialisasi series breakdown per kategori
  foreach ($kegiatanList as $keg) {
      $series_breakdown[$keg['id_poin']] = [
          'name' => $keg['nama'],
          'data' => []
      ];
  }

  foreach ($list_guru as $idx => $g) {
      $categories_chart[] = $g['nama'];
      
      // Berikan warna khusus untuk ranking teratas
      $color = '#3c8dbc';
      if ($idx === 0) $color = '#f39c12';      // Emas / Top 1
      elseif ($idx === 1) $color = '#00c0ef';  // Perak / Top 2
      elseif ($idx === 2) $color = '#00a65a';  // Perunggu / Top 3
      elseif ($g['total_poin'] < 0) $color = '#dd4b39'; // Negatif / Merah

      $series_ranking[] = [
          'name' => $g['nama'],
          'y' => $g['total_poin'],
          'color' => $color
      ];

      // Masukkan ke series breakdown
      foreach ($kegiatanList as $keg) {
          $id_p = $keg['id_poin'];
          $series_breakdown[$id_p]['data'][] = isset($g['breakdown'][$id_p]) ? $g['breakdown'][$id_p] : 0;
      }
  }

  $json_categories = json_encode($categories_chart);
  $json_series_ranking = json_encode($series_ranking);
  $json_series_breakdown = json_encode(array_values($series_breakdown));
?>

<div class='col-md-12'>
  <!-- FILTER BAR & HEADER -->
  <div class='box box-primary'>
    <div class='box-header with-border'>
      <h3 class='box-title'><i class='fa fa-bar-chart text-primary'></i> Diagram Batang Kinerja Guru - <?= htmlspecialchars($nama_tahun_selected) ?></h3>
      <div class='box-tools pull-right'>
        <button type='button' id='btnTriggerPrintDiagram' class='btn btn-info btn-sm' style='margin-right: 3px;'><i class='fa fa-print'></i> Print</button>
        <a href='index.php?view=rekapkinerjaguru&tahun=<?= $id_tahun ?>' class='btn btn-default btn-sm'><i class='fa fa-table'></i> Kembali ke Tabel Rekap</a>
        <a href='export_rekap_kinerja_guru.php?tahun=<?= $id_tahun ?>' class='btn btn-success btn-sm'><i class='fa fa-file-excel-o'></i> Export Excel</a>
      </div>
    </div>
    <div class='box-body'>
      <form method='GET' action='' class='form-inline'>
        <input type='hidden' name='view' value='rekapkinerjaguru'>
        <input type='hidden' name='act' value='diagram'>
        <div class='form-group'>
          <label for='tahun'>Pilih Tahun Akademik :</label>
          <select name='tahun' id='tahun' class='form-control' style='margin-left:10px;' onchange='this.form.submit()'>
            <option value=''>- Semua Tahun -</option>
            <?php
            while ($t = mysql_fetch_array($tahun_query)) {
              $selected = ($id_tahun == $t['id_tahun_akademik']) ? 'selected' : '';
              echo "<option value='$t[id_tahun_akademik]' $selected>$t[nama_tahun]</option>";
            }
            ?>
          </select>
        </div>
      </form>
    </div>
  </div>

  <!-- WIDGET STATISTIK RINGKAS -->
  <div class='row'>
    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-aqua'>
        <span class='info-box-icon'><i class='fa fa-users'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Total Guru Dinilai</span>
          <span class='info-box-number'><?= $total_guru_count ?> <small style='color:#fff;'>Guru</small></span>
          <div class='progress'><div class='progress-bar' style='width: 100%'></div></div>
          <span class='progress-description'>Aktif di semester ini</span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-green'>
        <span class='info-box-icon'><i class='fa fa-line-chart'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Rata-rata Poin</span>
          <span class='info-box-number'><?= $avg_poin ?></span>
          <div class='progress'><div class='progress-bar' style='width: 100%'></div></div>
          <span class='progress-description'>Rata-rata poin keseluruhan</span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-yellow'>
        <span class='info-box-icon'><i class='fa fa-trophy'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Poin Tertinggi (Top 1)</span>
          <span class='info-box-number'><?= $max_poin_guru ? $max_poin_guru['total_poin'] : 0 ?></span>
          <div class='progress'><div class='progress-bar' style='width: 100%'></div></div>
          <span class='progress-description' title='<?= $max_poin_guru ? htmlspecialchars($max_poin_guru['nama']) : '' ?>'>
            <?= $max_poin_guru ? htmlspecialchars(substr($max_poin_guru['nama'], 0, 20)) . '...' : '-' ?>
          </span>
        </div>
      </div>
    </div>

    <div class='col-md-3 col-sm-6 col-xs-12'>
      <div class='info-box bg-red'>
        <span class='info-box-icon'><i class='fa fa-star'></i></span>
        <div class='info-box-content'>
          <span class='info-box-text'>Total Akumulasi Poin</span>
          <span class='info-box-number'><?= number_format($total_akumulasi, 0, ',', '.') ?></span>
          <div class='progress'><div class='progress-bar' style='width: 100%'></div></div>
          <span class='progress-description'>Semua kegiatan disetujui</span>
        </div>
      </div>
    </div>
  </div>

  <!-- DIAGRAM BATANG TABS -->
  <div class='nav-tabs-custom'>
    <ul class='nav nav-tabs pull-right'>
      <li><a href='#tab_breakdown' data-toggle='tab'><i class='fa fa-cubes'></i> Rincian Kategori Kegiatan</a></li>
      <li class='active'><a href='#tab_ranking' data-toggle='tab'><i class='fa fa-bar-chart'></i> Ranking Total Poin Guru</a></li>
      <li class='pull-left header'><i class='fa fa-area-chart text-blue'></i> Visualisasi Data Kinerja</li>
    </ul>
    <div class='tab-content' style='background-color: #ffffff;'>
      <!-- TAB 1: DIAGRAM RANKING TOTAL POIN -->
      <div class='tab-pane active' id='tab_ranking'>
        <div id='containerRanking' style='min-width: 100%; height: 680px; margin: 0 auto; background-color: #ffffff;'></div>
      </div>

      <!-- TAB 2: DIAGRAM STACKED BREAKDOWN KEGIATAN -->
      <div class='tab-pane' id='tab_breakdown'>
        <div id='containerBreakdown' style='min-width: 100%; height: 680px; margin: 0 auto; background-color: #ffffff;'></div>
      </div>
    </div>
  </div>

  <!-- TABEL PERINGKAT KINERJA SELURUH GURU (DENGAN PAGINATION PER 10 DATA) -->
  <div class='box box-success'>
    <div class='box-header with-border'>
      <h3 class='box-title'><i class='fa fa-trophy text-yellow'></i> Tabel Peringkat Kinerja Seluruh Guru</h3>
    </div>
    <div class='box-body table-responsive'>
      <table id='tabelRankingGuru' class='table table-bordered table-striped table-hover'>
        <thead>
          <tr style='background-color:#f9f9f9;'>
            <th style='width: 60px; text-align: center;'>Peringkat</th>
            <th style='width: 140px; text-align: center;'>NIP</th>
            <th>Nama Guru</th>
            <?php foreach ($kegiatanList as $keg): ?>
              <th style='text-align: center;'><?= htmlspecialchars($keg['nama']) ?></th>
            <?php endforeach; ?>
            <th style='text-align: center; background-color: #d9534f; color: #fff; width: 110px;'>Total Poin</th>
          </tr>
        </thead>
        <tbody>
          <?php
          foreach ($list_guru as $rank => $g):
            $medali = ($rank + 1);
            if ($rank === 0) $medali = "<span class='badge bg-yellow' style='font-size:13px;'>🥇 1</span>";
            elseif ($rank === 1) $medali = "<span class='badge bg-gray' style='font-size:13px; color:#333;'>🥈 2</span>";
            elseif ($rank === 2) $medali = "<span class='badge bg-red' style='font-size:13px;'>🥉 3</span>";
            else $medali = "<span class='badge bg-blue' style='font-size:12px;'>" . ($rank + 1) . "</span>";
          ?>
          <tr>
            <td align='center'><?= $medali ?></td>
            <td align='center'><code><?= $g['nip'] ?></code></td>
            <td><strong><?= htmlspecialchars($g['nama']) ?></strong></td>
            <?php foreach ($kegiatanList as $keg): ?>
              <td align='center'><?= isset($g['breakdown'][$keg['id_poin']]) ? $g['breakdown'][$keg['id_poin']] : 0 ?></td>
            <?php endforeach; ?>
            <td align='center' style='font-weight:bold; font-size:15px; color:#d9534f;'><?= $g['total_poin'] ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- HIGHCHARTS SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  var categoriesData = <?= $json_categories ?>;
  var seriesRankingData = <?= $json_series_ranking ?>;
  var seriesBreakdownData = <?= $json_series_breakdown ?>;

  // 1. Inisialisasi Diagram Ranking
  var rankingChart = Highcharts.chart('containerRanking', {
    chart: {
      type: 'column',
      backgroundColor: '#ffffff',
      style: { fontFamily: "'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif" }
    },
    title: {
      text: 'Peringkat Total Poin Kinerja Guru',
      style: { fontWeight: 'bold', fontSize: '18px', color: '#333333' }
    },
    subtitle: {
      text: 'Tahun Akademik: <?= htmlspecialchars($nama_tahun_selected) ?>',
      style: { color: '#666666' }
    },
    xAxis: {
      categories: categoriesData,
      crosshair: true,
      labels: {
        rotation: -45,
        style: { fontSize: '11px', color: '#333333' }
      },
      lineColor: '#ccd6eb',
      tickColor: '#ccd6eb'
    },
    yAxis: {
      minPadding: 0.1,
      gridLineColor: '#f0f0f0',
      title: {
        text: 'Total Poin Kinerja',
        style: { color: '#333333', fontWeight: 'bold' }
      },
      labels: {
        style: { color: '#333333' }
      },
      plotLines: [{
        value: <?= $avg_poin ?>,
        color: '#f39c12',
        dashStyle: 'shortdash',
        width: 2,
        zIndex: 5,
        label: {
          text: 'Rata-rata: <?= $avg_poin ?> Poin',
          align: 'right',
          style: { color: '#d35400', fontWeight: 'bold', backgroundColor: 'rgba(255,255,255,0.8)' }
        }
      }]
    },
    legend: {
      enabled: false
    },
    tooltip: {
      backgroundColor: 'rgba(255, 255, 255, 0.95)',
      borderColor: '#3c8dbc',
      style: { color: '#333333' },
      headerFormat: '<span style="font-size:12px"><b>{point.key}</b></span><br>',
      pointFormat: '<span style="color:{point.color}">\u25CF</span> Total Poin: <b>{point.y}</b> poin<br/>'
    },
    plotOptions: {
      column: {
        borderRadius: 4,
        pointPadding: 0.1,
        groupPadding: 0.1,
        dataLabels: {
          enabled: true,
          style: { fontWeight: 'bold', fontSize: '10px', color: '#333333', textOutline: '1px contrast' }
        }
      }
    },
    series: [{
      name: 'Total Poin',
      data: seriesRankingData
    }],
    exporting: {
      enabled: false
    },
    credits: { enabled: false }
  });

  // 2. Inisialisasi Diagram Breakdown Kegiatan
  var breakdownChart = Highcharts.chart('containerBreakdown', {
    chart: {
      type: 'column',
      backgroundColor: '#ffffff',
      style: { fontFamily: "'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif" }
    },
    title: {
      text: 'Komposisi Poin per Kategori Kegiatan Guru',
      style: { fontWeight: 'bold', fontSize: '18px', color: '#333333' }
    },
    subtitle: {
      text: 'Tahun Akademik: <?= htmlspecialchars($nama_tahun_selected) ?>',
      style: { color: '#666666' }
    },
    xAxis: {
      categories: categoriesData,
      labels: {
        rotation: -45,
        style: { fontSize: '11px', color: '#333333' }
      },
      lineColor: '#ccd6eb',
      tickColor: '#ccd6eb'
    },
    yAxis: {
      min: 0,
      gridLineColor: '#f0f0f0',
      title: {
        text: 'Akumulasi Poin',
        style: { color: '#333333', fontWeight: 'bold' }
      },
      labels: {
        style: { color: '#333333' }
      },
      stackLabels: {
        enabled: true,
        style: {
          fontWeight: 'bold',
          color: '#333333',
          textOutline: '1px contrast'
        }
      }
    },
    legend: {
      align: 'center',
      verticalAlign: 'top',
      y: 35,
      floating: false,
      backgroundColor: '#ffffff',
      borderColor: '#e0e0e0',
      borderWidth: 1,
      shadow: false,
      itemStyle: { color: '#333333', fontSize: '11px' }
    },
    tooltip: {
      backgroundColor: 'rgba(255, 255, 255, 0.95)',
      borderColor: '#3c8dbc',
      style: { color: '#333333' },
      headerFormat: '<b>{point.x}</b><br/>',
      pointFormat: '{series.name}: <b>{point.y} poin</b><br/>Total: <b>{point.stackTotal} poin</b>'
    },
    plotOptions: {
      column: {
        stacking: 'normal',
        dataLabels: {
          enabled: false
        }
      }
    },
    series: seriesBreakdownData,
    exporting: {
      enabled: false
    },
    credits: { enabled: false }
  });

  // 3. Inisialisasi DataTable untuk Tabel Ranking Guru (Pagination per 10 data)
  if (typeof $.fn.DataTable !== 'undefined' && $('#tabelRankingGuru').length) {
    $('#tabelRankingGuru').DataTable({
      "paging": true,
      "pageLength": 10,
      "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "language": {
        "search": "Cari Guru / NIP:",
        "lengthMenu": "Tampilkan _MENU_ data per halaman",
        "zeroRecords": "Tidak ada data guru yang cocok",
        "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ guru",
        "infoEmpty": "Menampilkan 0 sampai 0 dari 0 guru",
        "infoFiltered": "(difilter dari total _MAX_ guru)",
        "paginate": {
          "first": "Pertama",
          "last": "Terakhir",
          "next": "Selanjutnya",
          "previous": "Sebelumnya"
        }
      }
    });
  }

  // Reflow charts saat tab berganti
  $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
    rankingChart.reflow();
    breakdownChart.reflow();
  });

  // Tombol Print di Header memicu print diagram aktif
  $('#btnTriggerPrintDiagram').on('click', function() {
    if ($('#tab_breakdown').hasClass('active') && typeof breakdownChart !== 'undefined') {
      breakdownChart.print();
    } else if (typeof rankingChart !== 'undefined') {
      rankingChart.print();
    }
  });
});
</script>
<?php
} elseif ($_GET['act'] == 'approve_reject') {
    if (!isset($_SESSION['is_kurikulum']) || $_SESSION['is_kurikulum'] != true) {
        echo "<script>alert('Hanya akun Kurikulum yang memiliki akses ini!'); document.location='index.php?view=rekapkinerjaguru';</script>";
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] == 'approve') {
        $id_pending = $_POST['id_pending'];
        $get_pending = mysql_fetch_array(mysql_query("SELECT nip, id_tahun_akademik, id_poin, status_approval FROM rb_guru_poin_kinerja WHERE id='$id_pending'"));
        
        if ($get_pending && $get_pending['status_approval'] == 'Pending') {
            $update = mysql_query("UPDATE rb_guru_poin_kinerja SET status_approval='Approved' WHERE id='$id_pending'");
            
            if ($update) {
                // Cek apakah poin ini manual
                $cek_manual = mysql_fetch_array(mysql_query("SELECT tipe_input FROM rb_master_poin_kinerja WHERE id_poin='$get_pending[id_poin]'"));
                if ($cek_manual && $cek_manual['tipe_input'] == 'Manual') {
                    // Beri poin "ter rajin" otomatis
                    $poin_rajin = mysql_fetch_array(mysql_query("SELECT id_poin, poin FROM rb_master_poin_kinerja WHERE nama_kegiatan LIKE '%rajin%' LIMIT 1"));
                    
                    if ($poin_rajin) {
                        $id_poin_rajin = $poin_rajin['id_poin'];
                        $nilai_rajin = $poin_rajin['poin'];
                        $nip_guru = $get_pending['nip'];
                        $id_ta = $get_pending['id_tahun_akademik'];
                        $tgl_sekarang = date('Y-m-d H:i:s');
                        
                        mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, status_approval, created_at) VALUES ('$nip_guru', '$id_poin_rajin', '$nilai_rajin', '$id_ta', 'Approved', '$tgl_sekarang')");
                    }
                }
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'reject') {
        mysql_query("UPDATE rb_guru_poin_kinerja SET status_approval='Rejected' WHERE id='$_POST[id_pending]'");
    }
    echo "<script>document.location='index.php?view=rekapkinerjaguru';</script>";
}
?>
