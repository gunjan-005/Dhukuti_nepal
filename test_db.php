<?php
$servername = "localhost";
$username   = "root";   // default XAMPP MySQL username
$password   = "";       // default is empty
$dbname     = "dhukuti_nepal"; // change to your DB name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "✅ Connected successfully to the database!";
?>