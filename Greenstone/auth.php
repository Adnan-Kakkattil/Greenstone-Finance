<?php
/**
 * Greenstone Finance - OAuth Authentication Handler
 * Redirects to Identity Service for login
 */

require_once __DIR__ . '/config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Generate state for CSRF protection
$state = generateState();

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

