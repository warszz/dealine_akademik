<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Pengingat Deadline Akademik</title>
<link rel="stylesheet" href="https://unpkg.com/picnic">
<link rel="stylesheet" href="/css/style.css">
</head>
<body>
<nav class="bar">
  <a href="/">Beranda</a>
  <?php if(\Auth::check()): ?>
    <a href="/?action=deadlines">Deadlines</a>
    <a href="/?action=analytics">Analitik</a>
    <a href="/?action=add-deadline">+ Tambah Deadline</a>
    <a href="/?action=logout">Logout</a>
  <?php else: ?>
    <a href="/?action=login">Login</a>
    <a href="/?action=register">Register</a>
  <?php endif; ?>
</nav>
<main class="container">
<?php 
// $content_view sudah diset di index.php
if (isset($content_view) && file_exists($content_view)) {
    include $content_view;
} else {
    // Fallback ke home.php jika $content_view tidak ada
    include __DIR__.'/../views/home.php';
}
?>
</main>
<script src="/app.js"></script>
</body>
</html>
