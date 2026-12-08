<?php
include 'config/koneksi.php';

echo "=== Distinct 'tingkat' in rb_siswa ===\n";
$q1 = mysql_query("SELECT tingkat, COUNT(*) as count FROM rb_siswa GROUP BY tingkat");
while ($r = mysql_fetch_assoc($q1)) {
    echo "- Tingkat: '{$r['tingkat']}' | Jumlah: {$r['count']}\n";
}

echo "\n=== Distinct 'tingkat' in classes (determined by nama_kelas containing X, XI, XII) ===\n";
$q2 = mysql_query("SELECT DISTINCT tingkat FROM rb_siswa s LEFT JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas");
while ($r = mysql_fetch_assoc($q2)) {
    echo "- Tingkat (joined): '{$r['tingkat']}'\n";
}

echo "\n=== Let's look at some Grade XII classes and their student counts ===\n";
$q3 = mysql_query("SELECT k.kode_kelas, k.nama_kelas, COUNT(s.id_siswa) as jml 
                   FROM rb_kelas k 
                   LEFT JOIN rb_siswa s ON k.kode_kelas = s.kode_kelas 
                   WHERE k.nama_kelas LIKE '%XII%' 
                   GROUP BY k.kode_kelas");
while ($r = mysql_fetch_assoc($q3)) {
    echo "- Kelas: {$r['kode_kelas']} | Nama: {$r['nama_kelas']} | Jumlah Siswa: {$r['jml']}\n";
}
?>
