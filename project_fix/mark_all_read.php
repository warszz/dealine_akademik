<?php
session_start();
require_once __DIR__ . '/config/database.php';



if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user']['id'];

$stmt = $conn->prepare("
    UPDATE notifications
    SET is_read = 1
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

header("Location: notifications.php");
exit();
