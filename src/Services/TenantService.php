<?php
/**
 * Tenant Management Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use PDO;

class TenantService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new tenant
     */
    public function create(array $data): array
    {
        $id = Database::generateUUID();
        $slug = $data['slug'] ?? $this->generateSlug($data['name']);

        $stmt = $this->db->prepare("
            INSERT INTO tenants (id, application_id, name, slug, domain, settings, is_active)
            VALUES (:id, :application_id, :name, :slug, :domain, :settings, :is_active)
        ");

        $stmt->execute([
            'id' => $id,
            'application_id' => $data['application_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'domain' => $data['domain'] ?? null,
            'settings' => json_encode($data['settings'] ?? []),
            'is_active' => $data['is_active'] ?? 1
        ]);

        return $this->getById($id);
    }

    /**
     * Get tenant by ID
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM tenants WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $tenant = $stmt->fetch();

        if ($tenant) {
            $tenant['settings'] = json_decode($tenant['settings'], true) ?? [];
        }

        return $tenant ?: null;
    }

    /**
     * Get tenant by slug within an application
     */
    public function getBySlug(string $applicationId, string $slug): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM tenants 
            WHERE application_id = :application_id AND slug = :slug AND is_active = 1
        ");
        $stmt->execute(['application_id' => $applicationId, 'slug' => $slug]);
        $tenant = $stmt->fetch();

        if ($tenant) {
            $tenant['settings'] = json_decode($tenant['settings'], true) ?? [];
        }

        return $tenant ?: null;
    }

    /**
     * List tenants for an application
     */
    public function listByApplication(string $applicationId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tenants WHERE application_id = :app_id");
        $countStmt->execute(['app_id' => $applicationId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT * FROM tenants 
            WHERE application_id = :app_id 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue('app_id', $applicationId);
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $tenants = $stmt->fetchAll();
        foreach ($tenants as &$tenant) {
            $tenant['settings'] = json_decode($tenant['settings'], true) ?? [];
        }

        return [
            'data' => $tenants,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Update tenant
     */
    public function update(string $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $allowed = ['name', 'slug', 'domain', 'is_active'];
        
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (isset($data['settings'])) {
            $fields[] = "settings = :settings";
            $params['settings'] = json_encode($data['settings']);
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE tenants SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Delete tenant
     */
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM tenants WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Generate URL-friendly slug
     */
    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }

    /**
     * Get tenant statistics
     */
    public function getStats(string $id): array
    {
        $stats = [];

        // Company count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM companies WHERE tenant_id = :id");
        $stmt->execute(['id' => $id]);
        $stats['companies'] = (int) $stmt->fetchColumn();

        // User count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = :id");
        $stmt->execute(['id' => $id]);
        $stats['users'] = (int) $stmt->fetchColumn();

        return $stats;
    }
}

