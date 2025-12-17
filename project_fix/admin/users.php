<?php
session_start();

/**
 * ===============================
 * AUTH ADMIN (FIX TANPA HAPUS FITUR)
 * ===============================
 */
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\User;

// ambil data user
$userModel = new User($pdo);
$users = $userModel->allWithStats();

// Hitung statistik (TIDAK DIUBAH)
$totalUser = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$deadlineAktif = $pdo->query("SELECT COUNT(*) FROM deadlines WHERE status='sedang'")->fetchColumn();
$deadlineSelesai = $pdo->query("SELECT COUNT(*) FROM deadlines WHERE status='selesai'")->fetchColumn();
$userAktif = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM deadlines WHERE status='sedang'")->fetchColumn();
?>

<?php
// LOAD LAYOUT (TIDAK DIUBAH)
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';

renderSidebar('users', $_SESSION['user']['email'] ?? 'admin@demo.com');
renderNavbar('Kelola Data User');
?>

<div class="max-w-7xl mx-auto">
    

    <!-- STATISTIK -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

        <div class="bg-white p-4 rounded shadow">
            <div class="text-sm text-gray-500">Total User</div>
            <div class="text-2xl font-bold"><?= $totalUser ?></div>
        </div>

        <div class="bg-white p-4 rounded shadow">
            <div class="text-sm text-gray-500">Deadline Aktif</div>
            <div class="text-2xl font-bold text-blue-600"><?= $deadlineAktif ?></div>
        </div>

        <div class="bg-white p-4 rounded shadow">
            <div class="text-sm text-gray-500">Deadline Selesai</div>
            <div class="text-2xl font-bold text-green-600"><?= $deadlineSelesai ?></div>
        </div>

        <div class="bg-white p-4 rounded shadow">
            <div class="text-sm text-gray-500">User Aktif</div>
            <div class="text-2xl font-bold text-purple-600"><?= $userAktif ?></div>
        </div>

    </div>

    <!-- HEADER + TOMBOL -->
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-3xl font-semibold">Kelola Data User</h1>

        <a href="user_edit.php"
           class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700">
            + Tambah User
        </a>
    </div>

    <!-- TABEL USER -->
    <div class="bg-white rounded shadow overflow-hidden">

        <table class="w-full">
            <thead class="text-sm text-gray-600 bg-gray-50 border-b">
                <tr>
                    <th class="p-4 text-left">Nama</th>
                    <th class="p-4 text-left">Email</th>
                    <th class="p-4">Tanggal Daftar</th>
                    <th class="p-4">Deadline Aktif</th>
                    <th class="p-4">Selesai</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach($users as $u): ?>
                <tr class="border-t hover:bg-gray-50">
                    
                    <td class="p-4"><?= htmlspecialchars($u['fullname']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($u['email']) ?></td>
                    
                    <td class="p-4">
                        <?= date('d F Y', strtotime($u['created_at'])) ?>
                    </td>

                    <td class="p-4 text-center">
                        <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700">
                            <?= $u['aktif'] ?>
                        </span>
                    </td>

                    <td class="p-4 text-center">
                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-700">
                            <?= $u['selesai'] ?>
                        </span>
                    </td>

                    <td class="p-4 text-center">
                        <?php if($u['aktif'] > 0): ?>
                            <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 text-sm">
                                Aktif
                            </span>
                        <?php else: ?>
                            <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 text-sm">
                                Tidak Aktif
                            </span>
                        <?php endif; ?>
                    </td>

                    <td class="p-4 text-center space-x-2">

                        <a href="user_edit.php?id=<?= $u['id'] ?>"
                           class="bg-gray-700 text-white px-3 py-1 rounded hover:bg-gray-800">
                           Edit
                        </a>

                        <a href="user_delete.php?id=<?= $u['id'] ?>"
                           onclick="return confirm('Yakin ingin menghapus user ini?')"
                           class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                           Hapus
                        </a>

                    </td>

                </tr>
            <?php endforeach; ?>
            </tbody>

        </table>

    </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
