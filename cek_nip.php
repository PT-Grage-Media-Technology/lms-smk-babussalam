<?php
require 'config/koneksi.php';
$q = mysql_query("SHOW TABLES");
while($r = mysql_fetch_array($q)) {
  $table = $r[0];
  $q2 = mysql_query("DESCRIBE `$table`");
  while($r2 = mysql_fetch_assoc($q2)) {
    if ($r2['Field'] == 'nip' || $r2['Field'] == 'nip_guru' || $r2['Field'] == 'users') {
      echo "$table - " . $r2['Field'] . "\n";
    }
  }
}
