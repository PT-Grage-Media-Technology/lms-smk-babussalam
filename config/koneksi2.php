<?php
date_default_timezone_set('Asia/Jakarta');
$server = getenv('DB_HOST') ?: (file_exists('/.dockerenv') ? "db" : "127.0.0.1");
$username = getenv('DB_USER') ?: (file_exists('/.dockerenv') ? "diponegoro_db" : "diponegoro");
$password = getenv('DB_PASS') ?: (file_exists('/.dockerenv') ? "diponegoro@123smk" : "diponegoro@12smk");
$database = getenv('DB_NAME') ?: (file_exists('/.dockerenv') ? "diponegoro_db" : "diponegoro");

mysql_connect($server,$username,$password);
mysql_select_db($database);

function anti_injection($data){
  $filter = mysql_real_escape_string(stripslashes(strip_tags(htmlspecialchars($data,ENT_QUOTES))));
  return $filter;
}

function average($arr){
   if (!is_array($arr)) return false;
   return array_sum($arr)/count($arr);
}

function cek_session_admin(){
        $level = $_SESSION['level'];
        if ($level != 'superuser' AND $level != 'kepala' AND $_SESSION['is_penjamin_mutu'] != true){
                echo "<script>document.location='index.php';</script>";
        }
}

function cek_walikelas(){
        session_start();
        $id = $_SESSION['id'];
        $kd = isset($_GET['id']) ? $_GET['id'] : '';

        $cek = mysql_query("SELECT kode_kelas FROM rb_kelas WHERE nip='$id'");
        if (mysql_num_rows($cek) > 0){
                $data = mysql_fetch_array($cek);
                $_SESSION['walikelas'] = true;

                // Jika parameter kd tidak cocok dengan kode_kelas, tendang
                if ($kd != '' && $kd != $data['kode_kelas']) {
                        echo "<script>alert('Akses ditolak111!'); document.location='index.php';</script>";
                        exit;
                }
        } else {
                unset($_SESSION['walikelas']);
                echo "<script>document.location='index.php';</script>";
                exit;
        }
}

function cek_session_adminkhusus(){
        session_start();

        $level = $_SESSION['level'];

        // Izinkan hanya jika level termasuk allowed ATAU punya flag tertentu
        if (
                $level == 'admin' || $level == 'superuser' || $level == 'kepala' ||
                isset($_SESSION['is_bk']) && $_SESSION['is_bk'] == true ||
                isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true ||
                isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true ||
                isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true
                ) {
                // Akses diperbolehkan
                return;
        }

        // Selain itu, tendang
        echo "<script>alert('Akses ditolak222!'); document.location='index.php';</script>";
        exit;
}




function cek_session_guru(){
        $level = $_SESSION['level'];
        if ($level != 'guru' AND $level != 'superuser' AND $level != 'kepala'){
                echo "<script>document.location='index.php';</script>";
        }
}

function cek_session_siswa(){
        $level = $_SESSION['level'];
        if ($level != 'siswa'){
                echo "<script>document.location='index.php';</script>";
        }
}

?>
