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

function isb_json_out($data) {
    echo json_encode($data);
    exit;
}

function isb_norm_str($str) {
    $s = strtolower(trim((string)$str));
    $s = preg_replace('/\s+/', ' ', $s);
    return $s;
}

function isb_norm_class_tokens($str) {
    $s = strtoupper(trim((string)$str));
    $s = preg_replace('/^KELAS\s*[:\-]?\s*/i', '', $s);
    $s = preg_replace('/\s+/', ' ', $s);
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

function isb_get_lms_classes() {
    $list = array();
    $q = mysql_query("SELECT kode_kelas, nama_kelas, kode_jurusan FROM rb_kelas ORDER BY nama_kelas ASC");
    if ($q) {
        while ($r = mysql_fetch_assoc($q)) {
            $list[] = array(
                'kode_kelas'   => $r['kode_kelas'],
                'nama_kelas'   => $r['nama_kelas'],
                'kode_jurusan' => $r['kode_jurusan'],
                'norm'         => isb_norm_class_tokens($r['nama_kelas'])
            );
        }
    }
    return $list;
}

function isb_match_class($sheetName, $rowClassText, $lmsClasses) {
    $candidates = array();
    if (trim($rowClassText) !== '') {
        $candidates[] = isb_norm_class_tokens($rowClassText);
    }
    if (trim($sheetName) !== '') {
        $candidates[] = isb_norm_class_tokens($sheetName);
    }
    foreach ($candidates as $cand) {
        if ($cand === '') continue;
        foreach ($lmsClasses as $c) {
            if ($c['norm'] === $cand || strtoupper(trim($c['kode_kelas'])) === $cand) {
                return $c['kode_kelas'];
            }
        }
        foreach ($lmsClasses as $c) {
            if ($c['norm'] !== '' && (strpos($c['norm'], $cand) !== false || strpos($cand, $c['norm']) !== false)) {
                return $c['kode_kelas'];
            }
        }
    }
    return '';
}

function isb_get_lms_fields() {
    return array(
        // Identitas Utama
        array('key' => 'nipd',              'label' => 'NIPD',                 'group' => 'Identitas Utama', 'required' => false, 'type' => 'text',   'placeholder' => 'Kosongkan jika belum ada'),
        array('key' => 'nisn',              'label' => 'NISN',                 'group' => 'Identitas Utama', 'required' => true,  'type' => 'text',   'placeholder' => 'Wajib (digunakan sbg password default)'),
        array('key' => 'nama',              'label' => 'Nama Siswa',           'group' => 'Identitas Utama', 'required' => true,  'type' => 'text',   'placeholder' => ''),
        array('key' => 'angkatan',          'label' => 'Angkatan',             'group' => 'Identitas Utama', 'required' => true,  'type' => 'angkatan','placeholder' => 'Contoh: 2026'),
        array('key' => 'id_jenis_kelamin',  'label' => 'Jenis Kelamin (L/P)',  'group' => 'Identitas Utama', 'required' => false, 'type' => 'jk',     'placeholder' => ''),
        array('key' => 'tempat_lahir',      'label' => 'Tempat Lahir',         'group' => 'Identitas Utama', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'tanggal_lahir',     'label' => 'Tanggal Lahir',        'group' => 'Identitas Utama', 'required' => false, 'type' => 'date',   'placeholder' => 'YYYY-MM-DD'),
        array('key' => 'nik',               'label' => 'NIK Siswa',            'group' => 'Identitas Utama', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'id_agama',          'label' => 'Agama',                'group' => 'Identitas Utama', 'required' => false, 'type' => 'agama',  'placeholder' => ''),
        array('key' => 'status_siswa',      'label' => 'Status Siswa',         'group' => 'Identitas Utama', 'required' => false, 'type' => 'status', 'placeholder' => 'Aktif'),
        array('key' => 'status_awal',       'label' => 'Status Awal',          'group' => 'Identitas Utama', 'required' => false, 'type' => 'text',   'placeholder' => 'Contoh: Baru / Pindahan'),
        // Alamat & Kontak
        array('key' => 'alamat',            'label' => 'Alamat',               'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'rt',                'label' => 'RT',                   'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'rw',                'label' => 'RW',                   'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'dusun',             'label' => 'Dusun',                'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'kelurahan',         'label' => 'Kelurahan / Desa',     'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'kecamatan',         'label' => 'Kecamatan',            'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'kode_pos',          'label' => 'Kode Pos',             'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'jenis_tinggal',     'label' => 'Jenis Tinggal',        'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'alat_transportasi', 'label' => 'Alat Transportasi',    'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'telepon',           'label' => 'No. Telepon',          'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'hp',                'label' => 'No. HP',               'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'email',             'label' => 'Email',                'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'skhun',             'label' => 'SKHUN',                'group' => 'Alamat & Kontak', 'required' => false, 'type' => 'text',   'placeholder' => ''),
        // Data Orang Tua / Wali
        array('key' => 'nama_ayah',         'label' => 'Nama Ayah',            'group' => 'Data Ayah',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'tahun_lahir_ayah',  'label' => 'Tahun Lahir Ayah',     'group' => 'Data Ayah',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pendidikan_ayah',   'label' => 'Pendidikan Ayah',      'group' => 'Data Ayah',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pekerjaan_ayah',    'label' => 'Pekerjaan Ayah',       'group' => 'Data Ayah',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'penghasilan_ayah',  'label' => 'Penghasilan Ayah',     'group' => 'Data Ayah',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'nama_ibu',          'label' => 'Nama Ibu',             'group' => 'Data Ibu',        'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'tahun_lahir_ibu',   'label' => 'Tahun Lahir Ibu',      'group' => 'Data Ibu',        'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pendidikan_ibu',    'label' => 'Pendidikan Ibu',       'group' => 'Data Ibu',        'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pekerjaan_ibu',     'label' => 'Pekerjaan Ibu',        'group' => 'Data Ibu',        'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'penghasilan_ibu',   'label' => 'Penghasilan Ibu',      'group' => 'Data Ibu',        'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'nama_wali',         'label' => 'Nama Wali',            'group' => 'Data Wali',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'tahun_lahir_wali',  'label' => 'Tahun Lahir Wali',     'group' => 'Data Wali',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pendidikan_wali',   'label' => 'Pendidikan Wali',      'group' => 'Data Wali',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'pekerjaan_wali',    'label' => 'Pekerjaan Wali',       'group' => 'Data Wali',       'required' => false, 'type' => 'text',   'placeholder' => ''),
        array('key' => 'penghasilan_wali',  'label' => 'Penghasilan Wali',     'group' => 'Data Wali',       'required' => false, 'type' => 'text',   'placeholder' => ''),
    );
}

function isb_guess_db_field($headerLabel) {
    $h = isb_norm_str($headerLabel);
    $h = preg_replace('/[^a-z0-9\s\-\/]/', '', $h);
    $h = preg_replace('/\s+/', ' ', $h);

    if (strpos($h, 'ayah') !== false) {
        if (strpos($h, 'nik') !== false) return '';
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_ayah';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_ayah';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_ayah';
        if (strpos($h, 'penghasilan') !== false || strpos($h, 'gaji') !== false) return 'penghasilan_ayah';
        if (strpos($h, 'nama') !== false) return 'nama_ayah';
        return '';
    }
    if (strpos($h, 'ibu') !== false) {
        if (strpos($h, 'nik') !== false) return '';
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_ibu';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_ibu';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_ibu';
        if (strpos($h, 'penghasilan') !== false || strpos($h, 'gaji') !== false) return 'penghasilan_ibu';
        if (strpos($h, 'nama') !== false) return 'nama_ibu';
        return '';
    }
    if (strpos($h, 'wali') !== false) {
        if (strpos($h, 'tahun') !== false || strpos($h, 'lahir') !== false) return 'tahun_lahir_wali';
        if (strpos($h, 'sekolah') !== false || strpos($h, 'pendidikan') !== false) return 'pendidikan_wali';
        if (strpos($h, 'pekerjaan') !== false || strpos($h, 'kerja') !== false) return 'pekerjaan_wali';
        if (strpos($h, 'penghasilan') !== false || strpos($h, 'gaji') !== false) return 'penghasilan_wali';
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
        'tahun masuk'        => 'angkatan',
        'status siswa'       => 'status_siswa',
        'status'             => 'status_siswa',
        'status awal'        => 'status_awal'
    );

    if (isset($map[$h])) return $map[$h];
    return '';
}

function isb_parse_sheet_structure($rows) {
    $maxScan = min(15, count($rows));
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
            if ($cl === 'nama' || $cl === 'nama siswa' || $cl === 'nama lengkap' || $cl === 'nama peserta didik') $hasNama = true;
            if ($cl === 'nisn' || $cl === 'nipd' || $cl === 'nis' || $cl === 'no induk') $hasKey = true;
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

    $row1 = $rows[$headerRowIdx];
    $row2 = isset($rows[$headerRowIdx + 1]) ? $rows[$headerRowIdx + 1] : array();
    $isTwoRowHeader = false;
    $subHeaderHits = 0;
    foreach ($row2 as $cell2) {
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
                'db_field'  => isb_guess_db_field($label)
            );
        }
    }

    $dataStart = $isTwoRowHeader ? ($headerRowIdx + 2) : ($headerRowIdx + 1);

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

