<?php
/**
 * Greenstone Finance Application - Configuration
 * OAuth 2.0 Client Configuration for Identity Service
 */

session_start();

// Application Settings
define('APP_NAME', 'Greenstone Finance');
define('APP_URL', 'http://localhost:8080');
define('APP_ENV', 'development');

// Identity Service (OAuth Provider) Settings
define('IDENTITY_SERVICE_URL', 'http://localhost:8000');
define('OAUTH_AUTHORIZE_URL', IDENTITY_SERVICE_URL . '/oauth/login.php');
define('OAUTH_TOKEN_URL', IDENTITY_SERVICE_URL . '/api/oauth/token');
define('OAUTH_USERINFO_URL', IDENTITY_SERVICE_URL . '/api/auth/me');

// OAuth Client Credentials (from Identity Service application)
// These should match the application registered in Identity Service
define('OAUTH_CLIENT_ID', 'gs_b3ae469d3c39a291693f1c4c72cca788');
define('OAUTH_CLIENT_SECRET', 'greenstone-app-secret-2024');
define('OAUTH_REDIRECT_URI', APP_URL . '/callback.php');

// OAuth Scopes
define('OAUTH_SCOPES', 'openid profile email');

/**
 * Helper function to check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user']) && isset($_SESSION['access_token']);
}

/**
 * Get current user from session
 */
function getCurrentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Get access token from session
 */
function getAccessToken(): ?string {
    return $_SESSION['access_token'] ?? null;
}

/**
 * Make authenticated API request to Identity Service
 */
function apiRequest(string $endpoint, string $method = 'GET', ?array $data = null): ?array {
    $token = getAccessToken();
    
    $url = IDENTITY_SERVICE_URL . $endpoint;
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return json_decode($response, true);
    }
    
    return null;
}

/**
 * Generate a random state for CSRF protection
 */
function generateState(): string {
    $state = bin2hex(random_bytes(32));
    $_SESSION['oauth_state'] = $state;
    return $state;
}

/**
 * Validate OAuth state
 */
function validateState(string $state): bool {
    if (!isset($_SESSION['oauth_state'])) {
        return false;
    }
    $valid = hash_equals($_SESSION['oauth_state'], $state);
    unset($_SESSION['oauth_state']);
    return $valid;
}

