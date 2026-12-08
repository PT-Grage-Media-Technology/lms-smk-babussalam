<?php
/**
 * Menu Kurikulum: Galeri & Download Foto Kegiatan Guru (rb_journal_list)
 * Menampilkan seluruh dokumentasi foto kegiatan mengajar guru dengan filter lengkap,
 * preview lightbox, serta download satuan maupun massal (.ZIP).
 */

// Otorisasi ketat (Kurikulum / Admin / Kepala)
$level_akses = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$boleh_akses = (
    $level_akses === 'superuser' ||
    $level_akses === 'admin' ||
    $level_akses === 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true)
);
if (!$boleh_akses) {
    echo "<script>document.location='index.php';</script>";
    exit;
}

// ================= AMBIL DATA REFERENSI FILTER =================
$q_ta_latest = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
$d_ta_latest = $q_ta_latest ? mysql_fetch_assoc($q_ta_latest) : null;
$default_ta  = $d_ta_latest ? $d_ta_latest['id_tahun_akademik'] : '';

// Filter input (jika belum pernah submit filter, default ke tahun akademik aktif terbaru)
$has_submitted = isset($_GET['filter']) || isset($_GET['tahun']) || isset($_GET['guru']) || isset($_GET['kelas']) || isset($_GET['mapel']) || isset($_GET['tgl_dari']) || isset($_GET['tgl_sampai']) || isset($_GET['cari']);
$filter_tahun  = isset($_GET['tahun']) ? mysql_real_escape_string(trim($_GET['tahun'])) : ($has_submitted ? '' : $default_ta);
$filter_guru   = isset($_GET['guru']) ? mysql_real_escape_string(trim($_GET['guru'])) : '';
$filter_kelas  = isset($_GET['kelas']) ? mysql_real_escape_string(trim($_GET['kelas'])) : '';
$filter_mapel  = isset($_GET['mapel']) ? mysql_real_escape_string(trim($_GET['mapel'])) : '';
$filter_dari   = isset($_GET['tgl_dari']) ? mysql_real_escape_string(trim($_GET['tgl_dari'])) : '';
$filter_sampai = isset($_GET['tgl_sampai']) ? mysql_real_escape_string(trim($_GET['tgl_sampai'])) : '';
$filter_cari   = isset($_GET['cari']) ? mysql_real_escape_string(trim($_GET['cari'])) : '';

// Pagination
$per_page = 24;
$page     = isset($_GET['hal']) && (int)$_GET['hal'] > 0 ? (int)$_GET['hal'] : 1;
$offset   = ($page - 1) * $per_page;

// ================= BANGUN QUERY FILTER =================
$img_ext_sql = "LOWER(SUBSTRING_INDEX(jl.file, '.', -1)) IN ('jpg','jpeg','png','gif','webp','jfif','bmp','heic','avif')";
$where = array(
    "jl.file IS NOT NULL",
    "TRIM(jl.file) != ''",
    $img_ext_sql
);

if ($filter_tahun !== '') {
    $where[] = "jp.id_tahun_akademik = '$filter_tahun'";
}
if ($filter_guru !== '') {
    $where[] = "(jp.nip = '$filter_guru' OR jl.users = '$filter_guru')";
}
if ($filter_kelas !== '') {
    $where[] = "jp.kode_kelas = '$filter_kelas'";
}
if ($filter_mapel !== '') {
    $where[] = "jp.kode_pelajaran = '$filter_mapel'";
}
if ($filter_dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_dari)) {
    $where[] = "jl.tanggal >= '$filter_dari'";
}
if ($filter_sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_sampai)) {
    $where[] = "jl.tanggal <= '$filter_sampai'";
}
if ($filter_cari !== '') {
    $where[] = "(jl.materi LIKE '%$filter_cari%' OR jl.tujuan_pembelajaran LIKE '%$filter_cari%' OR g.nama_guru LIKE '%$filter_cari%' OR k.nama_kelas LIKE '%$filter_cari%' OR mp.namamatapelajaran LIKE '%$filter_cari%')";
}

$where_sql = implode(' AND ', $where);

