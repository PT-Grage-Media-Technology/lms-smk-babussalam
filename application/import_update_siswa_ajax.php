<?php
date_default_timezone_set('Asia/Jakarta');
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
session_start();
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
header('Content-Type: application/json; charset=UTF-8');

$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_allowed = in_array($sess_level, array('superuser', 'admin'))
    || (!empty($_SESSION['is_penjamin_mutu']))
    || (!empty($_SESSION['is_kurikulum']))
    || (!empty($_SESSION['is_kesiswaan']));

if (!$is_allowed) {
    echo json_encode(array('ok' => false, 'message' => 'Akses ditolak. Fitur ini hanya untuk Administrator.'));
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';
if (file_exists(__DIR__ . '/../config/library.php')) {
    require_once __DIR__ . '/../config/library.php';
}

$simplexlsx_path = __DIR__ . '/../Classes/SimpleXLSX.php';
if (!file_exists($simplexlsx_path)) {
    echo json_encode(array('ok' => false, 'message' => 'Library SimpleXLSX.php tidak ditemukan.'));
    exit;
}
require_once $simplexlsx_path;

// ================= HELPER FUNCTIONS =================

function ius_json_out($data) {
    echo json_encode($data);
    exit;
}

function ius_norm_str($str) {
    $s = strtolower(trim((string)$str));
    $s = preg_replace('/\s+/', ' ', $s);
    return $s;
}

function ius_norm_name($str) {
    $s = strtolower(trim((string)$str));
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

function ius_norm_class_tokens($str) {
    $s = strtoupper(trim((string)$str));
    $s = preg_replace('/^KELAS\s*[:\-]?\s*/i', '', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    // Normalisasi alias jurusan umum SMK
    $aliases = array(
        '/\bTO\b/'     => 'TSM',
        '/\bTBSM\b/'   => 'TSM',
        '/\bAKL\b/'    => 'AKUNTANSI',
        '/\bAK\b/'     => 'AKUNTANSI',
        '/\bPHT\b/'    => 'PERHOTELAN',
        '/\bPH\b/'     => 'PERHOTELAN',
        '/\bBUSANA\b/' => 'DESAIN DAN PRODUKSI BUSANA',
        '/\bDPB\b/'    => 'DESAIN DAN PRODUKSI BUSANA',
        '/\bTBS\b/'    => 'DESAIN DAN PRODUKSI BUSANA',
        '/\bTJKT\b/'   => 'TKJ',
    );
    foreach ($aliases as $pat => $rep) {
        $s = preg_replace($pat, $rep, $s);
    }
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

function ius_get_lms_classes() {
    $list = array();
    $q = mysql_query("SELECT kode_kelas, nama_kelas, kode_jurusan FROM rb_kelas ORDER BY nama_kelas ASC");
    if ($q) {
        while ($r = mysql_fetch_assoc($q)) {
            $list[] = array(
                'kode_kelas'   => $r['kode_kelas'],
                'nama_kelas'   => $r['nama_kelas'],
                'kode_jurusan' => $r['kode_jurusan'],
                'norm'         => ius_norm_class_tokens($r['nama_kelas'])
            );
        }
    }
    return $list;
}

function ius_match_class($sheetName, $rowClassText, $lmsClasses) {
    $candidates = array();
    if (trim($rowClassText) !== '') {
        $candidates[] = ius_norm_class_tokens($rowClassText);
    }
    if (trim($sheetName) !== '') {
        $candidates[] = ius_norm_class_tokens($sheetName);
    }
    foreach ($candidates as $cand) {
        if ($cand === '') continue;
        // 1. Exact normalized match
        foreach ($lmsClasses as $c) {
            if ($c['norm'] === $cand || strtoupper(trim($c['kode_kelas'])) === $cand) {
                return $c['kode_kelas'];
            }
        }
        // 2. Partial contains match
        foreach ($lmsClasses as $c) {
            if (strpos($c['norm'], $cand) !== false || strpos($cand, $c['norm']) !== false) {
                return $c['kode_kelas'];
            }
        }
    }
    return '';
}

function ius_get_lms_fields() {
    return array(
        'nipd'              => 'NIPD',
        'nisn'              => 'NISN',
        'nama'              => 'Nama Siswa',
        'id_jenis_kelamin'  => 'Jenis Kelamin (L/P)',
        'tempat_lahir'      => 'Tempat Lahir',
        'tanggal_lahir'     => 'Tanggal Lahir',
        'nik'               => 'NIK Siswa',
        'id_agama'          => 'Agama',
        'alamat'            => 'Alamat',
        'rt'                => 'RT',
        'rw'                => 'RW',
        'dusun'             => 'Dusun',
        'kelurahan'         => 'Kelurahan',
        'kecamatan'         => 'Kecamatan',
        'kode_pos'          => 'Kode Pos',
        'jenis_tinggal'     => 'Jenis Tinggal',
        'alat_transportasi' => 'Alat Transportasi',
        'telepon'           => 'No. Telepon',
        'hp'                => 'No. HP',
        'email'             => 'Email',
        'skhun'             => 'SKHUN',
        'nama_ayah'         => 'Nama Ayah',
        'tahun_lahir_ayah'  => 'Tahun Lahir Ayah',
        'pendidikan_ayah'   => 'Pendidikan Ayah',
        'pekerjaan_ayah'    => 'Pekerjaan Ayah',
        'penghasilan_ayah'  => 'Penghasilan Ayah',
        'nama_ibu'          => 'Nama Ibu',
        'tahun_lahir_ibu'   => 'Tahun Lahir Ibu',
        'pendidikan_ibu'    => 'Pendidikan Ibu',
        'pekerjaan_ibu'     => 'Pekerjaan Ibu',
        'penghasilan_ibu'   => 'Penghasilan Ibu',
        'nama_wali'         => 'Nama Wali',
        'tahun_lahir_wali'  => 'Tahun Lahir Wali',
        'pendidikan_wali'   => 'Pendidikan Wali',
        'pekerjaan_wali'    => 'Pekerjaan Wali',
        'penghasilan_wali'  => 'Penghasilan Wali',
        'angkatan'          => 'Angkatan',
        'status_siswa'      => 'Status Siswa'
    );
}

function ius_guess_db_field($headerLabel) {
    $h = ius_norm_str($headerLabel);
    $h = preg_replace('/[^a-z0-9\s\-\/]/', '', $h);
    $h = preg_replace('/\s+/', ' ', $h);

    // Data Ayah
    if (strpos($h, 'ayah') !== false) {
        if (strpos($h, 'nik') !== false) return '';
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_ayah';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_ayah';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_ayah';
        if (strpos($h, 'penghasilan') !== false || strpos($h, 'gaji') !== false) return 'penghasilan_ayah';
        if (strpos($h, 'nama') !== false) return 'nama_ayah';
        return '';
    }
    // Data Ibu
    if (strpos($h, 'ibu') !== false) {
        if (strpos($h, 'nik') !== false) return '';
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_ibu';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_ibu';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_ibu';
        if (strpos($h, 'penghasilan') !== false || strpos($h, 'gaji') !== false) return 'penghasilan_ibu';
        if (strpos($h, 'nama') !== false) return 'nama_ibu';
        return '';
    }
    // Data Wali
    if (strpos($h, 'wali') !== false) {
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_wali';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_wali';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_wali';
        if (strpos($h, 'penghasilan') !== false) return 'penghasilan_wali';
        if (strpos($h, 'nama') !== false) return 'nama_wali';
        return '';
    }

    $map = array(
        'nipd'               => 'nipd',
        'nis'                => 'nipd',
        'no induk'           => 'nipd',
        'nisn'               => 'nisn',
        'nama'               => 'nama',
        'nama siswa'         => 'nama',
        'nama lengkap'       => 'nama',
        'nama peserta didik' => 'nama',
        'jk'                 => 'id_jenis_kelamin',
        'l/p'                => 'id_jenis_kelamin',
        'jenis kelamin'      => 'id_jenis_kelamin',
        'tempat lahir'       => 'tempat_lahir',
        'tanggal lahir'      => 'tanggal_lahir',
        'tgl lahir'          => 'tanggal_lahir',
        'nik'                => 'nik',
        'agama'              => 'id_agama',
        'alamat'             => 'alamat',
        'alamat siswa'       => 'alamat',
        'rt'                 => 'rt',
        'rw'                 => 'rw',
        'dusun'              => 'dusun',
        'kelurahan'          => 'kelurahan',
        'desa'               => 'kelurahan',
        'kecamatan'          => 'kecamatan',
        'kode pos'           => 'kode_pos',
        'kodepos'            => 'kode_pos',
        'jenis tinggal'      => 'jenis_tinggal',
        'alat transportasi'  => 'alat_transportasi',
        'transportasi'       => 'alat_transportasi',
        'telepon'            => 'telepon',
        'no telpon'          => 'telepon',
        'hp'                 => 'hp',
        'no hp'              => 'hp',
        'no handphone'       => 'hp',
        'no handpone'        => 'hp',
        'email'              => 'email',
        'alamat email'       => 'email',
        'skhun'              => 'skhun',
        'angkatan'           => 'angkatan',
        'status siswa'       => 'status_siswa'
    );

    if (isset($map[$h])) return $map[$h];
    return '';
}

function ius_parse_sheet_structure($rows) {
    $maxScan = min(12, count($rows));
    $detectedClassText = '';
    $headerRowIdx = -1;

    for ($i = 0; $i < $maxScan; $i++) {
        $row = $rows[$i];
        $rowJoined = '';
        $hasNama = false;
        $hasKey = false;
        foreach ($row as $cell) {
            $c = trim((string)$cell);
            if ($c === '') continue;
            $rowJoined .= ' ' . $c;
            $cl = strtolower($c);
            if ($cl === 'nama' || $cl === 'nama siswa' || $cl === 'nama lengkap') $hasNama = true;
            if ($cl === 'nisn' || $cl === 'nipd' || $cl === 'nis') $hasKey = true;
        }
        if ($detectedClassText === '' && preg_match('/KELAS\s*[:\-]\s*(.+)/i', $rowJoined, $m)) {
            $detectedClassText = trim($m[1]);
        }
        if ($headerRowIdx === -1 && $hasNama && $hasKey) {
            $headerRowIdx = $i;
        }
    }

    if ($headerRowIdx === -1) {
        return array(
            'valid'       => false,
            'class_text'  => $detectedClassText,
            'header_row'  => -1,
            'data_start'  => -1,
            'headers'     => array(),
            'data_rows'   => array(),
            'row_count'   => 0
        );
    }

    // Cek apakah baris setelah headerRowIdx adalah sub-header (merged 2 baris seperti Data Ayah / Data Ibu)
    $row1 = $rows[$headerRowIdx];
    $row2 = isset($rows[$headerRowIdx + 1]) ? $rows[$headerRowIdx + 1] : array();
    $isTwoRowHeader = false;
    $subHeaderHits = 0;
    foreach ($row2 as $idx => $cell2) {
        $c2 = strtolower(trim((string)$cell2));
        if (in_array($c2, array('nama', 'tahun lahir', 'sekolah', 'pendidikan', 'pekerjaan', 'penghasilan', 'nik'))) {
            $subHeaderHits++;
        }
    }
    if ($subHeaderHits >= 2) {
        $isTwoRowHeader = true;
    }

    $colCount = max(count($row1), $isTwoRowHeader ? count($row2) : 0);
    $headers = array();
    $activeGroup = '';

    for ($c = 0; $c < $colCount; $c++) {
        $h1 = isset($row1[$c]) ? trim((string)$row1[$c]) : '';
        $h2 = ($isTwoRowHeader && isset($row2[$c])) ? trim((string)$row2[$c]) : '';

        if ($isTwoRowHeader) {
            if ($h1 !== '' && $h2 !== '') {
                $activeGroup = $h1;
                $label = $h1 . ' - ' . $h2;
            } elseif ($h1 === '' && $h2 !== '') {
                $label = ($activeGroup !== '') ? ($activeGroup . ' - ' . $h2) : $h2;
            } elseif ($h1 !== '' && $h2 === '') {
                $activeGroup = '';
                $label = $h1;
            } else {
                $label = '';
            }
        } else {
            $label = $h1;
        }

        if ($label !== '') {
            $headers[] = array(
                'col_index' => $c,
                'label'     => $label,
                'db_field'  => ius_guess_db_field($label)
            );
        }
    }

    $dataStart = $isTwoRowHeader ? ($headerRowIdx + 2) : ($headerRowIdx + 1);

    // Cari index kolom nama, nisn, nipd untuk validasi baris data
    $colNama = -1; $colNisn = -1; $colNipd = -1;
    foreach ($headers as $h) {
        if ($h['db_field'] === 'nama' && $colNama === -1) $colNama = $h['col_index'];
        if ($h['db_field'] === 'nisn' && $colNisn === -1) $colNisn = $h['col_index'];
        if ($h['db_field'] === 'nipd' && $colNipd === -1) $colNipd = $h['col_index'];
    }

    $dataRows = array();
    for ($r = $dataStart; $r < count($rows); $r++) {
        $row = $rows[$r];
        $namaVal = ($colNama >= 0 && isset($row[$colNama])) ? trim((string)$row[$colNama]) : '';
        $nisnVal = ($colNisn >= 0 && isset($row[$colNisn])) ? trim((string)$row[$colNisn]) : '';
        $nipdVal = ($colNipd >= 0 && isset($row[$colNipd])) ? trim((string)$row[$colNipd]) : '';

        // Skip baris kosong dan baris footer rekap ("Jumlah siswa laki-laki", "Jumlah total", dll)
        if ($namaVal === '' && $nisnVal === '' && $nipdVal === '') continue;
        if (preg_match('/^jumlah\s+(siswa|total|laki|perempuan|prempuan)/i', $namaVal)) continue;
        if ($nisnVal === '' && $nipdVal === '' && strpos($namaVal, ':') !== false) continue;

        $dataRows[] = array(
            'excel_row' => $r + 1,
            'cells'     => $row
        );
    }

    return array(
        'valid'       => true,
        'class_text'  => $detectedClassText,
        'header_row'  => $headerRowIdx + 1,
        'data_start'  => $dataStart + 1,
        'headers'     => $headers,
        'data_rows'   => $dataRows,
        'row_count'   => count($dataRows)
    );
}

function ius_load_lookups() {
    $jk = array();
    $jk_rev = array();
    $q1 = mysql_query("SELECT id_jenis_kelamin, jenis_kelamin FROM rb_jenis_kelamin");
    if ($q1) {
        while ($r = mysql_fetch_assoc($q1)) {
            $id = (string)$r['id_jenis_kelamin'];
            $nm = trim($r['jenis_kelamin']);
            $jk[strtolower($nm)] = $id;
            $jk_rev[$id] = $nm;
            if (stripos($nm, 'laki') !== false) $jk['l'] = $id;
            if (stripos($nm, 'perempuan') !== false) $jk['p'] = $id;
        }
    }

    $agama = array();
    $agama_rev = array();
    $q2 = mysql_query("SELECT id_agama, nama_agama FROM rb_agama");
    if ($q2) {
        while ($r = mysql_fetch_assoc($q2)) {
            $id = (string)$r['id_agama'];
            $nm = trim($r['nama_agama']);
            $agama[strtolower($nm)] = $id;
            $agama_rev[$id] = $nm;
        }
    }

    return array(
        'jk'        => $jk,
        'jk_rev'    => $jk_rev,
        'agama'     => $agama,
        'agama_rev' => $agama_rev
    );
}

function ius_convert_field_value($field, $rawVal, $lookups) {
    $val = trim((string)$rawVal);
    if ($val === '') return '';

    if ($field === 'nisn' || $field === 'nik') {
        $val = preg_replace('/[^0-9]/', '', $val);
        return $val;
    }
    if ($field === 'nipd') {
        $val = preg_replace('/\s+/', '', $val);
        return $val;
    }
    if ($field === 'id_jenis_kelamin') {
        $k = strtolower($val);
        if (isset($lookups['jk'][$k])) return $lookups['jk'][$k];
        if ($k === '1' || $k === '2') return $k;
        return $val;
    }
    if ($field === 'id_agama') {
        $k = strtolower($val);
        if (isset($lookups['agama'][$k])) return $lookups['agama'][$k];
        if (isset($lookups['agama_rev'][$k])) return $k;
        return $val;
    }
    if ($field === 'tanggal_lahir') {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $val, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
            return $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        return $val;
    }
    // Perbaiki mojibake karakter dash umum dari Excel ("â€“" -> "-")
    $val = str_replace(array("â€“", "â€”"), "-", $val);
    return $val;
}

function ius_display_value($field, $val, $lookups) {
    $v = trim((string)$val);
    if ($v === '') return '(kosong)';
    if ($field === 'id_jenis_kelamin' && isset($lookups['jk_rev'][$v])) {
        return $lookups['jk_rev'][$v];
    }
    if ($field === 'id_agama' && isset($lookups['agama_rev'][$v])) {
        return $lookups['agama_rev'][$v];
    }
    return $v;
}

function ius_name_similarity($a, $b) {
    $na = ius_norm_name($a);
    $nb = ius_norm_name($b);
    if ($na === '' || $nb === '') return 0;
    if ($na === $nb) return 100;
    $pct = 0;
    similar_text($na, $nb, $pct);
    return round($pct, 1);
}

// ================= ACTION DISPATCHER =================

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// ---------------- ACTION 1: PARSE UPLOADED EXCEL ----------------
if ($action === 'parse') {
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        ius_json_out(array('ok' => false, 'message' => 'File Excel gagal diupload atau belum dipilih.'));
    }

    $origName = basename($_FILES['excel_file']['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') {
        ius_json_out(array('ok' => false, 'message' => 'Format file harus .xlsx (Excel Modern).'));
    }

    $tmpDir = sys_get_temp_dir();
    $token = md5(uniqid('ius_', true) . mt_rand());
    $savedPath = $tmpDir . DIRECTORY_SEPARATOR . 'lms_import_siswa_' . $token . '.xlsx';

    if (!move_uploaded_file($_FILES['excel_file']['tmp_name'], $savedPath)) {
        ius_json_out(array('ok' => false, 'message' => 'Gagal menyimpan file sementara di server.'));
    }

    // Hapus file temp sebelumnya milik session ini jika ada
    if (!empty($_SESSION['ius_file_path']) && file_exists($_SESSION['ius_file_path'])) {
        @unlink($_SESSION['ius_file_path']);
    }
    $_SESSION['ius_token'] = $token;
    $_SESSION['ius_file_path'] = $savedPath;
    $_SESSION['ius_file_name'] = $origName;

    $xlsx = \Shuchkin\SimpleXLSX::parse($savedPath);
    if (!$xlsx) {
        ius_json_out(array('ok' => false, 'message' => 'Gagal membaca file Excel: ' . \Shuchkin\SimpleXLSX::parseError()));
    }

    $lmsClasses = ius_get_lms_classes();
    $sheetNames = $xlsx->sheetNames();
    $sheetsOut = array();
    $unifiedColumns = array();

    foreach ($sheetNames as $idx => $sName) {
        $rows = $xlsx->rows($idx);
        $parsed = ius_parse_sheet_structure($rows);
        $matchedKode = $parsed['valid'] ? ius_match_class($sName, $parsed['class_text'], $lmsClasses) : '';

        $isKeluar = (stripos($sName, 'keluar') !== false || stripos($sName, 'lulus') !== false || stripos($sName, 'pindah') !== false);
        $defaultChecked = ($parsed['valid'] && !$isKeluar && $matchedKode !== '' && $parsed['row_count'] > 0);

        $sheetsOut[] = array(
            'sheet_index'  => $idx,
            'sheet_name'   => $sName,
            'class_text'   => $parsed['class_text'],
            'valid'        => $parsed['valid'],
            'row_count'    => $parsed['row_count'],
            'matched_kode' => $matchedKode,
            'checked'      => $defaultChecked,
            'note'         => !$parsed['valid'] ? 'Tidak ditemukan header tabel (NAMA & NISN/NIPD)' : ($isKeluar ? 'Sheet non-kelas (otomatis tidak dicentang)' : '')
        );

        if (empty($unifiedColumns) && $parsed['valid'] && !empty($parsed['headers'])) {
            $unifiedColumns = $parsed['headers'];
        }
    }

    $lmsClassesClean = array();
    foreach ($lmsClasses as $c) {
        $lmsClassesClean[] = array(
            'kode_kelas' => $c['kode_kelas'],
            'nama_kelas' => $c['nama_kelas']
        );
    }

    ius_json_out(array(
        'ok'          => true,
        'token'       => $token,
        'filename'    => $origName,
        'sheets'      => $sheetsOut,
        'columns'     => $unifiedColumns,
        'lms_classes' => $lmsClassesClean,
        'lms_fields'  => ius_get_lms_fields()
    ));
}

// ---------------- SHARED COMPUTE FOR PREVIEW & APPLY ----------------
if ($action === 'preview' || $action === 'apply') {
    $token = isset($_POST['token']) ? trim((string)$_POST['token']) : '';
    if ($token === '' || !isset($_SESSION['ius_token']) || $_SESSION['ius_token'] !== $token || empty($_SESSION['ius_file_path']) || !file_exists($_SESSION['ius_file_path'])) {
        ius_json_out(array('ok' => false, 'message' => 'Sesi file Excel sudah kedaluwarsa. Silakan upload ulang file Excel.'));
    }

    $selectedSheets = isset($_POST['selected_sheets']) ? json_decode($_POST['selected_sheets'], true) : array();
    $updateColumns  = isset($_POST['update_columns']) ? json_decode($_POST['update_columns'], true) : array();
    $matchKeyRaw    = isset($_POST['match_key']) ? trim((string)$_POST['match_key']) : 'nisn';
    $matchKey       = in_array($matchKeyRaw, array('nisn', 'nipd', 'nama')) ? $matchKeyRaw : 'nisn';
    $scope          = (isset($_POST['scope']) && $_POST['scope'] === 'all') ? 'all' : 'class';
    $ignoreEmpty    = (!isset($_POST['ignore_empty']) || $_POST['ignore_empty'] == '1');
    $selectedIdsMap = null;

    if ($action === 'apply' && isset($_POST['selected_ids']) && $_POST['selected_ids'] !== '') {
        $arrIds = json_decode($_POST['selected_ids'], true);
        if (is_array($arrIds)) {
            $selectedIdsMap = array();
            foreach ($arrIds as $sid) {
                $selectedIdsMap[(int)$sid] = true;
            }
        }
    }

    if (!is_array($selectedSheets) || count($selectedSheets) === 0) {
        ius_json_out(array('ok' => false, 'message' => 'Pilih minimal 1 sheet kelas yang akan diproses.'));
    }
    if (!is_array($updateColumns) || count($updateColumns) === 0) {
        ius_json_out(array('ok' => false, 'message' => 'Pilih minimal 1 kolom yang akan di-update.'));
    }

    $allowedFields = ius_get_lms_fields();
    $validUpdateCols = array();
    foreach ($updateColumns as $uc) {
        $f = isset($uc['db_field']) ? trim((string)$uc['db_field']) : '';
        $lbl = isset($uc['label']) ? trim((string)$uc['label']) : '';
        if ($f !== '' && isset($allowedFields[$f])) {
            $validUpdateCols[] = array(
                'db_field' => $f,
                'label'    => $allowedFields[$f],
                'excel_label' => $lbl
            );
        }
    }
    if (empty($validUpdateCols)) {
        ius_json_out(array('ok' => false, 'message' => 'Kolom target database tidak valid.'));
    }

    $xlsx = \Shuchkin\SimpleXLSX::parse($_SESSION['ius_file_path']);
    if (!$xlsx) {
        ius_json_out(array('ok' => false, 'message' => 'Gagal membaca ulang file Excel.'));
    }

    $lookups = ius_load_lookups();
    $sheetNames = $xlsx->sheetNames();

    // Load nama kelas map
    $classMap = array();
    $qKls = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas");
    if ($qKls) {
        while ($r = mysql_fetch_assoc($qKls)) {
            $classMap[$r['kode_kelas']] = $r['nama_kelas'];
        }
    }

    // Load semua siswa LMS ke memory (cepat, 1 query saja)
    $allStudentsById = array();
    $allByNisn = array();
    $allByNipd = array();
    $allByNama = array();
    $byClassStudents = array();

    $qAll = mysql_query("SELECT * FROM rb_siswa");
    if ($qAll) {
        while ($r = mysql_fetch_assoc($qAll)) {
            $sid = (int)$r['id_siswa'];
            $allStudentsById[$sid] = $r;
            $nKey = trim((string)$r['nisn']);
            $pKey = trim((string)$r['nipd']);
            $nmKey = ius_norm_name($r['nama']);
            $kls  = trim((string)$r['kode_kelas']);

            if ($nKey !== '') {
                if (!isset($allByNisn[$nKey])) $allByNisn[$nKey] = array();
                $allByNisn[$nKey][] = $sid;
            }
            if ($pKey !== '') {
                if (!isset($allByNipd[$pKey])) $allByNipd[$pKey] = array();
                $allByNipd[$pKey][] = $sid;
            }
            if ($nmKey !== '') {
                if (!isset($allByNama[$nmKey])) $allByNama[$nmKey] = array();
                $allByNama[$nmKey][] = $sid;
            }
            if (!isset($byClassStudents[$kls])) $byClassStudents[$kls] = array();
            $byClassStudents[$kls][$sid] = $r;
        }
    }

    $changes = array();
    $unmatchedExcel = array();
    $unmatchedLms = array();
    $warnings = array();
    $sameCount = 0;
    $totalExcelRows = 0;
    $nisnSeenInExcel = array();

    foreach ($selectedSheets as $sCfg) {
        $sIdx = isset($sCfg['sheet_index']) ? (int)$sCfg['sheet_index'] : -1;
        $kodeKelas = isset($sCfg['kode_kelas']) ? trim((string)$sCfg['kode_kelas']) : '';
        if ($sIdx < 0 || !isset($sheetNames[$sIdx])) continue;

        $sName = $sheetNames[$sIdx];
        $namaKelas = isset($classMap[$kodeKelas]) ? $classMap[$kodeKelas] : ($kodeKelas !== '' ? $kodeKelas : '(Tanpa Filter Kelas)');

        if ($scope === 'class' && $kodeKelas === '') {
            $warnings[] = "Sheet '$sName' dilewati karena belum dipetakan ke kelas LMS.";
            continue;
        }

        $rows = $xlsx->rows($sIdx);
        $parsed = ius_parse_sheet_structure($rows);
        if (!$parsed['valid']) {
            $warnings[] = "Sheet '$sName' tidak memiliki header tabel yang valid.";
            continue;
        }

        // Bangun peta db_field => col_index untuk sheet ini (supaya aman meski urutan kolom antar sheet beda!)
        $sheetFieldCol = array();
        $sheetLabelCol = array();
        foreach ($parsed['headers'] as $h) {
            if ($h['db_field'] !== '' && !isset($sheetFieldCol[$h['db_field']])) {
                $sheetFieldCol[$h['db_field']] = $h['col_index'];
            }
            $sheetLabelCol[ius_norm_str($h['label'])] = $h['col_index'];
        }

        // Index siswa LMS pada kelas ini
        $classStudents = ($kodeKelas !== '' && isset($byClassStudents[$kodeKelas])) ? $byClassStudents[$kodeKelas] : array();
        $classByNisn = array();
        $classByNipd = array();
        $classByNama = array();
        foreach ($classStudents as $sid => $st) {
            $kn = trim((string)$st['nisn']);
            $kp = trim((string)$st['nipd']);
            $knm = ius_norm_name($st['nama']);
            if ($kn !== '') {
                if (!isset($classByNisn[$kn])) $classByNisn[$kn] = array();
                $classByNisn[$kn][] = $sid;
            }
            if ($kp !== '') {
                if (!isset($classByNipd[$kp])) $classByNipd[$kp] = array();
                $classByNipd[$kp][] = $sid;
            }
            if ($knm !== '') {
                if (!isset($classByNama[$knm])) $classByNama[$knm] = array();
                $classByNama[$knm][] = $sid;
            }
        }

        $matchedLmsIdsInSheet = array();
        $sheetUnmatchedExcelIdx = array();

        foreach ($parsed['data_rows'] as $dRow) {
            $totalExcelRows++;
            $cells = $dRow['cells'];
            $excelRowNum = $dRow['excel_row'];

            $exNama = isset($sheetFieldCol['nama']) && isset($cells[$sheetFieldCol['nama']]) ? trim((string)$cells[$sheetFieldCol['nama']]) : '';
            $exNisn = isset($sheetFieldCol['nisn']) && isset($cells[$sheetFieldCol['nisn']]) ? ius_convert_field_value('nisn', $cells[$sheetFieldCol['nisn']], $lookups) : '';
            $exNipd = isset($sheetFieldCol['nipd']) && isset($cells[$sheetFieldCol['nipd']]) ? ius_convert_field_value('nipd', $cells[$sheetFieldCol['nipd']], $lookups) : '';
            $exTgl  = isset($sheetFieldCol['tanggal_lahir']) && isset($cells[$sheetFieldCol['tanggal_lahir']]) ? ius_convert_field_value('tanggal_lahir', $cells[$sheetFieldCol['tanggal_lahir']], $lookups) : '';

            if ($matchKey === 'nipd') {
                $keyVal = $exNipd;
            } elseif ($matchKey === 'nama') {
                $keyVal = ius_norm_name($exNama);
            } else {
                $keyVal = $exNisn;
            }

            if ($exNisn !== '') {
                if (isset($nisnSeenInExcel[$exNisn])) {
                    $warnings[] = "NISN duplikat di file Excel: $exNisn ($exNama di sheet '$sName' baris $excelRowNum, sebelumnya di {$nisnSeenInExcel[$exNisn]}).";
                } else {
                    $nisnSeenInExcel[$exNisn] = "sheet '$sName' baris $excelRowNum";
                }
            }

            if ($keyVal === '') {
                $idxU = count($unmatchedExcel);
                $unmatchedExcel[] = array(
                    'sheet_name'    => $sName,
                    'nama_kelas'    => $namaKelas,
                    'kode_kelas'    => $kodeKelas,
                    'excel_row'     => $excelRowNum,
                    'nama'          => $exNama,
                    'nisn'          => $exNisn,
                    'nipd'          => $exNipd,
                    'reason'        => strtoupper($matchKey) . ' kosong di Excel',
                    'mismatch_type' => 'empty_key',
                    'candidate'     => null
                );
                $sheetUnmatchedExcelIdx[] = $idxU;
                continue;
            }

            // Cari siswa di LMS
            $foundIds = array();
            if ($scope === 'class') {
                if ($matchKey === 'nisn' && isset($classByNisn[$keyVal])) $foundIds = $classByNisn[$keyVal];
                if ($matchKey === 'nipd' && isset($classByNipd[$keyVal])) $foundIds = $classByNipd[$keyVal];
                if ($matchKey === 'nama' && isset($classByNama[$keyVal])) $foundIds = $classByNama[$keyVal];
            } else {
                if ($matchKey === 'nisn' && isset($allByNisn[$keyVal])) $foundIds = $allByNisn[$keyVal];
                if ($matchKey === 'nipd' && isset($allByNipd[$keyVal])) $foundIds = $allByNipd[$keyVal];
                if ($matchKey === 'nama' && isset($allByNama[$keyVal])) $foundIds = $allByNama[$keyVal];
            }

            // Jika match by nama menghasilkan >1 siswa (nama kembar), coba bedakan dengan tanggal lahir
            if ($matchKey === 'nama' && count($foundIds) > 1 && $exTgl !== '') {
                $narrowed = array();
                foreach ($foundIds as $candSid) {
                    $candTgl = trim((string)$allStudentsById[$candSid]['tanggal_lahir']);
                    if ($candTgl === $exTgl) $narrowed[] = $candSid;
                }
                if (count($narrowed) === 1) {
                    $foundIds = $narrowed;
                }
            }

            if (count($foundIds) === 0) {
                // Tidak ketemu! Cek apakah sebenarnya ada di kelas lain di LMS
                $otherClassInfo = null;
                if ($matchKey === 'nisn') {
                    $globalIds = isset($allByNisn[$keyVal]) ? $allByNisn[$keyVal] : array();
                } elseif ($matchKey === 'nipd') {
                    $globalIds = isset($allByNipd[$keyVal]) ? $allByNipd[$keyVal] : array();
                } else {
                    $globalIds = isset($allByNama[$keyVal]) ? $allByNama[$keyVal] : array();
                }

                if ($scope === 'class' && count($globalIds) > 0) {
                    $gSt = $allStudentsById[$globalIds[0]];
                    $gKlsName = isset($classMap[$gSt['kode_kelas']]) ? $classMap[$gSt['kode_kelas']] : $gSt['kode_kelas'];
                    $otherClassInfo = array(
                        'id_siswa'   => (int)$gSt['id_siswa'],
                        'nama'       => $gSt['nama'],
                        'nisn'       => $gSt['nisn'],
                        'nipd'       => $gSt['nipd'],
                        'nama_kelas' => $gKlsName,
                        'type'       => 'different_class'
                    );
                }

                $idxU = count($unmatchedExcel);
                $unmatchedExcel[] = array(
                    'sheet_index'   => $sIdx,
                    'sheet_name'    => $sName,
                    'nama_kelas'    => $namaKelas,
                    'kode_kelas'    => $kodeKelas,
                    'excel_row'     => $excelRowNum,
                    'nama'          => $exNama,
                    'nisn'          => $exNisn,
                    'nipd'          => $exNipd,
                    'reason'        => $otherClassInfo
                        ? (strtoupper($matchKey) . " tidak ada di $namaKelas, tetapi ditemukan di kelas {$otherClassInfo['nama_kelas']} ({$otherClassInfo['nama']})")
                        : (strtoupper($matchKey) . " tidak ditemukan di LMS" . ($scope === 'class' ? " (kelas $namaKelas)" : "")),
                    'mismatch_type' => $otherClassInfo ? 'different_class' : 'excel_only',
                    'candidate'     => $otherClassInfo,
                    'comparisons'   => array(),
                    'diffs'         => array(),
                    '_cells'        => $cells
                );
                $sheetUnmatchedExcelIdx[] = $idxU;
                continue;
            }

            if (count($foundIds) > 1) {
                $warnings[] = "Data LMS duplikat untuk " . strtoupper($matchKey) . " '$keyVal' (" . count($foundIds) . " siswa di LMS) — baris $excelRowNum sheet '$sName' dilewati demi keamanan.";
                continue;
            }

            $sid = $foundIds[0];
            $lmsRow = $allStudentsById[$sid];
            $matchedLmsIdsInSheet[$sid] = true;

            // Bandingkan kolom yang dipilih
            $diffs = array();
            $colComparisons = array();
            $blockedReason = '';

            foreach ($validUpdateCols as $vc) {
                $f = $vc['db_field'];
                $colIdx = -1;
                if ($vc['excel_label'] !== '' && isset($sheetLabelCol[ius_norm_str($vc['excel_label'])])) {
                    $colIdx = $sheetLabelCol[ius_norm_str($vc['excel_label'])];
                } elseif (isset($sheetFieldCol[$f])) {
                    $colIdx = $sheetFieldCol[$f];
                }
                if ($colIdx < 0) continue;

                $rawCell = isset($cells[$colIdx]) ? $cells[$colIdx] : '';
                $newVal = ius_convert_field_value($f, $rawCell, $lookups);
                $oldVal = trim((string)(isset($lmsRow[$f]) ? $lmsRow[$f] : ''));

                if ($ignoreEmpty && $newVal === '') {
                    $colComparisons[] = array(
                        'field'       => $f,
                        'label'       => $vc['label'],
                        'changed'     => false,
                        'old_display' => ius_display_value($f, $oldVal, $lookups),
                        'new_display' => '(kosong - diabaikan)'
                    );
                    continue;
                }

                if ($oldVal !== $newVal) {
                    // Validasi khusus jika kolom NISN ikut diubah
                    // (Bentrok dengan siswa lain dicek secara batch-aware setelah semua sheet dipindai
                    // agar NISN yang bergeser/tertukar berantai dalam 1 batch bisa langsung diproses sekaligus)
                    if ($f === 'nisn') {
                        if ($newVal === '' || !ctype_digit($newVal)) {
                            $blockedReason = "NISN baru '$newVal' tidak valid (harus angka).";
                            continue;
                        }
                    }

                    $diffs[] = array(
                        'field'       => $f,
                        'label'       => $vc['label'],
                        'old_raw'     => $oldVal,
                        'new_raw'     => $newVal,
                        'old_display' => ius_display_value($f, $oldVal, $lookups),
                        'new_display' => ius_display_value($f, $newVal, $lookups)
                    );
                    $colComparisons[] = array(
                        'field'       => $f,
                        'label'       => $vc['label'],
                        'changed'     => true,
                        'old_display' => ius_display_value($f, $oldVal, $lookups),
                        'new_display' => ius_display_value($f, $newVal, $lookups)
                    );
                } else {
                    $colComparisons[] = array(
                        'field'       => $f,
                        'label'       => $vc['label'],
                        'changed'     => false,
                        'old_display' => ius_display_value($f, $oldVal, $lookups),
                        'new_display' => ius_display_value($f, $newVal, $lookups)
                    );
                }
            }

            if ($blockedReason !== '') {
                $warnings[] = "Baris $excelRowNum sheet '$sName' ({$lmsRow['nama']}): $blockedReason";
            }

            if (count($diffs) > 0) {
                $lmsKlsName = isset($classMap[$lmsRow['kode_kelas']]) ? $classMap[$lmsRow['kode_kelas']] : $lmsRow['kode_kelas'];
                $changes[] = array(
                    'id_siswa'    => $sid,
                    'sheet_name'  => $sName,
                    'nama_kelas'  => $lmsKlsName,
                    'excel_row'   => $excelRowNum,
                    'nama'        => $lmsRow['nama'],
                    'nisn'        => $lmsRow['nisn'],
                    'nipd'        => $lmsRow['nipd'],
                    'diffs'       => $diffs,
                    'comparisons' => $colComparisons
                );
            } else {
                $sameCount++;
            }
        }

        // ================= DETEKSI 2 ARAH: SISWA ADA DI LMS KELAS INI, TAPI TIDAK ADA DI EXCEL =================
        if ($kodeKelas !== '' && count($classStudents) > 0) {
            $unmatchedLmsInThisSheet = array();
            foreach ($classStudents as $sid => $st) {
                // Abaikan siswa yang statusnya sudah Lulus/Pindah/Keluar (hanya cek siswa aktif di kelas tsb)
                $stStatus = strtolower(trim((string)$st['status_siswa']));
                if ($stStatus !== '' && $stStatus !== 'aktif') continue;

                if (!isset($matchedLmsIdsInSheet[$sid])) {
                    $unmatchedLmsInThisSheet[$sid] = $st;
                }
            }

            // Cross-check cerdas: apakah ada siswa di unmatchedExcel (sheet ini) yang NAMANYA mirip/sama
            // atau key pasangannya (NIPD/NISN) sama dengan siswa di unmatchedLmsInThisSheet?
            $pairedLmsIds = array();
            foreach ($sheetUnmatchedExcelIdx as $uIdx) {
                $uEx = &$unmatchedExcel[$uIdx];
                if ($uEx['mismatch_type'] !== 'excel_only') continue;

                $bestSid = 0;
                $bestScore = 0;
                $bestReason = '';

                foreach ($unmatchedLmsInThisSheet as $sid => $st) {
                    // Cek kecocokan key pasangan dulu (misal match by NISN, tapi NIPD sama!)
                    if ($matchKey === 'nisn' && $uEx['nipd'] !== '' && trim((string)$st['nipd']) === $uEx['nipd']) {
                        $bestSid = $sid;
                        $bestScore = 100;
                        $bestReason = 'NIPD sama persis, tetapi NISN berbeda';
                        break;
                    }
                    if ($matchKey === 'nipd' && $uEx['nisn'] !== '' && trim((string)$st['nisn']) === $uEx['nisn']) {
                        $bestSid = $sid;
                        $bestScore = 100;
                        $bestReason = 'NISN sama persis, tetapi NIPD berbeda';
                        break;
                    }
                    // Cek kemiripan nama
                    $sim = ius_name_similarity($uEx['nama'], $st['nama']);
                    if ($sim >= 80 && $sim > $bestScore) {
                        $bestSid = $sid;
                        $bestScore = $sim;
                        $bestReason = ($sim == 100)
                            ? 'Nama sama persis, tetapi ' . strtoupper($matchKey) . ' berbeda'
                            : 'Nama sangat mirip (' . $sim . '%), tetapi ' . strtoupper($matchKey) . ' berbeda';
                    }
                }

                if ($bestSid > 0) {
                    $st = $unmatchedLmsInThisSheet[$bestSid];
                    $uEx['mismatch_type'] = 'key_mismatch';
                    $uEx['reason'] = $bestReason . " (LMS: " . ($st[$matchKey] !== '' ? $st[$matchKey] : '(kosong)') . " vs Excel: " . $uEx[$matchKey] . ")";
                    $uEx['candidate'] = array(
                        'id_siswa' => $bestSid,
                        'nama'     => $st['nama'],
                        'nisn'     => $st['nisn'],
                        'nipd'     => $st['nipd'],
                        'score'    => $bestScore
                    );

                    // Hitung perbandingan kolom lengkap antara kandidat LMS vs baris Excel ini (untuk tombol "Anggap Sama")
                    $candDiffs = array();
                    $candComps = array();
                    $exCells = isset($uEx['_cells']) ? $uEx['_cells'] : array();
                    foreach ($validUpdateCols as $vc) {
                        $f = $vc['db_field'];
                        $colIdx = -1;
                        if ($vc['excel_label'] !== '' && isset($sheetLabelCol[ius_norm_str($vc['excel_label'])])) {
                            $colIdx = $sheetLabelCol[ius_norm_str($vc['excel_label'])];
                        } elseif (isset($sheetFieldCol[$f])) {
                            $colIdx = $sheetFieldCol[$f];
                        }
                        if ($colIdx < 0) continue;

                        $rawCell = isset($exCells[$colIdx]) ? $exCells[$colIdx] : '';
                        $newVal = ius_convert_field_value($f, $rawCell, $lookups);
                        $oldVal = trim((string)(isset($st[$f]) ? $st[$f] : ''));

                        if ($ignoreEmpty && $newVal === '') {
                            $candComps[] = array(
                                'field'       => $f,
                                'label'       => $vc['label'],
                                'changed'     => false,
                                'old_display' => ius_display_value($f, $oldVal, $lookups),
                                'new_display' => '(kosong - diabaikan)'
                            );
                            continue;
                        }
                        if ($oldVal !== $newVal) {
                            $candDiffs[] = array(
                                'field'       => $f,
                                'label'       => $vc['label'],
                                'old_raw'     => $oldVal,
                                'new_raw'     => $newVal,
                                'old_display' => ius_display_value($f, $oldVal, $lookups),
                                'new_display' => ius_display_value($f, $newVal, $lookups)
                            );
                            $candComps[] = array(
                                'field'       => $f,
                                'label'       => $vc['label'],
                                'changed'     => true,
                                'old_display' => ius_display_value($f, $oldVal, $lookups),
                                'new_display' => ius_display_value($f, $newVal, $lookups)
                            );
                        } else {
                            $candComps[] = array(
                                'field'       => $f,
                                'label'       => $vc['label'],
                                'changed'     => false,
                                'old_display' => ius_display_value($f, $oldVal, $lookups),
                                'new_display' => ius_display_value($f, $newVal, $lookups)
                            );
                        }
                    }
                    $uEx['diffs'] = $candDiffs;
                    $uEx['comparisons'] = $candComps;

                    $pairedLmsIds[$bestSid] = array(
                        'nama'      => $uEx['nama'],
                        'nisn'      => $uEx['nisn'],
                        'nipd'      => $uEx['nipd'],
                        'excel_row' => $uEx['excel_row'],
                        'reason'    => $bestReason
                    );
                }
            }
            unset($uEx);

            foreach ($unmatchedLmsInThisSheet as $sid => $st) {
                $pair = isset($pairedLmsIds[$sid]) ? $pairedLmsIds[$sid] : null;
                $unmatchedLms[] = array(
                    'id_siswa'      => $sid,
                    'sheet_name'    => $sName,
                    'nama_kelas'    => $namaKelas,
                    'kode_kelas'    => $kodeKelas,
                    'nama'          => $st['nama'],
                    'nisn'          => $st['nisn'],
                    'nipd'          => $st['nipd'],
                    'mismatch_type' => $pair ? 'key_mismatch' : 'lms_only',
                    'reason'        => $pair
                        ? ($pair['reason'] . " (LMS: " . ($st[$matchKey] !== '' ? $st[$matchKey] : '(kosong)') . " vs Excel baris {$pair['excel_row']}: " . $pair[$matchKey] . ")")
                        : ("Ada di LMS kelas $namaKelas, tidak ditemukan di sheet '$sName'"),
                    'candidate'     => $pair
                );
            }
        }
    }

    // ---------------- VALIDASI BENTROK NISN SECARA BATCH-AWARE (DUKUNG GESER/TUKAR BERANTAI) ----------------
    $nisnPlanned = array();
    foreach ($changes as $cIdx => $ch) {
        foreach ($ch['diffs'] as $d) {
            if ($d['field'] === 'nisn' && $d['old_raw'] !== $d['new_raw']) {
                $nisnPlanned[$cIdx] = array(
                    'sid'     => (int)$ch['id_siswa'],
                    'old'     => $d['old_raw'],
                    'new'     => $d['new_raw'],
                    'blocked' => ''
                );
                break;
            }
        }
    }

    if (!empty($nisnPlanned)) {
        $targetOwners = array();
        foreach ($nisnPlanned as $cIdx => $np) {
            if (!isset($targetOwners[$np['new']])) $targetOwners[$np['new']] = array();
            $targetOwners[$np['new']][] = $cIdx;
        }
        foreach ($targetOwners as $tgtNisn => $idxList) {
            if (count($idxList) > 1) {
                foreach ($idxList as $cIdx) {
                    $nisnPlanned[$cIdx]['blocked'] = "NISN baru '$tgtNisn' bentrok dengan siswa lain di file Excel yang sama.";
                }
            }
        }

        do {
            $newlyBlocked = false;
            $releasingSids = array();
            foreach ($nisnPlanned as $cIdx => $np) {
                if ($np['blocked'] === '') {
                    $releasingSids[$np['sid']] = true;
                }
            }

            foreach ($nisnPlanned as $cIdx => $np) {
                if ($np['blocked'] !== '') continue;
                $tgt = $np['new'];
                if (isset($allByNisn[$tgt])) {
                    foreach ($allByNisn[$tgt] as $otherSid) {
                        $otherSid = (int)$otherSid;
                        if ($otherSid !== $np['sid'] && !isset($releasingSids[$otherSid])) {
                            $otherName = isset($allStudentsById[$otherSid]) ? $allStudentsById[$otherSid]['nama'] : "ID $otherSid";
                            $nisnPlanned[$cIdx]['blocked'] = "NISN baru '$tgt' sudah dipakai siswa lain ($otherName).";
                            $newlyBlocked = true;
                            break;
                        }
                    }
                }
            }
        } while ($newlyBlocked);

        $filteredChanges = array();
        foreach ($changes as $cIdx => $ch) {
            if (isset($nisnPlanned[$cIdx]) && $nisnPlanned[$cIdx]['blocked'] !== '') {
                $reason = $nisnPlanned[$cIdx]['blocked'];
                $warnings[] = "Baris {$ch['excel_row']} sheet '{$ch['sheet_name']}' ({$ch['nama']}): $reason";

                $remainDiffs = array();
                foreach ($ch['diffs'] as $d) {
                    if ($d['field'] !== 'nisn') $remainDiffs[] = $d;
                }
                if (!empty($remainDiffs)) {
                    $ch['diffs'] = $remainDiffs;
                    for ($ci = 0; $ci < count($ch['comparisons']); $ci++) {
                        if ($ch['comparisons'][$ci]['field'] === 'nisn') {
                            $ch['comparisons'][$ci]['changed'] = false;
                        }
                    }
                    $filteredChanges[] = $ch;
                } else {
                    $sameCount++;
                }
            } else {
                $filteredChanges[] = $ch;
            }
        }
        $changes = $filteredChanges;
    }

    // ---------------- RETURN PREVIEW ----------------
    if ($action === 'preview') {
        $mismatchPairCount = 0;
        for ($ux = 0; $ux < count($unmatchedExcel); $ux++) {
            if ($unmatchedExcel[$ux]['mismatch_type'] === 'key_mismatch') $mismatchPairCount++;
            unset($unmatchedExcel[$ux]['_cells']);
        }

        ius_json_out(array(
            'ok' => true,
            'summary' => array(
                'total_excel_rows'   => $totalExcelRows,
                'will_update'        => count($changes),
                'already_same'       => $sameCount,
                'unmatched_excel'    => count($unmatchedExcel),
                'unmatched_lms'      => count($unmatchedLms),
                'key_mismatch_pairs' => $mismatchPairCount,
                'warnings_count'     => count($warnings)
            ),
            'match_key'       => $matchKey,
            'changes'         => $changes,
            'unmatched_excel' => $unmatchedExcel,
            'unmatched_lms'   => $unmatchedLms,
            'warnings'        => $warnings
        ));
    }

    // ---------------- EXECUTE APPLY ----------------
    if ($action === 'apply') {
        $updatedCount = 0;
        $skippedCount = 0;
        $errors = array();

        // Gabungkan perubahan normal + pasangan yang ditandai "Anggap Sama" oleh admin
        $forcedPairsMap = array();
        if (isset($_POST['forced_pairs']) && $_POST['forced_pairs'] !== '') {
            $fpArr = json_decode($_POST['forced_pairs'], true);
            if (is_array($fpArr)) {
                foreach ($fpArr as $fp) {
                    $fKey = (int)$fp['sheet_index'] . ':' . (int)$fp['excel_row'] . ':' . (int)$fp['id_siswa'];
                    $forcedPairsMap[$fKey] = array(
                        'update_nama' => !empty($fp['update_nama'])
                    );
                }
            }
        }

        $applyQueue = array();
        foreach ($changes as $ch) {
            $sid = (int)$ch['id_siswa'];
            if ($selectedIdsMap !== null && !isset($selectedIdsMap[$sid])) {
                $skippedCount++;
                continue;
            }
            $applyQueue[] = $ch;
        }

        // Masukkan baris "Anggap Sama" yang dipilih admin
        foreach ($unmatchedExcel as $ue) {
            if ($ue['mismatch_type'] !== 'key_mismatch' || empty($ue['candidate'])) continue;
            $candSid = (int)$ue['candidate']['id_siswa'];
            $fKey = (int)$ue['sheet_index'] . ':' . (int)$ue['excel_row'] . ':' . $candSid;
            if (!isset($forcedPairsMap[$fKey])) continue;
            $wantUpdateNama = !empty($forcedPairsMap[$fKey]['update_nama']);

            // Cek anti-duplikat NISN jika NISN ikut diubah
            $safeDiffs = array();
            $hasNamaDiff = false;
            foreach ($ue['diffs'] as $d) {
                if ($d['field'] === 'nama') $hasNamaDiff = true;
                if ($d['field'] === 'nisn') {
                    $newN = $d['new_raw'];
                    if ($newN === '' || !ctype_digit($newN)) {
                        $errors[] = "Skip {$ue['candidate']['nama']}: NISN baru '$newN' tidak valid.";
                        continue;
                    }
                    $dupOther = false;
                    if (isset($allByNisn[$newN])) {
                        foreach ($allByNisn[$newN] as $oSid) {
                            if ($oSid !== $candSid) { $dupOther = true; break; }
                        }
                    }
                    if ($dupOther) {
                        $errors[] = "Skip {$ue['candidate']['nama']}: NISN baru '$newN' sudah dipakai siswa lain.";
                        continue;
                    }
                }
                $safeDiffs[] = $d;
            }

            // Jika admin mencentang "Sekalian Update Nama sesuai Excel"
            if ($wantUpdateNama && !$hasNamaDiff && trim($ue['nama']) !== '' && trim($ue['nama']) !== trim($ue['candidate']['nama'])) {
                $safeDiffs[] = array(
                    'field'   => 'nama',
                    'label'   => 'Nama Siswa',
                    'old_raw' => trim($ue['candidate']['nama']),
                    'new_raw' => trim($ue['nama'])
                );
            }

            if (!empty($safeDiffs)) {
                $applyQueue[] = array(
                    'id_siswa' => $candSid,
                    'nama'     => $ue['candidate']['nama'],
                    'diffs'    => $safeDiffs
                );
            }
        }

        // Cek apakah ada perubahan NISN yang saling tumpang-tindih (bergeser/tertukar berantai) di $applyQueue
        $queueOldNisns = array();
        $queueNewNisns = array();
        foreach ($applyQueue as $qIdx => $ch) {
            foreach ($ch['diffs'] as $d) {
                if ($d['field'] === 'nisn' && $d['old_raw'] !== '' && $d['new_raw'] !== '' && $d['old_raw'] !== $d['new_raw']) {
                    $queueOldNisns[$d['old_raw']] = $qIdx;
                    $queueNewNisns[$qIdx] = array(
                        'sid' => (int)$ch['id_siswa'],
                        'old' => $d['old_raw'],
                        'new' => $d['new_raw']
                    );
                }
            }
        }

        $tempNisnMap = array();
        $hasNisnOverlap = false;
        foreach ($queueNewNisns as $qIdx => $info) {
            if (isset($queueOldNisns[$info['new']]) && $queueOldNisns[$info['new']] !== $qIdx) {
                $hasNisnOverlap = true;
                break;
            }
        }

        if ($hasNisnOverlap) {
            foreach ($queueNewNisns as $qIdx => $info) {
                $sid = $info['sid'];
                $oldN = $info['old'];
                $tempN = 'T' . $sid . 'X' . mt_rand(10, 99);
                $tempEsc = mysql_real_escape_string($tempN);
                $resTmp = mysql_query("UPDATE rb_siswa SET `nisn` = '$tempEsc' WHERE id_siswa = $sid LIMIT 1");
                if ($resTmp) {
                    $tempNisnMap[$sid] = $tempN;
                    $oldEsc = mysql_real_escape_string($oldN);
                    $cekDupLama = mysql_fetch_assoc(mysql_query("SELECT COUNT(*) AS jml FROM rb_siswa WHERE nisn='$oldEsc'"));
                    if (!$cekDupLama || (int)$cekDupLama['jml'] === 0) {
                        if (function_exists('cascade_update_nisn')) {
                            cascade_update_nisn($oldN, $tempN);
                        }
                    }
                } else {
                    $errors[] = "Gagal tahap sementara NISN untuk ID $sid: " . mysql_error();
                }
            }
        }

        foreach ($applyQueue as $ch) {
            $sid = (int)$ch['id_siswa'];

            $setParts = array();
            $nisnChangedFrom = '';
            $nisnChangedTo = '';

            foreach ($ch['diffs'] as $d) {
                $col = $d['field'];
                if (!isset($allowedFields[$col])) continue;
                $valEsc = mysql_real_escape_string($d['new_raw']);
                $setParts[] = "`$col` = '$valEsc'";
                if ($col === 'nisn') {
                    $nisnChangedFrom = isset($tempNisnMap[$sid]) ? $tempNisnMap[$sid] : $d['old_raw'];
                    $nisnChangedTo = $d['new_raw'];
                }
            }

            if (empty($setParts)) {
                $skippedCount++;
                continue;
            }

            $sql = "UPDATE rb_siswa SET " . implode(', ', $setParts) . " WHERE id_siswa = $sid LIMIT 1";
            $res = mysql_query($sql);
            if ($res) {
                $updatedCount++;
                if ($nisnChangedFrom !== '' && $nisnChangedTo !== '' && $nisnChangedFrom !== $nisnChangedTo) {
                    $oldEsc = mysql_real_escape_string($nisnChangedFrom);
                    $cekDupLama = mysql_fetch_assoc(mysql_query("SELECT COUNT(*) AS jml FROM rb_siswa WHERE nisn='$oldEsc'"));
                    if (!$cekDupLama || (int)$cekDupLama['jml'] === 0) {
                        if (function_exists('cascade_update_nisn')) {
                            cascade_update_nisn($nisnChangedFrom, $nisnChangedTo);
                        }
                    }
                }
            } else {
                $errors[] = "Gagal update {$ch['nama']} (ID $sid): " . mysql_error();
            }
        }

        ius_json_out(array(
            'ok'            => true,
            'updated_count' => $updatedCount,
            'skipped_count' => $skippedCount,
            'error_count'   => count($errors),
            'errors'        => $errors
        ));
    }
}

ius_json_out(array('ok' => false, 'message' => 'Action tidak dikenali.'));
