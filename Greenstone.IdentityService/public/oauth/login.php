<?php
/**
 * Greenstone Identity Service - OAuth Universal Login Page
 * This page handles the authorization code flow
 */

// Load autoloader
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/config.php';

use Greenstone\Core\Database;
use Greenstone\Services\ApplicationService;
use Greenstone\Services\AuthService;
use Greenstone\Services\UserService;

session_start();

$error = '';
$appService = new ApplicationService();
$authService = new AuthService();
$userService = new UserService();

// Get OAuth parameters
$clientId = $_GET['client_id'] ?? '';
$redirectUri = $_GET['redirect_uri'] ?? '';
$responseType = $_GET['response_type'] ?? 'code';
$scope = $_GET['scope'] ?? '';
$state = $_GET['state'] ?? '';

// Validate required parameters
if (empty($clientId) || empty($redirectUri)) {
    $error = 'Missing required parameters: client_id and redirect_uri are required';
} else {
    // Validate application
    $application = $appService->getByClientId($clientId);
    
    if (!$application) {
        $error = 'Invalid client_id';
    } elseif ($responseType !== 'code') {
        $error = 'Only response_type=code is supported';
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        try {
            $user = $userService->authenticate($email, $password);
            
            if ($user) {
                // Generate authorization code
                $scopes = array_filter(explode(' ', $scope));
                $code = $authService->generateAuthCode(
                    $user,
                    $application['id'],
                    $redirectUri,
                    $scopes
                );
                
                // Build redirect URL with code
                $params = http_build_query([
                    'code' => $code,
                    'state' => $state
                ]);
                
                $redirectUrl = $redirectUri . (strpos($redirectUri, '?') !== false ? '&' : '?') . $params;
                
                header('Location: ' . $redirectUrl);
                exit;
            } else {
                $error = 'Invalid email or password';
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$appName = $application['name'] ?? 'Unknown Application';
$appLogo = $application['logo_url'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Greenstone Identity</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        greenstone: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="font-sans antialiased h-screen flex overflow-hidden bg-white">
    <!-- Left Side: Image (Hidden on Mobile) -->
    <div class="hidden lg:block lg:w-1/2 relative bg-greenstone-900">
        <img 
            src="https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?q=80&w=2670&auto=format&fit=crop" 
            alt="Green nature background" 
            class="absolute inset-0 w-full h-full object-cover opacity-80 mix-blend-overlay"
        >
        <div class="absolute inset-0 bg-gradient-to-t from-greenstone-900/90 via-greenstone-900/20 to-transparent"></div>
        
        <!-- Branding Overlay -->
        <div class="absolute bottom-0 left-0 p-12 text-white z-10">
            <h1 class="text-4xl font-bold mb-4">Invest in Tomorrow.</h1>
            <p class="text-greenstone-100 text-lg max-w-md">Join over 2,000 investors building wealth through sustainable and ethical financial strategies.</p>
        </div>
    </div>

    <!-- Right Side: Login Container -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white relative">
        
        <!-- Mobile Background (Visible only on mobile) -->
        <div class="absolute inset-0 lg:hidden z-0">
            <div class="absolute inset-0 bg-greenstone-50"></div>
        </div>

        <div class="w-full max-w-md space-y-8 relative z-10">
            <!-- Logo -->
            <div class="text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-greenstone-100 rounded-2xl mb-3">
                    <svg class="w-10 h-10 text-greenstone-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                    </svg>
                </div>
                <span class="font-bold text-2xl text-greenstone-900 tracking-tight block">Greenstone<span class="text-greenstone-600">Identity</span></span>
            </div>

            <!-- Header -->
            <div class="text-center">
                <h2 class="text-3xl font-bold text-gray-900">Welcome Back</h2>
                <?php if (!$error || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <p class="text-gray-500 mt-2">Sign in to continue to <span class="font-semibold text-greenstone-600"><?= htmlspecialchars($appName) ?></span></p>
                <?php else: ?>
                <p class="text-gray-500 mt-2">Enter your credentials to continue</p>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
            <!-- Error Message -->
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if (!$error || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <!-- Form -->
            <form method="POST" class="mt-8 space-y-6">
                <div class="space-y-4">
                    <!-- Email Input -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email address</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                    <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                                </svg>
                            </div>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-greenstone-500 focus:border-greenstone-500 text-sm placeholder-gray-400 transition-colors" 
                                placeholder="you@example.com" 
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <input 
                                type="password" 
                                name="password" 
                                id="password" 
                                class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-greenstone-500 focus:border-greenstone-500 text-sm placeholder-gray-400 transition-colors" 
                                placeholder="••••••••" 
                                required
                            >
                        </div>
                    </div>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center">
                        <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-greenstone-600 focus:ring-greenstone-500 border-gray-300 rounded cursor-pointer">
                        <label for="remember-me" class="ml-2 block text-gray-600 cursor-pointer">Remember me</label>
                    </div>
                    <a href="#" class="font-medium text-greenstone-600 hover:text-greenstone-500 transition-colors">Forgot password?</a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-md text-sm font-medium text-white bg-greenstone-700 hover:bg-greenstone-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-greenstone-500 transition-all transform hover:-translate-y-0.5">
                    Sign in securely
                </button>

                <!-- Divider -->
                <div class="relative mt-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-200"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500 rounded-full">Secured by Greenstone Identity</span>
                    </div>
                </div>
            </form>

            <!-- Application Info -->
            <div class="mt-8 pt-6 border-t border-gray-100">
                <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>Your data is encrypted and secure</span>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <!-- Error State - No Form -->
            <div class="text-center mt-8">
                <a href="javascript:history.back()" class="inline-flex items-center gap-2 text-greenstone-600 hover:text-greenstone-700 font-medium">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Go back
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
