<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\NotificationService;
use App\Services\AnalyticsService;
use App\Services\MailerService;

/**
 * ===============================
 * AUTH ADMIN (FIX TANPA HAPUS FITUR)
 * ===============================
 */
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$mailer = new MailerService();
$ns = new NotificationService($pdo, $mailer);
$filter = $_GET['filter'] ?? 'all';

/**
 * ===============================
 * FILTER LOG (TIDAK DIUBAH)
 * ===============================
 */
if ($filter === 'read') {
    $recent = $ns->recentByStatus('read');
} elseif ($filter === 'unread') {
    $recent = $ns->recentByStatus('unread');
} else {
    $recent = $ns->recentByStatus(null); // semua
}

/**
 * ===============================
 * STATISTIK (TIDAK DIUBAH)
 * ===============================
 */
$overview = $ns->overview();
$perUser  = $ns->perUserStats();

/**
 * ===============================
 * LOAD LAYOUT (TIDAK DIUBAH)
 * ===============================
 */
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';

renderSidebar('monitoring', $_SESSION['user']['email'] ?? 'admin@demo.com');
renderNavbar('Monitoring Notifikasi');
?>

<div class="max-w-7xl mx-auto">

    <!-- =========================== -->
    <!--  🔵 SUMMARY (CARD ATAS)     -->
    <!-- =========================== -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

        <div class="bg-purple-600 text-white p-5 rounded-xl shadow">
            <div class="text-sm opacity-80">Total Notifikasi</div>
            <div class="text-3xl font-bold"><?= $overview['total'] ?></div>
            <div class="text-sm opacity-80">Semua notifikasi terkirim</div>
        </div>

        <div class="bg-green-400 text-white p-5 rounded-xl shadow">
            <div class="text-sm opacity-80">Notifikasi Dibaca</div>
            <div class="text-3xl font-bold"><?= $overview['read'] ?></div>
            <div class="text-sm opacity-80"><?= $overview['percent_read'] ?>% tingkat pembacaan</div>
        </div>

        <div class="bg-red-300 text-white p-5 rounded-xl shadow">
            <div class="text-sm opacity-80">Belum Dibaca</div>
            <div class="text-3xl font-bold"><?= $overview['unread'] ?></div>
            <div class="text-sm opacity-80">Menunggu dibaca user</div>
        </div>

        <div class="bg-pink-400 text-white p-5 rounded-xl shadow">
            <div class="text-sm opacity-80">Broadcast Terkirim</div>
            <div class="text-3xl font-bold"><?= $overview['broadcast'] ?></div>
            <div class="text-sm opacity-80">Total broadcast</div>
        </div>

    </div>

    <!-- ====================================== -->
    <!--  🟣 STATISTIK NOTIFIKASI PER USER      -->
    <!-- ====================================== -->
    <div class="bg-white p-6 rounded shadow mb-6">
        <h3 class="text-lg font-semibold mb-4">Statistik Notifikasi per User</h3>

        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50">
                    <th class="p-3">Nama User</th>
                    <th class="p-3 text-center">Total Notifikasi</th>
                    <th class="p-3 text-center">Sudah Dibaca</th>
                    <th class="p-3 text-center">Belum Dibaca</th>
                    <th class="p-3 text-center">Tingkat Pembacaan</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($perUser as $u): 
                    $total = (int)$u['total'];
                    $read  = (int)$u['readed'];
                    $unread = (int)$u['unread'];
                    $percent = $total > 0 ? round(($read / $total) * 100) : 0;
                ?>
                <tr class="border-b">
                    <td class="p-3"><?= htmlspecialchars($u['fullname']) ?></td>
                    <td class="p-3 text-center"><span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800"><?= $total ?></span></td>
                    <td class="p-3 text-center"><span class="px-3 py-1 rounded-full bg-green-100 text-green-800"><?= $read ?></span></td>
                    <td class="p-3 text-center"><span class="px-3 py-1 rounded-full bg-red-100 text-red-800"><?= $unread ?></span></td>
                    <td class="p-3 text-center">
                        <div class="w-32 h-2 rounded-full bg-gray-200 mx-auto overflow-hidden">
                            <div class="h-full bg-blue-500" style="width: <?= $percent ?>%;"></div>
                        </div>
                        <div class="text-sm text-gray-600 mt-1"><?= $percent ?>%</div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- =============================== -->
    <!--  🟡 LOG NOTIFIKASI TERBARU     -->
    <!-- =============================== -->
    <div class="bg-white p-6 rounded shadow">
        <h3 class="text-lg font-semibold mb-4">Log Notifikasi Terbaru</h3>

        <div class="flex gap-3 mb-4">
            <a href="?filter=all" class="px-4 py-1 rounded <?= $filter=='all' ? 'bg-blue-600 text-white' : 'bg-white border' ?>">Semua</a>
            <a href="?filter=read" class="px-4 py-1 rounded <?= $filter=='read' ? 'bg-green-600 text-white' : 'bg-white border' ?>">Dibaca</a>
            <a href="?filter=sent" class="px-4 py-1 rounded <?= $filter=='sent' ? 'bg-red-600 text-white' : 'bg-white border' ?>">Belum Dibaca</a>
        </div>

        <?php foreach($recent as $r): ?>
            <div class="border-l-4 <?= $r['status']=='read' ? 'border-green-400' : 'border-red-400' ?> p-4 mb-3 bg-gray-50 rounded">
                <div class="font-semibold">
                    <?= htmlspecialchars($r['title']) ?>
                    <span class="ml-2 px-2 py-1 text-xs rounded <?= $r['status']=='read' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $r['status']=='read' ? 'Dibaca' : 'Belum Dibaca' ?>
                    </span>
                </div>
                <div class="text-gray-600 text-sm"><?= htmlspecialchars($r['message']) ?></div>
                <div class="text-xs text-gray-500 mt-2">
                    <?= htmlspecialchars($r['created_at']) ?> — <?= htmlspecialchars($r['fullname'] ?? 'User') ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
