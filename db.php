<?php
// Update to use the new user and password
$conn = new mysqli("127.0.0.1", "cloud_5", "cloud_5", "eduspring_db", 3306);

if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}
?>