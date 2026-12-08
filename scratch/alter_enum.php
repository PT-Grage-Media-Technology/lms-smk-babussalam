<?php
include 'config/koneksi.php';

$query = "ALTER TABLE rb_siswa MODIFY COLUMN status_siswa ENUM('Aktif', 'Tidak Aktif', 'Lulus') NOT NULL DEFAULT 'Aktif'";
$result = mysql_query($query);

if (!$result) {
    die("❌ Gagal mengubah enum status_siswa: " . mysql_error());
}

echo "✅ Berhasil menambahkan 'Lulus' ke enum status_siswa pada tabel rb_siswa.\n";

// Cek ulang kolom status_siswa
$check = mysql_query("DESCRIBE rb_siswa status_siswa");
$row = mysql_fetch_assoc($check);
echo "Status Kolom Saat Ini: Type = " . $row['Type'] . "\n";
?>
