<?php
$host = "localhost";
$user = "root";
$pass = ""; // XAMPP default password khali
$dbname = "tails_whiskers";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>