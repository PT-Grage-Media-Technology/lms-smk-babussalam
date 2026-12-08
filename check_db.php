<?php
include "config/koneksi.php";

$fp = fopen('db_schema.txt', 'w');

$res = mysql_query("SHOW TABLES LIKE '%keaktifan%'");
fwrite($fp, "Tables matching keaktifan:\n");
while($row = mysql_fetch_row($res)) {
    fwrite($fp, $row[0] . "\n");
}

$res = mysql_query("SHOW COLUMNS FROM rb_guru");
fwrite($fp, "\nColumns in rb_guru:\n");
while($row = mysql_fetch_row($res)) {
    fwrite($fp, $row[0] . "\n");
}

fclose($fp);
echo "Done";
?>
