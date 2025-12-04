# Greenstone Identity Service

A multi-tenant identity provider built with PHP and MySQL, supporting OAuth 2.0 authentication flows.

![Dashboard Preview](https://via.placeholder.com/800x400?text=Greenstone+Identity+Service)

## Features

- **Multi-tenant Architecture**: Applications → Tenants → Companies → Branches → Users
- **OAuth 2.0 Support**: Authorization Code, Client Credentials, Password Grant, Refresh Token
- **JWT Tokens**: Secure, stateless authentication with configurable expiration
- **Role-Based Access Control**: Flexible permission system with scoped roles
- **Admin Dashboard**: Modern, responsive UI for managing the identity service
- **Security Features**: Password policies, account lockout, audit logging

## Quick Start

### Prerequisites

- PHP 8.1 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx (or PHP built-in server for development)

### Installation

1. **Clone or download the project**:
   ```bash
   cd "C:\Users\adnan\Desktop\Greenstone Finance"
   ```

2. **Create the database**:
   ```sql
   CREATE DATABASE greenstone_identity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Import the schema**:
   ```bash
   mysql -u root -p greenstone_identity < database/schema.sql
   ```

4. **Configure the application**:
   
   Edit `config/config.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '3306');
   define('DB_NAME', 'gid');
   define('DB_USER', 'root');
   define('DB_PASS', 'Adnan@66202');
   ```

5. **Start the server**:
   ```bash
   php -S localhost:8000 -t public
   ```

6. **Access the admin dashboard**:
   
   Open http://localhost:8000 in your browser
   
   Default credentials:
   - **Email**: `admin@greenstone.local`
   - **Password**: `admin123`

   ⚠️ **Change the default password immediately after first login!**

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      APPLICATION                             │
│  (OAuth Client with client_id & client_secret)              │
├─────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   TENANT 1   │  │   TENANT 2   │  │   TENANT 3   │      │
│  ├──────────────┤  ├──────────────┤  ├──────────────┤      │
│  │ ┌──────────┐ │  │ ┌──────────┐ │  │              │      │
│  │ │ Company  │ │  │ │ Company  │ │  │   ...        │      │
│  │ ├──────────┤ │  │ ├──────────┤ │  │              │      │
│  │ │ Branch 1 │ │  │ │ Branch 1 │ │  │              │      │
│  │ │ Branch 2 │ │  │ │ Branch 2 │ │  │              │      │
│  │ └──────────┘ │  │ └──────────┘ │  │              │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
```

## API Documentation

### Authentication Endpoints

#### Login with Email/Password
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

Response:
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ...",
    "refresh_token": "abc123...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
      "id": "uuid",
      "email": "user@example.com",
      "name": "John Doe"
    }
  }
}
```

#### OAuth Token Endpoint
```http
POST /api/oauth/token
Content-Type: application/json

# Authorization Code Grant
{
  "grant_type": "authorization_code",
  "code": "auth_code_here",
  "client_id": "gs_xxx",
  "client_secret": "secret",
  "redirect_uri": "https://yourapp.com/callback"
}

# Client Credentials Grant
{
  "grant_type": "client_credentials",
  "client_id": "gs_xxx",
  "client_secret": "secret",
  "scope": "read write"
}

# Refresh Token Grant
{
  "grant_type": "refresh_token",
  "refresh_token": "refresh_token_here"
}

# Password Grant
{
  "grant_type": "password",
  "username": "user@example.com",
  "password": "password123",
  "client_id": "gs_xxx",
  "client_secret": "secret"
}
```

#### Get Current User
```http
GET /api/auth/me
Authorization: Bearer {access_token}
```

#### Logout
```http
POST /api/auth/logout
Authorization: Bearer {access_token}

