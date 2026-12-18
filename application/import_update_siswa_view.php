<?php
cek_session_admin();
?>
<style>
  .ius-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  .ius-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #0284c7;
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    margin-right: 8px;
  }
  .ius-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 12px 0;
    display: flex;
    align-items: center;
  }
  .ius-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 991px) {
    .ius-kpi-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 575px) {
    .ius-kpi-grid { grid-template-columns: 1fr; }
  }
  .ius-kpi {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    background: #f8fafc;
  }
  .ius-kpi-num {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }
  .ius-kpi-label {
    font-size: 12px;
    color: #64748b;
    margin-top: 4px;
  }
  .ius-kpi.kpi-update { background: #f0f9ff; border-color: #bae6fd; }
  .ius-kpi.kpi-update .ius-kpi-num { color: #0284c7; }
  .ius-kpi.kpi-same { background: #f8fafc; border-color: #e2e8f0; }
  .ius-kpi.kpi-same .ius-kpi-num { color: #475569; }
  .ius-kpi.kpi-excel { background: #fef2f2; border-color: #fecaca; }
  .ius-kpi.kpi-excel .ius-kpi-num { color: #dc2626; }
  .ius-kpi.kpi-lms { background: #fffbeb; border-color: #fde68a; }
  .ius-kpi.kpi-lms .ius-kpi-num { color: #d97706; }

  .ius-diff-old {
    color: #b91c1c;
    background: #fee2e2;
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
    font-size: 12px;
    text-decoration: line-through;
  }
  .ius-diff-new {
    color: #047857;
    background: #d1fae5;
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
    font-size: 12px;
    font-weight: 600;
  }
  .ius-badge-mismatch {
    display: inline-block;
    background: #dc2626;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
  }
  .ius-badge-warn {
    display: inline-block;
    background: #d97706;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
  }
  .ius-badge-info {
    display: inline-block;
    background: #0284c7;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
  }
  .ius-scroll-table {
    max-height: 360px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
  }
  .ius-scroll-table table {
    margin-bottom: 0;
  }
  .ius-scroll-table thead th {
    position: sticky;
    top: 0;
    background: #f1f5f9;
    z-index: 2;
  }
  .ius-col-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
    max-height: 320px;
    overflow-y: auto;
    padding: 8px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
  }
  @media (max-width: 767px) {
    .ius-col-grid { grid-template-columns: 1fr; }
  }
  .ius-col-item {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
  }
  .ius-col-item.active-col {
    border-color: #0284c7;
    background: #f0f9ff;
  }
</style>

<div class="col-xs-12">
  <div class="box box-primary">
    <div class="box-header with-border" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
      <h3 class="box-title" style="font-weight:700;">
        <i class="fa fa-file-excel-o text-success"></i> Update &amp; Rekonsiliasi Data Siswa dari Excel (Multi-Sheet)
      </h3>
      <a href="index.php?view=siswa" class="btn btn-default btn-sm">
        <i class="fa fa-arrow-left"></i> Kembali ke Master Siswa
      </a>
    </div>

    <div class="box-body">
      <!-- STEP 1: UPLOAD EXCEL -->
      <div class="ius-card" id="ius-step1">
        <div class="ius-section-title">
          <span class="ius-step-badge">1</span> Upload File Excel Data Siswa (.xlsx)
        </div>
        <p class="text-muted" style="margin-bottom:12px; font-size:13px;">
          Upload file Excel asli sekolah Anda (boleh banyak sheet per kelas dan header 2 baris). Sistem akan otomatis mendeteksi sheet kelas, kolom, serta membandingkan data Excel vs LMS <strong>sebelum</strong> ada data yang diubah.
        </p>
        <div class="row">
          <div class="col-md-7 col-sm-8">
            <input type="file" id="ius-file-input" class="form-control" accept=".xlsx">
          </div>
          <div class="col-md-5 col-sm-4" style="margin-top:0;">
            <button type="button" id="ius-btn-parse" class="btn btn-primary">
              <i class="fa fa-search"></i> Analisa File Excel
            </button>
          </div>
        </div>
        <div id="ius-file-info" style="margin-top:10px; display:none;" class="alert alert-info" style="padding:8px 12px;"></div>
      </div>

      <!-- STEP 2: PILIH SHEET & KOLOM UPDATE -->
      <div class="ius-card" id="ius-step2" style="display:none;">
        <div class="ius-section-title">
          <span class="ius-step-badge">2</span> Pilih Sheet Kelas, Kunci Pencocokan &amp; Kolom yang Mau Di-update
        </div>

        <div class="row">
          <!-- Kiri: Pemetaan Sheet -> Kelas LMS -->
          <div class="col-md-6">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <strong><i class="fa fa-table text-primary"></i> Pilih Sheet &amp; Kelas LMS</strong>
              <div>
                <button type="button" class="btn btn-xs btn-default" id="ius-sheets-all">Pilih Semua Valid</button>
                <button type="button" class="btn btn-xs btn-default" id="ius-sheets-none">Batal Semua</button>
              </div>
            </div>
            <div class="ius-scroll-table">
              <table class="table table-condensed table-bordered table-hover" style="font-size:12px;">
                <thead>
                  <tr>
                    <th width="34" class="text-center">Pilih</th>
                    <th>Sheet Excel</th>
                    <th width="60" class="text-center">Siswa</th>
                    <th>Kelas Tujuan di LMS</th>
                  </tr>
                </thead>
                <tbody id="ius-sheets-tbody"></tbody>
              </table>
            </div>
            <small class="text-muted" style="display:block; margin-top:6px;">
              <i class="fa fa-info-circle"></i> Tidak perlu ubah nama sheet di Excel. Jika auto-match kurang pas, cukup pilih kelasnya di dropdown.
            </small>
          </div>

          <!-- Kanan: Kunci Pencocokan & Checklist Kolom -->
          <div class="col-md-6">
            <div class="row" style="margin-bottom:10px;">
              <div class="col-sm-6">
                <label style="font-size:12px;">Cocokkan Siswa Berdasarkan (Kunci):</label>
                <select id="ius-match-key" class="form-control input-sm">
                  <option value="nisn" selected>NISN (Cocokkan berdasarkan NISN)</option>
                  <option value="nama">Nama Siswa (Cocokkan Nama dalam Kelas &mdash; untuk update NISN/NIPD)</option>
                  <option value="nipd">NIPD (Cocokkan berdasarkan NIPD)</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label style="font-size:12px;">Cakupan Pencarian di LMS:</label>
                <select id="ius-scope" class="form-control input-sm">
                  <option value="class" selected>Ketat Per Kelas (Sesuai Sheet)</option>
                  <option value="all">Cari di Seluruh Kelas LMS</option>
                </select>
              </div>
            </div>

            <div style="margin-bottom:10px;">
              <label style="font-weight:normal; font-size:12px; cursor:pointer;">
                <input type="checkbox" id="ius-ignore-empty" checked>
                <strong>Abaikan sel kosong di Excel</strong> (data lama di LMS tidak akan tertimpa menjadi kosong)
              </label>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; flex-wrap:wrap; gap:6px;">
              <strong><i class="fa fa-check-square-o text-success"></i> Kolom yang Mau Di-update:</strong>
              <div>
                <button type="button" class="btn btn-xs btn-info" id="ius-col-only-nipd">NIPD Saja</button>
                <button type="button" class="btn btn-xs btn-primary" id="ius-col-nisn-nipd">NISN &amp; NIPD</button>
                <button type="button" class="btn btn-xs btn-default" id="ius-col-all">Semua Terpetakan</button>
                <button type="button" class="btn btn-xs btn-default" id="ius-col-none">Kosongkan</button>
              </div>
            </div>
            <small class="text-muted" style="display:block; margin-bottom:6px; font-size:11px;">
              <i class="fa fa-info-circle"></i> <b>Atas (tebal)</b> = header dari file Excel &nbsp;|&nbsp; <b>Dropdown bawah</b> = kolom tujuan di tabel <code>rb_siswa</code> LMS.
            </small>
            <div id="ius-columns-grid" class="ius-col-grid"></div>
          </div>
        </div>

        <div style="margin-top:16px; border-top:1px solid #e2e8f0; padding-top:14px; display:flex; justify-content:flex-end;">
          <button type="button" id="ius-btn-preview" class="btn btn-success">
            <i class="fa fa-eye"></i> Preview Perubahan &amp; Cek Perbedaan NISN
          </button>
        </div>
      </div>

      <!-- STEP 3: PREVIEW PERUBAHAN & REKONSILIASI 2 ARAH -->
      <div class="ius-card" id="ius-step3" style="display:none;">
        <div class="ius-section-title" style="justify-content:space-between; flex-wrap:wrap; gap:10px;">
          <div><span class="ius-step-badge">3</span> Hasil Preview &amp; Deteksi Perbedaan Data (Belum Disimpan)</div>
          <button type="button" id="ius-btn-apply" class="btn btn-primary" disabled>
            <i class="fa fa-save"></i> Terapkan Update Terpilih (<span id="ius-selected-count">0</span> Siswa)
          </button>
        </div>

        <!-- KPI Ringkasan -->
        <div class="ius-kpi-grid">
          <div class="ius-kpi kpi-update">
            <div class="ius-kpi-num" id="kpi-update">0</div>
            <div class="ius-kpi-label">Siswa Akan Diupdate (Berubah)</div>
          </div>
          <div class="ius-kpi kpi-same">
            <div class="ius-kpi-num" id="kpi-same">0</div>
            <div class="ius-kpi-label">Sudah Sama (Tidak Perlu Update)</div>
          </div>
          <div class="ius-kpi kpi-excel">
            <div class="ius-kpi-num" id="kpi-unmatched-excel">0</div>
            <div class="ius-kpi-label">Ada di Excel, Tidak Cocok di LMS <span id="kpi-pair-note" style="font-weight:700;"></span></div>
          </div>
          <div class="ius-kpi kpi-lms">
            <div class="ius-kpi-num" id="kpi-unmatched-lms">0</div>
            <div class="ius-kpi-label">Ada di LMS (Kelas tsb), Tidak Ada di Excel</div>
          </div>
        </div>

        <div id="ius-warnings-box" class="alert alert-warning" style="display:none; font-size:12px;"></div>

        <!-- Toolbar Filter Terpadu (1 Tab Utama) -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px; padding:10px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
          <div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
            <label style="font-weight:600; font-size:12px; margin:0 8px 0 0; cursor:pointer;">
              <input type="checkbox" id="ius-check-all-changes" checked> Pilih Semua
            </label>
            <label id="ius-bulk-force-wrap" style="font-weight:600; font-size:12px; margin:0 8px 0 0; cursor:pointer; color:#047857; display:none;">
              <input type="checkbox" id="ius-check-all-force"> Anggap Sama Semua
            </label>
            <label id="ius-bulk-nama-wrap" style="font-weight:600; font-size:12px; margin:0 8px 0 0; cursor:pointer; color:#0369a1; display:none;">
              <input type="checkbox" id="ius-check-all-nama"> Update Nama Semua
            </label>
            <div class="btn-group btn-group-xs" id="ius-status-filters">
              <button type="button" class="btn btn-primary active" data-filter="all">Semua <span class="badge" id="badge-all">0</span></button>
              <button type="button" class="btn btn-default" data-filter="update">Akan Diupdate <span class="badge bg-light-blue" id="badge-changes">0</span></button>
              <button type="button" class="btn btn-default" data-filter="uexcel">Tidak Cocok / Excel <span class="badge bg-red" id="badge-uexcel">0</span></button>
              <button type="button" class="btn btn-default" data-filter="ulms">Hanya di LMS <span class="badge bg-yellow" id="badge-ulms">0</span></button>
            </div>
          </div>
          <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <select id="ius-filter-kelas" class="form-control input-sm" style="width:200px;">
              <option value="">-- Semua Kelas --</option>
            </select>
            <input type="text" id="ius-filter-changes" class="form-control input-sm" style="width:210px;" placeholder="Cari nama / NISN / NIPD...">
          </div>
        </div>

        <div class="ius-scroll-table" style="max-height:520px;">
          <table class="table table-bordered table-condensed table-hover" style="font-size:12px;">
            <thead>
              <tr>
                <th width="34" class="text-center">#</th>
                <th width="130">Status</th>
                <th>NISN / NIPD</th>
                <th>Nama Siswa</th>
                <th>Perbandingan Kolom (LMS Lama &rarr; Excel Baru) &amp; Keterangan</th>
              </tr>
            </thead>
            <tbody id="ius-unified-tbody"></tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
(function() {
  var state = {
    token: '',
    sheets: [],
    columns: [],
    lmsClasses: [],
    lmsFields: {},
    lastPreview: null
  };

  function esc(str) {
    return String(str === null || str === undefined ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showLoading(title, text) {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: title || 'Memproses...',
        text: text || 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: function() { Swal.showLoading(); }
      });
    }
  }

  function closeLoading() {
    if (typeof Swal !== 'undefined') Swal.close();
  }

  function showAlert(icon, title, text) {
    if (typeof Swal !== 'undefined') {
      Swal.fire({ icon: icon, title: title, html: text });
    } else {
      alert(title + '\n' + text);
    }
  }

  // ================= STEP 1: PARSE FILE =================
  var btnParse = document.getElementById('ius-btn-parse');
  var fileInput = document.getElementById('ius-file-input');

  btnParse.addEventListener('click', function() {
    if (!fileInput.files || !fileInput.files.length) {
      showAlert('warning', 'File Belum Dipilih', 'Silakan pilih file Excel (.xlsx) terlebih dahulu.');
      return;
    }
    var fd = new FormData();
    fd.append('action', 'parse');
    fd.append('excel_file', fileInput.files[0]);

    showLoading('Membaca File Excel...', 'Mendeteksi sheet kelas dan struktur kolom');
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'application/import_update_siswa_ajax.php', true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState !== 4) return;
      closeLoading();
      if (xhr.status !== 200) {
        showAlert('error', 'Gagal', 'Terjadi kesalahan server (HTTP ' + xhr.status + ').');
        return;
      }
      try {
        var res = JSON.parse(xhr.responseText);
        if (!res.ok) {
          showAlert('error', 'Gagal Membaca Excel', esc(res.message || 'Unknown error'));
          return;
        }
        state.token = res.token;
        state.sheets = res.sheets || [];
        state.columns = res.columns || [];
        state.lmsClasses = res.lms_classes || [];
        state.lmsFields = res.lms_fields || {};
        state.lastPreview = null;

        var infoEl = document.getElementById('ius-file-info');
        infoEl.innerHTML = '<i class="fa fa-check-circle"></i> File <b>' + esc(res.filename) + '</b> berhasil dibaca: ditemukan <b>' + state.sheets.length + ' sheet</b> dan <b>' + state.columns.length + ' kolom</b>.';
        infoEl.style.display = 'block';

        renderSheetsTable();
        renderColumnsGrid();
        document.getElementById('ius-step2').style.display = 'block';
        document.getElementById('ius-step3').style.display = 'none';
      } catch (err) {
        showAlert('error', 'Error Parsing Respon', 'Respon server tidak valid.');
      }
    };
    xhr.send(fd);
  });

  // ================= STEP 2: RENDER SHEETS & COLUMNS =================
  function renderSheetsTable() {
    var tbody = document.getElementById('ius-sheets-tbody');
    var html = '';
    for (var i = 0; i < state.sheets.length; i++) {
      var s = state.sheets[i];
      var disabledAttr = s.valid ? '' : 'disabled';
      var checkedAttr = s.checked ? 'checked' : '';
      var opts = '<option value="">-- Pilih Kelas LMS --</option>';
      for (var j = 0; j < state.lmsClasses.length; j++) {
        var c = state.lmsClasses[j];
        var sel = (c.kode_kelas === s.matched_kode) ? 'selected' : '';
        opts += '<option value="' + esc(c.kode_kelas) + '" ' + sel + '>' + esc(c.nama_kelas) + ' (' + esc(c.kode_kelas) + ')</option>';
      }
      var subNote = '';
      if (s.class_text) subNote += '<div class="text-muted" style="font-size:11px;">Header: ' + esc(s.class_text) + '</div>';
      if (s.note) subNote += '<div class="text-danger" style="font-size:11px;">' + esc(s.note) + '</div>';

      html += '<tr class="' + (s.valid ? '' : 'active') + '">';
      html += '<td class="text-center"><input type="checkbox" class="ius-sheet-chk" data-idx="' + s.sheet_index + '" ' + checkedAttr + ' ' + disabledAttr + '></td>';
      html += '<td><b>' + esc(s.sheet_name) + '</b>' + subNote + '</td>';
      html += '<td class="text-center">' + (s.valid ? ('<span class="label label-info">' + s.row_count + '</span>') : '-') + '</td>';
      html += '<td><select class="form-control input-sm ius-sheet-kelas" data-idx="' + s.sheet_index + '" ' + disabledAttr + '>' + opts + '</select></td>';
      html += '</tr>';
    }
    tbody.innerHTML = html;
  }

  function renderColumnsGrid() {
    var grid = document.getElementById('ius-columns-grid');
    var fieldKeys = Object.keys(state.lmsFields);
    var html = '';
    for (var i = 0; i < state.columns.length; i++) {
      var col = state.columns[i];
      var defaultCheck = (col.db_field === 'nipd'); // Default pilih NIPD agar aman & jelas
      var opts = '<option value="">-- Abaikan (Tidak diupdate) --</option>';
      for (var k = 0; k < fieldKeys.length; k++) {
        var fk = fieldKeys[k];
        var sel = (fk === col.db_field) ? 'selected' : '';
        opts += '<option value="' + esc(fk) + '" ' + sel + '>' + esc(state.lmsFields[fk]) + ' (' + esc(fk) + ')</option>';
      }
      html += '<div class="ius-col-item ' + (defaultCheck ? 'active-col' : '') + '">';
      html += '<label style="margin:0; font-size:12px; cursor:pointer; display:flex; align-items:center; gap:6px;">';
      html += '<input type="checkbox" class="ius-col-chk" data-col-idx="' + i + '" data-excel-label="' + esc(col.label) + '" ' + (defaultCheck ? 'checked' : '') + (col.db_field === '' ? ' disabled' : '') + '>';
      html += '<span><span class="text-muted" style="font-size:10px; font-weight:600;">Excel:</span> <b>' + esc(col.label) + '</b></span>';
      html += '</label>';
      html += '<div style="font-size:10px; color:#64748b; margin-top:2px;">&rarr; Kolom LMS (<code>rb_siswa</code>):</div>';
      html += '<select class="form-control input-sm ius-col-target" data-col-idx="' + i + '" style="height:26px; padding:2px 6px; font-size:11px;">' + opts + '</select>';
      html += '</div>';
    }
    grid.innerHTML = html;

    // Bind change events
    var targets = grid.querySelectorAll('.ius-col-target');
    for (var t = 0; t < targets.length; t++) {
      targets[t].addEventListener('change', function() {
        var idx = this.getAttribute('data-col-idx');
        var chk = grid.querySelector('.ius-col-chk[data-col-idx="' + idx + '"]');
        var item = this.closest('.ius-col-item');
        if (this.value === '') {
          chk.checked = false;
          chk.disabled = true;
          item.classList.remove('active-col');
        } else {
          chk.disabled = false;
          chk.checked = true;
          item.classList.add('active-col');
        }
      });
    }
    var chks = grid.querySelectorAll('.ius-col-chk');
    for (var c = 0; c < chks.length; c++) {
      chks[c].addEventListener('change', function() {
        var item = this.closest('.ius-col-item');
        if (this.checked) item.classList.add('active-col');
        else item.classList.remove('active-col');
      });
    }
  }

  document.getElementById('ius-sheets-all').addEventListener('click', function() {
    var list = document.querySelectorAll('.ius-sheet-chk:not(:disabled)');
    for (var i = 0; i < list.length; i++) list[i].checked = true;
  });
  document.getElementById('ius-sheets-none').addEventListener('click', function() {
    var list = document.querySelectorAll('.ius-sheet-chk');
    for (var i = 0; i < list.length; i++) list[i].checked = false;
  });

  document.getElementById('ius-col-only-nipd').addEventListener('click', function() {
    var items = document.querySelectorAll('#ius-columns-grid .ius-col-item');
    for (var i = 0; i < items.length; i++) {
      var sel = items[i].querySelector('.ius-col-target');
      var chk = items[i].querySelector('.ius-col-chk');
      var isNipd = (sel.value === 'nipd');
      chk.checked = isNipd;
      if (isNipd) items[i].classList.add('active-col'); else items[i].classList.remove('active-col');
    }
  });
  document.getElementById('ius-col-nisn-nipd').addEventListener('click', function() {
    var items = document.querySelectorAll('#ius-columns-grid .ius-col-item');
    for (var i = 0; i < items.length; i++) {
      var sel = items[i].querySelector('.ius-col-target');
      var chk = items[i].querySelector('.ius-col-chk');
      var isTarget = (sel.value === 'nisn' || sel.value === 'nipd');
      chk.checked = isTarget;
      if (isTarget) items[i].classList.add('active-col'); else items[i].classList.remove('active-col');
    }
  });
  document.getElementById('ius-col-all').addEventListener('click', function() {
    var items = document.querySelectorAll('#ius-columns-grid .ius-col-item');
    var matchKey = document.getElementById('ius-match-key').value;
    for (var i = 0; i < items.length; i++) {
      var sel = items[i].querySelector('.ius-col-target');
      var chk = items[i].querySelector('.ius-col-chk');
      if (sel.value !== '' && sel.value !== matchKey) {
        chk.disabled = false;
        chk.checked = true;
        items[i].classList.add('active-col');
      }
    }
  });
  document.getElementById('ius-col-none').addEventListener('click', function() {
    var items = document.querySelectorAll('#ius-columns-grid .ius-col-item');
    for (var i = 0; i < items.length; i++) {
      var chk = items[i].querySelector('.ius-col-chk');
      chk.checked = false;
      items[i].classList.remove('active-col');
    }
  });

  function collectConfig() {
    var selectedSheets = [];
    var sheetChks = document.querySelectorAll('.ius-sheet-chk:checked');
    for (var i = 0; i < sheetChks.length; i++) {
      var sIdx = parseInt(sheetChks[i].getAttribute('data-idx'), 10);
      var klsSel = document.querySelector('.ius-sheet-kelas[data-idx="' + sIdx + '"]');
      selectedSheets.push({
        sheet_index: sIdx,
        kode_kelas: klsSel ? klsSel.value : ''
      });
    }

    var updateColumns = [];
    var colChks = document.querySelectorAll('.ius-col-chk:checked');
    for (var j = 0; j < colChks.length; j++) {
      var cIdx = colChks[j].getAttribute('data-col-idx');
      var targetSel = document.querySelector('.ius-col-target[data-col-idx="' + cIdx + '"]');
      if (targetSel && targetSel.value !== '') {
        updateColumns.push({
          db_field: targetSel.value,
          label: colChks[j].getAttribute('data-excel-label') || ''
        });
      }
    }

    return {
      selectedSheets: selectedSheets,
      updateColumns: updateColumns,
      matchKey: document.getElementById('ius-match-key').value,
      scope: document.getElementById('ius-scope').value,
      ignoreEmpty: document.getElementById('ius-ignore-empty').checked ? '1' : '0'
    };
  }

  // ================= STEP 3: PREVIEW DIFF & 2-WAY MISMATCH =================
  document.getElementById('ius-btn-preview').addEventListener('click', function() {
    var cfg = collectConfig();
    if (!cfg.selectedSheets.length) {
      showAlert('warning', 'Sheet Belum Dipilih', 'Pilih minimal 1 sheet kelas untuk diproses.');
      return;
    }
    if (!cfg.updateColumns.length) {
      showAlert('warning', 'Kolom Belum Dipilih', 'Centang minimal 1 kolom yang mau di-update (misalnya NIPD).');
      return;
    }

    var fd = new FormData();
    fd.append('action', 'preview');
    fd.append('token', state.token);
    fd.append('selected_sheets', JSON.stringify(cfg.selectedSheets));
    fd.append('update_columns', JSON.stringify(cfg.updateColumns));
    fd.append('match_key', cfg.matchKey);
    fd.append('scope', cfg.scope);
    fd.append('ignore_empty', cfg.ignoreEmpty);

    showLoading('Membandingkan Excel vs LMS...', 'Mendeteksi perubahan kolom dan ketidakcocokan NISN 2 arah');
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'application/import_update_siswa_ajax.php', true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState !== 4) return;
      closeLoading();
      if (xhr.status !== 200) {
        showAlert('error', 'Gagal', 'Terjadi kesalahan server (HTTP ' + xhr.status + ').');
        return;
      }
      try {
        var res = JSON.parse(xhr.responseText);
        if (!res.ok) {
          showAlert('error', 'Gagal Preview', esc(res.message || 'Unknown error'));
          return;
        }
        state.lastPreview = res;
        renderPreviewResult(res);
        document.getElementById('ius-step3').style.display = 'block';
        document.getElementById('ius-step3').scrollIntoView({ behavior: 'smooth', block: 'start' });
      } catch (err) {
        showAlert('error', 'Error', 'Respon preview tidak valid.');
      }
    };
    xhr.send(fd);
  });

  var activeStatusFilter = 'all';
  var forcedPairs = {}; // key: "sheet_index:excel_row:id_siswa" -> {sheet_index, excel_row, id_siswa}

  function getForcedPairsList() {
    var list = [];
    var keys = Object.keys(forcedPairs);
    for (var i = 0; i < keys.length; i++) {
      list.push(forcedPairs[keys[i]]);
    }
    return list;
  }

  function updateSelectedChangesCount() {
    var chks = document.querySelectorAll('.ius-change-chk:checked');
    var forcedCnt = Object.keys(forcedPairs).length;
    var cnt = chks.length + forcedCnt;
    document.getElementById('ius-selected-count').textContent = cnt;
    document.getElementById('ius-btn-apply').disabled = (cnt === 0);

    // Sinkronkan status checkbox header per kelas
    var grpChks = document.querySelectorAll('.ius-class-chk');
    for (var g = 0; g < grpChks.length; g++) {
      var kls = grpChks[g].getAttribute('data-kelas');
      var clsChks = document.querySelectorAll('.ius-change-chk[data-kelas="' + kls.replace(/"/g, '\\"') + '"]');
      var checkedInCls = 0;
      for (var c = 0; c < clsChks.length; c++) {
        if (clsChks[c].checked) checkedInCls++;
      }
      grpChks[g].checked = (clsChks.length > 0 && checkedInCls === clsChks.length);
      grpChks[g].indeterminate = (checkedInCls > 0 && checkedInCls < clsChks.length);
    }
  }

  function applyUnifiedFilters() {
    var q = document.getElementById('ius-filter-changes').value.trim().toLowerCase();
    var klsFilter = document.getElementById('ius-filter-kelas').value;
    var rows = document.querySelectorAll('#ius-unified-tbody .ius-data-row');
    var visiblePerClass = {};

    for (var i = 0; i < rows.length; i++) {
      var r = rows[i];
      var rType = r.getAttribute('data-type');
      var rKls = r.getAttribute('data-kelas');
      var rSearch = r.getAttribute('data-search') || '';

      var okType = (activeStatusFilter === 'all' || rType === activeStatusFilter);
      var okKls = (klsFilter === '' || rKls === klsFilter);
      var okSearch = (q === '' || rSearch.indexOf(q) !== -1);

      var show = okType && okKls && okSearch;
      r.style.display = show ? '' : 'none';
      if (show) {
        visiblePerClass[rKls] = (visiblePerClass[rKls] || 0) + 1;
      }
    }

    var hdrs = document.querySelectorAll('#ius-unified-tbody .ius-class-header-row');
    for (var h = 0; h < hdrs.length; h++) {
      var hk = hdrs[h].getAttribute('data-kelas');
      hdrs[h].style.display = (visiblePerClass[hk] > 0) ? '' : 'none';
    }
  }

  function renderPreviewResult(res) {
    var sum = res.summary || {};
    var totalAll = (sum.will_update || 0) + (sum.unmatched_excel || 0) + (sum.unmatched_lms || 0);
    document.getElementById('kpi-update').textContent = sum.will_update || 0;
    document.getElementById('kpi-same').textContent = sum.already_same || 0;
    document.getElementById('kpi-unmatched-excel').textContent = sum.unmatched_excel || 0;
    document.getElementById('kpi-unmatched-lms').textContent = sum.unmatched_lms || 0;

    var pairNote = document.getElementById('kpi-pair-note');
    if (sum.key_mismatch_pairs > 0) {
      pairNote.textContent = '(' + sum.key_mismatch_pairs + ' siswa nama cocok tapi NISN/NIPD beda!)';
    } else {
      pairNote.textContent = '';
    }

    document.getElementById('badge-all').textContent = totalAll;
    document.getElementById('badge-changes').textContent = sum.will_update || 0;
    document.getElementById('badge-uexcel').textContent = sum.unmatched_excel || 0;
    document.getElementById('badge-ulms').textContent = sum.unmatched_lms || 0;

    // Warnings
    var warnBox = document.getElementById('ius-warnings-box');
    if (res.warnings && res.warnings.length > 0) {
      var wHtml = '<strong><i class="fa fa-exclamation-circle"></i> Peringatan (' + res.warnings.length + '):</strong><ul style="margin:6px 0 0 18px; padding:0;">';
      for (var w = 0; w < res.warnings.length; w++) {
        wHtml += '<li>' + esc(res.warnings[w]) + '</li>';
      }
      wHtml += '</ul>';
      warnBox.innerHTML = wHtml;
      warnBox.style.display = 'block';
    } else {
      warnBox.style.display = 'none';
    }

    // Gabungkan semua data per kelas ke 1 struktur terurut
    var groups = {};
    var groupOrder = [];
    function ensureGroup(klsName) {
      var k = klsName || '(Tanpa Kelas)';
      if (!groups[k]) {
        groups[k] = { update: [], uexcel: [], ulms: [] };
        groupOrder.push(k);
      }
      return groups[k];
    }

    var changesArr = res.changes || [];
    for (var i = 0; i < changesArr.length; i++) {
      ensureGroup(changesArr[i].nama_kelas).update.push(changesArr[i]);
    }
    var uexcelArr = res.unmatched_excel || [];
    for (var u = 0; u < uexcelArr.length; u++) {
      ensureGroup(uexcelArr[u].nama_kelas).uexcel.push(uexcelArr[u]);
    }
    var ulmsArr = res.unmatched_lms || [];
    var ulmsOnlyCount = 0;
    for (var l = 0; l < ulmsArr.length; l++) {
      // Jangan tampilkan double untuk pasangan key_mismatch (sudah tampil lengkap di baris Excel-nya)
      if (ulmsArr[l].mismatch_type === 'key_mismatch') continue;
      ulmsOnlyCount++;
      ensureGroup(ulmsArr[l].nama_kelas).ulms.push(ulmsArr[l]);
    }
    document.getElementById('kpi-unmatched-lms').textContent = ulmsOnlyCount;
    document.getElementById('badge-ulms').textContent = ulmsOnlyCount;
    document.getElementById('badge-all').textContent = (sum.will_update || 0) + (sum.unmatched_excel || 0) + ulmsOnlyCount;

    // Isi dropdown filter kelas
    var klsSel = document.getElementById('ius-filter-kelas');
    var klsOpts = '<option value="">-- Semua Kelas (' + groupOrder.length + ') --</option>';
    for (var gi = 0; gi < groupOrder.length; gi++) {
      var gn = groupOrder[gi];
      var gTot = groups[gn].update.length + groups[gn].uexcel.length + groups[gn].ulms.length;
      klsOpts += '<option value="' + esc(gn) + '">' + esc(gn) + ' (' + gTot + ' baris)</option>';
    }
    klsSel.innerHTML = klsOpts;

    // Render 1 tabel terpadu dikelompokkan per kelas (dengan checkbox Check All per kelas)
    forcedPairs = {};
    var tbody = document.getElementById('ius-unified-tbody');
    var html = '';

    if (groupOrder.length === 0) {
      html = '<tr><td colspan="5" class="text-center text-muted" style="padding:24px;">Tidak ada perubahan atau perbedaan data ditemukan.</td></tr>';
    } else {
      for (var g = 0; g < groupOrder.length; g++) {
        var klsName = groupOrder[g];
        var grp = groups[klsName];
        var hasUpdatable = grp.update.length > 0;

        // Baris Header Kelas + Check All Kelas
        html += '<tr class="ius-class-header-row" data-kelas="' + esc(klsName) + '" style="background:#e0f2fe; border-top:2px solid #7dd3fc;">';
        html += '<td class="text-center">';
        if (hasUpdatable) {
          html += '<input type="checkbox" class="ius-class-chk" data-kelas="' + esc(klsName) + '" checked title="Pilih / Batal semua di kelas ' + esc(klsName) + '">';
        } else {
          html += '&mdash;';
        }
        html += '</td>';
        html += '<td colspan="4" style="font-weight:700; color:#0c4a6e;">';
        html += '<i class="fa fa-graduation-cap"></i> KELAS: ' + esc(klsName);
        html += ' <span class="label label-primary" style="margin-left:8px;">Update: ' + grp.update.length + '</span>';
        if (grp.uexcel.length > 0) html += ' <span class="label label-danger" style="margin-left:4px;">Tidak Cocok/Excel: ' + grp.uexcel.length + '</span>';
        if (grp.ulms.length > 0) html += ' <span class="label label-warning" style="margin-left:4px;">Hanya di LMS: ' + grp.ulms.length + '</span>';
        html += '</td></tr>';

        // 1. Baris Akan Diupdate
        for (var ci = 0; ci < grp.update.length; ci++) {
          var ch = grp.update[ci];
          var compList = (ch.comparisons && ch.comparisons.length) ? ch.comparisons : ch.diffs;
          var diffLines = '';
          for (var d = 0; d < compList.length; d++) {
            var df = compList[d];
            if (df.changed === false) {
              diffLines += '<div style="margin-bottom:3px; color:#475569;"><b>' + esc(df.label) + ':</b> <code style="color:#334155; background:#f1f5f9;">' + esc(df.old_display) + '</code> <span style="font-size:10px; color:#059669; font-weight:600;"><i class="fa fa-check"></i> Sama</span></div>';
            } else {
              diffLines += '<div style="margin-bottom:3px;"><b>' + esc(df.label) + ':</b> <span class="ius-diff-old">' + esc(df.old_display) + '</span> &rarr; <span class="ius-diff-new">' + esc(df.new_display) + '</span></div>';
            }
          }
          var sk = (ch.nama + ' ' + ch.nisn + ' ' + ch.nipd + ' ' + klsName).toLowerCase();
          html += '<tr class="ius-data-row" data-type="update" data-kelas="' + esc(klsName) + '" data-search="' + esc(sk) + '">';
          html += '<td class="text-center"><input type="checkbox" class="ius-change-chk" data-kelas="' + esc(klsName) + '" value="' + ch.id_siswa + '" checked></td>';
          html += '<td><span class="ius-badge-info">AKAN DIUPDATE</span></td>';
          html += '<td><div>NISN: <code>' + esc(ch.nisn || '-') + '</code></div><div style="font-size:11px; color:#64748b;">NIPD: ' + esc(ch.nipd || '-') + '</div></td>';
          html += '<td><b>' + esc(ch.nama) + '</b></td>';
          html += '<td>' + diffLines + '</td>';
          html += '</tr>';
        }

        // 2. Baris Tidak Cocok / Hanya di Excel (langsung di bawah kelas yang sama!)
        for (var ui = 0; ui < grp.uexcel.length; ui++) {
          var ue = grp.uexcel[ui];
          var uBadge = '<span class="ius-badge-warn">HANYA DI EXCEL</span>';
          var uCls = 'warning';
          var extraDetail = '<div>' + esc(ue.reason) + '</div>';
          var actionBtnHtml = '';

          if (ue.mismatch_type === 'key_mismatch' && ue.candidate) {
            uBadge = '<span class="ius-badge-mismatch">NISN/NAMA BEDA</span>';
            uCls = 'danger';
            var fpKey = ue.sheet_index + ':' + ue.excel_row + ':' + ue.candidate.id_siswa;
            var candCompHtml = '';
            if (ue.comparisons && ue.comparisons.length > 0) {
              candCompHtml += '<div style="margin-top:6px; padding-top:6px; border-top:1px dashed #fca5a5;">';
              for (var cd = 0; cd < ue.comparisons.length; cd++) {
                var cdf = ue.comparisons[cd];
                if (cdf.changed === false) {
                  candCompHtml += '<div style="margin-bottom:2px; color:#475569;"><b>' + esc(cdf.label) + ':</b> <code style="color:#334155; background:#f1f5f9;">' + esc(cdf.old_display) + '</code> <span style="font-size:10px; color:#059669; font-weight:600;"><i class="fa fa-check"></i> Sama</span></div>';
                } else {
                  candCompHtml += '<div style="margin-bottom:2px;"><b>' + esc(cdf.label) + ':</b> <span class="ius-diff-old">' + esc(cdf.old_display) + '</span> &rarr; <span class="ius-diff-new">' + esc(cdf.new_display) + '</span></div>';
                }
              }
              candCompHtml += '</div>';
            }
            var nameIsDiff = (ue.nama && ue.candidate.nama && ue.nama.trim().toLowerCase() !== ue.candidate.nama.trim().toLowerCase());
            if ((ue.diffs && ue.diffs.length > 0) || nameIsDiff) {
              actionBtnHtml = '<div style="margin-top:6px; display:flex; align-items:center; flex-wrap:wrap; gap:8px;">';
              actionBtnHtml += '<button type="button" class="btn btn-xs btn-success ius-btn-force-match" data-fp-key="' + esc(fpKey) + '" data-sheet-idx="' + ue.sheet_index + '" data-excel-row="' + ue.excel_row + '" data-id-siswa="' + ue.candidate.id_siswa + '"><i class="fa fa-link"></i> Anggap Sama (Ikut Update)</button>';
              if (nameIsDiff) {
                actionBtnHtml += '<label class="ius-update-nama-wrap" data-fp-key="' + esc(fpKey) + '" style="margin:0; font-size:11px; font-weight:600; color:#1e293b; cursor:pointer; display:none; background:#fff; padding:2px 8px; border:1px solid #cbd5e1; border-radius:4px;">';
                actionBtnHtml += '<input type="checkbox" class="ius-chk-update-nama" data-fp-key="' + esc(fpKey) + '"> Sekalian Update Nama sesuai Excel (biarkan kosong jika nama LMS tetap)';
                actionBtnHtml += '</label>';
              }
              actionBtnHtml += '</div>';
            }
            extraDetail = '<div>' + esc(ue.reason) + '</div>' + candCompHtml + actionBtnHtml;
          } else if (ue.mismatch_type === 'different_class') {
            uBadge = '<span class="ius-badge-info">ADA DI KELAS LAIN</span>';
            uCls = 'info';
          }
          var usk = (ue.nama + ' ' + ue.nisn + ' ' + ue.nipd + ' ' + klsName + ' ' + ue.reason).toLowerCase();
          html += '<tr class="ius-data-row ' + uCls + '" data-type="uexcel" data-kelas="' + esc(klsName) + '" data-search="' + esc(usk) + '">';
          html += '<td class="text-center text-muted" title="Klik Anggap Sama jika ingin diupdate">&mdash;</td>';
          html += '<td>' + uBadge + '<div style="font-size:10px; color:#64748b; margin-top:2px;">Baris Excel #' + ue.excel_row + '</div></td>';
          html += '<td><div>NISN: <code>' + esc(ue.nisn || '-') + '</code></div><div style="font-size:11px; color:#64748b;">NIPD: ' + esc(ue.nipd || '-') + '</div></td>';
          html += '<td><b>' + esc(ue.nama) + '</b> <span class="label label-default" style="font-size:10px;">Excel</span></td>';
          html += '<td>' + extraDetail + '</td>';
          html += '</tr>';
        }

        // 3. Baris Hanya di LMS (langsung di bawah kelas yang sama!)
        for (var li = 0; li < grp.ulms.length; li++) {
          var ul = grp.ulms[li];
          var lBadge = (ul.mismatch_type === 'key_mismatch')
            ? '<span class="ius-badge-mismatch">NISN/NAMA BEDA</span>'
            : '<span class="ius-badge-warn">HANYA DI LMS</span>';
          var lCls = (ul.mismatch_type === 'key_mismatch') ? 'danger' : 'warning';
          var lsk = (ul.nama + ' ' + ul.nisn + ' ' + ul.nipd + ' ' + klsName + ' ' + ul.reason).toLowerCase();
          html += '<tr class="ius-data-row ' + lCls + '" data-type="ulms" data-kelas="' + esc(klsName) + '" data-search="' + esc(lsk) + '">';
          html += '<td class="text-center text-muted">&mdash;</td>';
          html += '<td>' + lBadge + '</td>';
          html += '<td><div>NISN: <code>' + esc(ul.nisn || '-') + '</code></div><div style="font-size:11px; color:#64748b;">NIPD: ' + esc(ul.nipd || '-') + '</div></td>';
          html += '<td><b>' + esc(ul.nama) + '</b> <span class="label label-warning" style="font-size:10px;">LMS</span></td>';
          html += '<td>' + esc(ul.reason) + '</td>';
          html += '</tr>';
        }
      }
    }

    tbody.innerHTML = html;
    document.getElementById('ius-check-all-changes').checked = true;

    // Bind checkbox per siswa
    var changeChks = tbody.querySelectorAll('.ius-change-chk');
    for (var cc = 0; cc < changeChks.length; cc++) {
      changeChks[cc].addEventListener('change', updateSelectedChangesCount);
    }
    // Bind checkbox Check All per kelas
    var classChks = tbody.querySelectorAll('.ius-class-chk');
    for (var ck = 0; ck < classChks.length; ck++) {
      classChks[ck].addEventListener('change', function() {
        var targetKls = this.getAttribute('data-kelas');
        var isChecked = this.checked;
        var items = tbody.querySelectorAll('.ius-change-chk[data-kelas="' + targetKls.replace(/"/g, '\\"') + '"]');
        for (var m = 0; m < items.length; m++) {
          items[m].checked = isChecked;
        }
        updateSelectedChangesCount();
      });
    }

    // Bind tombol "Anggap Sama" untuk pasangan NISN/Nama Beda
    var forceBtns = tbody.querySelectorAll('.ius-btn-force-match');
    for (var fbi = 0; fbi < forceBtns.length; fbi++) {
      forceBtns[fbi].addEventListener('click', function() {
        var fpKey = this.getAttribute('data-fp-key');
        var tr = this.closest('tr');
        var namaWrap = tr ? tr.querySelector('.ius-update-nama-wrap') : null;
        var namaChk = tr ? tr.querySelector('.ius-chk-update-nama') : null;
        if (forcedPairs[fpKey]) {
          delete forcedPairs[fpKey];
          this.className = 'btn btn-xs btn-success ius-btn-force-match';
          this.innerHTML = '<i class="fa fa-link"></i> Anggap Sama (Ikut Update)';
          if (namaWrap) namaWrap.style.display = 'none';
          if (namaChk) namaChk.checked = false;
          if (tr) { tr.classList.remove('success'); tr.classList.add('danger'); }
        } else {
          forcedPairs[fpKey] = {
            sheet_index: parseInt(this.getAttribute('data-sheet-idx'), 10),
            excel_row: parseInt(this.getAttribute('data-excel-row'), 10),
            id_siswa: parseInt(this.getAttribute('data-id-siswa'), 10),
            update_nama: false
          };
          this.className = 'btn btn-xs btn-primary ius-btn-force-match';
          this.innerHTML = '<i class="fa fa-check-circle"></i> Dianggap Sama &mdash; Akan Diupdate (Klik untuk Batal)';
          if (namaWrap) namaWrap.style.display = 'inline-block';
          if (tr) { tr.classList.remove('danger'); tr.classList.add('success'); }
        }
        updateSelectedChangesCount();
      });
    }
    var namaChks = tbody.querySelectorAll('.ius-chk-update-nama');
    for (var nc = 0; nc < namaChks.length; nc++) {
      namaChks[nc].addEventListener('change', function() {
        var fpKey = this.getAttribute('data-fp-key');
        if (forcedPairs[fpKey]) {
          forcedPairs[fpKey].update_nama = this.checked;
        }
      });
    }

    // Tampilkan/sembunyikan tombol bulk "Anggap Sama Semua" & "Update Nama Semua"
    var hasForceBtns = forceBtns.length > 0;
    var hasNamaChks = namaChks.length > 0;
    document.getElementById('ius-bulk-force-wrap').style.display = hasForceBtns ? 'inline-block' : 'none';
    document.getElementById('ius-bulk-nama-wrap').style.display = hasNamaChks ? 'inline-block' : 'none';
    document.getElementById('ius-check-all-force').checked = false;
    document.getElementById('ius-check-all-nama').checked = false;

    activeStatusFilter = 'all';
    var fBtns = document.querySelectorAll('#ius-status-filters button');
    for (var fb = 0; fb < fBtns.length; fb++) {
      var isAll = (fBtns[fb].getAttribute('data-filter') === 'all');
      fBtns[fb].className = isAll ? 'btn btn-primary active' : 'btn btn-default';
    }
    applyUnifiedFilters();
    updateSelectedChangesCount();
  }

  // Filter pills click
  var filterBtns = document.querySelectorAll('#ius-status-filters button');
  for (var fb = 0; fb < filterBtns.length; fb++) {
    filterBtns[fb].addEventListener('click', function() {
      activeStatusFilter = this.getAttribute('data-filter');
      for (var x = 0; x < filterBtns.length; x++) {
        filterBtns[x].className = (filterBtns[x] === this) ? 'btn btn-primary active' : 'btn btn-default';
      }
      applyUnifiedFilters();
    });
  }

  document.getElementById('ius-filter-kelas').addEventListener('change', applyUnifiedFilters);
  document.getElementById('ius-filter-changes').addEventListener('input', applyUnifiedFilters);

  document.getElementById('ius-check-all-changes').addEventListener('change', function() {
    var checked = this.checked;
    var rows = document.querySelectorAll('#ius-unified-tbody .ius-data-row[data-type="update"]');
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].style.display !== 'none') {
        var chk = rows[i].querySelector('.ius-change-chk');
        if (chk) chk.checked = checked;
      }
    }
    updateSelectedChangesCount();
  });

  // Bulk: Anggap Sama Semua (untuk baris yang sedang tampil)
  document.getElementById('ius-check-all-force').addEventListener('change', function() {
    var wantForce = this.checked;
    var btns = document.querySelectorAll('#ius-unified-tbody .ius-btn-force-match');
    for (var i = 0; i < btns.length; i++) {
      var tr = btns[i].closest('tr');
      if (tr && tr.style.display === 'none') continue;
      var fpKey = btns[i].getAttribute('data-fp-key');
      var isCurrentlyForced = !!forcedPairs[fpKey];
      if (wantForce !== isCurrentlyForced) {
        btns[i].click();
      }
    }
    if (!wantForce) {
      document.getElementById('ius-check-all-nama').checked = false;
    }
  });

  // Bulk: Update Nama Semua (otomatis Anggap Sama jika belum, lalu centang Update Nama)
  document.getElementById('ius-check-all-nama').addEventListener('change', function() {
    var wantNama = this.checked;
    var chks = document.querySelectorAll('#ius-unified-tbody .ius-chk-update-nama');
    for (var i = 0; i < chks.length; i++) {
      var tr = chks[i].closest('tr');
      if (tr && tr.style.display === 'none') continue;
      var fpKey = chks[i].getAttribute('data-fp-key');
      if (wantNama && !forcedPairs[fpKey]) {
        var fBtn = tr ? tr.querySelector('.ius-btn-force-match') : null;
        if (fBtn) fBtn.click();
      }
      if (forcedPairs[fpKey]) {
        chks[i].checked = wantNama;
        forcedPairs[fpKey].update_nama = wantNama;
      }
    }
    if (wantNama) {
      document.getElementById('ius-check-all-force').checked = true;
    }
  });

  // ================= APPLY UPDATE =================
  document.getElementById('ius-btn-apply').addEventListener('click', function() {
    var chks = document.querySelectorAll('.ius-change-chk:checked');
    var ids = [];
    for (var i = 0; i < chks.length; i++) ids.push(parseInt(chks[i].value, 10));
    var fPairs = getForcedPairsList();
    var totalToUpdate = ids.length + fPairs.length;
    if (totalToUpdate === 0) return;

    var doApply = function() {
      var cfg = collectConfig();
      var fd = new FormData();
      fd.append('action', 'apply');
      fd.append('token', state.token);
      fd.append('selected_sheets', JSON.stringify(cfg.selectedSheets));
      fd.append('update_columns', JSON.stringify(cfg.updateColumns));
      fd.append('match_key', cfg.matchKey);
      fd.append('scope', cfg.scope);
      fd.append('ignore_empty', cfg.ignoreEmpty);
      fd.append('selected_ids', JSON.stringify(ids));
      fd.append('forced_pairs', JSON.stringify(fPairs));

      showLoading('Menyimpan Perubahan...', 'Memperbarui ' + totalToUpdate + ' data siswa di LMS');
      var xhr = new XMLHttpRequest();
      xhr.open('POST', 'application/import_update_siswa_ajax.php', true);
      xhr.onreadystatechange = function() {
        if (xhr.readyState !== 4) return;
        closeLoading();
        if (xhr.status !== 200) {
          showAlert('error', 'Gagal Menyimpan', 'HTTP ' + xhr.status);
          return;
        }
        try {
          var res = JSON.parse(xhr.responseText);
          if (!res.ok) {
            showAlert('error', 'Gagal Menyimpan', esc(res.message || 'Unknown error'));
            return;
          }
          var msg = 'Berhasil memperbarui <b>' + res.updated_count + '</b> data siswa.';
          if (res.error_count > 0) {
            msg += '<br><span style="color:#dc2626;">Gagal: ' + res.error_count + ' baris.</span>';
          }
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: res.error_count > 0 ? 'warning' : 'success',
              title: 'Update Selesai!',
              html: msg,
              confirmButtonText: 'OK & Refresh Preview'
            }).then(function() {
              document.getElementById('ius-btn-preview').click();
            });
          } else {
            alert('Berhasil memperbarui ' + res.updated_count + ' data siswa.');
            document.getElementById('ius-btn-preview').click();
          }
        } catch (err) {
          showAlert('error', 'Error', 'Respon server tidak valid.');
        }
      };
      xhr.send(fd);
    };

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'question',
        title: 'Konfirmasi Update Massal',
        html: 'Anda akan menimpa data kolom terpilih pada <b>' + totalToUpdate + ' siswa</b> di LMS sesuai nilai dari file Excel' + (fPairs.length > 0 ? ' (termasuk <b>' + fPairs.length + ' siswa</b> yang ditandai <i>Anggap Sama</i>)' : '') + '.<br><br><small>Siswa yang hanya ada di LMS (tidak ada di Excel) tetap dibiarkan dan tidak dihapus.</small>',
        showCancelButton: true,
        confirmButtonColor: '#0284c7',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa fa-check"></i> Ya, Terapkan Update',
        cancelButtonText: 'Batal',
        reverseButtons: true
      }).then(function(r) {
        if (r.isConfirmed) doApply();
      });
    } else if (confirm('Terapkan update pada ' + ids.length + ' siswa?')) {
      doApply();
    }
  });
})();
</script>
