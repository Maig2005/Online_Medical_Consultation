<?php
$host = "localhost";   // XAMPP default host
$user = "root";        // XAMPP default MySQL username
$pass = "2005";            // XAMPP default MySQL password (leave blank if none)
$dbname = "medical_consultation"; // Change to your actual DB name

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
