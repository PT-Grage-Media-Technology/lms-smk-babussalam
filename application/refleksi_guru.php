<?php
if ($_GET['act'] == '') {
  // Query rb_kelas dan rb_mata_pelajaran hanya dijalankan jika parameter id/kd ada (menghindari query percuma)
  $d = (!empty($_GET['id'])) ? mysql_fetch_array(mysql_query("SELECT nip, kode_kelas FROM rb_kelas WHERE kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'")) : [];
  $m = (!empty($_GET['kd'])) ? mysql_fetch_array(mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran WHERE kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'")) : [];

  // Ambil semua tahun akademik untuk dropdown
  $tahun_query = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
  $id_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

  echo "<div class='col-md-12'>
          <div class='box box-info'>
            <div class='box-header with-border'>
              <h3 class='box-title'>Hasil Refleksi Guru " . ($id_tahun ? "(Tahun Akademik $id_tahun)" : "") . "</h3>
            </div>
            <div class='box-body'>

            <!-- Dropdown Filter Tahun Akademik -->
            <form method='GET' action='' class='form-inline'>
              <input type='hidden' name='view' value='refleksiguru'>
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
            </form>

            <hr style='margin-top:10px; margin-bottom:20px;'>";

  // ==================== TABEL DATA REFLEKSI ====================
  echo "<div class='col-md-12'>
          <table class='table table-condensed table-bordered table-striped'>
            <thead>
              <tr>
                <th>No</th>
                <th>NIP</th>
                <th>Nama Guru</th>";

  // Ambil daftar rating
  $ratingArray = [];
  $rating_query = mysql_query("SELECT id, kesan FROM rb_rating ORDER BY id ASC");
  while ($rating = mysql_fetch_array($rating_query)) {
    echo "<th>" . htmlspecialchars($rating['kesan']) . "</th>";
    $ratingArray[] = $rating['id'];
  }

  echo "      </tr>
            </thead>
            <tbody>";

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

  // Ambil semua guru
  $no = 1;
  $tampil = mysql_query("
        SELECT g.nip, g.nama_guru 
        FROM rb_guru g 
        WHERE g.id_jenis_ptk = '2' AND g.id_status_keaktifan = '1'
        GROUP BY g.nip
        ORDER BY g.nama_guru ASC
  ");

  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr>
            <td>$no</td>
            <td>$r[nip]</td>
            <td>$r[nama_guru]</td>";

    $nip = $r['nip'];
    foreach ($ratingArray as $ratingID) {
      // Ambil dari array (O(1)) bukan dari query database
      $total = isset($counts[$nip][$ratingID]) ? $counts[$nip][$ratingID] : 0;
      echo "<td align='center'>" . ($total > 0 ? $total : '-') . "</td>";
    }

    echo "</tr>";
    $no++;
  }

  echo "      </tbody>
          </table>
        </div> <!-- /.col-md-12 -->
      </div> <!-- /.box-body -->
    </div> <!-- /.box -->
  </div> <!-- /.col-md-12 -->";
}
?>