{
  "refresh_token": "optional_refresh_token"
}
```

### Application Management

#### List Applications
```http
GET /api/applications
Authorization: Bearer {access_token}
```

#### Create Application
```http
POST /api/applications
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "My Application",
  "description": "Optional description",
  "redirect_uris": ["https://myapp.com/callback"]
}
```

#### Regenerate Client Secret
```http
POST /api/applications/{id}/regenerate-secret
Authorization: Bearer {access_token}
```

### Tenant Management

#### Create Tenant
```http
POST /api/applications/{app_id}/tenants
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Acme Corporation",
  "slug": "acme",
  "domain": "acme.example.com"
}
```

### Company Management

#### Create Company
```http
POST /api/tenants/{tenant_id}/companies
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Acme Inc",
  "code": "ACME",
  "email": "contact@acme.com",
  "phone": "+1 234 567 890"
}
```

### Branch Management

#### Create Branch
```http
POST /api/companies/{company_id}/branches
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "name": "Main Office",
  "code": "MAIN",
  "is_headquarters": true,
  "address": "123 Main Street"
}
```

### User Management

#### Create User
```http
POST /api/users
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "SecurePass123",
  "first_name": "John",
  "last_name": "Doe",
  "tenant_id": "optional-tenant-uuid"
}
```

#### Create Superuser
```http
POST /api/users/superuser
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "email": "admin@example.com",
  "password": "SecurePass123",
  "first_name": "Admin",
  "last_name": "User"
}
```

## Integrating with Your Application

See the `examples/` directory for integration samples in various languages.

### PHP Example
```php
<?php
class GreenstoneAuth {
    private $baseUrl = 'http://localhost:8000/api';
    private $clientId;
    private $clientSecret;
    
    public function __construct($clientId, $clientSecret) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
    }
    
    public function getAccessToken() {
        $response = $this->request('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret
        ]);
        return $response['access_token'] ?? null;
    }
    
    public function validateToken($token) {
        return $this->request('/auth/me', [], 'GET', $token);
    }
    
    private function request($endpoint, $data = [], $method = 'POST', $token = null) {
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_filter([
                'Content-Type: application/json',
                $token ? "Authorization: Bearer $token" : null
            ]),
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $method !== 'GET' ? json_encode($data) : null
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }
}

// Usage
$auth = new GreenstoneAuth('gs_your_client_id', 'your_client_secret');
$token = $auth->getAccessToken();
```

### JavaScript Example
```javascript
class GreenstoneAuth {
    constructor(clientId, clientSecret, baseUrl = 'http://localhost:8000/api') {
        this.clientId = clientId;
        this.clientSecret = clientSecret;
        this.baseUrl = baseUrl;
    }
    
    async getAccessToken() {
        const response = await fetch(`${this.baseUrl}/oauth/token`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                grant_type: 'client_credentials',
                client_id: this.clientId,
                client_secret: this.clientSecret
            })
        });
        const data = await response.json();
        return data.access_token;
    }
    
    async validateToken(token) {
        const response = await fetch(`${this.baseUrl}/auth/me`, {
            headers: { 'Authorization': `Bearer ${token}` }
        });
        return response.json();
    }
}

// Usage
const auth = new GreenstoneAuth('gs_your_client_id', 'your_client_secret');
const token = await auth.getAccessToken();
```

## Security Best Practices

1. **Change default credentials** immediately after installation
2. **Use HTTPS** in production environments
3. **Keep client secrets secure** - never expose them in client-side code
4. **Set appropriate token lifetimes** based on your security requirements
5. **Enable audit logging** to track authentication events
6. **Use environment variables** for sensitive configuration

## Configuration Options

| Variable | Default | Description |
|----------|---------|-------------|
| `DB_HOST` | localhost | Database host |
| `DB_PORT` | 3306 | Database port |
| `DB_NAME` | greenstone_identity | Database name |
| `JWT_SECRET` | random | Secret key for JWT signing |
| `ACCESS_TOKEN_LIFETIME` | 3600 | Access token expiry (seconds) |
| `REFRESH_TOKEN_LIFETIME` | 604800 | Refresh token expiry (seconds) |
| `PASSWORD_MIN_LENGTH` | 8 | Minimum password length |
| `MAX_LOGIN_ATTEMPTS` | 5 | Failed attempts before lockout |
| `LOCKOUT_DURATION` | 900 | Lockout duration (seconds) |

## Directory Structure

```
├── config/
│   └── config.php          # Application configuration
├── database/
│   └── schema.sql          # Database schema
├── public/
│   ├── index.php           # Entry point
│   └── admin/              # Admin dashboard
├── routes/
│   └── api.php             # API routes
├── src/
│   ├── Controllers/        # API controllers
│   ├── Core/               # Core classes (Database, JWT, Router)
│   ├── Middleware/         # Authentication middleware
│   └── Services/           # Business logic services
├── storage/
│   └── logs/               # Application logs
├── vendor/
│   └── autoload.php        # PSR-4 autoloader
└── examples/               # Integration examples
```

## License

Proprietary - Greenstone Finance

## Support

For support, please contact dev@greenstone.local

