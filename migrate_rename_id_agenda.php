<?php
// Migration: Rename id_agenda_kegiatan column to id_agenda in rb_agenda_kegiatan_kurikulum, rb_agenda_kegiatan_kurikulum_guru, and rb_absensi_kegiatan_siswa

include "config/koneksi.php";

$alters = [
    "ALTER TABLE `rb_agenda_kegiatan_kurikulum` CHANGE `id_agenda_kegiatan` `id_agenda` INT(11) NOT NULL AUTO_INCREMENT",
    "ALTER TABLE `rb_agenda_kegiatan_kurikulum_guru` CHANGE `id_agenda_kegiatan` `id_agenda` INT(11) NOT NULL",
    "ALTER TABLE `rb_absensi_kegiatan_siswa` CHANGE `id_agenda_kegiatan` `id_agenda` INT(11) NOT NULL"
];

echo "<h3>Running Migration: Rename id_agenda_kegiatan to id_agenda</h3>";

foreach ($alters as $sql) {
    if (mysql_query($sql)) {
        echo "<p style='color:green;'>&#10004; Success: " . htmlspecialchars($sql) . "</p>";
    } else {
        $err = mysql_error();
        echo "<p style='color:orange;'>&#9888; Notice/Error: " . htmlspecialchars($err) . " on query: " . htmlspecialchars($sql) . "</p>";
    }
}

echo "<p>Migration finished.</p>";
?>
