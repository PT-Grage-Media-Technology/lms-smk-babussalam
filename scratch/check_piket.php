<?php
include 'config/koneksi.php';

$res = mysql_query("DESCRIBE rb_journal_list");
if ($res) {
    while ($row = mysql_fetch_assoc($res)) {
        print_r($row);
    }
} else {
    echo "Error: " . mysql_error() . "\n";
}
?>
