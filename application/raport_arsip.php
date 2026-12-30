<?php if ($_GET['act'] == '') {
  $k = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='$_GET[id]'"));
  $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik where id_tahun_akademik='$_GET[tahun]'"));
  // if($k['nip'] != $_SESSION['id'] && $_SESSION['level'] == 'guru' && $_SESSION['is_penjamin_mutu'] != true){
  //   echo "<script>window.location='index.php';</script>";
  // }
  ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Cetak Transkrip Nilai Siswa</h3>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
        <form style="margin-right:5px; margin-top:0px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;" class="pull-right" action="" method="GET">
          <input type="hidden" name="view" value="raport_arsip">

          <!-- FILTER ANGKATAN -->
          <select name="angkatan" id="filter-angkatan-arsip" class="ts-arsip" placeholder="Cari angkatan...">
            <option value="">- Pilih Angkatan -</option>
            <?php
            // Ambil semua data angkatan dari tabel rb_angkatan
            $angkatan_query = mysql_query("SELECT * FROM rb_angkatan ORDER BY tahun_angkatan DESC");
            while ($angkatan = mysql_fetch_array($angkatan_query)) {
              $selected = (isset($_GET['angkatan']) && $_GET['angkatan'] == $angkatan['tahun_angkatan']) ? 'selected' : '';
              echo "<option value='{$angkatan['tahun_angkatan']}' $selected>{$angkatan['tahun_angkatan']}</option>";
            }
            ?>
          </select>

          <!-- FILTER KELAS (KHUSUS KELAS 12 / XII) -->
          <select name="id" id="filter-kelas-arsip" class="ts-arsip" placeholder="Cari kelas XII...">
            <?php
            echo "<option value=''>- Pilih Kelas XII -</option>";

            $where_kelas12 = "(nama_kelas LIKE 'XII%' OR nama_kelas LIKE '12%' OR UPPER(kode_kelas) LIKE '%XII%')";

            // Jika user adalah admin, kepala sekolah, atau tim manajemen
            if (
              $_SESSION['level'] == 'superuser' ||
              $_SESSION['is_penjamin_mutu'] == true ||
              $_SESSION['level'] == 'kepala' ||
              $_SESSION['is_kurikulum'] == true ||
              $_SESSION['is_kesiswaan'] == true
            ) {
              $kelas = mysql_query("SELECT * FROM rb_kelas WHERE $where_kelas12 ORDER BY nama_kelas ASC");
              while ($k = mysql_fetch_array($kelas)) {
                $selected = (isset($_GET['id']) && $_GET['id'] == $k['kode_kelas']) ? 'selected' : '';
                echo "<option value='{$k['kode_kelas']}' $selected>{$k['nama_kelas']}</option>";
              }
            }
            // Jika user adalah wali kelas
            elseif ($_SESSION['walikelas'] == true) {
              $kelas = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas = '" . mysql_real_escape_string($_SESSION['kode_kelas_wali']) . "' AND $where_kelas12"));
              if ($kelas) {
                $selected = (isset($_GET['id']) && $_GET['id'] == $kelas['kode_kelas']) ? 'selected' : '';
                echo "<option value='{$kelas['kode_kelas']}' $selected>{$kelas['nama_kelas']}</option>";
              }
            }
            ?>
          </select>

          <input type="submit" class="btn btn-success btn-sm" value="Lihat">
        </form>
        <a href="index.php?view=raport_arsip&act=setting" class="btn btn-primary">
          Setting Nomor Cetak
        </a>
        <?php if (isset($_GET['angkatan']) && isset($_GET['id'])) { ?>
          <a href="/application/raport/cetak_semua_transkrip.php?angkatan=<?php echo $_GET['angkatan']; ?>&id=<?php echo $_GET['id']; ?>"
            class="btn btn-success">
            Cetak Semua
          </a>
        <?php } ?>



      </div><!-- /.box-header -->
      <div class="box-body">
        <div class="table-responsive">
          <table id="example" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>No</th>
                <th>NIPD</th>
                <th>NISN</th>
                <th>Nama Siswa</th>
                <th>Jenis Kelamin</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $tampil = mysql_query("SELECT * FROM rb_siswa a
                                              JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin                                             
                                                where a.kode_kelas='$_GET[id]' AND a.angkatan = '$_GET[angkatan]' AND status_siswa='Lulus' ORDER BY a.id_siswa");
              $angkatan_url = isset($_GET['angkatan']) ? urlencode($_GET['angkatan']) : '';
              $no = 1;                  
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td width=40px>$no</td>
                              <td>$r[nipd]</td>
                              <td>$r[nisn]</td>
                              <td>$r[nama]</td>
                              <td>$r[jenis_kelamin]</td>
                              <td width='420px'><center>
                                <a class='btn btn-info btn-xs' title='Lihat Detail Nilai Semester 1 - 5' href='index.php?view=raport_arsip&act=detail&id=$r[nisn]&kelas=$r[kode_kelas]&angkatan=$angkatan_url'><i class='fa fa-eye'></i> Detail Nilai</a>
                                <a target='_BLANK' class='btn btn-success btn-xs' href='application/raport/raport_arsip_cetak.php?id=$r[nisn]&kelas=$r[kode_kelas]'><span class='glyphicon glyphicon-print'></span> Cetak Transkrip Nilai</a>
                                </center></td>";
                echo "</tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
      </div><!-- /.box-body -->
      <?php
      if ($_GET['kelas'] == '' and $_GET['tahun'] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>

<?php } elseif ($_GET['act'] == 'detail') {
  $nisn_det = isset($_GET['id']) ? mysql_real_escape_string($_GET['id']) : '';
  $kelas_det = isset($_GET['kelas']) ? urlencode($_GET['kelas']) : '';
  $angkatan_det = isset($_GET['angkatan']) ? urlencode($_GET['angkatan']) : '';

  $sw = mysql_fetch_assoc(mysql_query("SELECT s.*, k.nama_kelas, j.nama_jurusan
    FROM rb_siswa s
    LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas
    LEFT JOIN rb_jurusan j ON s.kode_jurusan = j.kode_jurusan
    WHERE s.nisn = '$nisn_det' LIMIT 1"));

  if (!$sw) {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Data siswa tidak ditemukan.</div></div>";
  } else {
    mysql_query("SET SESSION sql_mode = (SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))");

    // Ambil seluruh nilai siswa per semester (maks. 5 semester pertama secara kronologis)
    $q_sem = mysql_query("SELECT DISTINCT jp.id_tahun_akademik, ta.nama_tahun
      FROM rb_nilai_pengetahuan np
      JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl
      LEFT JOIN rb_tahun_akademik ta ON jp.id_tahun_akademik = ta.id_tahun_akademik
      WHERE np.nisn = '$nisn_det'
      ORDER BY jp.id_tahun_akademik ASC
      LIMIT 5");

    $semesters = array();
    $sem_ids = array();
    if ($q_sem) {
      while ($rs = mysql_fetch_assoc($q_sem)) {
        $semesters[] = $rs;
        $sem_ids[] = $rs['id_tahun_akademik'];
      }
    }

    // Ambil nilai per mapel & per semester
    $nilai_map = array();
    $mapel_list = array();
    $q_det = mysql_query("SELECT
        mp.kode_pelajaran,
        mp.namamatapelajaran,
        km.nama_kelompok_mata_pelajaran,
        jp.id_tahun_akademik,
        ROUND(AVG(np.nilai_akhir), 2) AS nilai_rata
      FROM rb_nilai_pengetahuan np
      JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl
      JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
      JOIN rb_kelompok_mata_pelajaran km ON mp.id_kelompok_mata_pelajaran = km.id_kelompok_mata_pelajaran
      WHERE np.nisn = '$nisn_det'
      GROUP BY mp.kode_pelajaran, jp.id_tahun_akademik
      ORDER BY km.nama_kelompok_mata_pelajaran ASC, mp.namamatapelajaran ASC");

    if ($q_det) {
      while ($rd = mysql_fetch_assoc($q_det)) {
        $kd = $rd['kode_pelajaran'];
        $id_ta = $rd['id_tahun_akademik'];
        $nilai_map[$kd][$id_ta] = floatval($rd['nilai_rata']);
        if (!isset($mapel_list[$kd])) {
          $mapel_list[$kd] = array(
            'kode_pelajaran' => $kd,
            'namamatapelajaran' => $rd['namamatapelajaran'],
            'nama_kelompok' => $rd['nama_kelompok_mata_pelajaran']
          );
        }
      }
    }

    // Kelompokkan mapel
    $grp_umum = array();
    $grp_kejuruan = array();
    $grp_mulok = array();
    foreach ($mapel_list as $m) {
      $kel = strtolower(trim($m['nama_kelompok']));
      if (strpos($kel, 'kejuruan') !== false) {
        $grp_kejuruan[] = $m;
      } elseif (strpos($kel, 'muatan') !== false) {
        $grp_mulok[] = $m;
      } else {
        $grp_umum[] = $m;
      }
    }

    // Hitung PKL
    $q_pkl_det = mysql_query("SELECT AVG(nilai) AS rata_pkl FROM raport_pkl WHERE nisn = '$nisn_det'");
    $rata_pkl_det = 0;
    if ($q_pkl_det && mysql_num_rows($q_pkl_det) > 0) {
      $rpkl = mysql_fetch_assoc($q_pkl_det);
      if (!empty($rpkl['rata_pkl'])) $rata_pkl_det = floatval($rpkl['rata_pkl']);
    }

    $back_url = "index.php?view=raport_arsip";
    if ($angkatan_det !== '' || $kelas_det !== '') {
      $back_url .= "&angkatan={$angkatan_det}&id={$kelas_det}";
    }
    ?>
    <div class="col-xs-12">
      <div class="box box-info">
        <div class="box-header with-border">
          <h3 class="box-title"><i class="fa fa-eye text-info"></i> Detail Nilai Semester 1 &ndash; 5</h3>
          <div class="pull-right">
            <a href="<?php echo $back_url; ?>" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
            <a target="_BLANK" href="application/raport/raport_arsip_cetak.php?id=<?php echo urlencode($sw['nisn']); ?>&kelas=<?php echo urlencode($sw['kode_kelas']); ?>" class="btn btn-success btn-sm"><span class="glyphicon glyphicon-print"></span> Cetak Transkrip</a>
          </div>
        </div>
        <div class="box-body">
          <table class="table table-condensed" style="max-width:650px; margin-bottom:15px;">
            <tr><th width="160">Nama Siswa</th><td>: <strong><?php echo htmlspecialchars($sw['nama']); ?></strong></td></tr>
            <tr><th>NISN / NIPD</th><td>: <code><?php echo htmlspecialchars($sw['nisn']); ?></code> / <?php echo htmlspecialchars($sw['nipd']); ?></td></tr>
            <tr><th>Kelas / Jurusan</th><td>: <?php echo htmlspecialchars($sw['nama_kelas']); ?> &bull; <?php echo htmlspecialchars($sw['nama_jurusan']); ?></td></tr>
          </table>

          <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
              <thead>
                <tr style="background:#f1f3f5;">
                  <th width="40" class="text-center" style="vertical-align:middle;">No</th>
                  <th style="vertical-align:middle;">Mata Pelajaran</th>
                  <?php for ($s = 0; $s < 5; $s++) {
                    $sem_title = 'Sem ' . ($s + 1);
                    $sem_sub = isset($semesters[$s]['nama_tahun']) && $semesters[$s]['nama_tahun'] !== ''
                      ? '<br><small style="font-weight:normal; color:#666;">' . htmlspecialchars($semesters[$s]['nama_tahun']) . '</small>'
                      : '<br><small style="font-weight:normal; color:#999;">-</small>';
                    echo "<th class='text-center' width='115'>{$sem_title}{$sem_sub}</th>";
                  } ?>
                  <th class="text-center" width="95" style="vertical-align:middle;">Rata-rata</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no_d = 1;
                $sem_sums = array(0, 0, 0, 0, 0);
                $sem_counts = array(0, 0, 0, 0, 0);
                $overall_sum = 0;
                $overall_cnt = 0;

                $groups = array(
                  'Mata Pelajaran Umum' => $grp_umum,
                  'Mata Pelajaran Kejuruan' => $grp_kejuruan,
                  'Muatan Lokal' => $grp_mulok
                );

                foreach ($groups as $g_label => $items) {
                  if (empty($items)) continue;
                  echo "<tr style='background:#eef2f7;'><td colspan='8'><strong>" . htmlspecialchars($g_label) . "</strong></td></tr>";
                  foreach ($items as $it) {
                    $kd = $it['kode_pelajaran'];
                    $row_sum = 0;
                    $row_cnt = 0;
                    echo "<tr>
                      <td class='text-center'>{$no_d}.</td>
                      <td>" . htmlspecialchars($it['namamatapelajaran']) . "</td>";
                    for ($s = 0; $s < 5; $s++) {
                      $id_ta_s = isset($sem_ids[$s]) ? $sem_ids[$s] : null;
                      if ($id_ta_s !== null && isset($nilai_map[$kd][$id_ta_s])) {
                        $val = $nilai_map[$kd][$id_ta_s];
                        echo "<td class='text-center'>" . number_format($val, 2, ',', '.') . "</td>";
                        $row_sum += $val;
                        $row_cnt++;
                        $sem_sums[$s] += $val;
                        $sem_counts[$s]++;
                      } else {
                        echo "<td class='text-center text-muted'>-</td>";
                      }
                    }
                    if ($row_cnt > 0) {
                      $row_avg = $row_sum / $row_cnt;
                      echo "<td class='text-center'><strong>" . number_format($row_avg, 2, ',', '.') . "</strong></td>";
                      $overall_sum += $row_avg;
                      $overall_cnt++;
                    } else {
                      echo "<td class='text-center text-muted'>-</td>";
                    }
                    echo "</tr>";
                    $no_d++;
                  }
                }

                // Baris PKL
                echo "<tr>
                  <td class='text-center'>{$no_d}.</td>
                  <td><strong>Praktik Kerja Lapangan (PKL)</strong></td>
                  <td colspan='5' class='text-center text-muted'>Nilai Akhir PKL</td>
                  <td class='text-center'><strong>" . number_format($rata_pkl_det, 2, ',', '.') . "</strong></td>
                </tr>";
                if ($rata_pkl_det > 0) {
                  $overall_sum += $rata_pkl_det;
                  $overall_cnt++;
                }
                ?>
              </tbody>
              <tfoot>
                <tr style="background:#f9fafb; font-weight:bold;">
                  <td colspan="2" class="text-center">Rata-rata per Semester</td>
                  <?php for ($s = 0; $s < 5; $s++) {
                    if ($sem_counts[$s] > 0) {
                      echo "<td class='text-center'>" . number_format($sem_sums[$s] / $sem_counts[$s], 2, ',', '.') . "</td>";
                    } else {
                      echo "<td class='text-center text-muted'>-</td>";
                    }
                  } ?>
                  <td class="text-center">
                    <?php echo ($overall_cnt > 0) ? number_format($overall_sum / $overall_cnt, 2, ',', '.') : '-'; ?>
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
    <?php
  }
} elseif ($_GET['act'] == 'setting') { ?>
  <?php
  // ambil id_identitas_sekolah langsung dari database
  $q = mysql_query("SELECT id_identitas_sekolah FROM rb_identitas_sekolah LIMIT 1");
  $r = mysql_fetch_assoc($q);
  $id = $r['id_identitas_sekolah']; // hasil id dari tabel

  if (isset($_POST['simpan'])) {
    $nomor_cetak = mysql_real_escape_string($_POST['nomor_cetak']);

    mysql_query("UPDATE rb_identitas_sekolah 
               SET nomor_cetak='$nomor_cetak' 
               WHERE id_identitas_sekolah='$id'");

    echo "<script>
    alert('Nomor cetak berhasil diperbarui!');
    window.location.href = window.location.href;
  </script>";
  }

  // ambil nomor cetak saat ini untuk ditampilkan di form
  $data = mysql_fetch_assoc(mysql_query("SELECT nomor_cetak FROM rb_identitas_sekolah WHERE id_identitas_sekolah='$id'"));
  $current = isset($data['nomor_cetak']) ? $data['nomor_cetak'] : '';


  ?>

  <div class="col-xs-12">
    <div class="box box-success">
      <div class="box-header with-border">
        <h3 class="box-title">Setting Nomor Cetak</h3>
      </div>
      <div class="box-body">
        <form action="" method="POST" class="form-horizontal">
          <div class="form-group">
            <label for="nomor_cetak" class="col-sm-2 control-label">Nomor Cetak</label>
            <div class="col-sm-6">
              <input type="text" name="nomor_cetak" id="nomor_cetak" class="form-control"
                placeholder="Masukkan nomor cetak..." value="<?php echo htmlentities($current); ?>" required>
            </div>
          </div>

          <div class="form-group">
            <div class="col-sm-offset-2 col-sm-6">
              <a href="/index.php?view=raport_arsip" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Kembali
              </a>
              <button type="submit" name="simpan" class="btn btn-success">
                <i class="fa fa-save"></i> Simpan
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>



<?php } ?>

<style>
  .ts-wrapper.ts-arsip {
    min-width: 170px;
    max-width: 220px;
  }
  .ts-wrapper.ts-arsip .ts-control {
    min-height: 30px;
    padding: 4px 8px;
    font-size: 12px;
    border-radius: 3px;
    border-color: #d2d6de;
    box-shadow: none;
  }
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

<script type="text/javascript">
  (function() {
    if (typeof TomSelect === 'undefined') return;
    var elAngkatan = document.getElementById('filter-angkatan-arsip');
    var elKelas = document.getElementById('filter-kelas-arsip');
    if (elAngkatan) {
      new TomSelect(elAngkatan, {
        create: false,
        allowEmptyOption: true,
        placeholder: 'Cari angkatan...'
      });
    }
    if (elKelas) {
      new TomSelect(elKelas, {
        create: false,
        allowEmptyOption: true,
        sortField: { field: 'text', direction: 'asc' },
        placeholder: 'Cari kelas XII...'
      });
    }
  })();
</script>
