<?php
$pdo = new PDO('mysql:host=localhost;dbname=lms-smkdipo', 'root', '');
$stmt = $pdo->query("SHOW TABLES LIKE '%keaktifan%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

$stmt = $pdo->query("SHOW COLUMNS FROM rb_guru");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
