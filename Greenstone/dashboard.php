<?php
/**
 * Greenstone Finance - Banking Dashboard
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banking Dashboard | Greenstone Finance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        /* Custom Scrollbar for tables */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1; 
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1; 
            border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8; 
        }
    </style>
</head>
<body class="bg-gray-50 font-sans text-gray-800">

    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <aside class="hidden md:flex md:flex-col w-64 bg-greenstone-900 text-white transition-all duration-300">
            <!-- Logo -->
            <div class="flex items-center gap-3 px-6 h-20 border-b border-greenstone-800">
                <img src="logo.png" alt="Logo" class="h-8 w-auto brightness-200 grayscale contrast-200">
                <span class="font-bold text-lg tracking-tight">Greenstone</span>
            </div>

            <!-- Nav Links -->
            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <a href="dashboard.php" class="flex items-center px-4 py-3 bg-greenstone-800 rounded-lg text-white font-medium transition-colors shadow-sm">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    Dashboard
                </a>
                <a href="#" class="flex items-center px-4 py-3 text-greenstone-100 hover:bg-greenstone-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                    Transfers
                </a>
                <a href="#" class="flex items-center px-4 py-3 text-greenstone-100 hover:bg-greenstone-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Portfolio
                </a>
                <a href="#" class="flex items-center px-4 py-3 text-greenstone-100 hover:bg-greenstone-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Impact & ESG
                </a>
            </nav>

            <!-- User Profile Snippet -->
            <div class="border-t border-greenstone-800 p-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-greenstone-700 flex items-center justify-center text-white font-bold"><?= htmlspecialchars($initials) ?></div>
                    <div class="overflow-hidden">
                        <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($fullName) ?></p>
                        <p class="text-xs text-greenstone-300 truncate"><?= htmlspecialchars($email) ?></p>
                    </div>
                </div>
                <a href="logout.php" class="mt-3 block text-center text-xs text-greenstone-300 hover:text-white transition-colors">Sign Out</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto relative h-full">
            
            <!-- Mobile Header -->
            <div class="md:hidden flex items-center justify-between bg-white border-b border-gray-200 px-4 py-3 sticky top-0 z-20">
                <div class="flex items-center gap-2">
                    <img src="logo.png" alt="Logo" class="h-8 w-auto">
                    <span class="font-bold text-lg text-greenstone-900">Greenstone</span>
                </div>
                <button class="text-gray-600">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
            </div>

            <!-- Dashboard Content -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-20">
                
                <!-- Welcome & Actions -->
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Banking Overview</h1>
                        <p class="text-gray-500">Manage your funds and sustainable transfers.</p>
                    </div>
                    <div class="flex items-center gap-3">
                         <div class="text-right hidden sm:block mr-4">
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Current Account</p>
                            <p class="font-mono text-gray-900 font-bold">**** 4582</p>
                        </div>
                        <button class="p-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 relative">
                            <svg class="w-6 h-6 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                            <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                        </button>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <!-- Balance Card -->
                    <div class="bg-gradient-to-r from-greenstone-800 to-greenstone-600 p-6 rounded-xl shadow-lg text-white relative overflow-hidden">
                        <div class="absolute right-0 top-0 w-32 h-32 bg-white/10 rounded-full -mr-10 -mt-10 blur-2xl"></div>
                        <div class="relative z-10">
                            <p class="text-greenstone-100 text-sm font-medium mb-1">Total Available Balance</p>
                            <h3 class="text-3xl font-bold mb-4" id="totalBalance">$124,500.00</h3>
                            <div class="flex items-center text-xs text-greenstone-200 space-x-4">
                                <div class="flex items-center">
                                    <span class="w-2 h-2 rounded-full bg-green-400 mr-2"></span>
                                    Active
                                </div>
                                <div>
                                    Last updated: Just now
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Income Card -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                        <div class="flex justify-between items-start mb-2">
                            <div class="p-2 bg-green-50 rounded-lg text-green-600">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12" /></svg>
                            </div>
                            <span class="text-green-600 text-xs font-bold bg-green-50 px-2 py-1 rounded">+8.2%</span>
                        </div>
                        <p class="text-gray-500 text-sm">Total Income (YTD)</p>
                        <h3 class="text-2xl font-bold text-gray-900">$45,200.00</h3>
                    </div>

                     <!-- Expense Card -->
                     <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                        <div class="flex justify-between items-start mb-2">
                            <div class="p-2 bg-red-50 rounded-lg text-red-500">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6" /></svg>
                            </div>
                            <span class="text-gray-400 text-xs font-medium">This Month</span>
                        </div>
                        <p class="text-gray-500 text-sm">Total Spend</p>
                        <h3 class="text-2xl font-bold text-gray-900" id="totalSpend">$2,840.00</h3>
                    </div>
                </div>

                <!-- Main Section: Transactions & Transfer -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Transaction History (Left 2/3) -->
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col h-[500px]">
                        <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 rounded-t-xl">
                            <h3 class="font-bold text-gray-900">Transaction History</h3>
                            <div class="flex gap-2">
                                <button class="text-xs font-medium text-white bg-greenstone-600 px-3 py-1.5 rounded-full">All</button>
                                <button class="text-xs font-medium text-gray-500 hover:bg-gray-100 px-3 py-1.5 rounded-full transition-colors">Income</button>
                                <button class="text-xs font-medium text-gray-500 hover:bg-gray-100 px-3 py-1.5 rounded-full transition-colors">Expense</button>
                            </div>
                        </div>
                        
                        <div class="overflow-y-auto custom-scrollbar flex-1 p-0">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-gray-50 text-gray-500 sticky top-0 z-10 shadow-sm">
                                    <tr>
                                        <th class="px-6 py-3 font-medium">Recipient / Sender</th>
                                        <th class="px-6 py-3 font-medium">Date</th>
                                        <th class="px-6 py-3 font-medium">Status</th>
                                        <th class="px-6 py-3 font-medium text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100" id="transactionTableBody">
                                    <!-- Rows will be added here via JS -->
                                    <tr class="hover:bg-gray-50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xs mr-3">AM</div>
                                                <div>
                                                    <p class="font-medium text-gray-900">Amazon Fresh</p>
                                                    <p class="text-xs text-gray-500">Groceries</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">Today, 10:42 AM</td>
                                        <td class="px-6 py-4"><span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">Completed</span></td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-900">-$124.50</td>
                                    </tr>
                                    <tr class="hover:bg-gray-50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full bg-greenstone-100 text-greenstone-600 flex items-center justify-center font-bold text-xs mr-3">GS</div>
                                                <div>
                                                    <p class="font-medium text-gray-900">Greenstone Dividends</p>
                                                    <p class="text-xs text-gray-500">Investment Return</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">Yesterday, 4:00 PM</td>
                                        <td class="px-6 py-4"><span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">Completed</span></td>
                                        <td class="px-6 py-4 text-right font-medium text-greenstone-600">+$450.00</td>
                                    </tr>
                                    <tr class="hover:bg-gray-50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-xs mr-3">SJ</div>
                                                <div>
                                                    <p class="font-medium text-gray-900">Sarah Jenkins</p>
                                                    <p class="text-xs text-gray-500">Transfer</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">Oct 24, 2025</td>
                                        <td class="px-6 py-4"><span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">Completed</span></td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-900">-$50.00</td>
                                    </tr>
                                     <tr class="hover:bg-gray-50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center font-bold text-xs mr-3">NF</div>
                                                <div>
                                                    <p class="font-medium text-gray-900">Netflix</p>
                                                    <p class="text-xs text-gray-500">Subscription</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">Oct 23, 2025</td>
                                        <td class="px-6 py-4"><span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs font-medium">Pending</span></td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-900">-$15.99</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Quick Transfer Widget (Right 1/3) -->
                    <div class="bg-white rounded-xl shadow-lg border border-greenstone-100 overflow-hidden flex flex-col">
                        <div class="bg-greenstone-900 p-6 text-white">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="font-bold text-lg">Quick Transfer</h3>
                                <svg class="w-5 h-5 text-greenstone-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                            </div>
                            <p class="text-sm text-greenstone-200">Send money instantly to other Greenstone accounts with 0 fees.</p>
                        </div>
                        
                        <div class="p-6 flex-1 flex flex-col justify-between">
                            <form id="transferForm" onsubmit="handleTransfer(event)" class="space-y-5">
                                <!-- Recipient -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                        </div>
                                        <input type="text" id="recipientName" required class="pl-10 block w-full border-gray-300 rounded-lg focus:ring-greenstone-500 focus:border-greenstone-500 text-sm py-2.5 border" placeholder="Name or Greenstone ID">
                                    </div>
                                    <!-- Recent Contacts -->
                                    <div class="flex gap-2 mt-3 overflow-x-auto pb-2">
                                        <button type="button" onclick="fillRecipient('Sarah J.')" class="flex flex-col items-center gap-1 min-w-[50px] group cursor-pointer">
                                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-500 group-hover:bg-greenstone-100 group-hover:text-greenstone-600 transition-colors">SJ</div>
                                            <span class="text-[10px] text-gray-500">Sarah</span>
                                        </button>
                                        <button type="button" onclick="fillRecipient('Mike R.')" class="flex flex-col items-center gap-1 min-w-[50px] group cursor-pointer">
                                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-xs font-bold text-gray-500 group-hover:bg-greenstone-100 group-hover:text-greenstone-600 transition-colors">MR</div>
                                            <span class="text-[10px] text-gray-500">Mike</span>
                                        </button>
                                        <button type="button" class="flex flex-col items-center gap-1 min-w-[50px] group">
                                            <div class="w-10 h-10 rounded-full border border-dashed border-gray-300 flex items-center justify-center text-gray-400 group-hover:border-greenstone-400 group-hover:text-greenstone-500 transition-colors">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                            </div>
                                            <span class="text-[10px] text-gray-500">Add</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Amount -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 font-bold">$</span>
                                        </div>
                                        <input type="number" id="transferAmount" required min="0.01" step="0.01" class="pl-8 block w-full border-gray-300 rounded-lg focus:ring-greenstone-500 focus:border-greenstone-500 text-sm py-2.5 border font-bold text-lg text-gray-900" placeholder="0.00">
                                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                            <span class="text-gray-400 text-xs">USD</span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-greenstone-600 mt-1 flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        Verified Green Transaction
                                    </p>
                                </div>

                                <!-- Note -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Note (Optional)</label>
                                    <input type="text" id="transferNote" class="block w-full border-gray-300 rounded-lg focus:ring-greenstone-500 focus:border-greenstone-500 text-sm py-2 border" placeholder="e.g. Lunch, Rent">
                                </div>

                                <button type="submit" class="w-full bg-greenstone-700 text-white font-bold py-3 rounded-lg hover:bg-greenstone-800 transition-all shadow-md transform active:scale-95 flex items-center justify-center">
                                    Send Securely
                                    <svg class="w-4 h-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Notification Toast -->
    <div id="toast" class="fixed bottom-5 right-5 bg-white border-l-4 border-greenstone-500 shadow-2xl rounded-lg p-4 transform translate-y-24 transition-transform duration-300 z-50 flex items-center gap-3">
        <div class="bg-green-100 p-2 rounded-full text-green-600">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
        </div>
        <div>
            <h4 class="font-bold text-gray-900 text-sm">Transfer Successful!</h4>
            <p class="text-xs text-gray-500" id="toastMessage">You sent money successfully.</p>
        </div>
    </div>

    <script>
        // State
        let currentBalance = 124500.00;
        let currentSpend = 2840.00;

        // Helpers
        const formatCurrency = (num) => {
            return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num);
        };

        const updateUI = () => {
            document.getElementById('totalBalance').innerText = formatCurrency(currentBalance);
            document.getElementById('totalSpend').innerText = formatCurrency(currentSpend);
        };

        const fillRecipient = (name) => {
            document.getElementById('recipientName').value = name;
        };

        const showToast = (message) => {
            const toast = document.getElementById('toast');
            document.getElementById('toastMessage').innerText = message;
            toast.classList.remove('translate-y-24');
            setTimeout(() => {
                toast.classList.add('translate-y-24');
            }, 4000);
        };

        // Transaction Logic
        const handleTransfer = (e) => {
            e.preventDefault();
            
            const recipient = document.getElementById('recipientName').value;
            const amount = parseFloat(document.getElementById('transferAmount').value);
            const note = document.getElementById('transferNote').value || 'Transfer';

            if (amount > currentBalance) {
                alert("Insufficient funds!");
                return;
            }

            // Update State
            currentBalance -= amount;
            currentSpend += amount;
            updateUI();

            // Add to Table
            const tbody = document.getElementById('transactionTableBody');
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50 transition-colors animate-pulse'; // simple animation on add
            
            // Generate initials
            const initials = recipient.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase();
            const date = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            row.innerHTML = `
                <td class="px-6 py-4">
                    <div class="flex items-center">
                        <div class="w-8 h-8 rounded-full bg-greenstone-100 text-greenstone-600 flex items-center justify-center font-bold text-xs mr-3">${initials}</div>
                        <div>
                            <p class="font-medium text-gray-900">${recipient}</p>
                            <p class="text-xs text-gray-500">${note}</p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 text-gray-500">Today, ${date}</td>
                <td class="px-6 py-4"><span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">Completed</span></td>
                <td class="px-6 py-4 text-right font-medium text-gray-900">-${formatCurrency(amount)}</td>
            `;

            // Insert at top
            tbody.insertBefore(row, tbody.firstChild);

            // Reset form
            document.getElementById('transferForm').reset();
            
            // Remove pulse animation class after a bit
            setTimeout(() => {
                row.classList.remove('animate-pulse');
            }, 1000);

            showToast(`You sent ${formatCurrency(amount)} to ${recipient}`);
        };
    </script>
</body>
</html>
