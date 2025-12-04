<?php
/**
 * Greenstone Finance - API Router
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request path
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api', '', $path);
$path = trim($path, '/');
$segments = explode('/', $path);

// Get method
$method = $_SERVER['REQUEST_METHOD'];

// Route handling
try {
    if (empty($segments[0])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
        exit;
    }
    
    // Make variables available to endpoints
    $method = $_SERVER['REQUEST_METHOD'];
    $segments = $segments;
    
    switch ($segments[0]) {
        case 'stats':
            require __DIR__ . '/endpoints/stats.php';
            break;
            
        case 'users':
            require __DIR__ . '/endpoints/users.php';
            break;
            
        case 'transactions':
            require __DIR__ . '/endpoints/transactions.php';
            break;
            
        case 'kyc':
            require __DIR__ . '/endpoints/kyc.php';
            break;
            
        case 'loans':
            require __DIR__ . '/endpoints/loans.php';
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

