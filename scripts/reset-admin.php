<?php
/**
 * Reset Admin Password Script
 * 
 * Usage: php scripts/reset-admin.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Greenstone\Core\Database;

echo "===========================================\n";
echo "  Greenstone Identity - Admin Reset Tool  \n";
echo "===========================================\n\n";

try {
    $db = Database::getInstance();
    echo "✓ Database connected successfully\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    echo "\nPlease check your database configuration in config/config.php\n";
    exit(1);
}

// Check if admin exists
$stmt = $db->prepare("SELECT id, email FROM users WHERE email = :email");
$stmt->execute(['email' => 'admin@greenstone.local']);
$admin = $stmt->fetch();

$password = 'admin123';
$passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

if ($admin) {
    // Update existing admin
    $stmt = $db->prepare("
        UPDATE users 
        SET password_hash = :password_hash, 
            is_active = 1, 
            is_superuser = 1,
            failed_login_attempts = 0,
            locked_until = NULL
        WHERE email = :email
    ");
    $stmt->execute([
        'password_hash' => $passwordHash,
        'email' => 'admin@greenstone.local'
    ]);
    echo "✓ Admin password reset successfully\n";
} else {
    // Create new admin
    $id = Database::generateUUID();
    $stmt = $db->prepare("
        INSERT INTO users (id, email, username, password_hash, first_name, last_name, is_superuser, is_active, is_verified, email_verified_at)
        VALUES (:id, :email, :username, :password_hash, :first_name, :last_name, 1, 1, 1, NOW())
    ");
    $stmt->execute([
        'id' => $id,
        'email' => 'admin@greenstone.local',
        'username' => 'admin',
        'password_hash' => $passwordHash,
        'first_name' => 'System',
        'last_name' => 'Administrator'
    ]);
    echo "✓ Admin user created successfully\n";
}

echo "\n-------------------------------------------\n";
echo "Login Credentials:\n";
echo "  Email:    admin@greenstone.local\n";
echo "  Password: admin123\n";
echo "-------------------------------------------\n";
echo "\n⚠ Please change the password after login!\n\n";

