<?php
include 'config/koneksi.php';

$username = 'admindipo';
$query = "SELECT * FROM rb_users WHERE username='$username'";
$result = mysql_query($query);

if (!$result) {
    die("Query error: " . mysql_error());
}

if (mysql_num_rows($result) > 0) {
    while ($row = mysql_fetch_assoc($result)) {
        echo "ID: " . $row['id_user'] . "\n";
        echo "Username: " . $row['username'] . "\n";
        echo "Password Hash in DB: " . $row['password'] . "\n";
        echo "Level: " . $row['level'] . "\n";
        echo "Nama: " . $row['nama_lengkap'] . "\n";
    }
} else {
    echo "User '$username' not found in rb_users!\n";
    echo "Checking all superusers/admins:\n";
    $query_all = "SELECT id_user, username, level, nama_lengkap, password FROM rb_users";
    $res_all = mysql_query($query_all);
    while ($row = mysql_fetch_assoc($res_all)) {
        echo "- Username: " . $row['username'] . " | Level: " . $row['level'] . " | Nama: " . $row['nama_lengkap'] . " | Pass Hash: " . $row['password'] . "\n";
    }
}
?>
