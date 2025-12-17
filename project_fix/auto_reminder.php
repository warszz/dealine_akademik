<?php
// Set output buffering untuk response cepat
ob_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Services\MailerService;

date_default_timezone_set('Asia/Jakarta');
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

// Log start
error_log("[AUTO_REMINDER] Starting at " . date('Y-m-d H:i:s'));

// Init MailerService
try {
    $mailer = new MailerService();
    error_log("[AUTO_REMINDER] MailerService initialized");
} catch (Exception $e) {
    error_log("[AUTO_REMINDER] ERROR: " . $e->getMessage());
    exit(1);
}

// Ambil deadline yang perlu diingatkan (gunakan PDO)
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

foreach ($data as $d) {

    try {
        $judul = $d['title'];
        $tgl   = $d['due_date'];
        $user_id = $d['user_id'];
        $email = $d['email'];

        // ================= H-1 (BESOK) =================
        if ($d['due_date'] == $tomorrow) {

            $subject = "📌 Reminder H-1: $judul";
            $message = "Besok adalah batas waktu tugas: $judul\nDeadline: $tgl.";

            // Kirim email
            $emailSent = $mailer->sendMail($email, $subject, $message);

            // 🔔 SIMPAN NOTIFIKASI APLIKASI (gunakan PDO)
            $notifTitle = "Reminder H-1: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
            
            // Insert ke tabel notifications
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
            if (!$result) {
                $errorInfo = $notif->errorInfo();
                error_log("H-1 notifications DB Error for user $user_id: " . implode(" | ", $errorInfo));
            }

            // Insert ke tabel user_notifications
            $userNotif = $pdo->prepare("
                INSERT INTO user_notifications (user_id, title, message, type, is_read)
                VALUES (?, ?, ?, ?, 0)
            ");
            $result2 = $userNotif->execute([
                $user_id,
                $notifTitle,
                $notifMsg,
                'warning'  // H-1 = warning
            ]);
            if (!$result2) {
                $errorInfo2 = $userNotif->errorInfo();
                error_log("H-1 user_notifications DB Error for user $user_id: " . implode(" | ", $errorInfo2));
            }
        }

        // ================= H-0 (HARI INI) =================
        if ($d['due_date'] == $today) {

            $subject = "⏰ Reminder Hari-H: $judul";
            $message = "Hari ini adalah deadline tugas: $judul\nDeadline: $tgl.";

            // Kirim email
            $emailSent = $mailer->sendMail($email, $subject, $message);

            // 🔔 SIMPAN NOTIFIKASI APLIKASI
            $notifTitle = "Reminder Hari-H: $judul";
            $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
            
            // Insert ke tabel notifications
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
            if (!$result) {
                $errorInfo = $notif->errorInfo();
                error_log("H-0 notifications DB Error for user $user_id: " . implode(" | ", $errorInfo));
            }

            // Insert ke tabel user_notifications
            $userNotif = $pdo->prepare("
                INSERT INTO user_notifications (user_id, title, message, type, is_read)
                VALUES (?, ?, ?, ?, 0)
            ");
            $result2 = $userNotif->execute([
                $user_id,
                $notifTitle,
                $notifMsg,
                'success'  // H-0 = success (deadline hari ini)
            ]);
            if (!$result2) {
                $errorInfo2 = $userNotif->errorInfo();
                error_log("H-0 user_notifications DB Error for user $user_id: " . implode(" | ", $errorInfo2));
            }
        }

    } catch (Exception $e) {
        error_log("Auto Reminder Error: " . $e->getMessage());
    }
}

// Log completion dan flush output
error_log("[AUTO_REMINDER] Completed at " . date('Y-m-d H:i:s'));
ob_end_flush();

echo "✅ Reminder selesai dijalankan pada " . date('Y-m-d H:i:s') . ".\n";
exit;
