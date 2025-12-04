<?php
/**
 * Statistics API Endpoint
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
        // Total Users
        $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
        $totalUsers = $stmt->fetch()['total'];
        
        // New users today
        $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE() AND role = 'user'");
        $newUsersToday = $stmt->fetch()['total'];
        
        // Total Deposits
        $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'deposit' AND status = 'completed'");
        $totalDeposits = $stmt->fetch()['total'];
        
        // Deposits this month
        $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'deposit' AND status = 'completed' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $depositsThisMonth = $stmt->fetch()['total'];
        $depositsLastMonth = 0; // Calculate from previous month
        $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'deposit' AND status = 'completed' AND MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
        $depositsLastMonth = $stmt->fetch()['total'];
        $depositGrowth = $depositsLastMonth > 0 ? (($depositsThisMonth - $depositsLastMonth) / $depositsLastMonth) * 100 : 0;
        
        // Active Loans
        $stmt = $db->query("SELECT COALESCE(SUM(outstanding_balance), 0) as total FROM loans WHERE status IN ('active', 'approved')");
        $activeLoans = $stmt->fetch()['total'];
        
        // Pending KYC
        $stmt = $db->query("SELECT COUNT(*) as total FROM kyc_requests WHERE status = 'pending'");
        $pendingKYC = $stmt->fetch()['total'];
        
        // User growth (last 7 days)
        $stmt = $db->query("
            SELECT DATE(created_at) as date, COUNT(*) as count 
            FROM users 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND role = 'user'
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $userGrowth = $stmt->fetchAll();
        
        // Transaction volume by type
        $stmt = $db->query("
            SELECT type, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM transactions
            WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY type
        ");
        $transactionVolume = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total_users' => (int)$totalUsers,
                'new_users_today' => (int)$newUsersToday,
                'total_deposits' => (float)$totalDeposits,
                'deposit_growth' => round($depositGrowth, 1),
                'active_loans' => (float)$activeLoans,
                'pending_kyc' => (int)$pendingKYC,
                'user_growth' => $userGrowth,
                'transaction_volume' => $transactionVolume
            ]
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

