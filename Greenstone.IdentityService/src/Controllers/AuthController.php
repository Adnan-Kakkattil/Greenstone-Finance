<?php
/**
 * Authentication Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\AuthService;
use Greenstone\Middleware\AuthMiddleware;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Login with email/password
     * POST /api/auth/login
     */
    public function login(): void
    {
        $errors = Request::validate([
            'email' => 'required|email',
            'password' => 'required|min:1'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $tokens = $this->authService->login(
                Request::input('email'),
                Request::input('password'),
                Request::input('client_id')
            );

            Response::success($tokens, 'Login successful');
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * OAuth Token Endpoint
     * POST /api/oauth/token
     */
    public function token(): void
    {
        $grantType = Request::input('grant_type');

        try {
            switch ($grantType) {
                case 'authorization_code':
                    $this->handleAuthCodeGrant();
                    break;
                
                case 'client_credentials':
                    $this->handleClientCredentialsGrant();
                    break;
                
                case 'refresh_token':
                    $this->handleRefreshTokenGrant();
                    break;
                
                case 'password':
                    $this->handlePasswordGrant();
                    break;
                
                default:
                    Response::error('Unsupported grant_type', 400);
            }
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * Handle authorization code grant
     */
    private function handleAuthCodeGrant(): void
    {
        $errors = Request::validate([
            'code' => 'required',
            'client_id' => 'required',
            'client_secret' => 'required',
            'redirect_uri' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        $tokens = $this->authService->exchangeAuthCode(
            Request::input('code'),
            Request::input('client_id'),
            Request::input('client_secret'),
            Request::input('redirect_uri')
        );

        Response::json($tokens);
    }

    /**
     * Handle client credentials grant
     */
    private function handleClientCredentialsGrant(): void
    {
        $errors = Request::validate([
            'client_id' => 'required',
            'client_secret' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        $scopes = explode(' ', Request::input('scope', ''));
        $scopes = array_filter($scopes);

        $tokens = $this->authService->clientCredentialsGrant(
            Request::input('client_id'),
            Request::input('client_secret'),
            $scopes
        );

        Response::json($tokens);
    }

    /**
     * Handle refresh token grant
     */
    private function handleRefreshTokenGrant(): void
    {
        $errors = Request::validate([
            'refresh_token' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        $tokens = $this->authService->refreshToken(Request::input('refresh_token'));
        Response::json($tokens);
    }

    /**
     * Handle password grant (Resource Owner Password Credentials)
     */
    private function handlePasswordGrant(): void
    {
        $errors = Request::validate([
            'username' => 'required',
            'password' => 'required',
            'client_id' => 'required',
            'client_secret' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        // First validate client
        $appService = new \Greenstone\Services\ApplicationService();
        $application = $appService->validateCredentials(
            Request::input('client_id'),
            Request::input('client_secret')
        );

        if (!$application) {
            Response::error('Invalid client credentials', 401);
        }

        $tokens = $this->authService->login(
            Request::input('username'),
            Request::input('password'),
            Request::input('client_id')
        );

        Response::json($tokens);
    }

    /**
     * Logout / Revoke token
     * POST /api/auth/logout
     */
    public function logout(): void
    {
        $token = Request::bearerToken();
        
        if ($token) {
            $this->authService->revokeToken($token);
        }

        $refreshToken = Request::input('refresh_token');
        if ($refreshToken) {
            $this->authService->revokeRefreshToken($refreshToken);
        }

        Response::success(null, 'Logged out successfully');
    }

    /**
     * Get current user info
     * GET /api/auth/me
     */
    public function me(): void
    {
        $user = AuthMiddleware::user();
        Response::success($user);
    }

    /**
     * Get user sessions
     * GET /api/auth/sessions
     */
    public function sessions(): void
    {
        $user = AuthMiddleware::user();
        $sessions = $this->authService->getUserSessions($user['id']);
        Response::success($sessions);
    }

    /**
     * Revoke all sessions
     * POST /api/auth/revoke-all
     */
    public function revokeAll(): void
    {
        $user = AuthMiddleware::user();
        $this->authService->revokeAllUserTokens($user['id']);
        Response::success(null, 'All tokens revoked');
    }

    /**
     * OAuth Authorization endpoint (for UI redirect)
     * GET /api/oauth/authorize
     */
    public function authorize(): void
    {
        $errors = Request::validate([
            'client_id' => 'required',
            'redirect_uri' => 'required|url',
            'response_type' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        if (Request::query('response_type') !== 'code') {
            Response::error('Only response_type=code is supported', 400);
        }

        // Validate application
        $appService = new \Greenstone\Services\ApplicationService();
        $application = $appService->getByClientId(Request::query('client_id'));

        if (!$application) {
            Response::error('Invalid client_id', 400);
        }

        // Validate redirect URI
        $redirectUri = Request::query('redirect_uri');
        $allowedUris = $application['redirect_uris'] ?? [];
        
        if (!empty($allowedUris) && !in_array($redirectUri, $allowedUris)) {
            Response::error('Invalid redirect_uri', 400);
        }

        // Return authorization info (frontend will handle the login UI)
        Response::success([
            'application' => [
                'id' => $application['id'],
                'name' => $application['name'],
                'logo_url' => $application['logo_url']
            ],
            'redirect_uri' => $redirectUri,
            'scope' => Request::query('scope', ''),
            'state' => Request::query('state', '')
        ]);
    }

    /**
     * Complete authorization (after user login)
     * POST /api/oauth/authorize
     */
    public function authorizeComplete(): void
    {
        $user = AuthMiddleware::user();
        
        $errors = Request::validate([
            'client_id' => 'required',
            'redirect_uri' => 'required|url'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        $appService = new \Greenstone\Services\ApplicationService();
        $application = $appService->getByClientId(Request::input('client_id'));

        if (!$application) {
            Response::error('Invalid client_id', 400);
        }

        $scopes = explode(' ', Request::input('scope', ''));
        $scopes = array_filter($scopes);

        $code = $this->authService->generateAuthCode(
            $user,
            $application['id'],
            Request::input('redirect_uri'),
            $scopes
        );

        $redirectUri = Request::input('redirect_uri');
        $state = Request::input('state', '');
        
        $params = http_build_query([
            'code' => $code,
            'state' => $state
        ]);

        Response::success([
            'redirect_url' => $redirectUri . '?' . $params,
            'code' => $code
        ]);
    }
}

