<?php
/**
 * Reset application client secret
 */

require_once __DIR__ . '/../config/config.php';

// The raw secret we want to use
$rawSecret = 'greenstone-app-secret-2024';

// Hash it
$hashedSecret = password_hash($rawSecret, PASSWORD_BCRYPT, ['cost' => 10]);

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Update the application
    $stmt = $pdo->prepare("UPDATE applications SET client_secret = :secret WHERE name LIKE '%GreenStone%'");
    $stmt->execute(['secret' => $hashedSecret]);
    
    echo "Updated application client secret!\n";
    echo "Raw secret (use this in Greenstone config): $rawSecret\n";
    echo "Hashed secret (stored in database): $hashedSecret\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

