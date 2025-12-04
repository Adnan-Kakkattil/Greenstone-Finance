<?php
/**
 * Test Session and State Management
 * Run this to debug session issues
 */

session_start();

echo "<h1>Session Test</h1>";
echo "<pre>";

echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Inactive") . "\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Name: " . session_name() . "\n";

echo "\nSession Data:\n";
print_r($_SESSION);

echo "\nSession Cookie Params:\n";
print_r(session_get_cookie_params());

echo "\nCookies:\n";
print_r($_COOKIE);

// Test state generation
if (!isset($_SESSION['test_state'])) {
    $_SESSION['test_state'] = bin2hex(random_bytes(32));
    echo "\n✓ Generated test state: " . substr($_SESSION['test_state'], 0, 20) . "...\n";
} else {
    echo "\n✓ Test state exists: " . substr($_SESSION['test_state'], 0, 20) . "...\n";
}

echo "\n</pre>";

echo "<p><a href='test-session.php'>Refresh to test persistence</a></p>";

