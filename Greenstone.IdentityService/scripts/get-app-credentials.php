<?php
require __DIR__ . '/../config/config.php';
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
$stmt = $pdo->query("SELECT client_id, client_secret FROM applications WHERE name LIKE '%GreenStone%'");
$app = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Client ID: " . $app['client_id'] . "\n";
echo "Client Secret: " . $app['client_secret'] . "\n";

