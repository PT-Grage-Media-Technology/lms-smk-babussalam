<?php
if (is_dir('/tmp')) {
  ini_set('session.save_path', '/tmp');
}
session_start();
session_destroy();
header("Location: index.php");
exit;
?>