<style>
  .simple-card {
    background: #fff;
    border-radius: 4px;
    border: 1px solid #e5e7eb;
    margin-bottom: 20px;
  }
  .simple-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid #f0f2f5;
  }
  .simple-card-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: #333;
  }
  .simple-card-link {
    font-size: 12px;
    color: #3c8dbc;
  }
  .simple-list {
    list-style: none;
    margin: 0;
    padding: 0;
  }
  .simple-list-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 16px;
    border-bottom: 1px solid #f5f6f8;
  }
  .simple-list-item:last-child {
    border-bottom: none;
  }
  .simple-item-main {
    min-width: 0;
    flex: 1;
  }
  .simple-item-title {
    font-size: 13px;
    font-weight: 600;
    color: #222;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .simple-item-sub {
    font-size: 12px;
    color: #888;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .simple-item-meta {
    font-size: 12px;
    color: #888;
    white-space: nowrap;
  }
  .simple-poin-pos {
    font-size: 13px;
    font-weight: 600;
    color: #00a65a;
    white-space: nowrap;
  }
  .simple-poin-neg {
    font-size: 13px;
    font-weight: 600;
    color: #dd4b39;
    white-space: nowrap;
  }
</style>

<section class="col-lg-7 connectedSortable">
  <div class="simple-card">
    <div class="simple-card-header">
      <h3 class="simple-card-title">Aktivitas Pembelajaran Terbaru</h3>
      <a href="index.php?view=aktivitaspembelajaran" class="simple-card-link">Lihat semua</a>
    </div>
    <ul class="simple-list">
      <?php
      $q_aktivitas = mysql_query("
        SELECT j.id_journal, j.tanggal, j.materi,
               g.nama_guru, k.nama_kelas
        FROM rb_journal_list j
        LEFT JOIN rb_jadwal_pelajaran jp ON j.kodejdwl = jp.kodejdwl
        LEFT JOIN rb_guru g ON jp.nip = g.nip
        LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
        ORDER BY j.waktu_input DESC, j.id_journal DESC
        LIMIT 5
      ");
      if ($q_aktivitas && mysql_num_rows($q_aktivitas) > 0) {
        while ($akt = mysql_fetch_array($q_aktivitas)) {
          $materi = !empty($akt['materi']) ? htmlspecialchars($akt['materi']) : '-';
          $guru_nama = !empty($akt['nama_guru']) ? htmlspecialchars($akt['nama_guru']) : '-';
          $kelas = !empty($akt['nama_kelas']) ? htmlspecialchars($akt['nama_kelas']) : '';
          $tgl = !empty($akt['tanggal']) ? date('d/m/Y', strtotime($akt['tanggal'])) : '-';
          $sub = $guru_nama . ($kelas !== '' ? " &middot; {$kelas}" : '');
          echo "<li class='simple-list-item'>
                  <div class='simple-item-main'>
                    <div class='simple-item-title'>{$materi}</div>
                    <div class='simple-item-sub'>{$sub}</div>
                  </div>
                  <div class='simple-item-meta'>{$tgl}</div>
                </li>";
        }
      } else {
        echo "<li class='simple-list-item'><span class='simple-item-sub'>Belum ada aktivitas pembelajaran.</span></li>";
      }
      ?>
    </ul>
  </div>
</section>

<section class="col-lg-5 connectedSortable">
  <div class="simple-card">
    <div class="simple-card-header">
      <h3 class="simple-card-title">Point Guru Terbaru</h3>
      <a href="index.php?view=rekapkinerjaguru" class="simple-card-link">Lihat rekap</a>
    </div>
    <ul class="simple-list">
      <?php
      $q_poin = mysql_query("
        SELECT p.id, p.nip, p.nilai_poin,
               g.nama_guru, m.nama_kegiatan
        FROM rb_guru_poin_kinerja p
        LEFT JOIN rb_guru g ON p.nip = g.nip
        LEFT JOIN rb_master_poin_kinerja m ON p.id_poin = m.id_poin
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT 5
      ");
      if ($q_poin && mysql_num_rows($q_poin) > 0) {
        while ($pn = mysql_fetch_array($q_poin)) {
          $guru_pn = !empty($pn['nama_guru']) ? htmlspecialchars($pn['nama_guru']) : htmlspecialchars($pn['nip']);
          $keg = !empty($pn['nama_kegiatan']) ? htmlspecialchars($pn['nama_kegiatan']) : '-';
          $nilai = intval($pn['nilai_poin']);
          $cls = ($nilai >= 0) ? 'simple-poin-pos' : 'simple-poin-neg';
          $nilai_txt = ($nilai > 0) ? '+' . $nilai : (string)$nilai;
          echo "<li class='simple-list-item'>
                  <div class='simple-item-main'>
                    <div class='simple-item-title'>{$guru_pn}</div>
                    <div class='simple-item-sub'>{$keg}</div>
                  </div>
                  <div class='{$cls}'>{$nilai_txt}</div>
                </li>";
        }
      } else {
        echo "<li class='simple-list-item'><span class='simple-item-sub'>Belum ada data poin guru.</span></li>";
      }
      ?>
    </ul>
  </div>
</section>
