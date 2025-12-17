<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

// LOAD CONFIG (INI KUNCINYA)
$config = require __DIR__ . '/../config/google.php';

$client = new Google\Client();
$client->setClientId($config['client_id']);
$client->setClientSecret($config['client_secret']);
$client->setRedirectUri($config['redirect_uri']);

if (!isset($_GET['code'])) {
    header("Location: ../login.php");
    exit;
}

// ambil token
$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

if (isset($token['error'])) {
    die('Login Google gagal');
}

$client->setAccessToken($token['access_token']);

// ambil data user google
$oauth = new Google\Service\Oauth2($client);
$googleUser = $oauth->userinfo->get();

$email = $googleUser->email;
$name  = $googleUser->name;

// cek user
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // register otomatis
    $stmt = $pdo->prepare(
        "INSERT INTO users (fullname, email, role, created_at)
         VALUES (?, ?, 'user', NOW())"
    );
    $stmt->execute([$name, $email]);
    $userId = $pdo->lastInsertId();

    $user = [
        'id' => $userId,
        'fullname' => $name,
        'email' => $email,
        'role' => 'user'
    ];
}

/**
 * ===============================
 * SESSION LAMA (TIDAK DIHAPUS)
 * ===============================
 */
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = $user['role'];

/**
 * ===============================
 * SESSION BARU (INI YANG KUNCI)
 * ===============================
 */
$_SESSION['user'] = [
    'id'       => $user['id'],
    'fullname' => $user['fullname'] ?? $name,
    'email'    => $user['email'],
    'role'     => $user['role']
];

/**
 * ===============================
 * REDIRECT SESUAI ROLE (TETAP)
 * ===============================
 */
if ($user['role'] === 'admin') {
    header("Location: ../admin/dashboard.php");
} else {
    header("Location: ../dashboard.php");
}
exit;
