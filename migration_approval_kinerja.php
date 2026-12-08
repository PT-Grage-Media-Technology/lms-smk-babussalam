<?php
// Migration: Add status_approval column to rb_guru_poin_kinerja table
// Values: 'Pending' (waiting kurikulum approval), 'Approved' (approved), 'Rejected' (rejected)
// Default 'Approved' so existing data and Sistem-type entries are automatically counted

include "config/koneksi.php";

$sql = "ALTER TABLE `rb_guru_poin_kinerja` ADD COLUMN `status_approval` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved' AFTER `id_tahun_akademik`";

$result = mysql_query($sql);
if ($result) {
    echo "<h3 style='color:green;'>&#10004; Migration Berhasil!</h3>";
    echo "<p>Kolom <code>status_approval</code> berhasil ditambahkan ke tabel <code>rb_guru_poin_kinerja</code>.</p>";
    echo "<p>Semua data yang sudah ada otomatis bernilai <b>Approved</b>.</p>";
    echo "<p style='color:gray;'>Anda bisa menghapus file ini setelah migration selesai.</p>";
} else {
    $err = mysql_error();
    if (strpos($err, 'Duplicate column') !== false) {
        echo "<h3 style='color:blue;'>&#9432; Kolom sudah ada</h3>";
        echo "<p>Kolom <code>status_approval</code> sudah ada di tabel. Tidak perlu migration ulang.</p>";
    } else {
        echo "<h3 style='color:red;'>&#10008; Error</h3>";
        echo "<p>" . htmlspecialchars($err) . "</p>";
    }
}
?>
