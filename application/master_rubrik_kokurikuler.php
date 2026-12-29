<?php
// Modul Terpisah: Master Rubrik Penilaian Kokurikuler (Bank Global: id_kokurikuler = 0)
// Kurikulum / Admin: CRUD + Import CSV/XLS/XLSX ke bank master rubrik global
// Guru Koordinator: Hanya lihat (Acuan Penilaian sesuai aspek kegiatan) + Download Format XLSX
$act = isset($_GET['act']) ? trim($_GET['act']) : '';
$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id_esc = mysql_real_escape_string($sess_id);

$is_manager = (
    $sess_level == 'superuser' ||
    $sess_level == 'admin' ||
    $sess_level == 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) ||
    (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
);

$q_koor_access = mysql_query("SELECT id_kokurikuler FROM rb_kokurikuler WHERE nip_koordinator = '$sess_id_esc' LIMIT 1");
$is_koordinator = ($q_koor_access && mysql_num_rows($q_koor_access) > 0);

if (!$is_manager && !$is_koordinator) {
    echo "<div class='col-xs-12'><div class='alert alert-danger' style='border-radius:8px;'><i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Menu Master Rubrik Penilaian hanya dapat diakses oleh Kurikulum, Admin, atau Guru Koordinator yang ditunjuk.</div></div>";
    return;
}

if (!function_exists('format_range_waktu')) {
    function format_range_waktu($tgl_mulai, $tgl_selesai) {
        if (empty($tgl_mulai) || empty($tgl_selesai)) return '-';
        $str = tgl_indo($tgl_mulai) . ' s.d. ' . tgl_indo($tgl_selesai);
        $d1 = strtotime($tgl_mulai);
        $d2 = strtotime($tgl_selesai);
        if ($d1 && $d2 && $d2 >= $d1) {
            $hari = floor(($d2 - $d1) / 86400) + 1;
            $str .= ' (' . $hari . ' hari)';
        }
        return $str;
    }
}

// Helper: Ambil seluruh bank Master Rubrik (id_kokurikuler = 0)
$master_rubrik_rows = array();
$q_mr = mysql_query("SELECT * FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0 ORDER BY urutan ASC, id_rubrik ASC");
if ($q_mr) {
    while ($rmr = mysql_fetch_assoc($q_mr)) {
        $master_rubrik_rows[] = $rmr;
    }
}

// Download template XLSX ditangani oleh endpoint standalone: application/download_template_rubrik.php

