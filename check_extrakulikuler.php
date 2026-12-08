<?php
include "config/koneksi.php";

$nisn = '0055397299';
echo "Querying rb_nilai_extrakulikuler for NISN $nisn:\n";
$q = mysql_query("SELECT * FROM rb_nilai_extrakulikuler WHERE nisn='$nisn'");
while ($r = mysql_fetch_assoc($q)) {
    print_r($r);
}

// Get the latest academic year too
$q2 = mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1");
$ta = mysql_fetch_assoc($q2);
echo "\nLatest id_tahun_akademik: " . $ta['id_tahun_akademik'] . "\n";
?>
