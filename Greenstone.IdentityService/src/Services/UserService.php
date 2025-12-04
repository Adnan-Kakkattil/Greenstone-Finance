<?php
/**
 * User Management Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use Greenstone\Core\Request;
use PDO;

class UserService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new user
     */
    public function create(array $data): array
    {
        $id = Database::generateUUID();

        // Validate password
        $passwordError = $this->validatePassword($data['password'] ?? '');
        if ($passwordError) {
            throw new \InvalidArgumentException($passwordError);
        }

        $stmt = $this->db->prepare("
            INSERT INTO users (id, application_id, tenant_id, company_id, branch_id, email, username, password_hash, first_name, last_name, phone, avatar_url, is_superuser, is_active, is_verified, metadata)
            VALUES (:id, :application_id, :tenant_id, :company_id, :branch_id, :email, :username, :password_hash, :first_name, :last_name, :phone, :avatar_url, :is_superuser, :is_active, :is_verified, :metadata)
        ");

        // Convert empty strings to null for optional unique fields
        $username = !empty($data['username']) ? $data['username'] : null;
        $firstName = !empty($data['first_name']) ? $data['first_name'] : null;
        $lastName = !empty($data['last_name']) ? $data['last_name'] : null;
        
        $stmt->execute([
            'id' => $id,
            'application_id' => $data['application_id'] ?? null,
            'tenant_id' => $data['tenant_id'] ?? null,
            'company_id' => $data['company_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'email' => $data['email'],
            'username' => $username,
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => !empty($data['phone']) ? $data['phone'] : null,
            'avatar_url' => !empty($data['avatar_url']) ? $data['avatar_url'] : null,
            'is_superuser' => $data['is_superuser'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
            'is_verified' => $data['is_verified'] ?? 0,
            'metadata' => json_encode($data['metadata'] ?? [])
        ]);

        // Assign default role if provided
        if (!empty($data['role_id'])) {
            $this->assignRole($id, $data['role_id'], $data['scope_type'] ?? 'global', $data['scope_id'] ?? null);
        }

        return $this->getById($id);
    }

    /**
     * Get user by ID
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT u.*, 
                   a.name as application_name,
                   t.name as tenant_name,
                   c.name as company_name,
                   b.name as branch_name
            FROM users u
            LEFT JOIN applications a ON a.id = u.application_id
            LEFT JOIN tenants t ON t.id = u.tenant_id
            LEFT JOIN companies c ON c.id = u.company_id
            LEFT JOIN branches b ON b.id = u.branch_id
            WHERE u.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if ($user) {
            unset($user['password_hash'], $user['two_factor_secret']);
            $user['metadata'] = json_decode($user['metadata'], true) ?? [];
            $user['roles'] = $this->getUserRoles($id);
        }

        return $user ?: null;
    }

    /**
     * Get user by email
     */
    public function getByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Authenticate user with credentials
     */
    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->getByEmail($email);

        if (!$user) {
            return null;
        }

        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            throw new \Exception('Account is temporarily locked. Please try again later.');
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->recordFailedLogin($user['id']);
            return null;
        }

        // Check if account is active
        if (!$user['is_active']) {
            throw new \Exception('Account is disabled. Please contact administrator.');
        }

        // Reset failed attempts and update last login
        $this->recordSuccessfulLogin($user['id']);

        return $this->getById($user['id']);
    }

    /**
     * Record failed login attempt
     */
    private function recordFailedLogin(string $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = failed_login_attempts + 1,
                locked_until = CASE 
                    WHEN failed_login_attempts >= :max_attempts - 1 
                    THEN DATE_ADD(NOW(), INTERVAL :lockout_duration SECOND)
                    ELSE NULL 
                END
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $userId,
            'max_attempts' => MAX_LOGIN_ATTEMPTS,
            'lockout_duration' => LOCKOUT_DURATION
        ]);
    }

    /**
     * Record successful login
     */
    private function recordSuccessfulLogin(string $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = 0,
                locked_until = NULL,
                last_login_at = NOW(),
                last_login_ip = :ip
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $userId,
            'ip' => Request::ip()
        ]);
    }

    /**
     * List users
     */
    public function list(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        if (!empty($filters['application_id'])) {
            $where[] = "u.application_id = :application_id";
            $params['application_id'] = $filters['application_id'];
        }

        if (!empty($filters['tenant_id'])) {
            $where[] = "u.tenant_id = :tenant_id";
            $params['tenant_id'] = $filters['tenant_id'];
        }

        if (!empty($filters['company_id'])) {
            $where[] = "u.company_id = :company_id";
            $params['company_id'] = $filters['company_id'];
        }

        if (!empty($filters['branch_id'])) {
            $where[] = "u.branch_id = :branch_id";
            $params['branch_id'] = $filters['branch_id'];
        }

        if (isset($filters['is_active'])) {
            $where[] = "u.is_active = :is_active";
            $params['is_active'] = $filters['is_active'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(u.email LIKE :search OR u.username LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search)";
            $params['search'] = "%{$filters['search']}%";
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Count
        $countSql = "SELECT COUNT(*) FROM users u $whereClause";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Data
        $sql = "
            SELECT u.id, u.email, u.username, u.first_name, u.last_name, u.phone, u.avatar_url,
                   u.is_superuser, u.is_active, u.is_verified, u.last_login_at, u.created_at,
                   t.name as tenant_name, c.name as company_name, b.name as branch_name
            FROM users u
            LEFT JOIN tenants t ON t.id = u.tenant_id
            LEFT JOIN companies c ON c.id = u.company_id
            LEFT JOIN branches b ON b.id = u.branch_id
            $whereClause
            ORDER BY u.created_at DESC
            LIMIT :limit OFFSET :offset
        ";
        
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Update user
     */
    public function update(string $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $allowed = ['email', 'username', 'first_name', 'last_name', 'phone', 'avatar_url', 
                    'is_superuser', 'is_active', 'is_verified', 'application_id', 'tenant_id', 
                    'company_id', 'branch_id'];
        
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (isset($data['metadata'])) {
            $fields[] = "metadata = :metadata";
            $params['metadata'] = json_encode($data['metadata']);
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Update user password
     */
    public function updatePassword(string $id, string $newPassword): bool
    {
        $passwordError = $this->validatePassword($newPassword);
        if ($passwordError) {
            throw new \InvalidArgumentException($passwordError);
        }

        $stmt = $this->db->prepare("
            UPDATE users 
            SET password_hash = :password_hash, password_changed_at = NOW() 
            WHERE id = :id
        ");
        
        return $stmt->execute([
            'id' => $id,
            'password_hash' => password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12])
        ]);
    }

    /**
     * Delete user
     */
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Assign role to user
     */
    public function assignRole(string $userId, string $roleId, string $scopeType = 'global', ?string $scopeId = null): bool
    {
        $id = Database::generateUUID();
        
        $stmt = $this->db->prepare("
            INSERT INTO user_roles (id, user_id, role_id, scope_type, scope_id)
            VALUES (:id, :user_id, :role_id, :scope_type, :scope_id)
            ON DUPLICATE KEY UPDATE role_id = role_id
        ");
        
        return $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'role_id' => $roleId,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId
        ]);
    }

    /**
     * Remove role from user
     */
    public function removeRole(string $userId, string $roleId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM user_roles WHERE user_id = :user_id AND role_id = :role_id");
        return $stmt->execute(['user_id' => $userId, 'role_id' => $roleId]);
    }

    /**
     * Get user roles
     */
    public function getUserRoles(string $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, ur.scope_type, ur.scope_id
            FROM user_roles ur
            JOIN roles r ON r.id = ur.role_id
            WHERE ur.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        
        $roles = $stmt->fetchAll();
        foreach ($roles as &$role) {
            $role['permissions'] = json_decode($role['permissions'], true) ?? [];
        }
        
        return $roles;
    }

    /**
     * Check if user has permission
     */
    public function hasPermission(string $userId, string $permission): bool
    {
        $roles = $this->getUserRoles($userId);
        
        foreach ($roles as $role) {
            if (in_array('*', $role['permissions'])) {
                return true;
            }
            if (in_array($permission, $role['permissions'])) {
                return true;
            }
            // Check wildcard permissions (e.g., "users.*")
            foreach ($role['permissions'] as $perm) {
                if (str_ends_with($perm, '.*')) {
                    $prefix = substr($perm, 0, -1);
                    if (str_starts_with($permission, $prefix)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Validate password against policy
     */
    private function validatePassword(string $password): ?string
    {
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            return "Password must be at least " . PASSWORD_MIN_LENGTH . " characters";
        }

        if (PASSWORD_REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter";
        }

        if (PASSWORD_REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
            return "Password must contain at least one lowercase letter";
        }

        if (PASSWORD_REQUIRE_NUMBER && !preg_match('/[0-9]/', $password)) {
            return "Password must contain at least one number";
        }

        if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            return "Password must contain at least one special character";
        }

        return null;
    }

    /**
     * Create superuser
     */
    public function createSuperuser(array $data): array
    {
        $data['is_superuser'] = 1;
        $data['is_verified'] = 1;
        return $this->create($data);
    }
}

