<?php
include 'config/koneksi.php';

$query = "SELECT s.angkatan, s.kode_kelas, k.nama_kelas, COUNT(s.id_siswa) as count 
          FROM rb_siswa s 
          JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas 
          WHERE k.nama_kelas LIKE '%XII%' OR k.nama_kelas LIKE '%12%'
          GROUP BY s.angkatan, s.kode_kelas";
$result = mysql_query($query);
while ($row = mysql_fetch_assoc($result)) {
    echo "Angkatan: {$row['angkatan']} | Kelas: {$row['kode_kelas']} ({$row['nama_kelas']}) | Jumlah Siswa: {$row['count']}\n";
}
?>
