<?php
// =====================================================================
// ULTRA-LIGHTWEIGHT GLOBAL SIDEBAR SEARCH ENDPOINT (PHP 5.6 compatible)
// Dirancang untuk konkurensi tinggi (10.000+ user):
//  1. SKIP_AUTO_MIGRATE => 0 query SHOW TABLES / DESCRIBE / SHOW INDEX
//  2. session_write_close() langsung => tidak mengunci file session
//  3. Minimal query length 2 karakter + limit ketat (max 6 per kategori)
//  4. Shared file cache TTL 60 detik (hasil query) & 120 detik (katalog kecil)
//     => 10.000 user cari kata sama hanya memicu 1 query DB per 60 detik
//  5. Prefix B-Tree index seek (LIKE 'q%') sebelum fallback substring
//  6. Filter ketat berdasarkan hak akses role (siswa tidak bisa cari siswa lain)
// =====================================================================

define('SKIP_AUTO_MIGRATE', true);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
@session_start();

$level = isset($_SESSION['level']) ? (string)$_SESSION['level'] : '';
$user_id = isset($_SESSION['id']) ? trim((string)$_SESSION['id']) : '';
$is_kurikulum = !empty($_SESSION['is_kurikulum']);
$is_mutu = !empty($_SESSION['is_penjamin_mutu']);
$is_bk = !empty($_SESSION['is_bk']);
$is_kesiswaan = !empty($_SESSION['is_kesiswaan']);

// Lepas lock session sesegera mungkin agar request paralel tidak saling antre
@session_write_close();

if ($level === '' || $user_id === '') {
    http_response_code(401);
    echo json_encode(array('ok' => false, 'items' => array()));
    exit;
}

$q_raw = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$q_raw = preg_replace('/\s+/', ' ', $q_raw);
if (strlen($q_raw) > 60) {
    $q_raw = substr($q_raw, 0, 60);
}
if (strlen($q_raw) < 2) {
    echo json_encode(array('ok' => true, 'q' => $q_raw, 'items' => array('siswa' => array(), 'guru' => array(), 'kelas' => array(), 'mapel' => array()), 'cached' => true));
    exit;
}

// Tentukan scope akses cache (aman antar-role)
$is_admin_scope = ($level === 'superuser' || $level === 'admin' || $is_mutu);
$is_staff_scope = ($is_admin_scope || $is_kurikulum || $is_bk || $is_kesiswaan || $level === 'kepala' || $level === 'guru');
$scope_key = ($level === 'siswa') ? 'siswa' : ($is_admin_scope ? 'admin' : 'staff');

$q_norm = strtolower($q_raw);
$cache_dir = rtrim(sys_get_temp_dir(), '/\\') . '/lms_gs_cache';
if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0775, true);
}

// 1. Cek cache hasil query (TTL 60 detik) — 0 koneksi DB bila cache hit!
$res_cache_file = $cache_dir . '/q_' . $scope_key . '_' . md5($q_norm) . '.json';
if (is_file($res_cache_file) && (time() - @filemtime($res_cache_file)) < 60) {
    $cached_json = @file_get_contents($res_cache_file);
    if ($cached_json !== false && $cached_json !== '') {
        header('Cache-Control: private, max-age=30');
        header('X-Search-Cache: HIT');
        echo $cached_json;
        exit;
    }
}

// Koneksi DB hanya dibuka bila cache MISS
require_once __DIR__ . '/config/koneksi.php';

function gs_utf8($s) {
    $s = trim((string)$s);
    if ($s === '') return '';
    if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
        return utf8_encode($s);
    }
    return $s;
}

function gs_escape_like($s) {
    $s = str_replace(array('\\', '%', '_'), array('\\\\', '\%', '\_'), $s);
    return mysql_real_escape_string($s);
}

