<?php
include 'config/koneksi.php';

$username = 'admindipo';
// Password hash for "diponegoro#122admin" using SHA-512(MD5(password))
$pass_raw = "diponegoro#122admin";
$data_md5 = md5($pass_raw);
$correct_hash = hash("sha512", $data_md5);

$query = "UPDATE rb_users SET password='$correct_hash' WHERE username='$username'";
$result = mysql_query($query);

if (!$result) {
    die("❌ Gagal memperbarui password: " . mysql_error());
}

if (mysql_affected_rows() > 0) {
    echo "✅ Password untuk '$username' berhasil diperbarui ke hash baru.\n";
} else {
    echo "ℹ️ Tidak ada baris yang diperbarui. Password '$username' mungkin sudah sesuai atau user tidak ditemukan.\n";
}

// Cek ulang
$check_query = "SELECT * FROM rb_users WHERE username='$username'";
$check_result = mysql_query($check_query);
if ($row = mysql_fetch_assoc($check_result)) {
    echo "Status Terkini:\n";
    echo "- Username: " . $row['username'] . "\n";
    echo "- Password Hash di DB: " . $row['password'] . "\n";
    if ($row['password'] === $correct_hash) {
        echo "✅ Status: MATCHES CORRECT HASH!\n";
    } else {
        echo "❌ Status: DOES NOT MATCH!\n";
    }
} else {
    echo "❌ User '$username' tidak ditemukan.\n";
}
?>
