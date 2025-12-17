<?php
session_start();
require_once __DIR__ . '/config/database.php';



if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION["user"];
$user_id = $user['id'];
$active = "profil";

$success = $error = "";

/* =====================
   UPDATE PROFIL
   ===================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $jenjang  = trim($_POST['jenjang_pendidikan']);
    $password = $_POST['password'];

    if ($fullname === "" || $email === "" || $jenjang === "") {
        $error = "Nama, email, dan jenjang wajib diisi.";
    } else {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("
                UPDATE users 
                SET fullname=?, email=?, jenjang_pendidikan=?, password=?
                WHERE id=?
            ");
            $stmt->bind_param("ssssi", $fullname, $email, $jenjang, $hash, $user_id);
        } else {
            $stmt = $conn->prepare("
                UPDATE users 
                SET fullname=?, email=?, jenjang_pendidikan=?
                WHERE id=?
            ");
            $stmt->bind_param("sssi", $fullname, $email, $jenjang, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION["user"]["fullname"] = $fullname;
            $_SESSION["user"]["email"] = $email;
            $_SESSION["user"]["jenjang_pendidikan"] = $jenjang;
            $success = "Profil berhasil diperbarui.";
        } else {
            $error = "Gagal menyimpan perubahan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Pengguna</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- CSS SIDEBAR (WAJIB) -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="bg-gray-100 min-h-screen">

<!-- SIDEBAR & NAVBAR HARUS DI SINI -->
<?php include 'components/sidebar.php'; ?>
<?php include 'components/navbar.php'; ?>

<!-- KONTEN UTAMA -->
<main class="max-w-3xl mx-auto mt-10 mb-10 px-4">

    <!-- HEADER -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold">Profil Pengguna</h1>
        <p class="text-gray-600">Kelola data akun dan Google Calendar</p>
    </div>

    <!-- CARD PROFIL -->
    <div class="bg-white p-6 rounded-xl shadow border mb-8">

        <h2 class="text-xl font-semibold mb-6">Data Profil</h2>

        <?php if ($success): ?>
            <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <!-- Nama -->
            <div class="mb-4">
                <label class="block mb-1 font-medium">Nama Lengkap</label>
                <input type="text" name="fullname"
                       value="<?= htmlspecialchars($user['fullname']) ?>"
                       class="w-full border p-3 rounded-lg" required>
            </div>

            <!-- Email -->
            <div class="mb-4">
                <label class="block mb-1 font-medium">Email</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($user['email']) ?>"
                       class="w-full border p-3 rounded-lg" required>
            </div>

            <!-- Jenjang -->
            <div class="mb-4">
                <label class="block mb-1 font-medium">Jenjang Pendidikan</label>
                <select name="jenjang_pendidikan"
                        class="w-full border p-3 rounded-lg" required>
                    <?php
                    $list = ['SD','SMP','SMA','SMK','Perguruan Tinggi'];
                    foreach ($list as $j):
                    ?>
                        <option value="<?= $j ?>"
                            <?= ($user['jenjang_pendidikan'] ?? '') === $j ? 'selected' : '' ?>>
                            <?= $j ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Password -->
            <div class="mb-6">
                <label class="block mb-1 font-medium">
                    Password Baru <span class="text-sm text-gray-500">(opsional)</span>
                </label>
                <input type="password" name="password"
                       class="w-full border p-3 rounded-lg">
            </div>

            <button type="submit"
                    class="bg-gray-800 text-white px-6 py-3 rounded-lg hover:bg-gray-900">
                Simpan Perubahan
            </button>
        </form>
    </div>

    <!-- GOOGLE CALENDAR -->
    <div class="bg-white p-6 rounded-xl shadow border">

        <div class="flex justify-between items-center mb-4">
            <div>
                <h2 class="text-xl font-semibold">Google Calendar</h2>
                <p class="text-sm text-gray-600">
                    Sinkronisasi deadline akademik
                </p>
            </div>

            <?php if (isset($_SESSION['google_token'])): ?>
                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">
                    ✓ Terhubung
                </span>
            <?php else: ?>
                <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm">
                    ✗ Belum Terhubung
                </span>
            <?php endif; ?>
        </div>

        <?php if (!isset($_SESSION['google_token'])): ?>
            <a href="google_connect.php"
               class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
                Hubungkan Google Calendar
            </a>
        <?php else: ?>
            <a href="google_disconnect.php"
               class="inline-block bg-red-500 text-white px-6 py-3 rounded-lg hover:bg-red-600">
                Putuskan Koneksi
            </a>
        <?php endif; ?>

    </div>

</main>

<script src="assets/js/main.js"></script>
</body>
</html>
