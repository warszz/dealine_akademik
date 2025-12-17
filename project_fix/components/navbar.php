<nav class="bg-white shadow px-4 py-3">
  <div class="max-w-7xl mx-auto flex justify-between items-center">
    <div class="flex items-center gap-3">
      <button id="openSidebar" class="text-3xl">☰</button>
      <h1 class="text-2xl font-bold">Deadline Manager</h1>
    </div>

    <div class="flex items-center gap-4">
      <span class="hidden sm:inline">
        Halo, <strong><?= htmlspecialchars($user['fullname'] ?? '') ?></strong>
      </span>
      <a href="logout.php" class="bg-red-500 text-white px-3 py-2 rounded">
        Logout
      </a>
    </div>
  </div>
</nav>
