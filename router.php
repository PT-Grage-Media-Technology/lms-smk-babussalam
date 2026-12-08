<?php
/**
 * Router Script untuk PHP Built-in Server (php -S)
 * Kompatibel penuh dengan PHP 5.6 & PHP 7/8
 */

$request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
$uri_path = parse_url($request_uri, PHP_URL_PATH);
$uri = urldecode($uri_path ? $uri_path : '');

// 1. Folder upload/media yang harus dilindungi dari script berbahaya
$protected_dirs = array(
    '/files/',
    '/foto_pegawai/',
    '/foto_siswa/',
    '/foto_agenda/',
    '/bukti_tidak_hadir/',
    '/buku_induk/'
);

// 2. Ekstensi terlarang (script eksekusi, webshell, database dump, backup)
$forbidden_pattern = '/\.(php[0-9]?|phtml|phar|inc|sh|bash|py|pl|cgi|asp|aspx|jsp|exe|bat|cmd|vbs|ps1|sql|db|sqlite|bak|old|swp|env|ini|conf|log|git|yml|yaml|htaccess|htpasswd)$/i';

// Gunakan DOCUMENT_ROOT jika tersedia (agar aman meski router dipanggil dari path berbeda)
$doc_root = (!empty($_SERVER['DOCUMENT_ROOT']) && is_dir($_SERVER['DOCUMENT_ROOT']))
    ? rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')
    : __DIR__;

// 3. Cek apakah ada upaya akses ke file terlarang di folder proteksi
$is_protected_dir = false;
foreach ($protected_dirs as $dir) {
    if (stripos($uri, $dir) === 0) {
        $is_protected_dir = true;
        if (preg_match($forbidden_pattern, $uri)) {
            $blocked_file = file_exists($doc_root . '/blocked.php') ? $doc_root . '/blocked.php' : __DIR__ . '/blocked.php';
            require $blocked_file;
            exit;
        }
    }
}

// 4. Jika mengakses file yang ada fisiknya (PHP legal di luar folder proteksi, gambar, pdf, doc, css, js)
// Return false agar PHP built-in server mengeksekusi dengan working directory & SCRIPT_NAME yang tepat (termasuk subfolder seperti /print_raport/ dan /absensi/)
$full_path = $doc_root . $uri;
if ($uri !== '' && $uri !== '/' && file_exists($full_path) && !is_dir($full_path)) {
    return false;
}

// 4b. Jika file di dalam folder upload/media tidak ditemukan, kembalikan 404 (jangan tampilkan index.php polos)
if ($is_protected_dir) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found: File tidak ditemukan.';
    exit;
}

// 5. Default fallback
if (file_exists($doc_root . '/index.php')) {
    require $doc_root . '/index.php';
    exit;
}