// Handle Simpan Bank Master Rubrik (khusus Kurikulum / Manager)
if (isset($_POST['simpan_master_rubrik'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Sementara ini hanya Kurikulum atau Admin yang dapat mengelola Master Rubrik Penilaian.');
    }
    $dim_arr = isset($_POST['dimensi']) && is_array($_POST['dimensi']) ? $_POST['dimensi'] : array();
    $asp_arr = isset($_POST['aspek_rubrik']) && is_array($_POST['aspek_rubrik']) ? $_POST['aspek_rubrik'] : array();
    $sb_arr = isset($_POST['sangat_baik']) && is_array($_POST['sangat_baik']) ? $_POST['sangat_baik'] : array();
    $b_arr = isset($_POST['baik']) && is_array($_POST['baik']) ? $_POST['baik'] : array();
    $c_arr = isset($_POST['cukup']) && is_array($_POST['cukup']) ? $_POST['cukup'] : array();
    $k_arr = isset($_POST['kurang']) && is_array($_POST['kurang']) ? $_POST['kurang'] : array();
    $now_dt = date('Y-m-d H:i:s');

    mysql_query("DELETE FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0");
    $urutan = 1;
    $jml_simpan = 0;
    foreach ($dim_arr as $idx => $dim_val) {
        $dim = trim((string)$dim_val);
        $asp = isset($asp_arr[$idx]) ? trim((string)$asp_arr[$idx]) : '';
        $sb = isset($sb_arr[$idx]) ? trim((string)$sb_arr[$idx]) : '';
        $b = isset($b_arr[$idx]) ? trim((string)$b_arr[$idx]) : '';
        $c = isset($c_arr[$idx]) ? trim((string)$c_arr[$idx]) : '';
        $k = isset($k_arr[$idx]) ? trim((string)$k_arr[$idx]) : '';
        if ($dim === '' && $asp === '' && $sb === '' && $b === '' && $c === '' && $k === '') {
            continue;
        }
        mysql_query("INSERT INTO rb_kokurikuler_rubrik
            (id_kokurikuler, dimensi_profil_lulusan, aspek_yang_dinilai, sangat_baik, baik, cukup, kurang, urutan, created_at, updated_at)
            VALUES (
                0,
                '" . mysql_real_escape_string($dim) . "',
                '" . mysql_real_escape_string($asp) . "',
                '" . mysql_real_escape_string($sb) . "',
                '" . mysql_real_escape_string($b) . "',
                '" . mysql_real_escape_string($c) . "',
                '" . mysql_real_escape_string($k) . "',
                '$urutan',
                '$now_dt',
                '$now_dt'
            )");
        $urutan++;
        $jml_simpan++;
    }

    show_sweetalert_success('Berhasil!', $jml_simpan . ' baris Master Rubrik Penilaian berhasil disimpan.', 'index.php?view=master_rubrik_kokurikuler');
}

// Handle Import Bank Master Rubrik dari File CSV / XLS / XLSX (khusus Kurikulum / Manager)
if (isset($_POST['import_master_rubrik'])) {
    if (!$is_manager) {
        show_sweetalert_error('Akses Ditolak!', 'Sementara ini hanya Kurikulum atau Admin yang dapat mengimpor Master Rubrik Penilaian.');
    }
    if (!isset($_FILES['file_rubrik']) || $_FILES['file_rubrik']['error'] !== UPLOAD_ERR_OK || empty($_FILES['file_rubrik']['name'])) {
        show_sweetalert_error('Upload Gagal!', 'Pilih file CSV, XLS, atau XLSX terlebih dahulu.');
    }

    $orig_name = $_FILES['file_rubrik']['name'];
    $tmp_name = $_FILES['file_rubrik']['tmp_name'];
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    if (!in_array($ext, array('csv', 'xls', 'xlsx'))) {
        show_sweetalert_error('Format Tidak Didukung!', 'Gunakan file berformat CSV, XLS, atau XLSX.');
    }

    $header_row = null;
    $rows_import = array();
    if ($ext == 'csv') {
        $fh = fopen($tmp_name, 'r');
        if ($fh) {
            $first_line = true;
            while (($cols = fgetcsv($fh, 0, ',')) !== false) {
                if (count($cols) === 1 && strpos($cols[0], ';') !== false) {
                    $cols = str_getcsv($cols[0], ';');
                }
                if ($first_line) {
                    $first_line = false;
                    $header_row = $cols;
                    continue;
                }
                $rows_import[] = $cols;
            }
            fclose($fh);
        }
    } else {
        if (!class_exists('PHPExcel_IOFactory')) {
            $phpexcel_path = dirname(__DIR__) . '/Classes/PHPExcel.php';
            if (file_exists($phpexcel_path)) {
                include_once $phpexcel_path;
            }
        }
        if (!class_exists('PHPExcel_IOFactory')) {
            show_sweetalert_error('Library Tidak Tersedia!', 'Silakan simpan file Anda dalam format CSV lalu impor kembali.');
        }
        try {
            $objPHPExcel = PHPExcel_IOFactory::load($tmp_name);
            $sheet = $objPHPExcel->getActiveSheet()->toArray(null, true, true, false);
            $first_line = true;
            foreach ($sheet as $cols) {
                if ($first_line) {
                    $first_line = false;
                    $header_row = $cols;
                    continue;
                }
                $rows_import[] = $cols;
            }
        } catch (Exception $e) {
            show_sweetalert_error('Gagal Membaca File!', 'Error: ' . $e->getMessage());
        }
    }

    // Validasi ketat header sesuai template resmi (harus tepat 6 kolom & urutannya sama persis)
    $expected_headers = array(
        'dimensi profil lulusan',
        'aspek yang dinilai',
        'sangat baik',
        'baik',
        'cukup',
        'kurang'
    );
    $actual_headers = array();
    if (is_array($header_row)) {
        foreach ($header_row as $h_val) {
            $h_clean = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h_val);
            $h_clean = strtolower(trim(preg_replace('/\s+/', ' ', $h_clean)));
            $actual_headers[] = $h_clean;
        }
        while (!empty($actual_headers) && end($actual_headers) === '') {
            array_pop($actual_headers);
        }
    }

    if ($actual_headers !== $expected_headers) {
        show_sweetalert_error(
            'Format Template Tidak Sesuai!',
            'Import ditolak karena struktur/judul kolom tidak sesuai template resmi. Gunakan file dari tombol "Download Template XLSX" dengan urutan kolom persis: Dimensi Profil Lulusan | Aspek yang Dinilai | Sangat Baik | Baik | Cukup | Kurang.',
            'index.php?view=master_rubrik_kokurikuler'
        );
    }

    $valid_rows = array();
    foreach ($rows_import as $cols) {
        $dim = isset($cols[0]) ? trim((string)$cols[0]) : '';
        $asp = isset($cols[1]) ? trim((string)$cols[1]) : '';
        if ($dim === '' && $asp === '') continue;
        if ($asp === '') continue;
        $valid_rows[] = array(
            'dim' => $dim,
            'asp' => $asp,
            'sb'  => isset($cols[2]) ? trim((string)$cols[2]) : '',
            'b'   => isset($cols[3]) ? trim((string)$cols[3]) : '',
            'c'   => isset($cols[4]) ? trim((string)$cols[4]) : '',
            'k'   => isset($cols[5]) ? trim((string)$cols[5]) : ''
        );
    }

    if (empty($valid_rows)) {
        show_sweetalert_error('File Kosong / Tidak Valid!', 'Tidak ada baris data rubrik yang valid (minimal kolom "Aspek yang Dinilai" wajib terisi).', 'index.php?view=master_rubrik_kokurikuler');
    }

    $q_maxu = mysql_query("SELECT MAX(urutan) AS maxu FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0");
    $max_urutan = 0;
    if ($q_maxu && ($rmu = mysql_fetch_assoc($q_maxu))) {
        $max_urutan = intval($rmu['maxu']);
    }

    $now_dt = date('Y-m-d H:i:s');
    $count_ok = 0;
    foreach ($valid_rows as $vr) {
        $max_urutan++;
        mysql_query("INSERT INTO rb_kokurikuler_rubrik
            (id_kokurikuler, dimensi_profil_lulusan, aspek_yang_dinilai, sangat_baik, baik, cukup, kurang, urutan, created_at, updated_at)
            VALUES (
                0,
                '" . mysql_real_escape_string($vr['dim']) . "',
                '" . mysql_real_escape_string($vr['asp']) . "',
                '" . mysql_real_escape_string($vr['sb']) . "',
                '" . mysql_real_escape_string($vr['b']) . "',
                '" . mysql_real_escape_string($vr['c']) . "',
                '" . mysql_real_escape_string($vr['k']) . "',
                '$max_urutan',
                '$now_dt',
                '$now_dt'
            )");
        $count_ok++;
    }

    show_sweetalert_success('Import Berhasil!', $count_ok . ' baris Master Rubrik Penilaian berhasil diimpor.', 'index.php?view=master_rubrik_kokurikuler');
}

$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
?>

<link rel="stylesheet" href="application/koku_responsive.css" />
<style>
.rubrik-hero {
    background: linear-gradient(135deg, #134e5e 0%, #71b280 100%);
    color: #fff;
    border-radius: 10px;
    padding: 20px 24px;
    margin-bottom: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.rubrik-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 21px;
    line-height: 1.3;
}
.rubrik-hero p {
    margin: 0;
    opacity: 0.92;
    font-size: 13px;
}
.rubrik-hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.rubrik-import-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}
.rubrik-import-row .rubrik-file-input {
    flex: 1 1 240px;
    min-width: 0;
    max-width: 340px;
    height: auto;
}
.rubrik-import-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}
.rubrik-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.rubrik-card-header .box-title {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.rubrik-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
#tabel-rubrik-koku {
    min-width: 1080px;
    margin-bottom: 0;
}
#tabel-rubrik-koku th.col-dim,
#tabel-rubrik-koku td.col-dim { min-width: 155px; }
#tabel-rubrik-koku th.col-asp,
#tabel-rubrik-koku td.col-asp { min-width: 185px; }
#tabel-rubrik-koku th.col-pred,
#tabel-rubrik-koku td.col-pred { min-width: 175px; }
#tabel-rubrik-koku textarea.form-control {
    resize: vertical;
    min-height: 70px;
}
.rubrik-acuan-table {
    min-width: 820px;
    margin-bottom: 0;
}
.rubrik-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
@media (max-width: 767px) {
    .rubrik-hero {
        padding: 16px;
        flex-direction: column;
        align-items: stretch;
    }
    .rubrik-hero h3 {
        font-size: 18px;
    }
    .rubrik-hero-actions,
    .rubrik-import-actions {
        width: 100%;
    }
    .rubrik-hero-actions .btn,
    .rubrik-import-actions .btn {
        flex: 1 1 auto;
        text-align: center;
    }
    .rubrik-import-row .rubrik-file-input {
        max-width: 100%;
        width: 100%;
    }
    .rubrik-footer .btn {
        flex: 1 1 auto;
        text-align: center;
    }
}
</style>

