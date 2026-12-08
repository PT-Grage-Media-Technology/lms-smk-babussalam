<?php
include "config/koneksi.php";

// Let's get the latest academic year as the POST handler does:
$query = "SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1";
$result = mysql_query($query);
$data = mysql_fetch_assoc($result);

$nisn = '0055397299';
$kegiatan = 'Multimedia';
$deskripsi = 'tes';

echo "Latest Academic Year ID: " . $data['id_tahun_akademik'] . "\n";
echo "Checking existing record in rb_nilai_extrakulikuler...\n";

$cek = mysql_query("SELECT id_nilai_extrakulikuler FROM rb_nilai_extrakulikuler WHERE id_tahun_akademik='$data[id_tahun_akademik]' AND nisn='$nisn' AND kegiatan='$kegiatan' ORDER BY id_nilai_extrakulikuler DESC LIMIT 1");

echo "Number of rows found: " . mysql_num_rows($cek) . "\n";
if (mysql_num_rows($cek) > 0) {
    $r_cek = mysql_fetch_assoc($cek);
    echo "Found record ID: " . $r_cek['id_nilai_extrakulikuler'] . "\n";
} else {
    echo "No record found. Would perform INSERT.\n";
}
?>