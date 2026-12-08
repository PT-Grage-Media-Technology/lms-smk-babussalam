<?php
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    if (is_dir('/tmp')) {
        ini_set('session.save_path', '/tmp');
    }
    ini_set('session.cookie_lifetime', 31536000); // 1 tahun
    ini_set('session.gc_maxlifetime', 31536000);  // 1 tahun
    session_start();
}
include_once "config/koneksi.php";

$login_error = false;

if (isset($_POST['login'])) {
    $username = anti_injection($_POST['a']);
    $pass_raw = anti_injection($_POST['b']);
    $data_md5 = md5($pass_raw);
    $pass_sha = hash("sha512", $data_md5);

    include "config/user_agent.php";
    $waktu_sekarang = date('H:i:s');
    $tanggal_sekarang = date('Y-m-d');

    $query_admin = "SELECT id_user, nama_lengkap, level FROM rb_users WHERE username='$username' AND password='$pass_sha' LIMIT 1";
    $admin = mysql_query($query_admin) or die(mysql_error());

    if (mysql_num_rows($admin) === 1) {
        $r = mysql_fetch_array($admin);
        $_SESSION['id'] = $r['id_user'];
        $_SESSION['namalengkap'] = $r['nama_lengkap'];
        $_SESSION['level'] = $r['level'];

        mysql_query("INSERT INTO rb_users_aktivitas VALUES(NULL, '" . $r['id_user'] . "', '$ip', '$user_browser $version', '$user_os', '" . $r['level'] . "', '$waktu_sekarang', '$tanggal_sekarang')");

        echo "<script>document.location='index.php';</script>";
        exit;
    }

    $query_guru = "SELECT nip, password, nama_guru, id_jenis_ptk FROM rb_guru WHERE nip='$username' AND password='$pass_raw' LIMIT 1";
    $guru = mysql_query($query_guru) or die(mysql_error());

    if (mysql_num_rows($guru) === 1) {
        $r = mysql_fetch_array($guru);
        $_SESSION['password'] = $r['password'];
        $_SESSION['id'] = $r['nip'];
        $_SESSION['namalengkap'] = $r['nama_guru'];
        $_SESSION['level'] = 'guru';

        if ($r['id_jenis_ptk'] == 6) {
            $_SESSION['is_kurikulum'] = true;
        }

        mysql_query("INSERT INTO rb_users_aktivitas VALUES(NULL, '" . $r['nip'] . "', '$ip', '$user_browser $version', '$user_os', 'guru', '$waktu_sekarang', '$tanggal_sekarang')");

        echo "<script>document.location='index.php';</script>";
        exit;
    }

    $query_siswa = "SELECT id_siswa, nisn, nipd, nama, kode_kelas, angkatan FROM rb_siswa WHERE (nisn='$username' OR nipd='$username') AND password='$pass_raw' AND status_siswa='Aktif' LIMIT 1";
    $siswa = mysql_query($query_siswa) or die(mysql_error());

    if (mysql_num_rows($siswa) === 1) {
        $r = mysql_fetch_array($siswa);
        $_SESSION['id_siswa'] = $r['id_siswa'];
        $_SESSION['id'] = $r['nisn'];
        $_SESSION['nipd'] = $r['nipd'];
        $_SESSION['namalengkap'] = $r['nama'];
        $_SESSION['kode_kelas'] = $r['kode_kelas'];
        $_SESSION['angkatan'] = $r['angkatan'];
        $_SESSION['level'] = 'siswa';

        mysql_query("INSERT INTO rb_users_aktivitas VALUES(NULL, '" . $r['nisn'] . "', '$ip', '$user_browser $version', '$user_os', 'siswa', '$waktu_sekarang', '$tanggal_sekarang')");

        echo "<script>document.location='index.php';</script>";
        exit;
    }

    $login_error = true;
}
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>SISFO Akademik | Log in</title>
  <meta name="author" content="lokomedia.web.id">
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!-- Bootstrap 3.3.5 -->
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <!-- iCheck -->
  <link rel="stylesheet" href="plugins/iCheck/square/blue.css">
</head>

<body class="hold-transition login-page">
  <div class="login-box">
    <div class="login-logo">
      <a href=""><b>SISTEM INFORMASI</b> AKADEMIK</a>
    </div><!-- /.login-logo -->
    <div class="login-box-body">
      <p class="login-box-msg">Silahkan Login Pada Form dibawah ini</p>
      <?php if (isset($login_error) && $login_error) { ?>
        <div class="alert alert-danger">Login gagal, silakan cek username dan password.</div>
      <?php } ?>

      <form action="" method="post">
        <div class="form-group has-feedback">
          <input type="text" class="form-control" name='a' placeholder="Username" required>
          <span class="glyphicon glyphicon-user form-control-feedback"></span>
        </div>
        <div class="form-group has-feedback">
          <input type="password" class="form-control" name='b' placeholder="Password" required>
          <span class="glyphicon glyphicon-lock form-control-feedback"></span>
        </div>
        <div class="row">
          <div class="col-xs-8">
            <div class="checkbox icheck">
              <label>
                <input type="checkbox"> Remember Me
              </label>
            </div>
          </div><!-- /.col -->
          <div class="col-xs-4">
            <button name='login' type="submit" class="btn btn-primary btn-block btn-flat">Sign In</button>
          </div><!-- /.col -->
        </div>
      </form>

    </div><!-- /.login-box-body -->
  </div><!-- /.login-box -->

  <!-- jQuery 2.1.4 -->
  <script src="plugins/jQuery/jQuery-2.1.4.min.js"></script>
  <!-- Bootstrap 3.3.5 -->
  <script src="bootstrap/js/bootstrap.min.js"></script>
  <!-- iCheck -->
  <script src="plugins/iCheck/icheck.min.js"></script>
  <script>
    $(function () {
      $('input').iCheck({
        checkboxClass: 'icheckbox_square-blue',
        radioClass: 'iradio_square-blue',
        increaseArea: '20%' // optional
      });
    });
    <?php if ($login_error) { ?>
      alert('Login gagal, silakan coba lagi.');
    <?php } ?>
  </script>
</body>

</html>
