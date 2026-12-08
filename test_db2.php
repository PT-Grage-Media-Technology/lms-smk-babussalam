<?php
include 'config/koneksi.php';
$q = mysql_query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE COLUMN_NAME = 'kodejdwl' AND TABLE_SCHEMA = DATABASE()");
while($r = mysql_fetch_assoc($q)){
    echo $r['TABLE_NAME'] . "\n";
}
echo "--- \n";
$q2 = mysql_query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE COLUMN_NAME = 'nisn' AND TABLE_SCHEMA = DATABASE()");
while($r = mysql_fetch_assoc($q2)){
    echo $r['TABLE_NAME'] . "\n";
}
