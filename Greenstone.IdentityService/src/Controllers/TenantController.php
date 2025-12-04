<?php
/**
 * Tenant Management Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\TenantService;
use Greenstone\Services\ApplicationService;

class TenantController
{
    private TenantService $service;
    private ApplicationService $appService;

    public function __construct()
    {
        $this->service = new TenantService();
        $this->appService = new ApplicationService();
    }

    /**
     * List tenants for an application
     * GET /api/applications/{appId}/tenants
     */
    public function index(string $appId): void
    {
        $application = $this->appService->getById($appId);
        if (!$application) {
            Response::notFound('Application not found');
        }

        $page = (int) Request::query('page', 1);
        $perPage = (int) Request::query('per_page', 20);

        $result = $this->service->listByApplication($appId, $page, $perPage);
        Response::success($result);
    }

    /**
     * Create new tenant
     * POST /api/applications/{appId}/tenants
     */
    public function store(string $appId): void
    {
        $application = $this->appService->getById($appId);
        if (!$application) {
            Response::notFound('Application not found');
        }

        $errors = Request::validate([
            'name' => 'required|min:2|max:255'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $data = Request::all();
            $data['application_id'] = $appId;
            
            $tenant = $this->service->create($data);
            Response::success($tenant, 'Tenant created successfully', 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Get single tenant
     * GET /api/tenants/{id}
     */
    public function show(string $id): void
    {
        $tenant = $this->service->getById($id);
        
        if (!$tenant) {
            Response::notFound('Tenant not found');
        }

        $tenant['stats'] = $this->service->getStats($id);
        Response::success($tenant);
    }

    /**
     * Update tenant
     * PUT /api/tenants/{id}
     */
    public function update(string $id): void
    {
        $tenant = $this->service->getById($id);
        
        if (!$tenant) {
            Response::notFound('Tenant not found');
        }

        $this->service->update($id, Request::all());
        Response::success($this->service->getById($id), 'Tenant updated successfully');
    }

    /**
     * Delete tenant
     * DELETE /api/tenants/{id}
     */
    public function destroy(string $id): void
    {
        $tenant = $this->service->getById($id);
        
        if (!$tenant) {
            Response::notFound('Tenant not found');
        }

        $this->service->delete($id);
        Response::success(null, 'Tenant deleted successfully');
    }
}

