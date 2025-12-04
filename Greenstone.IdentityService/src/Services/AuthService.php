<?php
/**
 * Authentication & OAuth Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use Greenstone\Core\JWT;
use Greenstone\Core\Request;
use PDO;

class AuthService
{
    private PDO $db;
    private UserService $userService;
    private ApplicationService $appService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->userService = new UserService();
        $this->appService = new ApplicationService();
    }

    /**
     * Login and generate tokens
     */
    public function login(string $email, string $password, ?string $clientId = null): array
    {
        $user = $this->userService->authenticate($email, $password);
        
        if (!$user) {
            throw new \Exception('Invalid credentials');
        }

        // Get application if client ID provided
        $application = null;
        if ($clientId) {
            $application = $this->appService->getByClientId($clientId);
        }

        return $this->generateTokens($user, $application);
    }

    /**
     * OAuth Authorization Code Flow - Generate code
     */
    public function generateAuthCode(array $user, string $applicationId, string $redirectUri, array $scopes = []): string
    {
        $code = JWT::generateToken(32);
        $id = Database::generateUUID();

        $stmt = $this->db->prepare("
            INSERT INTO authorization_codes (id, user_id, application_id, code, redirect_uri, scopes, expires_at)
            VALUES (:id, :user_id, :application_id, :code, :redirect_uri, :scopes, :expires_at)
        ");

        $stmt->execute([
            'id' => $id,
            'user_id' => $user['id'],
            'application_id' => $applicationId,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'scopes' => json_encode($scopes),
            'expires_at' => date('Y-m-d H:i:s', time() + AUTH_CODE_LIFETIME)
        ]);

        return $code;
    }

    /**
     * Exchange authorization code for tokens
     */
    public function exchangeAuthCode(string $code, string $clientId, string $clientSecret, string $redirectUri): array
    {
        // Validate client credentials
        $application = $this->appService->validateCredentials($clientId, $clientSecret);
        if (!$application) {
            throw new \Exception('Invalid client credentials');
        }

        // Find authorization code
        $stmt = $this->db->prepare("
            SELECT ac.*, u.id as user_id
            FROM authorization_codes ac
            JOIN users u ON u.id = ac.user_id
            WHERE ac.code = :code 
              AND ac.application_id = :application_id 
              AND ac.redirect_uri = :redirect_uri
              AND ac.used = 0 
              AND ac.expires_at > :now
        ");
        $stmt->execute([
            'code' => $code,
            'application_id' => $application['id'],
            'redirect_uri' => $redirectUri,
            'now' => date('Y-m-d H:i:s')
        ]);
        
        $authCode = $stmt->fetch();
        
        if (!$authCode) {
            throw new \Exception('Invalid or expired authorization code');
        }

        // Mark code as used
        $stmt = $this->db->prepare("UPDATE authorization_codes SET used = 1 WHERE id = :id");
        $stmt->execute(['id' => $authCode['id']]);

        // Get user and generate tokens
        $user = $this->userService->getById($authCode['user_id']);
        
        return $this->generateTokens($user, $application, json_decode($authCode['scopes'], true) ?? []);
    }

    /**
     * Client Credentials Flow
     */
    public function clientCredentialsGrant(string $clientId, string $clientSecret, array $scopes = []): array
    {
        $application = $this->appService->validateCredentials($clientId, $clientSecret);
        
        if (!$application) {
            throw new \Exception('Invalid client credentials');
        }

        return $this->generateTokens(null, $application, $scopes);
    }

    /**
     * Refresh access token
     */
    public function refreshToken(string $refreshToken): array
    {
        $tokenHash = JWT::hashToken($refreshToken);

        $stmt = $this->db->prepare("
            SELECT rt.*, at.user_id, at.application_id, at.scopes
            FROM refresh_tokens rt
            JOIN access_tokens at ON at.id = rt.access_token_id
            WHERE rt.token_hash = :token_hash 
              AND rt.revoked = 0 
              AND rt.expires_at > :now
        ");
        $stmt->execute(['token_hash' => $tokenHash, 'now' => date('Y-m-d H:i:s')]);
        
        $token = $stmt->fetch();
        
        if (!$token) {
            throw new \Exception('Invalid or expired refresh token');
        }

        // Revoke old tokens
        $this->revokeRefreshToken($refreshToken);

        // Get user and application
        $user = $token['user_id'] ? $this->userService->getById($token['user_id']) : null;
        $application = $this->appService->getById($token['application_id']);

        return $this->generateTokens($user, $application, json_decode($token['scopes'], true) ?? []);
    }

    /**
     * Generate access and refresh tokens
     */
    private function generateTokens(?array $user, ?array $application, array $scopes = []): array
    {
        $tokenLifetime = $application['token_lifetime'] ?? ACCESS_TOKEN_LIFETIME;
        $refreshLifetime = $application['refresh_token_lifetime'] ?? REFRESH_TOKEN_LIFETIME;

        // Build JWT payload
        $payload = [
            'sub' => $user['id'] ?? null,
            'app' => $application['id'] ?? null,
            'client_id' => $application['client_id'] ?? null,
            'scopes' => $scopes,
            'type' => 'access_token'
        ];

        if ($user) {
            $payload['email'] = $user['email'];
            $payload['name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            $payload['tenant_id'] = $user['tenant_id'] ?? null;
            $payload['company_id'] = $user['company_id'] ?? null;
            $payload['branch_id'] = $user['branch_id'] ?? null;
            $payload['is_superuser'] = (bool) $user['is_superuser'];
        }

        // Generate tokens
        $accessToken = JWT::encode($payload, $tokenLifetime);
        $refreshToken = JWT::generateToken(64);

        // Store access token
        $accessTokenId = Database::generateUUID();
        $stmt = $this->db->prepare("
            INSERT INTO access_tokens (id, user_id, application_id, token, token_hash, scopes, expires_at)
            VALUES (:id, :user_id, :application_id, :token, :token_hash, :scopes, :expires_at)
        ");
        $stmt->execute([
            'id' => $accessTokenId,
            'user_id' => $user['id'] ?? null,
            'application_id' => $application['id'] ?? null,
            'token' => $accessToken,
            'token_hash' => JWT::hashToken($accessToken),
            'scopes' => json_encode($scopes),
            'expires_at' => date('Y-m-d H:i:s', time() + $tokenLifetime)
        ]);

        // Store refresh token
        $refreshTokenId = Database::generateUUID();
        $stmt = $this->db->prepare("
            INSERT INTO refresh_tokens (id, access_token_id, token, token_hash, expires_at)
            VALUES (:id, :access_token_id, :token, :token_hash, :expires_at)
        ");
        $stmt->execute([
            'id' => $refreshTokenId,
            'access_token_id' => $accessTokenId,
            'token' => $refreshToken,
            'token_hash' => JWT::hashToken($refreshToken),
            'expires_at' => date('Y-m-d H:i:s', time() + $refreshLifetime)
        ]);

        // Log audit
        $this->logAudit($user['id'] ?? null, $application['id'] ?? null, 'token_issued');

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $tokenLifetime,
            'scope' => implode(' ', $scopes),
            'user' => $user ? [
                'id' => $user['id'],
                'email' => $user['email'],
                'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
                'is_superuser' => (bool) $user['is_superuser']
            ] : null
        ];
    }

    /**
     * Validate access token
     */
    public function validateToken(string $token): ?array
    {
        // Verify JWT
        $payload = JWT::decode($token);
        
        if (!$payload) {
            return null;
        }

        // Check if token is revoked
        $tokenHash = JWT::hashToken($token);
        $stmt = $this->db->prepare("
            SELECT * FROM access_tokens 
            WHERE token_hash = :token_hash AND revoked = 0 AND expires_at > :now
        ");
        $stmt->execute([
            'token_hash' => $tokenHash,
            'now' => date('Y-m-d H:i:s')
        ]);
        
        if (!$stmt->fetch()) {
            return null;
        }

        return $payload;
    }

    /**
     * Revoke access token
     */
    public function revokeToken(string $token): bool
    {
        $tokenHash = JWT::hashToken($token);
        
        $stmt = $this->db->prepare("UPDATE access_tokens SET revoked = 1 WHERE token_hash = :token_hash");
        return $stmt->execute(['token_hash' => $tokenHash]);
    }

    /**
     * Revoke refresh token
     */
    public function revokeRefreshToken(string $token): bool
    {
        $tokenHash = JWT::hashToken($token);
        
        $stmt = $this->db->prepare("UPDATE refresh_tokens SET revoked = 1 WHERE token_hash = :token_hash");
        return $stmt->execute(['token_hash' => $tokenHash]);
    }

    /**
     * Revoke all user tokens
     */
    public function revokeAllUserTokens(string $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE access_tokens SET revoked = 1 WHERE user_id = :user_id");
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Create session
     */
    public function createSession(string $userId): string
    {
        $token = JWT::generateToken(64);
        $id = Database::generateUUID();

        $stmt = $this->db->prepare("
            INSERT INTO sessions (id, user_id, token, ip_address, user_agent, expires_at)
            VALUES (:id, :user_id, :token, :ip_address, :user_agent, :expires_at)
        ");

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'token' => $token,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'expires_at' => date('Y-m-d H:i:s', time() + SESSION_LIFETIME)
        ]);

        return $token;
    }

    /**
     * Validate session
     */
    public function validateSession(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT s.*, u.*
            FROM sessions s
            JOIN users u ON u.id = s.user_id
            WHERE s.token = :token AND s.expires_at > :now
        ");
        $stmt->execute(['token' => $token, 'now' => date('Y-m-d H:i:s')]);
        
        $session = $stmt->fetch();
        
        if (!$session || !$session['is_active']) {
            return null;
        }

        // Update last activity
        $stmt = $this->db->prepare("UPDATE sessions SET last_activity = :now WHERE token = :token");
        $stmt->execute(['token' => $token, 'now' => date('Y-m-d H:i:s')]);

        unset($session['password_hash'], $session['two_factor_secret']);
        return $session;
    }

    /**
     * Destroy session
     */
    public function destroySession(string $token): bool
    {
        $stmt = $this->db->prepare("DELETE FROM sessions WHERE token = :token");
        return $stmt->execute(['token' => $token]);
    }

    /**
     * Log audit event
     */
    private function logAudit(?string $userId, ?string $applicationId, string $action, array $data = []): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (id, user_id, application_id, action, ip_address, user_agent, new_values)
            VALUES (:id, :user_id, :application_id, :action, :ip_address, :user_agent, :new_values)
        ");
        $stmt->execute([
            'id' => Database::generateUUID(),
            'user_id' => $userId,
            'application_id' => $applicationId,
            'action' => $action,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'new_values' => json_encode($data)
        ]);
    }

    /**
     * Get user's active sessions
     */
    public function getUserSessions(string $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, ip_address, user_agent, last_activity, created_at
            FROM sessions 
            WHERE user_id = :user_id AND expires_at > :now
            ORDER BY last_activity DESC
        ");
        $stmt->execute(['user_id' => $userId, 'now' => date('Y-m-d H:i:s')]);
        return $stmt->fetchAll();
    }
}

