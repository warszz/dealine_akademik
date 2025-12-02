<?php
use PHPMailer\PHPMailer\PHPMailer;

class Notification {
    public static function sendEmail($to, $subject, $body, $user_id, $deadline_id = null){
        // record to notifications table and attempt sending via PHPMailer
        $pdo = DB::pdo();
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id,deadline_id,channel,status,payload) VALUES (?,?,?,?,?)");
        $payload = json_encode(['to'=>$to,'subject'=>$subject]);
        $stmt->execute([$user_id,$deadline_id,'email','pending',$payload]);
        $notif_id = $pdo->lastInsertId();

        // PHPMailer usage (assume composer autoload and .env SMTP settings)
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = Config::get('SMTP_HOST');
            $mail->SMTPAuth = true;
            $mail->Username = Config::get('SMTP_USER');
            $mail->Password = Config::get('SMTP_PASS');
            $mail->SMTPSecure = 'tls';
            $mail->Port = Config::get('SMTP_PORT',587);
            $mail->setFrom(Config::get('MAIL_FROM','no-reply@example.com'), 'FP Reminder');
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->isHTML(true);
            $mail->send();
            $pdo->prepare("UPDATE notifications SET status='sent' WHERE id=?")->execute([$notif_id]);
            return true;
        } catch (Exception $e){
            $pdo->prepare("UPDATE notifications SET status='failed' WHERE id=?")->execute([$notif_id]);
            return false;
        }
    }
}
