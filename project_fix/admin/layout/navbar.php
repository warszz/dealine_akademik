<?php
function renderNavbar($title='Admin Dashboard'){
    global $activePage;
?>
<header class="bg-white shadow mb-6"> <!-- ⬅️ INI PENTING -->
  <div class="max-w-8xl mx-auto px-6 py-4 flex items-center justify-between">

    <div class="flex items-center gap-4">
        <!-- HAMBURGER -->
        <button onclick="toggleSidebar()" class="text-2xl text-gray-700">
            ☰
        </button>

        <h1 class="text-lg font-semibold text-gray-800">
            <?= htmlspecialchars($title) ?>
        </h1>

        <?php if (($activePage ?? '') === 'dashboard'): ?>
            <a href="users.php"
               class="text-sm font-medium text-blue-600 hover:text-blue-800">
                Kelola User
            </a>
        <?php endif; ?>
    </div>

    <div class="text-sm text-gray-600">
        <?= htmlspecialchars($_SESSION['user']['email'] ?? 'admin') ?>
    </div>

  </div>
</header>
<?php } ?>

