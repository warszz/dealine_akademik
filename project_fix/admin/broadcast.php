<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

use App\Models\User;
use App\Services\NotificationService;
use App\Services\MailerService;

/**
 * ===============================
 * AUTH ADMIN
 * ===============================
 */
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

/**
 * ===============================
 * LOAD DATABASE & AUTOLOAD
 * ===============================
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
/**
 * ===============================
 * INIT SERVICE & MODEL
 * ===============================
 */
$u = new User($pdo);      // ⬅️ User juga HARUS pakai PDO


$mailer = new MailerService();
$ns = new NotificationService($pdo, $mailer);

/**
 * ===============================
 * DATA USER & INIT VARIABLES
 * ===============================
 */
$allUsers = $u->all();
$result   = null;
$error    = null;
$activePage = 'broadcast';

/**
 * ===============================
 * PROSES BROADCAST
 * ===============================
 */
if($_SERVER["REQUEST_METHOD"] === "POST"){

    $title   = trim($_POST["title"] ?? '');
    $message = trim($_POST["message"] ?? '');
    $target  = $_POST["target"] ?? "all";

    $recipients = [];
    

    if($target === "all"){
        foreach($allUsers as $r){
            $recipients[] = ["id"=>$r["id"], "email"=>$r["email"]];
        }
    }
    elseif($target === "active"){
        $recipients = $u->activeList();
    }
    elseif($target === "selected"){
        foreach($_POST["selected_users"] ?? [] as $id){
            $r = $u->find($id);
            if($r) $recipients[] = ["id"=>$r["id"], "email"=>$r["email"]];
        }
    }

    if(!$title || !$message){
        $error = "Judul dan pesan wajib diisi.";
    }
    elseif(count($recipients) === 0){
        $error = "Tidak ada user penerima.";
    }
    else{
        $result = $ns->sendBulk($recipients, $title, $message, "email");
    }
}

/**
 * ===============================
 * LOAD LAYOUT
 * ===============================
 */
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';

renderSidebar('broadcast', $_SESSION['user']['email'] ?? 'admin@demo.com');
renderNavbar('Broadcast Pesan');
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white p-6 rounded shadow">
        <?php if($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if($result): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                ✓ Pesan berhasil dikirim ke <?php echo $result['sent'] ?? 0; ?> penerima
                <?php if(($result['failed'] ?? 0) > 0): ?>
                    <br><small>(<?php echo $result['failed']; ?> gagal)</small>
                    <br><small><a href="../debug_email.php" style="color: blue; text-decoration: underline;">View Error Details</a></small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label for="title" class="block text-gray-700 font-semibold mb-2">
                    Judul <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" 
                    id="title" 
                    name="title" 
                    required
                >
            </div>

            <div>
                <label for="message" class="block text-gray-700 font-semibold mb-2">
                    Pesan <span class="text-red-500">*</span>
                </label>
                <textarea 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" 
                    id="message" 
                    name="message" 
                    rows="6"
                    required
                ></textarea>
            </div>

            <div>
                <label class="block text-gray-700 font-semibold mb-3">
                    Target Penerima <span class="text-red-500">*</span>
                </label>
                <div class="space-y-2">
                    <div class="flex items-center">
                        <input 
                            type="radio" 
                            id="target_all" 
                            name="target" 
                            value="all" 
                            checked 
                            onchange="toggleUserSelect()"
                            class="mr-3"
                        >
                        <label for="target_all" class="text-gray-700">Semua User</label>
                    </div>
                    <div class="flex items-center">
                        <input 
                            type="radio" 
                            id="target_active" 
                            name="target" 
                            value="active" 
                            onchange="toggleUserSelect()"
                            class="mr-3"
                        >
                        <label for="target_active" class="text-gray-700">User Aktif Saja</label>
                    </div>
                    <div class="flex items-center">
                        <input 
                            type="radio" 
                            id="target_selected" 
                            name="target" 
                            value="selected" 
                            onchange="toggleUserSelect()"
                            class="mr-3"
                        >
                        <label for="target_selected" class="text-gray-700">Pilih User Tertentu</label>
                    </div>
                </div>
            </div>

            <div id="user_select_div" class="hidden">
                <label for="selected_users" class="block text-gray-700 font-semibold mb-2">Pilih User</label>
                <select 
                    id="selected_users" 
                    name="selected_users[]" 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" 
                    multiple 
                    size="8"
                >
                    <?php foreach($allUsers as $user): ?>
                        <option value="<?php echo htmlspecialchars($user['id']); ?>">
                            <?php echo htmlspecialchars($user['fullname']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-gray-500 text-sm block mt-2">Tekan Ctrl untuk pilih lebih dari satu</small>
            </div>

            <div class="flex gap-3 pt-4">
                <button 
                    type="submit" 
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition duration-200"
                >
                    📧 Kirim Broadcast
                </button>
                <a 
                    href="dashboard.php" 
                    class="bg-gray-400 hover:bg-gray-500 text-white font-semibold py-2 px-6 rounded-lg inline-block transition duration-200"
                >
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleUserSelect() {
    const target = document.querySelector('input[name="target"]:checked').value;
    const userSelectDiv = document.getElementById('user_select_div');
    if (target === 'selected') {
        userSelectDiv.classList.remove('hidden');
    } else {
        userSelectDiv.classList.add('hidden');
    }
}
</script>

<?php
require_once __DIR__ . '/layout/footer.php';
?>

