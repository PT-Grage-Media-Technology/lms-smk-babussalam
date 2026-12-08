<?php
// Script migrasi: tambahkan kolom yang kurang di tabel rb_jadwal_ekstrakulikuler
include 'config/koneksi.php';

$alterations = [
    "ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN IF NOT EXISTS `jam_mulai` time DEFAULT NULL AFTER `hari`",
    "ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN IF NOT EXISTS `jam_selesai` time DEFAULT NULL AFTER `jam_mulai`",
    "ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN IF NOT EXISTS `nip_pembina` varchar(50) DEFAULT NULL",
    "ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN IF NOT EXISTS `id_tahun_akademik` int(11) DEFAULT NULL AFTER `id_ekstrakulikuler`",
    "ALTER TABLE rb_jadwal_ekstrakulikuler ADD COLUMN IF NOT EXISTS `id_jadwal_ekstrakulikuler` int(11)",
];

echo "<h3>Migrasi Tabel rb_jadwal_ekstrakulikuler</h3>";

// Cek kolom yang sudah ada
$result = mysql_query('DESCRIBE rb_jadwal_ekstrakulikuler');
if (!$result) {
    echo "<p style='color:red'>Tabel tidak ditemukan: " . mysql_error() . "</p>";
    exit;
}

echo "<h4>Struktur tabel saat ini:</h4><ul>";
$existing = [];
while ($row = mysql_fetch_assoc($result)) {
    $existing[] = $row['Field'];
    echo "<li><b>" . htmlspecialchars($row['Field']) . "</b> (" . htmlspecialchars($row['Type']) . ")</li>";
}
echo "</ul>";

// Cek dan tambahkan kolom yang kurang
$missing = [];
$needed = ['jam_mulai', 'jam_selesai', 'nip_pembina', 'id_tahun_akademik'];
foreach ($needed as $col) {
    if (!in_array($col, $existing)) {
        $missing[] = $col;
    }
}

if (empty($missing)) {
    echo "<p style='color:green'><b>✓ Semua kolom sudah ada. Tidak ada yang perlu diperbaiki.</b></p>";
    echo "<p>Kemungkinan penyebab error lain. Coba hapus file ini dan cek kembali.</p>";
} else {
    echo "<h4>Kolom yang kurang: " . implode(', ', $missing) . "</h4>";
    echo "<h4>Menjalankan migrasi...</h4><ul>";

    foreach ($alterations as $sql) {
        $ok = mysql_query($sql);
        if ($ok) {
            echo "<li style='color:green'>✓ Berhasil: <code>" . htmlspecialchars($sql) . "</code></li>";
        } else {
            $err = mysql_error();
            // Abaikan error "Duplicate column name"
            if (strpos($err, 'Duplicate column name') !== false) {
                echo "<li style='color:gray'>- Kolom sudah ada (skip): <code>" . htmlspecialchars($sql) . "</code></li>";
            } else {
                echo "<li style='color:red'>✗ Gagal: <code>" . htmlspecialchars($sql) . "</code><br>Error: " . htmlspecialchars($err) . "</li>";
            }
        }
    }
    echo "</ul>";

    echo "<h4>Struktur tabel setelah migrasi:</h4><ul>";
    $result2 = mysql_query('DESCRIBE rb_jadwal_ekstrakulikuler');
    while ($row = mysql_fetch_assoc($result2)) {
        echo "<li><b>" . htmlspecialchars($row['Field']) . "</b> (" . htmlspecialchars($row['Type']) . ")</li>";
    }
    echo "</ul>";
    echo "<p style='color:green'><b>✓ Migrasi selesai! Silahkan coba tambah jadwal eskul kembali.</b></p>";
}

echo "<br><a href='javascript:history.back()'>← Kembali</a>";
?>
