/**
 * Greenstone Identity Service - JavaScript Client
 * 
 * Use this class to integrate the identity service with your JavaScript/Node.js applications.
 */

class GreenstoneAuth {
    /**
     * Initialize the auth client
     * 
     * @param {string} clientId Your application's client ID
     * @param {string} clientSecret Your application's client secret
     * @param {string} baseUrl The identity service URL
     */
    constructor(clientId, clientSecret, baseUrl = 'http://localhost:8000/api') {
        this.clientId = clientId;
        this.clientSecret = clientSecret;
        this.baseUrl = baseUrl.replace(/\/$/, '');
        this.accessToken = null;
        this.tokenExpiresAt = null;
    }

    /**
     * Get an access token using client credentials
     * 
     * @param {string[]} scopes Optional scopes to request
     * @returns {Promise<string|null>} The access token or null on failure
     */
    async getClientCredentialsToken(scopes = []) {
        // Return cached token if still valid
        if (this.accessToken && this.tokenExpiresAt > Date.now() + 60000) {
            return this.accessToken;
        }

        try {
            const response = await this.request('/oauth/token', {
                grant_type: 'client_credentials',
                client_id: this.clientId,
                client_secret: this.clientSecret,
                scope: scopes.join(' ')
            });

            if (response.access_token) {
                this.accessToken = response.access_token;
                this.tokenExpiresAt = Date.now() + (response.expires_in || 3600) * 1000;
                return this.accessToken;
            }
        } catch (error) {
            console.error('Failed to get client credentials token:', error);
        }

        return null;
    }

    /**
     * Authenticate a user with email and password
     * 
     * @param {string} email User's email
     * @param {string} password User's password
     * @returns {Promise<object|null>} Token response or null on failure
     */
    async login(email, password) {
        try {
            const response = await this.request('/oauth/token', {
                grant_type: 'password',
                username: email,
                password: password,
                client_id: this.clientId,
                client_secret: this.clientSecret
            });

            if (response.access_token) {
                return response;
            }
        } catch (error) {
            console.error('Login failed:', error);
        }

        return null;
    }

    /**
     * Refresh an access token
     * 
     * @param {string} refreshToken The refresh token
     * @returns {Promise<object|null>} New token response or null on failure
     */
    async refreshToken(refreshToken) {
        try {
            const response = await this.request('/oauth/token', {
                grant_type: 'refresh_token',
                refresh_token: refreshToken
            });

            if (response.access_token) {
                return response;
            }
        } catch (error) {
            console.error('Token refresh failed:', error);
        }

        return null;
    }

    /**
     * Validate an access token and get user info
     * 
     * @param {string} token The access token to validate
     * @returns {Promise<object|null>} User info or null if invalid
     */
    async validateToken(token) {
        try {
            const response = await this.request('/auth/me', {}, 'GET', token);

            if (response.success) {
                return response.data;
            }
        } catch (error) {
            console.error('Token validation failed:', error);
        }

        return null;
    }

    /**
     * Revoke a token
     * 
     * @param {string} token The access token to revoke
     * @param {string|null} refreshToken Optional refresh token to also revoke
     * @returns {Promise<boolean>} Success status
     */
    async logout(token, refreshToken = null) {
        try {
            const data = {};
            if (refreshToken) {
                data.refresh_token = refreshToken;
            }

            const response = await this.request('/auth/logout', data, 'POST', token);
            return response.success === true;
        } catch (error) {
            console.error('Logout failed:', error);
            return false;
        }
    }

    /**
     * Get the authorization URL for OAuth flow
     * 
     * @param {string} redirectUri Your callback URL
     * @param {string} state CSRF protection state
     * @param {string[]} scopes Requested scopes
     * @returns {string} The authorization URL
     */
    getAuthorizationUrl(redirectUri, state = '', scopes = []) {
        const params = new URLSearchParams({
            client_id: this.clientId,
            redirect_uri: redirectUri,
            response_type: 'code',
            scope: scopes.join(' '),
            state: state
        });

        return `${this.baseUrl}/oauth/authorize?${params.toString()}`;
    }

    /**
     * Exchange an authorization code for tokens
     * 
     * @param {string} code The authorization code
     * @param {string} redirectUri The same redirect URI used in the authorization request
     * @returns {Promise<object|null>} Token response or null on failure
     */
    async exchangeAuthCode(code, redirectUri) {
        try {
            const response = await this.request('/oauth/token', {
                grant_type: 'authorization_code',
                code: code,
                client_id: this.clientId,
                client_secret: this.clientSecret,
                redirect_uri: redirectUri
            });

            if (response.access_token) {
                return response;
            }
        } catch (error) {
            console.error('Auth code exchange failed:', error);
        }

        return null;
    }

