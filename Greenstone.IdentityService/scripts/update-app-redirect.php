<?php
/**
 * Update application redirect URIs
 */

require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get the GreenStone CTF application
    $stmt = $pdo->query("SELECT id, name, client_id, redirect_uris FROM applications WHERE name LIKE '%GreenStone%' OR name LIKE '%Greenstone%' LIMIT 1");
    $app = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$app) {
        echo "No Greenstone application found!\n";
        exit(1);
    }

    echo "Found application: {$app['name']}\n";
    echo "Client ID: {$app['client_id']}\n";
    echo "Current redirect URIs: {$app['redirect_uris']}\n";

    // Add the new redirect URI
    $redirectUris = json_decode($app['redirect_uris'], true) ?? [];
    $newUri = 'http://localhost:8080/callback.php';
    
    if (!in_array($newUri, $redirectUris)) {
        $redirectUris[] = $newUri;
        
        $stmt = $pdo->prepare("UPDATE applications SET redirect_uris = :uris WHERE id = :id");
        $stmt->execute([
            'uris' => json_encode($redirectUris),
            'id' => $app['id']
        ]);
        
        echo "Added redirect URI: $newUri\n";
    } else {
        echo "Redirect URI already exists: $newUri\n";
    }

    echo "\nUpdated redirect URIs: " . json_encode($redirectUris) . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