$base_from_sql = "
    FROM rb_journal_list jl
    LEFT JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
    LEFT JOIN rb_guru g ON jp.nip = g.nip
    LEFT JOIN rb_guru g2 ON jl.users = g2.nip
    LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
    LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
    WHERE $where_sql
";

// Statistik KPI
$q_stats = mysql_query("
    SELECT COUNT(*) AS total_foto,
           COUNT(DISTINCT COALESCE(jp.nip, jl.users)) AS total_guru,
           COUNT(DISTINCT jp.kode_kelas) AS total_kelas
    $base_from_sql
");
$stats       = $q_stats ? mysql_fetch_assoc($q_stats) : array('total_foto' => 0, 'total_guru' => 0, 'total_kelas' => 0);
$total_foto  = (int)$stats['total_foto'];
$total_guru  = (int)$stats['total_guru'];
$total_kelas = (int)$stats['total_kelas'];
$total_pages = max(1, (int)ceil($total_foto / $per_page));
if ($page > $total_pages) {
    $page   = $total_pages;
    $offset = ($page - 1) * $per_page;
}

// Ambil data halaman aktif
$q_photos = mysql_query("
    SELECT jl.id_journal, jl.kodejdwl, jl.tanggal, jl.hari, jl.jam_ke, jl.sampai_jam_ke,
           jl.materi, jl.tujuan_pembelajaran, jl.file, jl.waktu_input,
           COALESCE(g.nama_guru, g2.nama_guru, jl.users, '-') AS nama_guru,
           COALESCE(k.nama_kelas, '-') AS nama_kelas,
           COALESCE(mp.namamatapelajaran, '-') AS nama_mapel
    $base_from_sql
    ORDER BY jl.tanggal DESC, jl.id_journal DESC
    LIMIT $offset, $per_page
");

// Query string untuk pagination & download ZIP semua
$filter_params = array(
    'tahun'      => $filter_tahun,
    'guru'       => $filter_guru,
    'kelas'      => $filter_kelas,
    'mapel'      => $filter_mapel,
    'tgl_dari'   => $filter_dari,
    'tgl_sampai' => $filter_sampai,
    'cari'       => $filter_cari,
    'filter'     => '1'
);
$zip_all_url = 'download_foto_kegiatan_zip.php?mode=all&' . http_build_query($filter_params);
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<style>
  /* TomSelect Integration (Single Clean Border, No Bootstrap Double Box) */
  .fk-filter-group .ts-wrapper {
    border: none !important;
    padding: 0 !important;
    height: auto !important;
    background: transparent !important;
    box-shadow: none !important;
    width: 100%;
  }
  .fk-filter-group .ts-wrapper.single .ts-control {
    min-height: 34px;
    height: 34px;
    padding: 6px 28px 6px 10px;
    font-size: 12px;
    line-height: 1.4;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    background: #ffffff;
    box-shadow: none;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    overflow: hidden;
  }
  .fk-filter-group .ts-wrapper.single .ts-control > .item {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
  }
  .fk-filter-group .ts-wrapper.single .ts-control > input {
    min-width: 0;
    font-size: 12px;
    margin: 0 !important;
  }
  .fk-filter-group .ts-wrapper.single.focus .ts-control {
    border-color: #3c8dbc;
    box-shadow: 0 0 0 2px rgba(60, 141, 188, 0.15);
  }
  .fk-filter-group .ts-dropdown {
    font-size: 12px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    z-index: 1050;
    margin-top: 3px;
  }
  .fk-filter-group .ts-dropdown .option {
    padding: 7px 10px;
  }
  .fk-filter-group .ts-dropdown .active {
    background-color: #eff6ff;
    color: #1e3a8a;
  }
  .fk-header-box {
    padding: 16px 18px !important;
    border-bottom: 1px solid #e5e9f0 !important;
  }
  .fk-header-box:before,
  .fk-header-box:after {
    display: none !important;
  }
  .fk-top-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .fk-title {
    margin: 0 !important;
    font-size: 18px;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .fk-top-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .fk-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 16px;
  }
  .fk-kpi-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .fk-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: #fff;
    flex-shrink: 0;
  }
  .fk-kpi-val {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }
  .fk-kpi-lbl {
    font-size: 12px;
    color: #64748b;
  }
  .fk-filter-panel {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px;
    margin-bottom: 16px;
  }
  .fk-filter-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
  }
  .fk-filter-group label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .fk-filter-group .form-control {
    height: 34px;
    font-size: 12px;
    border-radius: 5px;
    border-color: #cbd5e1;
  }
  .fk-filter-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 8px;
  }
  .fk-bulk-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 14px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    margin-bottom: 16px;
  }
  .fk-gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
  }
  .fk-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
    position: relative;
  }
  .fk-card:hover {
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    border-color: #93c5fd;
  }
  .fk-card.is-selected {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
  }
  .fk-thumb-wrap {
    position: relative;
    width: 100%;
    height: 170px;
    background: #f1f5f9;
    overflow: hidden;
    cursor: pointer;
  }
  .fk-thumb-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.25s ease;
  }
  .fk-thumb-wrap:hover img {
    transform: scale(1.04);
  }
  .fk-thumb-missing {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    font-size: 12px;
    gap: 6px;
  }
  .fk-check-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    z-index: 5;
    background: rgba(255, 255, 255, 0.92);
    padding: 4px 7px;
    border-radius: 5px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    cursor: pointer;
  }
  .fk-check-badge input {
    margin: 0;
    width: 16px;
    height: 16px;
    cursor: pointer;
  }
  .fk-date-badge {
    position: absolute;
    bottom: 8px;
    right: 8px;
    background: rgba(15, 23, 42, 0.78);
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 4px;
  }
  .fk-card-body {
    padding: 12px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .fk-guru-name {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .fk-meta-line {
    font-size: 12px;
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .fk-materi-text {
    font-size: 11px;
    color: #64748b;
    margin-top: 4px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 30px;
  }
  .fk-card-footer {
    padding: 8px 12px;
    border-top: 1px solid #f1f5f9;
    background: #fafafa;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
  }
  .fk-card-footer .btn {
    flex: 1;
    font-size: 11px;
    font-weight: 600;
    padding: 5px 8px;
  }
  .fk-pagination-wrap {
    margin-top: 20px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  @media (max-width: 1199px) {
    .fk-gallery-grid { grid-template-columns: repeat(3, 1fr); }
    .fk-filter-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 767px) {
    .fk-kpi-grid { grid-template-columns: 1fr; }
    .fk-filter-grid { grid-template-columns: 1fr; }
    .fk-gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .fk-top-actions { width: 100%; }
    .fk-top-actions .btn { flex: 1 1 auto; }
  }
  @media (max-width: 480px) {
    .fk-gallery-grid { grid-template-columns: 1fr; }
  }
</style>

<div class="col-xs-12">
  <div class="box box-primary">
    <div class="box-header fk-header-box">
      <div class="fk-top-row">
        <h3 class="fk-title">
          <i class="fa fa-camera text-primary"></i> Foto Kegiatan Guru (Journal KBM)
        </h3>
        <div class="fk-top-actions">
          <?php if ($total_foto > 0) { ?>
            <button type="button" id="btnDownloadAllZip" class="btn btn-success btn-sm" style="font-weight:600; height:34px; padding:6px 14px;">
              <i class="fa fa-file-archive-o"></i> Download Semua Foto (<?php echo number_format($total_foto); ?>) (.ZIP)
            </button>
          <?php } ?>
        </div>
      </div>
    </div>

    <div class="box-body">
      <!-- KPI Summary -->
      <div class="fk-kpi-grid">
        <div class="fk-kpi-card">
          <div class="fk-kpi-icon" style="background:#3c8dbc;"><i class="fa fa-picture-o"></i></div>
          <div>
            <div class="fk-kpi-val"><?php echo number_format($total_foto); ?></div>
            <div class="fk-kpi-lbl">Total Foto Kegiatan</div>
          </div>
        </div>
        <div class="fk-kpi-card">
          <div class="fk-kpi-icon" style="background:#00a65a;"><i class="fa fa-users"></i></div>
          <div>
            <div class="fk-kpi-val"><?php echo number_format($total_guru); ?></div>
            <div class="fk-kpi-lbl">Guru Mengunggah Foto</div>
          </div>
        </div>
        <div class="fk-kpi-card">
          <div class="fk-kpi-icon" style="background:#f39c12;"><i class="fa fa-building-o"></i></div>
          <div>
            <div class="fk-kpi-val"><?php echo number_format($total_kelas); ?></div>
            <div class="fk-kpi-lbl">Kelas Tercatat</div>
          </div>
        </div>
      </div>

      <!-- Filter Panel -->
      <form method="GET" action="index.php" class="fk-filter-panel">
        <input type="hidden" name="view" value="download_foto_kegiatan">
        <input type="hidden" name="filter" value="1">
        <div class="fk-filter-grid">
          <div class="fk-filter-group">
            <label>Tahun Akademik</label>
            <select name="tahun" id="fkFilterTahun" class="fk-tom-select" data-placeholder="-- Semua Tahun Akademik --">
              <option value="">-- Semua Tahun Akademik --</option>
              <?php
              $q_ta = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
              while ($ta = mysql_fetch_assoc($q_ta)) {
                  $sel = ($filter_tahun == $ta['id_tahun_akademik']) ? 'selected' : '';
                  echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
              }
              ?>
            </select>
          </div>

          <div class="fk-filter-group">
            <label>Guru</label>
            <select name="guru" id="fkFilterGuru" class="fk-tom-select" data-placeholder="-- Semua Guru --">
              <option value="">-- Semua Guru --</option>
              <?php
              $q_gr = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' GROUP BY nip ORDER BY nama_guru ASC");
              while ($gr = mysql_fetch_assoc($q_gr)) {
                  $sel = ($filter_guru == $gr['nip']) ? 'selected' : '';
                  echo "<option value='" . htmlspecialchars($gr['nip']) . "' $sel>" . htmlspecialchars($gr['nama_guru']) . "</option>";
              }
              ?>
            </select>
          </div>

          <div class="fk-filter-group">
            <label>Kelas</label>
            <select name="kelas" id="fkFilterKelas" class="fk-tom-select" data-placeholder="-- Semua Kelas --">
              <option value="">-- Semua Kelas --</option>
              <?php
              $q_kl = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
              while ($kl = mysql_fetch_assoc($q_kl)) {
                  $sel = ($filter_kelas == $kl['kode_kelas']) ? 'selected' : '';
                  echo "<option value='" . htmlspecialchars($kl['kode_kelas']) . "' $sel>" . htmlspecialchars($kl['nama_kelas']) . "</option>";
              }
              ?>
            </select>
          </div>

          <div class="fk-filter-group">
            <label>Mata Pelajaran</label>
            <select name="mapel" id="fkFilterMapel" class="fk-tom-select" data-placeholder="-- Semua Mapel --">
              <option value="">-- Semua Mapel --</option>
              <?php
              $q_mp = mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
              while ($mp = mysql_fetch_assoc($q_mp)) {
                  $sel = ($filter_mapel == $mp['kode_pelajaran']) ? 'selected' : '';
                  echo "<option value='" . htmlspecialchars($mp['kode_pelajaran']) . "' $sel>" . htmlspecialchars($mp['namamatapelajaran']) . "</option>";
              }
              ?>
            </select>
          </div>

          <div class="fk-filter-group">
            <label>Tanggal Mulai</label>
            <input type="date" name="tgl_dari" class="form-control" value="<?php echo htmlspecialchars($filter_dari); ?>">
          </div>

          <div class="fk-filter-group">
            <label>Tanggal Sampai</label>
            <input type="date" name="tgl_sampai" class="form-control" value="<?php echo htmlspecialchars($filter_sampai); ?>">
          </div>

          <div class="fk-filter-group">
            <label>Cari Materi / Guru / Kelas</label>
            <input type="text" name="cari" class="form-control" placeholder="Ketik kata kunci..." value="<?php echo htmlspecialchars($filter_cari); ?>">
          </div>

          <div class="fk-filter-group fk-filter-actions">
            <button type="submit" class="btn btn-primary btn-sm" style="height:34px; font-weight:600; flex:1;">
              <i class="fa fa-filter"></i> Filter
            </button>
            <a href="index.php?view=download_foto_kegiatan" class="btn btn-default btn-sm" style="height:34px; display:inline-flex; align-items:center; justify-content:center;">
              <i class="fa fa-refresh"></i> Reset
            </a>
          </div>
        </div>
      </form>

      <?php if ($total_foto > 0) { ?>
      <!-- Form Download Terpilih -->
      <form method="POST" action="download_foto_kegiatan_zip.php" id="formDownloadSelected" data-no-sweet="1">
        <input type="hidden" name="mode" value="selected">

        <div class="fk-bulk-bar">
          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <label style="margin:0; cursor:pointer; font-weight:600; color:#1e3a8a; display:inline-flex; align-items:center; gap:6px;">
              <input type="checkbox" id="checkAllPhotos" style="margin:0; width:16px; height:16px;">
              Pilih Semua di Halaman Ini
            </label>
            <span id="selectedPhotoCount" class="label label-primary" style="font-size:11px;">0 dipilih</span>
          </div>
          <div>
            <button type="submit" id="btnDownloadSelected" class="btn btn-primary btn-sm" disabled style="font-weight:600;">
              <i class="fa fa-download"></i> Download Foto Terpilih (.ZIP)
            </button>
          </div>
        </div>

        <!-- Galeri Foto -->
        <div class="fk-gallery-grid">
          <?php
          while ($row = mysql_fetch_assoc($q_photos)) {
              $file_rel = str_replace('\\', '/', ltrim(trim($row['file']), '/'));
              if (stripos($file_rel, 'files/') !== 0) {
                  $file_rel = 'files/' . $file_rel;
              }
              $file_abs    = __DIR__ . '/../' . $file_rel;
              $file_exists = is_file($file_abs);
              $tgl_fmt     = !empty($row['tanggal']) ? date('d M Y', strtotime($row['tanggal'])) : '-';
              $materi_disp = trim($row['materi']) !== '' ? $row['materi'] : ($row['tujuan_pembelajaran'] ?: 'Tidak ada keterangan materi');
          ?>
            <div class="fk-card" data-id="<?php echo (int)$row['id_journal']; ?>">
              <div class="fk-thumb-wrap"
                   data-src="<?php echo $file_exists ? htmlspecialchars($file_rel, ENT_QUOTES) : ''; ?>"
                   data-guru="<?php echo htmlspecialchars($row['nama_guru'], ENT_QUOTES); ?>"
                   data-kelas="<?php echo htmlspecialchars($row['nama_kelas'], ENT_QUOTES); ?>"
                   data-mapel="<?php echo htmlspecialchars($row['nama_mapel'], ENT_QUOTES); ?>"
                   data-tgl="<?php echo htmlspecialchars($tgl_fmt, ENT_QUOTES); ?>"
                   data-materi="<?php echo htmlspecialchars($materi_disp, ENT_QUOTES); ?>"
                   data-download="download_foto_kegiatan_zip.php?mode=single&id=<?php echo (int)$row['id_journal']; ?>">
                <?php if ($file_exists) { ?>
                  <label class="fk-check-badge" title="Pilih foto ini" onclick="event.stopPropagation();">
                    <input type="checkbox" class="fk-photo-check" name="ids[]" value="<?php echo (int)$row['id_journal']; ?>">
                  </label>
                  <img src="<?php echo htmlspecialchars($file_rel, ENT_QUOTES); ?>" alt="Foto Kegiatan" loading="lazy">
                <?php } else { ?>
                  <div class="fk-thumb-missing">
                    <i class="fa fa-image fa-2x"></i>
                    <span>File tidak ditemukan di server</span>
                  </div>
                <?php } ?>
                <span class="fk-date-badge"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($tgl_fmt); ?></span>
              </div>

              <div class="fk-card-body">
                <div class="fk-guru-name" title="<?php echo htmlspecialchars($row['nama_guru']); ?>">
                  <i class="fa fa-user text-primary"></i> <?php echo htmlspecialchars($row['nama_guru']); ?>
                </div>
                <div class="fk-meta-line" title="<?php echo htmlspecialchars($row['nama_kelas'] . ' - ' . $row['nama_mapel']); ?>">
                  <i class="fa fa-bookmark-o text-muted"></i>
                  <b><?php echo htmlspecialchars($row['nama_kelas']); ?></b> &middot; <?php echo htmlspecialchars($row['nama_mapel']); ?>
                </div>
                <div class="fk-materi-text" title="<?php echo htmlspecialchars($materi_disp); ?>">
                  <?php echo htmlspecialchars($materi_disp); ?>
                </div>
              </div>

              <div class="fk-card-footer">
                <?php if ($file_exists) { ?>
                  <button type="button" class="btn btn-default btn-xs btn-preview-foto">
                    <i class="fa fa-search-plus"></i> Lihat
                  </button>
                  <a href="download_foto_kegiatan_zip.php?mode=single&id=<?php echo (int)$row['id_journal']; ?>" class="btn btn-info btn-xs">
                    <i class="fa fa-download"></i> Unduh
                  </a>
                <?php } else { ?>
                  <button type="button" class="btn btn-default btn-xs" disabled>
                    <i class="fa fa-ban"></i> File Hilang
                  </button>
                <?php } ?>
              </div>
            </div>
          <?php } ?>
        </div>
      </form>

      <!-- Pagination -->
      <div class="fk-pagination-wrap">
        <div class="text-muted" style="font-size:12px;">
          Menampilkan <b><?php echo number_format($offset + 1); ?></b> – <b><?php echo number_format(min($offset + $per_page, $total_foto)); ?></b>
          dari <b><?php echo number_format($total_foto); ?></b> foto (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>)
        </div>
        <?php if ($total_pages > 1) { ?>
          <ul class="pagination pagination-sm no-margin">
            <?php
            $base_page_params = array_merge(array('view' => 'download_foto_kegiatan'), $filter_params);
            if ($page > 1) {
                $prev_url = 'index.php?' . http_build_query(array_merge($base_page_params, array('hal' => $page - 1)));
                echo "<li><a href='" . htmlspecialchars($prev_url) . "'>&laquo; Prev</a></li>";
            }
            $start_p = max(1, $page - 2);
            $end_p   = min($total_pages, $page + 2);
            for ($p = $start_p; $p <= $end_p; $p++) {
                $p_url  = 'index.php?' . http_build_query(array_merge($base_page_params, array('hal' => $p)));
                $active = ($p == $page) ? 'active' : '';
                echo "<li class='$active'><a href='" . htmlspecialchars($p_url) . "'>$p</a></li>";
            }
            if ($page < $total_pages) {
                $next_url = 'index.php?' . http_build_query(array_merge($base_page_params, array('hal' => $page + 1)));
                echo "<li><a href='" . htmlspecialchars($next_url) . "'>Next &raquo;</a></li>";
            }
            ?>
          </ul>
        <?php } ?>
      </div>

      <?php } else { ?>
        <div class="alert alert-info text-center" style="margin: 20px 0; padding: 30px;">
          <i class="fa fa-camera fa-3x" style="opacity:0.4; margin-bottom:10px; display:block;"></i>
          <b>Belum ada foto kegiatan guru yang cocok dengan filter ini.</b><br>
          <small>Coba ubah rentang tanggal, tahun akademik, atau klik tombol Reset.</small>
        </div>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Modal Preview Foto -->
<div class="modal fade" id="modalPreviewFoto" tabindex="-1" role="dialog" aria-labelledby="modalPreviewFotoLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalPreviewFotoLabel"><i class="fa fa-picture-o text-primary"></i> Preview Foto Kegiatan</h4>
      </div>
      <div class="modal-body text-center" style="background:#0f172a; padding:12px;">
        <img id="previewFotoImg" src="" alt="Preview" style="max-width:100%; max-height:68vh; border-radius:4px;">
      </div>
      <div class="modal-footer" style="text-align:left; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
        <div id="previewFotoMeta" style="font-size:12px; color:#334155;"></div>
        <div style="display:flex; gap:8px;">
          <a id="previewFotoDownload" href="#" class="btn btn-primary btn-sm"><i class="fa fa-download"></i> Download Foto</a>
          <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  function initTomSelectFilters() {
    if (typeof TomSelect === 'undefined') return;
    var selects = document.querySelectorAll('.fk-tom-select');
    for (var i = 0; i < selects.length; i++) {
      var el = selects[i];
      if (el.tomselect) continue;
      new TomSelect(el, {
        create: false,
        allowEmptyOption: true,
        maxOptions: 500,
        placeholder: el.getAttribute('data-placeholder') || 'Ketik untuk mencari...'
      });
    }
  }

  function initFotoKegiatan() {
    initTomSelectFilters();

    var $ = window.jQuery;
    if (!$) return;

    function syncSelectedState() {
      var checked = $('.fk-photo-check:checked').length;
      $('#selectedPhotoCount').text(checked + ' dipilih');
      $('#btnDownloadSelected').prop('disabled', checked === 0);

      $('.fk-photo-check').each(function() {
        $(this).closest('.fk-card').toggleClass('is-selected', this.checked);
      });

      var totalBoxes = $('.fk-photo-check').length;
      $('#checkAllPhotos').prop('checked', totalBoxes > 0 && checked === totalBoxes);
    }

    $('#checkAllPhotos').off('change').on('change', function() {
      $('.fk-photo-check').prop('checked', this.checked);
      syncSelectedState();
    });

    $(document).off('change', '.fk-photo-check').on('change', '.fk-photo-check', function() {
      syncSelectedState();
    });

    // Preview Modal saat klik gambar atau tombol Lihat
    function openPreview($thumb) {
      var src = $thumb.data('src');
      if (!src) return;
      $('#previewFotoImg').attr('src', src);
      $('#previewFotoMeta').html(
        '<b>' + $thumb.data('guru') + '</b> &middot; ' + $thumb.data('kelas') + ' (' + $thumb.data('mapel') + ')' +
        '<br><span class="text-muted">' + $thumb.data('tgl') + ' &mdash; ' + $thumb.data('materi') + '</span>'
      );
      $('#previewFotoDownload').attr('href', $thumb.data('download'));
      $('#modalPreviewFoto').modal('show');
    }

    $(document).off('click', '.fk-thumb-wrap').on('click', '.fk-thumb-wrap', function(e) {
      if ($(e.target).closest('.fk-check-badge').length > 0) return;
      openPreview($(this));
    });

    $(document).off('click', '.btn-preview-foto').on('click', '.btn-preview-foto', function() {
      var $thumb = $(this).closest('.fk-card').find('.fk-thumb-wrap');
      openPreview($thumb);
    });

    // Konfirmasi Download Semua Foto (.ZIP)
    $('#btnDownloadAllZip').off('click').on('click', function() {
      var total = <?php echo (int)$total_foto; ?>;
      var url   = <?php echo json_encode($zip_all_url); ?>;

      if (window.Swal) {
        Swal.fire({
          title: 'Download Semua Foto Kegiatan?',
          html: 'Sebanyak <b>' + total.toLocaleString('id-ID') + ' foto</b> sesuai filter aktif akan dikemas ke dalam 1 file <b>.ZIP</b> (dikelompokkan per folder nama guru).<br><br><small class="text-muted">Jika jumlah foto banyak, proses pengemasan ZIP membutuhkan beberapa detik.</small>',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#00a65a',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Ya, Download (.ZIP)',
          cancelButtonText: 'Batal'
        }).then(function(res) {
          if (res.isConfirmed) {
            window.location.href = url;
          }
        });
      } else {
        if (confirm('Download ' + total + ' foto kegiatan dalam format .ZIP?')) {
          window.location.href = url;
        }
      }
    });

    syncSelectedState();
  }

  if (typeof jQuery !== 'undefined') {
    jQuery(document).ready(initFotoKegiatan);
  }
  window.addEventListener('load', initFotoKegiatan);
})();
</script>
