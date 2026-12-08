<?php
include_once "config/koneksi.php";

$direktori = "files/"; // folder tempat penyimpanan file yang boleh didownload
$filename = isset($_GET['file']) ? $_GET['file'] : '';

if(!empty($filename) && file_exists($direktori.$filename)){
	$file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

	switch($file_extension){
	  case "pdf": $ctype="application/pdf"; break;
	  case "exe": $ctype="application/octet-stream"; break;
	  case "zip": $ctype="application/zip"; break;
	  case "rar": $ctype="application/rar"; break;
	  case "doc": $ctype="application/msword"; break;
	  case "docx": $ctype="application/vnd.openxmlformats-officedocument.wordprocessingml.document"; break;
	  case "xls": $ctype="application/vnd.ms-excel"; break;
	  case "xlsx": $ctype="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"; break;
	  case "ppt": $ctype="application/vnd.ms-powerpoint"; break;
	  case "pptx": $ctype="application/vnd.openxmlformats-officedocument.presentationml.presentation"; break;
	  case "gif": $ctype="image/gif"; break;
	  case "png": $ctype="image/png"; break;
	  case "jpeg": 
	  case "jpg": $ctype="image/jpeg"; break;
	  default: $ctype="application/octet-stream";
	}

	if ($file_extension == 'php'){
	  echo "<script>
	          alert('Maaf, Anda tidak diperbolehkan mengunduh file jenis ini.');
	          window.history.back();
	        </script>";
	  exit;
	}
	else{
	  if (function_exists('mysql_real_escape_string')) {
	    @mysql_query("update download set hits=hits+1 where nama_file='" . mysql_real_escape_string($filename) . "'");
	  }

	  if (ob_get_level()) {
	      ob_end_clean();
	  }

	  header("Pragma: private"); 
	  header("Expires: 0");
	  header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	  header("Cache-Control: private", false); 
	  header("Content-Type: $ctype");
	  header("Content-Disposition: attachment; filename=\"".basename($filename)."\";" );
	  header("Content-Transfer-Encoding: binary");
	  header("Content-Length: ".filesize($direktori.$filename));
	  readfile($direktori.$filename);
	  exit();   
	}
}else{
	  echo "<script>
	          alert('Maaf, file yang Anda download tidak ditemukan di server.');
	          window.history.back();
	        </script>";
	  exit;
}
?>

