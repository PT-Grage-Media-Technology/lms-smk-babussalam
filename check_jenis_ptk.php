<?php
include "config/koneksi.php";
$query = mysql_query("SELECT * FROM rb_jenis_ptk");
$data = [];
while ($r = mysql_fetch_assoc($query)) {
    $data[] = $r;
}
echo json_encode($data);
?>
