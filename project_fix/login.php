<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/config/database.php';

/**
 * ===========================
 * CEK SUDAH LOGIN
 * ===========================
 */
if (isset($_SESSION["user"]) && is_array($_SESSION["user"])) {

    if ($_SESSION["user"]["role"] === "admin") {
        header("Location: admin/dashboard.php");
        exit;
    } else {
        header("Location: dashboard.php");
        exit;
    }
}

/**
 * ===========================
 * PROSES LOGIN
 * ===========================
 */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email    = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi!";
    } else {

        // ✅ PDO prepare
        $stmt = $pdo->prepare("
            SELECT id, fullname, email, password, role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {

            if (password_verify($password, $user['password'])) {

                // 🔐 Amankan session
                session_regenerate_id(true);

                // ✅ SIMPAN SESSION
                $_SESSION["user"] = [
                    "id"       => $user["id"],
                    "fullname" => $user["fullname"],
                    "email"    => $user["email"],
                    "role"     => $user["role"]
                ];

                // 🔀 ARAHKAN SESUAI ROLE
                if ($user["role"] === "admin") {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;

            } else {
                $error = "Password salah!";
            }

        } else {
            $error = "Email tidak ditemukan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Deadline Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md bg-white rounded-xl shadow p-8">
        <h1 class="text-3xl font-bold text-center text-gray-800">Login</h1>
        <p class="text-center text-gray-500 mb-5">Masuk ke akun Anda</p>

        <?php if (isset($error)): ?>
            <p class="text-red-500 mb-3 text-center"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">
            <label class="block text-gray-700 mb-2">Email</label>
            <input 
                type="email" 
                name="email" 
                required
                class="w-full px-4 py-2 border rounded-lg mb-4"
                placeholder="email@example.com"
            >

            <label class="block text-gray-700 mb-2">Password</label>
            <input 
                type="password" 
                name="password" 
                required
                class="w-full px-4 py-2 border rounded-lg mb-4"
                placeholder="******"
            >

            <button 
                type="submit" 
                class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition"
            >
                Login
            </button>
        </form>

        <div class="my-4 flex items-center">
            <div class="flex-1 border-t"></div>
            <span class="px-2 text-gray-500 text-sm">atau</span>
            <div class="flex-1 border-t"></div>
        </div>

        <a 
            href="auth/google_login.php"
            class="w-full flex items-center justify-center bg-white border border-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-50 transition"
        >
            <svg class="w-5 h-5 mr-2" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Login dengan Google
        </a>

        <p class="text-center mt-4 text-gray-600">
            Belum punya akun? <a href="register.php" class="text-blue-600 font-semibold">Daftar di sini</a>
        </p>
    </div>
</body>
</html>
