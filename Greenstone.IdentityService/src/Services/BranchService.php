<?php
/**
 * Branch Management Service
 */

namespace Greenstone\Services;

use Greenstone\Core\Database;
use PDO;

class BranchService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new branch
     */
    public function create(array $data): array
    {
        $id = Database::generateUUID();

        $stmt = $this->db->prepare("
            INSERT INTO branches (id, company_id, name, code, address, phone, email, is_headquarters, manager_id, settings, is_active)
            VALUES (:id, :company_id, :name, :code, :address, :phone, :email, :is_headquarters, :manager_id, :settings, :is_active)
        ");

        $stmt->execute([
            'id' => $id,
            'company_id' => $data['company_id'],
            'name' => $data['name'],
            'code' => $data['code'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'is_headquarters' => $data['is_headquarters'] ?? 0,
            'manager_id' => $data['manager_id'] ?? null,
            'settings' => json_encode($data['settings'] ?? []),
            'is_active' => $data['is_active'] ?? 1
        ]);

        return $this->getById($id);
    }

    /**
     * Get branch by ID
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, c.name as company_name, c.code as company_code
            FROM branches b
            JOIN companies c ON c.id = b.company_id
            WHERE b.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $branch = $stmt->fetch();

        if ($branch) {
            $branch['settings'] = json_decode($branch['settings'], true) ?? [];
        }

        return $branch ?: null;
    }

    /**
     * List branches for a company
     */
    public function listByCompany(string $companyId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM branches WHERE company_id = :company_id");
        $countStmt->execute(['company_id' => $companyId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT * FROM branches 
            WHERE company_id = :company_id 
            ORDER BY is_headquarters DESC, created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue('company_id', $companyId);
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $branches = $stmt->fetchAll();
        foreach ($branches as &$branch) {
            $branch['settings'] = json_decode($branch['settings'], true) ?? [];
        }

        return [
            'data' => $branches,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Update branch
     */
    public function update(string $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $allowed = ['name', 'code', 'address', 'phone', 'email', 'is_headquarters', 'manager_id', 'is_active'];
        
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

        $sql = "UPDATE branches SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Delete branch
     */
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM branches WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get branch statistics
     */
    public function getStats(string $id): array
    {
        $stats = [];

        // User count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE branch_id = :id");
        $stmt->execute(['id' => $id]);
        $stats['users'] = (int) $stmt->fetchColumn();

        return $stats;
    }
}