// 2. Katalog kecil (guru, kelas, mapel) di-cache bersama selama 120 detik
//    Sehingga 3 tabel ini hampir tidak pernah disentuh DB sama sekali
$cat_cache_file = $cache_dir . '/catalog_v1.json';
$catalog = null;
if (is_file($cat_cache_file) && (time() - @filemtime($cat_cache_file)) < 120) {
    $raw_cat = @file_get_contents($cat_cache_file);
    if ($raw_cat) {
        $catalog = @json_decode($raw_cat, true);
    }
}
if (!is_array($catalog)) {
    $catalog = array('guru' => array(), 'kelas' => array(), 'mapel' => array());

    $qg = mysql_query("SELECT nip, nama_guru FROM rb_guru ORDER BY nama_guru ASC");
    if ($qg) {
        while ($r = mysql_fetch_assoc($qg)) {
            $catalog['guru'][] = array('id' => gs_utf8($r['nip']), 'nama' => gs_utf8($r['nama_guru']));
        }
    }
    $qk = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
    if ($qk) {
        while ($r = mysql_fetch_assoc($qk)) {
            $catalog['kelas'][] = array('id' => gs_utf8($r['kode_kelas']), 'nama' => gs_utf8($r['nama_kelas']));
        }
    }
    $qm = mysql_query("SELECT kode_pelajaran, namamatapelajaran, tingkat FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
    if ($qm) {
        while ($r = mysql_fetch_assoc($qm)) {
            $catalog['mapel'][] = array('id' => gs_utf8($r['kode_pelajaran']), 'nama' => gs_utf8($r['namamatapelajaran']), 'tingkat' => gs_utf8($r['tingkat']));
        }
    }
    @file_put_contents($cat_cache_file, json_encode($catalog), LOCK_EX);
}

$kelas_name_map = array();
foreach ($catalog['kelas'] as $ck) {
    $kelas_name_map[$ck['id']] = $ck['nama'];
}

$items = array(
    'siswa' => array(),
    'guru'  => array(),
    'kelas' => array(),
    'mapel' => array()
);

// 3. Filter katalog kecil di memori PHP (O(N) ~ 120 item = < 0.05 ms!)
$max_per_cat = 6;
foreach ($catalog['kelas'] as $ck) {
    if (count($items['kelas']) >= $max_per_cat) break;
    if (stripos($ck['nama'], $q_norm) !== false || stripos($ck['id'], $q_norm) !== false) {
        $url = $is_admin_scope
            ? 'index.php?view=rekapabsensiswa&kelas=' . urlencode($ck['id'])
            : ($is_staff_scope ? 'index.php?view=rekapabsensiswa&kelas=' . urlencode($ck['id']) : 'index.php?view=home');
        $items['kelas'][] = array(
            'title' => $ck['nama'],
            'sub'   => 'Kode: ' . $ck['id'],
            'url'   => $url
        );
    }
}

foreach ($catalog['mapel'] as $cm) {
    if (count($items['mapel']) >= $max_per_cat) break;
    if (stripos($cm['nama'], $q_norm) !== false || stripos($cm['id'], $q_norm) !== false) {
        $url = $is_admin_scope ? 'index.php?view=matapelajaran' : ($is_staff_scope ? 'index.php?view=jadwalpelajaran' : 'index.php?view=home');
        $items['mapel'][] = array(
            'title' => $cm['nama'],
            'sub'   => ($cm['tingkat'] !== '' ? 'Tingkat ' . $cm['tingkat'] . ' · ' : '') . 'Kode: ' . $cm['id'],
            'url'   => $url
        );
    }
}

if ($is_staff_scope) {
    foreach ($catalog['guru'] as $cg) {
        if (count($items['guru']) >= $max_per_cat) break;
        if (stripos($cg['nama'], $q_norm) !== false || stripos($cg['id'], $q_norm) !== false) {
            $items['guru'][] = array(
                'title' => $cg['nama'],
                'sub'   => 'NIP: ' . $cg['id'],
                'url'   => 'index.php?view=guru&act=detailguru&id=' . urlencode($cg['id'])
            );
        }
    }

    // 4. Cari siswa (HANYA staf/guru/kurikulum/admin/kepsek — privasi siswa terjaga)
    //    Gunakan B-Tree prefix seek terlebih dahulu, fallback substring hanya bila hasil < 4
    $q_like = gs_escape_like($q_raw);
    $is_numeric_q = preg_match('/^[0-9.]+$/', $q_raw);
    $seen_ids = array();

    if ($is_numeric_q) {
        $sql_sw = "SELECT id_siswa, nisn, nipd, nama, kode_kelas
                   FROM rb_siswa
                   WHERE status_siswa = 'Aktif'
                     AND (nisn LIKE '{$q_like}%' OR nipd LIKE '{$q_like}%')
                   LIMIT $max_per_cat";
        $qs = mysql_query($sql_sw);
        if ($qs) {
            while ($r = mysql_fetch_assoc($qs)) {
                $sid = (string)$r['id_siswa'];
                $seen_ids[$sid] = true;
                $kn = isset($kelas_name_map[$r['kode_kelas']]) ? $kelas_name_map[$r['kode_kelas']] : $r['kode_kelas'];
                $items['siswa'][] = array(
                    'title' => gs_utf8($r['nama']),
                    'sub'   => trim($kn . ' · NISN: ' . gs_utf8($r['nisn'])),
                    'url'   => 'index.php?view=siswa&act=detailsiswa&id=' . urlencode($sid)
                );
            }
        }
    } else {
        // Tahap A: Prefix index seek (cepat, pakai idx_gs_siswa_nama)
        $sql_sw_pre = "SELECT id_siswa, nisn, nama, kode_kelas
                       FROM rb_siswa
                       WHERE status_siswa = 'Aktif'
                         AND nama LIKE '{$q_like}%'
                       ORDER BY nama ASC
                       LIMIT $max_per_cat";
        $qs = mysql_query($sql_sw_pre);
        if ($qs) {
            while ($r = mysql_fetch_assoc($qs)) {
                $sid = (string)$r['id_siswa'];
                $seen_ids[$sid] = true;
                $kn = isset($kelas_name_map[$r['kode_kelas']]) ? $kelas_name_map[$r['kode_kelas']] : $r['kode_kelas'];
                $items['siswa'][] = array(
                    'title' => gs_utf8($r['nama']),
                    'sub'   => trim($kn . ' · NISN: ' . gs_utf8($r['nisn'])),
                    'url'   => 'index.php?view=siswa&act=detailsiswa&id=' . urlencode($sid)
                );
            }
        }

        // Tahap B: Substring fallback hanya bila hasil prefix < 4 (untuk nama belakang, misal "yunus")
        if (count($items['siswa']) < 4 && strlen($q_raw) >= 3) {
            $need = $max_per_cat - count($items['siswa']);
            $sql_sw_sub = "SELECT id_siswa, nisn, nama, kode_kelas
                           FROM rb_siswa
                           WHERE status_siswa = 'Aktif'
                             AND nama LIKE '%{$q_like}%'
                           ORDER BY nama ASC
                           LIMIT " . ($need + count($seen_ids));
            $qs2 = mysql_query($sql_sw_sub);
            if ($qs2) {
                while ($r = mysql_fetch_assoc($qs2)) {
                    $sid = (string)$r['id_siswa'];
                    if (isset($seen_ids[$sid])) continue;
                    $seen_ids[$sid] = true;
                    $kn = isset($kelas_name_map[$r['kode_kelas']]) ? $kelas_name_map[$r['kode_kelas']] : $r['kode_kelas'];
                    $items['siswa'][] = array(
                        'title' => gs_utf8($r['nama']),
                        'sub'   => trim($kn . ' · NISN: ' . gs_utf8($r['nisn'])),
                        'url'   => 'index.php?view=siswa&act=detailsiswa&id=' . urlencode($sid)
                    );
                    if (count($items['siswa']) >= $max_per_cat) break;
                }
            }
        }
    }
}

$payload = json_encode(array(
    'ok'     => true,
    'q'      => $q_raw,
    'items'  => $items,
    'cached' => false
));

// Simpan ke cache bersama selama 60 detik
if ($payload !== false) {
    @file_put_contents($res_cache_file, $payload, LOCK_EX);
}

// Garbage collection oportunistik super jarang (~1 dari 500 request) agar /tmp tidak menumpuk
if (mt_rand(1, 500) === 1) {
    $now = time();
    $files = @glob($cache_dir . '/q_*.json');
    if (is_array($files)) {
        foreach ($files as $f) {
            if (($now - @filemtime($f)) > 300) {
                @unlink($f);
            }
        }
    }
}

header('Cache-Control: private, max-age=30');
header('X-Search-Cache: MISS');
echo $payload;

