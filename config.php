<?php
$host     = "127.0.0.1";   // or "localhost"
$port     = 3307;          // custom MySQL port
$username = "root";
$password = "root";        // your actual MySQL root password
$dbname   = "disk_space_rental";

// Recommended: pass port as 5th arg
$conn = mysqli_connect($host, $username, $password, $dbname, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

// Enable errors during dev
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
