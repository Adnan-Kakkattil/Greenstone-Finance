<?php
/**
 * Fix empty usernames to NULL
 */

require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Fix empty usernames to NULL
    $stmt = $pdo->prepare("UPDATE users SET username = NULL WHERE username = ''");
    $stmt->execute();
    echo "Fixed " . $stmt->rowCount() . " users with empty usernames\n";
    
    // Show current users
    $stmt = $pdo->query("SELECT id, email, username FROM users");
    echo "\nCurrent users:\n";
    while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$user['email']} (username: " . ($user['username'] ?? 'NULL') . ")\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

