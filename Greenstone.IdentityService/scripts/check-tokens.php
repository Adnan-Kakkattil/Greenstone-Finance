<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Greenstone\Core\Database;

$db = Database::getInstance();

echo "=== Recent Access Tokens ===\n\n";

$stmt = $db->query("SELECT id, LEFT(token, 80) as token_start, token_hash, expires_at, revoked, created_at FROM access_tokens ORDER BY created_at DESC LIMIT 5");
$tokens = $stmt->fetchAll();

if (empty($tokens)) {
    echo "No tokens found in database.\n";
} else {
    foreach ($tokens as $i => $token) {
        echo "Token " . ($i + 1) . ":\n";
        echo "  ID: " . $token['id'] . "\n";
        echo "  Token start: " . $token['token_start'] . "...\n";
        echo "  Hash: " . $token['token_hash'] . "\n";
        echo "  Expires: " . $token['expires_at'] . "\n";
        echo "  Revoked: " . ($token['revoked'] ? 'Yes' : 'No') . "\n";
        echo "  Created: " . $token['created_at'] . "\n\n";
    }
}

// Test token validation
echo "=== Testing Token Validation ===\n\n";

// Get the latest token
$stmt = $db->query("SELECT token FROM access_tokens ORDER BY created_at DESC LIMIT 1");
$latestToken = $stmt->fetchColumn();

if ($latestToken) {
    echo "Testing latest token...\n";
    
    // Test JWT decode
    $payload = \Greenstone\Core\JWT::decode($latestToken);
    if ($payload) {
        echo "✓ JWT decode successful\n";
        echo "  User: " . ($payload['email'] ?? 'N/A') . "\n";
        echo "  Expires: " . date('Y-m-d H:i:s', $payload['exp'] ?? 0) . "\n";
    } else {
        echo "✗ JWT decode failed\n";
    }
    
    // Test hash lookup
    $tokenHash = \Greenstone\Core\JWT::hashToken($latestToken);
    echo "\nToken hash: " . $tokenHash . "\n";
    
    $stmt = $db->prepare("SELECT * FROM access_tokens WHERE token_hash = :hash");
    $stmt->execute(['hash' => $tokenHash]);
    $found = $stmt->fetch();
    
    if ($found) {
        echo "✓ Token found in database\n";
    } else {
        echo "✗ Token NOT found in database\n";
        
        // Debug: check if it's a hash mismatch
        $stmt = $db->query("SELECT token_hash FROM access_tokens ORDER BY created_at DESC LIMIT 1");
        $storedHash = $stmt->fetchColumn();
        echo "\nStored hash: " . $storedHash . "\n";
        echo "Computed hash: " . $tokenHash . "\n";
        echo "Match: " . ($storedHash === $tokenHash ? 'Yes' : 'No') . "\n";
    }
} else {
    echo "No tokens to test.\n";
}

