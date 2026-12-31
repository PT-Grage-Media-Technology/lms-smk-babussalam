<?php
cek_session_admin();
?>
<style>
  .ipk-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  .ipk-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #3c8dbc;
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    margin-right: 8px;
  }
  .ipk-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 12px 0;
    display: flex;
    align-items: center;
  }
  .ipk-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 991px) {
    .ipk-kpi-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 575px) {
    .ipk-kpi-grid { grid-template-columns: 1fr; }
  }
  .ipk-kpi {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    background: #f8fafc;
  }
  .ipk-kpi-num {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }
  .ipk-kpi-label {
    font-size: 12px;
    color: #64748b;
    margin-top: 4px;
  }
  .ipk-kpi.kpi-move { background: #f0f9ff; border-color: #bae6fd; }
  .ipk-kpi.kpi-move .ipk-kpi-num { color: #0284c7; }
  .ipk-kpi.kpi-same { background: #f0fdf4; border-color: #bbf7d0; }
  .ipk-kpi.kpi-same .ipk-kpi-num { color: #16a34a; }
  .ipk-kpi.kpi-excel { background: #fef2f2; border-color: #fecaca; }
  .ipk-kpi.kpi-excel .ipk-kpi-num { color: #dc2626; }
  .ipk-kpi.kpi-lms { background: #fffbeb; border-color: #fde68a; }
  .ipk-kpi.kpi-lms .ipk-kpi-num { color: #d97706; }

  .ipk-diff-old {
    color: #b91c1c;
    background: #fee2e2;
    padding: 2px 7px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 12px;
    text-decoration: line-through;
    white-space: nowrap;
  }
  .ipk-diff-new {
    color: #047857;
    background: #d1fae5;
    padding: 2px 7px;
    border-radius: 4px;
    font-weight: 700;
    font-size: 12px;
    white-space: nowrap;
  }
  .ipk-scroll-table {
    max-height: 420px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
  }
  .ipk-scroll-table table {
    margin-bottom: 0;
  }
  .ipk-scroll-table thead th {
    position: sticky;
    top: 0;
    background: #f1f5f9;
    z-index: 2;
  }
</style>

<div class="col-xs-12">
  <div class="box box-primary">
    <div class="box-header with-border" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
      <h3 class="box-title" style="font-weight:700;">
        <i class="fa fa-exchange text-primary"></i> Perpindahan Kelas Siswa dari Excel
      </h3>
      <a href="index.php?view=siswa" class="btn btn-default btn-sm">
        <i class="fa fa-arrow-left"></i> Kembali ke Master Siswa
      </a>
    </div>

    <div class="box-body">
      <!-- STEP 1: UPLOAD EXCEL -->
      <div class="ipk-card" id="ipk-step1">
        <div class="ipk-section-title">
          <span class="ipk-step-badge">1</span> Upload File Excel Data Siswa Terbaru (.xlsx)
        </div>
        <p class="text-muted" style="margin-bottom:12px; font-size:13px;">
          Upload file Excel terbaru sekolah Anda (boleh multi-sheet per kelas). Sistem akan membandingkan kelas siswa saat ini di LMS (<strong>kelas asal</strong>) dengan kelas pada Excel (<strong>kelas tujuan / acuan terbaru</strong>) <strong>sebelum</strong> ada perpindahan yang disimpan.
        </p>
        <div class="row">
          <div class="col-md-7 col-sm-8">
            <input type="file" id="ipk-file-input" class="form-control" accept=".xlsx">
          </div>
          <div class="col-md-5 col-sm-4">
            <button type="button" id="ipk-btn-parse" class="btn btn-primary">
              <i class="fa fa-search"></i> Analisa File Excel
            </button>
          </div>
        </div>
        <div id="ipk-file-info" style="margin-top:10px; display:none; padding:8px 12px;" class="alert alert-info"></div>
      </div>

      <!-- STEP 2: PILIH SHEET & KUNCI PENCOCOKAN -->
      <div class="ipk-card" id="ipk-step2" style="display:none;">
        <div class="ipk-section-title">
          <span class="ipk-step-badge">2</span> Pilih Sheet Kelas &amp; Kunci Pencocokan Siswa
        </div>

        <div class="row">
          <div class="col-md-8">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <strong><i class="fa fa-table text-primary"></i> Pilih Sheet &amp; Kelas Tujuan di LMS</strong>
              <div>
                <button type="button" class="btn btn-xs btn-default" id="ipk-sheets-all">Pilih Semua Valid</button>
                <button type="button" class="btn btn-xs btn-default" id="ipk-sheets-none">Batal Semua</button>
              </div>
            </div>
            <div class="ipk-scroll-table" style="max-height:320px;">
              <table class="table table-condensed table-bordered table-hover" style="font-size:12px;">
                <thead>
                  <tr>
                    <th width="38" class="text-center">Pilih</th>
                    <th>Sheet Excel</th>
                    <th width="65" class="text-center">Siswa</th>
                    <th>Kelas Tujuan di LMS (Data Terbaru)</th>
                  </tr>
                </thead>
                <tbody id="ipk-sheets-tbody"></tbody>
              </table>
            </div>
            <small class="text-muted" style="display:block; margin-top:6px;">
              <i class="fa fa-info-circle"></i> Jika nama sheet belum cocok otomatis, pilih kelas tujuan di dropdown.
            </small>
          </div>

          <div class="col-md-4">
            <div class="form-group">
              <label style="font-size:12px;">Cocokkan Siswa Berdasarkan:</label>
              <select id="ipk-match-key" class="form-control input-sm">
                <option value="nisn" selected>NISN (Disarankan)</option>
                <option value="nipd">NIPD</option>
                <option value="nama">Nama Siswa</option>
              </select>
            </div>

            <div class="alert alert-info" style="font-size:12px; padding:8px 10px; margin-top:14px; margin-bottom:0;">
              <i class="fa fa-archive"></i> Riwayat kelas lama akan <strong>otomatis diarsipkan</strong> ke <code>rb_riwayat_kelas_siswa</code> saat perpindahan diterapkan.
            </div>

            <button type="button" id="ipk-btn-preview" class="btn btn-success btn-block" style="margin-top:14px;">
              <i class="fa fa-exchange"></i> Bandingkan Kelas (Preview)
            </button>
          </div>
        </div>
      </div>

      <!-- STEP 3: HASIL PERBANDINGAN & EKSEKUSI -->
      <div class="ipk-card" id="ipk-step3" style="display:none;">
        <div class="ipk-section-title" style="justify-content:space-between; flex-wrap:wrap; gap:10px;">
          <div><span class="ipk-step-badge">3</span> Hasil Perbandingan Kelas (Belum Dipindahkan)</div>
          <button type="button" id="ipk-btn-apply" class="btn btn-primary" disabled>
            <i class="fa fa-exchange"></i> Terapkan Perpindahan Terpilih (<span id="ipk-selected-count">0</span> Siswa)
          </button>
        </div>

        <div class="ipk-kpi-grid">
          <div class="ipk-kpi kpi-move">
            <div class="ipk-kpi-num" id="ipk-kpi-move">0</div>
            <div class="ipk-kpi-label">Perlu Dipindahkan (Kelas Berbeda)</div>
          </div>
          <div class="ipk-kpi kpi-same">
            <div class="ipk-kpi-num" id="ipk-kpi-same">0</div>
            <div class="ipk-kpi-label">Sudah Sesuai (Kelas Sama)</div>
          </div>
          <div class="ipk-kpi kpi-excel">
            <div class="ipk-kpi-num" id="ipk-kpi-excel">0</div>
            <div class="ipk-kpi-label">Ada di Excel, Tidak Ada di LMS</div>
          </div>
          <div class="ipk-kpi kpi-lms">
            <div class="ipk-kpi-num" id="ipk-kpi-lms">0</div>
            <div class="ipk-kpi-label">Aktif di LMS, Tidak Ada di Excel</div>
          </div>
        </div>

        <div id="ipk-apply-result" style="display:none; margin-bottom:14px;"></div>

        <ul class="nav nav-tabs" style="margin-bottom:12px;">
          <li class="active"><a href="#ipk-tab-move" data-toggle="tab"><i class="fa fa-exchange text-primary"></i> Akan Dipindahkan (<span id="ipk-cnt-move">0</span>)</a></li>
          <li><a href="#ipk-tab-excel" data-toggle="tab"><i class="fa fa-warning text-danger"></i> Tidak Ada di LMS (<span id="ipk-cnt-excel">0</span>)</a></li>
        </ul>

        <div class="tab-content">
          <!-- TAB 1: AKAN DIPINDAHKAN -->
          <div class="tab-pane active" id="ipk-tab-move">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
              <div>
                <button type="button" class="btn btn-xs btn-default" id="ipk-check-all">Pilih Semua</button>
                <button type="button" class="btn btn-xs btn-default" id="ipk-uncheck-all">Batal Semua</button>
              </div>
              <input type="text" id="ipk-search-move" class="form-control input-sm" placeholder="Cari nama / NISN / kelas..." style="max-width:260px;">
            </div>
            <div class="ipk-scroll-table">
              <table class="table table-condensed table-bordered table-striped table-hover" style="font-size:12px;">
                <thead>
                  <tr>
                    <th width="36" class="text-center"><input type="checkbox" id="ipk-master-check" checked></th>
                    <th width="105">NISN</th>
                    <th width="110">NIPD</th>
                    <th>Nama Siswa</th>
                    <th width="150" class="text-center">Kelas Asal (LMS)</th>
                    <th width="30" class="text-center"><i class="fa fa-long-arrow-right"></i></th>
                    <th width="150" class="text-center">Kelas Tujuan (Excel)</th>
                    <th width="100" class="text-center">Status</th>
                    <th width="110">Sheet</th>
                  </tr>
                </thead>
                <tbody id="ipk-tbody-move"></tbody>
              </table>
            </div>
          </div>

          <!-- TAB 2: TIDAK DITEMUKAN DI LMS -->
          <div class="tab-pane" id="ipk-tab-excel">
            <div class="ipk-scroll-table">
              <table class="table table-condensed table-bordered table-striped" style="font-size:12px;">
                <thead>
                  <tr>
                    <th width="40" class="text-center">No</th>
                    <th width="110">NISN</th>
                    <th width="115">NIPD</th>
                    <th>Nama di Excel</th>
                    <th width="160">Kelas Tujuan (Excel)</th>
                    <th>Sheet / Baris</th>
                  </tr>
                </thead>
                <tbody id="ipk-tbody-excel"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var state = {
    token: '',
    lmsClasses: [],
    sheets: [],
    toMove: [],
    alreadySame: [],
    onlyInLms: []
  };

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function postForm(formData, onDone) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'application/import_pindah_kelas_ajax.php', true);
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) return;
      var resp = null;
      try {
        resp = JSON.parse(xhr.responseText);
      } catch (e) {
        resp = { ok: false, message: 'Respon server tidak valid.' };
      }
      onDone(resp);
    };
    xhr.send(formData);
  }

  function updateSelectedCount() {
    var checks = document.querySelectorAll('.ipk-row-check:checked');
    var count = checks.length;
    document.getElementById('ipk-selected-count').textContent = count;
    document.getElementById('ipk-btn-apply').disabled = (count === 0);
  }

  function renderSheets() {
    var tbody = document.getElementById('ipk-sheets-tbody');
    var html = '';
    for (var i = 0; i < state.sheets.length; i++) {
      var s = state.sheets[i];
      var checked = (s.valid && s.row_count > 0 && s.matched_kelas !== '') ? 'checked' : '';
      var disabled = (!s.valid || s.row_count === 0) ? 'disabled' : '';
      var opts = '<option value="">-- Pilih Kelas --</option>';
      for (var j = 0; j < state.lmsClasses.length; j++) {
        var c = state.lmsClasses[j];
        var sel = (c.kode_kelas === s.matched_kelas) ? 'selected' : '';
        opts += '<option value="' + esc(c.kode_kelas) + '" ' + sel + '>' + esc(c.kode_kelas + ' - ' + c.nama_kelas) + '</option>';
      }
      var hint = !s.valid ? ' <span class="label label-default">Bukan sheet siswa</span>' : (s.class_text ? '<br><small class="text-muted">Terdeteksi: ' + esc(s.class_text) + '</small>' : '');
      html += '<tr>'
        + '<td class="text-center"><input type="checkbox" class="ipk-sheet-check" data-idx="' + s.index + '" ' + checked + ' ' + disabled + '></td>'
        + '<td><strong>' + esc(s.name) + '</strong>' + hint + '</td>'
        + '<td class="text-center">' + s.row_count + '</td>'
        + '<td><select class="form-control input-sm ipk-sheet-kelas" data-idx="' + s.index + '" ' + disabled + '>' + opts + '</select></td>'
        + '</tr>';
    }
    tbody.innerHTML = html;
  }

  function renderMoveRows(filterText) {
    var q = (filterText || '').toLowerCase().trim();
    var tbody = document.getElementById('ipk-tbody-move');
    var html = '';

    // 1. Siswa yang akan dipindahkan (checkbox aktif & tercentang)
    for (var i = 0; i < state.toMove.length; i++) {
      var r = state.toMove[i];
      var hay = (r.nama + ' ' + r.nisn + ' ' + r.nipd + ' ' + r.nama_kelas_asal + ' ' + r.nama_kelas_tujuan + ' ' + r.status_aksi + ' ' + r.sheet).toLowerCase();
      if (q && hay.indexOf(q) === -1) continue;
      var badgeCls = (r.status_aksi === 'Naik Kelas') ? 'label-success' : ((r.status_aksi === 'Tinggal Kelas') ? 'label-warning' : 'label-info');
      var typoNote = (r.match_type === 'typo')
        ? '<br><small class="label label-warning" title="Nama di Excel berbeda tipis dengan LMS">Typo ' + esc(r.match_score) + '%: ' + esc(r.excel_nama) + '</small>'
        : '';
      html += '<tr>'
        + '<td class="text-center"><input type="checkbox" class="ipk-row-check" value="' + r.id_siswa + '" checked></td>'
        + '<td>' + esc(r.nisn) + '</td>'
        + '<td>' + esc(r.nipd) + '</td>'
        + '<td><strong>' + esc(r.nama) + '</strong>' + (r.status_siswa !== 'Aktif' ? ' <span class="label label-default">' + esc(r.status_siswa) + '</span>' : '') + typoNote + '</td>'
        + '<td class="text-center"><span class="ipk-diff-old">' + esc(r.nama_kelas_asal) + '</span></td>'
        + '<td class="text-center"><i class="fa fa-long-arrow-right text-muted"></i></td>'
        + '<td class="text-center"><span class="ipk-diff-new">' + esc(r.nama_kelas_tujuan) + '</span></td>'
        + '<td class="text-center"><span class="label ' + badgeCls + '">' + esc(r.status_aksi) + '</span></td>'
        + '<td>' + esc(r.sheet) + '</td>'
        + '</tr>';
    }

    // 2. Siswa yang sudah sesuai (checkbox disabled, kelas asal & tujuan dikosongkan, status "sudah sesuai")
    for (var j = 0; j < state.alreadySame.length; j++) {
      var sm = state.alreadySame[j];
      var haySame = (sm.nama + ' ' + sm.nisn + ' ' + sm.nipd + ' sudah sesuai ' + (sm.sheet || '')).toLowerCase();
      if (q && haySame.indexOf(q) === -1) continue;
      var smTypo = (sm.match_type === 'typo')
        ? '<br><small class="label label-warning" title="Nama di Excel berbeda tipis dengan LMS">Typo ' + esc(sm.match_score) + '%: ' + esc(sm.excel_nama) + '</small>'
        : '';
      html += '<tr class="text-muted" style="background:#f9fafb;">'
        + '<td class="text-center"><input type="checkbox" disabled></td>'
        + '<td>' + esc(sm.nisn) + '</td>'
        + '<td>' + esc(sm.nipd) + '</td>'
        + '<td>' + esc(sm.nama) + smTypo + '</td>'
        + '<td class="text-center">-</td>'
        + '<td class="text-center">-</td>'
        + '<td class="text-center">-</td>'
        + '<td class="text-center"><span class="label label-success">sudah sesuai</span></td>'
        + '<td>' + esc(sm.sheet) + '</td>'
        + '</tr>';
    }

    // 3. Siswa aktif di LMS tapi tidak ada di Excel (checkbox disabled, keterangan "tidak ada di excel")
    for (var k = 0; k < state.onlyInLms.length; k++) {
      var lm = state.onlyInLms[k];
      var hayLms = (lm.nama + ' ' + lm.nisn + ' ' + lm.nipd + ' ' + (lm.kelas_nama || '') + ' tidak ada di excel').toLowerCase();
      if (q && hayLms.indexOf(q) === -1) continue;
      html += '<tr class="text-muted" style="background:#fffbeb;">'
        + '<td class="text-center"><input type="checkbox" disabled></td>'
        + '<td>' + esc(lm.nisn) + '</td>'
        + '<td>' + esc(lm.nipd) + '</td>'
        + '<td>' + esc(lm.nama) + '</td>'
        + '<td class="text-center">' + esc(lm.kelas_nama) + '</td>'
        + '<td class="text-center">-</td>'
        + '<td class="text-center">-</td>'
        + '<td class="text-center"><span class="label label-warning">tidak ada di excel</span></td>'
        + '<td>-</td>'
        + '</tr>';
    }

    if (!html) {
      html = '<tr><td colspan="9" class="text-center text-muted" style="padding:20px;">Tidak ada data siswa.</td></tr>';
    }
    tbody.innerHTML = html;
    var rowChecks = tbody.querySelectorAll('.ipk-row-check');
    for (var m = 0; m < rowChecks.length; m++) {
      rowChecks[m].addEventListener('change', updateSelectedCount);
    }
    updateSelectedCount();
  }

  document.getElementById('ipk-btn-parse').addEventListener('click', function () {
    var input = document.getElementById('ipk-file-input');
    if (!input.files || !input.files[0]) {
      alert('Pilih file Excel (.xlsx) terlebih dahulu.');
      return;
    }
    var btn = this;
    var orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Membaca...';

    var fd = new FormData();
    fd.append('action', 'parse');
    fd.append('excel_file', input.files[0]);

    postForm(fd, function (resp) {
      btn.disabled = false;
      btn.innerHTML = orig;
      var info = document.getElementById('ipk-file-info');
      if (!resp || !resp.ok) {
        info.className = 'alert alert-danger';
        info.style.display = 'block';
        info.innerHTML = '<i class="fa fa-times-circle"></i> ' + esc(resp ? resp.message : 'Gagal membaca file.');
        return;
      }
      state.token = resp.token;
      state.sheets = resp.sheets || [];
      state.lmsClasses = resp.lms_classes || [];

      // Auto-set kunci pencocokan ke Nama Siswa jika file Excel tidak memiliki kolom NISN
      var anyNisn = false, anyNipd = false;
      for (var si = 0; si < state.sheets.length; si++) {
        if (state.sheets[si].has_col_nisn) anyNisn = true;
        if (state.sheets[si].has_col_nipd) anyNipd = true;
      }
      var matchKeyEl = document.getElementById('ipk-match-key');
      if (!anyNisn && anyNipd) {
        matchKeyEl.value = 'nipd';
      } else if (!anyNisn && !anyNipd) {
        matchKeyEl.value = 'nama';
      } else {
        matchKeyEl.value = 'nisn';
      }

      info.className = 'alert alert-success';
      info.style.display = 'block';
      info.innerHTML = '<i class="fa fa-check-circle"></i> Berhasil membaca <strong>' + esc(resp.filename) + '</strong> (' + state.sheets.length + ' sheet ditemukan).';
      renderSheets();
      document.getElementById('ipk-step2').style.display = 'block';
      document.getElementById('ipk-step3').style.display = 'none';
    });
  });

  document.getElementById('ipk-sheets-all').addEventListener('click', function () {
    var cbs = document.querySelectorAll('.ipk-sheet-check:not(:disabled)');
    for (var i = 0; i < cbs.length; i++) cbs[i].checked = true;
  });
  document.getElementById('ipk-sheets-none').addEventListener('click', function () {
    var cbs = document.querySelectorAll('.ipk-sheet-check');
    for (var i = 0; i < cbs.length; i++) cbs[i].checked = false;
  });

  function collectSheetMap() {
    var map = {};
    var cbs = document.querySelectorAll('.ipk-sheet-check:checked');
    for (var i = 0; i < cbs.length; i++) {
      var idx = cbs[i].getAttribute('data-idx');
      var sel = document.querySelector('.ipk-sheet-kelas[data-idx="' + idx + '"]');
      if (sel && sel.value) {
        map[idx] = sel.value;
      }
    }
    return map;
  }

  function runPreview(keepResult) {
    var map = collectSheetMap();
    if (Object.keys(map).length === 0) {
      alert('Pilih minimal satu sheet dan pastikan kelas tujuan di dropdown sudah terisi.');
      return;
    }
    var btn = document.getElementById('ipk-btn-preview');
    var orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Membandingkan...';

    var fd = new FormData();
    fd.append('action', 'preview');
    fd.append('token', state.token);
    fd.append('sheet_map', JSON.stringify(map));
    fd.append('match_key', document.getElementById('ipk-match-key').value);

    postForm(fd, function (resp) {
      btn.disabled = false;
      btn.innerHTML = orig;
      if (!resp || !resp.ok) {
        alert(resp ? resp.message : 'Gagal memproses preview.');
        return;
      }
      var s = resp.summary;
      state.toMove = resp.to_move || [];
      state.alreadySame = resp.already_same || [];
      state.onlyInLms = resp.only_in_lms || [];
      document.getElementById('ipk-kpi-move').textContent = s.move_count;
      document.getElementById('ipk-kpi-same').textContent = s.same_count;
      document.getElementById('ipk-kpi-excel').textContent = s.unmatched_excel;
      document.getElementById('ipk-kpi-lms').textContent = s.only_in_lms;
      document.getElementById('ipk-cnt-move').textContent = s.move_count;
      document.getElementById('ipk-cnt-excel').textContent = s.unmatched_excel;
      if (!keepResult) {
        document.getElementById('ipk-apply-result').style.display = 'none';
      }

      renderMoveRows('');

      var excHtml = '';
      var excArr = resp.unmatched_excel || [];
      for (var j = 0; j < excArr.length; j++) {
        var ex = excArr[j];
        excHtml += '<tr><td class="text-center">' + (j + 1) + '</td><td>' + esc(ex.nisn) + '</td><td>' + esc(ex.nipd) + '</td><td>' + esc(ex.nama) + '</td><td>' + esc(ex.target_kelas_nama) + '</td><td>' + esc(ex.sheet) + ' (baris ' + ex.excel_row + ')</td></tr>';
      }
      document.getElementById('ipk-tbody-excel').innerHTML = excHtml || '<tr><td colspan="6" class="text-center text-muted" style="padding:20px;">Semua siswa Excel ditemukan di LMS.</td></tr>';

      document.getElementById('ipk-step3').style.display = 'block';
    });
  }

  document.getElementById('ipk-btn-preview').addEventListener('click', function () {
    runPreview(false);
  });

  document.getElementById('ipk-search-move').addEventListener('input', function () {
    renderMoveRows(this.value);
  });

  document.getElementById('ipk-master-check').addEventListener('change', function () {
    var cbs = document.querySelectorAll('.ipk-row-check');
    for (var i = 0; i < cbs.length; i++) cbs[i].checked = this.checked;
    updateSelectedCount();
  });

  document.getElementById('ipk-check-all').addEventListener('click', function () {
    var cbs = document.querySelectorAll('.ipk-row-check');
    for (var i = 0; i < cbs.length; i++) cbs[i].checked = true;
    document.getElementById('ipk-master-check').checked = true;
    updateSelectedCount();
  });

  document.getElementById('ipk-uncheck-all').addEventListener('click', function () {
    var cbs = document.querySelectorAll('.ipk-row-check');
    for (var i = 0; i < cbs.length; i++) cbs[i].checked = false;
    document.getElementById('ipk-master-check').checked = false;
    updateSelectedCount();
  });

  function runApplyMove(ids, btn) {
    var orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memindahkan...';

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Memindahkan Siswa...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: function() { Swal.showLoading(); }
      });
    }

    var fd = new FormData();
    fd.append('action', 'apply');
    fd.append('token', state.token);
    fd.append('sheet_map', JSON.stringify(collectSheetMap()));
    fd.append('match_key', document.getElementById('ipk-match-key').value);
    fd.append('selected_ids', JSON.stringify(ids));

    postForm(fd, function (resp) {
      btn.disabled = false;
      btn.innerHTML = orig;
      var box = document.getElementById('ipk-apply-result');
      if (!resp || !resp.ok) {
        var errMsg = resp && resp.message ? resp.message : 'Gagal memindahkan siswa.';
        box.className = 'alert alert-danger';
        box.style.display = 'block';
        box.innerHTML = '<i class="fa fa-times-circle"></i> ' + esc(errMsg);
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Perpindahan Gagal', html: esc(errMsg) });
        } else {
          alert(errMsg);
        }
        return;
      }
      var msg = '<i class="fa fa-check-circle"></i> Berhasil memindahkan <strong>' + resp.moved + ' siswa</strong>';
      if (resp.archived > 0) msg += ' (diarsipkan: ' + resp.archived + ')';
      if (resp.failed > 0) msg += ', gagal: ' + resp.failed;
      msg += '.';
      box.className = resp.failed > 0 ? 'alert alert-warning' : 'alert alert-success';
      box.style.display = 'block';
      box.innerHTML = msg;

      if (typeof Swal !== 'undefined') {
        var swalBody = 'Berhasil memindahkan <b>' + resp.moved + ' siswa</b> ke kelas tujuan sesuai Excel.';
        if (resp.archived > 0) swalBody += '<br>Diarsipkan: <b>' + resp.archived + ' siswa</b>.';
        if (resp.failed > 0) swalBody += '<br>Gagal: <b>' + resp.failed + ' siswa</b>.';
        Swal.fire({
          icon: resp.failed > 0 ? 'warning' : 'success',
          title: 'Perpindahan Selesai!',
          html: swalBody,
          confirmButtonColor: '#3c8dbc',
          confirmButtonText: 'OK & Refresh Preview'
        }).then(function() {
          runPreview(true);
        });
      } else {
        runPreview(true);
      }
    });
  }

  document.getElementById('ipk-btn-apply').addEventListener('click', function () {
    var checks = document.querySelectorAll('.ipk-row-check:checked');
    if (checks.length === 0) return;

    var ids = [];
    for (var i = 0; i < checks.length; i++) ids.push(parseInt(checks[i].value, 10));

    var btn = this;
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'question',
        title: 'Konfirmasi Perpindahan Kelas',
        html: 'Anda akan memindahkan <b>' + ids.length + ' siswa terpilih</b> ke kelas tujuan sesuai file Excel.<br><br><small>Riwayat kelas sebelumnya akan otomatis diarsipkan sesuai sistem.</small>',
        showCancelButton: true,
        confirmButtonColor: '#3c8dbc',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa fa-check"></i> Ya, Pindahkan Sekarang',
        cancelButtonText: 'Batal',
        reverseButtons: true
      }).then(function(r) {
        if (r.isConfirmed) {
          runApplyMove(ids, btn);
        }
      });
    } else if (confirm('Yakin ingin memindahkan ' + ids.length + ' siswa terpilih ke kelas tujuan sesuai Excel?')) {
      runApplyMove(ids, btn);
    }
  });
})();
</script>
