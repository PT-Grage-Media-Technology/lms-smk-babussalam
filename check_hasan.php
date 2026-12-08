<?php
include "config/koneksi.php";

$nip = '2122.111.39'; // Hasan Basori

$q = mysql_query("SELECT a.id, a.nilai_poin, a.created_at, a.status_approval, b.nama_kegiatan, c.nama_tahun 
                  FROM rb_guru_poin_kinerja a 
                  LEFT JOIN rb_master_poin_kinerja b ON a.id_poin=b.id_poin 
                  LEFT JOIN rb_tahun_akademik c ON a.id_tahun_akademik = c.id_tahun_akademik
                  WHERE a.nip='$nip'");
                  
$data = [];
if ($q) {
    while ($r = mysql_fetch_assoc($q)) {
        $data[] = $r;
    }
}
file_put_contents('hasan_data.json', json_encode($data, JSON_PRETTY_PRINT));
?>
