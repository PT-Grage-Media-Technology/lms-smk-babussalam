<?php
cek_session_admin();
?>
<style>
  .isb-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  }
  .isb-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: #059669;
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    margin-right: 8px;
  }
  .isb-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 12px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
  }
  .isb-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
  }
  @media (max-width: 991px) {
    .isb-kpi-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 575px) {
    .isb-kpi-grid { grid-template-columns: 1fr; }
  }
  .isb-kpi {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    background: #f8fafc;
  }
  .isb-kpi-num {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }
  .isb-kpi-label {
    font-size: 12px;
    color: #64748b;
    margin-top: 4px;
  }
  .isb-kpi.kpi-total { background: #f8fafc; border-color: #cbd5e1; }
  .isb-kpi.kpi-total .isb-kpi-num { color: #334155; }
  .isb-kpi.kpi-ready { background: #ecfdf5; border-color: #a7f3d0; }
  .isb-kpi.kpi-ready .isb-kpi-num { color: #059669; }
  .isb-kpi.kpi-dup { background: #fef2f2; border-color: #fecaca; }
  .isb-kpi.kpi-dup .isb-kpi-num { color: #dc2626; }
  .isb-kpi.kpi-occupied { background: #fff7ed; border-color: #fed7aa; }
  .isb-kpi.kpi-occupied .isb-kpi-num { color: #c2410c; }

  .isb-badge {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
    white-space: nowrap;
  }
  .isb-badge-ok { background: #d1fae5; color: #065f46; }
  .isb-badge-partial { background: #fef3c7; color: #92400e; }
  .isb-badge-missing { background: #fee2e2; color: #991b1b; }
  .isb-badge-occupied { background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; }
  .isb-badge-blocked { background: #dc2626; color: #fff; }
  .isb-badge-info { background: #e0f2fe; color: #075985; }

  .isb-scroll-table {
    max-height: 430px;
    overflow-y: auto;
    overflow-x: auto;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
  }
  .isb-scroll-table table {
    margin-bottom: 0;
  }
  .isb-scroll-table thead th {
    position: sticky;
    top: 0;
    background: #f1f5f9;
    z-index: 2;
    font-size: 12px;
    white-space: nowrap;
  }
  .isb-row-missing {
    background-color: #fffbeb !important;
  }
  .isb-row-required-missing {
    background-color: #fef2f2 !important;
  }
  .isb-input-highlight {
    border-color: #f59e0b !important;
    background-color: #fffef5 !important;
  }
  .isb-input-required-highlight {
    border-color: #dc2626 !important;
    background-color: #fff5f5 !important;
  }
  .isb-tr-blocked-class {
    background-color: #fff7ed !important;
    color: #7c2d12;
  }
  .isb-tr-duplicate {
    background-color: #fef2f2 !important;
    color: #7f1d1d;
  }
  .isb-tr-incomplete {
    background-color: #f8fafc !important;
    color: #64748b;
  }
  .isb-tr-ready {
    background-color: #ffffff;
  }
  .isb-filter-btn.active {
    font-weight: 700;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.12);
  }
</style>

<div class="col-xs-12">
  <div class="box box-success">
    <div class="box-header with-border" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
      <h3 class="box-title" style="font-weight:700;">
        <i class="fa fa-user-plus text-success"></i> Import Data Siswa Baru dari Excel (Preview &amp; Validasi)
      </h3>
      <a href="index.php?view=siswa" class="btn btn-default btn-sm">
        <i class="fa fa-arrow-left"></i> Kembali ke Master Siswa
      </a>
    </div>

    <div class="box-body">
      <!-- STEP 1: PILIH MODE & UPLOAD EXCEL -->
      <div class="isb-card" id="isbStep1">
        <div class="isb-section-title">
          <div><span class="isb-step-badge">1</span> Pilih Mode Import &amp; Upload File Excel (.xlsx)</div>
        </div>
        <p class="text-muted" style="font-size:13px; margin-bottom:12px;">
          Pilih terlebih dahulu tujuan import di bawah ini. Setelah itu form upload file Excel akan muncul.
          Sistem akan men-scan semua kolom di file Excel dan mencocokkannya dengan kolom di LMS (<code>rb_siswa</code>).
          Password default siswa baru otomatis menggunakan <strong>NISN</strong>.
        </p>

        <!-- Mode Import Dropdown (muncul pertama di Langkah 1) -->
        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:12px 14px; margin-bottom:14px; display:flex; align-items:center; flex-wrap:wrap; gap:12px;">
          <div style="min-width:290px; flex:0 0 auto;">
            <label for="isbImportMode" style="font-size:12px; font-weight:700; color:#0f172a; display:block; margin-bottom:4px;">
              <i class="fa fa-sliders text-success"></i> Mode Import Siswa
            </label>
            <select id="isbImportMode" class="form-control input-sm" style="font-weight:600;">
              <option value="" selected>-- Pilih Mode Import --</option>
              <option value="new_class">Tambah Siswa Baru (Kelas Kosong)</option>
              <option value="append_existing">Update / Tambah Siswa ke Kelas yang Sudah Ada</option>
            </select>
          </div>
          <div id="isbImportModeDesc" style="font-size:12px; color:#334155; flex:1 1 260px; display:none;"></div>
        </div>

        <form id="isbUploadForm" data-no-sweet="1" enctype="multipart/form-data" style="display:none; flex-wrap:wrap; gap:10px; align-items:center;">
          <input type="file" name="excel_file" id="isbExcelFile" accept=".xlsx" class="form-control" style="max-width:380px;" required>
          <button type="submit" class="btn btn-success" id="isbBtnParse">
            <i class="fa fa-search"></i> Analisa File Excel
          </button>
        </form>
        <div id="isbParseMsg" style="margin-top:10px;"></div>
      </div>

      <!-- STEP 2: PILIH SHEET, SCAN KOLOM & INPUT KOLOM KOSONG -->
      <div class="isb-card" id="isbStep2" style="display:none;">
        <div class="isb-section-title">
          <div><span class="isb-step-badge">2</span> Pilih Sheet Kelas, Pemetaan Kolom &amp; Input Kolom yang Belum Terisi</div>
          <span class="label label-default" id="isbFileBadge" style="font-size:12px;"></span>
        </div>

        <!-- 2A: Daftar Sheet -->
        <div style="margin-bottom:18px;">
          <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
            <strong style="font-size:13px; color:#0f172a;">A. Pilih Sheet &amp; Cocokkan dengan Kelas LMS (<code>rb_kelas</code>)</strong>
            <label style="font-weight:normal; font-size:12px; cursor:pointer; margin:0;">
              <input type="checkbox" id="isbToggleAllSheets" checked> Pilih semua sheet valid
            </label>
          </div>
          <div class="isb-scroll-table" style="max-height:240px;">
            <table class="table table-bordered table-condensed table-hover" id="isbSheetTable">
              <thead>
                <tr>
                  <th style="width:40px; text-align:center;">Pilih</th>
                  <th>Nama Sheet Excel</th>
                  <th>Info Kelas di Sheet</th>
                  <th style="width:90px; text-align:center;">Baris Data</th>
                  <th style="width:280px;">Kelas Tujuan di LMS</th>
                  <th style="width:120px; text-align:center;">Status</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>

        <!-- 2B: Pemetaan Kolom & Input Nilai Default -->
        <div>
          <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
            <div>
              <strong style="font-size:13px; color:#0f172a;">B. Hasil Scan Kolom Excel vs Kolom LMS</strong>
              <div class="text-muted" style="font-size:12px;">
                Kolom berwarna kuning/merah berarti <strong>tidak ada di Excel atau masih kosong</strong>. Silakan isi kolom <strong>Nilai Default</strong> di baris tersebut.
              </div>
            </div>
            <div class="btn-group btn-group-xs">
              <button type="button" class="btn btn-default isb-col-filter active" data-filter="all">Semua Kolom</button>
              <button type="button" class="btn btn-warning isb-col-filter" data-filter="missing">Belum Ada / Kosong</button>
              <button type="button" class="btn btn-danger isb-col-filter" data-filter="required">Wajib Saja</button>
            </div>
          </div>

          <div id="isbMissingSummaryAlert" style="margin-bottom:10px;"></div>

          <div class="isb-scroll-table" style="max-height:420px;">
            <table class="table table-bordered table-condensed" id="isbFieldMapTable">
              <thead>
                <tr>
                  <th style="width:190px;">Kolom LMS (<code>rb_siswa</code>)</th>
                  <th style="width:220px;">Kolom Excel yang Cocok</th>
                  <th style="width:150px; text-align:center;">Status Scan</th>
                  <th style="width:160px;">Contoh Data Excel</th>
                  <th style="min-width:220px;">Input Nilai Default (jika tidak ada / kosong)</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>

        <div style="margin-top:16px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
          <button type="button" class="btn btn-primary" id="isbBtnPreview">
            <i class="fa fa-check-square-o"></i> Cek &amp; Preview Data Siswa
          </button>
          <span class="text-muted" style="font-size:12px;">
            Belum ada data yang dimasukkan ke database. Sistem akan mengecek isi kelas per angkatan &amp; duplikat NIPD/NISN terlebih dahulu.
          </span>
        </div>
        <div id="isbPreviewMsg" style="margin-top:10px;"></div>
      </div>

      <!-- STEP 3: PREVIEW, VALIDASI & EKSEKUSI -->
      <div class="isb-card" id="isbStep3" style="display:none;">
        <div class="isb-section-title">
          <div><span class="isb-step-badge">3</span> Hasil Preview &amp; Validasi Import (Belum Disimpan)</div>
          <button type="button" class="btn btn-default btn-xs" id="isbBtnBackStep2">
            <i class="fa fa-pencil"></i> Ubah Pemetaan / Nilai Default
          </button>
        </div>

        <!-- KPI -->
        <div class="isb-kpi-grid">
          <div class="isb-kpi kpi-total">
            <div class="isb-kpi-num" id="isbKpiTotal">0</div>
            <div class="isb-kpi-label">Total Baris Di-scan</div>
          </div>
          <div class="isb-kpi kpi-ready">
            <div class="isb-kpi-num" id="isbKpiReady">0</div>
            <div class="isb-kpi-label">Siap Di-import (Valid)</div>
          </div>
          <div class="isb-kpi kpi-dup">
            <div class="isb-kpi-num" id="isbKpiDup">0</div>
            <div class="isb-kpi-label">Duplikat NIPD / NISN (Diblokir)</div>
          </div>
          <div class="isb-kpi kpi-occupied">
            <div class="isb-kpi-num" id="isbKpiOccupied">0</div>
            <div class="isb-kpi-label">Baris di Kelas Terisi (Diblokir)</div>
          </div>
        </div>

        <!-- Ringkasan Status Kelas per Angkatan -->
        <div id="isbClassSummaryWrap" style="margin-bottom:16px;">
          <strong style="font-size:13px; color:#0f172a; display:block; margin-bottom:6px;">
            <i class="fa fa-university text-primary"></i> Cek Isi Kelas per Angkatan di LMS
          </strong>
          <div class="table-responsive">
            <table class="table table-bordered table-condensed" id="isbClassSummaryTable" style="margin-bottom:0;">
              <thead>
                <tr style="background:#f1f5f9;">
                  <th>Kelas LMS</th>
                  <th style="width:110px; text-align:center;">Angkatan</th>
                  <th style="width:120px; text-align:center;">Siswa di Excel</th>
                  <th style="width:140px; text-align:center;">Sudah Ada di LMS</th>
                  <th style="width:240px;">Status Import Kelas</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>

        <div id="isbPreviewAlert" style="margin-bottom:12px;"></div>

        <!-- Toolbar Filter Preview -->
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
          <div class="btn-group btn-group-xs">
            <button type="button" class="btn btn-default isb-filter-btn active" data-pfilter="all">Semua (<span id="isbCntAll">0</span>)</button>
            <button type="button" class="btn btn-success isb-filter-btn" data-pfilter="ready">Siap Import (<span id="isbCntReady">0</span>)</button>
            <button type="button" class="btn btn-danger isb-filter-btn" data-pfilter="duplicate">Duplikat NIPD/NISN (<span id="isbCntDup">0</span>)</button>
            <button type="button" class="btn btn-warning isb-filter-btn" data-pfilter="class_occupied">Kelas Terisi (<span id="isbCntOcc">0</span>)</button>
            <button type="button" class="btn btn-info isb-filter-btn" data-pfilter="incomplete">Tidak Lengkap (<span id="isbCntInc">0</span>)</button>
          </div>
          <label style="font-size:12px; font-weight:600; cursor:pointer; margin:0;">
            <input type="checkbox" id="isbCheckAllValid" checked> Centang semua siswa yang valid
          </label>
        </div>

        <!-- Tabel Preview Siswa -->
        <div class="isb-scroll-table">
          <table class="table table-bordered table-condensed" id="isbPreviewTable">
            <thead>
              <tr>
                <th style="width:38px; text-align:center;">Pilih</th>
                <th style="width:52px; text-align:center;">Baris</th>
                <th>Sheet / Kelas LMS</th>
                <th style="width:78px; text-align:center;">Angkatan</th>
                <th style="width:105px;">NIPD</th>
                <th style="width:115px;">NISN</th>
                <th>Nama Siswa</th>
                <th style="width:85px; text-align:center;">JK</th>
                <th style="width:90px;">Agama</th>
                <th style="min-width:140px;">Nama Ibu</th>
                <th style="min-width:140px;">Nama Ayah</th>
                <th style="width:140px;">Status Validasi</th>
                <th style="min-width:220px;">Keterangan / Peringatan</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <!-- Action Eksekusi -->
        <div style="margin-top:16px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
          <div style="font-size:13px; color:#334155;">
            Terpilih untuk di-import: <strong id="isbSelectedCount" style="color:#059669; font-size:15px;">0</strong> siswa.
            <span class="text-muted">(Password default = <strong>NISN</strong>)</span>
          </div>
          <button type="button" class="btn btn-success btn-md" id="isbBtnExecute" disabled>
            <i class="fa fa-database"></i> Import Siswa Terpilih ke LMS
          </button>
        </div>
        <div id="isbExecMsg" style="margin-top:12px;"></div>
      </div>
    </div>
  </div>
</div>

<datalist id="isbAngkatanList"></datalist>

<script>
(function() {
  var AJAX_URL = 'application/import_siswa_ajax.php';
  var state = {
    sheets: [],
    lmsClasses: [],
    excelColumns: [],
    fieldScan: [],
    lookups: { jk_list: [], agama_list: [], angkatan_list: [] },
    previewRows: [],
    selectedUids: {},
    currentPreviewFilter: 'all',
    currentColFilter: 'all'
  };

  function escHtml(s) {
    return String(s === null || s === undefined ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showAlert(el, type, html) {
    $(el).html('<div class="alert alert-' + type + '" style="margin-bottom:0;">' + html + '</div>');
  }

  // ================= STEP 1: PARSE FILE =================
  $('#isbUploadForm').on('submit', function(e) {
    e.preventDefault();
    var fileInput = document.getElementById('isbExcelFile');
    if (!fileInput.files || !fileInput.files.length) {
      showAlert('#isbParseMsg', 'danger', 'Silakan pilih file Excel (.xlsx) terlebih dahulu.');
      return;
    }
    var fd = new FormData();
    fd.append('action', 'parse');
    fd.append('excel_file', fileInput.files[0]);

    var $btn = $('#isbBtnParse');
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menganalisa Excel...');
    $('#isbParseMsg').empty();
    $('#isbStep2, #isbStep3').hide();

    $.ajax({
      url: AJAX_URL,
      type: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function(res) {
        $btn.prop('disabled', false).html('<i class="fa fa-search"></i> Analisa File Excel');
        if (!res || !res.ok) {
          showAlert('#isbParseMsg', 'danger', escHtml(res && res.message ? res.message : 'Gagal menganalisa file Excel.'));
          return;
        }
        state.sheets = res.sheets || [];
        state.lmsClasses = res.lms_classes || [];
        state.excelColumns = res.excel_columns || [];
        state.fieldScan = res.field_scan || [];
        state.lookups = res.lookups || { jk_list: [], agama_list: [], angkatan_list: [] };

        $('#isbFileBadge').text(res.file_name + ' • ' + res.total_rows + ' baris terbaca');
        populateAngkatanDatalist();
        renderSheetTable();
        renderFieldMapTable();
        updateMissingSummary();
        $('#isbStep2').slideDown();
        $('html, body').animate({ scrollTop: $('#isbStep2').offset().top - 20 }, 300);
      },
      error: function(xhr) {
        $btn.prop('disabled', false).html('<i class="fa fa-search"></i> Analisa File Excel');
        showAlert('#isbParseMsg', 'danger', 'Terjadi kesalahan server saat membaca Excel (' + xhr.status + ').');
      }
    });
  });

  function populateAngkatanDatalist() {
    var $dl = $('#isbAngkatanList').empty();
    var list = state.lookups.angkatan_list || [];
    for (var i = 0; i < list.length; i++) {
      $dl.append('<option value="' + escHtml(list[i]) + '">');
    }
  }

  // ================= STEP 2A: RENDER SHEETS =================
  function renderSheetTable() {
    var $tb = $('#isbSheetTable tbody').empty();
    for (var i = 0; i < state.sheets.length; i++) {
      var sh = state.sheets[i];
      var clsOpts = '<option value="">-- Pilih Kelas LMS --</option>';
      for (var j = 0; j < state.lmsClasses.length; j++) {
        var c = state.lmsClasses[j];
        var sel = (c.kode_kelas === sh.matched_kode) ? ' selected' : '';
        clsOpts += '<option value="' + escHtml(c.kode_kelas) + '"' + sel + '>' + escHtml(c.nama_kelas) + ' (' + escHtml(c.kode_kelas) + ')</option>';
      }
      var statusBadge = !sh.valid
        ? '<span class="isb-badge isb-badge-missing">Format tidak dikenali</span>'
        : (sh.matched_kode ? '<span class="isb-badge isb-badge-ok">Cocok otomatis</span>' : '<span class="isb-badge isb-badge-partial">Pilih manual</span>');

      var checkedAttr = sh.default_checked ? ' checked' : '';
      var disabledAttr = sh.valid ? '' : ' disabled';
      var tr = '<tr data-sheet-idx="' + sh.sheet_index + '">'
        + '<td style="text-align:center;"><input type="checkbox" class="isb-sheet-chk" value="' + sh.sheet_index + '"' + checkedAttr + disabledAttr + '></td>'
        + '<td><strong>' + escHtml(sh.sheet_name) + '</strong></td>'
        + '<td>' + (sh.class_text ? escHtml(sh.class_text) : '<span class="text-muted">-</span>') + '</td>'
        + '<td style="text-align:center;"><strong>' + sh.row_count + '</strong></td>'
        + '<td><select class="form-control input-sm isb-sheet-class"' + disabledAttr + '>' + clsOpts + '</select></td>'
        + '<td style="text-align:center;">' + statusBadge + '</td>'
        + '</tr>';
      $tb.append(tr);
    }
  }

  $('#isbToggleAllSheets').on('change', function() {
    var c = $(this).is(':checked');
    $('.isb-sheet-chk:not(:disabled)').prop('checked', c);
  });

  // ================= STEP 2B: RENDER FIELD MAPPING & DEFAULTS =================
  function findExcelCol(label) {
    if (!label) return null;
    for (var i = 0; i < state.excelColumns.length; i++) {
      if (state.excelColumns[i].label === label) return state.excelColumns[i];
    }
    return null;
  }

  function buildDefaultInputHtml(f, isMissing, isEmpty) {
    var hlClass = '';
    if (isMissing || isEmpty) {
      hlClass = f.required ? ' isb-input-required-highlight' : ' isb-input-highlight';
    }
    var valDefault = '';
    if (f.key === 'status_siswa') valDefault = 'Aktif';

    if (f.type === 'jk') {
      var opts = '<option value="">-- Kosong / Gunakan Excel --</option>';
      var list = state.lookups.jk_list || [];
      for (var i = 0; i < list.length; i++) {
        opts += '<option value="' + escHtml(list[i].id) + '">' + escHtml(list[i].label) + '</option>';
      }
      return '<select class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '">' + opts + '</select>';
    }
    if (f.type === 'agama') {
      var opts = '<option value="">-- Kosong / Gunakan Excel --</option>';
      var list = state.lookups.agama_list || [];
      for (var i = 0; i < list.length; i++) {
        opts += '<option value="' + escHtml(list[i].id) + '">' + escHtml(list[i].label) + '</option>';
      }
      return '<select class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '">' + opts + '</select>';
    }
    if (f.type === 'status') {
      return '<select class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '">'
        + '<option value="Aktif" selected>Aktif</option>'
        + '<option value="Pindah">Pindah</option>'
        + '<option value="Keluar">Keluar</option>'
        + '<option value="Lulus">Lulus</option>'
        + '</select>';
    }
    if (f.type === 'angkatan') {
      if ($('#isbImportMode').val() === 'append_existing') {
        var opts = '<option value="">-- Pilih Angkatan --</option>';
        var list = state.lookups.angkatan_list || [];
        for (var i = 0; i < list.length; i++) {
          opts += '<option value="' + escHtml(list[i]) + '">' + escHtml(list[i]) + '</option>';
        }
        return '<select class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '">' + opts + '</select>';
      }
      return '<input type="text" list="isbAngkatanList" class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '" placeholder="' + escHtml(f.placeholder || 'Contoh: 2026') + '">';
    }
    if (f.type === 'date') {
      return '<input type="date" class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '">';
    }
    return '<input type="text" class="form-control input-sm isb-default-input' + hlClass + '" data-field="' + escHtml(f.key) + '" value="' + escHtml(valDefault) + '" placeholder="' + escHtml(f.placeholder || (isMissing ? 'Isi nilai default...' : 'Opsional jika sel kosong')) + '">';
  }

  function renderFieldMapTable() {
    var $tb = $('#isbFieldMapTable tbody').empty();
    for (var i = 0; i < state.fieldScan.length; i++) {
      var f = state.fieldScan[i];
      var colOpts = '<option value="">-- Tidak Ada di Excel --</option>';
      for (var j = 0; j < state.excelColumns.length; j++) {
        var ec = state.excelColumns[j];
        var sel = (ec.label === f.matched_label) ? ' selected' : '';
        colOpts += '<option value="' + escHtml(ec.label) + '"' + sel + '>' + escHtml(ec.label) + ' (' + ec.filled_count + '/' + ec.total_count + ' terisi)</option>';
      }

      var isMissing = !f.matched_label;
      var isEmpty = !isMissing && f.filled_count === 0;
      var isPartial = !isMissing && f.filled_count > 0 && f.filled_count < f.total_count;

      var rowClass = '';
      var badgeHtml = '';
      if (isMissing) {
        rowClass = f.required ? 'isb-row-required-missing' : 'isb-row-missing';
        badgeHtml = '<span class="isb-badge isb-badge-missing">Tidak ada di Excel</span>';
      } else if (isEmpty) {
        rowClass = f.required ? 'isb-row-required-missing' : 'isb-row-missing';
        badgeHtml = '<span class="isb-badge isb-badge-missing">Kosong (0/' + f.total_count + ')</span>';
      } else if (isPartial) {
        rowClass = 'isb-row-missing';
        badgeHtml = '<span class="isb-badge isb-badge-partial">Sebagian (' + f.filled_count + '/' + f.total_count + ')</span>';
      } else {
        badgeHtml = '<span class="isb-badge isb-badge-ok">Terisi (' + f.filled_count + '/' + f.total_count + ')</span>';
      }

      var reqBadge = f.required ? ' <span class="label label-danger" style="font-size:10px;">Wajib</span>' : '';
      var sampleHtml = f.sample ? '<small class="text-muted">' + escHtml(f.sample) + '</small>' : '<small class="text-muted">-</small>';

      var tr = '<tr class="isb-fmap-row ' + rowClass + '" data-field="' + escHtml(f.key) + '" data-required="' + (f.required ? '1' : '0') + '" data-incomplete="' + ((isMissing || isEmpty || isPartial) ? '1' : '0') + '">'
        + '<td><strong>' + escHtml(f.label) + '</strong>' + reqBadge + '<br><small class="text-muted">' + escHtml(f.group) + '</small></td>'
        + '<td><select class="form-control input-sm isb-map-select" data-field="' + escHtml(f.key) + '">' + colOpts + '</select></td>'
        + '<td style="text-align:center;" class="isb-scan-status">' + badgeHtml + '</td>'
        + '<td class="isb-scan-sample">' + sampleHtml + '</td>'
        + '<td>' + buildDefaultInputHtml(f, isMissing, isEmpty) + '</td>'
        + '</tr>';
      $tb.append(tr);
    }
    applyColFilter();
  }

  // Update status scan live saat user mengubah mapping dropdown
  $(document).on('change', '.isb-map-select', function() {
    var field = $(this).data('field');
    var label = $(this).val();
    var $tr = $(this).closest('tr');
    var isReq = String($tr.data('required')) === '1';
    var ec = findExcelCol(label);
    var $def = $tr.find('.isb-default-input');

    $tr.removeClass('isb-row-missing isb-row-required-missing');
    $def.removeClass('isb-input-highlight isb-input-required-highlight');

    if (!ec) {
      $tr.attr('data-incomplete', '1').addClass(isReq ? 'isb-row-required-missing' : 'isb-row-missing');
      $tr.find('.isb-scan-status').html('<span class="isb-badge isb-badge-missing">Tidak ada di Excel</span>');
      $tr.find('.isb-scan-sample').html('<small class="text-muted">-</small>');
      $def.addClass(isReq ? 'isb-input-required-highlight' : 'isb-input-highlight');
    } else if (ec.filled_count === 0) {
      $tr.attr('data-incomplete', '1').addClass(isReq ? 'isb-row-required-missing' : 'isb-row-missing');
      $tr.find('.isb-scan-status').html('<span class="isb-badge isb-badge-missing">Kosong (0/' + ec.total_count + ')</span>');
      $tr.find('.isb-scan-sample').html('<small class="text-muted">-</small>');
      $def.addClass(isReq ? 'isb-input-required-highlight' : 'isb-input-highlight');
    } else if (ec.filled_count < ec.total_count) {
      $tr.attr('data-incomplete', '1').addClass('isb-row-missing');
      $tr.find('.isb-scan-status').html('<span class="isb-badge isb-badge-partial">Sebagian (' + ec.filled_count + '/' + ec.total_count + ')</span>');
      $tr.find('.isb-scan-sample').html('<small class="text-muted">' + escHtml(ec.sample) + '</small>');
    } else {
      $tr.attr('data-incomplete', '0');
      $tr.find('.isb-scan-status').html('<span class="isb-badge isb-badge-ok">Terisi (' + ec.filled_count + '/' + ec.total_count + ')</span>');
      $tr.find('.isb-scan-sample').html('<small class="text-muted">' + escHtml(ec.sample) + '</small>');
    }
    updateMissingSummary();
  });

  function updateMissingSummary() {
    var missingReq = [];
    var missingOpt = 0;
    $('#isbFieldMapTable tbody tr').each(function() {
      if (String($(this).attr('data-incomplete')) === '1') {
        var lbl = $(this).find('td:first strong').text();
        if (String($(this).attr('data-required')) === '1') {
          missingReq.push(lbl);
        } else {
          missingOpt++;
        }
      }
    });
    if (missingReq.length > 0) {
      showAlert('#isbMissingSummaryAlert', 'danger',
        '<i class="fa fa-exclamation-triangle"></i> Kolom <strong>wajib</strong> berikut belum ada / kosong di Excel: <strong>' + escHtml(missingReq.join(', ')) + '</strong>. '
        + 'Silakan petakan ke kolom Excel atau isi kolom <strong>Input Nilai Default</strong> di bawah sebelum preview.'
      );
    } else if (missingOpt > 0) {
      showAlert('#isbMissingSummaryAlert', 'warning',
        '<i class="fa fa-info-circle"></i> Semua kolom wajib sudah terdeteksi. Terdapat <strong>' + missingOpt + '</strong> kolom tambahan yang tidak ada atau sebagian kosong di Excel (opsional untuk diisi nilai defaultnya).'
      );
    } else {
      showAlert('#isbMissingSummaryAlert', 'success',
        '<i class="fa fa-check-circle"></i> Semua kolom LMS berhasil dipetakan dan terisi dari file Excel!'
      );
    }
  }

  $('.isb-col-filter').on('click', function() {
    $('.isb-col-filter').removeClass('active');
    $(this).addClass('active');
    state.currentColFilter = $(this).data('filter');
    applyColFilter();
  });

  function applyColFilter() {
    var f = state.currentColFilter;
    $('#isbFieldMapTable tbody tr').each(function() {
      var show = true;
      if (f === 'missing') show = String($(this).attr('data-incomplete')) === '1';
      if (f === 'required') show = String($(this).attr('data-required')) === '1';
      $(this).toggle(show);
    });
  }

  $('#isbImportMode').on('change', function() {
    var mode = $(this).val();
    $('#isbParseMsg').empty();
    $('#isbStep3').hide();
    if (!mode) {
      $('#isbUploadForm').hide();
      $('#isbImportModeDesc').hide().empty();
      $('#isbStep2').hide();
      return;
    }
    if (mode === 'append_existing') {
      $('#isbImportModeDesc').html('<i class="fa fa-plus-circle text-success"></i> <strong>Update / Tambah ke Kelas yang Sudah Ada:</strong> Mengizinkan menambahkan siswa baru ke kelas yang sudah berisi murid (mode susulan). Input default <strong>Angkatan</strong> otomatis berupa dropdown dari data angkatan LMS. Siswa dengan <strong>NIPD/NISN ganda</strong> tetap diblokir.').show();
    } else {
      $('#isbImportModeDesc').html('<i class="fa fa-info-circle text-primary"></i> <strong>Tambah Siswa Baru:</strong> Jika kelas pada angkatan tujuan sudah memiliki siswa di LMS, import akan <strong>diblokir khusus pada kelas tersebut</strong>. Baris dengan NIPD/NISN ganda tetap diblokir.').show();
    }
    $('#isbUploadForm').css('display', 'flex');
    if (state.fieldScan && state.fieldScan.length > 0 && $('#isbStep2').is(':visible')) {
      renderFieldMapTable();
      updateMissingSummary();
    }
  });

  // ================= STEP 3: PREVIEW & VALIDASI =================
  $('#isbBtnPreview').on('click', function() {
    var selectedSheets = [];
    var missingClassMap = false;
    $('#isbSheetTable tbody tr').each(function() {
      var $chk = $(this).find('.isb-sheet-chk');
      if ($chk.is(':checked')) {
        var kode = $(this).find('.isb-sheet-class').val();
        if (!kode) missingClassMap = true;
        selectedSheets.push({
          sheet_index: $chk.val(),
          kode_kelas: kode
        });
      }
    });

    if (!selectedSheets.length) {
      showAlert('#isbPreviewMsg', 'danger', 'Pilih minimal 1 sheet kelas yang akan di-import.');
      return;
    }
    if (missingClassMap) {
      showAlert('#isbPreviewMsg', 'danger', 'Ada sheet yang dicentang tetapi <strong>Kelas Tujuan di LMS</strong> belum dipilih.');
      return;
    }

    var fieldMap = {};
    $('.isb-map-select').each(function() {
      var k = $(this).data('field');
      fieldMap[k] = $(this).val();
    });

    var fieldDefaults = {};
    $('.isb-default-input').each(function() {
      var k = $(this).data('field');
      fieldDefaults[k] = $(this).val();
    });

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memvalidasi Data...');
    $('#isbPreviewMsg').empty();
    $('#isbExecMsg').empty();

    $.ajax({
      url: AJAX_URL,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'preview',
        import_mode: $('#isbImportMode').val(),
        sheets: JSON.stringify(selectedSheets),
        field_map: JSON.stringify(fieldMap),
        field_defaults: JSON.stringify(fieldDefaults)
      },
      success: function(res) {
        $btn.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> Cek & Preview Data Siswa');
        if (!res || !res.ok) {
          showAlert('#isbPreviewMsg', 'danger', escHtml(res && res.message ? res.message : 'Gagal membuat preview.'));
          return;
        }
        renderPreview(res);
        $('#isbStep3').slideDown();
        $('html, body').animate({ scrollTop: $('#isbStep3').offset().top - 20 }, 300);
      },
      error: function(xhr) {
        $btn.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> Cek & Preview Data Siswa');
        showAlert('#isbPreviewMsg', 'danger', 'Terjadi kesalahan server saat validasi (' + xhr.status + ').');
      }
    });
  });

  $('#isbBtnBackStep2').on('click', function() {
    $('html, body').animate({ scrollTop: $('#isbStep2').offset().top - 20 }, 300);
  });

  function renderPreview(res) {
    var sum = res.summary || {};
    var mode = res.import_mode || 'new_class';
    state.importMode = mode;
    state.previewRows = res.rows || [];
    state.selectedUids = {};

    $('#isbKpiTotal').text(sum.total_rows || 0);
    $('#isbKpiReady').text(sum.ready_count || 0);
    $('#isbKpiDup').text(sum.dup_count || 0);
    $('#isbKpiOccupied').text(sum.occupied_row_count || 0);

    $('#isbCntAll').text(sum.total_rows || 0);
    $('#isbCntReady').text(sum.ready_count || 0);
    $('#isbCntDup').text(sum.dup_count || 0);
    $('#isbCntOcc').text(sum.occupied_row_count || 0);
    $('#isbCntInc').text(sum.incomplete_count || 0);

    // Pre-check HANYA baris yang valid (can_import === true)
    for (var i = 0; i < state.previewRows.length; i++) {
      var r = state.previewRows[i];
      if (r.can_import) {
        state.selectedUids[r.uid] = true;
      }
    }

    // Render ringkasan kelas per angkatan
    var $ctb = $('#isbClassSummaryTable tbody').empty();
    var cSum = res.class_summary || [];
    var appendClassCnt = 0;
    for (var i = 0; i < cSum.length; i++) {
      var cs = cSum[i];
      var trCls = cs.blocked ? ' style="background:#fff7ed;"' : (cs.has_existing ? ' style="background:#f0f9ff;"' : '');
      var badge = '';
      if (cs.blocked) {
        badge = '<span class="isb-badge isb-badge-blocked"><i class="fa fa-ban"></i> DIBLOKIR (Sudah ada ' + cs.existing_count + ' siswa)</span>';
      } else if (cs.has_existing && mode === 'append_existing') {
        appendClassCnt++;
        badge = '<span class="isb-badge isb-badge-info"><i class="fa fa-plus-circle"></i> Sudah ada ' + cs.existing_count + ' siswa (Mode Tambah)</span>';
      } else {
        badge = '<span class="isb-badge isb-badge-ok"><i class="fa fa-check"></i> Kosong &amp; Aman Di-import</span>';
      }
      $ctb.append('<tr' + trCls + '>'
        + '<td><strong>' + escHtml(cs.nama_kelas) + '</strong> <small class="text-muted">(' + escHtml(cs.kode_kelas) + ')</small></td>'
        + '<td style="text-align:center;"><strong>' + escHtml(cs.angkatan || '-') + '</strong></td>'
        + '<td style="text-align:center;">' + cs.excel_count + '</td>'
        + '<td style="text-align:center;"><strong>' + cs.existing_count + '</strong></td>'
        + '<td>' + badge + '</td>'
        + '</tr>');
    }

    // Alert ringkasan masalah
    var alerts = [];
    if (mode === 'append_existing' && appendClassCnt > 0) {
      alerts.push('<strong>Mode Update / Tambah ke Kelas yang Sudah Ada aktif:</strong> ' + appendClassCnt + ' kelas sudah memiliki siswa di LMS dan tetap diizinkan untuk ditambah siswa baru yang NIPD/NISN-nya belum terdaftar.');
    }
    if (sum.occupied_class_cnt > 0) {
      alerts.push('<strong>' + sum.occupied_class_cnt + ' kelas</strong> (' + sum.occupied_row_count + ' baris siswa) <strong>diblokir</strong> karena kelas pada angkatan tersebut sudah memiliki siswa di LMS.');
    }
    if (sum.dup_count > 0) {
      alerts.push('<strong>' + sum.dup_count + ' baris siswa</strong> memiliki <strong>NIPD atau NISN ganda</strong> (di Excel atau sudah ada di LMS), sehingga otomatis <strong>tidak dicentang &amp; diblokir</strong>.');
    }
    if (sum.incomplete_count > 0) {
      alerts.push('<strong>' + sum.incomplete_count + ' baris siswa</strong> datanya belum lengkap (Nama / NISN / Angkatan / Kelas kosong).');
    }
    if (alerts.length > 0) {
      showAlert('#isbPreviewAlert', (sum.occupied_class_cnt > 0 || sum.dup_count > 0 || sum.incomplete_count > 0) ? 'warning' : 'info', '<i class="fa fa-exclamation-triangle"></i> ' + alerts.join('<br>'));
    } else {
      showAlert('#isbPreviewAlert', 'success', '<i class="fa fa-check-circle"></i> Semua baris valid, tidak ada NIPD/NISN ganda, dan semua kelas tujuan masih kosong untuk angkatan tersebut.');
    }

    state.currentPreviewFilter = 'all';
    $('.isb-filter-btn').removeClass('active');
    $('.isb-filter-btn[data-pfilter="all"]').addClass('active');
    renderPreviewTable();
    updateSelectedCount();
  }

  function renderPreviewTable() {
    var $tb = $('#isbPreviewTable tbody').empty();
    var f = state.currentPreviewFilter;
    var rendered = 0;

    for (var i = 0; i < state.previewRows.length; i++) {
      var r = state.previewRows[i];
      if (f === 'ready' && !r.can_import) continue;
      if (f === 'duplicate' && r.flags.indexOf('dup_nisn_db') === -1 && r.flags.indexOf('dup_nisn_excel') === -1 && r.flags.indexOf('dup_nipd_db') === -1 && r.flags.indexOf('dup_nipd_excel') === -1) continue;
      if (f === 'class_occupied' && r.flags.indexOf('class_occupied') === -1) continue;
      if (f === 'incomplete' && r.flags.indexOf('incomplete') === -1) continue;

      rendered++;
      var trClass = r.can_import ? 'isb-tr-ready'
        : (r.status === 'class_occupied' ? 'isb-tr-blocked-class'
        : (r.status === 'duplicate' ? 'isb-tr-duplicate' : 'isb-tr-incomplete'));

      var badgeHtml = '';
      if (r.can_import) {
        badgeHtml = '<span class="isb-badge isb-badge-ok"><i class="fa fa-check"></i> Siap Import</span>';
      } else if (r.status === 'class_occupied') {
        badgeHtml = '<span class="isb-badge isb-badge-occupied"><i class="fa fa-ban"></i> Kelas Terisi</span>';
      } else if (r.status === 'duplicate') {
        badgeHtml = '<span class="isb-badge isb-badge-blocked"><i class="fa fa-times-circle"></i> Ganda NIPD/NISN</span>';
      } else {
        badgeHtml = '<span class="isb-badge isb-badge-missing"><i class="fa fa-warning"></i> Tidak Lengkap</span>';
      }

      var chkChecked = (r.can_import && state.selectedUids[r.uid]) ? ' checked' : '';
      var chkDisabled = r.can_import ? '' : ' disabled';

      var okNotes = [];
      if (r.class_existing_count > 0 && state.importMode === 'append_existing') {
        okNotes.push('<span class="text-primary"><i class="fa fa-plus-circle"></i> Tambah ke kelas berisi ' + r.class_existing_count + ' siswa</span>');
      }
      if (r.defaulted_fields && r.defaulted_fields.length) {
        okNotes.push('<span class="text-info"><i class="fa fa-magic"></i> Default: ' + escHtml(r.defaulted_fields.join(', ')) + '</span>');
      }
      var reasonsHtml = r.reasons && r.reasons.length
        ? '<small>' + r.reasons.map(escHtml).join('<br>') + '</small>'
        : (okNotes.length ? '<small>' + okNotes.join('<br>') + '</small>' : '<small class="text-success">OK</small>');

      var tr = '<tr class="' + trClass + '">'
        + '<td style="text-align:center;"><input type="checkbox" class="isb-row-chk" data-uid="' + escHtml(r.uid) + '"' + chkChecked + chkDisabled + '></td>'
        + '<td style="text-align:center;">' + r.excel_row + '</td>'
        + '<td><strong>' + escHtml(r.nama_kelas) + '</strong><br><small class="text-muted">' + escHtml(r.sheet_name) + '</small></td>'
        + '<td style="text-align:center;">' + escHtml(r.angkatan || '-') + '</td>'
        + '<td><code>' + escHtml(r.nipd || '-') + '</code></td>'
        + '<td><code>' + escHtml(r.nisn || '-') + '</code></td>'
        + '<td><strong>' + escHtml(r.nama || '-') + '</strong></td>'
        + '<td style="text-align:center;">' + escHtml(r.jk_display || '-') + '</td>'
        + '<td>' + escHtml(r.agama_display || '-') + '</td>'
        + '<td>' + escHtml(r.nama_ibu || '-') + '</td>'
        + '<td>' + escHtml(r.nama_ayah || '-') + '</td>'
        + '<td>' + badgeHtml + '</td>'
        + '<td>' + reasonsHtml + '</td>'
        + '</tr>';
      $tb.append(tr);
    }

    if (rendered === 0) {
      $tb.append('<tr><td colspan="13" class="text-center text-muted" style="padding:20px;">Tidak ada data untuk filter ini.</td></tr>');
    }
  }

  $('.isb-filter-btn').on('click', function() {
    $('.isb-filter-btn').removeClass('active');
    $(this).addClass('active');
    state.currentPreviewFilter = $(this).data('pfilter');
    renderPreviewTable();
  });

  $(document).on('change', '.isb-row-chk', function() {
    var uid = $(this).data('uid');
    if ($(this).is(':checked')) {
      state.selectedUids[uid] = true;
    } else {
      delete state.selectedUids[uid];
    }
    updateSelectedCount();
  });

  $('#isbCheckAllValid').on('change', function() {
    var check = $(this).is(':checked');
    for (var i = 0; i < state.previewRows.length; i++) {
      var r = state.previewRows[i];
      if (r.can_import) {
        if (check) state.selectedUids[r.uid] = true;
        else delete state.selectedUids[r.uid];
      }
    }
    $('.isb-row-chk:not(:disabled)').prop('checked', check);
    updateSelectedCount();
  });

  function updateSelectedCount() {
    var cnt = 0;
    for (var k in state.selectedUids) {
      if (state.selectedUids.hasOwnProperty(k) && state.selectedUids[k]) cnt++;
    }
    $('#isbSelectedCount').text(cnt);
    $('#isbBtnExecute').prop('disabled', cnt === 0);
  }

  // ================= EKSEKUSI INSERT =================
  function runImportExecute(uids, $btn) {
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Meng-import...');
    $('#isbExecMsg').empty();

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Meng-import Siswa...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: function() { Swal.showLoading(); }
      });
    }

    $.ajax({
      url: AJAX_URL,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'execute',
        selected_uids: JSON.stringify(uids)
      },
      success: function(res) {
        if (!res || !res.ok) {
          var errMsg = res && res.message ? res.message : 'Gagal menyimpan data siswa.';
          $btn.prop('disabled', false).html('<i class="fa fa-database"></i> Import Siswa Terpilih ke LMS');
          showAlert('#isbExecMsg', 'danger', escHtml(errMsg));
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Import Gagal', html: escHtml(errMsg) });
          } else {
            alert(errMsg);
          }
          return;
        }
        $btn.html('<i class="fa fa-check"></i> Proses Selesai');
        var html = '<strong><i class="fa fa-check-circle"></i> Import selesai!</strong> '
          + 'Berhasil ditambahkan: <strong>' + res.inserted + '</strong> siswa.';
        if (res.skipped > 0) {
          html += ' Dilewati/ditolak: <strong>' + res.skipped + '</strong> siswa.';
        }
        if (res.added_angkatan && res.added_angkatan.length) {
          html += '<br><span class="text-success"><i class="fa fa-calendar-plus-o"></i> Tahun angkatan baru otomatis ditambahkan ke <code>rb_angkatan</code>: <strong>' + escHtml(res.added_angkatan.join(', ')) + '</strong></span>';
        }
        if (res.errors && res.errors.length) {
          html += '<ul style="margin:6px 0 0 18px; font-size:12px;">';
          for (var i = 0; i < Math.min(res.errors.length, 20); i++) {
            html += '<li>' + escHtml(res.errors[i]) + '</li>';
          }
          if (res.errors.length > 20) {
            html += '<li>...dan ' + (res.errors.length - 20) + ' catatan lainnya.</li>';
          }
          html += '</ul>';
        }
        html += '<div style="margin-top:10px;"><a href="index.php?view=siswa" class="btn btn-primary btn-sm"><i class="fa fa-users"></i> Lihat Data Siswa di LMS</a></div>';
        showAlert('#isbExecMsg', res.inserted > 0 ? 'success' : 'warning', html);

        if (typeof Swal !== 'undefined') {
          var swalBody = 'Berhasil menambahkan <b>' + res.inserted + ' siswa</b> baru ke LMS.';
          if (res.added_angkatan && res.added_angkatan.length) {
            swalBody += '<br>Tahun angkatan baru otomatis ditambahkan ke <code>rb_angkatan</code>: <b>' + escHtml(res.added_angkatan.join(', ')) + '</b>.';
          }
          if (res.skipped > 0) {
            swalBody += '<br>Dilewati / ditolak: <b>' + res.skipped + ' siswa</b> (lihat detail pada ringkasan di bawah).';
          }
          Swal.fire({
            icon: res.skipped > 0 ? 'warning' : 'success',
            title: 'Import Selesai!',
            html: swalBody,
            showCancelButton: true,
            confirmButtonColor: '#059669',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa fa-users"></i> Lihat Data Siswa',
            cancelButtonText: 'Tutup',
            reverseButtons: true
          }).then(function(r) {
            if (r.isConfirmed) {
              window.location.href = 'index.php?view=siswa';
            }
          });
        }
      },
      error: function(xhr) {
        var msg = 'Terjadi kesalahan server saat import (' + xhr.status + ').';
        $btn.prop('disabled', false).html('<i class="fa fa-database"></i> Import Siswa Terpilih ke LMS');
        showAlert('#isbExecMsg', 'danger', escHtml(msg));
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Error Server', html: escHtml(msg) });
        } else {
          alert(msg);
        }
      }
    });
  }

  $('#isbBtnExecute').on('click', function() {
    var uids = [];
    for (var k in state.selectedUids) {
      if (state.selectedUids.hasOwnProperty(k) && state.selectedUids[k]) uids.push(k);
    }
    if (!uids.length) return;

    var $btn = $(this);
    var modeLabel = $('#isbImportMode').val() === 'append_existing'
      ? 'Update / Tambah Siswa ke Kelas yang Sudah Ada'
      : 'Tambah Siswa Baru (Kelas Kosong)';

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'question',
        title: 'Konfirmasi Import Siswa',
        html: 'Anda akan menambahkan <b>' + uids.length + ' siswa baru</b> ke LMS dengan mode <b>' + escHtml(modeLabel) + '</b>.<br><br><small>Password default setiap siswa akan otomatis disamakan dengan <b>NISN</b> masing-masing.</small>',
        showCancelButton: true,
        confirmButtonColor: '#059669',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa fa-check"></i> Ya, Import Sekarang',
        cancelButtonText: 'Batal',
        reverseButtons: true
      }).then(function(r) {
        if (r.isConfirmed) {
          runImportExecute(uids, $btn);
        }
      });
    } else if (confirm('Import ' + uids.length + ' siswa baru ke LMS sekarang?\n\nPassword default siswa akan disamakan dengan NISN masing-masing.')) {
      runImportExecute(uids, $btn);
    }
  });
})();
</script>
