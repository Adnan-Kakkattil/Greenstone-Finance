<?php
/**
 * Company Management Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\CompanyService;
use Greenstone\Services\TenantService;

class CompanyController
{
    private CompanyService $service;
    private TenantService $tenantService;

    public function __construct()
    {
        $this->service = new CompanyService();
        $this->tenantService = new TenantService();
    }

    /**
     * List companies for a tenant
     * GET /api/tenants/{tenantId}/companies
     */
    public function index(string $tenantId): void
    {
        $tenant = $this->tenantService->getById($tenantId);
        if (!$tenant) {
            Response::notFound('Tenant not found');
        }

        $page = (int) Request::query('page', 1);
        $perPage = (int) Request::query('per_page', 20);

        $result = $this->service->listByTenant($tenantId, $page, $perPage);
        Response::success($result);
    }

    /**
     * Create new company
     * POST /api/tenants/{tenantId}/companies
     */
    public function store(string $tenantId): void
    {
        $tenant = $this->tenantService->getById($tenantId);
        if (!$tenant) {
            Response::notFound('Tenant not found');
        }

        $errors = Request::validate([
            'name' => 'required|min:2|max:255',
            'code' => 'required|min:1|max:50'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $data = Request::all();
            $data['tenant_id'] = $tenantId;
            
            $company = $this->service->create($data);
            Response::success($company, 'Company created successfully', 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Get single company
     * GET /api/companies/{id}
     */
    public function show(string $id): void
    {
        $company = $this->service->getById($id);
        
        if (!$company) {
            Response::notFound('Company not found');
        }

        $company['stats'] = $this->service->getStats($id);
        Response::success($company);
    }

    /**
     * Update company
     * PUT /api/companies/{id}
     */
    public function update(string $id): void
    {
        $company = $this->service->getById($id);
        
        if (!$company) {
            Response::notFound('Company not found');
        }

        $this->service->update($id, Request::all());
        Response::success($this->service->getById($id), 'Company updated successfully');
    }

    /**
     * Delete company
     * DELETE /api/companies/{id}
     */
    public function destroy(string $id): void
    {
        $company = $this->service->getById($id);
        
        if (!$company) {
            Response::notFound('Company not found');
        }

        $this->service->delete($id);
        Response::success(null, 'Company deleted successfully');
    }
}

