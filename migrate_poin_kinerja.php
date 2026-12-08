<?php
error_reporting(0);
include "config/koneksi.php";

$queries = [
    "CREATE TABLE IF NOT EXISTS `rb_master_poin_kinerja` (
      `id_poin` int(11) NOT NULL AUTO_INCREMENT,
      `nama_kegiatan` varchar(255) NOT NULL,
      `poin` int(11) NOT NULL,
      `tipe_input` enum('Sistem','Manual') NOT NULL,
      PRIMARY KEY (`id_poin`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "CREATE TABLE IF NOT EXISTS `rb_guru_poin_kinerja` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `nip` varchar(30) NOT NULL,
      `id_poin` int(11) NOT NULL,
      `nilai_poin` int(11) NOT NULL,
      `id_tahun_akademik` int(11) NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    "DELETE FROM `rb_master_poin_kinerja` WHERE `nama_kegiatan` LIKE '%Agama%';"
];

foreach ($queries as $query) {
    if (mysql_query($query)) {
        echo "Success: " . substr($query, 0, 50) . "...\n";
    } else {
        echo "Error: " . mysql_error() . " on query: " . substr($query, 0, 50) . "...\n";
    }
}
echo "Migration complete.\n";
?>
