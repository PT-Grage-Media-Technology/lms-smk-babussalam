<?php
/**
 * Modal CRUD Cepat (Tom Select), Modal Salin Semester, dan Grid Mingguan Interaktif (1 Kelas & Semua Kelas)
 * untuk halaman Jadwal Pelajaran (di-include oleh application/master_jadwalpelajaran.php).
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

$jpKelompokList = array();
$qKel = mysql_query("SELECT * FROM rb_kelompok_mata_pelajaran ORDER BY jenis_kelompok_mata_pelajaran ASC");
if ($qKel) {
    while ($rk = mysql_fetch_assoc($qKel)) {
        $jpKelompokList[] = $rk;
    }
}

$jpMapelList = array();
$qMp = mysql_query("SELECT kode_pelajaran, namamatapelajaran, id_kelompok_mata_pelajaran FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
if ($qMp) {
    while ($rm = mysql_fetch_assoc($qMp)) {
        $jpMapelList[] = $rm;
    }
}

$jpGuruList = array();
$qGr = mysql_query("SELECT gr.nip, gr.nama_guru, jp.jenis_ptk
                    FROM rb_guru gr
                    LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk
                    WHERE jp.id_jenis_ptk = 2 AND gr.id_status_keaktifan = '1'
                    GROUP BY gr.nip
                    ORDER BY gr.nama_guru ASC");
if ($qGr) {
    while ($rg = mysql_fetch_assoc($qGr)) {
        $jpGuruList[] = $rg;
    }
}

$jpRuangList = array();
$qRg = mysql_query("SELECT a.kode_ruangan, a.nama_ruangan, b.nama_gedung
                    FROM rb_ruangan a
                    LEFT JOIN rb_gedung b ON a.kode_gedung = b.kode_gedung
                    ORDER BY b.nama_gedung ASC, a.nama_ruangan ASC");
if ($qRg) {
    while ($rr = mysql_fetch_assoc($qRg)) {
        $rr['label'] = (!empty($rr['nama_gedung']) ? $rr['nama_gedung'] . ' - ' : '') . $rr['nama_ruangan'];
        $jpRuangList[] = $rr;
    }
}

$jpTahunList = array();
$qTh = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($qTh) {
    while ($rt = mysql_fetch_assoc($qTh)) {
        $jpTahunList[] = $rt;
    }
}

$jpKelasList = array();
$qKl = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
if ($qKl) {
    while ($rk2 = mysql_fetch_assoc($qKl)) {
        $jpKelasList[] = $rk2;
    }
}

$defaultModalKelas = ($kelas_terpilih !== 'ALL' && $kelas_terpilih !== '')
    ? $kelas_terpilih
    : (!empty($jpKelasList) ? $jpKelasList[0]['kode_kelas'] : '');
?>

<!-- ================= MODAL TAMBAH / EDIT JADWAL CEPAT (TOM SELECT) ================= -->
<div class="modal fade" id="modalJadwalQuick" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document" style="margin-top:20px;">
    <div class="modal-content" style="border-radius:10px; overflow:visible;">
      <form id="formJadwalQuick" onsubmit="return jpSubmitForm(event);">
        <div class="modal-header" style="background:#2563eb; color:#fff; border-radius:10px 10px 0 0; padding:12px 18px;">
          <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9;">&times;</button>
          <h4 class="modal-title" id="jpModalTitle" style="font-size:16px; font-weight:700;"><i class="fa fa-calendar-plus-o"></i> Tambah Jadwal Pelajaran</h4>
        </div>
        <div class="modal-body" style="padding:14px 18px; max-height:72vh; overflow-y:auto;">
          <input type="hidden" name="kodejdwl" id="jp_kodejdwl" value="0">

          <!-- Alert Error / Bentrok -->
          <div id="jpFormAlert" class="alert alert-danger" style="display:none; padding:8px 12px; margin-bottom:10px;"></div>
          <div id="jpConflictAlert" class="alert alert-warning" style="display:none; padding:8px 12px; margin-bottom:10px;">
            <b><i class="fa fa-exclamation-triangle"></i> Peringatan Potensi Bentrok:</b>
            <ul id="jpConflictList" style="margin:4px 0 0 18px; padding:0; font-size:12px;"></ul>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Tahun Akademik <span class="text-danger">*</span></label>
                <select name="id_tahun_akademik" id="jp_tahun" class="form-control" required>
                  <?php foreach ($jpTahunList as $t) {
                    $sel = ($tahun_terpilih == $t['id_tahun_akademik']) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($t['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($t['nama_tahun']) . "</option>";
                  } ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Kelas <span class="text-danger">*</span></label>
                <select name="kode_kelas" id="jp_kelas" class="form-control" required>
                  <?php foreach ($jpKelasList as $k) {
                    $sel = ($defaultModalKelas == $k['kode_kelas']) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($k['kode_kelas']) . "' $sel>" . htmlspecialchars($k['nama_kelas']) . "</option>";
                  } ?>
                </select>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-4">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Kelompok Mapel</label>
                <select id="jp_kelompok" class="form-control">
                  <option value="">- Semua Kelompok -</option>
                  <?php foreach ($jpKelompokList as $kel) {
                    echo "<option value='" . htmlspecialchars($kel['id_kelompok_mata_pelajaran']) . "'>" . htmlspecialchars($kel['nama_kelompok_mata_pelajaran']) . "</option>";
                  } ?>
                </select>
              </div>
            </div>
            <div class="col-md-8">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Mata Pelajaran <span class="text-danger">*</span></label>
                <select name="kode_pelajaran" id="jp_mapel" class="form-control" placeholder="Ketik untuk cari mata pelajaran..." required>
                  <option value="">- Pilih Mata Pelajaran -</option>
                  <?php foreach ($jpMapelList as $m) {
                    echo "<option value='" . htmlspecialchars($m['kode_pelajaran']) . "' data-kel='" . htmlspecialchars($m['id_kelompok_mata_pelajaran']) . "'>" . htmlspecialchars($m['namamatapelajaran']) . "</option>";
                  } ?>
                </select>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-8">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Guru Pengajar <span class="text-danger">*</span></label>
                <select name="nip" id="jp_guru" class="form-control" placeholder="Ketik untuk cari nama guru..." required>
                  <option value="">- Pilih Guru -</option>
                  <?php foreach ($jpGuruList as $g) {
                    echo "<option value='" . htmlspecialchars($g['nip']) . "'>" . htmlspecialchars($g['nama_guru']) . "</option>";
                  } ?>
                </select>
              </div>
            </div>
            <div class="col-md-2">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">KKTP</label>
                <input type="number" name="kktp" id="jp_kktp" class="form-control" style="height:34px;" value="75" min="0" max="100">
              </div>
            </div>
            <div class="col-md-2">
              <div class="form-group" style="margin-bottom:10px;">
                <label style="font-size:12px; margin-bottom:3px;">Aktif</label>
                <select name="aktif" id="jp_aktif" class="form-control" style="height:34px;">
                  <option value="Ya" selected>Ya</option>
                  <option value="Tidak">Tidak</option>
                </select>
              </div>
            </div>
          </div>

          <hr style="margin:6px 0 10px 0;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <label style="margin:0; font-size:12.5px;"><i class="fa fa-clock-o text-primary"></i> Hari, Jam Pelajaran, &amp; Ruangan <span class="text-danger">*</span></label>
            <button type="button" class="btn btn-xs btn-primary" onclick="jpAddSlotRow()">
              <i class="fa fa-plus"></i> Tambah Hari / Jam
            </button>
          </div>

          <div id="jpSlotsContainer"></div>
        </div>

        <div class="modal-footer" style="padding:10px 18px; background:#f8fafc; border-radius:0 0 10px 10px;">
          <button type="button" class="btn btn-danger btn-sm pull-left" id="jpBtnDeleteInModal" style="display:none;" onclick="jpDeleteCurrent()">
            <i class="fa fa-trash"></i> Hapus Jadwal
          </button>
          <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm" id="jpBtnSave">
            <i class="fa fa-save"></i> Simpan Jadwal
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= MODAL SALIN JADWAL DARI SEMESTER LAIN ================= -->
<div class="modal fade" id="modalCopySemester" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:10px;">
      <form id="formCopySemester" onsubmit="return jpSubmitCopySemester(event);">
        <div class="modal-header" style="background:#059669; color:#fff; border-radius:10px 10px 0 0;">
          <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9;">&times;</button>
          <h4 class="modal-title" style="font-size:16px; font-weight:700;"><i class="fa fa-copy"></i> Salin Jadwal dari Semester Lain</h4>
        </div>
        <div class="modal-body">
          <div id="jpCopyAlert" class="alert alert-danger" style="display:none;"></div>
          <p class="text-muted" style="font-size:13px;">Salin jadwal pelajaran yang sudah ada dari semester sebelumnya ke semester yang sedang dibuka, sehingga Anda cukup mengedit bagian yang berubah.</p>

          <div class="form-group">
            <label>Salin Dari Semester (Asal) <span class="text-danger">*</span></label>
            <select name="src_tahun" id="jp_copy_src" class="form-control" required>
              <option value="">- Pilih Semester Asal -</option>
              <?php foreach ($jpTahunList as $t) {
                if ($t['id_tahun_akademik'] == $tahun_terpilih) continue;
                echo "<option value='" . htmlspecialchars($t['id_tahun_akademik']) . "'>" . htmlspecialchars($t['nama_tahun']) . "</option>";
              } ?>
            </select>
          </div>

          <div class="form-group">
            <label>Ke Semester (Tujuan)</label>
            <input type="hidden" name="dst_tahun" value="<?php echo htmlspecialchars($tahun_terpilih); ?>">
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($nama_tahun_terpilih); ?>" readonly>
          </div>

          <div class="form-group">
            <label>Cakupan Salin</label>
            <?php if (!$isAllClasses) { ?>
              <div class="radio">
                <label>
                  <input type="radio" name="scope" value="class" checked>
                  <b>Hanya Kelas Ini</b> (<?php echo htmlspecialchars($nama_kelas_terpilih); ?>)
                </label>
              </div>
              <div class="radio">
                <label>
                  <input type="radio" name="scope" value="all">
                  <b>Semua Kelas</b> (salin seluruh jadwal sekolah)
                </label>
              </div>
            <?php } else { ?>
              <div class="radio">
                <label>
                  <input type="radio" name="scope" value="all" checked>
                  <b>Semua Kelas</b> (salin seluruh jadwal sekolah dari semester asal)
                </label>
              </div>
            <?php } ?>
            <input type="hidden" name="kode_kelas" value="<?php echo htmlspecialchars($isAllClasses ? '' : $kelas_terpilih); ?>">
          </div>
        </div>
        <div class="modal-footer" style="background:#f8fafc; border-radius:0 0 10px 10px;">
          <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success btn-sm" id="jpBtnCopySubmit">
            <i class="fa fa-copy"></i> Salin Jadwal Sekarang
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
  .jp-grid-class-block { margin-bottom: 18px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff; }
  .jp-grid-class-header { background: #eef2ff; color: #312e81; font-weight: 700; padding: 8px 14px; font-size: 13px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #c7d2fe; }
  .jp-weekly-grid { margin-bottom: 0 !important; background: #fff; }
  .jp-weekly-grid th { background: #f8fafc; text-align: center; vertical-align: middle; font-size: 12px; color: #334155; }
  .jp-weekly-grid td { vertical-align: top; padding: 4px; min-width: 130px; }
  .jp-weekly-grid td.jp-period-col { background: #f8fafc; text-align: center; vertical-align: middle; width: 92px; min-width: 92px; font-size: 11px; color: #475569; }
  .jp-weekly-grid td.jp-empty-cell { cursor: pointer; transition: background 0.15s; text-align: center; vertical-align: middle; height: 46px; }
  .jp-weekly-grid td.jp-empty-cell:hover { background: #eff6ff; }
  .jp-weekly-grid td.jp-empty-cell .jp-add-hint { display: none; color: #2563eb; font-size: 11px; font-weight: 600; }
  .jp-weekly-grid td.jp-empty-cell:hover .jp-add-hint { display: inline; }
  .jp-grid-card { border-radius: 6px; padding: 6px 8px; margin-bottom: 4px; border-left: 4px solid #3b82f6; font-size: 11px; line-height: 1.35; cursor: pointer; transition: transform 0.1s, box-shadow 0.1s; }
  .jp-grid-card:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(15,23,42,0.12); }
  .jp-grid-card-subj { font-weight: 700; font-size: 12px; color: #0f172a; }
  .jp-grid-card-meta { color: #475569; }
  .jp-grid-card-time { font-size: 10px; color: #64748b; margin-top: 2px; }
  .jp-slot-row { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; }
</style>

<script>
  var __JP_MAPEL_ALL__ = <?php echo json_encode($jpMapelList); ?>;
  var __JP_RUANGAN__ = <?php echo json_encode($jpRuangList); ?>;
  var __JP_KELAS_ALL__ = <?php echo json_encode($jpKelasList); ?>;
  var __JP_CAN_EDIT__ = <?php echo ($_SESSION['level'] != 'kepala') ? 'true' : 'false'; ?>;
  var __JP_IS_ALL_CLASSES__ = <?php echo $isAllClasses ? 'true' : 'false'; ?>;
  var __JP_ACTIVE_TAHUN__ = <?php echo json_encode($tahun_terpilih); ?>;
  var __JP_ACTIVE_KELAS__ = <?php echo json_encode($kelas_terpilih); ?>;
  var __JP_DEFAULT_MODAL_KELAS__ = <?php echo json_encode($defaultModalKelas); ?>;
  var __JP_GRID_SLOTS__ = <?php echo json_encode(isset($jpGridSlots) ? $jpGridSlots : array()); ?>;

  var __JP_TS__ = {};

  var __JP_PRESETS__ = [
    { label: 'JP 1 (07:00-07:45)', jm: '07:00', js: '07:45' },
    { label: 'JP 1-2 (07:00-08:30)', jm: '07:00', js: '08:30' },
    { label: 'JP 2-3 (07:45-09:15)', jm: '07:45', js: '09:15' },
    { label: 'JP 3-4 (08:30-10:15)', jm: '08:30', js: '10:15' },
    { label: 'JP 4-5 (09:30-11:00)', jm: '09:30', js: '11:00' },
    { label: 'JP 5-6 (10:15-11:45)', jm: '10:15', js: '11:45' },
    { label: 'JP 7-8 (12:30-14:00)', jm: '12:30', js: '14:00' },
    { label: 'JP 9-10 (14:00-15:30)', jm: '14:00', js: '15:30' }
  ];

  var __JP_PERIODS__ = [
    { p: 1, jm: '07:00', js: '07:45' },
    { p: 2, jm: '07:45', js: '08:30' },
    { p: 3, jm: '08:30', js: '09:15' },
    { p: 4, jm: '09:30', js: '10:15' },
    { p: 5, jm: '10:15', js: '11:00' },
    { p: 6, jm: '11:00', js: '11:45' },
    { p: 7, jm: '12:30', js: '13:15' },
    { p: 8, jm: '13:15', js: '14:00' },
    { p: 9, jm: '14:00', js: '14:45' },
    { p: 10, jm: '14:45', js: '15:30' }
  ];

  var __JP_PALETTE__ = [
    { bg: '#eff6ff', border: '#2563eb' },
    { bg: '#ecfdf5', border: '#059669' },
    { bg: '#fff7ed', border: '#ea580c' },
    { bg: '#faf5ff', border: '#7c3aed' },
    { bg: '#ecfeff', border: '#0891b2' },
    { bg: '#fdf2f8', border: '#db2777' },
    { bg: '#f5f3ff', border: '#4f46e5' },
    { bg: '#f7fee7', border: '#65a30d' }
  ];

  function jpEsc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function jpColorFor(key) {
    var h = 0, str = String(key || '');
    for (var i = 0; i < str.length; i++) { h = ((h << 5) - h) + str.charCodeAt(i); h |= 0; }
    return __JP_PALETTE__[Math.abs(h) % __JP_PALETTE__.length];
  }

  function jpInitTomSelects() {
    if (typeof TomSelect === 'undefined') return;

    // 1. Filter bar utama (auto-submit saat berubah)
    if (document.getElementById('jpFilterTahun')) {
      new TomSelect('#jpFilterTahun', {
        create: false,
        onChange: function() { document.getElementById('jpMainFilterForm').submit(); }
      });
    }
    if (document.getElementById('jpFilterKelas')) {
      new TomSelect('#jpFilterKelas', {
        create: false,
        maxOptions: 200,
        onChange: function() { document.getElementById('jpMainFilterForm').submit(); }
      });
    }

    // 2. Dropdown di dalam Modal Tambah/Edit
    __JP_TS__.tahun = new TomSelect('#jp_tahun', {
      create: false,
      onChange: function() { jpCheckConflict(); }
    });
    __JP_TS__.kelas = new TomSelect('#jp_kelas', {
      create: false,
      maxOptions: 200,
      onChange: function() { jpCheckConflict(); }
    });
    __JP_TS__.kelompok = new TomSelect('#jp_kelompok', {
      create: false,
      allowEmptyOption: true,
      onChange: function(val) { jpRebuildMapelOptions(val, ''); }
    });
    __JP_TS__.mapel = new TomSelect('#jp_mapel', {
      create: false,
      maxOptions: 300,
      placeholder: 'Ketik untuk cari mata pelajaran...'
    });
    __JP_TS__.guru = new TomSelect('#jp_guru', {
      create: false,
      maxOptions: 300,
      placeholder: 'Ketik untuk cari nama guru...',
      onChange: function() { jpCheckConflict(); }
    });
  }

  function jpSetSelectVal(key, val) {
    val = (val == null) ? '' : String(val);
    if (__JP_TS__[key]) {
      __JP_TS__[key].setValue(val, true);
    } else {
      var el = document.getElementById('jp_' + key);
      if (el) el.value = val;
    }
  }

  function jpRebuildMapelOptions(kelId, selectedMapel) {
    var ts = __JP_TS__.mapel;
    if (!ts) return;
    var currentVal = selectedMapel !== undefined && selectedMapel !== '' ? String(selectedMapel) : ts.getValue();
    ts.clear(true);
    ts.clearOptions();
    var foundCurrent = false;
    for (var i = 0; i < __JP_MAPEL_ALL__.length; i++) {
      var m = __JP_MAPEL_ALL__[i];
      if (kelId && String(m.id_kelompok_mata_pelajaran) !== String(kelId)) continue;
      ts.addOption({ value: String(m.kode_pelajaran), text: m.namamatapelajaran });
      if (String(m.kode_pelajaran) === currentVal) foundCurrent = true;
    }
    ts.refreshOptions(false);
    if (foundCurrent && currentVal !== '') {
      ts.setValue(currentVal, true);
    }
  }

  function jpFilterTableRows() {
    var q = (document.getElementById('jpQuickSearch').value || '').toLowerCase().trim();
    var rows = document.querySelectorAll('#jpListTable tbody tr.jp-data-row');
    for (var i = 0; i < rows.length; i++) {
      var hay = rows[i].getAttribute('data-search') || '';
      rows[i].style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
    }
    jpRenderWeeklyGrid();
  }

  function jpAddSlotRow(hari, jm, js, ruangan) {
    hari = hari || 'Senin';
    jm = jm || '07:00';
    js = js || '08:30';
    ruangan = ruangan || '0';

    var wrap = document.getElementById('jpSlotsContainer');
    var div = document.createElement('div');
    div.className = 'jp-slot-row';

    var days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    var dayOpts = '';
    for (var d = 0; d < days.length; d++) {
      dayOpts += '<option value="' + days[d] + '"' + (days[d] === hari ? ' selected' : '') + '>' + days[d] + '</option>';
    }

    var presetOpts = '<option value="">-- Preset JP --</option>';
    for (var p = 0; p < __JP_PRESETS__.length; p++) {
      presetOpts += '<option value="' + __JP_PRESETS__[p].jm + '|' + __JP_PRESETS__[p].js + '">' + __JP_PRESETS__[p].label + '</option>';
    }

    var ruangOpts = '<option value="0">- Pilih Ruangan -</option>';
    for (var r = 0; r < __JP_RUANGAN__.length; r++) {
      var rg = __JP_RUANGAN__[r];
      ruangOpts += '<option value="' + jpEsc(rg.kode_ruangan) + '"' + (String(rg.kode_ruangan) === String(ruangan) ? ' selected' : '') + '>' + jpEsc(rg.label) + '</option>';
    }

    div.innerHTML =
      '<div class="row">' +
        '<div class="col-md-2" style="padding-right:5px;">' +
          '<label style="font-size:11px; margin-bottom:2px;">Hari</label>' +
          '<select name="hari[]" class="form-control input-sm" style="height:34px;" onchange="jpCheckConflict()" required>' + dayOpts + '</select>' +
        '</div>' +
        '<div class="col-md-3" style="padding-right:5px;">' +
          '<label style="font-size:11px; margin-bottom:2px;">Preset Cepat</label>' +
          '<select class="form-control input-sm" style="height:34px;" onchange="jpApplyPreset(this)">' + presetOpts + '</select>' +
        '</div>' +
        '<div class="col-md-2" style="padding-right:5px;">' +
          '<label style="font-size:11px; margin-bottom:2px;">Mulai</label>' +
          '<input type="time" name="jam_mulai[]" class="form-control input-sm jp-jm" style="height:34px;" value="' + jpEsc(jm) + '" onchange="jpCheckConflict()" required>' +
        '</div>' +
        '<div class="col-md-2" style="padding-right:5px;">' +
          '<label style="font-size:11px; margin-bottom:2px;">Selesai</label>' +
          '<input type="time" name="jam_selesai[]" class="form-control input-sm jp-js" style="height:34px;" value="' + jpEsc(js) + '" onchange="jpCheckConflict()" required>' +
        '</div>' +
        '<div class="col-md-2" style="padding-right:5px;">' +
          '<label style="font-size:11px; margin-bottom:2px;">Ruangan</label>' +
          '<select name="ruangan[]" class="form-control jp-ruang-select">' + ruangOpts + '</select>' +
        '</div>' +
        '<div class="col-md-1 text-center" style="padding-top:22px;">' +
          '<button type="button" class="btn btn-xs btn-danger" title="Hapus Baris" onclick="jpRemoveSlotRow(this)"><i class="fa fa-times"></i></button>' +
        '</div>' +
      '</div>';

    wrap.appendChild(div);

    // Aktifkan Tom Select pada dropdown ruangan di baris baru
    var ruangEl = div.querySelector('.jp-ruang-select');
    if (ruangEl && typeof TomSelect !== 'undefined') {
      new TomSelect(ruangEl, {
        create: false,
        maxOptions: 200,
        onChange: function() { jpCheckConflict(); }
      });
    }
  }

  function jpApplyPreset(sel) {
    if (!sel.value) return;
    var parts = sel.value.split('|');
    var row = sel.closest('.jp-slot-row');
    row.querySelector('.jp-jm').value = parts[0];
    row.querySelector('.jp-js').value = parts[1];
    jpCheckConflict();
  }

  function jpRemoveSlotRow(btn) {
    var wrap = document.getElementById('jpSlotsContainer');
    if (wrap.children.length <= 1) {
      alert('Minimal harus ada 1 baris Hari & Jam.');
      return;
    }
    btn.closest('.jp-slot-row').remove();
    jpCheckConflict();
  }

  function jpExportTimetables() {
    var sel = document.getElementById('jpFilterTahun');
    var th = (sel && sel.tomselect) ? sel.tomselect.getValue() : (sel ? sel.value : __JP_ACTIVE_TAHUN__);
    if (!th) th = __JP_ACTIVE_TAHUN__;
    window.location.href = 'export_template_timetables.php?tahun=' + encodeURIComponent(th);
    return false;
  }

  function jpOpenAddModal(prefillHari, prefillJm, prefillJs, prefillKelas) {
    var url = 'index.php?view=jadwalpelajaran&act=tambah_massal'
      + '&tahun=' + encodeURIComponent(__JP_ACTIVE_TAHUN__)
      + '&kelas=' + encodeURIComponent(prefillKelas || __JP_DEFAULT_MODAL_KELAS__);
    if (prefillHari) url += '&hari=' + encodeURIComponent(prefillHari);
    if (prefillJm) url += '&jm=' + encodeURIComponent(prefillJm);
    if (prefillJs) url += '&js=' + encodeURIComponent(prefillJs);
    window.location.href = url;
  }

  function jpOpenEditModal(kodejdwl) {
    document.getElementById('jpFormAlert').style.display = 'none';
    document.getElementById('jpConflictAlert').style.display = 'none';

    $.getJSON('application/jadwal_pelajaran_ajax.php', { action: 'get_detail', id: kodejdwl }, function(res) {
      if (!res || !res.ok) {
        alert((res && res.message) ? res.message : 'Gagal mengambil data jadwal.');
        return;
      }
      var d = res.data;
      document.getElementById('jpModalTitle').innerHTML = '<i class="fa fa-edit"></i> Edit Jadwal Pelajaran';
      document.getElementById('jp_kodejdwl').value = d.kodejdwl;
      jpSetSelectVal('tahun', d.id_tahun_akademik);
      jpSetSelectVal('kelas', d.kode_kelas);
      jpSetSelectVal('kelompok', d.jenis_mapel || '');
      jpRebuildMapelOptions(d.jenis_mapel || '', d.kode_pelajaran);
      jpSetSelectVal('guru', d.nip);
      document.getElementById('jp_kktp').value = d.kktp || '75';
      document.getElementById('jp_aktif').value = d.aktif || 'Ya';
      document.getElementById('jpBtnDeleteInModal').style.display = 'inline-block';

      document.getElementById('jpSlotsContainer').innerHTML = '';
      if (d.slots && d.slots.length > 0) {
        for (var i = 0; i < d.slots.length; i++) {
          jpAddSlotRow(d.slots[i].hari, d.slots[i].jam_mulai, d.slots[i].jam_selesai, d.slots[i].kode_ruangan);
        }
      } else {
        jpAddSlotRow('Senin', '07:00', '08:30', '0');
      }

      $('#modalJadwalQuick').modal('show');
      jpCheckConflict();
    }).fail(function() {
      alert('Gagal menghubungi server untuk mengambil detail jadwal.');
    });
  }

  var __jpConflictTimer = null;
  function jpCheckConflict() {
    if (__jpConflictTimer) clearTimeout(__jpConflictTimer);
    __jpConflictTimer = setTimeout(function() {
      var form = document.getElementById('formJadwalQuick');
      if (!form) return;
      var data = $(form).serializeArray();
      data.push({ name: 'action', value: 'check_conflict' });
      data.push({ name: 'tahun', value: document.getElementById('jp_tahun').value });
      data.push({ name: 'kelas', value: document.getElementById('jp_kelas').value });
      data.push({ name: 'exclude_id', value: document.getElementById('jp_kodejdwl').value });

      $.post('application/jadwal_pelajaran_ajax.php', data, function(res) {
        var box = document.getElementById('jpConflictAlert');
        var list = document.getElementById('jpConflictList');
        if (res && res.ok && res.conflicts && res.conflicts.length > 0) {
          var html = '';
          for (var i = 0; i < res.conflicts.length; i++) {
            html += '<li>' + res.conflicts[i] + '</li>';
          }
          list.innerHTML = html;
          box.style.display = 'block';
        } else {
          box.style.display = 'none';
        }
      }, 'json');
    }, 250);
  }

  function jpSubmitForm(e) {
    e.preventDefault();
    var btn = document.getElementById('jpBtnSave');
    var alertBox = document.getElementById('jpFormAlert');
    alertBox.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyimpan...';

    var data = $('#formJadwalQuick').serializeArray();
    data.push({ name: 'action', value: 'save' });

    $.post('application/jadwal_pelajaran_ajax.php', data, function(res) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-save"></i> Simpan Jadwal';
      if (res && res.ok) {
        var th = encodeURIComponent(document.getElementById('jp_tahun').value);
        var kl = encodeURIComponent(__JP_IS_ALL_CLASSES__ ? 'ALL' : document.getElementById('jp_kelas').value);
        var activeTab = $('.jp-nav-pills li.active a').attr('href') === '#tab_jp_grid' ? '&tab=grid' : '';
        window.location.href = 'index.php?view=jadwalpelajaran&tahun=' + th + '&kelas=' + kl + activeTab;
      } else {
        alertBox.textContent = (res && res.message) ? res.message : 'Gagal menyimpan jadwal.';
        alertBox.style.display = 'block';
      }
    }, 'json').fail(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-save"></i> Simpan Jadwal';
      alertBox.textContent = 'Terjadi kesalahan koneksi ke server.';
      alertBox.style.display = 'block';
    });
    return false;
  }

  function jpDeleteQuick(kodejdwl, namaMapel) {
    if (!confirm('Yakin ingin menghapus jadwal "' + (namaMapel || 'ini') + '" beserta semua jam pelajarannya?')) return;
    $.post('application/jadwal_pelajaran_ajax.php', { action: 'delete', id: kodejdwl }, function(res) {
      if (res && res.ok) {
        var activeTab = $('.jp-nav-pills li.active a').attr('href') === '#tab_jp_grid' ? '&tab=grid' : '';
        window.location.href = 'index.php?view=jadwalpelajaran&tahun=' + encodeURIComponent(__JP_ACTIVE_TAHUN__) + '&kelas=' + encodeURIComponent(__JP_ACTIVE_KELAS__) + activeTab;
      } else {
        alert((res && res.message) ? res.message : 'Gagal menghapus jadwal.');
      }
    }, 'json');
  }

  function jpDeleteCurrent() {
    var id = document.getElementById('jp_kodejdwl').value;
    if (!id || id === '0') return;
    jpDeleteQuick(id, 'jadwal ini');
  }

  function jpSubmitCopySemester(e) {
    e.preventDefault();
    var btn = document.getElementById('jpBtnCopySubmit');
    var alertBox = document.getElementById('jpCopyAlert');
    alertBox.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyalin...';

    var data = $('#formCopySemester').serializeArray();
    data.push({ name: 'action', value: 'copy_semester' });

    $.post('application/jadwal_pelajaran_ajax.php', data, function(res) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-copy"></i> Salin Jadwal Sekarang';
      if (res && res.ok) {
        alert(res.message);
        window.location.reload();
      } else {
        alertBox.textContent = (res && res.message) ? res.message : 'Gagal menyalin jadwal.';
        alertBox.style.display = 'block';
      }
    }, 'json').fail(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa fa-copy"></i> Salin Jadwal Sekarang';
      alertBox.textContent = 'Terjadi kesalahan koneksi ke server.';
      alertBox.style.display = 'block';
    });
    return false;
  }

  // ================= RENDER GRID MINGGUAN INTERAKTIF (1 KELAS & SEMUA KELAS) =================
  function jpTimeToMin(hhmm) {
    var p = String(hhmm || '07:00').split(':');
    return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0);
  }

  function jpBuildOneGridTable(slots, kodeKelas, namaKelas, showHeader) {
    var hasSabtu = false;
    for (var i = 0; i < slots.length; i++) {
      if (slots[i].hari === 'Sabtu') hasSabtu = true;
    }
    var days = hasSabtu ? ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] : ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    var cellMap = {};
    var covered = {};
    for (var s = 0; s < slots.length; s++) {
      var sl = slots[s];
      var sMin = jpTimeToMin(sl.jam_mulai);
      var eMin = jpTimeToMin(sl.jam_selesai);

      var pStart = 1, bestS = 99999;
      for (var pi = 0; pi < __JP_PERIODS__.length; pi++) {
        var diff = Math.abs(jpTimeToMin(__JP_PERIODS__[pi].jm) - sMin);
        if (diff < bestS) { bestS = diff; pStart = __JP_PERIODS__[pi].p; }
      }
      var pEnd = pStart, bestE = 99999;
      for (var pj = 0; pj < __JP_PERIODS__.length; pj++) {
        if (__JP_PERIODS__[pj].p < pStart) continue;
        var diffE = Math.abs(jpTimeToMin(__JP_PERIODS__[pj].js) - eMin);
        if (diffE < bestE) { bestE = diffE; pEnd = __JP_PERIODS__[pj].p; }
      }
      sl._pStart = pStart;
      sl._pEnd = pEnd;

      var key = sl.hari + '|' + pStart;
      if (!cellMap[key]) cellMap[key] = [];
      cellMap[key].push(sl);
      for (var k = pStart + 1; k <= pEnd; k++) {
        covered[sl.hari + '|' + k] = true;
      }
    }

    var klsJs = jpEsc(kodeKelas).replace(/'/g, "\\'");
    var html = '<div class="jp-grid-class-block">';
    if (showHeader) {
      html += '<div class="jp-grid-class-header">' +
                '<span><i class="fa fa-graduation-cap"></i> ' + jpEsc(namaKelas) + ' <small style="font-weight:normal;">(' + slots.length + ' sesi)</small></span>' +
                (__JP_CAN_EDIT__ ? '<button type="button" class="btn btn-xs btn-primary" onclick="jpOpenAddModal(\'Senin\', \'07:00\', \'08:30\', \'' + klsJs + '\')"><i class="fa fa-plus"></i> Tambah</button>' : '') +
              '</div>';
    }
    html += '<div class="table-responsive"><table class="table table-bordered jp-weekly-grid"><thead><tr><th style="width:92px;">Jam Ke</th>';
    for (var d = 0; d < days.length; d++) {
      html += '<th>' + days[d] + '</th>';
    }
    html += '</tr></thead><tbody>';

    for (var r = 0; r < __JP_PERIODS__.length; r++) {
      var per = __JP_PERIODS__[r];
      html += '<tr>';
      html += '<td class="jp-period-col"><b>JP ' + per.p + '</b><br><span class="text-muted">' + per.jm + '-' + per.js + '</span></td>';

      for (var c = 0; c < days.length; c++) {
        var day = days[c];
        var cKey = day + '|' + per.p;
        if (covered[cKey] && !cellMap[cKey]) continue;

        var items = cellMap[cKey] || [];
        if (items.length === 0) {
          if (__JP_CAN_EDIT__) {
            html += '<td class="jp-empty-cell" onclick="jpOpenAddModal(\'' + day + '\', \'' + per.jm + '\', \'' + per.js + '\', \'' + klsJs + '\')">' +
                      '<span class="jp-add-hint"><i class="fa fa-plus-circle"></i> Tambah</span>' +
                    '</td>';
          } else {
            html += '<td></td>';
          }
        } else {
          var span = 1;
          if (items.length === 1) {
            span = Math.max(1, (items[0]._pEnd - per.p) + 1);
          }
          html += '<td' + (span > 1 ? ' rowspan="' + span + '"' : '') + '>';
          for (var m = 0; m < items.length; m++) {
            var it = items[m];
            var col = jpColorFor(it.kode_pelajaran);
            var clickAttr = __JP_CAN_EDIT__ ? ' onclick="jpOpenEditModal(' + parseInt(it.kodejdwl, 10) + ')"' : '';
            html += '<div class="jp-grid-card" style="background:' + col.bg + '; border-left-color:' + col.border + ';"' + clickAttr + ' title="Klik untuk edit jadwal">';
            html += '<div class="jp-grid-card-subj">' + jpEsc(it.namamatapelajaran) + '</div>';
            html += '<div class="jp-grid-card-meta"><i class="fa fa-user"></i> ' + jpEsc(it.nama_guru || '-') + '</div>';
            if (it.nama_ruangan && it.nama_ruangan !== '-') {
              html += '<div class="jp-grid-card-meta"><i class="fa fa-building-o"></i> ' + jpEsc(it.nama_ruangan) + '</div>';
            }
            html += '<div class="jp-grid-card-time"><i class="fa fa-clock-o"></i> ' + jpEsc(it.jam_mulai.substring(0, 5) + ' - ' + it.jam_selesai.substring(0, 5)) + '</div>';
            html += '</div>';
          }
          html += '</td>';
        }
      }
      html += '</tr>';
    }

    html += '</tbody></table></div></div>';
    return html;
  }

  function jpRenderWeeklyGrid() {
    var container = document.getElementById('jpWeeklyGridContainer');
    if (!container) return;

    var qEl = document.getElementById('jpQuickSearch');
    var q = qEl ? (qEl.value || '').toLowerCase().trim() : '';

    var filtered = [];
    for (var i = 0; i < __JP_GRID_SLOTS__.length; i++) {
      var sl = __JP_GRID_SLOTS__[i];
      if (q !== '') {
        var hay = (sl.namamatapelajaran + ' ' + sl.nama_kelas + ' ' + sl.nama_guru + ' ' + sl.hari + ' ' + sl.nama_ruangan).toLowerCase();
        if (hay.indexOf(q) === -1) continue;
      }
      filtered.push(sl);
    }

    if (!__JP_IS_ALL_CLASSES__) {
      container.innerHTML = jpBuildOneGridTable(filtered, __JP_ACTIVE_KELAS__, '', false);
      return;
    }

    // Mode Semua Kelas: kelompokkan per kelas
    var byClass = {};
    var classOrder = [];
    for (var j = 0; j < filtered.length; j++) {
      var kc = filtered[j].kode_kelas;
      if (!byClass[kc]) {
        byClass[kc] = { nama: filtered[j].nama_kelas || kc, slots: [] };
        classOrder.push(kc);
      }
      byClass[kc].slots.push(filtered[j]);
    }

    if (classOrder.length === 0) {
      container.innerHTML = '<div class="alert alert-info text-center">Belum ada jadwal yang cocok untuk ditampilkan di Grid Mingguan. Pilih 1 kelas atau klik <b>+ Tambah Jadwal</b>.</div>';
      return;
    }

    classOrder.sort(function(a, b) {
      return String(byClass[a].nama).localeCompare(String(byClass[b].nama));
    });

    var outHtml = '';
    for (var ci = 0; ci < classOrder.length; ci++) {
      var cCode = classOrder[ci];
      outHtml += jpBuildOneGridTable(byClass[cCode].slots, cCode, byClass[cCode].nama, true);
    }
    container.innerHTML = outHtml;
  }

  $(document).ready(function() {
    jpInitTomSelects();
    jpRenderWeeklyGrid();
    if (window.location.search.indexOf('tab=grid') !== -1) {
      $('a[href="#tab_jp_grid"]').tab('show');
    }
  });
</script>
