<?php
$host = '127.0.0.1';
$db   = 'diponegoro_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = "ALTER TABLE rb_nilai_extrakulikuler ADD COLUMN nilai VARCHAR(10) DEFAULT '' AFTER kegiatan";
    $pdo->exec($sql);
    echo "Column added successfully";
} catch (\PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column already exists";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