function isb_load_lookups() {
    $jk = array();
    $jk_rev = array();
    $jk_list = array();
    $q1 = mysql_query("SELECT id_jenis_kelamin, jenis_kelamin FROM rb_jenis_kelamin ORDER BY id_jenis_kelamin ASC");
    if ($q1) {
        while ($r = mysql_fetch_assoc($q1)) {
            $id = (string)$r['id_jenis_kelamin'];
            $nm = trim($r['jenis_kelamin']);
            $jk[strtolower($nm)] = $id;
            $jk_rev[$id] = $nm;
            $jk_list[] = array('id' => $id, 'label' => $nm);
            if (stripos($nm, 'laki') !== false) $jk['l'] = $id;
            if (stripos($nm, 'perempuan') !== false) $jk['p'] = $id;
        }
    }

    $agama = array();
    $agama_rev = array();
    $agama_list = array();
    $q2 = mysql_query("SELECT id_agama, nama_agama FROM rb_agama ORDER BY id_agama ASC");
    if ($q2) {
        while ($r = mysql_fetch_assoc($q2)) {
            $id = (string)$r['id_agama'];
            $nm = trim($r['nama_agama']);
            $agama[strtolower($nm)] = $id;
            $agama_rev[$id] = $nm;
            $agama_list[] = array('id' => $id, 'label' => $nm);
        }
    }

    $angkatan_list = array();
    $q3 = mysql_query("SELECT tahun_angkatan FROM rb_angkatan WHERE tahun_angkatan IS NOT NULL AND TRIM(tahun_angkatan) != '' ORDER BY tahun_angkatan DESC");
    if ($q3) {
        while ($r = mysql_fetch_assoc($q3)) {
            $angkatan_list[] = trim($r['tahun_angkatan']);
        }
    }
    if (count($angkatan_list) === 0) {
        $q3b = mysql_query("SELECT DISTINCT angkatan FROM rb_siswa WHERE angkatan IS NOT NULL AND TRIM(angkatan) != '' ORDER BY angkatan DESC");
        if ($q3b) {
            while ($r = mysql_fetch_assoc($q3b)) {
                $angkatan_list[] = trim($r['angkatan']);
            }
        }
    }

    return array(
        'jk'            => $jk,
        'jk_rev'        => $jk_rev,
        'jk_list'       => $jk_list,
        'agama'         => $agama,
        'agama_rev'     => $agama_rev,
        'agama_list'    => $agama_list,
        'angkatan_list' => $angkatan_list
    );
}

