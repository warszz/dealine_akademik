<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$envFile = __DIR__ . '/.env';
$envContent = file_exists($envFile) ? file_get_contents($envFile) : '';

// Parse .env
$config = [];
foreach (explode("\n", $envContent) as $line) {
    if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
        [$key, $value] = explode('=', $line, 2);
        $config[trim($key)] = trim($value);
    }
}

$setupDone = !empty($config['MAIL_USERNAME']) && 
             $config['MAIL_USERNAME'] !== 'your-email@gmail.com' &&
             !empty($config['MAIL_PASSWORD']) && 
             $config['MAIL_PASSWORD'] !== 'abcd efgh ijkl mnop';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $appPassword = trim($_POST['app_password'] ?? '');
    
    if (!empty($email) && !empty($appPassword)) {
        // Update .env file
        $newEnv = <<<EOT
# ======================================
# EMAIL / SMTP CONFIGURATION
# ======================================
# Gmail App Password (16 chars, generate dari https://myaccount.google.com/apppasswords)

MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=$email
MAIL_PASSWORD=$appPassword
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=$email
MAIL_FROM_NAME=Deadline Manager
EOT;
        
        if (file_put_contents($envFile, $newEnv)) {
            echo "<p style='color: green;'>✅ Configuration saved! Reload page to test.</p>";
            header("Refresh: 2");
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Email - Deadline Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-lg bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">📧 Setup Email SMTP</h1>
        <p class="text-gray-600 mb-6">Konfigurasi email untuk broadcast notifikasi</p>

        <?php if ($setupDone): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                ✅ Email sudah dikonfigurasi!
                <br><small><?= htmlspecialchars($config['MAIL_USERNAME'] ?? '') ?></small>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-semibold mb-2">
                    Email Gmail <span class="text-red-500">*</span>
                </label>
                <input 
                    type="email" 
                    name="email" 
                    value="<?= htmlspecialchars($config['MAIL_USERNAME'] ?? '') ?>"
                    placeholder="your-email@gmail.com"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500"
                >
                <small class="text-gray-500">Gunakan email Gmail yang sudah enable 2FA</small>
            </div>

            <div>
                <label class="block text-gray-700 font-semibold mb-2">
                    App Password <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    name="app_password" 
                    value="<?= htmlspecialchars($config['MAIL_PASSWORD'] ?? '') ?>"
                    placeholder="abcd efgh ijkl mnop"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 font-mono"
                >
                <small class="text-gray-500">16 karakter dari https://myaccount.google.com/apppasswords</small>
            </div>

            <button 
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded-lg transition"
            >
                Simpan Konfigurasi
            </button>
        </form>

        <div class="mt-8 border-t pt-6">
            <h2 class="font-bold text-gray-800 mb-4">📋 Panduan Setup Gmail</h2>
            <ol class="space-y-2 text-sm text-gray-700">
                <li><strong>1.</strong> Buka <a href="https://myaccount.google.com/security" target="_blank" class="text-blue-600 underline">Google Account Security</a></li>
                <li><strong>2.</strong> Aktifkan "2-Step Verification" (jika belum)</li>
                <li><strong>3.</strong> Buka <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-blue-600 underline">App Passwords</a></li>
                <li><strong>4.</strong> Pilih "Mail" dan "Windows Computer"</li>
                <li><strong>5.</strong> Copy password yang dihasilkan (16 karakter)</li>
                <li><strong>6.</strong> Paste di form di atas</li>
            </ol>
        </div>

        <?php if ($setupDone): ?>
            <a href="debug_email.php" class="mt-6 inline-block w-full text-center bg-green-600 hover:bg-green-700 text-white font-semibold py-2 rounded-lg transition">
                🧪 Test Email Connection
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
