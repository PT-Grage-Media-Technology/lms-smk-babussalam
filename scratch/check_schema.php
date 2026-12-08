<?php
include 'config/koneksi.php';

echo "=== rb_siswa columns ===\n";
$q1 = mysql_query("DESCRIBE rb_siswa");
while ($r = mysql_fetch_assoc($q1)) {
    echo $r['Field'] . " (" . $r['Type'] . ")\n";
}

echo "\n=== rb_kelas columns ===\n";
$q2 = mysql_query("DESCRIBE rb_kelas");
while ($r = mysql_fetch_assoc($q2)) {
    echo $r['Field'] . " (" . $r['Type'] . ")\n";
}

echo "\n=== Cek Contoh Siswa dengan Tingkat 12 ===\n";
$q3 = mysql_query("SELECT s.nisn, s.nama, s.kode_kelas, k.nama_kelas 
                   FROM rb_siswa s 
                   LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas 
                   LIMIT 5");
while ($r = mysql_fetch_assoc($q3)) {
    echo "Siswa: {$r['nama']} | Kelas: {$r['kode_kelas']} - {$r['nama_kelas']}\n";
}

echo "\n=== Cari kelas dengan tingkat 12 atau sejenisnya ===\n";
$q4 = mysql_query("SELECT DISTINCT kode_kelas, nama_kelas FROM rb_kelas WHERE nama_kelas LIKE '%XII%' OR nama_kelas LIKE '%12%'");
while ($r = mysql_fetch_assoc($q4)) {
    echo "- Kelas: {$r['kode_kelas']} | Nama Kelas: {$r['nama_kelas']}\n";
}
?>
