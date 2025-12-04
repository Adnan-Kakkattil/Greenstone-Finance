<?php
require __DIR__ . '/../config/config.php';
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
$stmt = $pdo->query('SELECT u.email, u.first_name, u.last_name, t.name as tenant_name FROM users u LEFT JOIN tenants t ON t.id = u.tenant_id ORDER BY u.created_at DESC LIMIT 5');
echo "Recent users:\n";
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    echo "- " . $row['email'] . " | " . ($name ?: '(no name)') . " | Tenant: " . ($row['tenant_name'] ?? 'None') . "\n";
}