    /**
     * Make a request to the identity service
     * 
     * @param {string} endpoint API endpoint
     * @param {object} data Request data
     * @param {string} method HTTP method
     * @param {string|null} token Bearer token for authentication
     * @returns {Promise<object>} Response data
     */
    async request(endpoint, data = {}, method = 'POST', token = null) {
        const url = `${this.baseUrl}${endpoint}`;
        
        const headers = {
            'Content-Type': 'application/json'
        };
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        const options = {
            method,
            headers
        };

        if (method !== 'GET' && Object.keys(data).length > 0) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);
        return response.json();
    }

    /**
     * Generate a random state string for CSRF protection
     * 
     * @param {number} length Length of the state string
     * @returns {string} Random state string
     */
    static generateState(length = 32) {
        const array = new Uint8Array(length / 2);
        crypto.getRandomValues(array);
        return Array.from(array, byte => byte.toString(16).padStart(2, '0')).join('');
    }
}

// Export for different module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = GreenstoneAuth;
}

if (typeof window !== 'undefined') {
    window.GreenstoneAuth = GreenstoneAuth;
}

// =============================================================================
// USAGE EXAMPLES (Browser)
// =============================================================================

/*
<script src="greenstone-auth.js"></script>
<script>
// 1. Initialize the client
const auth = new GreenstoneAuth(
    'gs_your_client_id',
    'your_client_secret',
    'http://localhost:8000/api'
);

// 2. Login a user
async function login(email, password) {
    const result = await auth.login(email, password);
    
    if (result) {
        console.log('Logged in as:', result.user.email);
        
        // Store tokens securely
        sessionStorage.setItem('access_token', result.access_token);
        sessionStorage.setItem('refresh_token', result.refresh_token);
        
        // Redirect to dashboard
        window.location.href = '/dashboard';
    } else {
        alert('Login failed');
    }
}

// 3. Check if user is authenticated
async function checkAuth() {
    const token = sessionStorage.getItem('access_token');
    
    if (!token) {
        return null;
    }
    
    const user = await auth.validateToken(token);
    
    if (!user) {
        // Try to refresh the token
        const refreshToken = sessionStorage.getItem('refresh_token');
        
        if (refreshToken) {
            const newTokens = await auth.refreshToken(refreshToken);
            
            if (newTokens) {
                sessionStorage.setItem('access_token', newTokens.access_token);
                sessionStorage.setItem('refresh_token', newTokens.refresh_token);
                return newTokens.user;
            }
        }
        
        // Token is invalid, clear storage
        sessionStorage.clear();
        return null;
    }
    
    return user;
}

// 4. Logout
async function logout() {
    const token = sessionStorage.getItem('access_token');
    const refreshToken = sessionStorage.getItem('refresh_token');
    
    if (token) {
        await auth.logout(token, refreshToken);
    }
    
    sessionStorage.clear();
    window.location.href = '/login';
}

// 5. OAuth Flow (if using authorization code)
function startOAuthFlow() {
    const state = GreenstoneAuth.generateState();
    sessionStorage.setItem('oauth_state', state);
    
    const authUrl = auth.getAuthorizationUrl(
        window.location.origin + '/callback',
        state,
        ['read', 'write']
    );
    
    window.location.href = authUrl;
}

// Handle OAuth callback
async function handleOAuthCallback() {
    const params = new URLSearchParams(window.location.search);
    const code = params.get('code');
    const state = params.get('state');
    
    // Verify state
    if (state !== sessionStorage.getItem('oauth_state')) {
        alert('Invalid state - possible CSRF attack');
        return;
    }
    
    const tokens = await auth.exchangeAuthCode(
        code,
        window.location.origin + '/callback'
    );
    
    if (tokens) {
        sessionStorage.setItem('access_token', tokens.access_token);
        sessionStorage.setItem('refresh_token', tokens.refresh_token);
        sessionStorage.removeItem('oauth_state');
        window.location.href = '/dashboard';
    }
}
</script>
*/

// =============================================================================
// USAGE EXAMPLES (Node.js)
// =============================================================================

/*
const GreenstoneAuth = require('./greenstone-auth');

// 1. Initialize the client
const auth = new GreenstoneAuth(
    'gs_your_client_id',
    'your_client_secret',
    'http://localhost:8000/api'
);

// 2. Server-to-server authentication
async function getServerToken() {
    const token = await auth.getClientCredentialsToken(['read', 'write']);
    console.log('Server token:', token);
    return token;
}

// 3. Verify incoming tokens in your API
async function authMiddleware(req, res, next) {
    const authHeader = req.headers.authorization;
    
    if (!authHeader || !authHeader.startsWith('Bearer ')) {
        return res.status(401).json({ error: 'No token provided' });
    }
    
    const token = authHeader.substring(7);
    const user = await auth.validateToken(token);
    
    if (!user) {
        return res.status(401).json({ error: 'Invalid token' });
    }
    
    req.user = user;
    next();
}

// Usage with Express
// app.get('/api/protected', authMiddleware, (req, res) => {
//     res.json({ message: 'Hello ' + req.user.email });
// });
*/

