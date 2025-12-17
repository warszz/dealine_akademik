<?php
// Set output buffering
ob_start();

require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Jakarta');
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

// Log start
error_log("[AUTO_REMINDER_DB] Starting at " . date('Y-m-d H:i:s'));
echo "Starting at " . date('Y-m-d H:i:s') . "\n";

// Ambil deadline yang perlu diingatkan
$sql = "SELECT d.*, u.id as user_id, u.email, u.fullname
        FROM deadlines d
        JOIN users u ON d.user_id = u.id
        WHERE d.status = 'sedang'
        AND (
            (d.due_date = :today)
            OR
            (d.due_date = :tomorrow)
        )";

$stmt = $pdo->prepare($sql);
$stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
$data = $stmt->fetchAll(\PDO::FETCH_ASSOC);

$total = count($data);
echo "Found $total deadlines\n";
error_log("[AUTO_REMINDER_DB] Found $total deadlines");

$success = 0;
$failed = 0;

foreach ($data as $d) {
    $judul = $d['title'];
    $tgl = $d['due_date'];
    $user_id = $d['user_id'];
    $email = $d['email'];
    $fullname = $d['fullname'];

    try {
        // ================= H-1 (BESOK) =================
        if ($d['due_date'] == $tomorrow) {
            $notifTitle = "Reminder H-1: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
            $type = 'warning';
            
            echo "\n[H-1] $fullname - $judul\n";

            // Insert ke tabel notifications
            try {
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, notification_type, status, created_at, is_read)
                    VALUES (?, ?, ?, ?, ?, NOW(), 0)
                ");
                $result = $notif->execute([
                    $user_id,
                    $notifTitle,
                    $notifMsg,
                    'automated',
                    'sent'
                ]);
                
                if ($result) {
                    $notif_id = $pdo->lastInsertId();
                    echo "  ✅ notifications: ID $notif_id\n";
                    error_log("[AUTO_REMINDER_DB] H-1 notifications saved: ID=$notif_id for user=$user_id");
                } else {
                    $error = $notif->errorInfo();
                    echo "  ❌ notifications: " . $error[2] . "\n";
                    error_log("[AUTO_REMINDER_DB] H-1 notifications failed: " . implode("|", $error));
                }
            } catch (Exception $e) {
                echo "  ❌ notifications exception: " . $e->getMessage() . "\n";
                error_log("[AUTO_REMINDER_DB] H-1 notifications exception: " . $e->getMessage());
            }

            // Insert ke tabel user_notifications
            try {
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
                    $user_notif_id = $pdo->lastInsertId();
                    echo "  ✅ user_notifications: ID $user_notif_id\n";
                    error_log("[AUTO_REMINDER_DB] H-1 user_notifications saved: ID=$user_notif_id for user=$user_id");
                    $success++;
                } else {
                    $error2 = $userNotif->errorInfo();
                    echo "  ❌ user_notifications: " . $error2[2] . "\n";
                    error_log("[AUTO_REMINDER_DB] H-1 user_notifications failed: " . implode("|", $error2));
                    $failed++;
                }
            } catch (Exception $e) {
                echo "  ❌ user_notifications exception: " . $e->getMessage() . "\n";
                error_log("[AUTO_REMINDER_DB] H-1 user_notifications exception: " . $e->getMessage());
                $failed++;
            }
        }

        // ================= H-0 (HARI INI) =================
        if ($d['due_date'] == $today) {
            $notifTitle = "Reminder Hari-H: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
            $type = 'success';
            
            echo "\n[H-0] $fullname - $judul\n";

            // Insert ke tabel notifications
            try {
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, notification_type, status, created_at, is_read)
                    VALUES (?, ?, ?, ?, ?, NOW(), 0)
                ");
                $result = $notif->execute([
                    $user_id,
                    $notifTitle,
                    $notifMsg,
                    'automated',
                    'sent'
                ]);
                
                if ($result) {
                    $notif_id = $pdo->lastInsertId();
                    echo "  ✅ notifications: ID $notif_id\n";
                    error_log("[AUTO_REMINDER_DB] H-0 notifications saved: ID=$notif_id for user=$user_id");
                } else {
                    $error = $notif->errorInfo();
                    echo "  ❌ notifications: " . $error[2] . "\n";
                    error_log("[AUTO_REMINDER_DB] H-0 notifications failed: " . implode("|", $error));
                }
            } catch (Exception $e) {
                echo "  ❌ notifications exception: " . $e->getMessage() . "\n";
                error_log("[AUTO_REMINDER_DB] H-0 notifications exception: " . $e->getMessage());
            }

            // Insert ke tabel user_notifications
            try {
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
                    $user_notif_id = $pdo->lastInsertId();
                    echo "  ✅ user_notifications: ID $user_notif_id\n";
                    error_log("[AUTO_REMINDER_DB] H-0 user_notifications saved: ID=$user_notif_id for user=$user_id");
                    $success++;
                } else {
                    $error2 = $userNotif->errorInfo();
                    echo "  ❌ user_notifications: " . $error2[2] . "\n";
                    error_log("[AUTO_REMINDER_DB] H-0 user_notifications failed: " . implode("|", $error2));
                    $failed++;
                }
            } catch (Exception $e) {
                echo "  ❌ user_notifications exception: " . $e->getMessage() . "\n";
                error_log("[AUTO_REMINDER_DB] H-0 user_notifications exception: " . $e->getMessage());
                $failed++;
            }
        }

    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        error_log("[AUTO_REMINDER_DB] Error: " . $e->getMessage());
        $failed++;
    }
}

// Summary
echo "\n" . str_repeat("=", 50) . "\n";
echo "SUCCESS: $success\n";
echo "FAILED: $failed\n";
echo "TOTAL: $total\n";
echo "Completed at " . date('Y-m-d H:i:s') . "\n";

error_log("[AUTO_REMINDER_DB] Completed: success=$success, failed=$failed, total=$total");

ob_end_flush();
exit;
