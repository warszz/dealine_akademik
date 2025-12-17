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
echo "=== AUTO REMINDER TEST - USER: $current_user_id ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// ========== 1. GET CURRENT USER INFO ==========
echo "1️⃣ Current User Info:\n";
$userStmt = $pdo->prepare("SELECT id, fullname, email, role FROM users WHERE id = ?");
$userStmt->execute([$current_user_id]);
$user = $userStmt->fetch(\PDO::FETCH_ASSOC);

if (!$user) {
    echo "❌ User tidak ditemukan!\n";
    exit;
}

echo "  ID: " . $user['id'] . "\n";
echo "  Name: " . $user['fullname'] . "\n";
echo "  Email: " . $user['email'] . "\n";
echo "  Role: " . $user['role'] . "\n\n";

// ========== 2. TEST DATABASE CONNECTION ==========
echo "2️⃣ Database Connection:\n";
try {
    $test = $pdo->query("SELECT 1")->fetch();
    echo "✅ Connected\n\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n\n";
    exit;
}

// ========== 3. TEST EMAIL SERVICE ==========
echo "3️⃣ Email Service:\n";
try {
    $mailer = new MailerService();
    echo "✅ Initialized\n\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n\n";
    exit;
}

// ========== 4. GET USER'S DEADLINES FOR TODAY/TOMORROW ==========
echo "4️⃣ User's Deadlines (Today/Tomorrow):\n";
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));
echo "Today: $today | Tomorrow: $tomorrow\n\n";

$sql = "SELECT id, title, due_date, status, description
        FROM deadlines
        WHERE user_id = ?
        AND status = 'sedang'
        AND (due_date = ? OR due_date = ?)
        ORDER BY due_date";

$stmt = $pdo->prepare($sql);
$stmt->execute([$current_user_id, $today, $tomorrow]);
$deadlines = $stmt->fetchAll(\PDO::FETCH_ASSOC);

echo "Found: " . count($deadlines) . " deadline(s)\n";

if (count($deadlines) == 0) {
    echo "⚠️  Tidak ada deadline untuk hari ini/besok!\n";
    echo "\nDeadline user ini:\n";
    $allDeadlines = $pdo->prepare("SELECT id, title, due_date, status FROM deadlines WHERE user_id = ? ORDER BY due_date DESC LIMIT 10");
    $allDeadlines->execute([$current_user_id]);
    $all = $allDeadlines->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($all as $d) {
        echo "- $d[title] (Due: $d[due_date], Status: $d[status])\n";
    }
    echo "</pre>";
    exit;
}

foreach ($deadlines as $d) {
    echo "  • " . $d['title'] . " (Due: " . $d['due_date'] . ", Status: " . $d['status'] . ")\n";
}
echo "\n";

// ========== 5. TEST SEND EMAIL & INSERT DB FOR EACH DEADLINE ==========
echo "5️⃣ Testing Email Send & DB Insert:\n\n";

$success = 0;
$failed = 0;

foreach ($deadlines as $d) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Processing: " . $d['title'] . "\n";
    
    $deadline_id = $d['id'];
    $judul = $d['title'];
    $tgl = $d['due_date'];
    
    // Tentukan H-0 atau H-1
    if ($d['due_date'] == $tomorrow) {
        $notifType = 'H-1 (Tomorrow)';
        $subject = "📌 Reminder H-1: $judul";
        $message = "Besok adalah batas waktu tugas: $judul\nDeadline: $tgl";
        $notifTitle = "Reminder H-1: $judul";
        $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
        $type = 'warning';
    } else {
        $notifType = 'H-0 (Today)';
        $subject = "⏰ Reminder Hari-H: $judul";
        $message = "Hari ini adalah deadline tugas: $judul\nDeadline: $tgl";
        $notifTitle = "Reminder Hari-H: $judul";
        $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
        $type = 'success';
    }
    
    echo "Type: $notifType\n";
    
    // STEP 1: SEND EMAIL
    echo "  Step 1 - Send Email to: " . $user['email'] . "... ";
    try {
        $emailSent = $mailer->sendEmail($user['email'], $subject, $message);
        if ($emailSent) {
            echo "✅ Sent\n";
        } else {
            echo "❌ Failed (no exception)\n";
        }
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "\n";
        $emailSent = false;
    }
    
    // STEP 2: INSERT TO notifications TABLE
    echo "  Step 2 - Insert to notifications... ";
    try {
        $notif = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, notification_type, status, created_at, is_read)
            VALUES (?, ?, ?, ?, ?, NOW(), 0)
        ");
        $result = $notif->execute([
            $current_user_id,
            $notifTitle,
            $notifMsg,
            'automated',
            $emailSent ? 'sent' : 'failed'
        ]);
        
        if ($result) {
            $notif_id = $pdo->lastInsertId();
            echo "✅ OK (ID: $notif_id)\n";
        } else {
            $error = $notif->errorInfo();
            echo "❌ SQLSTATE: " . $error[0] . " | Code: " . $error[1] . " | Msg: " . $error[2] . "\n";
        }
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "\n";
    }
    
    // STEP 3: INSERT TO user_notifications TABLE
    echo "  Step 3 - Insert to user_notifications... ";
    try {
        $userNotif = $pdo->prepare("
            INSERT INTO user_notifications (user_id, title, message, type, is_read)
            VALUES (?, ?, ?, ?, 0)
        ");
        $result2 = $userNotif->execute([
            $current_user_id,
            $notifTitle,
            $notifMsg,
            $type
        ]);
        
        if ($result2) {
            $user_notif_id = $pdo->lastInsertId();
            echo "✅ OK (ID: $user_notif_id)\n";
            $success++;
        } else {
            $error2 = $userNotif->errorInfo();
            echo "❌ SQLSTATE: " . $error2[0] . " | Code: " . $error2[1] . " | Msg: " . $error2[2] . "\n";
            $failed++;
        }
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "\n";
        $failed++;
    }
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "6️⃣ SUMMARY:\n";
echo "✅ Success: $success\n";
echo "❌ Failed: $failed\n";

// ========== 7. VERIFY DATA ==========
echo "\n7️⃣ Verify - Recent Notifications (All Users):\n";
$verifyNotif = $pdo->query("SELECT id, user_id, title, created_at FROM notifications ORDER BY id DESC LIMIT 5");
$recent = $verifyNotif->fetchAll(\PDO::FETCH_ASSOC);
foreach ($recent as $r) {
    $mark = ($r['user_id'] == $current_user_id) ? "👉 " : "  ";
    echo "$mark- ID: " . $r['id'] . ", User: " . $r['user_id'] . ", Title: " . $r['title'] . ", Time: " . $r['created_at'] . "\n";
}

echo "\n8️⃣ Verify - Recent User Notifications (All Users):\n";
$verifyUserNotif = $pdo->query("SELECT id, user_id, title, created_at FROM user_notifications ORDER BY id DESC LIMIT 5");
$recentUser = $verifyUserNotif->fetchAll(\PDO::FETCH_ASSOC);
foreach ($recentUser as $r) {
    $mark = ($r['user_id'] == $current_user_id) ? "👉 " : "  ";
    echo "$mark- ID: " . $r['id'] . ", User: " . $r['user_id'] . ", Title: " . $r['title'] . ", Time: " . $r['created_at'] . "\n";
}

echo "\n✅ Test Complete!\n";
echo "</pre>";
