<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "lms-smkdipo";

mysql_connect($host, $user, $pass);
mysql_select_db($db);

$res = mysql_query("SHOW TABLES LIKE '%keaktifan%'");
while($row = mysql_fetch_row($res)) {
    echo $row[0] . "\n";
}

$res = mysql_query("SHOW COLUMNS FROM rb_guru");
while($row = mysql_fetch_row($res)) {
    echo $row[0] . "\n";
}
?>
