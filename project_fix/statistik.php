<?php
session_start();
require_once __DIR__ . '/config/database.php';



if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION["user"];
$user_id = (int)$user["id"];
$active = "statistik";

/* =====================
   STATISTIK DASAR
===================== */

$stmt = $conn->prepare("SELECT COUNT(*) total FROM deadlines WHERE user_id=?");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) aktif FROM deadlines WHERE user_id=? AND status='sedang'");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$aktif = $stmt->get_result()->fetch_assoc()['aktif'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) selesai FROM deadlines WHERE user_id=? AND status='selesai'");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$selesai = $stmt->get_result()->fetch_assoc()['selesai'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) terlambat 
    FROM deadlines 
    WHERE user_id=? AND status='sedang' AND due_date < CURDATE()
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$terlambat = $stmt->get_result()->fetch_assoc()['terlambat'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) minggu 
    FROM deadlines 
    WHERE user_id=? AND status='sedang'
    AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$minggu = $stmt->get_result()->fetch_assoc()['minggu'] ?? 0;
$stmt->close();

/* PRIORITAS */
$prioritas = ['tinggi'=>0,'sedang'=>0,'rendah'=>0];
$stmt = $conn->prepare("
    SELECT priority,COUNT(*) jml 
    FROM deadlines WHERE user_id=? GROUP BY priority
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$r = $stmt->get_result();
while($row=$r->fetch_assoc()){
    $prioritas[$row['priority']] = $row['jml'];
}
$stmt->close();

$persen = $total > 0 ? round(($selesai / $total) * 100) : 0;

/* =====================
   DATA GRAFIK 7 HARI
===================== */
$labels=[];
$data_selesai=[];
$data_aktif=[];
$data_terlambat=[];

$stmt = $conn->prepare("
    SELECT DATE(due_date) tgl,
    SUM(status='selesai') selesai,
    SUM(status='sedang' AND due_date>=CURDATE()) aktif,
    SUM(status='sedang' AND due_date<CURDATE()) terlambat
    FROM deadlines
    WHERE user_id=?
    AND due_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY)
    GROUP BY DATE(due_date)
    ORDER BY DATE(due_date) ASC
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$r=$stmt->get_result();
while($row=$r->fetch_assoc()){
    $labels[]=date('d M',strtotime($row['tgl']));
    $data_selesai[]=(int)$row['selesai'];
    $data_aktif[]=(int)$row['aktif'];
    $data_terlambat[]=(int)$row['terlambat'];
}
$stmt->close();

/* =====================
   DATA GANTT
===================== */
$gantt=[];
$stmt=$conn->prepare("
    SELECT title, created_at, due_date, status
    FROM deadlines
    WHERE user_id=?
    ORDER BY created_at ASC
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$r=$stmt->get_result();
while($row=$r->fetch_assoc()){
    $gantt[]=$row;
}
$stmt->close();

$prio_total=array_sum($prioritas);
$prio_persen=[
    'tinggi'=>$prio_total?round($prioritas['tinggi']/$prio_total*100):0,
    'sedang'=>$prio_total?round($prioritas['sedang']/$prio_total*100):0,
    'rendah'=>$prio_total?round($prioritas['rendah']/$prio_total*100):0,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Statistik</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="bg-gray-100 min-h-screen">

<?php include "components/sidebar.php"; ?>
<?php include "components/navbar.php"; ?>

<div class="max-w-6xl mx-auto mt-8 space-y-6">

<!-- INFO BOX -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<div class="bg-red-500 text-white p-5 rounded-xl"><h3>Terlambat</h3><p class="text-3xl font-bold"><?= $terlambat ?></p></div>
<div class="bg-blue-500 text-white p-5 rounded-xl"><h3>Aktif</h3><p class="text-3xl font-bold"><?= $aktif ?></p></div>
<div class="bg-green-500 text-white p-5 rounded-xl"><h3>Selesai</h3><p class="text-3xl font-bold"><?= $selesai ?></p></div>
<div class="bg-orange-500 text-white p-5 rounded-xl"><h3>Minggu Ini</h3><p class="text-3xl font-bold"><?= $minggu ?></p></div>
</div>

<!-- PROGRESS + PRIORITAS -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

<div class="bg-white p-6 rounded-xl shadow flex flex-col items-center">
<h3 class="font-bold mb-6">Progress Penyelesaian</h3>
<div class="relative w-72 h-72 rounded-full flex items-center justify-center"
     style="background: conic-gradient(#22c55e <?= $persen ?>%, #e5e7eb 0);">
    <div class="w-52 h-52 bg-white rounded-full flex flex-col items-center justify-center">
        <p class="text-4xl font-bold"><?= $persen ?>%</p>
        <p class="text-gray-600">Selesai</p>
    </div>
</div>
</div>

<div class="bg-white p-6 rounded-xl shadow flex flex-col items-center">
<h3 class="font-bold mb-4">Distribusi Prioritas (%)</h3>
<div class="w-72 h-72">
<canvas id="priorityChart"></canvas>
</div>
</div>
</div>

<!-- STACKED BAR -->
<div class="bg-white p-6 rounded-xl shadow">
<h3 class="font-bold mb-4">Statistik Deadline (7 Hari)</h3>
<canvas id="trendChart" height="120"></canvas>
</div>

<!-- GANTT -->
<div class="bg-white p-6 rounded-xl shadow">
<h3 class="font-bold mb-4">Timeline Deadline (Gantt)</h3>

<!-- KETERANGAN WARNA -->
<div class="flex gap-4 text-sm mb-4">
  <div class="flex items-center gap-2">
    <span class="w-3 h-3 bg-blue-500 rounded-full"></span> Aktif
  </div>
  <div class="flex items-center gap-2">
    <span class="w-3 h-3 bg-green-500 rounded-full"></span> Selesai
  </div>
  <div class="flex items-center gap-2">
    <span class="w-3 h-3 bg-red-500 rounded-full"></span> Terlambat
  </div>
</div>

<div class="space-y-4">
<?php foreach($gantt as $g):

    // waktu
    $start = strtotime($g['created_at']);   // atau start_date jika ada
    $end   = strtotime($g['due_date']);
    $now   = time();

    // hindari pembagian 0
    $duration = max(1, $end - $start);

    // progress waktu (biru berjalan)
    $progress = (($now - $start) / $duration) * 100;
    $progress = max(0, min(100, $progress));

    // default
    $color = 'bg-blue-500';

    // status logic
    if ($g['status'] === 'selesai') {
        $progress = 100;
        $color = 'bg-green-500';
    } elseif ($now > $end) {
        $progress = 100;
        $color = 'bg-red-500';
    }
?>
<div>
  <div class="flex justify-between text-sm mb-1">
    <span class="font-semibold"><?= htmlspecialchars($g['title']) ?></span>
    <span class="text-gray-500">
      <?= date('d M Y', $start) ?> → <?= date('d M Y', $end) ?>
    </span>
  </div>

  <div class="w-full bg-gray-200 h-3 rounded overflow-hidden">
    <div class="<?= $color ?> h-3 rounded transition-all duration-500"
         style="width:<?= round($progress) ?>%"></div>
  </div>

  <!-- info kecil -->
  <div class="text-xs text-gray-500 mt-1">
    <?= round($progress) ?>% waktu terpakai
  </div>
</div>
<?php endforeach; ?>
</div>
</div>

<script>
new Chart(priorityChart,{
type:'doughnut',
data:{
labels:['Tinggi','Sedang','Rendah'],
datasets:[{
data:[<?= $prio_persen['tinggi'] ?>,<?= $prio_persen['sedang'] ?>,<?= $prio_persen['rendah'] ?>],
backgroundColor:['#ef4444','#facc15','#22c55e']
}]
},
options:{plugins:{legend:{display:false}}}
});

new Chart(trendChart,{
type:'bar',
data:{
labels:<?= json_encode($labels) ?>,
datasets:[
{label:'Selesai',data:<?= json_encode($data_selesai) ?>,backgroundColor:'#22c55e'},
{label:'Aktif',data:<?= json_encode($data_aktif) ?>,backgroundColor:'#3b82f6'},
{label:'Terlambat',data:<?= json_encode($data_terlambat) ?>,backgroundColor:'#ef4444'}
]
},
options:{
responsive:true,
scales:{x:{stacked:true},y:{stacked:true,beginAtZero:true,ticks:{precision:0}}},
plugins:{tooltip:{mode:'index',intersect:false}}
}
});

</script>

<script>
// Auto refresh tiap 1 menit (60.000 ms)
setInterval(function () {
    location.reload();
}, 60000);
</script>

<script src="assets/js/main.js"></script>
</body>
</html>
