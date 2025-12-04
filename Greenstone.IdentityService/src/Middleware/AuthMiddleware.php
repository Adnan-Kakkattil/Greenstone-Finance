<?php
/**
 * Authentication Middleware
 */

namespace Greenstone\Middleware;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\AuthService;

class AuthMiddleware
{
    private static ?array $currentUser = null;
    private static ?array $currentToken = null;

    /**
     * Require valid access token
     */
    public static function requireAuth(): bool
    {
        $token = Request::bearerToken();
        
        if (!$token) {
            Response::unauthorized('Access token required');
            return false;
        }

        $authService = new AuthService();
        $payload = $authService->validateToken($token);
        
        if (!$payload) {
            Response::unauthorized('Invalid or expired token');
            return false;
        }

        self::$currentToken = $payload;

        // Load user if present
        if ($payload['sub']) {
            $userService = new \Greenstone\Services\UserService();
            self::$currentUser = $userService->getById($payload['sub']);
            
            if (!self::$currentUser || !self::$currentUser['is_active']) {
                Response::unauthorized('User not found or inactive');
                return false;
            }
        }

        return true;
    }

    /**
     * Require superuser access
     */
    public static function requireSuperuser(): bool
    {
        if (!self::requireAuth()) {
            return false;
        }

        if (!self::$currentUser || !self::$currentUser['is_superuser']) {
            Response::forbidden('Superuser access required');
            return false;
        }

        return true;
    }

    /**
     * Require specific permission
     */
    public static function requirePermission(string $permission): callable
    {
        return function() use ($permission): bool {
            if (!self::requireAuth()) {
                return false;
            }

            if (self::$currentUser && self::$currentUser['is_superuser']) {
                return true;
            }

            $userService = new \Greenstone\Services\UserService();
            if (!$userService->hasPermission(self::$currentUser['id'], $permission)) {
                Response::forbidden("Permission '$permission' required");
                return false;
            }

            return true;
        };
    }

    /**
     * Get current authenticated user
     */
    public static function user(): ?array
    {
        return self::$currentUser;
    }

    /**
     * Get current token payload
     */
    public static function token(): ?array
    {
        return self::$currentToken;
    }

    /**
     * Optional authentication (doesn't fail if no token)
     */
    public static function optionalAuth(): bool
    {
        $token = Request::bearerToken();
        
        if ($token) {
            $authService = new AuthService();
            $payload = $authService->validateToken($token);
            
            if ($payload) {
                self::$currentToken = $payload;
                
                if ($payload['sub']) {
                    $userService = new \Greenstone\Services\UserService();
                    self::$currentUser = $userService->getById($payload['sub']);
                }
            }
        }

        return true;
    }
}

