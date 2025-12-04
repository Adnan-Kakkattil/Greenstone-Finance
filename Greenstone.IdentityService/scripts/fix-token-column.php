<?php
/**
 * Fix token column size for JWT tokens
 */

require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Drop the unique index first
    try {
        $pdo->exec("ALTER TABLE access_tokens DROP INDEX token");
        echo "Dropped unique index on token column\n";
    } catch (Exception $e) {
        echo "No unique index to drop (or already dropped)\n";
    }

    // Modify the token column to TEXT
    $pdo->exec("ALTER TABLE access_tokens MODIFY COLUMN token TEXT NOT NULL");
    echo "Modified access_tokens.token column to TEXT\n";

    // Also fix refresh_tokens if needed
    try {
        $pdo->exec("ALTER TABLE refresh_tokens DROP INDEX token");
        echo "Dropped unique index on refresh_tokens.token column\n";
    } catch (Exception $e) {
        echo "No unique index to drop on refresh_tokens (or already dropped)\n";
    }

    $pdo->exec("ALTER TABLE refresh_tokens MODIFY COLUMN token TEXT NOT NULL");
    echo "Modified refresh_tokens.token column to TEXT\n";

    echo "\nDone! Token columns are now TEXT type.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

