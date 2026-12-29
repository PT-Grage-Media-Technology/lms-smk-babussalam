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

function ipk_json_out($data) {
    echo json_encode($data);
    exit;
}

function ipk_norm_str($str) {
    $s = strtolower(trim((string)$str));
    $s = preg_replace('/\s+/', ' ', $s);
    return $s;
}

function ipk_norm_name($str) {
    $s = strtolower(trim((string)$str));
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

function ipk_norm_digits($str) {
    return preg_replace('/[^0-9]/', '', trim((string)$str));
}

function ipk_name_similarity($a, $b) {
    $na = ipk_norm_name($a);
    $nb = ipk_norm_name($b);
    if ($na === '' || $nb === '') return 0;
    if ($na === $nb) return 100;
    $pct = 0;
    similar_text($na, $nb, $pct);
    return round($pct, 1);
}

function ipk_find_typo_candidate($excelNama, $allRecords) {
    $nmNorm = ipk_norm_name($excelNama);
    if ($nmNorm === '') return null;

    $bestActive = null;
    $bestActiveScore = 0;
    $bestAny = null;
    $bestAnyScore = 0;

    foreach ($allRecords as $rec) {
        $sim = ipk_name_similarity($excelNama, $rec['nama']);
        if ($sim < 80) continue;

        if ($rec['status_siswa'] === 'Aktif') {
            if ($sim > $bestActiveScore) {
                $bestActiveScore = $sim;
                $bestActive = array('rec' => $rec, 'score' => $sim);
            }
        }
        if ($sim > $bestAnyScore) {
            $bestAnyScore = $sim;
            $bestAny = array('rec' => $rec, 'score' => $sim);
        }
    }

    return $bestActive ? $bestActive : $bestAny;
}

function ipk_norm_class_tokens($str) {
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

function ipk_get_tingkat_angka($nama_kelas) {
    $nama = trim((string)$nama_kelas);
    if (preg_match('/^XII\b/i', $nama) || preg_match('/^12\b/', $nama)) return 12;
    if (preg_match('/^XI\b/i', $nama) || preg_match('/^11\b/', $nama)) return 11;
    if (preg_match('/^X\b/i', $nama) || preg_match('/^10\b/', $nama)) return 10;
    return 0;
}

function ipk_determine_status($nama_asal, $nama_tujuan) {
    $t_asal = ipk_get_tingkat_angka($nama_asal);
    $t_tujuan = ipk_get_tingkat_angka($nama_tujuan);
    if ($t_asal > 0 && $t_tujuan > 0) {
        if ($t_tujuan == $t_asal) return 'Pindah';
        if ($t_tujuan > $t_asal) return 'Naik Kelas';
        return 'Tinggal Kelas';
    }
    return 'Pindah';
}

function ipk_get_lms_classes() {
    $list = array();
    $q = mysql_query("SELECT kode_kelas, nama_kelas, kode_jurusan FROM rb_kelas ORDER BY nama_kelas ASC");
    if ($q) {
        while ($r = mysql_fetch_assoc($q)) {
            $list[] = array(
                'kode_kelas'   => $r['kode_kelas'],
                'nama_kelas'   => $r['nama_kelas'],
                'kode_jurusan' => $r['kode_jurusan'],
                'norm'         => ipk_norm_class_tokens($r['nama_kelas'])
            );
        }
    }
    return $list;
}

function ipk_match_class($sheetName, $rowClassText, $lmsClasses) {
    $candidates = array();
    if (trim($rowClassText) !== '') {
        $candidates[] = ipk_norm_class_tokens($rowClassText);
    }
    if (trim($sheetName) !== '') {
        $candidates[] = ipk_norm_class_tokens($sheetName);
    }
    foreach ($candidates as $cand) {
        if ($cand === '') continue;
        foreach ($lmsClasses as $c) {
            if ($c['norm'] === $cand || strtoupper(trim($c['kode_kelas'])) === $cand) {
                return $c['kode_kelas'];
            }
        }
        foreach ($lmsClasses as $c) {
            if (strpos($c['norm'], $cand) !== false || strpos($cand, $c['norm']) !== false) {
                return $c['kode_kelas'];
            }
        }
    }
    return '';
}

function ipk_guess_key_field($headerLabel) {
    $h = ipk_norm_str($headerLabel);
    $h = preg_replace('/[^a-z0-9\s\-\/]/', '', $h);
    $h = preg_replace('/\s+/', ' ', $h);
    $map = array(
        'no'                 => 'no',
        'no urut'            => 'no',
        'nomor'              => 'no',
        'nipd'               => 'nipd',
        'nis'                => 'nipd',
        'no induk'           => 'nipd',
        'nisn'               => 'nisn',
        'nama'               => 'nama',
        'nama siswa'         => 'nama',
        'nama lengkap'       => 'nama',
        'nama peserta didik' => 'nama',
        'kelas'              => 'kelas',
        'rombel'             => 'kelas',
    );
    return isset($map[$h]) ? $map[$h] : '';
}

function ipk_parse_sheet_structure($rows) {
    $maxScan = min(15, count($rows));
    $detectedClassText = '';
    $headerRowIdx = -1;
    $fallbackNamaRowIdx = -1;

    for ($i = 0; $i < $maxScan; $i++) {
        $row = $rows[$i];
        $rowJoined = '';
        $hasNama = false;
        $hasKey = false;
        $hasNoOrJk = false;
        foreach ($row as $cell) {
            $c = trim((string)$cell);
            if ($c === '') continue;
            $rowJoined .= ' ' . $c;
            $cl = strtolower(preg_replace('/\s+/', ' ', $c));
            if ($cl === 'nama' || $cl === 'nama siswa' || $cl === 'nama lengkap' || $cl === 'nama peserta didik') $hasNama = true;
            if ($cl === 'nisn' || $cl === 'nipd' || $cl === 'nis') $hasKey = true;
            if ($cl === 'no' || $cl === 'no.' || $cl === 'l/p' || $cl === 'jk' || $cl === 'jenis kelamin') $hasNoOrJk = true;
        }
        if ($detectedClassText === '' && preg_match('/KELAS\s*[:\-]\s*(.+)/i', $rowJoined, $m)) {
            $detectedClassText = trim($m[1]);
        }
        if ($headerRowIdx === -1 && $hasNama && $hasKey) {
            $headerRowIdx = $i;
        }
        if ($fallbackNamaRowIdx === -1 && $hasNama && $hasNoOrJk) {
            $fallbackNamaRowIdx = $i;
        }
    }

    if ($headerRowIdx === -1 && $fallbackNamaRowIdx !== -1) {
        $headerRowIdx = $fallbackNamaRowIdx;
    }

    if ($headerRowIdx === -1) {
        return array(
            'valid'      => false,
            'class_text' => $detectedClassText,
            'header_row' => -1,
            'col_no'     => -1,
            'col_nama'   => -1,
            'col_nisn'   => -1,
            'col_nipd'   => -1,
            'col_kelas'  => -1,
            'data_rows'  => array(),
            'row_count'  => 0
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
    $colNo = -1; $colNama = -1; $colNisn = -1; $colNipd = -1; $colKelas = -1;

    for ($c = 0; $c < $colCount; $c++) {
        $h1 = isset($row1[$c]) ? trim((string)$row1[$c]) : '';
        $h2 = ($isTwoRowHeader && isset($row2[$c])) ? trim((string)$row2[$c]) : '';
        $field = ipk_guess_key_field($h1 !== '' ? $h1 : $h2);
        if ($field === 'no' && $colNo === -1) $colNo = $c;
        if ($field === 'nama' && $colNama === -1) $colNama = $c;
        if ($field === 'nisn' && $colNisn === -1) $colNisn = $c;
        if ($field === 'nipd' && $colNipd === -1) $colNipd = $c;
        if ($field === 'kelas' && $colKelas === -1) $colKelas = $c;
    }

    $hasKeyCols = ($colNisn >= 0 || $colNipd >= 0);
    $dataStart = $isTwoRowHeader ? ($headerRowIdx + 2) : ($headerRowIdx + 1);
    $dataRows = array();
    for ($r = $dataStart; $r < count($rows); $r++) {
        $row = $rows[$r];
        $noVal    = ($colNo >= 0 && isset($row[$colNo])) ? trim((string)$row[$colNo]) : '';
        $namaVal  = ($colNama >= 0 && isset($row[$colNama])) ? trim((string)$row[$colNama]) : '';
        $nisnVal  = ($colNisn >= 0 && isset($row[$colNisn])) ? trim((string)$row[$colNisn]) : '';
        $nipdVal  = ($colNipd >= 0 && isset($row[$colNipd])) ? trim((string)$row[$colNipd]) : '';
        $kelasVal = ($colKelas >= 0 && isset($row[$colKelas])) ? trim((string)$row[$colKelas]) : '';

        if ($namaVal === '' && $nisnVal === '' && $nipdVal === '') continue;
        if (preg_match('/^jumlah\s*(siswa|total|laki|perempuan|prempuan|:)?/i', $namaVal)) continue;
        if (preg_match('/^(laki[\s\-]?laki|perempuan|wali kelas|kepala sekolah|mengetahui|losari|catatan|keterangan)/i', $namaVal)) continue;
        if (!$hasKeyCols) {
            // Untuk format absen (tanpa NISN/NIPD): wajib memiliki nama siswa dan nomor urut angka jika kolom NO ada
            if ($namaVal === '') continue;
            if ($colNo >= 0 && !preg_match('/^\d+$/', $noVal)) continue;
        } else {
            if ($nisnVal === '' && $nipdVal === '' && strpos($namaVal, ':') !== false) continue;
        }

        $dataRows[] = array(
            'excel_row' => $r + 1,
            'nama'      => $namaVal,
            'nisn'      => ipk_norm_digits($nisnVal),
            'nipd'      => preg_replace('/\s+/', '', $nipdVal),
            'kelas'     => $kelasVal
        );
    }

    return array(
        'valid'      => true,
        'class_text' => $detectedClassText,
        'header_row' => $headerRowIdx + 1,
        'col_no'     => $colNo,
        'col_nama'   => $colNama,
        'col_nisn'   => $colNisn,
        'col_nipd'   => $colNipd,
        'col_kelas'  => $colKelas,
        'data_rows'  => $dataRows,
        'row_count'  => count($dataRows)
    );
}

// ================= ACTION DISPATCHER =================

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// ---------------- ACTION 1: PARSE ----------------
if ($action === 'parse') {
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        ipk_json_out(array('ok' => false, 'message' => 'Gagal mengupload file Excel. Pastikan file dipilih.'));
    }

    $origName = $_FILES['excel_file']['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') {
        ipk_json_out(array('ok' => false, 'message' => 'Format file harus .xlsx (Excel 2007+).'));
    }

    $token = 'ipk_' . md5(uniqid('', true) . $origName);
    $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $token . '.xlsx';
    if (!move_uploaded_file($_FILES['excel_file']['tmp_name'], $tmpPath)) {
        ipk_json_out(array('ok' => false, 'message' => 'Gagal menyimpan file sementara di server.'));
    }

    $xlsx = \Shuchkin\SimpleXLSX::parse($tmpPath);
    if (!$xlsx) {
        @unlink($tmpPath);
        ipk_json_out(array('ok' => false, 'message' => 'File Excel tidak dapat dibaca: ' . \Shuchkin\SimpleXLSX::parseError()));
    }

    $lmsClasses = ipk_get_lms_classes();
    $sheetNames = $xlsx->sheetNames();
    $sheetsOut = array();

    foreach ($sheetNames as $idx => $sName) {
        $rows = $xlsx->rows($idx);
        $parsed = ipk_parse_sheet_structure($rows);
        $matchedKode = ipk_match_class($sName, $parsed['class_text'], $lmsClasses);

        $sheetsOut[] = array(
            'index'         => $idx,
            'name'          => $sName,
            'valid'         => $parsed['valid'],
            'class_text'    => $parsed['class_text'],
            'header_row'    => $parsed['header_row'],
            'row_count'     => $parsed['row_count'],
            'matched_kelas' => $matchedKode,
            'has_col_kelas' => ($parsed['col_kelas'] >= 0),
            'has_col_nisn'  => ($parsed['col_nisn'] >= 0),
            'has_col_nipd'  => ($parsed['col_nipd'] >= 0)
        );
    }

    ipk_json_out(array(
        'ok'          => true,
        'token'       => $token,
        'filename'    => $origName,
        'sheets'      => $sheetsOut,
        'lms_classes' => $lmsClasses
    ));
}

// ---------------- ACTION 2 & 3: PREVIEW / APPLY ----------------
if ($action === 'preview' || $action === 'apply') {
    $token = isset($_POST['token']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['token']) : '';
    if ($token === '' || strpos($token, 'ipk_') !== 0) {
        ipk_json_out(array('ok' => false, 'message' => 'Token file tidak valid. Silakan upload ulang file Excel.'));
    }

    $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $token . '.xlsx';
    if (!file_exists($tmpPath)) {
        ipk_json_out(array('ok' => false, 'message' => 'File Excel sementara sudah kadaluarsa. Silakan upload ulang.'));
    }

    $xlsx = \Shuchkin\SimpleXLSX::parse($tmpPath);
    if (!$xlsx) {
        ipk_json_out(array('ok' => false, 'message' => 'Gagal membaca ulang file Excel: ' . \Shuchkin\SimpleXLSX::parseError()));
    }

    $sheetMapRaw = isset($_POST['sheet_map']) ? $_POST['sheet_map'] : '{}';
    $sheetMap = json_decode($sheetMapRaw, true);
    if (!is_array($sheetMap) || empty($sheetMap)) {
        ipk_json_out(array('ok' => false, 'message' => 'Pilih minimal satu sheet kelas terlebih dahulu.'));
    }

    $matchKey = isset($_POST['match_key']) ? $_POST['match_key'] : 'nisn';
    if (!in_array($matchKey, array('nisn', 'nipd', 'nama'))) {
        $matchKey = 'nisn';
    }

    // Load LMS classes map
    $lmsClasses = ipk_get_lms_classes();
    $classInfoByKode = array();
    foreach ($lmsClasses as $c) {
        $classInfoByKode[$c['kode_kelas']] = $c;
    }

    // Load ALL students from rb_siswa for fast in-memory matching
    $byNisn = array();
    $byNipd = array();
    $byNama = array();
    $allStudentsList = array();
    $allActiveByKelas = array();

    $qAll = mysql_query("
        SELECT s.id_siswa, s.nisn, s.nipd, s.nama, s.kode_kelas, s.kode_jurusan, s.status_siswa, k.nama_kelas
        FROM rb_siswa s
        LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas
    ");
    if ($qAll) {
        while ($r = mysql_fetch_assoc($qAll)) {
            $nisnClean = ipk_norm_digits($r['nisn']);
            $nipdClean = preg_replace('/\s+/', '', trim((string)$r['nipd']));
            $namaNorm  = ipk_norm_name($r['nama']);

            $rec = array(
                'id_siswa'     => (int)$r['id_siswa'],
                'nisn'         => (string)$r['nisn'],
                'nipd'         => (string)$r['nipd'],
                'nama'         => (string)$r['nama'],
                'kode_kelas'   => (string)$r['kode_kelas'],
                'nama_kelas'   => $r['nama_kelas'] ? (string)$r['nama_kelas'] : (string)$r['kode_kelas'],
                'kode_jurusan' => (string)$r['kode_jurusan'],
                'status_siswa' => (string)$r['status_siswa']
            );
            $allStudentsList[] = $rec;

            if ($nisnClean !== '') {
                if (!isset($byNisn[$nisnClean])) $byNisn[$nisnClean] = array();
                $byNisn[$nisnClean][] = $rec;
            }
            if ($nipdClean !== '') {
                if (!isset($byNipd[$nipdClean])) $byNipd[$nipdClean] = array();
                $byNipd[$nipdClean][] = $rec;
            }
            if ($namaNorm !== '') {
                if (!isset($byNama[$namaNorm])) $byNama[$namaNorm] = array();
                $byNama[$namaNorm][] = $rec;
            }
            if ($r['status_siswa'] === 'Aktif' && $r['kode_kelas'] !== '') {
                if (!isset($allActiveByKelas[$r['kode_kelas']])) $allActiveByKelas[$r['kode_kelas']] = array();
                $allActiveByKelas[$r['kode_kelas']][$r['id_siswa']] = $rec;
            }
        }
    }

    // Selected IDs filter for apply
    $selectedSet = null;
    if ($action === 'apply' && isset($_POST['selected_ids']) && $_POST['selected_ids'] !== '') {
        $selArr = json_decode($_POST['selected_ids'], true);
        if (is_array($selArr)) {
            $selectedSet = array();
            foreach ($selArr as $sid) {
                $selectedSet[(int)$sid] = true;
            }
        }
    }

    $toMove = array();
    $alreadySame = array();
    $unmatchedExcel = array();
    $matchedStudentIds = array();
    $selectedKelasList = array();
    $seenTargetByStudent = array();

    $sheetNames = $xlsx->sheetNames();
    foreach ($sheetMap as $sheetIdxStr => $targetKodeKelas) {
        $sIdx = (int)$sheetIdxStr;
        $targetKodeKelas = trim((string)$targetKodeKelas);
        if ($targetKodeKelas === '' || !isset($classInfoByKode[$targetKodeKelas])) continue;
        $selectedKelasList[$targetKodeKelas] = true;

        $rows = $xlsx->rows($sIdx);
        $parsed = ipk_parse_sheet_structure($rows);
        if (!$parsed['valid']) continue;

        $sheetTitle = isset($sheetNames[$sIdx]) ? $sheetNames[$sIdx] : ('Sheet ' . ($sIdx + 1));

        foreach ($parsed['data_rows'] as $er) {
            // Gunakan kolom kelas per baris jika ada dan cocok, selain itu gunakan mapping sheet
            $rowTargetKode = $targetKodeKelas;
            if ($er['kelas'] !== '') {
                $maybeKode = ipk_match_class($er['kelas'], $er['kelas'], $lmsClasses);
                if ($maybeKode !== '') {
                    $rowTargetKode = $maybeKode;
                }
            }
            $targetInfo = $classInfoByKode[$rowTargetKode];

            // Cari siswa di LMS
            $candidates = array();
            if ($matchKey === 'nisn' && $er['nisn'] !== '' && isset($byNisn[$er['nisn']])) {
                $candidates = $byNisn[$er['nisn']];
            } elseif ($matchKey === 'nipd' && $er['nipd'] !== '' && isset($byNipd[$er['nipd']])) {
                $candidates = $byNipd[$er['nipd']];
            } elseif ($matchKey === 'nama') {
                $nm = ipk_norm_name($er['nama']);
                if ($nm !== '' && isset($byNama[$nm])) {
                    $candidates = $byNama[$nm];
                }
            }

            // Fallback: pilih siswa Aktif jika ada duplikat
            $matched = null;
            $matchType = 'exact';
            $matchScore = 100;
            if (count($candidates) === 1) {
                $matched = $candidates[0];
            } elseif (count($candidates) > 1) {
                foreach ($candidates as $cand) {
                    if ($cand['status_siswa'] === 'Aktif') {
                        $matched = $cand;
                        break;
                    }
                }
                if (!$matched) $matched = $candidates[0];
            }

            // Fallback typo nama siswa (contoh: ADI FRAYITNO <-> ADI PRAYITNO)
            if (!$matched && $matchKey === 'nama' && $er['nama'] !== '') {
                $typo = ipk_find_typo_candidate($er['nama'], $allStudentsList);
                if ($typo) {
                    $matched = $typo['rec'];
                    $matchType = 'typo';
                    $matchScore = $typo['score'];
                }
            }

            if (!$matched) {
                $unmatchedExcel[] = array(
                    'sheet'      => $sheetTitle,
                    'excel_row'  => $er['excel_row'],
                    'nisn'       => $er['nisn'],
                    'nipd'       => $er['nipd'],
                    'nama'       => $er['nama'],
                    'target_kelas_nama' => $targetInfo['nama_kelas']
                );
                continue;
            }

            $sid = $matched['id_siswa'];
            $matchedStudentIds[$sid] = true;

            // Cegah duplikasi siswa sama dari 2 baris Excel berbeda
            if (isset($seenTargetByStudent[$sid])) {
                continue;
            }
            $seenTargetByStudent[$sid] = $rowTargetKode;

            if ($matched['kode_kelas'] === $rowTargetKode) {
                $alreadySame[] = array(
                    'id_siswa'     => $sid,
                    'nisn'         => $matched['nisn'],
                    'nipd'         => $matched['nipd'],
                    'nama'         => $matched['nama'],
                    'excel_nama'   => $er['nama'],
                    'match_type'   => $matchType,
                    'match_score'  => $matchScore,
                    'kelas_nama'   => $matched['nama_kelas'],
                    'status_siswa' => $matched['status_siswa'],
                    'sheet'        => $sheetTitle
                );
            } else {
                $statusAksi = ipk_determine_status($matched['nama_kelas'], $targetInfo['nama_kelas']);
                $toMove[] = array(
                    'id_siswa'          => $sid,
                    'nisn'              => $matched['nisn'],
                    'nipd'              => $matched['nipd'],
                    'nama'              => $matched['nama'],
                    'excel_nama'        => $er['nama'],
                    'match_type'        => $matchType,
                    'match_score'       => $matchScore,
                    'status_siswa'      => $matched['status_siswa'],
                    'kode_kelas_asal'   => $matched['kode_kelas'],
                    'nama_kelas_asal'   => $matched['nama_kelas'],
                    'kode_kelas_tujuan' => $rowTargetKode,
                    'nama_kelas_tujuan' => $targetInfo['nama_kelas'],
                    'jurusan_tujuan'    => $targetInfo['kode_jurusan'],
                    'status_aksi'       => $statusAksi,
                    'sheet'             => $sheetTitle,
                    'excel_row'         => $er['excel_row']
                );
            }
        }
    }

    // Siswa Aktif di kelas LMS yang dipilih tetapi tidak muncul di file Excel
    $onlyInLms = array();
    foreach (array_keys($selectedKelasList) as $kKode) {
        if (!isset($allActiveByKelas[$kKode])) continue;
        foreach ($allActiveByKelas[$kKode] as $sid => $rec) {
            if (!isset($matchedStudentIds[$sid])) {
                $onlyInLms[] = array(
                    'id_siswa'   => $sid,
                    'nisn'       => $rec['nisn'],
                    'nipd'       => $rec['nipd'],
                    'nama'       => $rec['nama'],
                    'kelas_nama' => $rec['nama_kelas']
                );
            }
        }
    }

    if ($action === 'preview') {
        ipk_json_out(array(
            'ok' => true,
            'summary' => array(
                'move_count'      => count($toMove),
                'same_count'      => count($alreadySame),
                'unmatched_excel' => count($unmatchedExcel),
                'only_in_lms'     => count($onlyInLms)
            ),
            'to_move'         => $toMove,
            'already_same'    => $alreadySame,
            'unmatched_excel' => $unmatchedExcel,
            'only_in_lms'     => $onlyInLms
        ));
    }

    // ---------------- ACTION 3: APPLY ----------------
    if ($action === 'apply') {
        $userAkses = isset($_SESSION['id']) ? $_SESSION['id'] : 'System';

        if (file_exists(__DIR__ . '/arsip/proses_kenaikan_kelas.php')) {
            include_once __DIR__ . '/arsip/proses_kenaikan_kelas.php';
        }

        $moved = 0;
        $archived = 0;
        $skipped = 0;
        $failed = 0;
        $errors = array();

        foreach ($toMove as $item) {
            $sid = (int)$item['id_siswa'];
            if ($selectedSet !== null && !isset($selectedSet[$sid])) {
                $skipped++;
                continue;
            }

            $nisnEsc = mysql_real_escape_string($item['nisn']);
            $tujuanEsc = mysql_real_escape_string($item['kode_kelas_tujuan']);
            $jurEsc = mysql_real_escape_string($item['jurusan_tujuan']);

            if (function_exists('arsipkan_siswa')) {
                $resArsip = arsipkan_siswa($nisnEsc, $userAkses, $item['status_aksi'], $tujuanEsc);
                if (is_array($resArsip) && !empty($resArsip['sukses'])) {
                    $archived++;
                }
            }

            $sqlUpd = "UPDATE rb_siswa SET kode_kelas='$tujuanEsc', kode_jurusan='$jurEsc' WHERE id_siswa='$sid'";
            if (mysql_query($sqlUpd)) {
                $moved++;
            } else {
                $failed++;
                $errors[] = $item['nama'] . ' (' . $item['nisn'] . '): ' . mysql_error();
            }
        }

        ipk_json_out(array(
            'ok'       => true,
            'moved'    => $moved,
            'archived' => $archived,
            'skipped'  => $skipped,
            'failed'   => $failed,
            'errors'   => $errors
        ));
    }
}

ipk_json_out(array('ok' => false, 'message' => 'Action tidak dikenali.'));
