<?php
/**
 * KYC Management API Endpoint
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
        $status = $_GET['status'] ?? 'pending';
        $limit = (int)($_GET['limit'] ?? 20);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $stmt = $db->prepare("
            SELECT k.*, u.email, u.first_name, u.last_name
            FROM kyc_requests k
            JOIN users u ON u.id = k.user_id
            WHERE k.status = :status
            ORDER BY k.submitted_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $requests = $stmt->fetchAll();
        
        // Format document type names
        foreach ($requests as &$req) {
            $req['document_type_name'] = ucwords(str_replace('_', ' ', $req['document_type']));
            $req['user_name'] = trim(($req['first_name'] ?? '') . ' ' . ($req['last_name'] ?? '')) ?: $req['email'];
            $req['initials'] = strtoupper(substr($req['first_name'] ?? $req['email'], 0, 1) . substr($req['last_name'] ?? '', 0, 1));
        }
        
        echo json_encode(['success' => true, 'data' => $requests]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($method === 'POST' && isset($segments[1]) && $segments[1] === 'approve') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $kycId = $data['id'] ?? null;
        
        if (!$kycId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'KYC ID required']);
            exit;
        }
        
        $db->beginTransaction();
        
        // Update KYC status
        $stmt = $db->prepare("
            UPDATE kyc_requests 
            SET status = 'approved', 
                reviewed_by = :reviewed_by,
                reviewed_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $kycId,
            'reviewed_by' => $_SESSION['user']['id']
        ]);
        
        // Update user KYC status
        $stmt = $db->prepare("
            UPDATE users 
            SET kyc_status = 'verified', 
                kyc_verified_at = NOW()
            WHERE id = (SELECT user_id FROM kyc_requests WHERE id = :id)
        ");
        $stmt->execute(['id' => $kycId]);
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'KYC approved successfully']);
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($method === 'POST' && isset($segments[1]) && $segments[1] === 'reject') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $kycId = $data['id'] ?? null;
        $reason = $data['reason'] ?? 'Document verification failed';
        
        if (!$kycId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'KYC ID required']);
            exit;
        }
        
        $stmt = $db->prepare("
            UPDATE kyc_requests 
            SET status = 'rejected', 
                reviewed_by = :reviewed_by,
                reviewed_at = NOW(),
                rejection_reason = :reason
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $kycId,
            'reviewed_by' => $_SESSION['user']['id'],
            'reason' => $reason
        ]);
        
        // Update user KYC status
        $stmt = $db->prepare("
            UPDATE users 
            SET kyc_status = 'rejected'
            WHERE id = (SELECT user_id FROM kyc_requests WHERE id = :id)
        ");
        $stmt->execute(['id' => $kycId]);
        
        echo json_encode(['success' => true, 'message' => 'KYC rejected']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

