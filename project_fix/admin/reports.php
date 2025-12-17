<?php
session_start();

/**
 * ===============================
 * AUTH ADMIN (TIDAK DIUBAH)
 * ===============================
 */
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * PDO sudah di-load dari config/database.php
 * ===============================
 */

/**
 * ===============================
 * SUMMARY CARD (SINKRON USER)
 * ===============================
 */

// total user (HANYA USER, ADMIN DIKECUALIKAN)
$totalUser = $pdo->query("
    SELECT COUNT(*) 
    FROM users 
    WHERE role = 'user'
")->fetchColumn();

// user aktif sistem (login 7 hari terakhir)
$userAktif = $pdo->query("
    SELECT COUNT(*) 
    FROM users
    WHERE role = 'user'
    AND last_login_at >= NOW() - INTERVAL 7 DAY
")->fetchColumn();

$userNonAktif = $totalUser - $userAktif;

// total deadline
$totalDeadline = $pdo->query("
    SELECT COUNT(*) 
    FROM deadlines
")->fetchColumn();

// deadline selesai
$userAktif = $pdo->query("
    SELECT COUNT(DISTINCT user_id)
    FROM deadlines
    WHERE status = 'sedang'
")->fetchColumn();

$totalSelesai = $pdo->query("
    SELECT COUNT(*)
    FROM deadlines
    WHERE status = 'selesai'
")->fetchColumn();


// tingkat penyelesaian
$completionRate = $totalDeadline > 0
    ? round(($totalSelesai / $totalDeadline) * 100)
    : 0;

// rata-rata deadline per user
$avgPerUser = $totalUser > 0
    ? round($totalDeadline / $totalUser, 1)
    : 0;

/**
 * ===============================
 * DISTRIBUSI PRIORITAS (TIDAK DIUBAH)
 * ===============================
 */
$prioritas = [
    'tinggi' => 0,
    'sedang' => 0,
    'rendah' => 0
];

$stmt = $pdo->query("
    SELECT priority, COUNT(*) total
    FROM deadlines
    GROUP BY priority
");

foreach ($stmt as $row) {
    if (isset($prioritas[$row['priority']])) {
        $prioritas[$row['priority']] = $row['total'];
    }
}


/**
 * ===============================
 * AKTIVITAS USER (SINKRON)
 * ===============================
 */
$users = $pdo->query("
    SELECT 
        u.id,
        u.fullname,
        u.email,
        COUNT(d.id) AS total_deadline,
        SUM(CASE WHEN d.status = 'sedang' THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN d.status = 'selesai' THEN 1 ELSE 0 END) AS selesai
    FROM users u
    LEFT JOIN deadlines d ON d.user_id = u.id
    GROUP BY u.id
")->fetchAll();


/**
 * ===============================
 * LOAD LAYOUT (TIDAK DIUBAH)
 * ===============================
 */
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';

renderSidebar('reports', $_SESSION['user']['email'] ?? 'admin@demo.com');
renderNavbar('Laporan Penggunaan Sistem');
?>

<div class="max-w-7xl mx-auto space-y-8">

<!-- ===============================
     CARD SUMMARY
================================ -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4">

    <div class="p-6 rounded-xl text-white bg-gradient-to-br from-indigo-500 to-purple-600">
        <div class="text-sm opacity-80">Total User</div>
        <div class="text-3xl font-bold"><?= $totalUser ?></div>
        <div class="text-sm"><?= $userAktif ?> aktif, <?= $userNonAktif ?> nonaktif</div>
    </div>

    <div class="p-6 rounded-xl text-white bg-gradient-to-br from-pink-500 to-red-500">
        <div class="text-sm opacity-80">Total Deadline</div>
        <div class="text-3xl font-bold"><?= $totalDeadline ?></div>
        <div class="text-sm"><?= $totalDeadline - $totalSelesai ?> aktif, <?= $totalSelesai ?> selesai</div>
    </div>

    <div class="p-6 rounded-xl text-white bg-gradient-to-br from-red-400 to-pink-500">
        <div class="text-sm opacity-80">Tingkat Penyelesaian</div>
        <div class="text-3xl font-bold"><?= $completionRate ?>%</div>
        <div class="text-sm">dari semua deadline</div>
    </div>

    <div class="p-6 rounded-xl text-white bg-gradient-to-br from-green-400 to-yellow-500">
        <div class="text-sm opacity-80">Rata-rata per User</div>
        <div class="text-3xl font-bold"><?= $avgPerUser ?></div>
        <div class="text-sm">deadline per user</div>
    </div>

</div>

<!-- ===============================
     PRIORITAS DEADLINE
================================ -->
<div class="bg-white p-6 rounded-xl shadow">
    <h3 class="text-lg font-semibold mb-4">Distribusi Prioritas Deadline</h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
        <div class="p-6 bg-gray-50 rounded-xl">
            <div class="text-red-500 text-3xl font-bold"><?= $prioritas['tinggi'] ?></div>
            <div class="text-gray-600">Prioritas Tinggi</div>
        </div>
        <div class="p-6 bg-gray-50 rounded-xl">
            <div class="text-yellow-500 text-3xl font-bold"><?= $prioritas['sedang'] ?></div>
            <div class="text-gray-600">Prioritas Sedang</div>
        </div>
        <div class="p-6 bg-gray-50 rounded-xl">
            <div class="text-green-500 text-3xl font-bold"><?= $prioritas['rendah'] ?></div>
            <div class="text-gray-600">Prioritas Rendah</div>
        </div>
    </div>
</div>

<!-- ===============================
     AKTIVITAS USER
================================ -->
<div class="bg-white p-6 rounded-xl shadow">
    <h3 class="text-lg font-semibold mb-4">Aktivitas User</h3>

    <table class="w-full text-left">
        <thead class="bg-gray-50">
            <tr>
                <th class="p-3">Nama User</th>
                <th class="p-3">Status Sistem</th>
                <th class="p-3 text-center">Total Deadline</th>
                <th class="p-3 text-center">Aktif</th>
                <th class="p-3 text-center">Selesai</th>
                <th class="p-3 text-center">Tingkat Penyelesaian</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($users as $u):
            $rate = $u['total_deadline'] > 0
                ? round(($u['selesai'] / $u['total_deadline']) * 100)
                : 0;
        ?>
            <tr class="border-b">
                <td class="p-3">
                    <div class="font-semibold"><?= htmlspecialchars($u['fullname']) ?></div>
                    <div class="text-sm text-gray-500"><?= htmlspecialchars($u['email']) ?></div>
                </td>

                <td class="p-3">
    <span class="px-3 py-1 rounded-full text-sm
        <?= $u['aktif'] > 0 
            ? 'bg-green-100 text-green-700' 
            : 'bg-gray-200 text-gray-600' ?>">
        <?= $u['aktif'] > 0 ? 'Aktif' : 'Nonaktif' ?>
    </span>
</td>


                <td class="p-3 text-center"><?= $u['total_deadline'] ?></td>
                <td class="p-3 text-center"><?= $u['aktif'] ?></td>
                <td class="p-3 text-center"><?= $u['selesai'] ?></td>

                <td class="p-3 text-center">
                    <div class="w-24 h-2 bg-gray-200 rounded mx-auto overflow-hidden">
                        <div class="h-full bg-blue-500" style="width: <?= $rate ?>%"></div>
                    </div>
                    <div class="text-sm text-gray-600 mt-1"><?= $rate ?>%</div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <br>
    <div class="flex justify-end mb-4">
    <a href="export_csv.php"
       class="bg-blue-600 hover:bg-emerald-700 text-white px-4 py-2 rounded shadow">
        ⬇ Download Laporan (CSV)
    </a>
</div>

</div>

</div>




<?php require_once __DIR__ . '/layout/footer.php'; ?>
