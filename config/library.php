<?php
//date_default_timezone_set('Asia/Jakarta'); // PHP 6 mengharuskan penyebutan timezone.
$seminggu = array("Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu");
$hari = date("w");
$hari_ini = $seminggu[$hari];

$tgl_sekarang = date("Ymd");
$tgl_cetak = date("j F Y");
$tgl_skrg     = date("d");
$bln_sekarang = date("m");
$thn_sekarang = date("Y");
$jam_sekarang = date("H:i:s");

$nama_bln=array(1=> "Januari", "Februari", "Maret", "April", "Mei", 
                    "Juni", "Juli", "Agustus", "September", 
                    "Oktober", "November", "Desember");

if (!function_exists('is_video_or_audio_file')) {
    function is_video_or_audio_file($filename, $tmp_path = '') {
        if (empty($filename)) return false;
        
        $forbidden_ext = array(
            'mp4', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'webm', '3gp', 'm4v', 'mpg', 'mpeg',
            'mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac', 'wma', 'mid', 'midi', 'opus', 'amr', 'aiff'
        );
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, $forbidden_ext)) {
            return true;
        }
        
        if (!empty($tmp_path) && file_exists($tmp_path) && function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmp_path);
            if ($mime && (strpos($mime, 'video/') === 0 || strpos($mime, 'audio/') === 0)) {
                return true;
            }
        }
        
        return false;
    }
}

if (!function_exists('show_sweetalert_error')) {
    function show_sweetalert_error($title, $message) {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'error',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'OK'
                }).then(function() {
                    window.history.back();
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}

if (!function_exists('show_sweetalert_success')) {
    function show_sweetalert_success($title, $message, $redirect_url = '') {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'success',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                }).then(function() {
                    " . (!empty($redirect_url) ? "window.location='" . addslashes($redirect_url) . "';" : "window.history.back();") . "
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}

if (!function_exists('show_sweetalert_warning')) {
    function show_sweetalert_warning($title, $message, $redirect_url = '') {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'warning',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#f39c12',
                    confirmButtonText: 'OK'
                }).then(function() {
                    " . (!empty($redirect_url) ? "window.location='" . addslashes($redirect_url) . "';" : "window.history.back();") . "
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}
?>


