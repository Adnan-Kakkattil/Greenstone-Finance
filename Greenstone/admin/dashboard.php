<?php
/**
 * Greenstone Finance - Admin Dashboard
 * Protected page for admin users only
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/database.php';

// Require authentication
if (!isLoggedIn()) {
    header('Location: ../auth.php');
    exit;
}

$user = getCurrentUser();
$db = Database::getInstance();

// Check if user exists in Greenstone database and sync
$stmt = $db->prepare("SELECT * FROM users WHERE identity_user_id = :id");
$stmt->execute(['id' => $user['id']]);
$localUser = $stmt->fetch();

if (!$localUser) {
    // Create user in Greenstone database
    $userId = Database::generateUUID();
    $accountNumber = Database::generateAccountNumber();
    $role = $user['is_superuser'] ? 'admin' : 'user';
    
    $stmt = $db->prepare("
        INSERT INTO users (id, identity_user_id, email, first_name, last_name, role, account_number, account_status, kyc_status)
        VALUES (:id, :identity_id, :email, :first_name, :last_name, :role, :account_number, 'active', 'not_started')
    ");
    $stmt->execute([
        'id' => $userId,
        'identity_id' => $user['id'],
        'email' => $user['email'],
        'first_name' => $user['first_name'] ?? null,
        'last_name' => $user['last_name'] ?? null,
        'role' => $role,
        'account_number' => $accountNumber
    ]);
    
    // Create default account
    $accountId = Database::generateUUID();
    $stmt = $db->prepare("
        INSERT INTO accounts (id, user_id, account_type, account_number, balance, is_primary, status)
        VALUES (:id, :user_id, 'checking', :account_number, 0.00, 1, 'active')
    ");
    $stmt->execute([
        'id' => $accountId,
        'user_id' => $userId,
        'account_number' => $accountNumber
    ]);
    
    // Reload user
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $localUser = $stmt->fetch();
}

// Check if user is admin
if ($localUser['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

// Store local user in session
$_SESSION['local_user'] = $localUser;

$firstName = $localUser['first_name'] ?? '';
$lastName = $localUser['last_name'] ?? '';
$fullName = trim("$firstName $lastName") ?: $localUser['email'] ?? 'Admin';
$initials = strtoupper(substr($firstName ?: $localUser['email'], 0, 1) . substr($lastName ?: '', 0, 1)) ?: 'AD';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Console | Greenstone Finance</title>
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
</head>
<body class="bg-gray-100 font-sans text-gray-800">
    <div class="flex h-screen overflow-hidden">
        
        <!-- Admin Sidebar -->
        <aside class="hidden md:flex md:flex-col w-64 bg-gray-900 text-white border-r border-gray-800">
            <!-- Brand -->
            <div class="flex items-center gap-3 px-6 h-20 border-b border-gray-800 bg-gray-900">
                <img src="../logo.png" alt="Logo" class="h-8 w-auto brightness-200 grayscale contrast-200">
                <div>
                    <span class="font-bold text-lg tracking-tight block leading-none">Greenstone</span>
                    <span class="text-[10px] text-greenstone-400 uppercase tracking-wider font-semibold">Admin Panel</span>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 mt-2">Core Banking</p>
                <a href="dashboard.php" class="flex items-center px-4 py-3 bg-greenstone-900 text-greenstone-100 rounded-lg border border-greenstone-800 shadow-sm">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                    Dashboard
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 mt-6">Compliance & Users</p>
                <a href="#" onclick="loadKYCRequests(); return false;" class="flex items-center px-4 py-3 text-gray-400 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    KYC Requests
                    <span id="kycBadge" class="ml-auto bg-yellow-600 text-white py-0.5 px-2 rounded-full text-xs">0</span>
                </a>
                <a href="#" class="flex items-center px-4 py-3 text-gray-400 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    User Management
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 mt-6">Operations</p>
                <a href="#" onclick="loadTransactions(); return false;" class="flex items-center px-4 py-3 text-gray-400 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Transactions
                </a>
                <a href="#" onclick="loadLoans(); return false;" class="flex items-center px-4 py-3 text-gray-400 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    Loan Management
                </a>
                <a href="#" class="flex items-center px-4 py-3 text-gray-400 hover:bg-gray-800 hover:text-white rounded-lg transition-colors">
                    <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Reports & Audits
                </a>
            </nav>

            <!-- Admin Profile -->
            <div class="border-t border-gray-800 p-4 bg-gray-900">
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <div class="w-10 h-10 rounded-full bg-greenstone-700 flex items-center justify-center text-white font-bold"><?= htmlspecialchars($initials) ?></div>
                        <span class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-gray-900 rounded-full"></span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fullName) ?></p>
                        <p class="text-xs text-gray-400">Super Admin</p>
                    </div>
                </div>
                <a href="../logout.php" class="mt-3 block text-center text-xs text-gray-400 hover:text-white transition-colors">Sign Out</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto bg-gray-100">
            <!-- Topbar -->
            <header class="bg-white border-b border-gray-200 h-20 px-8 flex items-center justify-between sticky top-0 z-10">
                <h1 class="text-2xl font-bold text-gray-800">Banking Dashboard</h1>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2 px-3 py-1 bg-green-50 text-green-700 rounded-full text-sm font-medium border border-green-100">
                        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                        System Operational
                    </div>
                    <button class="p-2 text-gray-400 hover:text-gray-600 relative">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
                    </button>
                </div>
            </header>

            <div class="p-8 pb-20 max-w-7xl mx-auto">
                
                <!-- Product Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <!-- Stat 1 -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Users</p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-gray-900" id="totalUsers">0</span>
                            <span class="text-sm font-medium text-green-600" id="newUsersToday">+0 today</span>
                        </div>
                    </div>

                    <!-- Stat 2 -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Deposits</p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-gray-900" id="totalDeposits">$0</span>
                            <span class="text-sm font-medium text-green-600" id="depositGrowth">+0% MoM</span>
                        </div>
                    </div>

                    <!-- Stat 3 -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Active Loans</p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-greenstone-700" id="activeLoans">$0</span>
                            <span class="text-sm font-medium text-gray-500">Volume</span>
                        </div>
                    </div>

                    <!-- Stat 4 -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 border-l-4 border-l-yellow-400">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">KYC Pending</p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-yellow-600" id="pendingKYC">0</span>
                            <span class="text-sm font-medium text-gray-400">Requires Action</span>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                    <!-- User Growth -->
                    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                        <h3 class="font-bold text-gray-900 mb-6">User Acquisition Trend</h3>
                        <div class="h-64 relative w-full">
                            <canvas id="userGrowthChart"></canvas>
                        </div>
                    </div>

                    <!-- Transaction Types -->
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                        <h3 class="font-bold text-gray-900 mb-6">Transaction Volume by Type</h3>
                        <div class="h-64 relative w-full flex justify-center">
                            <canvas id="sectorChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
                    
                    <!-- KYC Verification Queue -->
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <h3 class="font-bold text-gray-900">Pending KYC Verifications</h3>
                            </div>
                            <span class="bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-0.5 rounded-full" id="kycCountBadge">0 Pending</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-gray-50 text-gray-500 uppercase font-semibold text-xs">
                                    <tr>
                                        <th class="px-6 py-3">User</th>
                                        <th class="px-6 py-3">Document</th>
                                        <th class="px-6 py-3">Submitted</th>
                                        <th class="px-6 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100" id="kycTableBody">
                                    <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pending Loan Applications -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-gray-900">Loan Applications</h3>
                            <a href="#" class="text-xs text-greenstone-600 hover:underline">View All</a>
                        </div>
                        <div class="space-y-4" id="loansList">
                            <div class="text-center text-gray-500 py-4">Loading...</div>
                        </div>
                    </div>
                </div>

                <!-- Recent User Transactions -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                        <h3 class="font-bold text-gray-900">Recent Transactions</h3>
                        <button class="text-sm text-greenstone-700 font-medium hover:underline">Monitor All</button>
                    </div>
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase font-semibold text-xs">
                            <tr>
                                <th class="px-6 py-3">Transaction ID</th>
                                <th class="px-6 py-3">User</th>
                                <th class="px-6 py-3">Type</th>
                                <th class="px-6 py-3">Amount</th>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="transactionsTableBody">
                            <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Chart Configuration -->
    <script>
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#6b7280';

        let userGrowthChart, sectorChart;

        // Load dashboard data
        async function loadDashboard() {
            try {
                const response = await fetch('../api/stats');
                const result = await response.json();
                
                if (result.success) {
                    const data = result.data;
                    
                    // Update stats
                    document.getElementById('totalUsers').textContent = data.total_users.toLocaleString();
                    document.getElementById('newUsersToday').textContent = `+${data.new_users_today} today`;
                    document.getElementById('totalDeposits').textContent = formatCurrency(data.total_deposits);
                    document.getElementById('depositGrowth').textContent = `+${data.deposit_growth}% MoM`;
                    document.getElementById('activeLoans').textContent = formatCurrency(data.active_loans);
                    document.getElementById('pendingKYC').textContent = data.pending_kyc;
                    document.getElementById('kycBadge').textContent = data.pending_kyc;
                    document.getElementById('kycCountBadge').textContent = `${data.pending_kyc} Pending`;
                    
                    // Update charts
                    updateUserGrowthChart(data.user_growth);
                    updateSectorChart(data.transaction_volume);
                }
            } catch (error) {
                console.error('Error loading dashboard:', error);
            }
        }

        function formatCurrency(amount) {
            if (amount >= 1000000) {
                return '$' + (amount / 1000000).toFixed(1) + 'M';
            } else if (amount >= 1000) {
                return '$' + (amount / 1000).toFixed(1) + 'K';
            }
            return '$' + amount.toFixed(2);
        }

        function updateUserGrowthChart(growthData) {
            const ctx = document.getElementById('userGrowthChart').getContext('2d');
            
            // Prepare labels and data
            const labels = growthData.map(d => {
                const date = new Date(d.date);
                return date.toLocaleDateString('en-US', { weekday: 'short' });
            });
            const data = growthData.map(d => parseInt(d.count));
            
            if (userGrowthChart) {
                userGrowthChart.destroy();
            }
            
            userGrowthChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels.length > 0 ? labels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'New Users',
                        data: data.length > 0 ? data : [65, 78, 90, 85, 112, 124, 124],
                        borderColor: '#16a34a',
                        backgroundColor: 'rgba(22, 163, 74, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { borderDash: [4, 4] }, beginAtZero: true }
                    }
                }
            });
        }

        function updateSectorChart(volumeData) {
            const ctx = document.getElementById('sectorChart').getContext('2d');
            
            const labels = volumeData.map(d => d.type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()));
            const data = volumeData.map(d => parseFloat(d.total));
            
            if (sectorChart) {
                sectorChart.destroy();
            }
            
            sectorChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels.length > 0 ? labels : ['Deposits', 'Withdrawals', 'P2P Transfers', 'Bill Payments', 'Loan Repayments'],
                    datasets: [{
                        data: data.length > 0 ? data : [40, 20, 25, 10, 5],
                        backgroundColor: ['#16a34a', '#ef4444', '#3b82f6', '#f59e0b', '#6366f1'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            position: 'right',
                            labels: { boxWidth: 12, font: { size: 11 } }
                        } 
                    }
                }
            });
        }

        async function loadKYCRequests() {
            try {
                const response = await fetch('../api/kyc?status=pending');
                const result = await response.json();
                
                if (result.success) {
                    const tbody = document.getElementById('kycTableBody');
                    tbody.innerHTML = '';
                    
                    if (result.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No pending KYC requests</td></tr>';
                        return;
                    }
                    
                    result.data.forEach(kyc => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50';
                        row.innerHTML = `
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="h-8 w-8 rounded-full bg-yellow-100 text-yellow-700 flex items-center justify-center font-bold text-xs mr-3">${kyc.initials}</div>
                                    <div>
                                        <div class="font-medium text-gray-900">${kyc.user_name}</div>
                                        <div class="text-xs text-gray-500">${kyc.email}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-500">${kyc.document_type_name}${kyc.document_country ? ' (' + kyc.document_country + ')' : ''}</td>
                            <td class="px-6 py-4 text-gray-500">${getTimeAgo(kyc.submitted_at)}</td>
                            <td class="px-6 py-4 text-right flex justify-end gap-2">
                                <button onclick="approveKYC('${kyc.id}')" class="bg-greenstone-600 text-white px-3 py-1 rounded text-xs hover:bg-greenstone-700 transition">Approve</button>
                                <button onclick="rejectKYC('${kyc.id}')" class="bg-red-50 text-red-600 px-3 py-1 rounded text-xs hover:bg-red-100 transition border border-red-200">Reject</button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                }
            } catch (error) {
                console.error('Error loading KYC requests:', error);
            }
        }

        async function loadLoans() {
            try {
                const response = await fetch('../api/loans?status=pending&limit=3');
                const result = await response.json();
                
                if (result.success) {
                    const container = document.getElementById('loansList');
                    container.innerHTML = '';
                    
                    if (result.data.length === 0) {
                        container.innerHTML = '<div class="text-center text-gray-500 py-4">No pending loans</div>';
                        return;
                    }
                    
                    result.data.forEach(loan => {
                        const badge = loan.status_badge;
                        const div = document.createElement('div');
                        div.className = 'border border-gray-100 rounded-lg p-3 hover:shadow-md transition';
                        div.innerHTML = `
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <p class="font-semibold text-sm text-gray-900">${loan.loan_type_name}</p>
                                    <p class="text-xs text-gray-500">Applicant: ${loan.applicant_name}</p>
                                </div>
                                <span class="text-xs ${badge[0]} ${badge[1]} px-2 py-0.5 rounded-full">${badge[2]}</span>
                            </div>
                            <div class="flex justify-between items-center mt-2">
                                <span class="text-sm font-bold text-gray-900">${loan.amount_formatted}</span>
                                <span class="text-xs text-gray-500">Credit Score: <span class="text-green-600 font-bold">${loan.credit_score || 'N/A'}</span></span>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <button class="flex-1 bg-gray-100 text-gray-600 text-xs py-1.5 rounded hover:bg-gray-200">Review</button>
                            </div>
                        `;
                        container.appendChild(div);
                    });
                }
            } catch (error) {
                console.error('Error loading loans:', error);
            }
        }

        async function loadTransactions() {
            try {
                const response = await fetch('../api/transactions?limit=10');
                const result = await response.json();
                
                if (result.success) {
                    const tbody = document.getElementById('transactionsTableBody');
                    tbody.innerHTML = '';
                    
                    if (result.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">No transactions</td></tr>';
                        return;
                    }
                    
                    result.data.forEach(txn => {
                        const statusClass = txn.status === 'completed' ? 'text-green-600 bg-green-50' : 
                                          txn.status === 'processing' ? 'text-yellow-600 bg-yellow-50' : 
                                          'text-gray-600 bg-gray-50';
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50';
                        row.innerHTML = `
                            <td class="px-6 py-4 font-mono text-gray-500 text-xs">#${txn.transaction_id}</td>
                            <td class="px-6 py-4 font-medium text-gray-900">${txn.user_name}</td>
                            <td class="px-6 py-4 text-gray-500">${txn.type_name}</td>
                            <td class="px-6 py-4 font-bold text-gray-900">${txn.amount_formatted}</td>
                            <td class="px-6 py-4 text-gray-500">${txn.time_ago}</td>
                            <td class="px-6 py-4 text-right"><span class="text-xs font-bold ${statusClass} px-2 py-1 rounded capitalize">${txn.status}</span></td>
                        `;
                        tbody.appendChild(row);
                    });
                }
            } catch (error) {
                console.error('Error loading transactions:', error);
            }
        }

        async function approveKYC(id) {
            if (!confirm('Approve this KYC request?')) return;
            
            try {
                const response = await fetch('../api/kyc/approve', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                const result = await response.json();
                
                if (result.success) {
                    loadKYCRequests();
                    loadDashboard();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error approving KYC');
            }
        }

        async function rejectKYC(id) {
            const reason = prompt('Rejection reason:');
            if (!reason) return;
            
            try {
                const response = await fetch('../api/kyc/reject', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, reason })
                });
                const result = await response.json();
                
                if (result.success) {
                    loadKYCRequests();
                    loadDashboard();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error rejecting KYC');
            }
        }

        function getTimeAgo(datetime) {
            const time = Math.floor((Date.now() - new Date(datetime)) / 1000);
            if (time < 60) return time + ' seconds ago';
            if (time < 3600) return Math.floor(time/60) + ' mins ago';
            if (time < 86400) return Math.floor(time/3600) + ' hours ago';
            return Math.floor(time/86400) + ' days ago';
        }

        // Initialize dashboard on load
        loadDashboard();
        loadKYCRequests();
        loadLoans();
        loadTransactions();
        
        // Refresh every 30 seconds
        setInterval(() => {
            loadDashboard();
            loadKYCRequests();
            loadLoans();
            loadTransactions();
        }, 30000);
    </script>
</body>
</html>

