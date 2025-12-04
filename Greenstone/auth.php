<?php
/**
 * Greenstone Finance - OAuth Authentication Handler
 * Redirects to Identity Service for login
 */

require_once __DIR__ . '/config.php';

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    // Check role and redirect accordingly
    if (isset($_SESSION['local_user_role'])) {
        $role = $_SESSION['local_user_role'];
        if ($role === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: dashboard.php');
        }
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

// Generate state for CSRF protection
$state = generateState();

// Debug: Log state generation (only in development)
if (APP_ENV === 'development') {
    error_log("Auth: Generated state and stored in session. State: " . substr($state, 0, 10) . "... Session ID: " . session_id());
}

// Build authorization URL
$params = http_build_query([
    'response_type' => 'code',
    'client_id' => OAUTH_CLIENT_ID,
    'redirect_uri' => OAUTH_REDIRECT_URI,
    'scope' => OAUTH_SCOPES,
    'state' => $state
]);

$authUrl = OAUTH_AUTHORIZE_URL . '?' . $params;

// Redirect to Identity Service
header('Location: ' . $authUrl);
exit;

