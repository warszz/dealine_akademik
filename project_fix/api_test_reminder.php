<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Check session
if (!isset($_SESSION["user"]) || !is_array($_SESSION["user"])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

header('Content-Type: application/json');

$user_id = $_SESSION["user"]["id"];
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

$output = [];

try {
    // Ambil deadline
    $sql = "SELECT d.*, u.id as user_id, u.fullname
            FROM deadlines d
            JOIN users u ON d.user_id = u.id
            WHERE d.status = 'sedang'
            AND (d.due_date = ? OR d.due_date = ?)
            AND d.user_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$today, $tomorrow, $user_id]);
    $data = $stmt->fetchAll(\PDO::FETCH_ASSOC);
    
    $output[] = "Found " . count($data) . " deadlines for today/tomorrow";
    
    $success_count = 0;
    $failed_count = 0;
    
    foreach ($data as $d) {
        $judul = $d['title'];
        $tgl = $d['due_date'];
        
        // Tentukan H-0 atau H-1
        if ($d['due_date'] == $tomorrow) {
            $notifTitle = "Reminder H-1: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
            $type = 'warning';
            $label = 'H-1';
        } else {
            $notifTitle = "Reminder Hari-H: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
            $type = 'success';
            $label = 'H-0';
        }
        
        // Insert ke notifications
        $notif = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, notification_type, status, created_at, is_read)
            VALUES (?, ?, ?, ?, ?, NOW(), 0)
        ");
        $res1 = $notif->execute([$user_id, $notifTitle, $notifMsg, 'automated', 'sent']);
        
        // Insert ke user_notifications
        $userNotif = $pdo->prepare("
            INSERT INTO user_notifications (user_id, title, message, type, is_read)
            VALUES (?, ?, ?, ?, 0)
        ");
        $res2 = $userNotif->execute([$user_id, $notifTitle, $notifMsg, $type]);
        
        if ($res1 && $res2) {
            $output[] = "✅ [$label] $judul - OK";
            $success_count++;
        } else {
            $output[] = "❌ [$label] $judul - FAILED";
            $failed_count++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'total' => count($data),
        'success_count' => $success_count,
        'failed_count' => $failed_count,
        'output' => $output
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'output' => $output
    ]);
}
