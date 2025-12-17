<?php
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
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * ===============================
 * AMBIL DATA LAPORAN
 * ===============================
 */
$sql = "
SELECT 
    u.fullname,
    u.email,
    COUNT(d.id) AS total_deadline,
    SUM(CASE WHEN d.status = 'sedang' THEN 1 ELSE 0 END) AS aktif,
    SUM(CASE WHEN d.status = 'selesai' THEN 1 ELSE 0 END) AS selesai
FROM users u
LEFT JOIN deadlines d ON d.user_id = u.id
GROUP BY u.id
ORDER BY u.fullname ASC
";

$rows = $pdo->query($sql)->fetchAll();

/**
 * ===============================
 * HEADER CSV
 * ===============================
 */
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=laporan_penggunaan_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');

/**
 * ===============================
 * HEADER KOLOM
 * ===============================
 */
fputcsv($output, [
    'Nama User',
    'Email',
    'Total Deadline',
    'Aktif',
    'Selesai',
    'Tingkat Penyelesaian (%)'
]);

/**
 * ===============================
 * DATA BARIS
 * ===============================
 */
foreach ($rows as $r) {

    $rate = $r['total_deadline'] > 0
        ? round(($r['selesai'] / $r['total_deadline']) * 100)
        : 0;

    fputcsv($output, [
        $r['fullname'],
        $r['email'],
        $r['total_deadline'],
        $r['aktif'],
        $r['selesai'],
        $rate
    ]);
}

fclose($output);
exit;
