<?php
/**
 * Greenstone Identity Service - Entry Point
 */

// Autoload
require_once __DIR__ . '/../vendor/autoload.php';

// Load configuration
require_once __DIR__ . '/../config/config.php';

// Load routes
require_once __DIR__ . '/../routes/api.php';

// Dispatch request
\Greenstone\Core\Router::dispatch();

