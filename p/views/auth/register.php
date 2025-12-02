<?php
// Hapus session_start() karena sudah dipanggil di index.php
// session_start();

// Perbaiki path require
require __DIR__ . '/../../src/DB.php';

$error = '';
$success = '';

if(isset($_POST['register'])){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = $_POST['email'] ?? '';

    if(empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        // Pastikan DB sudah diinisialisasi
        if(class_exists('DB')) {
            DB::init();
            $pdo = DB::pdo();
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            
            if($stmt->fetch()){
                $error = "Username sudah digunakan";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, created_at) VALUES (?, ?, ?, NOW())");
                
                if($stmt->execute([$username, $hashed_password, $email])){
                    $success = "Registrasi berhasil! Silakan login.";
                    $_POST = array();
                } else {
                    $error = "Registrasi gagal. Silakan coba lagi.";
                }
            }
        } else {
            $error = "System error: Database not initialized";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pengingat Deadline Akademik</title>
    <link rel="stylesheet" href="https://unpkg.com/picnic">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <main class="container">
        <div class="login-container">
            <h1>Register</h1>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success" style="background: #000000ff; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                    <?php echo htmlspecialchars($success); ?>
                    <br>
                    <a href="/?action=login">Login di sini</a>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email (opsional):</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" name="register" class="button primary">Daftar</button>
            </form>
            
            <div class="link" style="margin-top: 15px;">
                Sudah punya akun? <a href="/?action=login">Login di sini</a>
            </div>
        </div>
    </main>
</body>
</html>