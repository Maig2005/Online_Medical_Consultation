<?php

// Database credentials
$server = "localhost";
$username = "root"; // Your database username
$password = "2005"; // Your database password
$database = "online_medical_consultation"; // Your database name

// Create a database connection
$conn = new mysqli($server, $username, $password, $database);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>