function isb_convert_field_value($field, $rawVal, $lookups) {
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
        if (isset($lookups['jk_rev'][$k])) return $k;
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
    $val = str_replace(array("â€“", "â€”"), "-", $val);
    return $val;
}

function isb_display_value($field, $val, $lookups) {
    $v = trim((string)$val);
    if ($v === '') return '';
    if ($field === 'id_jenis_kelamin' && isset($lookups['jk_rev'][$v])) {
        return $lookups['jk_rev'][$v];
    }
    if ($field === 'id_agama' && isset($lookups['agama_rev'][$v])) {
        return $lookups['agama_rev'][$v];
    }
    return $v;
}

// ================= ACTION DISPATCHER =================

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// ---------------- ACTION 1: PARSE & SCAN EXCEL ----------------
if ($action === 'parse') {
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        isb_json_out(array('ok' => false, 'message' => 'File Excel gagal diupload atau belum dipilih.'));
    }

    $origName = basename($_FILES['excel_file']['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') {
        isb_json_out(array('ok' => false, 'message' => 'Format file harus .xlsx (Excel Modern).'));
    }

    $tmpDir = sys_get_temp_dir();
    $token = md5(uniqid('isb_', true) . mt_rand());
    $savedPath = $tmpDir . DIRECTORY_SEPARATOR . 'lms_import_baru_' . $token . '.xlsx';

    if (!move_uploaded_file($_FILES['excel_file']['tmp_name'], $savedPath)) {
        isb_json_out(array('ok' => false, 'message' => 'Gagal menyimpan file sementara di server.'));
    }

    if (!empty($_SESSION['isb_file_path']) && file_exists($_SESSION['isb_file_path'])) {
        @unlink($_SESSION['isb_file_path']);
    }
    $_SESSION['isb_token'] = $token;
    $_SESSION['isb_file_path'] = $savedPath;
    $_SESSION['isb_file_name'] = $origName;
    unset($_SESSION['isb_preview_rows']);

    $xlsx = \Shuchkin\SimpleXLSX::parse($savedPath);
    if (!$xlsx) {
        isb_json_out(array('ok' => false, 'message' => 'Gagal membaca file Excel: ' . \Shuchkin\SimpleXLSX::parseError()));
    }

    $lmsClasses = isb_get_lms_classes();
    $lmsFields  = isb_get_lms_fields();
    $lookups    = isb_load_lookups();
    $sheetNames = $xlsx->sheetNames();

    $sheetsOut = array();
    $excelColStats = array(); // norm_label => { label, db_field, filled, total, sheets }
    $totalValidRows = 0;

    foreach ($sheetNames as $idx => $sName) {
        $rows = $xlsx->rows($idx);
        $parsed = isb_parse_sheet_structure($rows);
        $matchedKode = $parsed['valid'] ? isb_match_class($sName, $parsed['class_text'], $lmsClasses) : '';

        $isKeluar = (stripos($sName, 'keluar') !== false || stripos($sName, 'lulus') !== false || stripos($sName, 'pindah') !== false);
        $defaultChecked = ($parsed['valid'] && !$isKeluar && $parsed['row_count'] > 0);

        $sheetsOut[] = array(
            'sheet_index'     => $idx,
            'sheet_name'      => $sName,
            'class_text'      => $parsed['class_text'],
            'valid'           => $parsed['valid'],
            'row_count'       => $parsed['row_count'],
            'header_row'      => $parsed['header_row'],
            'matched_kode'    => $matchedKode,
            'default_checked' => $defaultChecked
        );

        if (!$parsed['valid']) continue;
        $totalValidRows += $parsed['row_count'];

        foreach ($parsed['headers'] as $h) {
            $lbl = trim($h['label']);
            $nKey = isb_norm_str($lbl);
            if (!isset($excelColStats[$nKey])) {
                $excelColStats[$nKey] = array(
                    'label'        => $lbl,
                    'db_field'     => $h['db_field'],
                    'filled_count' => 0,
                    'total_count'  => 0,
                    'sample'       => ''
                );
            }
            $cIdx = $h['col_index'];
            foreach ($parsed['data_rows'] as $dr) {
                $excelColStats[$nKey]['total_count']++;
                $val = isset($dr['cells'][$cIdx]) ? trim((string)$dr['cells'][$cIdx]) : '';
                if ($val !== '') {
                    $excelColStats[$nKey]['filled_count']++;
                    if ($excelColStats[$nKey]['sample'] === '') {
                        $excelColStats[$nKey]['sample'] = mb_substr($val, 0, 40, 'UTF-8');
                    }
                }
            }
        }
    }

    $excelColumns = array_values($excelColStats);

    // Susun status awal tiap kolom LMS berdasarkan hasil scan Excel
    $fieldScan = array();
    foreach ($lmsFields as $f) {
        $bestCol = null;
        foreach ($excelColumns as $ec) {
            if ($ec['db_field'] === $f['key']) {
                $bestCol = $ec;
                break;
            }
        }
        $fieldScan[] = array(
            'key'           => $f['key'],
            'label'         => $f['label'],
            'group'         => $f['group'],
            'required'      => $f['required'],
            'type'          => $f['type'],
            'placeholder'   => $f['placeholder'],
            'matched_label' => $bestCol ? $bestCol['label'] : '',
            'filled_count'  => $bestCol ? $bestCol['filled_count'] : 0,
            'total_count'   => $bestCol ? $bestCol['total_count'] : $totalValidRows,
            'sample'        => $bestCol ? $bestCol['sample'] : ''
        );
    }

    isb_json_out(array(
        'ok'            => true,
        'file_name'     => $origName,
        'total_rows'    => $totalValidRows,
        'sheets'        => $sheetsOut,
        'lms_classes'   => $lmsClasses,
        'excel_columns' => $excelColumns,
        'field_scan'    => $fieldScan,
        'lookups'       => array(
            'jk_list'       => $lookups['jk_list'],
            'agama_list'    => $lookups['agama_list'],
            'angkatan_list' => $lookups['angkatan_list']
        )
    ));
}

