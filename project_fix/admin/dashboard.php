<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

/**
 * ===============================
 * AUTH ADMIN
 * ===============================
 */
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

/**
 * ===============================
 * LOAD DATABASE (WAJIB)
 * ===============================
 */
require_once __DIR__ . '/../config/database.php';

/**
 * ===============================
 * LOAD AUTOLOAD (CLASS)
 * ===============================
 */
require_once __DIR__ . '/../vendor/autoload.php';


use App\Services\AnalyticsService;

/**
 * ===============================
 * SERVICE (PDO SUDAH ADA)
 * ===============================
 */
$analytics   = new AnalyticsService($pdo);
$stats       = $analytics->overallStats();
$timeseries  = $analytics->timeSeriesDeadlines(30);
$categories  = $analytics->categoryCounts();


/**
 * ===============================
 * LOAD LAYOUT (TIDAK DIUBAH)
 * ===============================
 */
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
require_once __DIR__ . '/layout/navbar.php';
$activePage = 'dashboard';



renderSidebar('dashboard', $_SESSION['user']['email'] ?? 'admin@demo.com');
renderNavbar('Dashboard');
?>

<div class="max-w-7xl mx-auto">
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">

    <div class="bg-white p-4 rounded shadow">
      <div class="text-sm text-gray-500">Total Deadlines</div>
      <div class="text-2xl font-bold">
        <?= htmlspecialchars($stats['total_deadlines'] ?? 0) ?>
      </div>
    </div>

    <div class="bg-white p-4 rounded shadow">
      <div class="text-sm text-gray-500">Total Selesai</div>
      <div class="text-2xl font-bold">
        <?= htmlspecialchars($stats['total_done'] ?? 0) ?>
      </div>
    </div>

    <div class="bg-white p-4 rounded shadow">
      <div class="text-sm text-gray-500">Kategori</div>
      <div class="text-2xl font-bold">
        <?= count($categories) ?>
      </div>
    </div>

  </div>

  <!-- GRAFIK TIME SERIES -->
  <div class="bg-white p-4 rounded shadow mb-6">
    <h3 class="font-semibold mb-4">Grafik Deadlines (30 hari)</h3>
    <canvas id="tsChart" width="800" height="250"></canvas>
  </div>

  <!-- GRAFIK KATEGORI -->
  <div class="bg-white p-4 rounded shadow">
    <h3 class="font-semibold mb-4">Grafik Kategori</h3>
    <canvas id="catChart" width="400" height="200"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const tsData = <?= json_encode($timeseries) ?>;
const catData = <?= json_encode($categories) ?>;

// Time series
const labels = tsData.map(r => r.dt);
const data = tsData.map(r => parseInt(r.cnt));

new Chart(document.getElementById('tsChart'), {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Deadlines',
            data: data,
            borderColor: '#3b82f6',
            fill: false
        }]
    }
});

// Kategori
const labels2 = catData.map(r => r.category);
const data2 = catData.map(r => parseInt(r.cnt));

new Chart(document.getElementById('catChart'), {
    type: 'bar',
    data: {
        labels: labels2,
        datasets: [{
            label: 'Kategori',
            data: data2
        }]
    }
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
