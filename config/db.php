<?php
// Database connection using PDO (safe against SQL injection)

$host = "localhost";
$dbname = "digipadhai";
$username = "root";
$password = ""; // default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed. Make sure MySQL is running and you imported sql/schema.sql. Error: " . $e->getMessage());
}
?>
