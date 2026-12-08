<?php
include "config/koneksi.php";

$q = mysql_query("SHOW COLUMNS FROM rb_guru_poin_kinerja LIKE 'status_approval'");
if (mysql_num_rows($q) > 0) {
    echo "COLUMN_EXISTS";
} else {
    echo "COLUMN_MISSING";
}
?>
