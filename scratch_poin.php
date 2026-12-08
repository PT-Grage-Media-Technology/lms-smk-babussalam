<?php
include "config/koneksi.php";
$res = mysql_query("SELECT * FROM rb_master_poin_kinerja");
while ($row = mysql_fetch_assoc($res)) {
    print_r($row);
}
