<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// database connection credentials:
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'dhukuti_nepal';

$conn= mysqli_connect('localhost', 'root' ,'', 'dhukuti_nepal');
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
