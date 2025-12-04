<?php
/**
 * API Routes
 */

use Greenstone\Core\Router;
use Greenstone\Middleware\AuthMiddleware;
use Greenstone\Controllers\AuthController;
use Greenstone\Controllers\ApplicationController;
use Greenstone\Controllers\TenantController;
use Greenstone\Controllers\CompanyController;
use Greenstone\Controllers\BranchController;
use Greenstone\Controllers\UserController;

// =====================================================
// PUBLIC ROUTES
// =====================================================

// Health check
Router::get('/api/health', function() {
    \Greenstone\Core\Response::success([
        'status' => 'healthy',
        'version' => '1.0.0',
        'timestamp' => date('c')
    ]);
});

// Authentication
Router::post('/api/auth/login', [AuthController::class, 'login']);
Router::post('/api/oauth/token', [AuthController::class, 'token']);
Router::get('/api/oauth/authorize', [AuthController::class, 'authorize']);

// =====================================================
// AUTHENTICATED ROUTES
// =====================================================

// Auth endpoints
Router::get('/api/auth/me', [AuthController::class, 'me'], [[AuthMiddleware::class, 'requireAuth']]);
Router::post('/api/auth/logout', [AuthController::class, 'logout'], [[AuthMiddleware::class, 'requireAuth']]);
Router::get('/api/auth/sessions', [AuthController::class, 'sessions'], [[AuthMiddleware::class, 'requireAuth']]);
Router::post('/api/auth/revoke-all', [AuthController::class, 'revokeAll'], [[AuthMiddleware::class, 'requireAuth']]);
Router::post('/api/oauth/authorize', [AuthController::class, 'authorizeComplete'], [[AuthMiddleware::class, 'requireAuth']]);

// =====================================================
// ADMIN ROUTES (Superuser only)
// =====================================================

// Applications
Router::get('/api/applications', [ApplicationController::class, 'index'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/applications', [ApplicationController::class, 'store'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::get('/api/applications/{id}', [ApplicationController::class, 'show'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/applications/{id}', [ApplicationController::class, 'update'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/applications/{id}', [ApplicationController::class, 'destroy'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/applications/{id}/regenerate-secret', [ApplicationController::class, 'regenerateSecret'], [[AuthMiddleware::class, 'requireSuperuser']]);

// Tenants
Router::get('/api/applications/{appId}/tenants', [TenantController::class, 'index'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/applications/{appId}/tenants', [TenantController::class, 'store'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::get('/api/tenants/{id}', [TenantController::class, 'show'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/tenants/{id}', [TenantController::class, 'update'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/tenants/{id}', [TenantController::class, 'destroy'], [[AuthMiddleware::class, 'requireSuperuser']]);

// Companies
Router::get('/api/tenants/{tenantId}/companies', [CompanyController::class, 'index'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/tenants/{tenantId}/companies', [CompanyController::class, 'store'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::get('/api/companies/{id}', [CompanyController::class, 'show'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/companies/{id}', [CompanyController::class, 'update'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/companies/{id}', [CompanyController::class, 'destroy'], [[AuthMiddleware::class, 'requireSuperuser']]);

// Branches
Router::get('/api/companies/{companyId}/branches', [BranchController::class, 'index'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/companies/{companyId}/branches', [BranchController::class, 'store'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::get('/api/branches/{id}', [BranchController::class, 'show'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/branches/{id}', [BranchController::class, 'update'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/branches/{id}', [BranchController::class, 'destroy'], [[AuthMiddleware::class, 'requireSuperuser']]);

// Users
Router::get('/api/users', [UserController::class, 'index'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/users', [UserController::class, 'store'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/users/superuser', [UserController::class, 'createSuperuser'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::get('/api/users/{id}', [UserController::class, 'show'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/users/{id}', [UserController::class, 'update'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::put('/api/users/{id}/password', [UserController::class, 'updatePassword'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/users/{id}', [UserController::class, 'destroy'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::post('/api/users/{id}/roles', [UserController::class, 'assignRole'], [[AuthMiddleware::class, 'requireSuperuser']]);
Router::delete('/api/users/{id}/roles/{roleId}', [UserController::class, 'removeRole'], [[AuthMiddleware::class, 'requireSuperuser']]);

// =====================================================
// STATIC FILES / ADMIN UI
// =====================================================

// Serve admin dashboard
Router::get('/', function() {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/../public/admin/index.html');
    exit;
});

Router::get('/admin', function() {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/../public/admin/index.html');
    exit;
});

// Serve admin JS
Router::get('/admin/app.js', function() {
    header('Content-Type: application/javascript; charset=utf-8');
    readfile(__DIR__ . '/../public/admin/app.js');
    exit;
});

