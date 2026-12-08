<?php
include 'config/koneksi.php';
$query = "ALTER TABLE rb_nilai_extrakulikuler ADD COLUMN nilai VARCHAR(10) DEFAULT '' AFTER kegiatan";
if(mysql_query($query)){
    echo "Column added successfully";
}else{
    echo "Error: " . mysql_error();
}
