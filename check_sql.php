<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$conn = mysql_connect('127.0.0.1', 'root', '');
mysql_select_db('diponegoro_db', $conn);
$q1 = mysql_query("SELECT catatan_walikelas FROM rb_nilai_pengetahuan LIMIT 1");
if (!$q1) echo "Error Q1: " . mysql_error() . "\n";
else echo "Q1 OK\n";

$q2 = mysql_query("SELECT * FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran WHERE a.jenis_mapel='Khusus' LIMIT 1");
if (!$q2) echo "Error Q2: " . mysql_error() . "\n";
else echo "Q2 OK\n";
?>
