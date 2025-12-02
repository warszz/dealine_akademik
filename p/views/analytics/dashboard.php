<h2>Dashboard Analytics</h2>

<div style="display:flex; gap:20px;">

    <div style="padding:20px; background:#eee; border-radius:8px;">
        <h3>Total Deadline</h3>
        <p><?= $total_deadline ?></p>
    </div>

    <div style="padding:20px; background:#eee; border-radius:8px;">
        <h3>Deadline Selesai</h3>
        <p><?= $total_selesai ?></p>
    </div>

    <div style="padding:20px; background:#eee; border-radius:8px;">
        <h3>Deadline Pending</h3>
        <p><?= $total_pending ?></p>
    </div>
</div>

<br><br>

<h3>Grafik Sederhana</h3>

<p>Grafik bisa ditambahkan dengan Chart.js, misalnya:</p>

<canvas id="grafikStatus" width="400" height="150"></canvas>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById("grafikStatus");

new Chart(ctx, {
    type: "bar",
    data: {
        labels: ["Selesai", "Pending"],
        datasets: [{
            label: "Jumlah Deadline",
            data: [<?= $total_selesai ?>, <?= $total_pending ?>]
        }]
    }
});
</script>
