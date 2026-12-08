<?php
$host = '127.0.0.1';
$db   = 'diponegoro_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query("DESCRIBE rb_nilai_extrakulikuler");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo $column['Field'] . "\n";
    }
} catch (\PDOException $e) {
    echo "Error: " . $e->getMessage();
}
