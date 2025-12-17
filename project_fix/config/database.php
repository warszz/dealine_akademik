<?php
// ==================
// MYSQLI (LEGACY)
// ==================
$host = "localhost";
$user = "root";
$pass = "anwar291221";
$db   = "deadline_app";
$port = 3306;

$conn = mysqli_connect($host, $user, $pass, $db, $port);
if (!$conn) {
    die("MySQLi error: " . mysqli_connect_error());
}

// ==================
// PDO (MODERN)
// ==================
try {
    $dsn = "mysql:host=$host;dbname=$db;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("PDO error: " . $e->getMessage());
}
