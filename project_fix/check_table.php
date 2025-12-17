<?php
require_once __DIR__ . '/config/database.php';

$result = $pdo->query("DESCRIBE notifications");
$columns = $result->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
print_r($columns);
echo "</pre>";
?>
