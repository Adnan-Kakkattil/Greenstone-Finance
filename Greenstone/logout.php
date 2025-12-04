<?php
/**
 * Greenstone Finance - Logout Handler
 * Clears session and redirects to home
 */

require_once __DIR__ . '/config.php';

// Clear all session data
$_SESSION = [];

// Destroy the session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to home
header('Location: index.php');
exit;

