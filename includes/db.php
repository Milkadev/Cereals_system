<?php
$host = "localhost";
$user = "root";       // Default XAMPP username
$pass = "";           // Default XAMPP password (usually blank)
$dbname = "cereals_system";

// Create Connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check Connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
