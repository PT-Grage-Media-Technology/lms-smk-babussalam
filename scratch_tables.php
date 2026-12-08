<?php
include "config/koneksi.php";
$result = mysql_query("SHOW TABLES");
while ($row = mysql_fetch_array($result)) {
    echo $row[0] . "\n";
}
?>
