<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "lms-smkdipo";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$query = "ALTER TABLE rb_agenda_ekstrakulikuler ADD COLUMN foto VARCHAR(255) DEFAULT NULL";
if ($conn->query($query) === TRUE) {
    echo "Column added successfully";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
