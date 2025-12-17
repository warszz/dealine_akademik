<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/vendor/autoload.php';

use App\Services\MailerService;

date_default_timezone_set('Asia/Jakarta');

echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; font-size: 12px;'>";
echo "=== AUTO REMINDER TEST DEBUG ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// ========== 1. TEST DATABASE CONNECTION ==========
echo "1️⃣ Testing Database Connection...\n";
try {
    $test = $pdo->query("SELECT 1")->fetch();
    echo "✅ Database connected\n\n";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n\n";
    exit;
}

// ========== 2. TEST EMAIL SERVICE ==========
echo "2️⃣ Testing Email Service...\n";
try {
    $mailer = new MailerService();
    echo "✅ MailerService initialized\n\n";
} catch (Exception $e) {
    echo "❌ MailerService Error: " . $e->getMessage() . "\n\n";
    exit;
}

// ========== 3. GET TODAY/TOMORROW DEADLINES ==========
echo "3️⃣ Fetching Deadlines for Today/Tomorrow...\n";
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));
echo "Today: $today | Tomorrow: $tomorrow\n";

$sql = "SELECT d.*, u.id as user_id, u.email, u.fullname
        FROM deadlines d
        JOIN users u ON d.user_id = u.id
        WHERE d.status = 'sedang'
        AND (d.due_date = :today OR d.due_date = :tomorrow)";

$stmt = $pdo->prepare($sql);
$stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
$data = $stmt->fetchAll(\PDO::FETCH_ASSOC);

echo "Found " . count($data) . " deadlines\n";
if (count($data) == 0) {
    echo "⚠️  No deadlines found. Maybe there's no deadline with status='sedang' for today/tomorrow?\n";
    echo "Query: $sql\n";
    echo "\n4️⃣ List ALL active deadlines:\n";
    $checkSql = "SELECT id, title, due_date, status, user_id FROM deadlines WHERE status = 'sedang' ORDER BY due_date";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute();
    $allData = $checkStmt->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($allData as $item) {
        echo "- " . $item['title'] . " (Due: " . $item['due_date'] . ", User: " . $item['user_id'] . ")\n";
    }
    echo "</pre>";
    exit;
}

echo "Details:\n";
foreach ($data as $i => $d) {
    echo ($i+1) . ". User: " . $d['fullname'] . " (" . $d['email'] . ")\n";
    echo "   Title: " . $d['title'] . "\n";
    echo "   Due: " . $d['due_date'] . "\n";
}
echo "\n";

// ========== 4. TEST EMAIL SEND & DB INSERT ==========
echo "4️⃣ Testing Email Send & Database Insert...\n\n";

$successCount = 0;
$failCount = 0;

foreach ($data as $d) {
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $judul = $d['title'];
    $user_id = $d['user_id'];
    $email = $d['email'];
    $tgl = $d['due_date'];
    
    echo "Processing: $judul (User: $d[name])\n";
    
    try {
        // Determine H-0 or H-1
        if ($d['due_date'] == $tomorrow) {
            echo "Type: H-1 (Tomorrow)\n";
            $subject = "📌 Reminder H-1: $judul";
            $message = "Besok adalah batas waktu tugas: $judul\nDeadline: $tgl.";
            $notifTitle = "Reminder H-1: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
            $type = 'warning';
        } else if ($d['due_date'] == $today) {
            echo "Type: H-0 (Today)\n";
            $subject = "⏰ Reminder Hari-H: $judul";
            $message = "Hari ini adalah deadline tugas: $judul\nDeadline: $tgl.";
            $notifTitle = "Reminder Hari-H: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
            $type = 'success';
        } else {
            echo "⏭️  Skipping (date mismatch)\n";
            continue;
        }
        
        echo "  By: " . $d['fullname'] . "\n";
        
        // TEST EMAIL SEND
        echo "  📧 Sending email to: $email... ";
        $emailSent = $mailer->sendEmail($email, $subject, $message);
        if ($emailSent) {
            echo "✅ Success\n";
        } else {
            echo "❌ Failed\n";
            $failCount++;
        }
        
        // TEST NOTIFICATIONS TABLE INSERT
        echo "  📝 Inserting to notifications... ";
        $notif = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, notification_type, status, created_at, is_read)
            VALUES (?, ?, ?, ?, ?, NOW(), 0)
        ");
        $result = $notif->execute([
            $user_id,
            $notifTitle,
            $notifMsg,
            'automated',
            $emailSent ? 'sent' : 'failed'
        ]);
        if ($result) {
            echo "✅ Success\n";
        } else {
            $error = $notif->errorInfo();
            echo "❌ Failed: " . implode(" | ", $error) . "\n";
        }
        
        // TEST USER_NOTIFICATIONS TABLE INSERT
        echo "  📬 Inserting to user_notifications... ";
        $userNotif = $pdo->prepare("
            INSERT INTO user_notifications (user_id, title, message, type, is_read)
            VALUES (?, ?, ?, ?, 0)
        ");
        $result2 = $userNotif->execute([
            $user_id,
            $notifTitle,
            $notifMsg,
            $type
        ]);
        if ($result2) {
            echo "✅ Success\n";
            $successCount++;
        } else {
            $error2 = $userNotif->errorInfo();
            echo "❌ Failed: " . implode(" | ", $error2) . "\n";
            $failCount++;
        }
        
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "\n";
        $failCount++;
    }
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "5️⃣ SUMMARY:\n";
echo "✅ Success: $successCount\n";
echo "❌ Failed: $failCount\n";

// Verify data in database
echo "\n6️⃣ Verifying Recent Notifications in DB:\n";
$verifyNotif = $pdo->query("SELECT id, user_id, title, created_at FROM notifications ORDER BY id DESC LIMIT 5");
$recent = $verifyNotif->fetchAll(\PDO::FETCH_ASSOC);
if (count($recent) > 0) {
    foreach ($recent as $r) {
        echo "- ID: " . $r['id'] . ", User: " . $r['user_id'] . ", Title: " . $r['title'] . ", Time: " . $r['created_at'] . "\n";
    }
} else {
    echo "⚠️  No recent notifications found\n";
}

echo "\n7️⃣ Verifying Recent User Notifications in DB:\n";
$verifyUserNotif = $pdo->query("SELECT id, user_id, title, created_at FROM user_notifications ORDER BY id DESC LIMIT 5");
$recentUser = $verifyUserNotif->fetchAll(\PDO::FETCH_ASSOC);
if (count($recentUser) > 0) {
    foreach ($recentUser as $r) {
        echo "- ID: " . $r['id'] . ", User: " . $r['user_id'] . ", Title: " . $r['title'] . ", Time: " . $r['created_at'] . "\n";
    }
} else {
    echo "⚠️  No recent user_notifications found\n";
}

echo "\n✅ Test Complete!\n";
echo "</pre>";
