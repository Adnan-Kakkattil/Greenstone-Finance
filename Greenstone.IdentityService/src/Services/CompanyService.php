<?php
/**
 * Company Management Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use PDO;

class CompanyService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new company
     */
    public function create(array $data): array
    {
        $id = Database::generateUUID();

        $stmt = $this->db->prepare("
            INSERT INTO companies (id, tenant_id, name, code, address, phone, email, website, logo_url, tax_id, registration_number, settings, is_active)
            VALUES (:id, :tenant_id, :name, :code, :address, :phone, :email, :website, :logo_url, :tax_id, :registration_number, :settings, :is_active)
        ");

        $stmt->execute([
            'id' => $id,
            'tenant_id' => $data['tenant_id'],
            'name' => $data['name'],
            'code' => $data['code'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'logo_url' => $data['logo_url'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'registration_number' => $data['registration_number'] ?? null,
            'settings' => json_encode($data['settings'] ?? []),
            'is_active' => $data['is_active'] ?? 1
        ]);

        return $this->getById($id);
    }

    /**
     * Get company by ID
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, t.name as tenant_name, t.slug as tenant_slug
            FROM companies c
            JOIN tenants t ON t.id = c.tenant_id
            WHERE c.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $company = $stmt->fetch();

        if ($company) {
            $company['settings'] = json_decode($company['settings'], true) ?? [];
        }

        return $company ?: null;
    }

    /**
     * List companies for a tenant
     */
    public function listByTenant(string $tenantId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM companies WHERE tenant_id = :tenant_id");
        $countStmt->execute(['tenant_id' => $tenantId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT * FROM companies 
            WHERE tenant_id = :tenant_id 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue('tenant_id', $tenantId);
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $companies = $stmt->fetchAll();
        foreach ($companies as &$company) {
            $company['settings'] = json_decode($company['settings'], true) ?? [];
        }

        return [
            'data' => $companies,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Update company
     */
    public function update(string $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $allowed = ['name', 'code', 'address', 'phone', 'email', 'website', 'logo_url', 'tax_id', 'registration_number', 'is_active'];
        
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

        $sql = "UPDATE companies SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Delete company
     */
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM companies WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get company statistics
     */
    public function getStats(string $id): array
    {
        $stats = [];

        // Branch count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM branches WHERE company_id = :id");
        $stmt->execute(['id' => $id]);
        $stats['branches'] = (int) $stmt->fetchColumn();

        // User count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE company_id = :id");
        $stmt->execute(['id' => $id]);
        $stats['users'] = (int) $stmt->fetchColumn();

        return $stats;
    }
}

