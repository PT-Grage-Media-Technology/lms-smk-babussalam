<?php
if ($_GET['act'] == '') {
  // Query rb_kelas dan rb_mata_pelajaran hanya dijalankan jika parameter id/kd ada (menghindari query percuma)
  $d = (!empty($_GET['id'])) ? mysql_fetch_array(mysql_query("SELECT nip, kode_kelas FROM rb_kelas WHERE kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'")) : [];
  $m = (!empty($_GET['kd'])) ? mysql_fetch_array(mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran WHERE kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'")) : [];

  // Ambil semua tahun akademik untuk dropdown
  $tahun_query = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  $id_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

  echo "
  <style>
    .rg-filter-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
      margin-bottom: 12px;
    }
    .rg-filter-bar label {
      margin: 0;
      font-weight: 600;
    }
    .rg-filter-bar select,
    .rg-filter-bar input {
      min-width: 200px;
    }
    .rg-mobile-list {
      display: none;
    }
    .rg-desktop-table th {
      text-align: center;
      vertical-align: middle !important;
    }
    .rg-desktop-table th.rg-left {
      text-align: left;
    }
    @media (max-width: 767px) {
      .rg-filter-bar {
        flex-direction: column;
        align-items: stretch;
      }
      .rg-filter-bar select,
      .rg-filter-bar input {
        width: 100% !important;
        min-width: 0;
        margin-left: 0 !important;
      }
      .rg-desktop-wrap {
        display: none !important;
      }
      .rg-mobile-list {
        display: block;
      }
      .rg-card {
        background: #fff;
        border: 1px solid #dce4ec;
        border-radius: 6px;
        padding: 10px 12px;
        margin-bottom: 8px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
      }
      .rg-card-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
        margin-bottom: 8px;
      }
      .rg-card-name {
        font-size: 13.5px;
        font-weight: 600;
        color: #222d32;
        line-height: 1.3;
      }
      .rg-card-nip {
        font-size: 11px;
        color: #777;
        margin-top: 1px;
      }
      .rg-card-no {
        font-size: 11px;
        color: #6b7b86;
        background: #eef3f7;
        border-radius: 10px;
        padding: 2px 7px;
        white-space: nowrap;
      }
      .rg-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
      }
      .rg-stat {
        flex: 1 1 18%;
        min-width: 54px;
        text-align: center;
        background: #f6f8fa;
        border: 1px solid #e6ebf0;
        border-radius: 5px;
        padding: 4px 3px;
      }
      .rg-stat-label {
        font-size: 9.5px;
        color: #666;
        line-height: 1.15;
        display: block;
        margin-bottom: 2px;
      }
      .rg-stat-val {
        font-size: 13.5px;
        font-weight: 700;
        color: #2c3b41;
        line-height: 1.1;
      }
      .rg-stat.rg-c1 .rg-stat-val { color: #d9534f; }
      .rg-stat.rg-c2 .rg-stat-val { color: #e67e22; }
      .rg-stat.rg-c3 .rg-stat-val { color: #00a6d6; }
      .rg-stat.rg-c4 .rg-stat-val { color: #00a65a; }
      .rg-stat.rg-c5 .rg-stat-val { color: #3c8dbc; }
      .rg-stat.rg-zero .rg-stat-val { color: #b5bcc2; font-weight: 500; }
    }
  </style>

  <div class='col-xs-12'>
          <div class='box box-info'>
            <div class='box-header with-border'>
              <h3 class='box-title'>Hasil Refleksi Guru " . ($id_tahun ? "(Tahun Akademik $id_tahun)" : "") . "</h3>
            </div>
            <div class='box-body'>

            <!-- Filter Tahun Akademik & Cari Cepat -->
            <form method='GET' action='' class='rg-filter-bar'>
              <input type='hidden' name='view' value='refleksiguru'>
              <label for='tahun'>Tahun Akademik:</label>
              <select name='tahun' id='tahun' class='form-control input-sm' onchange='this.form.submit()'>
                <option value=''>- Semua Tahun -</option>";

  while ($t = mysql_fetch_array($tahun_query)) {
    $selected = ($id_tahun == $t['id_tahun_akademik']) ? 'selected' : '';
    echo "<option value='$t[id_tahun_akademik]' $selected>$t[nama_tahun]</option>";
  }

  echo "      </select>
              <input type='text' id='rgSearchInput' class='form-control input-sm' placeholder='Cari nama / NIP guru...' autocomplete='off'>
            </form>";

  // Ambil daftar rating sekali saja
  $ratingList = array();
  $rating_query = mysql_query("SELECT id, kesan FROM rb_rating ORDER BY id ASC");
  while ($rating = mysql_fetch_array($rating_query)) {
    $ratingList[] = $rating;
  }

  // =================================================================
  // OPTIMASI: Pre-fetch semua data count dengan 1 query GROUP BY
  // Menghindari N*M query di dalam loop (N=jumlah guru, M=jumlah rating)
  // =================================================================
  $counts = array();
  $where_tahun = "";
  if (!empty($id_tahun)) {
    $id_tahun_clean = mysql_real_escape_string($id_tahun);
    $where_tahun = " AND jp.id_tahun_akademik = '$id_tahun_clean'";
  }

  $query_agg = mysql_query("
    SELECT j.nip, j.id_rating, COUNT(*) as total
    FROM rb_pertanyaan_penilaian_jawab j
    JOIN rb_jadwal_pelajaran jp ON j.kodejdwl = jp.kodejdwl
    WHERE 1=1 $where_tahun
    GROUP BY j.nip, j.id_rating
  ") or die(mysql_error());

  while ($row = mysql_fetch_assoc($query_agg)) {
    $counts[$row['nip']][$row['id_rating']] = $row['total'];
  }

  // Ambil semua guru sekali saja (dipakai untuk tabel desktop & kartu mobile)
  $guruRows = array();
  $tampil = mysql_query("
        SELECT g.nip, g.nama_guru 
        FROM rb_guru g 
        WHERE g.id_jenis_ptk = '2' AND g.id_status_keaktifan = '1'
        GROUP BY g.nip
        ORDER BY g.nama_guru ASC
  ");
  if ($tampil) {
    while ($gr = mysql_fetch_assoc($tampil)) {
      $guruRows[] = $gr;
    }
  }

  // ==================== TABEL DESKTOP / TABLET ====================
  echo "<div class='table-responsive rg-desktop-wrap'>
          <table class='table table-condensed table-bordered table-striped rg-desktop-table' id='rgDesktopTable'>
            <thead>
              <tr>
                <th style='width:40px;'>No</th>
                <th style='width:120px;'>NIP</th>
                <th class='rg-left'>Nama Guru</th>";
  foreach ($ratingList as $rt) {
    echo "<th>" . htmlspecialchars($rt['kesan']) . "</th>";
  }
  echo "      </tr>
            </thead>
            <tbody>";

  $no = 1;
  foreach ($guruRows as $r) {
    $skey = htmlspecialchars(strtolower($r['nama_guru'] . ' ' . $r['nip']), ENT_QUOTES, 'UTF-8');
    echo "<tr class='rg-row' data-search='$skey'>
            <td align='center'>$no</td>
            <td>" . htmlspecialchars($r['nip']) . "</td>
            <td>" . htmlspecialchars($r['nama_guru']) . "</td>";
    $nip = $r['nip'];
    foreach ($ratingList as $rt) {
      $total = isset($counts[$nip][$rt['id']]) ? (int)$counts[$nip][$rt['id']] : 0;
      echo "<td align='center'>" . ($total > 0 ? $total : '-') . "</td>";
    }
    echo "</tr>";
    $no++;
  }
  echo "      </tbody>
          </table>
        </div>";

  // ==================== KARTU MOBILE ====================
  echo "<div class='rg-mobile-list' id='rgMobileList'>";
  $no_m = 1;
  foreach ($guruRows as $r) {
    $skey = htmlspecialchars(strtolower($r['nama_guru'] . ' ' . $r['nip']), ENT_QUOTES, 'UTF-8');
    $nip = $r['nip'];
    echo "<div class='rg-card rg-row' data-search='$skey'>
            <div class='rg-card-head'>
              <div>
                <div class='rg-card-name'>" . htmlspecialchars($r['nama_guru']) . "</div>
                <div class='rg-card-nip'>NIP: " . htmlspecialchars($nip) . "</div>
              </div>
              <span class='rg-card-no'>#$no_m</span>
            </div>
            <div class='rg-stats'>";
    $ci = 1;
    foreach ($ratingList as $rt) {
      $total = isset($counts[$nip][$rt['id']]) ? (int)$counts[$nip][$rt['id']] : 0;
      $c_cls = 'rg-c' . ($ci <= 5 ? $ci : 5) . ($total === 0 ? ' rg-zero' : '');
      echo "<div class='rg-stat $c_cls'>
              <span class='rg-stat-label'>" . htmlspecialchars($rt['kesan']) . "</span>
              <span class='rg-stat-val'>" . ($total > 0 ? $total : '-') . "</span>
            </div>";
      $ci++;
    }
    echo "  </div>
          </div>";
    $no_m++;
  }
  echo "</div>";

  echo "<script>
    (function() {
      var inp = document.getElementById('rgSearchInput');
      if (!inp) return;
      inp.addEventListener('input', function() {
        var q = (inp.value || '').toLowerCase().trim();
        var rows = document.querySelectorAll('.rg-row');
        for (var i = 0; i < rows.length; i++) {
          var key = rows[i].getAttribute('data-search') || '';
          rows[i].style.display = (!q || key.indexOf(q) !== -1) ? '' : 'none';
        }
      });
    })();
  </script>
      </div> <!-- /.box-body -->
    </div> <!-- /.box -->
  </div> <!-- /.col-xs-12 -->";
}
?>
