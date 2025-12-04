<?php
/**
 * Greenstone Identity Service - PHP Client
 * 
 * Use this class to integrate the identity service with your PHP applications.
 */

class GreenstoneAuth
{
    private string $baseUrl;
    private string $clientId;
    private string $clientSecret;
    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;

    /**
     * Initialize the auth client
     * 
     * @param string $clientId Your application's client ID
     * @param string $clientSecret Your application's client secret
     * @param string $baseUrl The identity service URL
     */
    public function __construct(
        string $clientId, 
        string $clientSecret, 
        string $baseUrl = 'http://localhost:8000/api'
    ) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Get an access token using client credentials
     * 
     * @param array $scopes Optional scopes to request
     * @return string|null The access token or null on failure
     */
    public function getClientCredentialsToken(array $scopes = []): ?string
    {
        // Return cached token if still valid
        if ($this->accessToken && $this->tokenExpiresAt > time() + 60) {
            return $this->accessToken;
        }

        $response = $this->request('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => implode(' ', $scopes)
        ]);

        if (isset($response['access_token'])) {
            $this->accessToken = $response['access_token'];
            $this->tokenExpiresAt = time() + ($response['expires_in'] ?? 3600);
            return $this->accessToken;
        }

        return null;
    }

    /**
     * Authenticate a user with email and password
     * 
     * @param string $email User's email
     * @param string $password User's password
     * @return array|null Token response or null on failure
     */
    public function login(string $email, string $password): ?array
    {
        $response = $this->request('/oauth/token', [
            'grant_type' => 'password',
            'username' => $email,
            'password' => $password,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret
        ]);

        if (isset($response['access_token'])) {
            return $response;
        }

        return null;
    }

    /**
     * Refresh an access token
     * 
     * @param string $refreshToken The refresh token
     * @return array|null New token response or null on failure
     */
    public function refreshToken(string $refreshToken): ?array
    {
        $response = $this->request('/oauth/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken
        ]);

        if (isset($response['access_token'])) {
            return $response;
        }

        return null;
    }

    /**
     * Validate an access token and get user info
     * 
     * @param string $token The access token to validate
     * @return array|null User info or null if invalid
     */
    public function validateToken(string $token): ?array
    {
        $response = $this->request('/auth/me', [], 'GET', $token);

        if (isset($response['success']) && $response['success']) {
            return $response['data'];
        }

        return null;
    }

    /**
     * Revoke a token
     * 
     * @param string $token The access token to revoke
     * @param string|null $refreshToken Optional refresh token to also revoke
     * @return bool Success status
     */
    public function logout(string $token, ?string $refreshToken = null): bool
    {
        $data = [];
        if ($refreshToken) {
            $data['refresh_token'] = $refreshToken;
        }

        $response = $this->request('/auth/logout', $data, 'POST', $token);
        return isset($response['success']) && $response['success'];
    }

    /**
     * Get the authorization URL for OAuth flow
     * 
     * @param string $redirectUri Your callback URL
     * @param string $state CSRF protection state
     * @param array $scopes Requested scopes
     * @return string The authorization URL
     */
    public function getAuthorizationUrl(string $redirectUri, string $state = '', array $scopes = []): string
    {
        $params = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'state' => $state
        ]);

        return $this->baseUrl . '/oauth/authorize?' . $params;
    }

    /**
     * Exchange an authorization code for tokens
     * 
     * @param string $code The authorization code
     * @param string $redirectUri The same redirect URI used in the authorization request
     * @return array|null Token response or null on failure
     */
    public function exchangeAuthCode(string $code, string $redirectUri): ?array
    {
        $response = $this->request('/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $redirectUri
        ]);

        if (isset($response['access_token'])) {
            return $response;
        }

        return null;
    }

    /**
     * Make a request to the identity service
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @param string $method HTTP method
     * @param string|null $token Bearer token for authentication
     * @return array Response data
     */
    private function request(
        string $endpoint, 
        array $data = [], 
        string $method = 'POST', 
        ?string $token = null
    ): array {
        $url = $this->baseUrl . $endpoint;
        
        $headers = ['Content-Type: application/json'];
        if ($token) {
            $headers[] = "Authorization: Bearer $token";
        }

        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10
        ]);

        if ($method !== 'GET' && !empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['success' => false, 'message' => 'Connection error: ' . $error];
        }

        $decoded = json_decode($response, true);
        
        if ($decoded === null) {
            return ['success' => false, 'message' => 'Invalid response from server'];
        }

        return $decoded;
    }
}

// =============================================================================
// USAGE EXAMPLES
// =============================================================================

/*
// 1. Initialize the client
$auth = new GreenstoneAuth(
    'gs_your_client_id',
    'your_client_secret',
    'http://localhost:8000/api'
);

// 2. Client Credentials Flow (for server-to-server auth)
$token = $auth->getClientCredentialsToken();
if ($token) {
    echo "Got access token: " . substr($token, 0, 20) . "...\n";
}

// 3. Password Grant (for user login)
$result = $auth->login('user@example.com', 'password123');
if ($result) {
    echo "Logged in as: " . $result['user']['email'] . "\n";
    echo "Access Token: " . substr($result['access_token'], 0, 20) . "...\n";
    
    // Save the refresh token for later
    $refreshToken = $result['refresh_token'];
}

// 4. Validate a token
$userInfo = $auth->validateToken($token);
if ($userInfo) {
    echo "Token is valid for: " . $userInfo['email'] . "\n";
}

// 5. Refresh a token
$newTokens = $auth->refreshToken($refreshToken);
if ($newTokens) {
    echo "Token refreshed successfully\n";
}

// 6. OAuth Authorization Code Flow
// Step 1: Redirect user to authorization URL
$authUrl = $auth->getAuthorizationUrl(
    'https://yourapp.com/callback',
    bin2hex(random_bytes(16)), // state for CSRF protection
    ['read', 'write']
);
header("Location: $authUrl");

// Step 2: Handle callback (in your callback handler)
$tokens = $auth->exchangeAuthCode($_GET['code'], 'https://yourapp.com/callback');

// 7. Logout
$auth->logout($accessToken, $refreshToken);
*/

