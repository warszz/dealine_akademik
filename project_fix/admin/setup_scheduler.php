<?php
session_start();

// Auth admin only
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Auto Reminder - Deadline Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="max-w-4xl mx-auto p-8">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold mb-6">⏰ Setup Auto Reminder</h1>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                <p class="text-blue-700"><strong>Informasi:</strong> Auto Reminder membutuhkan scheduler untuk berjalan otomatis setiap hari.</p>
            </div>

            <!-- Windows Task Scheduler -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">🪟 Windows (Laragon)</h2>
                <div class="bg-gray-50 p-6 rounded border border-gray-300">
                    <h3 class="font-bold mb-3">Langkah Setup:</h3>
                    <ol class="space-y-3 list-decimal list-inside">
                        <li>Tekan <kbd class="bg-gray-200 px-2 py-1 rounded">Win + R</kbd></li>
                        <li>Ketik: <code class="bg-gray-200 px-2">taskschd.msc</code> → Enter</li>
                        <li>Klik kanan "Task Scheduler Library" → <strong>Create Basic Task</strong></li>
                        <li>Nama: <code class="bg-yellow-100 px-2">Deadline Auto Reminder</code></li>
                        <li>Deskripsi: <code class="bg-yellow-100 px-2">Auto send email reminder untuk deadline</code></li>
                        <li>Klik Next → Pilih <strong>Daily</strong></li>
                        <li>Set waktu: <code class="bg-yellow-100 px-2">07:00 AM</code> (atau jam yang diinginkan)</li>
                        <li>Klik Next → Pilih <strong>Start a program</strong></li>
                        <li>Program: 
                            <pre class="bg-gray-200 p-2 mt-2 rounded">C:\laragon\bin\php\php8.2-x64\php.exe</pre>
                            <small class="text-gray-600">*Sesuaikan versi PHP yang terinstall</small>
                        </li>
                        <li>Add arguments:
                            <pre class="bg-gray-200 p-2 mt-2 rounded">C:\laragon\www\fpp_deadline\project_fix\auto_reminder.php</pre>
                        </li>
                        <li>Start in: 
                            <pre class="bg-gray-200 p-2 mt-2 rounded">C:\laragon\www\fpp_deadline\project_fix</pre>
                        </li>
                        <li>Klik Next → Finish</li>
                        <li>Cek box: ✓ Open the Properties dialog for this task when I click Finish</li>
                        <li>Tab "Conditions": Uncheck "Start the task only if the computer is on AC power"</li>
                        <li>Klik OK</li>
                    </ol>
                </div>

                <div class="mt-4 bg-green-50 p-4 rounded border border-green-300">
                    <p class="text-green-700"><strong>✅ Selesai!</strong> Task akan jalan otomatis setiap hari jam 07:00 AM</p>
                </div>
            </div>

            <!-- Cek PHP Path -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">🔍 Cek PHP Path</h2>
                <div class="bg-gray-50 p-6 rounded border border-gray-300">
                    <p class="mb-3">Versi PHP yang tersedia di Laragon:</p>
                    <pre class="bg-gray-200 p-3 rounded">C:\laragon\bin\php\</pre>
                    <p class="text-sm text-gray-600 mt-3">Lihat folder di atas dan gunakan yang sesuai (php8.0, php8.1, php8.2, etc)</p>
                </div>
            </div>

            <!-- Linux/Mac Cron -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">🐧 Linux / Mac (Cron Job)</h2>
                <div class="bg-gray-50 p-6 rounded border border-gray-300">
                    <p class="mb-3">Buka terminal dan jalankan:</p>
                    <pre class="bg-gray-200 p-3 rounded">crontab -e</pre>
                    <p class="mb-3 mt-3">Tambahkan baris ini:</p>
                    <pre class="bg-gray-200 p-3 rounded">0 7 * * * /usr/bin/php /path/to/fpp_deadline/project_fix/auto_reminder.php</pre>
                    <p class="text-sm text-gray-600 mt-3">Ganti <code>/path/to/</code> dengan path yang sesuai</p>
                </div>
            </div>

            <!-- Test Manual -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold mb-4">🧪 Test Manual</h2>
                <p class="mb-4">Sebelum setup scheduler, test dulu:</p>
                <a href="test_reminder.php" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Test Auto Reminder
                </a>
            </div>

            <!-- Troubleshoot -->
            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4">
                <h3 class="font-bold mb-2">❓ Troubleshoot</h3>
                <ul class="space-y-2 text-sm">
                    <li>• Cek logs di: <code class="bg-yellow-100 px-1">project_fix/logs/auto_reminder_*.log</code></li>
                    <li>• Pastikan Laragon Apache/MySQL berjalan saat task execute</li>
                    <li>• Email configuration harus sudah di-setup di setup_email.php</li>
                    <li>• Gunakan timezone: Asia/Jakarta</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
