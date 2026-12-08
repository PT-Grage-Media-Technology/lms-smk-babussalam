<?php
require_once '../Classes/SimpleXLSX.php';
include '../config/koneksi.php';

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== 0) {
    echo "<script>alert('Upload gagal atau file tidak ada.'); history.back();</script>";
    exit;
}

$file = $_FILES['excel_file']['tmp_name'];
use Shuchkin\SimpleXLSX;
if ($xlsx = SimpleXLSX::parse($file)) {

    $rows = $xlsx->rows();
    $total = count($rows);

    for ($i = 1; $i < $total; $i++) {

        $kodejdwl = isset($rows[$i][0]) ? mysql_real_escape_string(trim($rows[$i][0])) : '';
        $nisn     = isset($rows[$i][1]) ? mysql_real_escape_string(trim($rows[$i][1])) : '';
        $nilai    = isset($rows[$i][3]) ? trim($rows[$i][3]) : '';
        $deskripsi= isset($rows[$i][4]) ? mysql_real_escape_string(trim($rows[$i][4])) : '';

        
        // 🔥 SKIP kalau data penting kosong / nilai bukan angka
        if ($kodejdwl === "" || $nisn === "" || $nilai === '' || !is_numeric($nilai)) {
            continue;
        }

        $nilai = intval($nilai);

        // CEK DATA
        $cek = mysql_query("SELECT * FROM rb_nilai_uts 
                            WHERE kodejdwl='$kodejdwl' AND nisn='$nisn'");

        if (!$cek) {
            echo "Query cek gagal: " . mysql_error() . "<br>";
            continue;
        }

        if (mysql_num_rows($cek) > 0) {

            // UPDATE
            $query = "UPDATE rb_nilai_uts SET 
                        angka_pengetahuan='$nilai',
                        deskripsi='$deskripsi',
                        waktu_input_uts=NOW()
                      WHERE kodejdwl='$kodejdwl' AND nisn='$nisn'";

        } else {

            // INSERT
            $query = "INSERT INTO rb_nilai_uts 
                        (kodejdwl, nisn, angka_pengetahuan, deskripsi, waktu_input_uts)
                      VALUES 
                        ('$kodejdwl', '$nisn', '$nilai', '$deskripsi', NOW())";
        }

        if (!mysql_query($query)) {
            echo "Gagal menyimpan data baris ke-$i: " . mysql_error() . "<br>";
            // exit;
        }
    }

    echo "<script>alert('Import UTS berhasil!'); history.back();</script>";

} else {
    echo "<script>alert('File XLSX tidak bisa dibaca.'); history.back();</script>";
}