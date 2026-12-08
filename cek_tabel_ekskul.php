<?php
include 'config/koneksi.php';

$result = mysql_query('DESCRIBE rb_jadwal_ekstrakulikuler');
if (!$result) {
    echo 'Tabel tidak ada atau error: ' . mysql_error() . PHP_EOL;
} else {
    echo 'Kolom yang ada di tabel rb_jadwal_ekstrakulikuler:' . PHP_EOL;
    while ($row = mysql_fetch_assoc($result)) {
        echo '  - ' . $row['Field'] . ' (' . $row['Type'] . ')' . PHP_EOL;
    }
}
?>
