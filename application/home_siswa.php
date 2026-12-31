<?php if ($_GET[act] == '') { ?>
  <div class="col-12">
    <div class="box">

      <div class="box-header">
        <?php
        // Ambil tahun akademik yang terbaru
        $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
        $tahun_terbaru = mysql_fetch_array($tahun); // Ambil tahun terbaru
        mysql_data_seek($tahun, 0); // Kembali ke awal data query untuk loop

        // Jika pengguna belum memilih tahun, gunakan tahun terbaru
        $tahun_dipilih = isset($_GET['tahun']) ? $_GET['tahun'] : $tahun_terbaru['id_tahun_akademik'];

        // Ambil nama tahun akademik yang dipilih
        $nama_tahun_dipilih = '';
        while ($k = mysql_fetch_array($tahun)) {
          if ($tahun_dipilih == $k['id_tahun_akademik']) {
            $nama_tahun_dipilih = $k['nama_tahun'];
          }
        }
        mysql_data_seek($tahun, 0); // Kembali ke awal untuk loop dropdown
        ?>

        <h3 class="box-title">
          <?php if (isset($_GET[tahun])) {
            echo "Jadwal Pelajaran";
          } else {
            echo "Jadwal Pelajaran hari ini " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <?php if (isset($_GET['view'])) { ?>
            <input type='hidden' name='view' value='<?= htmlspecialchars($_GET['view']) ?>'>
          <?php } ?>
          <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
            <option value=''>- Pilih Tahun Akademik -</option>
            <?php
            while ($k = mysql_fetch_array($tahun)) {
              $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
              echo "<option value='{$k['id_tahun_akademik']}' $selected>{$k['nama_tahun']}</option>";
            }
            ?>
          </select>
        </form>
      </div><!-- /.box-header -->

      <div class="box-body">
        <?php
        // Hitung pagination per 5 data
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 5;
        $offset = ($page - 1) * $limit;

        $q_count = mysql_query("SELECT COUNT(*) as total 
                                FROM rb_jadwal_pelajaran a 
                                WHERE a.kode_kelas = '$_SESSION[kode_kelas]' 
                                AND a.id_tahun_akademik = '$tahun_dipilih'");
        $total_row = mysql_fetch_assoc($q_count);
        $total_data = $total_row ? (int)$total_row['total'] : 0;
        $total_pages = ceil($total_data / $limit);
        if ($total_pages < 1) $total_pages = 1;

        $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, 
                                      c.nama_guru, t.nama_tahun 
                               FROM rb_jadwal_pelajaran a 
                               LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
                               LEFT JOIN rb_guru c ON a.nip = c.nip 
                               LEFT JOIN rb_tahun_akademik t ON a.id_tahun_akademik = t.id_tahun_akademik 
                               LEFT JOIN rb_kelas e ON a.kode_kelas = e.kode_kelas 
                               WHERE a.kode_kelas = '$_SESSION[kode_kelas]' 
                               AND a.id_tahun_akademik = '$tahun_dipilih' 
                               ORDER BY a.hari DESC 
                               LIMIT $offset, $limit");
        ?>

        <style>
          @media (max-width: 767px) {
            .hs-mobile-wrap { border: 0 !important; overflow-x: visible !important; }
            .hs-mobile-cards,
            .hs-mobile-cards tbody,
            .hs-mobile-cards tr,
            .hs-mobile-cards td { display: block; width: 100%; }
            .hs-mobile-cards thead { display: none; }
            .hs-mobile-cards { border: 0 !important; background: transparent !important; margin-bottom: 0 !important; }
            .hs-mobile-cards tbody tr.hs-row-main {
              background: #ffffff !important;
              border: 1px solid #d7e3ee !important;
              border-left: 4px solid #00a65a !important;
              border-radius: 10px 10px 0 0;
              border-bottom: 0 !important;
              margin-top: 12px;
              padding: 12px 12px 8px;
              box-shadow: 0 3px 10px rgba(15, 23, 42, 0.06);
            }
            .hs-mobile-cards tbody tr.hs-row-sub {
              background: #f8fafc !important;
              border: 1px solid #d7e3ee !important;
              border-left: 4px solid #cbd5e1 !important;
              border-top: 1px dashed #d7e3ee !important;
              padding: 7px 12px;
              font-size: 12.5px;
              color: #475569;
            }
            .hs-mobile-cards tbody tr.hs-row-main:has(+ tr.hs-row-main),
            .hs-mobile-cards tbody tr.hs-row-main:last-child,
            .hs-mobile-cards tbody tr.hs-row-sub:has(+ tr.hs-row-main),
            .hs-mobile-cards tbody tr.hs-row-sub:last-child {
              border-radius: 0 0 10px 10px;
              margin-bottom: 10px;
            }
            .hs-mobile-cards tbody td {
              border: 0 !important;
              padding: 3px 0 !important;
              font-size: 13px;
              text-align: left !important;
              line-height: 1.45;
              word-break: break-word;
            }
            .hs-mobile-cards tbody td:empty { display: none; }
            .hs-mobile-cards tbody td[data-label]::before {
              content: attr(data-label) ": ";
              font-weight: 700;
              color: #64748b;
              font-size: 11.5px;
            }
            .hs-mobile-cards tbody td.hs-cell-no {
              display: inline-block;
              width: auto;
              background: #dcfce7;
              color: #166534;
              font-weight: 700;
              font-size: 11.5px;
              padding: 2px 9px !important;
              border-radius: 999px;
              margin-bottom: 4px;
            }
            .hs-mobile-cards tbody td.hs-cell-mapel {
              font-size: 15px;
              font-weight: 700;
              color: #0f172a;
              padding-bottom: 5px !important;
              border-bottom: 1px solid #f1f5f9 !important;
              margin-bottom: 4px;
            }
            .hs-mobile-cards tbody td.hs-cell-aksi .btn {
              display: block;
              width: 100%;
              padding: 9px 12px;
              font-size: 13px;
              font-weight: 600;
              border-radius: 7px;
              margin-top: 6px;
            }
          }
        </style>
        <div class="table-responsive hs-mobile-wrap">
          <table class="table table-bordered table-striped table-hover hs-mobile-cards">
            <thead>
              <tr style="background-color: #f9f9f9;">
                <th style='width:30px; text-align:center;'>No</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Guru</th>
                <th>Semester</th>
                <th style='width:180px; text-align:center;'>Action</th>
              </tr>
            </thead>
            <tbody>
            <?php
            $no = $offset + 1;
            if (mysql_num_rows($tampil) == 0) {
              echo "<tr><td colspan='6' align='center' style='padding:20px; color:#999;'>Tidak ada jadwal pelajaran untuk semester ini</td></tr>";
            } else {
              while ($r = mysql_fetch_array($tampil)) {
                $jadwal_hari = mysql_query("SELECT * FROM rb_jadwal_hari_pelajaran a
                                            JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                            WHERE kodejdwl='$r[kodejdwl]'");

                echo "<tr class='hs-row-main'><td align='center' class='hs-cell-no'>#$no</td>
                          <td class='hs-cell-mapel'><strong>$r[namamatapelajaran]</strong></td>
                          <td data-label='Kelas'>$r[nama_kelas]</td>
                          <td data-label='Guru'>$r[nama_guru]</td>
                          <td data-label='Semester'>$r[nama_tahun]</td>
                          <td align='center' class='hs-cell-aksi'><a class='btn btn-success btn-xs' title='Lihat Data' href='index.php?view=home&act=detailtujuan&kodejdwl=$r[kodejdwl]'><span class='glyphicon glyphicon-list'></span> Tujuan Pembelajaran</a></td>
                      </tr>";

                if ($jadwal_hari) {
                  while ($j = mysql_fetch_array($jadwal_hari)) {
                    echo "<tr class='hs-row-sub' style='background-color: #fbfbfb;'>
                              <td align='center' style='color:#888; display:none;'>#</td>
                              <td style='color:#555;'><i class='fa fa-calendar'></i> <b>$j[hari]</b></td>
                              <td style='color:#555;'>Mulai : <strong>$j[jam_mulai]</strong></td>
                              <td style='color:#555;'>Selesai : <strong>$j[jam_selesai]</strong></td>
                              <td style='color:#555;'>Ruangan : <strong>$j[nama_ruangan]</strong></td>
                              <td></td>";
                    echo "</tr>";
                  }
                }

                $no++;
              }
            }
            ?>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION BOOTSTRAP PER 5 DATA -->
        <?php if ($total_pages > 1) { 
          $view_param = isset($_GET['view']) ? "view=" . urlencode($_GET['view']) . "&" : "";
          $tahun_param = "tahun=" . urlencode($tahun_dipilih);
          $base_url = "index.php?" . $view_param . $tahun_param . "&page=";
        ?>
        <div class="box-footer clearfix" style="border-top: 1px solid #f4f4f4; padding: 12px 5px 5px 5px;">
          <div class="pull-left" style="margin-top: 5px; color: #666; font-size: 13px;">
            Menampilkan <?= ($total_data > 0) ? ($offset + 1) : 0 ?> - <?= min($offset + $limit, $total_data) ?> dari <strong><?= $total_data ?></strong> mata pelajaran
          </div>
          <ul class="pagination pagination-sm no-margin pull-right">
            <?php if ($page > 1): ?>
              <li><a href="<?= $base_url . ($page - 1) ?>">&laquo; Sebelumnya</a></li>
            <?php else: ?>
              <li class="disabled"><span>&laquo; Sebelumnya</span></li>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
              <li class="<?= ($p == $page) ? 'active' : '' ?>">
                <a href="<?= $base_url . $p ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
              <li><a href="<?= $base_url . ($page + 1) ?>">Selanjutnya &raquo;</a></li>
            <?php else: ?>
              <li class="disabled"><span>Selanjutnya &raquo;</span></li>
            <?php endif; ?>
          </ul>
        </div>
        <?php } ?>

      </div><!-- /.box-body -->

    </div>
  </div>


<?php
} elseif ($_GET[act] == 'detailtujuan') {
  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran JOIN rb_kelas c ON a.kode_kelas=c.kode_kelas where a.kodejdwl='$_GET[kodejdwl]'"));
  echo "<div class='col-12'>  
            <div class='box'>
              <div class='box-header'>
                <h3 class='box-title'>Detail Tujuan Pembelajaran</h3>
              </div>
              <div class='box-body'>
                <div class='col-12'>
                <table class='table table-condensed table-hover'>
                    <tbody>
                      <input type='hidden' name='id' value='$d[kodekelas]'>
                      <tr><th width='120px' scope='row'>Kode Kelas</th> <td>$d[kode_kelas]</td></tr>
                      <tr><th scope='row'>Nama Kelas</th>               <td>$d[nama_kelas]</td></tr>
                      <tr><th scope='row'>Mata Pelajaran</th>           <td>$d[namamatapelajaran]</td></tr>
                    </tbody>
                </table>
                </div>

              <div class='box-body'>
              <style>
                @media (max-width: 767px) {
                  .dt-mobile-wrap { border: 0 !important; overflow-x: visible !important; }
                  .dt-mobile-cards,
                  .dt-mobile-cards tbody,
                  .dt-mobile-cards tr,
                  .dt-mobile-cards td { display: block; width: 100%; }
                  .dt-mobile-cards thead { display: none; }
                  .dt-mobile-cards { border: 0 !important; background: transparent !important; }
                  .dt-mobile-cards tbody tr {
                    background: #ffffff !important;
                    border: 1px solid #dbe3ec !important;
                    border-radius: 10px;
                    margin-bottom: 12px;
                    padding: 10px 12px;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
                  }
                  .dt-mobile-cards tbody td {
                    border: 0 !important;
                    border-bottom: 1px dashed #e5eaf0 !important;
                    padding: 6px 0 !important;
                    font-size: 13px;
                    line-height: 1.45;
                    word-break: break-word;
                  }
                  .dt-mobile-cards tbody td:last-child {
                    border-bottom: 0 !important;
                    padding-top: 10px !important;
                    padding-bottom: 2px !important;
                  }
                  .dt-mobile-cards tbody td[data-label]::before {
                    content: attr(data-label);
                    display: block;
                    font-size: 11px;
                    font-weight: 700;
                    color: #64748b;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    margin-bottom: 2px;
                  }
                  .dt-mobile-cards tbody td.dt-cell-no {
                    display: inline-block;
                    width: auto;
                    border-bottom: 0 !important;
                    background: #e0f2fe;
                    color: #0369a1;
                    font-weight: 700;
                    font-size: 11.5px;
                    padding: 2px 8px !important;
                    border-radius: 999px;
                    margin-bottom: 4px;
                  }
                  .dt-mobile-cards tbody td.dt-cell-no::before { content: \"#\"; display: inline; margin: 0; font-size: 11.5px; color: #0369a1; }
                  .dt-mobile-cards tbody td.dt-cell-aksi .btn {
                    display: block;
                    width: 100%;
                    padding: 8px 12px;
                    font-size: 13px;
                    font-weight: 600;
                    border-radius: 6px;
                  }
                }
              </style>
              <div class='table-responsive dt-mobile-wrap'>
                <table class='table table-bordered table-striped dt-mobile-cards'>
                  <thead>
                    <tr>
                       <th style='width:20px'>No</th>
                        <th>Hari</th>
                        <th style='width:90px'>Tanggal</th>
                        <th style='width:70px'>Jam Ke</th>
                        <th style='width:220px' align=center>Guru</th>
                        <th>Capaian Pembelajaran (CP)</th>
                        <th>Tujuan Pembelajaran</th>
                        <th style='width:220px'>Materi</th>
                        <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>";
  $kodejdwl = isset($_GET['kodejdwl']) ? mysql_real_escape_string($_GET['kodejdwl']) : '';
  $per_page = 10;
  $cur_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
  $q_cnt_dt = mysql_query("SELECT COUNT(*) AS jml FROM rb_journal_list WHERE kodejdwl = '$kodejdwl'");
  $r_cnt_dt = $q_cnt_dt ? mysql_fetch_assoc($q_cnt_dt) : array('jml' => 0);
  $total_rows_dt = (int)$r_cnt_dt['jml'];
  $total_pages_dt = max(1, (int)ceil($total_rows_dt / $per_page));
  if ($cur_page > $total_pages_dt) $cur_page = $total_pages_dt;
  $offset_dt = ($cur_page - 1) * $per_page;
  
  // Query yang diperbaiki (LEFT JOIN + kerangka CP + subquery forum topic + pagination 10/halaman)
  $sql_fixed = "SELECT z.*, t.nama_guru, kpd.capaian_pembelajaran AS kp_cp,
                       (SELECT ft.id_forum_topic FROM rb_forum_topic ft WHERE ft.judul_topic = z.materi AND ft.kodejdwl = z.kodejdwl LIMIT 1) AS id_forum_topic 
                FROM rb_journal_list z 
                LEFT JOIN rb_guru t ON z.users = t.nip 
                LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON z.id_kerangka_detail = kpd.id_detail
                WHERE z.kodejdwl = '$kodejdwl' 
                ORDER BY z.tanggal DESC, z.jam_ke DESC
                LIMIT $offset_dt, $per_page";
  $tampil = mysql_query($sql_fixed);

  $no = $offset_dt + 1;
  if (!$tampil || mysql_num_rows($tampil) == 0) {
    echo "<tr><td colspan='9' style='text-align:center;'>Tidak ada data</td></tr>";
  } else {

    while ($r = mysql_fetch_array($tampil)) {
      $cp_view = !empty($r['kp_cp']) ? nl2br(htmlspecialchars($r['kp_cp'])) : '-';
      $tp_view = !empty($r['tujuan_pembelajaran']) ? nl2br(htmlspecialchars($r['tujuan_pembelajaran'])) : '-';
      $materi_view = !empty($r['materi']) ? nl2br(htmlspecialchars($r['materi'])) : '-';
      echo "<tr><td class='dt-cell-no'>$no</td>
                              <td data-label='Hari'>$r[hari]</td>
                              <td data-label='Tanggal'>$r[tanggal]</td>
                              <td data-label='Jam Ke'>$r[jam_ke]</td>
                              <td data-label='Guru'>$r[nama_guru]</td>
                              <td data-label='Capaian Pembelajaran (CP)'>$cp_view</td>
                              <td data-label='Tujuan Pembelajaran'>$tp_view</td>
                              <td data-label='Materi'>$materi_view</td>
                              <td class='dt-cell-aksi'><a class='btn btn-success btn-xs' title='Lihat Data' href='index.php?view=home&act=detailpembelajaran&kodejdwl=$r[kodejdwl]&tanggal=$r[tanggal]&jam_ke=$r[jam_ke]&idtopic=$r[id_forum_topic]&id_journal=$r[id_journal]'><span class='glyphicon glyphicon-list'></span> Detail</a></td>
                          </tr>";
      $no++;
    }
  }
  echo "</tbody>
                </table>
              </div>";
  if ($total_pages_dt > 1) {
    $base_pg = "index.php?view=home&act=detailtujuan&kodejdwl=" . urlencode($kodejdwl);
    $start_i = $offset_dt + 1;
    $end_i = min($offset_dt + $per_page, $total_rows_dt);
    echo "<div style='display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-top:10px;'>";
    echo "<small class='text-muted'>Menampilkan <b>$start_i–$end_i</b> dari <b>$total_rows_dt</b> data (Halaman $cur_page / $total_pages_dt)</small>";
    echo "<ul class='pagination pagination-sm' style='margin:0;'>";
    echo "<li class='" . ($cur_page <= 1 ? 'disabled' : '') . "'><a href='" . ($cur_page <= 1 ? '#' : "$base_pg&page=" . ($cur_page - 1)) . "'>&laquo;</a></li>";
    for ($p = 1; $p <= $total_pages_dt; $p++) {
      echo "<li class='" . ($p === $cur_page ? 'active' : '') . "'><a href='$base_pg&page=$p'>$p</a></li>";
    }
    echo "<li class='" . ($cur_page >= $total_pages_dt ? 'disabled' : '') . "'><a href='" . ($cur_page >= $total_pages_dt ? '#' : "$base_pg&page=" . ($cur_page + 1)) . "'>&raquo;</a></li>";
    echo "</ul></div>";
  }
  echo "</div>
          </div>";
} elseif ($_GET['act'] == 'detailpembelajaran') {
  echo "<style>.content-wrapper, .content { background-color: #ecf0f5 !important; } .content::after, .content-wrapper::after { content: ''; display: table; clear: both; }</style>";
  $hari_ini = date('d');
  $id_journal = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';
  $kodejdwl_esc = isset($_GET['kodejdwl']) ? mysql_real_escape_string($_GET['kodejdwl']) : '';
  $d = mysql_fetch_array(mysql_query("SELECT a.*, b.*, c.*, d.*, d.file as journal_file, kpd.capaian_pembelajaran AS kp_cp
                                      FROM rb_jadwal_pelajaran a 
                                      JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran 
                                      JOIN rb_kelas c ON a.kode_kelas=c.kode_kelas 
                                      JOIN rb_journal_list d ON a.kodejdwl=d.kodejdwl  
                                      LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON d.id_kerangka_detail = kpd.id_detail
                                      WHERE a.kodejdwl='$kodejdwl_esc' AND d.id_journal='$id_journal'"));
?>

<!-- 1. KARTU INFORMASI PEMBELAJARAN -->
<div class="col-xs-12" style="margin-bottom: 20px;">
  <div class="pembelajaran-card">
    <div class="pembelajaran-card-header">
      <div class="pembelajaran-header-badge"><i class="fa fa-book"></i> Detail Pembelajaran</div>
      <h3 class="pembelajaran-title"><?= htmlspecialchars($d['namamatapelajaran']) ?></h3>
      <div class="pembelajaran-submeta">
        <span class="meta-item"><i class="fa fa-users"></i> Kelas: <strong><?= htmlspecialchars($d['nama_kelas']) ?></strong></span>
      </div>
    </div>
    <div class="pembelajaran-card-body">
      <div class="info-block">
        <label class="info-label"><i class="fa fa-flag-checkered text-success"></i> Capaian Pembelajaran (CP)</label>
        <div class="info-content text-dark">
          <?= !empty($d['kp_cp']) ? nl2br(htmlspecialchars($d['kp_cp'])) : '<span class="text-muted">-</span>' ?>
        </div>
      </div>

      <div class="info-block">
        <label class="info-label"><i class="fa fa-bullseye text-primary"></i> Tujuan Pembelajaran</label>
        <div class="info-content text-dark font-weight-bold">
          <?= !empty($d['tujuan_pembelajaran']) ? nl2br(htmlspecialchars($d['tujuan_pembelajaran'])) : '<span class="text-muted">-</span>' ?>
        </div>
      </div>

      <div class="info-block">
        <label class="info-label"><i class="fa fa-file-text-o text-info"></i> Materi Pembelajaran</label>
        <div class="info-content">
          <?php 
          if (filter_var($d['materi'], FILTER_VALIDATE_URL)) {
            echo "<a href='{$d['materi']}' target='_blank' class='btn btn-info btn-sm'><i class='fa fa-external-link'></i> Buka Link Materi ({$d['materi']})</a>";
          } else {
            echo nl2br(htmlspecialchars($d['materi']));
          }
          ?>
        </div>
      </div>

      <div class="info-block">
        <label class="info-label"><i class="fa fa-paperclip text-warning"></i> File Lampiran</label>
        <div class="info-content">
          <?php
          if (!empty($d['journal_file']) && file_exists($d['journal_file'])) {
            $file_ext = strtolower(pathinfo($d['journal_file'], PATHINFO_EXTENSION));
            if (in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
              echo "<div class='attachment-preview'><img src='{$d['journal_file']}' alt='Gambar Lampiran' class='img-responsive img-thumbnail' style='max-height: 250px;'></div>";
            } else {
              echo "<a href='{$d['journal_file']}' class='btn btn-primary btn-sm' target='_blank'><i class='fa fa-download'></i> Download Dokumen (" . strtoupper($file_ext) . ")</a>";
            }
          } else {
            echo "<span class='text-muted' style='font-style: italic;'>Tidak ada file yang dilampirkan</span>";
          }
          ?>
        </div>
      </div>

      <?php if (!empty($d['id_quiz_ujian'])):
        $idq_hs = (int)$d['id_quiz_ujian'];
        $jdwl_hs = (int)$d['kodejdwl'];
        $kd_hs = urlencode($d['kode_pelajaran']);
        $jn_hs = (isset($d['jenis_nilai_quiz']) && $d['jenis_nilai_quiz'] === 'keterampilan') ? 'Keterampilan' : 'Pengetahuan';
        $jn_cls_hs = ($jn_hs === 'Keterampilan') ? 'label-warning' : 'label-info';
        $nisn_hs_esc = mysql_real_escape_string(trim((string)$_SESSION['id']));
        $r_pg_hs = mysql_fetch_row(mysql_query("SELECT COUNT(*) FROM rb_pertanyaan_objektif WHERE id_quiz_ujian='$idq_hs'"));
        $jml_pg_hs = $r_pg_hs ? (int)$r_pg_hs[0] : 0;
        $r_es_hs = mysql_fetch_row(mysql_query("SELECT COUNT(*) FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$idq_hs'"));
        $jml_es_hs = $r_es_hs ? (int)$r_es_hs[0] : 0;
        $q_nq_hs = mysql_query("SELECT nilai FROM rb_nilai_quiz WHERE id_quiz='$idq_hs' AND TRIM(nisn)='$nisn_hs_esc' LIMIT 1");
        $r_nq_hs = ($q_nq_hs && mysql_num_rows($q_nq_hs) > 0) ? mysql_fetch_assoc($q_nq_hs) : null;
        $mode_hs = ($jml_pg_hs > 0 && $jml_es_hs > 0) ? 'all' : (($jml_es_hs > 0) ? 'essai' : 'pg');
        $cbt_url_hs = "cbt_ujian.php?idsoal=$idq_hs&jdwl=$jdwl_hs&kd=$kd_hs&mode=$mode_hs";
      ?>
      <div class="info-block">
        <label class="info-label"><i class="fa fa-laptop text-primary"></i> Quiz / Ujian CBT</label>
        <div class="info-content" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
          <div>
            <span class="label <?php echo $jn_cls_hs; ?>">Nilai <?php echo $jn_hs; ?></span>
            <span class="label label-default" style="margin-left:4px;">PG: <?php echo $jml_pg_hs; ?> · Essay: <?php echo $jml_es_hs; ?></span>
            <?php if ($r_nq_hs !== null): ?>
              <span class="label label-success" style="margin-left:4px;"><i class="fa fa-check-circle"></i> Sudah Dikerjakan (Nilai PG: <?php echo (float)$r_nq_hs['nilai']; ?>)</span>
            <?php endif; ?>
            <div style="margin-top:6px; font-size:12.5px; color:#475569;">
              <?php
                $wm_hs = (!empty($d['waktu_mulai_quiz']) && $d['waktu_mulai_quiz'] !== '0000-00-00 00:00:00')
                  ? date('d-m-Y H:i', strtotime($d['waktu_mulai_quiz'])) . ' WIB'
                  : 'Langsung dibuka';
                $dur_hs = (!empty($d['durasi_quiz']) && (int)$d['durasi_quiz'] > 0) ? (int)$d['durasi_quiz'] : 30;
              ?>
              <i class="fa fa-calendar text-primary"></i> <b>Waktu Buka:</b> <?php echo htmlspecialchars($wm_hs); ?>
              &nbsp;|&nbsp;
              <i class="fa fa-clock-o text-warning"></i> <b>Waktu Pengerjaan:</b> <?php echo $dur_hs; ?> menit
            </div>
          </div>
          <?php
            $dur_hs_chk = (!empty($d['durasi_quiz']) && (int)$d['durasi_quiz'] > 0) ? (int)$d['durasi_quiz'] : 30;
            $has_tutup_hs = (!empty($d['waktu_selesai_quiz']) && $d['waktu_selesai_quiz'] !== '0000-00-00 00:00:00');
            $has_mulai_hs = (!empty($d['waktu_mulai_quiz']) && $d['waktu_mulai_quiz'] !== '0000-00-00 00:00:00');
            $is_quiz_expired_hs = $has_tutup_hs
              ? (time() > strtotime($d['waktu_selesai_quiz']))
              : ($has_mulai_hs && time() > (strtotime($d['waktu_mulai_quiz']) + ($dur_hs_chk * 60)));
            $is_quiz_blocked_hs = false;
            $q_blk_hs = @mysql_query("SELECT is_blocked FROM rb_cbt_pelanggaran WHERE id_quiz='$idq_hs' AND TRIM(nisn)='$nisn_hs_esc' LIMIT 1");
            if ($q_blk_hs && ($rbhs = mysql_fetch_assoc($q_blk_hs)) && (int)$rbhs['is_blocked'] === 1) {
              $is_quiz_blocked_hs = true;
            }
          ?>
          <?php if ($is_quiz_blocked_hs): ?>
            <span class="label label-danger" style="font-size:12px; padding:6px 10px;"><i class="fa fa-ban"></i> Terblokir</span>
          <?php elseif ($is_quiz_expired_hs): ?>
            <span class="label label-danger" style="font-size:12px; padding:6px 10px;"><i class="fa fa-lock"></i> Waktu Ujian Berakhir</span>
          <?php elseif ($jml_pg_hs > 0 || $jml_es_hs > 0): ?>
            <a href="<?php echo $cbt_url_hs; ?>" class="btn btn-primary btn-sm">
              <i class="fa fa-pencil-square-o"></i> <?php echo ($r_nq_hs !== null) ? 'Buka Ulang Quiz CBT' : 'Kerjakan Quiz CBT'; ?>
            </a>
          <?php else: ?>
            <span class="text-muted" style="font-style:italic;">Soal belum diunggah guru</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
// PROSES SIMPAN REFLEKSI
if (isset($_POST['submit'])) {
  $jml = mysql_fetch_array(mysql_query("SELECT count(*) as jmlp FROM `rb_pertanyaan_penilaian` where status='refleksi'")) or die(mysql_error());
  $guru = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list jl JOIN rb_guru gt ON jl.users=gt.nip JOIN rb_forum_topic fd ON jl.materi=fd.judul_topic WHERE jl.kodejdwl='$_GET[kodejdwl]'")) or die(mysql_error());
  $n = $jml['jmlp'];

  for ($i = 1; $i <= $n; $i++) {
    if (isset($_POST['jawab' . $i])) {
      $jawab = $_POST['jawab' . $i];
      $pertanyaan = $_POST['id' . $i];
      $kelas = $_POST['kelas' . $i];

      $id_rating_result = mysql_fetch_array(mysql_query("SELECT id, bintang FROM rb_rating WHERE kesan='$jawab'")) or die(mysql_error());
      if ($id_rating_result) {
        $id_rating = $id_rating_result['id'];
        $bintang = $id_rating_result['bintang'];
      } else {
        echo "<script>alert('Rating tidak ditemukan untuk kesan: $jawab');</script>";
        continue;
      }

      $cek_jawaban = mysql_fetch_array(mysql_query("SELECT count(*) as total FROM rb_pertanyaan_penilaian_jawab WHERE nisn='$_SESSION[id]' AND id_pertanyaan_penilaian='$pertanyaan' AND status='refleksi' AND kode_kelas='$kelas' AND id_journal='$_GET[id_journal]'")) or die(mysql_error());

      if ($cek_jawaban['total'] > 0) {
        continue;
      }

      $insert_query = "INSERT INTO rb_pertanyaan_penilaian_jawab VALUES(NULL,'$pertanyaan', '$_SESSION[id]', '$guru[users]', '', '$jawab', '$id_rating', '$_GET[kodejdwl]', 'refleksi', '$kelas', '" . date('Y-m-d H:i:s') . "', '$_GET[id_journal]')";
      $coba = mysql_query($insert_query) or die(mysql_error());

      if ($coba) {
        $cek_pertanyaan = mysql_fetch_array(mysql_query("SELECT pertanyaan FROM rb_pertanyaan_penilaian WHERE id_pertanyaan_penilaian='$pertanyaan'"));
        if ($bintang != 3) {
          $is_tepat_waktu = (strpos(strtolower($cek_pertanyaan['pertanyaan']), 'tepat waktu') !== false);
          
          if ($is_tepat_waktu) {
              $poin_kegiatan = mysql_fetch_array(mysql_query("SELECT id_poin, poin FROM rb_master_poin_kinerja WHERE nama_kegiatan LIKE '%tepat%waktu%' LIMIT 1"));
          } else {
              $poin_kegiatan = mysql_fetch_array(mysql_query("SELECT id_poin, poin FROM rb_master_poin_kinerja WHERE nama_kegiatan LIKE '%favorit%' LIMIT 1"));
          }

          if ($poin_kegiatan) {
            $id_poin = $poin_kegiatan['id_poin'];
            $nilai_poin = ($bintang > 3) ? $poin_kegiatan['poin'] : -$poin_kegiatan['poin'];
            
            $ta = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif = 'Ya' OR aktif = 'Y' LIMIT 1"));
            if (!$ta) {
              $ta = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
            }
            $id_tahun_akademik = $ta['id_tahun_akademik'];
            
            $nip_guru = $guru['users'];
            $tgl_sekarang = date('Y-m-d H:i:s');
            $id_journal_val = $_GET['id_journal'];
            
            mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, status_approval, created_at) VALUES ('$nip_guru', '$id_poin', '$nilai_poin', '$id_tahun_akademik', '$id_journal_val', 'Approved', '$tgl_sekarang')");
          }
        }
      }
    }
  }
  $redirect_url = "index.php?view=home&act=detailpembelajaran&kodejdwl={$_GET['kodejdwl']}&tanggal={$_GET['tanggal']}&jam_ke={$_GET['jam_ke']}&idtopic={$_GET['idtopic']}&id_journal={$_GET['id_journal']}";
  echo "<script>
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Berhasil!',
      text: 'Sukses simpan jawaban penilaian refleksi.',
      icon: 'success',
      confirmButtonColor: '#3c8dbc',
      confirmButtonText: 'OK'
    }).then(function() {
      window.location.href = '$redirect_url';
    });
  } else {
    alert('Sukses Simpan Jawaban Penilaian refleksi...');
    window.location.href = '$redirect_url';
  }
  </script>";
}
?>

<!-- 2. KARTU PERTANYAAN REFLEKSI -->
<div class="col-xs-12" style="margin-bottom: 20px;">
  <div class="refleksi-card">
    <div class="refleksi-card-header">
      <h4 class="refleksi-title"><i class="fa fa-star text-warning"></i> Pertanyaan Refleksi Siswa</h4>
      <span class="refleksi-subtitle">Isi penilaian refleksi pembelajaran hari ini</span>
    </div>
    <div class="refleksi-card-body">
      <form action="" method="POST">
        <?php
        $t = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa where nisn='$_SESSION[id]'"));
        $tampil = mysql_query("SELECT * FROM rb_pertanyaan_penilaian where status='refleksi' ORDER BY id_pertanyaan_penilaian DESC");
        $no = 1;
        $sudah_isi_semua = true;

        while ($r = mysql_fetch_array($tampil)) {
          $jwb = mysql_fetch_array(mysql_query("SELECT * FROM rb_pertanyaan_penilaian_jawab WHERE nisn='$_SESSION[id]' AND id_pertanyaan_penilaian='$r[id_pertanyaan_penilaian]' AND status='refleksi' AND kode_kelas='$t[kode_kelas]' AND id_journal='$_GET[id_journal]'"));

          $is_answered = !empty($jwb['jawaban']);
          if (!$is_answered) $sudah_isi_semua = false;
        ?>
          <div class="refleksi-item-card <?= $is_answered ? 'answered' : '' ?>">
            <div class="refleksi-num"><?= $no ?></div>
            <div class="refleksi-content">
              <div class="refleksi-question"><?= htmlspecialchars($r['pertanyaan']) ?></div>
              
              <input type="hidden" value="<?= $t['kode_kelas'] ?>" name="kelas<?= $no ?>">
              <input type="hidden" value="<?= $r['id_pertanyaan_penilaian'] ?>" name="id<?= $no ?>">
              
              <div class="refleksi-input-wrapper">
                <?php if ($is_answered): ?>
                  <div class="refleksi-answered-badge">
                    <i class="fa fa-check-circle text-success"></i> Jawaban: <strong><?= htmlspecialchars($jwb['jawaban']) ?></strong>
                  </div>
                <?php else: ?>
                  <select class="form-control refleksi-select" name="jawab<?= $no ?>" required>
                    <option value="" disabled selected>- Pilih Rating -</option>
                    <?php
                    $rating_query = mysql_query("SELECT * FROM rb_rating");
                    while ($rating = mysql_fetch_array($rating_query)) {
                      $stars = str_repeat('⭐', $rating['bintang']);
                      echo "<option value='{$rating['kesan']}'>$stars - {$rating['kesan']}</option>";
                    }
                    ?>
                  </select>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php
          $no++;
        }
        ?>

        <?php if (!$sudah_isi_semua): ?>
          <div style="margin-top: 15px;">
            <button type="submit" name="submit" class="btn btn-primary btn-block btn-lg" style="border-radius: 10px; font-weight: 700; box-shadow: 0 4px 12px rgba(60, 141, 188, 0.3);">
              <i class="fa fa-paper-plane"></i> Simpan Semua Jawaban
            </button>
          </div>
        <?php else: ?>
          <div class="alert alert-success text-center" style="border-radius: 10px; margin-top: 15px; margin-bottom: 0;">
            <i class="fa fa-check-circle fa-lg"></i> Terima kasih, Anda telah mengisi seluruh pertanyaan refleksi pembelajaran ini.
          </div>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<!-- 3. KARTU FORUM DISKUSI -->
<div class="col-xs-12" style="margin-bottom: 60px;">
  <div class="forum-card">
    <?php
    $topic = mysql_fetch_array(mysql_query("SELECT * FROM rb_forum_topic a 
                                    JOIN rb_jadwal_pelajaran b ON a.kodejdwl=b.kodejdwl
                                    JOIN rb_guru c ON b.nip=c.nip where a.id_forum_topic='$_GET[idtopic]'"));

    if (isset($_GET['deletekomentar'])) {
      mysql_query("DELETE FROM rb_forum_komentar where id_forum_komentar='$_GET[deletekomentar]' AND id_forum_topic='$_GET[idtopic]'");
      $kodejdwl = $_GET['kodejdwl'];
      $tanggal = $_GET['tanggal'];
      $jam_ke = $_GET['jam_ke'];
      $idtopic = $_GET['idtopic'];
      $id_journal = $_GET['id_journal'];
      echo "<script>document.location='index.php?view=home&act=detailpembelajaran&kodejdwl=$kodejdwl&tanggal=$tanggal&jam_ke=$jam_ke&idtopic=$idtopic&id_journal=$id_journal';</script>";
    }
    ?>

    <div class="forum-card-header">
      <h4 class="forum-title"><i class="fa fa-comments text-success"></i> Topic Forum: <?= htmlspecialchars($topic['judul_topic']) ?></h4>
    </div>

    <div class="forum-card-body">
      <!-- Main Topic Message -->
      <div class="forum-main-topic">
        <div class="forum-avatar">
          <?php if (trim($topic['foto']) == ''): ?>
            <img src="foto_siswa/no-image.jpg" alt="Guru">
          <?php else: ?>
            <img src="foto_pegawai/<?= $topic['foto'] ?>" alt="Guru">
          <?php endif; ?>
        </div>
        <div class="forum-body-content">
          <div class="forum-meta">
            <span class="forum-author"><?= htmlspecialchars($topic['nama_guru']) ?> <span class="badge bg-blue">Guru</span></span>
            <span class="forum-time"><i class="fa fa-clock-o"></i> <?= $topic['waktu'] ?> WIB</span>
          </div>
          <div class="forum-text">
            <?= nl2br(htmlspecialchars($topic['isi_topic'])) ?>
          </div>
        </div>
      </div>

      <hr style="margin: 15px 0; border-color: #f1f2f6;">

      <!-- Comments Stream -->
      <div class="forum-comments-list">
        <?php
        $komentar = mysql_query("SELECT * FROM rb_forum_komentar a 
                                LEFT JOIN rb_siswa b ON a.nisn_nip=b.nisn
                                WHERE a.id_forum_topic='$_GET[idtopic]' 
                                ORDER BY a.id_forum_komentar ASC");
        while ($k = mysql_fetch_array($komentar)) {
          $is_guru = empty($k['nama']);
        ?>
          <div class="comment-item <?= $is_guru ? 'comment-guru' : 'comment-siswa' ?>">
            <div class="comment-avatar">
              <?php if ($is_guru): ?>
                <img src="<?= (trim($topic['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_pegawai/' . $topic['foto'] ?>" alt="User">
              <?php else: ?>
                <img src="<?= (trim($k['foto']) == '') ? 'foto_siswa/no-image.jpg' : 'foto_siswa/' . $k['foto'] ?>" alt="User">
              <?php endif; ?>
            </div>
            <div class="comment-bubble">
              <div class="comment-header">
                <span class="comment-author">
                  <?= $is_guru ? htmlspecialchars($topic['nama_guru']) . ' <span class="badge bg-blue">Guru</span>' : htmlspecialchars($k['nama']) . ' <span class="badge bg-green">Siswa</span>' ?>
                </span>
                <span class="comment-actions">
                  <small class="text-muted"><i class="fa fa-clock-o"></i> <?= $k['waktu_komentar'] ?> WIB</small>
                  <?php if (!$is_guru && $k['nisn_nip'] == $_SESSION['id']): ?>
                    <a href="index.php?view=home&act=detailpembelajaran&kodejdwl=<?= $_GET['kodejdwl'] ?>&tanggal=<?= $_GET['tanggal'] ?>&jam_ke=<?= $_GET['jam_ke'] ?>&idtopic=<?= $_GET['idtopic'] ?>&id_journal=<?= $_GET['id_journal'] ?>&deletekomentar=<?= $k['id_forum_komentar'] ?>" class="text-danger" title="Hapus Komentar" onclick="return confirmDeleteKomentar(event, this.href);">
                      <i class="fa fa-trash" style="margin-left: 6px;"></i>
                    </a>
                  <?php endif; ?>
                </span>
              </div>
              <div class="comment-text">
                <?= nl2br(htmlspecialchars($k['isi_komentar'])) ?>
              </div>
            </div>
          </div>
        <?php } ?>
      </div>

      <!-- Add Comment Form -->
      <form action="" method="POST" style="margin-top: 15px;">
        <div class="input-group">
          <input type="text" class="form-control" name="a" placeholder="Tuliskan komentar atau pertanyaan..." required style="border-radius: 8px 0 0 8px; height: 42px;">
          <span class="input-group-btn">
            <button type="submit" name="komentar" class="btn btn-success" style="border-radius: 0 8px 8px 0; height: 42px; padding: 0 20px;">
              <i class="fa fa-paper-plane"></i> Kirim
            </button>
          </span>
        </div>
      </form>

      <?php
      if (isset($_POST['komentar'])) {
        $waktu = date("Y-m-d H:i:s");
        $isi_komentar = mysql_real_escape_string($_POST['a']);
        mysql_query("INSERT INTO rb_forum_komentar VALUES(NULL,'$_GET[idtopic]','$_SESSION[id]','$isi_komentar','$waktu')");
        $kodejdwl = $_GET['kodejdwl'];
        $tanggal = $_GET['tanggal'];
        $jam_ke = $_GET['jam_ke'];
        $idtopic = $_GET['idtopic'];
        $id_journal = $_GET['id_journal'];
        echo "<script>document.location='index.php?view=home&act=detailpembelajaran&kodejdwl=$kodejdwl&tanggal=$tanggal&jam_ke=$jam_ke&idtopic=$idtopic&id_journal=$id_journal';</script>";
      }
      ?>
    </div>
  </div>
</div>

<script>
function confirmDeleteKomentar(e, href) {
  if (e) {
    if (e.preventDefault) e.preventDefault();
    if (e.stopPropagation) e.stopPropagation();
  }
  var url = href || (e && e.currentTarget ? e.currentTarget.href : '');

  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Hapus Komentar?',
      text: 'Komentar yang dihapus tidak dapat dikembalikan!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#6c757d',
      confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus',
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
  } else {
    if (confirm('Hapus komentar ini?')) {
      window.location.href = url;
    }
  }
  return false;
}
</script>

<!-- STYLES EKSKLUSIF & MODERN FOR DETAIL PEMBELAJARAN -->
<style>
.pembelajaran-card, .refleksi-card, .forum-card {
  background: #ffffff;
  border-radius: 14px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
  border: 1px solid #eef2f5;
  overflow: hidden;
  transition: all 0.2s ease;
}

.pembelajaran-card-header {
  background: linear-gradient(135deg, #3c8dbc 0%, #2980b9 100%);
  color: #ffffff;
  padding: 16px 20px;
}

.pembelajaran-header-badge {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  background: rgba(255, 255, 255, 0.2);
  display: inline-block;
  padding: 3px 8px;
  border-radius: 6px;
  margin-bottom: 6px;
}

.pembelajaran-title {
  margin: 0 0 6px 0;
  font-size: 18px;
  font-weight: 700;
  line-height: 1.3;
}

.pembelajaran-submeta {
  font-size: 13px;
  opacity: 0.9;
}

.pembelajaran-card-body {
  padding: 18px 20px;
}

.info-block {
  margin-bottom: 16px;
}
.info-block:last-child {
  margin-bottom: 0;
}

.info-label {
  font-size: 12px;
  text-transform: uppercase;
  color: #7f8c8d;
  letter-spacing: 0.5px;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.info-content {
  font-size: 14px;
  color: #2c3e50;
  line-height: 1.5;
  background: #f8fafc;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid #e9ecef;
}

/* Refleksi Card Styling */
.refleksi-card-header {
  padding: 16px 20px 12px 20px;
  border-bottom: 1px solid #f1f2f6;
}

.refleksi-title {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: #2c3e50;
}

.refleksi-subtitle {
  font-size: 12px;
  color: #95a5a6;
}

.refleksi-card-body {
  padding: 16px 20px;
}

.refleksi-item-card {
  display: flex;
  gap: 14px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 12px 14px;
  margin-bottom: 12px;
  transition: border-color 0.2s ease;
}

.refleksi-item-card.answered {
  background: #f0fff4;
  border-color: #c6f6d5;
}

.refleksi-num {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #3c8dbc;
  color: #fff;
  font-weight: 700;
  font-size: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.refleksi-item-card.answered .refleksi-num {
  background: #38a169;
}

.refleksi-content {
  flex: 1;
}

.refleksi-question {
  font-size: 14px;
  font-weight: 600;
  color: #2d3748;
  margin-bottom: 8px;
}

.refleksi-select {
  border-radius: 8px !important;
  border: 1px solid #cbd5e0;
  height: 38px;
  font-size: 13px;
  width: 100% !important;
  max-width: 100%;
}

.refleksi-answered-badge {
  font-size: 13px;
  color: #276749;
  background: #e6fffa;
  padding: 6px 12px;
  border-radius: 8px;
  display: inline-block;
}

/* Forum Discussion Styling */
.forum-card-header {
  padding: 16px 20px;
  border-bottom: 1px solid #f1f2f6;
  background: #fafbfc;
}

.forum-title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #2d3748;
}

.forum-card-body {
  padding: 16px 20px;
}

.forum-main-topic {
  display: flex;
  gap: 12px;
}

.forum-avatar img, .comment-avatar img {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
}

.forum-body-content {
  flex: 1;
}

.forum-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}

.forum-author {
  font-weight: 700;
  font-size: 14px;
  color: #2b6cb0;
}

.forum-time {
  font-size: 11px;
  color: #a0aec0;
}

.forum-text {
  font-size: 13px;
  color: #4a5568;
  background: #edf2f7;
  padding: 10px 12px;
  border-radius: 10px;
}

.comment-item {
  display: flex;
  gap: 10px;
  margin-bottom: 12px;
}

.comment-bubble {
  flex: 1;
  background: #f7fafc;
  border: 1px solid #edf2f7;
  padding: 8px 12px;
  border-radius: 10px;
}

.comment-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
  font-size: 12px;
}

.comment-author {
  font-weight: 600;
  color: #2d3748;
}

.comment-text {
  font-size: 13px;
  color: #4a5568;
}

@media (max-width: 767px) {
  .pembelajaran-card-body, .refleksi-card-body, .forum-card-body {
    padding: 12px;
  }
  .refleksi-item-card {
    padding: 10px;
  }
}
</style>
<?php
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