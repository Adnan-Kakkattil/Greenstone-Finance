<?php
/**
 * Greenstone Finance - OAuth Callback Handler
 * Handles redirect from Identity Service after authentication
 */

require_once __DIR__ . '/config.php';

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
if (!isset($_GET['state']) || !validateState($_GET['state'])) {
    die('Invalid state parameter - possible CSRF attack');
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
}

// Redirect to dashboard
header('Location: dashboard.php');
exit;

