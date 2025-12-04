<?php
/**
 * Transactions API Endpoint
 */

require_once __DIR__ . '/../../config/database.php';

$db = Database::getInstance();

// Check if user is admin
session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

// Check role from local database
$identityUserId = $_SESSION['user']['id'];
$stmt = $db->prepare("SELECT role FROM users WHERE identity_user_id = :id");
$stmt->execute(['id' => $identityUserId]);
$localUser = $stmt->fetch();

if (!$localUser || $localUser['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

if ($method === 'GET') {
    try {
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $stmt = $db->prepare("
            SELECT t.*, u.email, u.first_name, u.last_name
            FROM transactions t
            JOIN users u ON u.id = t.user_id
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $transactions = $stmt->fetchAll();
        
        // Format data
        foreach ($transactions as &$txn) {
            $txn['user_name'] = trim(($txn['first_name'] ?? '') . ' ' . ($txn['last_name'] ?? '')) ?: $txn['email'];
            $txn['type_name'] = ucwords(str_replace('_', ' ', $txn['type']));
            $txn['amount_formatted'] = '$' . number_format($txn['amount'], 2);
            $txn['time_ago'] = getTimeAgo($txn['created_at']);
        }
        
        echo json_encode(['success' => true, 'data' => $transactions]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return $time . ' seconds ago';
    if ($time < 3600) return floor($time/60) . ' mins ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    return floor($time/86400) . ' days ago';
}

