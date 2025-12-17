<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../vendor/PHPMailer/src/SMTP.php';

class MailerService {

    private $mail;
    private $config;

    public function __construct() {
        // Load config safely
        $configPath = __DIR__ . '/../../config/mailer.php';
        if (!file_exists($configPath)) {
            throw new Exception("Config file not found: $configPath");
        }
        
        $this->config = include $configPath;
        
        if (!is_array($this->config) || empty($this->config['smtp'])) {
            throw new Exception("Invalid mailer configuration - check .env file");
        }
        
        // Check if email is configured (not placeholder)
        $email = $this->config['smtp']['username'] ?? '';
        if (empty($email) || $email === 'your-email@gmail.com') {
            throw new Exception("Email not configured. Please visit /setup_email.php to setup Gmail credentials.");
        }
        
        $password = $this->config['smtp']['password'] ?? '';
        if (empty($password) || $password === 'abcd efgh ijkl mnop') {
            throw new Exception("App password not configured. Please visit /setup_email.php to setup Gmail credentials.");
        }
        
        $this->mail = new PHPMailer(true);

        try {
            // SMTP CONFIG
            $this->mail->isSMTP();
            $this->mail->Host       = $this->config['smtp']['host'] ?? 'smtp.gmail.com';
            $this->mail->Port       = $this->config['smtp']['port'] ?? 587;
            $this->mail->SMTPAuth   = true;
            $this->mail->Username   = $email;
            $this->mail->Password   = $password;
            $this->mail->SMTPSecure = ($this->config['smtp']['encryption'] ?? 'tls') === 'ssl' 
                ? PHPMailer::ENCRYPTION_SMTPS 
                : PHPMailer::ENCRYPTION_STARTTLS;

            // Pengirim
            $fromAddr = $this->config['smtp']['from']['address'] ?? $email;
            $fromName = $this->config['smtp']['from']['name'] ?? 'Deadline Manager';
            $this->mail->setFrom($fromAddr, $fromName);

            $this->mail->isHTML(true);
            $this->mail->CharSet = 'UTF-8';

        } catch (Exception $e) {
            error_log("MailerService Init Error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Kirim email
     */
    public function sendEmail($to, $subject, $body) {
        try {
            // Validate email
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                error_log("MailerService: Invalid email: $to");
                return false;
            }

            // Clear previous recipients and attachments
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();
            $this->mail->clearCCs();
            $this->mail->clearBCCs();
            
            // Add recipient
            $this->mail->addAddress($to);
            
            // Set content
            $this->mail->Subject = $subject;
            $this->mail->Body    = $body;
            $this->mail->AltBody = strip_tags($body);

            // Send with fresh SMTP connection handling
            $result = false;
            try {
                $result = $this->mail->send();
            } catch (Exception $e) {
                error_log("MailerService Send Exception: " . $e->getMessage());
                
                // Try to reconnect and resend
                try {
                    $this->mail->smtpClose();
                    // Reinitialize SMTP
                    $this->mail->isSMTP();
                    $result = $this->mail->send();
                } catch (Exception $retryE) {
                    error_log("MailerService Retry Send Failed: " . $retryE->getMessage());
                    return false;
                }
            }
            
            if (!$result) {
                error_log("MailerService SendEmail failed for $to: " . $this->mail->ErrorInfo);
            } else {
                error_log("MailerService: Email sent to $to");
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("MailerService SendEmail Exception for $to: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Alias untuk sendEmail
     */
    public function sendMail($to, $subject, $body) {
        return $this->sendEmail($to, $subject, $body);
    }

    /**
     * Test koneksi SMTP
     */
    public function testConnection() {
        try {
            $this->mail->smtpConnect();
            $connected = $this->mail->smtp->connected();
            $this->mail->smtpClose();
            return $connected;
        } catch (Exception $e) {
            error_log("MailerService Test Connection Error: " . $e->getMessage());
            return false;
        }
    }
}

