<?php
function renderSidebar($active='dashboard', $email='admin@demo.com'){
?>

<!-- OVERLAY -->
<div id="sidebarOverlay"
     class="fixed inset-0 bg-black bg-opacity-40 z-40 hidden"
     onclick="toggleSidebar()">
</div>

<!-- SIDEBAR -->
<div id="sidebar"
     class="fixed inset-y-0 left-0 w-64 bg-white shadow z-50 transform -translate-x-full transition-transform duration-300">

  <div class="p-6">
    <div class="flex items-center justify-between mb-6">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 bg-blue-200 rounded flex items-center justify-center">🔰</div>
        <div>
          <div class="text-sm text-gray-700 font-semibold">Administrator</div>
          <div class="text-xs text-gray-500"><?= htmlspecialchars($email) ?></div>
        </div>
      </div>
      <button onclick="toggleSidebar()" class="text-gray-500 text-xl">✕</button>
    </div>

    <nav class="space-y-2">
      <a href="dashboard.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='dashboard' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>🏠</span><span>Dashboard</span>
      </a>

      <a href="broadcast.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='broadcast' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>📣</span><span>Broadcast Notifikasi</span>
      </a>

      <a href="reports.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='reports' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>📊</span><span>Laporan Penggunaan</span>
      </a>

      <a href="monitoring.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='monitoring' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>🔔</span><span>Monitoring Notifikasi</span>
      </a>

      <a href="test_reminder.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='test_reminder' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>⏰</span><span>Test Auto Reminder</span>
      </a>

      <a href="setup_scheduler.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='setup_scheduler' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>⚙️</span><span>Setup Scheduler</span>
      </a>

      <a href="debug_reminder.php"
         class="flex items-center gap-3 p-3 rounded-lg
         <?= $active==='debug_reminder' ? 'bg-blue-500 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
        <span>🔍</span><span>Debug Reminder</span>
      </a>
    </nav>

    <div class="mt-6 border-t pt-4">
      <a href="logout.php" class="text-red-500 hover:underline">Keluar</a>
    </div>
  </div>
</div>

<!-- WRAPPER CONTENT -->
<div id="mainContent" class="p-6">


<?php  }?>
