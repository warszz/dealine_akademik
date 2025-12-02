<?php
// Hapus session_start() karena sudah dipanggil di index.php
// session_start();

// Perbaiki path require_once
require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../src/Auth.php';

// Inisialisasi DB
DB::init();

// Cek jika sudah login, redirect ke home
if(class_exists('Auth') && Auth::check()) {
    header('Location: /');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        if(Auth::attempt($username, $password)) {
            header('Location: /?action=deadlines');
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pengingat Deadline Akademik</title>
    <link rel="stylesheet" href="https://unpkg.com/picnic">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <main class="container">
        <div class="login-container">
            <h1>Login</h1>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="success" style="background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                    <?php echo htmlspecialchars($_SESSION['message']); ?>
                    <?php unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required autofocus value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="button primary">Login</button>
            </form>
            
            <div class="link" style="margin-top: 15px;">
                Belum punya akun? <a href="/?action=register">Daftar di sini</a>
            </div>
        </div>
    </main>
</body>
</html>