// ---------------- ACTION 2: PREVIEW & VALIDASI ----------------
if ($action === 'preview') {
    if (empty($_SESSION['isb_file_path']) || !file_exists($_SESSION['isb_file_path'])) {
        isb_json_out(array('ok' => false, 'message' => 'Session file Excel tidak ditemukan. Silakan upload ulang file Excel.'));
    }

    $sheetsJson   = isset($_POST['sheets']) ? $_POST['sheets'] : '[]';
    $fieldMapJson = isset($_POST['field_map']) ? $_POST['field_map'] : '{}';
    $defaultsJson = isset($_POST['field_defaults']) ? $_POST['field_defaults'] : '{}';

    $selectedSheets = json_decode($sheetsJson, true);
    $fieldMap       = json_decode($fieldMapJson, true);
    $fieldDefaults  = json_decode($defaultsJson, true);

    if (!is_array($selectedSheets) || count($selectedSheets) === 0) {
        isb_json_out(array('ok' => false, 'message' => 'Pilih minimal 1 sheet kelas yang akan di-import.'));
    }
    if (!is_array($fieldMap)) $fieldMap = array();
    if (!is_array($fieldDefaults)) $fieldDefaults = array();

    $importMode = (isset($_POST['import_mode']) && $_POST['import_mode'] === 'append_existing')
        ? 'append_existing'
        : 'new_class';
    $_SESSION['isb_import_mode'] = $importMode;

    $xlsx = \Shuchkin\SimpleXLSX::parse($_SESSION['isb_file_path']);
    if (!$xlsx) {
        isb_json_out(array('ok' => false, 'message' => 'Gagal membaca ulang file Excel.'));
    }

    $lookups    = isb_load_lookups();
    $lmsFields  = isb_get_lms_fields();
    $lmsClasses = isb_get_lms_classes();

    $classByKode = array();
    foreach ($lmsClasses as $c) {
        $classByKode[$c['kode_kelas']] = $c;
    }

    // Load data existing dari rb_siswa untuk cek duplikat NIPD, NISN & isi kelas per angkatan
    $existingNisn = array(); // nisn => array(nama, kode_kelas, angkatan)
    $existingNipd = array(); // nipd => array(nama, kode_kelas, angkatan)
    $classAngkatanCounts = array(); // "kode_kelas||angkatan" => int

    $qEx = mysql_query("SELECT nipd, nisn, nama, kode_kelas, angkatan FROM rb_siswa");
    if ($qEx) {
        while ($r = mysql_fetch_assoc($qEx)) {
            $nisnClean = preg_replace('/[^0-9]/', '', trim((string)$r['nisn']));
            $nipdClean = preg_replace('/\s+/', '', trim((string)$r['nipd']));
            $kls       = trim((string)$r['kode_kelas']);
            $angk      = trim((string)$r['angkatan']);

            $meta = array(
                'nama'       => $r['nama'],
                'kode_kelas' => $kls,
                'nama_kelas' => isset($classByKode[$kls]) ? $classByKode[$kls]['nama_kelas'] : $kls,
                'angkatan'   => $angk
            );

            if ($nisnClean !== '') {
                $existingNisn[$nisnClean] = $meta;
            }
            if ($nipdClean !== '') {
                $existingNipd[$nipdClean] = $meta;
            }
            if ($kls !== '') {
                $caKey = $kls . '||' . $angk;
                if (!isset($classAngkatanCounts[$caKey])) {
                    $classAngkatanCounts[$caKey] = 0;
                }
                $classAngkatanCounts[$caKey]++;
            }
        }
    }

    // Parse semua baris dari sheet yang dipilih
    $rawRows = array();
    $excelNisnCount = array();
    $excelNipdCount = array();
    $uidCounter = 0;

    foreach ($selectedSheets as $sel) {
        $sIdx = intval($sel['sheet_index']);
        $kodeKelas = trim((string)$sel['kode_kelas']);
        $sheetRows = $xlsx->rows($sIdx);
        $parsed = isb_parse_sheet_structure($sheetRows);
        if (!$parsed['valid']) continue;

        $sheetNames = $xlsx->sheetNames();
        $sheetName = isset($sheetNames[$sIdx]) ? $sheetNames[$sIdx] : ('Sheet ' . ($sIdx + 1));

        // Peta normalized header label -> col_index khusus sheet ini
        $headerIdxByNorm = array();
        foreach ($parsed['headers'] as $h) {
            $nk = isb_norm_str($h['label']);
            if (!isset($headerIdxByNorm[$nk])) {
                $headerIdxByNorm[$nk] = $h['col_index'];
            }
        }

        foreach ($parsed['data_rows'] as $dr) {
            $uidCounter++;
            $uid = 'R' . $uidCounter;
            $data = array();
            $defaultedFields = array();

            foreach ($lmsFields as $f) {
                $key = $f['key'];
                $mappedLabel = isset($fieldMap[$key]) ? trim((string)$fieldMap[$key]) : '';
                $defVal      = isset($fieldDefaults[$key]) ? trim((string)$fieldDefaults[$key]) : '';

                $rawCellVal = '';
                if ($mappedLabel !== '') {
                    $nk = isb_norm_str($mappedLabel);
                    if (isset($headerIdxByNorm[$nk])) {
                        $cIdx = $headerIdxByNorm[$nk];
                        if (isset($dr['cells'][$cIdx])) {
                            $rawCellVal = trim((string)$dr['cells'][$cIdx]);
                        }
                    }
                }

                $val = isb_convert_field_value($key, $rawCellVal, $lookups);
                if ($val === '' && $defVal !== '') {
                    $val = isb_convert_field_value($key, $defVal, $lookups);
                    $defaultedFields[] = $key;
                }

                $data[$key] = $val;
            }

            // Default status_siswa = Aktif jika tetap kosong
            if (trim((string)$data['status_siswa']) === '') {
                $data['status_siswa'] = 'Aktif';
                $defaultedFields[] = 'status_siswa';
            }

            $data['kode_kelas'] = $kodeKelas;
            $data['kode_jurusan'] = isset($classByKode[$kodeKelas]) ? $classByKode[$kodeKelas]['kode_jurusan'] : '';
            $namaKelas = isset($classByKode[$kodeKelas]) ? $classByKode[$kodeKelas]['nama_kelas'] : ($kodeKelas !== '' ? $kodeKelas : '(Belum dipilih)');

            if ($data['nisn'] !== '') {
                $excelNisnCount[$data['nisn']] = isset($excelNisnCount[$data['nisn']]) ? ($excelNisnCount[$data['nisn']] + 1) : 1;
            }
            if ($data['nipd'] !== '') {
                $excelNipdCount[$data['nipd']] = isset($excelNipdCount[$data['nipd']]) ? ($excelNipdCount[$data['nipd']] + 1) : 1;
            }

            $rawRows[] = array(
                'uid'              => $uid,
                'sheet_name'       => $sheetName,
                'excel_row'        => $dr['excel_row'],
                'kode_kelas'       => $kodeKelas,
                'nama_kelas'       => $namaKelas,
                'data'             => $data,
                'defaulted_fields' => $defaultedFields
            );
        }
    }

    // Validasi setiap baris & susun ringkasan kelas+angkatan
    $classSummaryMap = array(); // "kode_kelas||angkatan" => stats
    $previewRows = array();
    $sessionStore = array();

    $readyCount = 0;
    $dupCount = 0;
    $occupiedRowCount = 0;
    $incompleteCount = 0;

    foreach ($rawRows as $rr) {
        $d = $rr['data'];
        $reasons = array();
        $flags = array();

        $kodeKelas = $rr['kode_kelas'];
        $angkatan  = trim((string)$d['angkatan']);
        $nisn      = trim((string)$d['nisn']);
        $nipd      = trim((string)$d['nipd']);
        $nama      = trim((string)$d['nama']);

        $caKey = $kodeKelas . '||' . $angkatan;
        $existingInClass = ($kodeKelas !== '' && $angkatan !== '' && isset($classAngkatanCounts[$caKey]))
            ? $classAngkatanCounts[$caKey] : 0;

        $classBlocked = ($importMode === 'new_class' && $existingInClass > 0);
        if (!isset($classSummaryMap[$caKey])) {
            $classSummaryMap[$caKey] = array(
                'kode_kelas'     => $kodeKelas,
                'nama_kelas'     => $rr['nama_kelas'],
                'angkatan'       => $angkatan,
                'existing_count' => $existingInClass,
                'excel_count'    => 0,
                'has_existing'   => ($existingInClass > 0),
                'blocked'        => $classBlocked
            );
        }
        $classSummaryMap[$caKey]['excel_count']++;

        // 1. Cek kelengkapan field wajib
        $isIncomplete = false;
        if ($kodeKelas === '') {
            $reasons[] = 'Kelas LMS belum dipetakan';
            $flags[] = 'incomplete';
            $isIncomplete = true;
        }
        if ($angkatan === '') {
            $reasons[] = 'Kolom Angkatan kosong';
            $flags[] = 'incomplete';
            $isIncomplete = true;
        }
        if ($nama === '') {
            $reasons[] = 'Nama siswa kosong';
            $flags[] = 'incomplete';
            $isIncomplete = true;
        }
        if ($nisn === '') {
            $reasons[] = 'NISN kosong (wajib untuk login & password default)';
            $flags[] = 'incomplete';
            $isIncomplete = true;
        }

        // 2. Cek apakah kelas pada angkatan tsb sudah ada muridnya
        //    - Mode new_class: BLOKIR khusus kelas tsb
        //    - Mode append_existing: DIIZINKAN (info saja) selama NIPD/NISN tidak ganda
        $isOccupied = false;
        if ($classBlocked) {
            $reasons[] = 'Kelas ' . $rr['nama_kelas'] . ' Angkatan ' . $angkatan . ' sudah memiliki ' . $existingInClass . ' siswa di LMS (import diblokir untuk kelas ini)';
            $flags[] = 'class_occupied';
            $isOccupied = true;
        }

        // 3. Cek NIPD & NISN ganda (BLOKIR khusus baris yang ganda)
        $isDup = false;
        if ($nisn !== '' && isset($existingNisn[$nisn])) {
            $ex = $existingNisn[$nisn];
            $reasons[] = 'NISN ' . $nisn . ' sudah ada di LMS (' . $ex['nama'] . ' - ' . $ex['nama_kelas'] . ' Angk. ' . $ex['angkatan'] . ')';
            $flags[] = 'dup_nisn_db';
            $isDup = true;
        }
        if ($nisn !== '' && isset($excelNisnCount[$nisn]) && $excelNisnCount[$nisn] > 1) {
            $reasons[] = 'NISN ' . $nisn . ' ganda di dalam file Excel (' . $excelNisnCount[$nisn] . ' baris)';
            $flags[] = 'dup_nisn_excel';
            $isDup = true;
        }
        if ($nipd !== '' && isset($existingNipd[$nipd])) {
            $ex = $existingNipd[$nipd];
            $reasons[] = 'NIPD ' . $nipd . ' sudah ada di LMS (' . $ex['nama'] . ' - ' . $ex['nama_kelas'] . ' Angk. ' . $ex['angkatan'] . ')';
            $flags[] = 'dup_nipd_db';
            $isDup = true;
        }
        if ($nipd !== '' && isset($excelNipdCount[$nipd]) && $excelNipdCount[$nipd] > 1) {
            $reasons[] = 'NIPD ' . $nipd . ' ganda di dalam file Excel (' . $excelNipdCount[$nipd] . ' baris)';
            $flags[] = 'dup_nipd_excel';
            $isDup = true;
        }

        $canImport = (!$isIncomplete && !$isOccupied && !$isDup);

        if ($canImport) {
            $status = 'ready';
            $readyCount++;
        } else {
            if ($isOccupied) $occupiedRowCount++;
            if ($isDup) $dupCount++;
            if ($isIncomplete) $incompleteCount++;
            $status = $isOccupied ? 'class_occupied' : ($isDup ? 'duplicate' : 'incomplete');
        }

        // Simpan ke session untuk eksekusi aman
        $sessionStore[$rr['uid']] = array(
            'kode_kelas'   => $kodeKelas,
            'nama_kelas'   => $rr['nama_kelas'],
            'kode_jurusan' => $d['kode_jurusan'],
            'angkatan'     => $angkatan,
            'excel_row'    => $rr['excel_row'],
            'sheet_name'   => $rr['sheet_name'],
            'data'         => $d
        );

        $previewRows[] = array(
            'uid'              => $rr['uid'],
            'sheet_name'       => $rr['sheet_name'],
            'excel_row'        => $rr['excel_row'],
            'kode_kelas'       => $kodeKelas,
            'nama_kelas'       => $rr['nama_kelas'],
            'angkatan'         => $angkatan,
            'nipd'             => $nipd,
            'nisn'             => $nisn,
            'nama'             => $nama,
            'jk_display'       => isb_display_value('id_jenis_kelamin', $d['id_jenis_kelamin'], $lookups),
            'agama_display'    => isb_display_value('id_agama', $d['id_agama'], $lookups),
            'nama_ibu'         => trim((string)$d['nama_ibu']),
            'nama_ayah'        => trim((string)$d['nama_ayah']),
            'ttl_display'      => trim($d['tempat_lahir'] . ($d['tempat_lahir'] && $d['tanggal_lahir'] ? ', ' : '') . $d['tanggal_lahir']),
            'status_siswa'     => $d['status_siswa'],
            'defaulted_fields'     => $rr['defaulted_fields'],
            'class_existing_count' => $existingInClass,
            'can_import'           => $canImport,
            'status'           => $status,
            'flags'            => $flags,
            'reasons'          => $reasons
        );
    }

    $_SESSION['isb_preview_rows'] = $sessionStore;

    $classSummary = array_values($classSummaryMap);
    $occupiedClasses = array();
    foreach ($classSummary as $cs) {
        if ($cs['blocked']) {
            $occupiedClasses[] = $cs;
        }
    }

    isb_json_out(array(
        'ok'               => true,
        'import_mode'      => $importMode,
        'summary'          => array(
            'total_rows'          => count($previewRows),
            'ready_count'         => $readyCount,
            'dup_count'           => $dupCount,
            'occupied_row_count'  => $occupiedRowCount,
            'occupied_class_cnt'  => count($occupiedClasses),
            'incomplete_count'    => $incompleteCount
        ),
        'class_summary'    => $classSummary,
        'occupied_classes' => $occupiedClasses,
        'rows'             => $previewRows
    ));
}

