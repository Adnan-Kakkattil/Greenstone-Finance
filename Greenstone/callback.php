<?php
/**
 * Greenstone Finance - OAuth Callback Handler
 * Handles redirect from Identity Service after authentication
 */

require_once __DIR__ . '/config.php';

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check for errors from Identity Service
if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
    $errorDescription = htmlspecialchars($_GET['error_description'] ?? 'Authentication failed');
    die("Authentication error: {$error} - {$errorDescription}");
}

// Check for authorization code
if (!isset($_GET['code'])) {
    die('No authorization code received');
}

// Validate state for CSRF protection
$stateReceived = $_GET['state'] ?? null;

if (empty($stateReceived)) {
    // In development, we'll be more lenient, but log a warning
    if (APP_ENV === 'development') {
        error_log("Warning: No state parameter in callback. This might indicate a session issue.");
        // Allow to continue in development mode
    } else {
        die('Missing state parameter. Please try logging in again.');
    }
} else {
    // Validate the state
    if (!validateState($stateReceived)) {
        // More detailed error for debugging
        $errorMsg = '<!DOCTYPE html><html><head><title>Authentication Error</title></head><body>';
        $errorMsg .= '<h1>Authentication Error</h1>';
        $errorMsg .= '<p>Invalid state parameter. This could be due to:</p>';
        $errorMsg .= '<ul>';
        $errorMsg .= '<li>Session expired (please try again)</li>';
        $errorMsg .= '<li>Browser cookies disabled</li>';
        $errorMsg .= '<li>Security issue</li>';
        $errorMsg .= '</ul>';
        $errorMsg .= '<p><a href="auth.php">Click here to try logging in again</a></p>';
        if (APP_ENV === 'development') {
            $errorMsg .= '<hr><small>Debug info: State received: ' . htmlspecialchars(substr($stateReceived, 0, 20)) . '...</small>';
        }
        $errorMsg .= '</body></html>';
        die($errorMsg);
    }
}

$code = $_GET['code'];

// Exchange authorization code for access token
$tokenData = [
    'grant_type' => 'authorization_code',
    'code' => $code,
    'redirect_uri' => OAUTH_REDIRECT_URI,
    'client_id' => OAUTH_CLIENT_ID,
    'client_secret' => OAUTH_CLIENT_SECRET
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, OAUTH_TOKEN_URL);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded',
    'Accept: application/json'
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlError) {
    die('CURL error: ' . $curlError);
}

if ($httpCode !== 200) {
    $error = json_decode($response, true);
    die('Failed to exchange code for token (HTTP ' . $httpCode . '): ' . ($error['message'] ?? $error['error_description'] ?? $error['error'] ?? $response));
}

$tokenResponse = json_decode($response, true);

if (!isset($tokenResponse['access_token'])) {
    die('No access token in response');
}

// Store tokens in session
$_SESSION['access_token'] = $tokenResponse['access_token'];
$_SESSION['refresh_token'] = $tokenResponse['refresh_token'] ?? null;
$_SESSION['token_expires'] = time() + ($tokenResponse['expires_in'] ?? 3600);

// Fetch user info
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, OAUTH_USERINFO_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $_SESSION['access_token'],
    'Accept: application/json'
]);

$userResponse = curl_exec($ch);
$userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($userHttpCode === 200) {
    $userData = json_decode($userResponse, true);
    if (isset($userData['data'])) {
        $_SESSION['user'] = $userData['data'];
    } elseif (isset($userData['success']) && $userData['success']) {
        $_SESSION['user'] = $userData['data'] ?? $userData;
    }
    
    // Sync user to Greenstone database
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    
    $identityUserId = $_SESSION['user']['id'];
    $stmt = $db->prepare("SELECT * FROM users WHERE identity_user_id = :id");
    $stmt->execute(['id' => $identityUserId]);
    $localUser = $stmt->fetch();
    
    if (!$localUser) {
        // Create user in Greenstone database
        $userId = Database::generateUUID();
        $accountNumber = Database::generateAccountNumber();
        $role = ($_SESSION['user']['is_superuser'] ?? false) ? 'admin' : 'user';
        
        $stmt = $db->prepare("
            INSERT INTO users (id, identity_user_id, email, first_name, last_name, role, account_number, account_status, kyc_status)
            VALUES (:id, :identity_id, :email, :first_name, :last_name, :role, :account_number, 'active', 'not_started')
        ");
        $stmt->execute([
            'id' => $userId,
            'identity_id' => $identityUserId,
            'email' => $_SESSION['user']['email'],
            'first_name' => $_SESSION['user']['first_name'] ?? null,
            'last_name' => $_SESSION['user']['last_name'] ?? null,
            'role' => $role,
            'account_number' => $accountNumber
        ]);
        
        // Create default account
        $accountId = Database::generateUUID();
        $stmt = $db->prepare("
            INSERT INTO accounts (id, user_id, account_type, account_number, balance, is_primary, status)
            VALUES (:id, :user_id, 'checking', :account_number, 0.00, 1, 'active')
        ");
        $stmt->execute([
            'id' => $accountId,
            'user_id' => $userId,
            'account_number' => $accountNumber
        ]);
        
        // Reload local user
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $localUser = $stmt->fetch();
    } else {
        // Update user info if changed
        $stmt = $db->prepare("
            UPDATE users 
            SET email = :email, first_name = :first_name, last_name = :last_name
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $localUser['id'],
            'email' => $_SESSION['user']['email'],
            'first_name' => $_SESSION['user']['first_name'] ?? null,
            'last_name' => $_SESSION['user']['last_name'] ?? null
        ]);
    }
    
    // Store local user role in session
    $_SESSION['local_user_role'] = $localUser['role'] ?? 'user';
}

// Redirect based on role
$role = $_SESSION['local_user_role'] ?? 'user';
if ($role === 'admin') {
    header('Location: admin/dashboard.php');
} else {
    header('Location: dashboard.php');
}
exit;

