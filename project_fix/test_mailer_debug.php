<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/vendor/autoload.php';

use App\Services\MailerService;

date_default_timezone_set('Asia/Jakarta');

// Check session - login.php set $_SESSION["user"] as array
if (!isset($_SESSION["user"]) || !is_array($_SESSION["user"])) {
    die("❌ Anda harus login terlebih dahulu!");
}

$current_user_id = $_SESSION["user"]["id"];

echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; font-size: 12px;'>";
echo "=== DETAILED EMAIL SERVICE DEBUG ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// Get user info
$userStmt = $pdo->prepare("SELECT id, fullname, email FROM users WHERE id = ?");
$userStmt->execute([$current_user_id]);
$user = $userStmt->fetch(\PDO::FETCH_ASSOC);

echo "User: " . $user['fullname'] . " (" . $user['email'] . ")\n\n";

// ========== 1. CHECK .ENV FILE ==========
echo "1️⃣ Check .env File:\n";
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    echo "✅ .env exists\n";
    $envContent = file_get_contents($envFile);
    $lines = explode("\n", $envContent);
    foreach ($lines as $line) {
        if (strpos($line, 'MAIL_') === 0) {
            // Mask password
            if (strpos($line, 'MAIL_PASSWORD') !== false) {
                echo "  " . substr($line, 0, 20) . "=***MASKED***\n";
            } else {
                echo "  $line\n";
            }
        }
    }
} else {
    echo "❌ .env NOT found at: $envFile\n";
}
echo "\n";

// ========== 2. CHECK MAILER CONFIG ==========
echo "2️⃣ Check Mailer Config:\n";
$configFile = __DIR__ . '/config/mailer.php';
if (file_exists($configFile)) {
    echo "✅ config/mailer.php exists\n";
    try {
        $config = include $configFile;
        echo "  Config loaded: " . (is_array($config) ? "YES" : "NO") . "\n";
        if (is_array($config)) {
            echo "  SMTP config: " . (isset($config['smtp']) ? "YES" : "NO") . "\n";
            if (isset($config['smtp'])) {
                echo "    Host: " . ($config['smtp']['host'] ?? 'NOT SET') . "\n";
                echo "    Port: " . ($config['smtp']['port'] ?? 'NOT SET') . "\n";
                echo "    Username: " . ($config['smtp']['username'] ?? 'NOT SET') . "\n";
                echo "    Password: " . (isset($config['smtp']['password']) && !empty($config['smtp']['password']) ? "SET" : "NOT SET") . "\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Error loading config: " . $e->getMessage() . "\n";
    }
} else {
    echo "❌ config/mailer.php NOT found\n";
}
echo "\n";

// ========== 3. INITIALIZE MAILER SERVICE ==========
echo "3️⃣ Initialize MailerService:\n";
try {
    $mailer = new MailerService();
    echo "✅ MailerService initialized successfully\n";
} catch (Exception $e) {
    echo "❌ MailerService Error: " . $e->getMessage() . "\n";
    echo "</pre>";
    exit;
}
echo "\n";

// ========== 4. TEST SEND EMAIL ==========
echo "4️⃣ Test Send Email:\n";
echo "To: " . $user['email'] . "\n";
echo "Subject: Test Email from Deadline Manager\n";
echo "Message: This is a test email...\n\n";

try {
    echo "Calling sendEmail()...\n";
    $result = $mailer->sendEmail(
        $user['email'],
        "Test Email from Deadline Manager",
        "This is a test email to verify the email service is working correctly.\n\nTime: " . date('Y-m-d H:i:s')
    );
    
    echo "Result: " . ($result ? "TRUE (sent)" : "FALSE (not sent)") . "\n";
    
    if (!$result) {
        echo "⚠️  Email returned FALSE but no exception thrown\n";
        echo "Checking PHP error log...\n";
        
        // Try to get last error
        $lastError = error_get_last();
        if ($lastError) {
            echo "Last PHP Error: " . $lastError['message'] . "\n";
            echo "File: " . $lastError['file'] . ":" . $lastError['line'] . "\n";
        }
    } else {
        echo "✅ Email sent successfully!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Exception caught:\n";
    echo "  Message: " . $e->getMessage() . "\n";
    echo "  File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "  Code: " . $e->getCode() . "\n";
}

echo "\n";

// ========== 5. CHECK ERROR LOG ==========
echo "5️⃣ PHP Error Log (Recent):\n";
$errorLogPath = ini_get('error_log');
if ($errorLogPath && file_exists($errorLogPath)) {
    echo "Error log: $errorLogPath\n";
    $lines = file($errorLogPath);
    $recent = array_slice($lines, -10);
    echo "Last 10 lines:\n";
    foreach ($recent as $line) {
        echo "  " . trim($line) . "\n";
    }
} else {
    echo "⚠️  Error log not found or not configured\n";
    echo "  Configured at: " . ($errorLogPath ?: "NOT SET") . "\n";
}

echo "\n✅ Debug Complete!\n";
echo "</pre>";
