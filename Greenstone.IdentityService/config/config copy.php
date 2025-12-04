<?php
/**
 * Greenstone Identity Service - Configuration
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Timezone
date_default_timezone_set('UTC');

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'gid');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'Adnan@66202');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'Greenstone Identity Service');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8000');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', getenv('APP_DEBUG') ?: true);

// Security Settings
// IMPORTANT: Change this secret in production!
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'greenstone-identity-secret-key-change-me-in-production');
define('JWT_ALGORITHM', 'HS256');
define('JWT_ISSUER', APP_URL);

// Token Lifetimes (in seconds)
define('ACCESS_TOKEN_LIFETIME', 3600);        // 1 hour
define('REFRESH_TOKEN_LIFETIME', 604800);     // 7 days
define('AUTH_CODE_LIFETIME', 600);            // 10 minutes
define('SESSION_LIFETIME', 86400);            // 24 hours
define('PASSWORD_RESET_LIFETIME', 3600);      // 1 hour
define('EMAIL_VERIFY_LIFETIME', 86400);       // 24 hours

// Password Policy
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPERCASE', true);
define('PASSWORD_REQUIRE_LOWERCASE', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', false);

// Rate Limiting
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 60); // seconds

// Login Security
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes

// CORS Settings
define('CORS_ALLOWED_ORIGINS', getenv('CORS_ORIGINS') ?: '*');
define('CORS_ALLOWED_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('CORS_ALLOWED_HEADERS', 'Content-Type, Authorization, X-Requested-With, X-Client-ID');
define('CORS_MAX_AGE', 86400);

// File Paths
define('BASE_PATH', dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . '/storage');
define('LOGS_PATH', STORAGE_PATH . '/logs');

// Create required directories
if (!is_dir(STORAGE_PATH)) mkdir(STORAGE_PATH, 0755, true);
if (!is_dir(LOGS_PATH)) mkdir(LOGS_PATH, 0755, true);

