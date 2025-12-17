<?php
namespace App\Services;

use PDO;

class NotificationService {

    private PDO $db;
    private MailerService $mailer;

    // ✅ PDO & Mailer DI-INJECT
    public function __construct(PDO $pdo, MailerService $mailer) {
        $this->db = $pdo;
        $this->mailer = $mailer;
    }

    /* ============================================================
       KIRIM NOTIFIKASI SINGLE
       ============================================================ */
    public function sendSingle($userId, $email, $title, $message, $channel = 'email') {

        $sent = false;
        $error = null;

        try {
            if ($channel === 'email') {
                $sent = $this->mailer->sendMail($email, $title, $message);
                if (!$sent) {
                    $error = "Email service failed";
                }
            } else {
                $error = "Unknown channel: $channel";
            }
        } catch (\Exception $e) {
            $error = "Exception: " . $e->getMessage();
            error_log("NotificationService SendSingle Error: $error");
        }

        // Simpan ke database
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO notifications 
                (user_id, title, message, notification_type, status, error_text, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $status = $sent ? 'sent' : 'failed';

            $stmt->execute([
                $userId,
                $title,
                $message,
                $channel,
                $status,
                $error,
                date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            error_log("NotificationService DB Insert Error: " . $e->getMessage());
        }

        return $sent;
    }

    /* ============================================================
       KIRIM BROADCAST MASSAL
       ============================================================ */
    public function sendBulk($recipients, $title, $message, $channel = 'email') {

        $summary = ['sent' => 0, 'failed' => 0];

        foreach ($recipients as $r) {
            $success = $this->sendSingle(
                $r['id'],
                $r['email'],
                $title,
                $message,
                $channel
            );

            $success ? $summary['sent']++ : $summary['failed']++;
        }

        return $summary;
    }

    /* ============================================================
       OVERVIEW
       ============================================================ */
    public function overview() {

        $total      = $this->db->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
        $read       = $this->db->query("SELECT COUNT(*) FROM notifications WHERE is_read=1")->fetchColumn();
        $unread     = $this->db->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
        $broadcast  = $this->db->query("SELECT COUNT(*) FROM notifications WHERE notification_type='broadcast'")->fetchColumn();

        $percent = $total > 0 ? round(($read / $total) * 100) : 0;

        return [
            'total'        => (int)$total,
            'read'         => (int)$read,
            'unread'       => (int)$unread,
            'broadcast'    => (int)$broadcast,
            'percent_read' => $percent
        ];
    }

    /* ============================================================
       RECENT LOGS
       ============================================================ */
    public function recent($limit = 20) {
        $limit = (int)$limit;

        $sql = "
            SELECT n.*, u.fullname 
            FROM notifications n
            LEFT JOIN users u ON u.id = n.user_id
            ORDER BY n.created_at DESC
            LIMIT $limit
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       PER USER STATS
       ============================================================ */
    public function perUserStats() {

        $sql = "
            SELECT 
                u.id,
                u.fullname,
                COUNT(n.id) AS total,
                SUM(n.is_read = 1) AS readed,
                SUM(n.is_read = 0) AS unread
            FROM users u
            LEFT JOIN notifications n ON n.user_id = u.id
            GROUP BY u.id
            ORDER BY u.fullname ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       TIME SERIES
       ============================================================ */
    public function timeSeries($days = 30) {

        $stm = $this->db->prepare("
            SELECT DATE(created_at) AS dt, COUNT(*) AS cnt
            FROM notifications
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY dt ASC
        ");

        $stm->execute([$days]);
        return $stm->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentByStatus($status = null, $limit = 20) {

        $limit = (int)$limit;

        // $status bisa 'read', 'unread', atau null (semua)
        if ($status === 'read') {
            $where = "WHERE n.is_read = 1";
        } elseif ($status === 'unread' || $status === 'sent') {
            $where = "WHERE n.is_read = 0";
        } else {
            $where = "";
        }

        $sql = "
            SELECT n.*, u.fullname
            FROM notifications n
            LEFT JOIN users u ON u.id = n.user_id
            $where
            ORDER BY n.created_at DESC
            LIMIT $limit
        ";

        $stm = $this->db->query($sql);
        return $stm->fetchAll(PDO::FETCH_ASSOC);
    }
}
