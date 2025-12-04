<?php
/**
 * Application Management Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use Greenstone\Core\JWT;
use PDO;

class ApplicationService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new application
     */
    public function create(array $data): array
    {
        $id = Database::generateUUID();
        $clientId = $this->generateClientId();
        $clientSecret = $this->generateClientSecret();

        $stmt = $this->db->prepare("
            INSERT INTO applications (id, name, description, client_id, client_secret, redirect_uris, allowed_origins, logo_url, is_active, token_lifetime, refresh_token_lifetime)
            VALUES (:id, :name, :description, :client_id, :client_secret, :redirect_uris, :allowed_origins, :logo_url, :is_active, :token_lifetime, :refresh_token_lifetime)
        ");

        $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'client_id' => $clientId,
            'client_secret' => password_hash($clientSecret, PASSWORD_BCRYPT),
            'redirect_uris' => json_encode($data['redirect_uris'] ?? []),
            'allowed_origins' => json_encode($data['allowed_origins'] ?? []),
            'logo_url' => $data['logo_url'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
            'token_lifetime' => $data['token_lifetime'] ?? ACCESS_TOKEN_LIFETIME,
            'refresh_token_lifetime' => $data['refresh_token_lifetime'] ?? REFRESH_TOKEN_LIFETIME
        ]);

        return [
            'id' => $id,
            'client_id' => $clientId,
            'client_secret' => $clientSecret, // Only returned once!
            'name' => $data['name']
        ];
    }

    /**
     * Get application by ID
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM applications WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $app = $stmt->fetch();

        if ($app) {
            $app['redirect_uris'] = json_decode($app['redirect_uris'], true) ?? [];
            $app['allowed_origins'] = json_decode($app['allowed_origins'], true) ?? [];
            unset($app['client_secret']); // Never expose secret
        }

        return $app ?: null;
    }

    /**
     * Get application by client ID
     */
    public function getByClientId(string $clientId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM applications WHERE client_id = :client_id AND is_active = 1");
        $stmt->execute(['client_id' => $clientId]);
        $app = $stmt->fetch();

        if ($app) {
            $app['redirect_uris'] = json_decode($app['redirect_uris'], true) ?? [];
            $app['allowed_origins'] = json_decode($app['allowed_origins'], true) ?? [];
        }

        return $app ?: null;
    }

    /**
     * Validate client credentials
     */
    public function validateCredentials(string $clientId, string $clientSecret): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM applications WHERE client_id = :client_id AND is_active = 1");
        $stmt->execute(['client_id' => $clientId]);
        $app = $stmt->fetch();

        if (!$app || !password_verify($clientSecret, $app['client_secret'])) {
            return null;
        }

        unset($app['client_secret']);
        return $app;
    }

    /**
     * List all applications
     */
    public function list(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->query("SELECT COUNT(*) FROM applications");
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT id, name, description, client_id, logo_url, is_active, created_at, updated_at 
            FROM applications 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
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
     * Update application
     */
    public function update(string $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $allowed = ['name', 'description', 'logo_url', 'is_active', 'token_lifetime', 'refresh_token_lifetime'];
        
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (isset($data['redirect_uris'])) {
            $fields[] = "redirect_uris = :redirect_uris";
            $params['redirect_uris'] = json_encode($data['redirect_uris']);
        }

        if (isset($data['allowed_origins'])) {
            $fields[] = "allowed_origins = :allowed_origins";
            $params['allowed_origins'] = json_encode($data['allowed_origins']);
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE applications SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Delete application
     */
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM applications WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Regenerate client secret
     */
    public function regenerateSecret(string $id): ?string
    {
        $newSecret = $this->generateClientSecret();
        
        $stmt = $this->db->prepare("UPDATE applications SET client_secret = :secret WHERE id = :id");
        $result = $stmt->execute([
            'id' => $id,
            'secret' => password_hash($newSecret, PASSWORD_BCRYPT)
        ]);

        return $result ? $newSecret : null;
    }

    /**
     * Generate client ID
     */
    private function generateClientId(): string
    {
        return 'gs_' . bin2hex(random_bytes(16));
    }

    /**
     * Generate client secret
     */
    private function generateClientSecret(): string
    {
        return bin2hex(random_bytes(32));
    }
}

