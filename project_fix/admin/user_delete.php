<?php
session_start();
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\User;

$id = $_GET['id'] ?? null;

if($id){
    $userModel = new User($pdo);
    $userModel->delete($id);
}

header("Location: users.php");
exit;
