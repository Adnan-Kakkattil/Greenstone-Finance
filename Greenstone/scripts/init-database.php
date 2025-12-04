<?php
/**
 * Initialize Greenstone Finance Database
 * Run this script to create the database and tables
 */

require_once __DIR__ . '/../config/database.php';

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = 'Adnan@66202';
$dbName = 'greenstone_finance';

try {
    // Connect without database to create it
    $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbName' created or already exists\n";
    
    // Switch to the database
    $pdo->exec("USE `$dbName`");
    
    // Read and execute schema
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    
    // Remove comments and split by semicolon
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   !preg_match('/^SET/', $stmt) &&
                   !preg_match('/^DROP TABLE IF EXISTS/', $stmt);
        }
    );
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                // Ignore "table already exists" errors
                if (strpos($e->getMessage(), 'already exists') === false) {
                    echo "Warning: " . $e->getMessage() . "\n";
                }
            }
        }
    }
    
    echo "✓ Database schema initialized\n";
    echo "\nDatabase '$dbName' is ready!\n";
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage() . "\n");
}