<div class="col-xs-12">
<?php if ($selected_id > 0) {
    $q_kr = mysql_query("SELECT k.*, kl.nama_kelas, g.nama_guru
        FROM rb_kokurikuler k
        LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
        LEFT JOIN rb_guru g ON k.nip_koordinator = g.nip
        WHERE k.id_kokurikuler = '$selected_id' LIMIT 1");
    if (!$q_kr || mysql_num_rows($q_kr) == 0) {
        echo "<div class='alert alert-danger'>Data kokurikuler tidak ditemukan.</div>
              <a href='index.php?view=master_rubrik_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
    } else {
        $kr = mysql_fetch_assoc($q_kr);
        if (!$is_manager && $kr['nip_koordinator'] !== $sess_id) {
            echo "<div class='alert alert-danger'>Anda tidak memiliki akses ke rubrik kegiatan ini.</div>
                  <a href='index.php?view=master_rubrik_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
        } else {
            $aspek_koku = array();
            $q_ak = mysql_query("SELECT nama_aspek FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$selected_id' ORDER BY urutan ASC, id_aspek ASC");
            if ($q_ak) {
                while ($rak = mysql_fetch_assoc($q_ak)) {
                    $aspek_koku[] = $rak['nama_aspek'];
                }
            }

            $master_map = array();
            foreach ($master_rubrik_rows as $mr_row) {
                $mkey = strtolower(trim($mr_row['aspek_yang_dinilai']));
                $master_map[$mkey] = $mr_row;
            }
            $waktu_lbl_r = (!empty($kr['tanggal_mulai']) && !empty($kr['tanggal_selesai']))
                ? format_range_waktu($kr['tanggal_mulai'], $kr['tanggal_selesai'])
                : $kr['waktu_pelaksanaan'];
?>
    <div class="rubrik-hero">
        <div>
            <h3><i class="fa fa-table text-warning"></i> Acuan Rubrik Penilaian Kegiatan</h3>
            <p>
                <strong><?php echo htmlspecialchars($kr['nama_kegiatan']); ?></strong> &bull;
                Kelas <?php echo htmlspecialchars(!empty($kr['nama_kelas']) ? $kr['nama_kelas'] : $kr['kode_kelas']); ?>
                (Tingkat <?php echo htmlspecialchars($kr['tingkat']); ?> / Fase <?php echo htmlspecialchars($kr['fase']); ?>) &bull;
                <?php echo htmlspecialchars($waktu_lbl_r); ?>
            </p>
        </div>
        <div class="rubrik-hero-actions">
            <a href="application/download_template_rubrik.php?id=<?php echo $selected_id; ?>" class="btn btn-warning btn-sm" style="border-radius:6px; font-weight:bold;" data-no-sweet="true">
                <i class="fa fa-file-excel-o"></i> Download Format XLSX
            </a>
            <a href="index.php?view=master_kokurikuler" class="btn btn-default btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-arrow-left"></i> Kembali ke Kokurikuler
            </a>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border rubrik-card-header">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-check-square-o text-primary"></i> Standar Rubrik Penilaian (Diambil dari Master Rubrik)</h3>
            <div class="text-muted" style="font-size:12px;">
                Koordinator: <strong><?php echo htmlspecialchars(!empty($kr['nama_guru']) ? $kr['nama_guru'] : $kr['nip_koordinator']); ?></strong>
            </div>
        </div>
        <div class="box-body">
            <?php if (empty($aspek_koku)) { ?>
                <div class="alert alert-warning">Kegiatan ini belum memiliki aspek penilaian yang dipilih dari Master Rubrik.</div>
            <?php } else { ?>
            <div class="table-responsive rubrik-table-wrap koku-mobile-cards">
                <table class="table table-bordered table-striped rubrik-acuan-table koku-card-table">
                    <thead>
                        <tr style="background:#e8f4fa;">
                            <th width="36" class="text-center">No</th>
                            <th width="160">Dimensi Profil Lulusan</th>
                            <th width="190">Aspek yang Dinilai</th>
                            <th class="text-center" style="background:#dff0d8;">Sangat Baik</th>
                            <th class="text-center" style="background:#d9edf7;">Baik</th>
                            <th class="text-center" style="background:#fcf8e3;">Cukup</th>
                            <th class="text-center" style="background:#f2dede;">Kurang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aspek_koku as $idx => $asp_txt) {
                            $mkey = strtolower(trim($asp_txt));
                            $mr = isset($master_map[$mkey]) ? $master_map[$mkey] : null;
                        ?>
                        <tr>
                            <td class="text-center koku-td-no" data-label="No"><strong><?php echo ($idx + 1); ?></strong></td>
                            <td data-label="Dimensi Profil Lulusan"><strong><?php echo $mr && $mr['dimensi_profil_lulusan'] !== '' ? htmlspecialchars($mr['dimensi_profil_lulusan']) : '-'; ?></strong></td>
                            <td data-label="Aspek yang Dinilai"><?php echo nl2br(htmlspecialchars($asp_txt)); ?></td>
                            <td data-label="Sangat Baik"><?php echo $mr && $mr['sangat_baik'] !== '' ? nl2br(htmlspecialchars($mr['sangat_baik'])) : '<span class="text-muted">-</span>'; ?></td>
                            <td data-label="Baik"><?php echo $mr && $mr['baik'] !== '' ? nl2br(htmlspecialchars($mr['baik'])) : '<span class="text-muted">-</span>'; ?></td>
                            <td data-label="Cukup"><?php echo $mr && $mr['cukup'] !== '' ? nl2br(htmlspecialchars($mr['cukup'])) : '<span class="text-muted">-</span>'; ?></td>
                            <td data-label="Kurang"><?php echo $mr && $mr['kurang'] !== '' ? nl2br(htmlspecialchars($mr['kurang'])) : '<span class="text-muted">-</span>'; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </div>
    </div>
<?php
        }
    }
} elseif ($is_manager) {
    $rows_editor = !empty($master_rubrik_rows) ? $master_rubrik_rows : array(
        array(
            'dimensi_profil_lulusan' => '',
            'aspek_yang_dinilai' => '',
            'sangat_baik' => '',
            'baik' => '',
            'cukup' => '',
            'kurang' => ''
        )
    );
?>
    <div class="rubrik-hero">
        <div>
            <h3><i class="fa fa-table text-warning"></i> Master Rubrik Penilaian Kokurikuler</h3>
            <p>Buat atau impor bank rubrik penilaian sekali saja di sini. Saat membuat Data Master Kokurikuler, aspek penilaian tinggal diklik / dipilih dari daftar ini.</p>
        </div>
        <div class="rubrik-hero-actions">
            <a href="index.php?view=master_kokurikuler" class="btn btn-default btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-puzzle-piece"></i> Data Master Kokurikuler
            </a>
        </div>
    </div>

    <div class="box box-success" style="border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.05);">
        <div class="box-header with-border rubrik-card-header">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-file-excel-o text-success"></i> Import Master Rubrik (XLSX)</h3>
        </div>
        <div class="box-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="rubrik-import-row">
                    <input type="file" name="file_rubrik" class="form-control input-sm rubrik-file-input" accept=".xlsx,.xls,.csv" required>
                    <div class="rubrik-import-actions">
                        <button type="submit" name="import_master_rubrik" class="btn btn-success btn-sm" style="font-weight:bold;">
                            <i class="fa fa-upload"></i> Import ke Master Rubrik
                        </button>
                        <a href="application/download_template_rubrik.php" class="btn btn-warning btn-sm" style="font-weight:bold;" data-no-sweet="true">
                            <i class="fa fa-download"></i> Download Template XLSX
                        </a>
                    </div>
                </div>
                <small class="text-muted" style="display:block; margin-top:8px;">Urutan kolom file Excel (<code>.xlsx</code>): <code>Dimensi Profil Lulusan | Aspek yang Dinilai | Sangat Baik | Baik | Cukup | Kurang</code></small>
            </form>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border rubrik-card-header">
            <h3 class="box-title" style="font-weight:bold;">
                <i class="fa fa-check-square-o text-primary"></i> Daftar Master Rubrik Penilaian
                <span class="label label-primary"><?php echo count($master_rubrik_rows); ?> Item</span>
            </h3>
            <button type="button" id="btn-tambah-rubrik" class="btn btn-success btn-xs" style="font-weight:bold;">
                <i class="fa fa-plus"></i> Tambah Baris Rubrik
            </button>
        </div>
        <form method="POST" action="">
            <div class="box-body">
                <div class="table-responsive rubrik-table-wrap koku-mobile-cards">
                    <table class="table table-bordered table-striped koku-card-table" id="tabel-rubrik-koku">
                        <thead>
                            <tr style="background:#e8f4fa;">
                                <th width="36" class="text-center">No</th>
                                <th class="col-dim">Dimensi Profil Lulusan</th>
                                <th class="col-asp">Aspek yang Dinilai</th>
                                <th class="text-center col-pred" style="background:#dff0d8;">Sangat Baik</th>
                                <th class="text-center col-pred" style="background:#d9edf7;">Baik</th>
                                <th class="text-center col-pred" style="background:#fcf8e3;">Cukup</th>
                                <th class="text-center col-pred" style="background:#f2dede;">Kurang</th>
                                <th width="42" class="text-center">#</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-rubrik-koku">
                            <?php foreach ($rows_editor as $idx => $rr) { ?>
                            <tr class="rubrik-row">
                                <td class="text-center rubrik-num koku-td-no" data-label="No"><strong><?php echo ($idx + 1); ?></strong></td>
                                <td class="col-dim" data-label="Dimensi Profil Lulusan"><input type="text" name="dimensi[]" class="form-control input-sm" value="<?php echo htmlspecialchars($rr['dimensi_profil_lulusan']); ?>" placeholder="Contoh: Penalaran Kritis"></td>
                                <td class="col-asp" data-label="Aspek yang Dinilai"><textarea name="aspek_rubrik[]" class="form-control input-sm" rows="3" placeholder="Contoh: Menganalisis interaksi..."><?php echo htmlspecialchars($rr['aspek_yang_dinilai']); ?></textarea></td>
                                <td class="col-pred" data-label="Sangat Baik"><textarea name="sangat_baik[]" class="form-control input-sm" rows="3" placeholder="Kriteria Sangat Baik..."><?php echo htmlspecialchars($rr['sangat_baik']); ?></textarea></td>
                                <td class="col-pred" data-label="Baik"><textarea name="baik[]" class="form-control input-sm" rows="3" placeholder="Kriteria Baik..."><?php echo htmlspecialchars($rr['baik']); ?></textarea></td>
                                <td class="col-pred" data-label="Cukup"><textarea name="cukup[]" class="form-control input-sm" rows="3" placeholder="Kriteria Cukup..."><?php echo htmlspecialchars($rr['cukup']); ?></textarea></td>
                                <td class="col-pred" data-label="Kurang"><textarea name="kurang[]" class="form-control input-sm" rows="3" placeholder="Kriteria Kurang..."><?php echo htmlspecialchars($rr['kurang']); ?></textarea></td>
                                <td class="text-center" data-label="Aksi"><button type="button" class="btn btn-danger btn-xs btn-hapus-rubrik" title="Hapus baris">&times;</button></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="box-footer rubrik-footer">
                <a href="index.php?view=master_kokurikuler" class="btn btn-default">Ke Data Master Kokurikuler</a>
                <button type="submit" name="simpan_master_rubrik" class="btn btn-primary">
                    <i class="fa fa-save"></i> Simpan Master Rubrik
                </button>
            </div>
        </form>
    </div>

    <script type="text/javascript">
    (function() {
        var tbody = document.getElementById('tbody-rubrik-koku');
        var btnAdd = document.getElementById('btn-tambah-rubrik');
        function refreshRubrikNumbers() {
            if (!tbody) return;
            var rows = tbody.querySelectorAll('.rubrik-row');
            for (var i = 0; i < rows.length; i++) {
                var num = rows[i].querySelector('.rubrik-num');
                if (num) num.innerHTML = '<strong>' + (i + 1) + '</strong>';
            }
        }
        if (btnAdd && tbody) {
            btnAdd.addEventListener('click', function() {
                var tr = document.createElement('tr');
                tr.className = 'rubrik-row';
                tr.innerHTML = '<td class="text-center rubrik-num koku-td-no" data-label="No"></td>' +
                    '<td class="col-dim" data-label="Dimensi Profil Lulusan"><input type="text" name="dimensi[]" class="form-control input-sm" placeholder="Contoh: Komunikasi"></td>' +
                    '<td class="col-asp" data-label="Aspek yang Dinilai"><textarea name="aspek_rubrik[]" class="form-control input-sm" rows="3" placeholder="Aspek yang dinilai..."></textarea></td>' +
                    '<td class="col-pred" data-label="Sangat Baik"><textarea name="sangat_baik[]" class="form-control input-sm" rows="3" placeholder="Kriteria Sangat Baik..."></textarea></td>' +
                    '<td class="col-pred" data-label="Baik"><textarea name="baik[]" class="form-control input-sm" rows="3" placeholder="Kriteria Baik..."></textarea></td>' +
                    '<td class="col-pred" data-label="Cukup"><textarea name="cukup[]" class="form-control input-sm" rows="3" placeholder="Kriteria Cukup..."></textarea></td>' +
                    '<td class="col-pred" data-label="Kurang"><textarea name="kurang[]" class="form-control input-sm" rows="3" placeholder="Kriteria Kurang..."></textarea></td>' +
                    '<td class="text-center" data-label="Aksi"><button type="button" class="btn btn-danger btn-xs btn-hapus-rubrik" title="Hapus baris">&times;</button></td>';
                tbody.appendChild(tr);
                refreshRubrikNumbers();
            });
            tbody.addEventListener('click', function(e) {
                var btn = e.target.closest('.btn-hapus-rubrik');
                if (!btn) return;
                var row = btn.closest('.rubrik-row');
                if (row && row.parentNode) {
                    row.parentNode.removeChild(row);
                    refreshRubrikNumbers();
                }
            });
            refreshRubrikNumbers();
        }
    })();
    </script>

<?php } else {
    $q_koor_list = mysql_query("SELECT k.*, kl.nama_kelas
        FROM rb_kokurikuler k
        LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
        WHERE k.nip_koordinator = '$sess_id_esc'
        ORDER BY k.id_kokurikuler DESC");
?>
    <div class="rubrik-hero">
        <div>
            <h3><i class="fa fa-table text-warning"></i> Acuan Rubrik Penilaian Kokurikuler</h3>
            <p>Pilih kegiatan kokurikuler yang Anda koordinasikan untuk melihat dan mengunduh standar rubrik penilaian dari kurikulum.</p>
        </div>
        <div>
            <a href="index.php?view=master_kokurikuler" class="btn btn-default btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-puzzle-piece"></i> Kegiatan Kokurikuler
            </a>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px;">
        <div class="box-body">
            <div class="table-responsive koku-mobile-cards">
                <table class="table table-bordered table-striped koku-card-table">
                    <thead>
                        <tr style="background:#f1f3f5;">
                            <th width="40" class="text-center">No</th>
                            <th>Nama Kegiatan</th>
                            <th>Kelas</th>
                            <th class="text-center">Tingkat / Fase</th>
                            <th width="160" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if ($q_koor_list) {
                            while ($rk = mysql_fetch_assoc($q_koor_list)) {
                                $idk = intval($rk['id_kokurikuler']);
                                $kls = !empty($rk['nama_kelas']) ? $rk['nama_kelas'] : $rk['kode_kelas'];
                                echo "<tr>
                                    <td class='text-center koku-td-no' data-label='No'>{$no}</td>
                                    <td data-label='Nama Kegiatan'><strong>" . htmlspecialchars($rk['nama_kegiatan']) . "</strong></td>
                                    <td data-label='Kelas'>" . htmlspecialchars($kls) . "</td>
                                    <td class='text-center' data-label='Tingkat / Fase'><span class='label label-primary'>" . htmlspecialchars($rk['tingkat']) . "</span> <span class='label label-info'>Fase " . htmlspecialchars($rk['fase']) . "</span></td>
                                    <td class='text-center' data-label='Aksi'>
                                        <a href='index.php?view=master_rubrik_kokurikuler&id={$idk}' class='btn btn-info btn-xs'><i class='fa fa-eye'></i> Lihat Acuan Rubrik</a>
                                    </td>
                                </tr>";
                                $no++;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php } ?>
</div>
