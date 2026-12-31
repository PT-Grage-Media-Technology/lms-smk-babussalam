<?php
/**
 * Halaman Penuh Tambah Jadwal Pelajaran Massal (Mode Per Kelas & Mode Per Guru).
 * Layout Card Responsif + Tom Select + Cek Bentrok Otomatis (Blokir Simpan Jika Bentrok).
 * Di-include dari application/master_jadwalpelajaran.php saat act=tambah_massal.
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

if (!isset($_SESSION['level']) || $_SESSION['level'] == 'kepala') {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Anda tidak memiliki akses untuk menambah jadwal pelajaran.</div></div>";
    return;
}

$prefTahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';
$prefKelas = isset($_GET['kelas']) && $_GET['kelas'] !== 'ALL' ? trim($_GET['kelas']) : '';
$prefMode  = (isset($_GET['mode']) && $_GET['mode'] === 'guru') ? 'guru' : 'kelas';
$prefHari  = isset($_GET['hari']) && trim($_GET['hari']) !== '' ? trim($_GET['hari']) : 'Senin';
$prefJm    = isset($_GET['jm']) && trim($_GET['jm']) !== '' ? trim($_GET['jm']) : '07:00';
$prefJs    = isset($_GET['js']) && trim($_GET['js']) !== '' ? trim($_GET['js']) : '08:30';

// Ambil master data LMS
$bmTahun = array();
$qTh = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($qTh) {
    while ($r = mysql_fetch_assoc($qTh)) {
        $bmTahun[] = $r;
        if ($prefTahun === '' && ($r['aktif'] == 'Ya' || $r['aktif'] == 'Y')) {
            $prefTahun = $r['id_tahun_akademik'];
        }
    }
}
if ($prefTahun === '' && !empty($bmTahun)) {
    $prefTahun = $bmTahun[0]['id_tahun_akademik'];
}

$bmKelas = array();
$qKl = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
if ($qKl) {
    while ($r = mysql_fetch_assoc($qKl)) {
        $bmKelas[] = $r;
    }
}

$bmMapel = array();
$qMp = mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
if ($qMp) {
    while ($r = mysql_fetch_assoc($qMp)) {
        $bmMapel[] = $r;
    }
}

$bmGuru = array();
$qGr = mysql_query("SELECT gr.nip, gr.nama_guru
                    FROM rb_guru gr
                    LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk
                    WHERE jp.id_jenis_ptk = 2 AND gr.id_status_keaktifan = '1'
                    GROUP BY gr.nip
                    ORDER BY gr.nama_guru ASC");
if ($qGr) {
    while ($r = mysql_fetch_assoc($qGr)) {
        $bmGuru[] = $r;
    }
}

$bmRuang = array();
$qRg = mysql_query("SELECT a.kode_ruangan, a.nama_ruangan, b.nama_gedung
                    FROM rb_ruangan a
                    LEFT JOIN rb_gedung b ON a.kode_gedung = b.kode_gedung
                    ORDER BY b.nama_gedung ASC, a.nama_ruangan ASC");
if ($qRg) {
    while ($r = mysql_fetch_assoc($qRg)) {
        $r['label'] = (!empty($r['nama_gedung']) ? $r['nama_gedung'] . ' - ' : '') . $r['nama_ruangan'];
        $bmRuang[] = $r;
    }
}

$backUrl = 'index.php?view=jadwalpelajaran&tahun=' . urlencode($prefTahun) . '&kelas=' . urlencode($prefKelas !== '' ? $prefKelas : 'ALL');
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
  .bm-card { border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(15,23,42,0.04); background: #fff; }
  .bm-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid #eef2f7; }
  .bm-header h3 { margin: 0; font-size: 18px; font-weight: 700; color: #1e293b; }
  .bm-mode-switcher { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
  .bm-mode-btn { flex: 1; min-width: 240px; border: 2px solid #e2e8f0; border-radius: 8px; padding: 12px 15px; background: #f8fafc; cursor: pointer; text-align: left; transition: all 0.15s; }
  .bm-mode-btn:hover { border-color: #93c5fd; background: #eff6ff; }
  .bm-mode-btn.active { border-color: #2563eb; background: #eff6ff; box-shadow: 0 2px 8px rgba(37,99,235,0.12); }
  .bm-mode-btn .bm-mode-title { font-weight: 700; font-size: 14px; color: #1e293b; display: block; margin-bottom: 2px; }
  .bm-mode-btn.active .bm-mode-title { color: #1d4ed8; }
  .bm-mode-btn .bm-mode-desc { font-size: 12px; color: #64748b; }
  .bm-context-bar { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px 8px 16px; margin-bottom: 16px; }
  .bm-context-bar label, .bm-item-card label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.35px; color: #64748b; font-weight: 700; margin-bottom: 4px; display: block; }

  /* Fix Tom Select double border di Bootstrap 3 */
  .ts-wrapper.form-control { border: none !important; padding: 0 !important; box-shadow: none !important; height: auto !important; background: transparent !important; }
  .ts-wrapper.single .ts-control { min-height: 36px; padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; background: #fff; box-shadow: none; }
  .ts-wrapper.single.focus .ts-control { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.15); }
  .ts-dropdown { z-index: 9999 !important; border-radius: 6px; box-shadow: 0 8px 24px rgba(15,23,42,0.14); font-size: 13px; }

  /* Card Baris Jadwal Responsif */
  .bm-item-card { background: #fff; border: 1px solid #dbe2ea; border-radius: 8px; padding: 12px 14px 8px 14px; margin-bottom: 10px; transition: border-color 0.15s, background 0.15s; }
  .bm-item-card:hover { border-color: #93c5fd; }
  .bm-item-card.has-conflict { border: 2px solid #ef4444; background: #fef2f2; }
  .bm-item-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px dashed #e2e8f0; }
  .bm-item-badge { font-weight: 700; font-size: 12px; color: #1e293b; display: inline-flex; align-items: center; gap: 6px; }
  .bm-item-badge .bm-num-pill { background: #2563eb; color: #fff; border-radius: 12px; padding: 1px 8px; font-size: 11px; }
  .bm-item-card.has-conflict .bm-num-pill { background: #dc2626; }
  .bm-conflict-tag { display: none; background: #dc2626; color: #fff; border-radius: 4px; padding: 1px 7px; font-size: 11px; font-weight: 600; }
  .bm-item-card.has-conflict .bm-conflict-tag { display: inline-block; }
  .bm-input-std { height: 36px !important; border-radius: 6px !important; border-color: #cbd5e1 !important; font-size: 13px !important; }
  .bm-field-col { margin-bottom: 8px; }

  /* Status Bentrok Live */
  .bm-status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
  .bm-status-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
  .bm-status-checking { background: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
  .bm-status-err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

  .bm-footer-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 14px 18px; background: #f8fafc; border-top: 1px solid #e2e8f0; border-radius: 0 0 10px 10px; }
</style>

<div class="col-xs-12">
  <div class="box bm-card">
    <div class="bm-header">
      <div>
        <h3><i class="fa fa-calendar-plus-o text-primary"></i> Tambah Jadwal Pelajaran Sekaligus</h3>
        <small class="text-muted">Input banyak jadwal sekaligus per Kelas atau per Guru. Bentrok dicek otomatis secara real-time.</small>
      </div>
      <div>
        <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-default btn-sm">
          <i class="fa fa-arrow-left"></i> Kembali ke Daftar Jadwal
        </a>
      </div>
    </div>

    <div class="box-body" style="padding: 16px 18px;">
      <!-- Mode Switcher -->
      <div class="bm-mode-switcher">
        <button type="button" class="bm-mode-btn <?php echo ($prefMode === 'kelas') ? 'active' : ''; ?>" id="btnModeKelas" onclick="bmSwitchMode('kelas')">
          <span class="bm-mode-title"><i class="fa fa-graduation-cap text-primary"></i> Mode 1: Tambah Per Kelas</span>
          <span class="bm-mode-desc">Pilih 1 Kelas di atas, lalu tambahkan banyak Mapel &amp; banyak Guru sekaligus di bawahnya.</span>
        </button>
        <button type="button" class="bm-mode-btn <?php echo ($prefMode === 'guru') ? 'active' : ''; ?>" id="btnModeGuru" onclick="bmSwitchMode('guru')">
          <span class="bm-mode-title"><i class="fa fa-user text-success"></i> Mode 2: Tambah Per Guru</span>
          <span class="bm-mode-desc">Pilih 1 Guru di atas, lalu tambahkan jadwal mengajarnya untuk banyak Kelas sekaligus.</span>
        </button>
      </div>

      <!-- Context Bar -->
      <div class="bm-context-bar">
        <div class="row">
          <div class="col-md-3 col-sm-6 bm-field-col">
            <label>Tahun Akademik <span class="text-danger">*</span></label>
            <select id="bm_tahun">
              <?php foreach ($bmTahun as $t) {
                $sel = ($prefTahun == $t['id_tahun_akademik']) ? 'selected' : '';
                echo "<option value='" . htmlspecialchars($t['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($t['nama_tahun']) . "</option>";
              } ?>
            </select>
          </div>

          <div class="col-md-5 col-sm-6 bm-field-col" id="bmCtxKelasWrap" style="<?php echo ($prefMode === 'guru') ? 'display:none;' : ''; ?>">
            <label>Kelas <span class="text-danger">*</span></label>
            <select id="bm_kelas_master" placeholder="Ketik untuk cari kelas...">
              <option value="">- Pilih Kelas -</option>
              <?php foreach ($bmKelas as $k) {
                $sel = ($prefKelas == $k['kode_kelas']) ? 'selected' : '';
                echo "<option value='" . htmlspecialchars($k['kode_kelas']) . "' $sel>" . htmlspecialchars($k['nama_kelas']) . "</option>";
              } ?>
            </select>
          </div>

          <div class="col-md-4 col-sm-6 bm-field-col" id="bmCtxGuruWrap" style="<?php echo ($prefMode === 'kelas') ? 'display:none;' : ''; ?>">
            <label>Guru Pengajar <span class="text-danger">*</span></label>
            <select id="bm_guru_master" placeholder="Ketik untuk cari nama guru...">
              <option value="">- Pilih Guru -</option>
              <?php foreach ($bmGuru as $g) {
                echo "<option value='" . htmlspecialchars($g['nip']) . "'>" . htmlspecialchars($g['nama_guru']) . "</option>";
              } ?>
            </select>
          </div>

          <div class="col-md-3 col-sm-6 bm-field-col" id="bmCtxDefaultMapelWrap" style="<?php echo ($prefMode === 'kelas') ? 'display:none;' : ''; ?>">
            <label>Mapel Default (Opsional)</label>
            <select id="bm_mapel_default" placeholder="Otomatis isi mapel tiap baris...">
              <option value="">- Tidak Ada Default -</option>
              <?php foreach ($bmMapel as $m) {
                echo "<option value='" . htmlspecialchars($m['kode_pelajaran']) . "'>" . htmlspecialchars($m['namamatapelajaran']) . "</option>";
              } ?>
            </select>
          </div>

          <div class="col-md-2 col-sm-6 bm-field-col">
            <label>KKTP Default</label>
            <input type="number" id="bm_kktp" class="form-control bm-input-std" value="75" min="0" max="100">
          </div>
        </div>
      </div>

      <!-- Alert Hasil / Error / Bentrok Otomatis -->
      <div id="bmSuccessBox" class="alert alert-success" style="display:none;"></div>
      <div id="bmErrorBox" class="alert alert-danger" style="display:none;"></div>
      <div id="bmConflictBox" class="alert alert-danger" style="display:none;">
        <b><i class="fa fa-ban"></i> Bentrok Terdeteksi — Jadwal Tidak Dapat Disimpan Sebelum Diperbaiki:</b>
        <ul id="bmConflictList" style="margin:6px 0 0 18px; padding:0; font-size:12.5px;"></ul>
      </div>

      <!-- Toolbar Baris & Status Otomatis -->
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:12px;">
        <div>
          <button type="button" class="btn btn-primary btn-sm" onclick="bmAddRow()">
            <i class="fa fa-plus"></i> Tambah 1 Baris
          </button>
          <button type="button" class="btn btn-default btn-sm" onclick="bmAddMultipleRows(5)">
            <i class="fa fa-plus-circle"></i> Tambah 5 Baris
          </button>
        </div>
        <div id="bmLiveStatusWrap">
          <span class="bm-status-pill bm-status-ok"><i class="fa fa-check-circle"></i> Cek Bentrok Otomatis Aktif</span>
        </div>
      </div>

      <!-- Container Kartu Baris Jadwal Responsif -->
      <div id="bmCardsContainer"></div>

      <small class="text-muted">
        <i class="fa fa-lightbulb-o"></i> <b>Tips:</b> Klik tombol <b>Duplikat</b> di kanan atas baris untuk menyalin mapel/guru yang sama ke hari lain. Baris dengan Kelas + Mapel + Guru sama otomatis digabungkan rapi di LMS.
      </small>
    </div>

    <div class="bm-footer-bar">
      <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-default">
        <i class="fa fa-times"></i> Batal
      </a>
      <div>
        <button type="button" class="btn btn-success btn-lg" id="bmBtnSaveAll" onclick="bmSaveAll()">
          <i class="fa fa-save"></i> Simpan Semua Jadwal
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  var __BM_KELAS__ = <?php echo json_encode($bmKelas); ?>;
  var __BM_MAPEL__ = <?php echo json_encode($bmMapel); ?>;
  var __BM_GURU__  = <?php echo json_encode($bmGuru); ?>;
  var __BM_RUANG__ = <?php echo json_encode($bmRuang); ?>;

  var __BM_MODE__ = <?php echo json_encode($prefMode); ?>;
  var __BM_PREF_HARI__ = <?php echo json_encode($prefHari); ?>;
  var __BM_PREF_JM__ = <?php echo json_encode($prefJm); ?>;
  var __BM_PREF_JS__ = <?php echo json_encode($prefJs); ?>;
  var __BM_TS_CTX__ = {};
  var __BM_HAS_CONFLICT__ = false;
  var __BM_IS_CHECKING__ = false;
  var __BM_CHECK_TIMER__ = null;

  var __BM_PRESETS__ = [
    { label: 'JP 1 (07:00 - 07:45)', jm: '07:00', js: '07:45' },
    { label: 'JP 1-2 (07:00 - 08:30)', jm: '07:00', js: '08:30' },
    { label: 'JP 2-3 (07:45 - 09:15)', jm: '07:45', js: '09:15' },
    { label: 'JP 3-4 (08:30 - 10:15)', jm: '08:30', js: '10:15' },
    { label: 'JP 4-5 (09:30 - 11:00)', jm: '09:30', js: '11:00' },
    { label: 'JP 5-6 (10:15 - 11:45)', jm: '10:15', js: '11:45' },
    { label: 'JP 7-8 (12:30 - 14:00)', jm: '12:30', js: '14:00' },
    { label: 'JP 9-10 (14:00 - 15:30)', jm: '14:00', js: '15:30' }
  ];

  function bmEsc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function bmUpdateSaveButtonState() {
    var btn = document.getElementById('bmBtnSaveAll');
    if (!btn) return;
    if (__BM_HAS_CONFLICT__) {
      btn.disabled = true;
      btn.className = 'btn btn-danger btn-lg';
      btn.innerHTML = '<i class="fa fa-ban"></i> Perbaiki Bentrok untuk Menyimpan';
    } else if (__BM_IS_CHECKING__) {
      btn.disabled = true;
      btn.className = 'btn btn-success btn-lg';
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memeriksa Bentrok...';
    } else {
      btn.disabled = false;
      btn.className = 'btn btn-success btn-lg';
      btn.innerHTML = '<i class="fa fa-save"></i> Simpan Semua Jadwal';
    }
  }

  function bmSwitchMode(mode) {
    if (mode === __BM_MODE__) return;
    __BM_MODE__ = mode;
    document.getElementById('btnModeKelas').className = 'bm-mode-btn' + (mode === 'kelas' ? ' active' : '');
    document.getElementById('btnModeGuru').className  = 'bm-mode-btn' + (mode === 'guru' ? ' active' : '');
    document.getElementById('bmCtxKelasWrap').style.display        = (mode === 'kelas') ? '' : 'none';
    document.getElementById('bmCtxGuruWrap').style.display         = (mode === 'guru') ? '' : 'none';
    document.getElementById('bmCtxDefaultMapelWrap').style.display = (mode === 'guru') ? '' : 'none';

    document.getElementById('bmConflictBox').style.display = 'none';
    document.getElementById('bmErrorBox').style.display = 'none';
    __BM_HAS_CONFLICT__ = false;
    bmUpdateSaveButtonState();

    document.getElementById('bmCardsContainer').innerHTML = '';
    bmAddMultipleRows(3);
  }

  function bmRenumberCards() {
    var cards = document.querySelectorAll('#bmCardsContainer .bm-item-card');
    for (var i = 0; i < cards.length; i++) {
      var pill = cards[i].querySelector('.bm-num-pill');
      if (pill) pill.textContent = '#' + (i + 1);
    }
  }

  function bmAddRow(init) {
    init = init || {};
    var hari  = init.hari || __BM_PREF_HARI__ || 'Senin';
    var jm    = init.jam_mulai || __BM_PREF_JM__ || '07:00';
    var js    = init.jam_selesai || __BM_PREF_JS__ || '08:30';
    var ruang = init.ruangan || '0';
    var defMapel = (__BM_MODE__ === 'guru' && !init.kode_pelajaran)
      ? (document.getElementById('bm_mapel_default') ? document.getElementById('bm_mapel_default').value : '')
      : (init.kode_pelajaran || '');

    var card = document.createElement('div');
    card.className = 'bm-item-card';

    var days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    var dayOpts = '';
    for (var d = 0; d < days.length; d++) {
      dayOpts += '<option value="' + days[d] + '"' + (days[d] === hari ? ' selected' : '') + '>' + days[d] + '</option>';
    }

    var presetOpts = '<option value="">-- Pilih Preset JP --</option>';
    for (var p = 0; p < __BM_PRESETS__.length; p++) {
      presetOpts += '<option value="' + __BM_PRESETS__[p].jm + '|' + __BM_PRESETS__[p].js + '">' + __BM_PRESETS__[p].label + '</option>';
    }

    var mapelOpts = '<option value="">- Pilih Mata Pelajaran -</option>';
    for (var m = 0; m < __BM_MAPEL__.length; m++) {
      var mp = __BM_MAPEL__[m];
      mapelOpts += '<option value="' + bmEsc(mp.kode_pelajaran) + '"' + (String(mp.kode_pelajaran) === String(defMapel) ? ' selected' : '') + '>' + bmEsc(mp.namamatapelajaran) + '</option>';
    }

    var ruangOpts = '<option value="0">- Pilih Ruangan -</option>';
    for (var r = 0; r < __BM_RUANG__.length; r++) {
      var rg = __BM_RUANG__[r];
      ruangOpts += '<option value="' + bmEsc(rg.kode_ruangan) + '"' + (String(rg.kode_ruangan) === String(ruang) ? ' selected' : '') + '>' + bmEsc(rg.label) + '</option>';
    }

    var topFieldsHtml = '';
    if (__BM_MODE__ === 'kelas') {
      var guruOpts = '<option value="">- Pilih Guru Pengajar -</option>';
      for (var g = 0; g < __BM_GURU__.length; g++) {
        var gr = __BM_GURU__[g];
        guruOpts += '<option value="' + bmEsc(gr.nip) + '"' + (String(gr.nip) === String(init.nip || '') ? ' selected' : '') + '>' + bmEsc(gr.nama_guru) + '</option>';
      }
      topFieldsHtml =
        '<div class="col-md-6 col-sm-6 bm-field-col">' +
          '<label>Mata Pelajaran <span class="text-danger">*</span></label>' +
          '<select class="bm-mapel bm-ts">' + mapelOpts + '</select>' +
        '</div>' +
        '<div class="col-md-6 col-sm-6 bm-field-col">' +
          '<label>Guru Pengajar <span class="text-danger">*</span></label>' +
          '<select class="bm-guru bm-ts">' + guruOpts + '</select>' +
        '</div>';
    } else {
      var kelasOpts = '<option value="">- Pilih Kelas -</option>';
      for (var k = 0; k < __BM_KELAS__.length; k++) {
        var kl = __BM_KELAS__[k];
        kelasOpts += '<option value="' + bmEsc(kl.kode_kelas) + '"' + (String(kl.kode_kelas) === String(init.kode_kelas || '') ? ' selected' : '') + '>' + bmEsc(kl.nama_kelas) + '</option>';
      }
      topFieldsHtml =
        '<div class="col-md-5 col-sm-6 bm-field-col">' +
          '<label>Kelas <span class="text-danger">*</span></label>' +
          '<select class="bm-kelas bm-ts">' + kelasOpts + '</select>' +
        '</div>' +
        '<div class="col-md-7 col-sm-6 bm-field-col">' +
          '<label>Mata Pelajaran <span class="text-danger">*</span></label>' +
          '<select class="bm-mapel bm-ts">' + mapelOpts + '</select>' +
        '</div>';
    }

    card.innerHTML =
      '<div class="bm-item-top">' +
        '<span class="bm-item-badge">' +
          '<span class="bm-num-pill">#1</span> Jadwal Pelajaran ' +
          '<span class="bm-conflict-tag"><i class="fa fa-exclamation-triangle"></i> Bentrok</span>' +
        '</span>' +
        '<div>' +
          '<button type="button" class="btn btn-xs btn-default" onclick="bmDuplicateRow(this)" style="margin-right:4px;"><i class="fa fa-copy"></i> Duplikat</button>' +
          '<button type="button" class="btn btn-xs btn-danger" onclick="bmRemoveRow(this)"><i class="fa fa-trash"></i> Hapus</button>' +
        '</div>' +
      '</div>' +
      '<div class="row">' + topFieldsHtml + '</div>' +
      '<div class="row">' +
        '<div class="col-md-2 col-sm-4 col-xs-6 bm-field-col">' +
          '<label>Hari</label>' +
          '<select class="form-control bm-input-std bm-hari" onchange="bmScheduleAutoCheck()">' + dayOpts + '</select>' +
        '</div>' +
        '<div class="col-md-3 col-sm-8 col-xs-6 bm-field-col">' +
          '<label>Preset JP Cepat</label>' +
          '<select class="form-control bm-input-std" onchange="bmApplyPreset(this)">' + presetOpts + '</select>' +
        '</div>' +
        '<div class="col-md-2 col-sm-4 col-xs-6 bm-field-col">' +
          '<label>Jam Mulai</label>' +
          '<input type="time" class="form-control bm-input-std bm-jm" value="' + bmEsc(jm) + '" onchange="bmScheduleAutoCheck()">' +
        '</div>' +
        '<div class="col-md-2 col-sm-4 col-xs-6 bm-field-col">' +
          '<label>Jam Selesai</label>' +
          '<input type="time" class="form-control bm-input-std bm-js" value="' + bmEsc(js) + '" onchange="bmScheduleAutoCheck()">' +
        '</div>' +
        '<div class="col-md-3 col-sm-4 col-xs-12 bm-field-col">' +
          '<label>Ruangan</label>' +
          '<select class="bm-ruang bm-ts">' + ruangOpts + '</select>' +
        '</div>' +
      '</div>';

    document.getElementById('bmCardsContainer').appendChild(card);

    if (typeof TomSelect !== 'undefined') {
      var selects = card.querySelectorAll('select.bm-ts');
      for (var s = 0; s < selects.length; s++) {
        new TomSelect(selects[s], {
          create: false,
          maxOptions: 300,
          onChange: function() { bmScheduleAutoCheck(); }
        });
      }
    }

    bmRenumberCards();
    bmScheduleAutoCheck();
  }

  function bmAddMultipleRows(n) {
    for (var i = 0; i < n; i++) {
      bmAddRow();
    }
  }

  function bmApplyPreset(sel) {
    if (!sel.value) return;
    var parts = sel.value.split('|');
    var card = sel.closest('.bm-item-card');
    card.querySelector('.bm-jm').value = parts[0];
    card.querySelector('.bm-js').value = parts[1];
    bmScheduleAutoCheck();
  }

  function bmDuplicateRow(btn) {
    var card = btn.closest('.bm-item-card');
    var data = {
      kode_kelas: card.querySelector('.bm-kelas') ? card.querySelector('.bm-kelas').value : '',
      kode_pelajaran: card.querySelector('.bm-mapel') ? card.querySelector('.bm-mapel').value : '',
      nip: card.querySelector('.bm-guru') ? card.querySelector('.bm-guru').value : '',
      hari: card.querySelector('.bm-hari').value,
      jam_mulai: card.querySelector('.bm-jm').value,
      jam_selesai: card.querySelector('.bm-js').value,
      ruangan: card.querySelector('.bm-ruang').value
    };
    bmAddRow(data);
  }

  function bmRemoveRow(btn) {
    var wrap = document.getElementById('bmCardsContainer');
    if (wrap.children.length <= 1) {
      alert('Minimal harus ada 1 baris jadwal.');
      return;
    }
    btn.closest('.bm-item-card').remove();
    bmRenumberCards();
    bmScheduleAutoCheck();
  }

  function bmCollectRows() {
    var masterKelas = document.getElementById('bm_kelas_master').value;
    var masterGuru  = document.getElementById('bm_guru_master').value;
    var cards = document.querySelectorAll('#bmCardsContainer .bm-item-card');
    var out = [];
    for (var i = 0; i < cards.length; i++) {
      var card = cards[i];
      out.push({
        _cardEl: card,
        kode_kelas: (__BM_MODE__ === 'kelas') ? masterKelas : (card.querySelector('.bm-kelas') ? card.querySelector('.bm-kelas').value : ''),
        kode_pelajaran: card.querySelector('.bm-mapel') ? card.querySelector('.bm-mapel').value : '',
        nip: (__BM_MODE__ === 'guru') ? masterGuru : (card.querySelector('.bm-guru') ? card.querySelector('.bm-guru').value : ''),
        hari: card.querySelector('.bm-hari').value,
        jam_mulai: card.querySelector('.bm-jm').value,
        jam_selesai: card.querySelector('.bm-js').value,
        ruangan: card.querySelector('.bm-ruang').value
      });
    }
    return out;
  }

  function bmScheduleAutoCheck() {
    if (__BM_CHECK_TIMER__) clearTimeout(__BM_CHECK_TIMER__);
    __BM_CHECK_TIMER__ = setTimeout(function() {
      bmRunAutoConflictCheck();
    }, 300);
  }

  function bmApplyConflictUI(conflicts, rowIndices, allCards) {
    var cBox = document.getElementById('bmConflictBox');
    var cList = document.getElementById('bmConflictList');
    var statusWrap = document.getElementById('bmLiveStatusWrap');

    for (var i = 0; i < allCards.length; i++) {
      allCards[i].classList.remove('has-conflict');
    }

    if (conflicts && conflicts.length > 0) {
      __BM_HAS_CONFLICT__ = true;
      var html = '';
      for (var c = 0; c < conflicts.length; c++) {
        html += '<li>' + conflicts[c] + '</li>';
      }
      cList.innerHTML = html;
      cBox.style.display = 'block';

      if (rowIndices) {
        for (var r = 0; r < rowIndices.length; r++) {
          var idx = parseInt(rowIndices[r], 10);
          if (allCards[idx]) allCards[idx].classList.add('has-conflict');
        }
      }
      statusWrap.innerHTML = '<span class="bm-status-pill bm-status-err"><i class="fa fa-ban"></i> Ditemukan ' + conflicts.length + ' Bentrok (Simpan Dikunci)</span>';
    } else {
      __BM_HAS_CONFLICT__ = false;
      cBox.style.display = 'none';
      statusWrap.innerHTML = '<span class="bm-status-pill bm-status-ok"><i class="fa fa-check-circle"></i> Tidak Ada Bentrok — Siap Disimpan</span>';
    }
    bmUpdateSaveButtonState();
  }

  function bmRunAutoConflictCheck() {
    var tahun = document.getElementById('bm_tahun').value;
    var rawRows = bmCollectRows();
    var allCards = [];
    var payload = [];
    var hasAnyFilled = false;

    for (var i = 0; i < rawRows.length; i++) {
      allCards.push(rawRows[i]._cardEl);
      var r = rawRows[i];
      if (r.kode_kelas && r.kode_pelajaran && r.nip) hasAnyFilled = true;
      payload.push({
        kode_kelas: r.kode_kelas,
        kode_pelajaran: r.kode_pelajaran,
        nip: r.nip,
        hari: r.hari,
        jam_mulai: r.jam_mulai,
        jam_selesai: r.jam_selesai,
        ruangan: r.ruangan
      });
    }

    if (!tahun || !hasAnyFilled) {
      __BM_IS_CHECKING__ = false;
      bmApplyConflictUI([], [], allCards);
      return;
    }

    __BM_IS_CHECKING__ = true;
    document.getElementById('bmLiveStatusWrap').innerHTML = '<span class="bm-status-pill bm-status-checking"><i class="fa fa-spinner fa-spin"></i> Memeriksa bentrok otomatis...</span>';
    bmUpdateSaveButtonState();

    $.post('application/jadwal_pelajaran_ajax.php', {
      action: 'check_bulk_conflict',
      id_tahun_akademik: tahun,
      rows_json: JSON.stringify(payload)
    }, function(res) {
      __BM_IS_CHECKING__ = false;
      var conflicts = (res && res.ok && res.conflicts) ? res.conflicts : [];
      var rowIndices = (res && res.ok && res.row_indices) ? res.row_indices : [];
      bmApplyConflictUI(conflicts, rowIndices, allCards);
    }, 'json').fail(function() {
      __BM_IS_CHECKING__ = false;
      bmUpdateSaveButtonState();
    });
  }

  function bmSaveAll() {
    if (__BM_HAS_CONFLICT__ || __BM_IS_CHECKING__) return;

    var errBox = document.getElementById('bmErrorBox');
    var okBox = document.getElementById('bmSuccessBox');
    errBox.style.display = 'none';
    okBox.style.display = 'none';

    var tahun = document.getElementById('bm_tahun').value;
    var kktp  = document.getElementById('bm_kktp').value;
    if (!tahun) {
      errBox.textContent = 'Pilih Tahun Akademik terlebih dahulu.';
      errBox.style.display = 'block';
      return;
    }
    if (__BM_MODE__ === 'kelas' && !document.getElementById('bm_kelas_master').value) {
      errBox.textContent = 'Pilih Kelas terlebih dahulu di bagian atas.';
      errBox.style.display = 'block';
      return;
    }
    if (__BM_MODE__ === 'guru' && !document.getElementById('bm_guru_master').value) {
      errBox.textContent = 'Pilih Guru Pengajar terlebih dahulu di bagian atas.';
      errBox.style.display = 'block';
      return;
    }

    var rawRows = bmCollectRows();
    var allCards = [];
    var payload = [];
    var filledCount = 0;

    for (var i = 0; i < rawRows.length; i++) {
      allCards.push(rawRows[i]._cardEl);
      var r = rawRows[i];
      if ((__BM_MODE__ === 'kelas' && (r.kode_pelajaran || r.nip)) || (__BM_MODE__ === 'guru' && (r.kode_kelas || r.kode_pelajaran))) {
        filledCount++;
      }
      payload.push({
        kode_kelas: r.kode_kelas,
        kode_pelajaran: r.kode_pelajaran,
        nip: r.nip,
        hari: r.hari,
        jam_mulai: r.jam_mulai,
        jam_selesai: r.jam_selesai,
        ruangan: r.ruangan
      });
    }

    if (filledCount === 0) {
      errBox.textContent = 'Isi minimal 1 baris jadwal terlebih dahulu.';
      errBox.style.display = 'block';
      return;
    }

    var btn = document.getElementById('bmBtnSaveAll');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';

    $.post('application/jadwal_pelajaran_ajax.php', {
      action: 'save_bulk',
      id_tahun_akademik: tahun,
      kktp: kktp,
      rows_json: JSON.stringify(payload)
    }, function(res) {
      if (res && res.ok) {
        var targetKelas = (__BM_MODE__ === 'kelas') ? document.getElementById('bm_kelas_master').value : 'ALL';
        var viewUrl = 'index.php?view=jadwalpelajaran&tahun=' + encodeURIComponent(tahun) + '&kelas=' + encodeURIComponent(targetKelas);
        okBox.innerHTML = '<b><i class="fa fa-check-circle"></i> ' + bmEsc(res.message) + '</b> ' +
          '<a href="' + viewUrl + '" class="btn btn-xs btn-primary" style="margin-left:10px;"><i class="fa fa-calendar"></i> Lihat Hasil Jadwal</a>';
        okBox.style.display = 'block';
        document.getElementById('bmCardsContainer').innerHTML = '';
        bmAddMultipleRows(3);
        window.scrollTo(0, 0);
      } else {
        if (res && res.blocked_conflict) {
          bmApplyConflictUI(res.conflicts || [], res.row_indices || [], allCards);
        } else {
          errBox.textContent = (res && res.message) ? res.message : 'Gagal menyimpan jadwal.';
          errBox.style.display = 'block';
          bmUpdateSaveButtonState();
        }
        window.scrollTo(0, 0);
      }
    }, 'json').fail(function() {
      errBox.textContent = 'Terjadi kesalahan koneksi ke server.';
      errBox.style.display = 'block';
      bmUpdateSaveButtonState();
    });
  }

  var __BM_LAST_DEFAULT_MAPEL__ = '';

  function bmOnDefaultMapelChange(newVal) {
    newVal = newVal || '';
    if (__BM_MODE__ !== 'guru') {
      __BM_LAST_DEFAULT_MAPEL__ = newVal;
      return;
    }
    var cards = document.querySelectorAll('#bmCardsContainer .bm-item-card');
    for (var i = 0; i < cards.length; i++) {
      var sel = cards[i].querySelector('select.bm-mapel');
      if (!sel) continue;
      var cur = sel.tomselect ? sel.tomselect.getValue() : sel.value;
      // Hanya isi otomatis baris yang masih kosong atau masih memakai default sebelumnya
      // (jika user sudah mengganti mapel baris itu secara manual ke mapel lain, biarkan tanpa peringatan)
      if (cur === '' || (cur === __BM_LAST_DEFAULT_MAPEL__ && __BM_LAST_DEFAULT_MAPEL__ !== '')) {
        if (sel.tomselect) {
          sel.tomselect.setValue(newVal, true);
        } else {
          sel.value = newVal;
        }
      }
    }
    __BM_LAST_DEFAULT_MAPEL__ = newVal;
    bmScheduleAutoCheck();
  }

  $(document).ready(function() {
    if (typeof TomSelect !== 'undefined') {
      __BM_TS_CTX__.tahun = new TomSelect('#bm_tahun', {
        create: false,
        onChange: function() { bmScheduleAutoCheck(); }
      });
      __BM_TS_CTX__.kelas = new TomSelect('#bm_kelas_master', {
        create: false,
        maxOptions: 200,
        onChange: function() { bmScheduleAutoCheck(); }
      });
      __BM_TS_CTX__.guru = new TomSelect('#bm_guru_master', {
        create: false,
        maxOptions: 300,
        onChange: function() { bmScheduleAutoCheck(); }
      });
      __BM_TS_CTX__.defMapel = new TomSelect('#bm_mapel_default', {
        create: false,
        maxOptions: 300,
        allowEmptyOption: true,
        onChange: function(val) { bmOnDefaultMapelChange(val); }
      });
    }
    bmAddMultipleRows(3);
  });
</script>
