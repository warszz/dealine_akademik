<?php
session_start();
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

$userModel = new User($pdo);

$id = $_GET['id'] ?? null;
$data = $id ? $userModel->find($id) : null;

// PROSES SIMPAN
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $fullname = $_POST['fullname'];
    $email    = $_POST['email'];
    $role     = $_POST['role'];

    if($id){
        // EDIT USER
        $userModel->update($id, $fullname, $email, $role);
    } else {
        // TAMBAH USER
        $password = $_POST['password'];
        $userModel->create($fullname, $email, $password, $role);
    }

    header('Location: users.php');
    exit;
}

require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';

renderSidebar('users', $_SESSION['admin_email'] ?? 'admin@demo.com');
renderNavbar($id ? 'Edit User' : 'Tambah User');
?>

<div class="max-w-3xl mx-auto">

    <div class="bg-white p-6 rounded shadow">

        <h2 class="text-2xl font-bold mb-4">
            <?= $id ? "Edit User" : "Tambah User" ?>
        </h2>

        <form method="POST">

            <label class="block mb-2 font-medium">Nama Lengkap</label>
            <input type="text" name="fullname" required
                   value="<?= htmlspecialchars($data['fullname'] ?? '') ?>"
                   class="w-full border p-2 rounded mb-3">

            <label class="block mb-2 font-medium">Email</label>
            <input type="email" name="email" required
                   value="<?= htmlspecialchars($data['email'] ?? '') ?>"
                   class="w-full border p-2 rounded mb-3">

            <?php if(!$id): ?>
            <label class="block mb-2 font-medium">Password</label>
            <input type="password" name="password" required
                   class="w-full border p-2 rounded mb-3">
            <?php endif; ?>

            <label class="block mb-2 font-medium">Role User</label>
            <select name="role" class="w-full border p-2 rounded mb-4">
                <option value="user"  <?= isset($data['role']) && $data['role']=='user' ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= isset($data['role']) && $data['role']=='admin' ? 'selected' : '' ?>>Admin</option>
            </select>

            <button class="bg-blue-600 text-white px-6 py-2 rounded shadow hover:bg-blue-700">
                <?= $id ? "Simpan Perubahan" : "Tambahkan User" ?>
            </button>

        </form>

    </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
