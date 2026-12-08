<?php
include 'config/koneksi.php';
$q = mysql_query("
  SELECT DISTINCT a.*, b.jenis_kelamin 
  FROM rb_siswa a 
  JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
  WHERE a.nisn IN (
      SELECT DISTINCT n.nisn 
      FROM rb_nilai n 
      JOIN rb_jadwal_pelajaran j ON n.id_jadwal = j.id_jadwal 
  )
");
if (!$q) {
    echo mysql_error();
} else {
    echo "OK";
}
