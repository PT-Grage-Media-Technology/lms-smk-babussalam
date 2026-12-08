<?php 
require 'config/koneksi.php'; 
$q = mysql_query("SELECT id_journal, file FROM rb_journal_list ORDER BY id_journal DESC LIMIT 20"); 
while($r = mysql_fetch_assoc($q)) { 
    echo $r['id_journal'] . ' - ' . $r['file'] . "\n"; 
}
