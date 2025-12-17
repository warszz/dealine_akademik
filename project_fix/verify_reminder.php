<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Check session - login.php set $_SESSION["user"] as array
if (!isset($_SESSION["user"]) || !is_array($_SESSION["user"])) {
    die("❌ Anda harus login terlebih dahulu!");
}

$user_id = $_SESSION["user"]["id"];
$user_fullname = $_SESSION["user"]["fullname"];
$user_email = $_SESSION["user"]["email"];

// Get user info from DB
$stmt = $pdo->prepare("SELECT fullname, email FROM users WHERE id = ?")->fetchAll(\PDO::FETCH_ASSOC);
if (empty($stmt)) die("❌ User not found");
$user = $stmt[0];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Verifikasi Auto Reminder</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        tr:hover { background: #f5f5f5; }
        .success { color: green; font-weight: bold; }
        .failed { color: red; font-weight: bold; }
        .info { color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ Verifikasi Auto Reminder System</h1>
        
        <div class="section">
            <h2>User Info</h2>
            <p><strong>Name:</strong> <?= htmlspecialchars($user['fullname']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        </div>

        <div class="section">
            <h2>1. Deadlines (Today/Tomorrow)</h2>
            <?php
            $today = date("Y-m-d");
            $tomorrow = date("Y-m-d", strtotime("+1 day"));
            
            $stmt = $pdo->prepare("
                SELECT id, title, due_date, status
                FROM deadlines
                WHERE user_id = ? AND status = 'sedang' AND (due_date = ? OR due_date = ?)
                ORDER BY due_date
            ");
            $stmt->execute([$user_id, $today, $tomorrow]);
            $deadlines = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            if (empty($deadlines)) {
                echo "<p class='failed'>❌ No deadlines found for today/tomorrow</p>";
            } else {
                echo "<p class='success'>✅ Found " . count($deadlines) . " deadline(s)</p>";
                echo "<table>
                    <tr><th>Title</th><th>Due Date</th><th>Type</th></tr>";
                foreach ($deadlines as $d) {
                    $type = ($d['due_date'] == $today) ? "H-0 (Today)" : "H-1 (Tomorrow)";
                    echo "<tr><td>" . htmlspecialchars($d['title']) . "</td><td>" . $d['due_date'] . "</td><td>$type</td></tr>";
                }
                echo "</table>";
            }
            ?>
        </div>

        <div class="section">
            <h2>2. Notifications in DB</h2>
            <?php
            $stmt = $pdo->prepare("
                SELECT id, title, message, status, created_at
                FROM notifications
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 20
            ");
            $stmt->execute([$user_id]);
            $notifs = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            if (empty($notifs)) {
                echo "<p class='failed'>❌ No notifications found</p>";
            } else {
                echo "<p class='success'>✅ Found " . count($notifs) . " notification(s)</p>";
                echo "<table>
                    <tr><th>Title</th><th>Status</th><th>Created</th></tr>";
                foreach ($notifs as $n) {
                    $status = $n['status'] == 'sent' ? '<span class="success">✅ Sent</span>' : '<span class="failed">❌ Failed</span>';
                    echo "<tr><td>" . htmlspecialchars($n['title']) . "</td><td>$status</td><td class='info'>" . $n['created_at'] . "</td></tr>";
                }
                echo "</table>";
            }
            ?>
        </div>

        <div class="section">
            <h2>3. User Notifications in DB</h2>
            <?php
            $stmt = $pdo->prepare("
                SELECT id, title, type, is_read, created_at
                FROM user_notifications
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT 20
            ");
            $stmt->execute([$user_id]);
            $userNotifs = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            if (empty($userNotifs)) {
                echo "<p class='failed'>❌ No user notifications found</p>";
            } else {
                echo "<p class='success'>✅ Found " . count($userNotifs) . " user notification(s)</p>";
                echo "<table>
                    <tr><th>Title</th><th>Type</th><th>Read</th><th>Created</th></tr>";
                foreach ($userNotifs as $u) {
                    $read = $u['is_read'] ? '✅ Yes' : '❌ No';
                    echo "<tr><td>" . htmlspecialchars($u['title']) . "</td><td>" . $u['type'] . "</td><td>$read</td><td class='info'>" . $u['created_at'] . "</td></tr>";
                }
                echo "</table>";
            }
            ?>
        </div>

        <div class="section">
            <h2>Summary</h2>
            <?php
            $deadline_count = count($deadlines);
            $notif_count = count($notifs);
            $user_notif_count = count($userNotifs);
            
            echo "<p>";
            if ($deadline_count > 0) {
                echo "✅ <strong>$deadline_count</strong> deadline(s) ready for reminder<br>";
            }
            
            if ($notif_count > 0) {
                echo "✅ <strong>$notif_count</strong> notification record(s) in database<br>";
            } else {
                echo "❌ <strong>0</strong> notification records - emails may not have been sent<br>";
            }
            
            if ($user_notif_count > 0) {
                echo "✅ <strong>$user_notif_count</strong> user notification record(s) in database<br>";
            } else {
                echo "❌ <strong>0</strong> user notification records<br>";
            }
            
            if ($deadline_count > 0 && $notif_count > 0 && $user_notif_count > 0) {
                echo "<br><strong style='color: green; font-size: 16px;'>✅ AUTO REMINDER SYSTEM WORKING!</strong>";
            } else if ($deadline_count == 0) {
                echo "<br><strong style='color: orange;'>⚠️ No deadlines to send reminders for</strong>";
            } else {
                echo "<br><strong style='color: red;'>❌ Something is not working - check error log</strong>";
            }
            echo "</p>";
            ?>
        </div>
    </div>
</body>
</html>
