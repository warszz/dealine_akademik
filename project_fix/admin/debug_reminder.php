<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\MailerService;

// Auth admin only
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Auto Reminder - Deadline Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="max-w-4xl mx-auto p-8">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold mb-6">🔍 Debug Auto Reminder</h1>

            <!-- 1. Check Deadlines -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">1️⃣ Cek Deadline (Hari Ini & Besok)</h2>
                <div class="bg-gray-50 p-4 rounded border border-gray-300">
                    <p class="mb-3">Hari ini: <strong><?= date('d F Y', strtotime($today)) ?></strong></p>
                    <p class="mb-3">Besok: <strong><?= date('d F Y', strtotime($tomorrow)) ?></strong></p>

                    <?php
                    $sql = "SELECT d.*, u.id as user_id, u.email, u.fullname
                            FROM deadlines d
                            JOIN users u ON d.user_id = u.id
                            WHERE d.status = 'sedang'
                            AND (
                                (d.due_date = :today)
                                OR
                                (d.due_date = :tomorrow)
                            )
                            ORDER BY d.due_date ASC";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
                    $deadlines = $stmt->fetchAll(\PDO::FETCH_ASSOC);

                    if (empty($deadlines)) {
                        echo "<p class='text-orange-600'>⚠️ Tidak ada deadline hari ini atau besok</p>";
                    } else {
                        echo "<p class='text-green-600 mb-3'>✅ Ditemukan " . count($deadlines) . " deadline(s)</p>";
                        echo "<table class='w-full border-collapse'>";
                        echo "<tr class='bg-gray-200'><th class='border p-2 text-left'>User</th><th class='border p-2 text-left'>Title</th><th class='border p-2 text-left'>Date</th><th class='border p-2 text-left'>Type</th></tr>";
                        foreach ($deadlines as $d) {
                            $type = $d['due_date'] == $today ? 'H-0 (Today)' : 'H-1 (Tomorrow)';
                            $color = $d['due_date'] == $today ? 'bg-red-100' : 'bg-yellow-100';
                            echo "<tr class='$color'>";
                            echo "<td class='border p-2'>" . htmlspecialchars($d['fullname']) . "</td>";
                            echo "<td class='border p-2'>" . htmlspecialchars($d['title']) . "</td>";
                            echo "<td class='border p-2'>" . $d['due_date'] . "</td>";
                            echo "<td class='border p-2'><strong>" . $type . "</strong></td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                    }
                    ?>
                </div>
            </div>

            <!-- 2. Check Email Config -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">2️⃣ Cek Email Configuration</h2>
                <div class="bg-gray-50 p-4 rounded border border-gray-300">
                    <?php
                    $config = include __DIR__ . '/../config/mailer.php';
                    
                    $email = $config['smtp']['username'] ?? 'NOT SET';
                    $pass = $config['smtp']['password'] ?? 'NOT SET';
                    
                    if ($email === 'your-email@gmail.com' || empty($email) || $email === 'NOT SET') {
                        echo "<p class='text-red-600'>❌ Email belum dikonfigurasi!</p>";
                        echo "<p><a href='../setup_email.php' class='text-blue-600 underline'>Setup email di sini</a></p>";
                    } else {
                        echo "<p class='text-green-600'>✅ Email: " . htmlspecialchars($email) . "</p>";
                        echo "<p class='text-green-600'>✅ App Password: " . str_repeat('*', strlen($pass) - 4) . substr($pass, -4) . "</p>";
                    }
                    ?>
                </div>
            </div>

            <!-- 3. Run Auto Reminder -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">3️⃣ Run Auto Reminder (MANUAL)</h2>
                <div class="bg-gray-50 p-4 rounded border border-gray-300">
                    <form method="POST">
                        <button type="submit" name="run_reminder" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                            ▶️ Run Auto Reminder NOW
                        </button>
                    </form>

                    <?php
                    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_reminder'])) {
                        echo "<div class='mt-4 p-4 bg-blue-100 border border-blue-500 rounded'>";
                        echo "<p class='font-bold mb-2'>⏳ Sedang menjalankan...</p>";

                        try {
                            $mailer = new MailerService();
                            $sent_count = 0;
                            $failed_count = 0;

                            foreach ($deadlines as $d) {
                                $judul = $d['title'];
                                $tgl = $d['due_date'];
                                $user_id = $d['user_id'];
                                $email = $d['email'];

                                if ($d['due_date'] == $tomorrow) {
                                    $subject = "📌 Reminder H-1: $judul";
                                    $message = "Besok adalah batas waktu tugas: $judul\nDeadline: $tgl";
                                    $notifTitle = "Reminder H-1: $judul";
                                    $notifMsg = "Deadline \"$judul\" jatuh BESOK ($tgl)";
                                } else {
                                    $subject = "⏰ Reminder Hari-H: $judul";
                                    $message = "Hari ini adalah deadline tugas: $judul\nDeadline: $tgl";
                                    $notifTitle = "Reminder Hari-H: $judul";
                                    $notifMsg = "Deadline \"$judul\" jatuh HARI INI!";
                                }

                                $emailSent = $mailer->sendMail($email, $subject, $message);

                                // Save to DB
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
                                        $emailSent ? 'sent' : 'failed'
                                    ]);
                                    
                                    if ($result) {
                                        echo "<p class='text-blue-600'>✅ DB saved for: " . htmlspecialchars($email) . "</p>";
                                    } else {
                                        echo "<p class='text-red-600'>❌ DB save failed: " . implode(", ", $notif->errorInfo()) . "</p>";
                                    }
                                } catch (\Exception $e) {
                                    echo "<p class='text-red-600'>❌ DB ERROR: " . htmlspecialchars($e->getMessage()) . "</p>";
                                }

                                if ($emailSent) {
                                    $sent_count++;
                                    echo "<p class='text-green-600'>✅ Email sent to: " . htmlspecialchars($email) . "</p>";
                                } else {
                                    $failed_count++;
                                    echo "<p class='text-red-600'>❌ Email failed for: " . htmlspecialchars($email) . "</p>";
                                }
                            }

                            echo "<hr class='my-4'>";
                            echo "<p class='text-green-600 font-bold'>✅ Sent: " . $sent_count . " emails</p>";
                            if ($failed_count > 0) {
                                echo "<p class='text-red-600 font-bold'>❌ Failed: " . $failed_count . " emails</p>";
                            }

                        } catch (\Exception $e) {
                            echo "<p class='text-red-600 font-bold'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</p>";
                        }

                        echo "</div>";
                    }
                    ?>
                </div>
            </div>

            <!-- 4. Check Recent Notifications -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">4️⃣ Recent Notifications (Last 10)</h2>
                <div class="bg-gray-50 p-4 rounded border border-gray-300">
                    <?php
                    $notifs = $pdo->query("
                        SELECT n.*, u.fullname 
                        FROM notifications n
                        LEFT JOIN users u ON n.user_id = u.id
                        ORDER BY n.created_at DESC 
                        LIMIT 10
                    ")->fetchAll();

                    if (empty($notifs)) {
                        echo "<p class='text-orange-600'>⚠️ Tidak ada notifikasi</p>";
                    } else {
                        echo "<table class='w-full border-collapse text-sm'>";
                        echo "<tr class='bg-gray-200'><th class='border p-2 text-left'>User</th><th class='border p-2 text-left'>Title</th><th class='border p-2 text-left'>Status</th><th class='border p-2 text-left'>Type</th><th class='border p-2 text-left'>Time</th></tr>";
                        foreach ($notifs as $n) {
                            $statusColor = $n['status'] === 'sent' ? 'bg-green-100' : 'bg-red-100';
                            echo "<tr class='$statusColor'>";
                            echo "<td class='border p-2'>" . htmlspecialchars($n['fullname'] ?? 'N/A') . "</td>";
                            echo "<td class='border p-2'>" . htmlspecialchars($n['title']) . "</td>";
                            echo "<td class='border p-2'><strong>" . $n['status'] . "</strong></td>";
                            echo "<td class='border p-2'>" . $n['notification_type'] . "</td>";
                            echo "<td class='border p-2 text-xs'>" . substr($n['created_at'], 11) . "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                    }
                    ?>
                </div>
            </div>

            <!-- Back Button -->
            <div class="mt-8">
                <a href="dashboard.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    ← Kembali
                </a>
            </div>
        </div>
    </div>
</body>
</html>
