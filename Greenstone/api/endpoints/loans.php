<?php
/**
 * Loans API Endpoint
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
        $status = $_GET['status'] ?? null;
        $limit = (int)($_GET['limit'] ?? 10);
        
        $sql = "
            SELECT l.*, u.email, u.first_name, u.last_name
            FROM loans l
            JOIN users u ON u.id = l.user_id
        ";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE l.status = :status";
            $params['status'] = $status;
        }
        
        $sql .= " ORDER BY l.created_at DESC LIMIT :limit";
        $params['limit'] = $limit;
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        
        $loans = $stmt->fetchAll();
        
        // Format data
        foreach ($loans as &$loan) {
            $loan['applicant_name'] = trim(($loan['first_name'] ?? '') . ' ' . ($loan['last_name'] ?? '')) ?: $loan['email'];
            $loan['loan_type_name'] = ucwords(str_replace('_', ' ', $loan['loan_type']));
            $loan['amount_formatted'] = '$' . number_format($loan['amount'], 2);
            $loan['status_badge'] = getStatusBadge($loan['status']);
        }
        
        echo json_encode(['success' => true, 'data' => $loans]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function getStatusBadge($status) {
    $badges = [
        'pending' => ['bg-blue-100', 'text-blue-700', 'New'],
        'underwriting' => ['bg-yellow-100', 'text-yellow-700', 'Underwriting'],
        'approved' => ['bg-green-100', 'text-green-700', 'Approved'],
        'rejected' => ['bg-red-100', 'text-red-700', 'Rejected'],
        'active' => ['bg-greenstone-100', 'text-greenstone-700', 'Active']
    ];
    return $badges[$status] ?? ['bg-gray-100', 'text-gray-700', ucfirst($status)];
}

