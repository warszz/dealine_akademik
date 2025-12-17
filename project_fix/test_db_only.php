<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Check session
if (!isset($_SESSION["user"]) || !is_array($_SESSION["user"])) {
    die("❌ Login dulu!");
}

$user_id = $_SESSION["user"]["id"];
$user_fullname = $_SESSION["user"]["fullname"];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Auto Reminder DB Test</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #000; color: #0f0; }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 { color: #0f0; }
        .button { background: #0f0; color: #000; padding: 10px 20px; border: none; cursor: pointer; font-size: 14px; border-radius: 5px; }
        .button:hover { background: #00ff00; }
        .output { background: #111; border: 1px solid #0f0; padding: 15px; margin: 20px 0; border-radius: 5px; min-height: 300px; }
        .info { color: #888; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Auto Reminder - Database Only Test</h1>
        <p>User: <strong><?= htmlspecialchars($user_fullname) ?></strong></p>
        
        <form method="POST">
            <button type="submit" class="button">▶️ RUN AUTO REMINDER NOW</button>
        </form>

        <div class="output" id="output">
            <p class="info">Output akan ditampilkan di sini...</p>
        </div>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Run auto_reminder_db_only.php and capture output
        ob_start();
        include __DIR__ . '/auto_reminder_db_only.php';
        $output = ob_get_clean();
        
        echo "<script>
            document.getElementById('output').innerHTML = '<pre>" . htmlspecialchars($output) . "</pre>';
        </script>";
    }
    ?>
</body>
</html>
