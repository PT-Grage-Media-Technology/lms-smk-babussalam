<?php
// Script to create rb_jadwal_ekstrakulikuler table
include "config/koneksi.php";

$sql = "CREATE TABLE IF NOT EXISTS `rb_jadwal_ekstrakulikuler` (
  `id_jadwal_ekskul` int(11) NOT NULL AUTO_INCREMENT,
  `id_ekstrakulikuler` int(11) NOT NULL,
  `hari` varchar(50) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `tempat` varchar(100) NOT NULL,
  `id_pembina` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_jadwal_ekskul`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;";

$result = mysql_query($sql);
if ($result) {
    echo "Table rb_jadwal_ekstrakulikuler created successfully! You can delete this file now.";
} else {
    echo "Error creating table: " . mysql_error();
}
?>
