<?php
/**
 * Fix Schema Script - Allows NULL application_id in access_tokens
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Greenstone\Core\Database;

echo "Fixing database schema...\n";

try {
    $db = Database::getInstance();
    
    // Modify the column to allow NULL
    $db->exec("ALTER TABLE access_tokens MODIFY application_id CHAR(36) NULL");
    echo "✓ Modified access_tokens.application_id to allow NULL\n";
    
    // Try to drop and recreate the foreign key
    try {
        $db->exec("ALTER TABLE access_tokens DROP FOREIGN KEY access_tokens_ibfk_2");
        echo "✓ Dropped old foreign key\n";
    } catch (Exception $e) {
        echo "- Foreign key not found or already removed\n";
    }
    
    try {
        $db->exec("ALTER TABLE access_tokens ADD CONSTRAINT fk_access_tokens_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL");
        echo "✓ Added new foreign key with ON DELETE SET NULL\n";
    } catch (Exception $e) {
        echo "- Could not add foreign key: " . $e->getMessage() . "\n";
    }
    
    echo "\n✓ Schema fix complete!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