// ---------------- ACTION 3: EKSEKUSI INSERT SISWA BARU ----------------
if ($action === 'execute') {
    if (empty($_SESSION['isb_preview_rows']) || !is_array($_SESSION['isb_preview_rows'])) {
        isb_json_out(array('ok' => false, 'message' => 'Data preview tidak ditemukan atau session sudah berakhir. Silakan ulangi analisa.'));
    }

    $selectedJson = isset($_POST['selected_uids']) ? $_POST['selected_uids'] : '[]';
    $selectedUids = json_decode($selectedJson, true);
    if (!is_array($selectedUids) || count($selectedUids) === 0) {
        isb_json_out(array('ok' => false, 'message' => 'Tidak ada siswa yang dipilih untuk di-import.'));
    }

    $store = $_SESSION['isb_preview_rows'];
    $importMode = (isset($_SESSION['isb_import_mode']) && $_SESSION['isb_import_mode'] === 'append_existing')
        ? 'append_existing'
        : 'new_class';

    // Ambil struktur kolom rb_siswa agar INSERT selalu cocok dengan skema DB aktif
    $tableCols = array();
    $qCols = mysql_query("SHOW COLUMNS FROM rb_siswa");
    if (!$qCols) {
        isb_json_out(array('ok' => false, 'message' => 'Gagal membaca struktur tabel rb_siswa: ' . mysql_error()));
    }
    while ($col = mysql_fetch_assoc($qCols)) {
        $field = $col['Field'];
        $extra = strtolower(isset($col['Extra']) ? $col['Extra'] : '');
        if (strpos($extra, 'auto_increment') !== false) continue;
        $tableCols[$field] = array(
            'type'    => strtolower($col['Type']),
            'null'    => strtoupper($col['Null']) === 'YES',
            'default' => $col['Default']
        );
    }

    // Re-check live DB untuk kelas+angkatan yang sudah terisi serta NIPD/NISN existing
    $liveClassCounts = array();
    $liveNisn = array();
    $liveNipd = array();
    $qLive = mysql_query("SELECT nipd, nisn, kode_kelas, angkatan FROM rb_siswa");
    if ($qLive) {
        while ($r = mysql_fetch_assoc($qLive)) {
            $k = trim((string)$r['kode_kelas']);
            $a = trim((string)$r['angkatan']);
            $ns = preg_replace('/[^0-9]/', '', trim((string)$r['nisn']));
            $np = preg_replace('/\s+/', '', trim((string)$r['nipd']));
            if ($k !== '') {
                $ck = $k . '||' . $a;
                $liveClassCounts[$ck] = isset($liveClassCounts[$ck]) ? ($liveClassCounts[$ck] + 1) : 1;
            }
            if ($ns !== '') $liveNisn[$ns] = true;
            if ($np !== '') $liveNipd[$np] = true;
        }
    }

    // Ambil daftar tahun_angkatan yang sudah ada di rb_angkatan
    $existingAngkatanMap = array();
    $qAngk = mysql_query("SELECT tahun_angkatan FROM rb_angkatan");
    if ($qAngk) {
        while ($ra = mysql_fetch_assoc($qAngk)) {
            $ta = trim((string)$ra['tahun_angkatan']);
            if ($ta !== '') $existingAngkatanMap[$ta] = true;
        }
    }
    $addedAngkatan = array();

    $batchNisn = array();
    $batchNipd = array();
    $inserted = 0;
    $skipped  = 0;
    $errors   = array();

    foreach ($selectedUids as $uid) {
        if (!isset($store[$uid])) {
            $skipped++;
            $errors[] = "Data baris ($uid) tidak ditemukan di preview.";
            continue;
        }
        $item = $store[$uid];
        $d    = $item['data'];

        $kodeKelas   = trim((string)$item['kode_kelas']);
        $kodeJurusan = trim((string)$item['kode_jurusan']);
        $angkatan    = trim((string)$d['angkatan']);
        $nisn        = trim((string)$d['nisn']);
        $nipd        = trim((string)$d['nipd']);
        $nama        = trim((string)$d['nama']);

        // Validasi ulang ketat di server
        if ($kodeKelas === '' || $angkatan === '' || $nisn === '' || $nama === '') {
            $skipped++;
            $errors[] = "Baris {$item['excel_row']} ({$item['sheet_name']}): Data wajib tidak lengkap.";
            continue;
        }
        $ck = $kodeKelas . '||' . $angkatan;
        if ($importMode === 'new_class' && isset($liveClassCounts[$ck]) && $liveClassCounts[$ck] > 0) {
            $skipped++;
            $errors[] = "Baris {$item['excel_row']} ({$nama}): Ditolak karena kelas {$item['nama_kelas']} Angkatan {$angkatan} sudah memiliki siswa di LMS.";
            continue;
        }
        if (isset($liveNisn[$nisn]) || isset($batchNisn[$nisn])) {
            $skipped++;
            $errors[] = "Baris {$item['excel_row']} ({$nama}): Ditolak karena NISN {$nisn} ganda / sudah ada.";
            continue;
        }
        if ($nipd !== '' && (isset($liveNipd[$nipd]) || isset($batchNipd[$nipd]))) {
            $skipped++;
            $errors[] = "Baris {$item['excel_row']} ({$nama}): Ditolak karena NIPD {$nipd} ganda / sudah ada.";
            continue;
        }

        // Susun nilai INSERT sesuai kolom tabel rb_siswa
        $insertData = array();
        foreach ($tableCols as $colName => $meta) {
            if (array_key_exists($colName, $d) && $d[$colName] !== '') {
                $insertData[$colName] = $d[$colName];
            } elseif ($colName === 'password') {
                // Password default mengikuti NISN sesuai ketentuan
                $insertData[$colName] = $nisn;
            } elseif ($colName === 'kode_kelas') {
                $insertData[$colName] = $kodeKelas;
            } elseif ($colName === 'kode_jurusan') {
                $insertData[$colName] = $kodeJurusan;
            } elseif ($colName === 'angkatan') {
                $insertData[$colName] = $angkatan;
            } elseif ($colName === 'status_siswa') {
                $insertData[$colName] = ($d['status_siswa'] !== '') ? $d['status_siswa'] : 'Aktif';
            } elseif ($colName === 'id_jenis_kelamin') {
                $insertData[$colName] = ($d['id_jenis_kelamin'] !== '') ? $d['id_jenis_kelamin'] : '0';
            } elseif ($colName === 'id_agama') {
                $insertData[$colName] = ($d['id_agama'] !== '') ? $d['id_agama'] : '0';
            } elseif ($colName === 'tanggal_lahir') {
                $insertData[$colName] = ($d['tanggal_lahir'] !== '') ? $d['tanggal_lahir'] : '0000-00-00';
            } elseif ($meta['default'] !== null) {
                continue;
            } elseif ($meta['null']) {
                continue;
            } else {
                // Kolom NOT NULL tanpa default
                if (preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|float|double)/', $meta['type'])) {
                    $insertData[$colName] = '0';
                } elseif ($meta['type'] === 'date') {
                    $insertData[$colName] = '0000-00-00';
                } else {
                    $insertData[$colName] = '';
                }
            }
        }

        $colsSql = array();
        $valsSql = array();
        foreach ($insertData as $colName => $val) {
            $colsSql[] = "`" . $colName . "`";
            $valsSql[] = "'" . mysql_real_escape_string((string)$val) . "'";
        }

        $sql = "INSERT INTO rb_siswa (" . implode(', ', $colsSql) . ") VALUES (" . implode(', ', $valsSql) . ")";
        $res = mysql_query($sql);
        if ($res) {
            $inserted++;
            $batchNisn[$nisn] = true;
            if ($nipd !== '') $batchNipd[$nipd] = true;
            // Otomatis tambahkan angkatan baru ke rb_angkatan jika belum terdaftar
            if ($angkatan !== '' && !isset($existingAngkatanMap[$angkatan])) {
                $angkEsc = mysql_real_escape_string($angkatan);
                if (mysql_query("INSERT INTO rb_angkatan (tahun_angkatan) VALUES ('" . $angkEsc . "')")) {
                    $existingAngkatanMap[$angkatan] = true;
                    $addedAngkatan[] = $angkatan;
                }
            }
        } else {
            $skipped++;
            $errors[] = "Baris {$item['excel_row']} ({$nama}): Gagal simpan DB - " . mysql_error();
        }
    }

    // Bersihkan session preview setelah selesai import
    unset($_SESSION['isb_preview_rows']);
    unset($_SESSION['isb_import_mode']);

    isb_json_out(array(
        'ok'             => true,
        'inserted'       => $inserted,
        'skipped'        => $skipped,
        'added_angkatan' => $addedAngkatan,
        'errors'         => $errors
    ));
}

isb_json_out(array('ok' => false, 'message' => 'Action tidak dikenal.'));
