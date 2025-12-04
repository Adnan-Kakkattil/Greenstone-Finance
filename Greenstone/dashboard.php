<?php
/**
 * Greenstone Finance - User Dashboard
 * Protected page for authenticated users
 */

require_once __DIR__ . '/config.php';

// Require authentication
if (!isLoggedIn()) {
    header('Location: auth.php');
    exit;
}

$user = getCurrentUser();
$firstName = $user['first_name'] ?? '';
$lastName = $user['last_name'] ?? '';
$fullName = trim("$firstName $lastName") ?: $user['email'] ?? 'User';
$email = $user['email'] ?? '';
$initials = strtoupper(substr($firstName ?: $email, 0, 1) . substr($lastName ?: '', 0, 1)) ?: 'U';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Greenstone Finance</title>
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
    <style>
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -8px rgba(22, 163, 74, 0.15);
        }
    </style>
</head>
<body class="font-sans bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white border-b border-gray-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <a href="index.php" class="flex items-center gap-3">
                    <img src="logo.png" alt="Greenstone" class="h-10 w-auto">
                    <span class="font-bold text-xl text-greenstone-900">Greenstone<span class="text-greenstone-600">Finance</span></span>
                </a>
                
                <!-- User Menu -->
                <div class="flex items-center gap-4">
                    <button class="p-2 text-gray-500 hover:text-greenstone-600 hover:bg-greenstone-50 rounded-lg transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </button>
                    
                    <div class="relative group">
                        <button class="flex items-center gap-3 p-2 hover:bg-gray-50 rounded-lg transition-colors">
                            <div class="w-9 h-9 bg-greenstone-600 rounded-full flex items-center justify-center text-white font-semibold text-sm">
                                <?= htmlspecialchars($initials) ?>
                            </div>
                            <div class="hidden sm:block text-left">
                                <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($fullName) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($email) ?></p>
                            </div>
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        
                        <!-- Dropdown -->
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                            <div class="py-2">
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-greenstone-50 hover:text-greenstone-700">
                                    <svg class="w-4 h-4 inline mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    Profile
                                </a>
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-greenstone-50 hover:text-greenstone-700">
                                    <svg class="w-4 h-4 inline mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    Settings
                                </a>
                                <hr class="my-2 border-gray-100">
                                <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <svg class="w-4 h-4 inline mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    Sign Out
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Welcome Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Welcome back, <?= htmlspecialchars($firstName ?: 'there') ?>! 👋</h1>
            <p class="text-gray-600 mt-1">Here's an overview of your sustainable investment portfolio.</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Balance -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-greenstone-50 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-greenstone-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-greenstone-600 bg-greenstone-50 px-2 py-1 rounded-full">+12.5%</span>
                </div>
                <p class="text-sm text-gray-500 mb-1">Total Balance</p>
                <p class="text-2xl font-bold text-gray-900">$124,500.00</p>
            </div>

            <!-- ESG Score -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-emerald-50 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mb-1">ESG Score</p>
                <p class="text-2xl font-bold text-gray-900">AAA</p>
            </div>

            <!-- Carbon Offset -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-teal-50 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-teal-600 bg-teal-50 px-2 py-1 rounded-full">+8 tons</span>
                </div>
                <p class="text-sm text-gray-500 mb-1">Carbon Offset</p>
                <p class="text-2xl font-bold text-gray-900">45 Tons</p>
            </div>

            <!-- Active Investments -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mb-1">Active Investments</p>
                <p class="text-2xl font-bold text-gray-900">12</p>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Portfolio Chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Portfolio Performance</h2>
                    <div class="flex gap-2">
                        <button class="px-3 py-1 text-sm bg-greenstone-50 text-greenstone-700 rounded-lg font-medium">1M</button>
                        <button class="px-3 py-1 text-sm text-gray-500 hover:bg-gray-50 rounded-lg">3M</button>
                        <button class="px-3 py-1 text-sm text-gray-500 hover:bg-gray-50 rounded-lg">1Y</button>
                        <button class="px-3 py-1 text-sm text-gray-500 hover:bg-gray-50 rounded-lg">All</button>
                    </div>
                </div>
                <!-- Placeholder Chart -->
                <div class="h-64 flex items-end justify-between gap-2 px-4">
                    <div class="w-full bg-greenstone-100 rounded-t h-[30%] hover:bg-greenstone-200 transition-colors"></div>
                    <div class="w-full bg-greenstone-200 rounded-t h-[45%] hover:bg-greenstone-300 transition-colors"></div>
                    <div class="w-full bg-greenstone-300 rounded-t h-[35%] hover:bg-greenstone-400 transition-colors"></div>
                    <div class="w-full bg-greenstone-400 rounded-t h-[60%] hover:bg-greenstone-500 transition-colors"></div>
                    <div class="w-full bg-greenstone-500 rounded-t h-[50%] hover:bg-greenstone-600 transition-colors"></div>
                    <div class="w-full bg-greenstone-600 rounded-t h-[75%] hover:bg-greenstone-700 transition-colors"></div>
                    <div class="w-full bg-greenstone-500 rounded-t h-[65%] hover:bg-greenstone-600 transition-colors"></div>
                    <div class="w-full bg-greenstone-600 rounded-t h-[85%] hover:bg-greenstone-700 transition-colors"></div>
                    <div class="w-full bg-greenstone-700 rounded-t h-[90%] hover:bg-greenstone-800 transition-colors"></div>
                </div>
                <div class="flex justify-between text-xs text-gray-400 mt-2 px-4">
                    <span>Jan</span>
                    <span>Feb</span>
                    <span>Mar</span>
                    <span>Apr</span>
                    <span>May</span>
                    <span>Jun</span>
                    <span>Jul</span>
                    <span>Aug</span>
                    <span>Sep</span>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 mb-6">Quick Actions</h2>
                <div class="space-y-3">
                    <button class="w-full flex items-center gap-3 p-4 bg-greenstone-50 hover:bg-greenstone-100 rounded-xl text-left transition-colors">
                        <div class="w-10 h-10 bg-greenstone-600 rounded-lg flex items-center justify-center text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">New Investment</p>
                            <p class="text-xs text-gray-500">Add funds to portfolio</p>
                        </div>
                    </button>
                    
                    <button class="w-full flex items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl text-left transition-colors">
                        <div class="w-10 h-10 bg-gray-600 rounded-lg flex items-center justify-center text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">View Reports</p>
                            <p class="text-xs text-gray-500">Download statements</p>
                        </div>
                    </button>
                    
                    <button class="w-full flex items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl text-left transition-colors">
                        <div class="w-10 h-10 bg-gray-600 rounded-lg flex items-center justify-center text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">Schedule Call</p>
                            <p class="text-xs text-gray-500">Talk to an advisor</p>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="mt-8 bg-white rounded-2xl p-6 border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Recent Activity</h2>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-greenstone-100 rounded-full flex items-center justify-center text-greenstone-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">Investment in Green Energy ETF</p>
                            <p class="text-sm text-gray-500">Dec 2, 2024</p>
                        </div>
                    </div>
                    <p class="font-semibold text-greenstone-600">+$5,000.00</p>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">Dividend Reinvestment</p>
                            <p class="text-sm text-gray-500">Nov 28, 2024</p>
                        </div>
                    </div>
                    <p class="font-semibold text-greenstone-600">+$342.50</p>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center text-purple-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">ESG Rating Upgrade</p>
                            <p class="text-sm text-gray-500">Nov 25, 2024</p>
                        </div>
                    </div>
                    <p class="font-semibold text-purple-600">AA → AAA</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-100 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row justify-between items-center text-sm text-gray-500">
                <p>&copy; 2024 Greenstone Finance. All rights reserved.</p>
                <div class="flex gap-6 mt-4 md:mt-0">
                    <a href="#" class="hover:text-greenstone-600">Privacy</a>
                    <a href="#" class="hover:text-greenstone-600">Terms</a>
                    <a href="#" class="hover:text-greenstone-600">Help</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>

