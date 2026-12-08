<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config/koneksi.php";

// Add id_tahun_akademik to rb_kelas if it doesn't exist
$res = mysql_query("SHOW COLUMNS FROM rb_kelas LIKE 'id_tahun_akademik'");
if(mysql_num_rows($res) == 0) {
    mysql_query("ALTER TABLE rb_kelas ADD COLUMN id_tahun_akademik INT(11) DEFAULT NULL");
    echo "Added id_tahun_akademik to rb_kelas.\n";
} else {
    echo "id_tahun_akademik already exists in rb_kelas.\n";
}

// Create rb_arsip_walikelas if not exists
$query_create = "CREATE TABLE IF NOT EXISTS `rb_arsip_walikelas` (
  `id_arsip_walikelas` int(11) NOT NULL AUTO_INCREMENT,
  `kode_kelas` varchar(20) DEFAULT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `id_tahun_akademik` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_arsip_walikelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

if(mysql_query($query_create)) {
    echo "Table rb_arsip_walikelas created or already exists.\n";
} else {
    echo "Error creating table: " . mysql_error() . "\n";
}

// Also create rb_nilai_extrakulikuler if not exists (for later)
$query_create_nilai = "CREATE TABLE IF NOT EXISTS `rb_nilai_extrakulikuler` (
  `id_nilai_ekstrakulikuler` int(11) NOT NULL AUTO_INCREMENT,
  `id_tahun_akademik` int(11) DEFAULT NULL,
  `nisn` varchar(50) DEFAULT NULL,
  `id_ekstrakulikuler` int(11) DEFAULT NULL,
  `nilai` varchar(10) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `waktu_input` datetime DEFAULT NULL,
  PRIMARY KEY (`id_nilai_ekstrakulikuler`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
if(mysql_query($query_create_nilai)) {
    echo "Table rb_nilai_extrakulikuler created or already exists.\n";
} else {
    echo "Error creating table: " . mysql_error() . "\n";
}
echo "DB Update Complete.\n";
?>
