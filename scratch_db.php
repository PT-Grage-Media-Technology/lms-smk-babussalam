<?php
include "config/koneksi.php";

echo "== rb_rating ==\n";
$res = mysql_query("SELECT * FROM rb_rating");
while ($row = mysql_fetch_assoc($res)) {
    print_r($row);
}
echo "== rb_pertanyaan_penilaian ==\n";
$res = mysql_query("SELECT * FROM rb_pertanyaan_penilaian WHERE pertanyaan LIKE '%tepat waktu%' OR pertanyaan LIKE '%Apakah guru datang%'");
while ($row = mysql_fetch_assoc($res)) {
    print_r($row);
}
echo "== rb_master_poin_kinerja ==\n";
$res = mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE nama_kegiatan LIKE '%tepat waktu%'");
while ($row = mysql_fetch_assoc($res)) {
    print_r($row);
}
