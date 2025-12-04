<?php
/**
 * Branch Management Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\BranchService;
use Greenstone\Services\CompanyService;

class BranchController
{
    private BranchService $service;
    private CompanyService $companyService;

    public function __construct()
    {
        $this->service = new BranchService();
        $this->companyService = new CompanyService();
    }

    /**
     * List branches for a company
     * GET /api/companies/{companyId}/branches
     */
    public function index(string $companyId): void
    {
        $company = $this->companyService->getById($companyId);
        if (!$company) {
            Response::notFound('Company not found');
        }

        $page = (int) Request::query('page', 1);
        $perPage = (int) Request::query('per_page', 20);

        $result = $this->service->listByCompany($companyId, $page, $perPage);
        Response::success($result);
    }

    /**
     * Create new branch
     * POST /api/companies/{companyId}/branches
     */
    public function store(string $companyId): void
    {
        $company = $this->companyService->getById($companyId);
        if (!$company) {
            Response::notFound('Company not found');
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
            $data['company_id'] = $companyId;
            
            $branch = $this->service->create($data);
            Response::success($branch, 'Branch created successfully', 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Get single branch
     * GET /api/branches/{id}
     */
    public function show(string $id): void
    {
        $branch = $this->service->getById($id);
        
        if (!$branch) {
            Response::notFound('Branch not found');
        }

        $branch['stats'] = $this->service->getStats($id);
        Response::success($branch);
    }

    /**
     * Update branch
     * PUT /api/branches/{id}
     */
    public function update(string $id): void
    {
        $branch = $this->service->getById($id);
        
        if (!$branch) {
            Response::notFound('Branch not found');
        }

        $this->service->update($id, Request::all());
        Response::success($this->service->getById($id), 'Branch updated successfully');
    }

    /**
     * Delete branch
     * DELETE /api/branches/{id}
     */
    public function destroy(string $id): void
    {
        $branch = $this->service->getById($id);
        
        if (!$branch) {
            Response::notFound('Branch not found');
        }

        $this->service->delete($id);
        Response::success(null, 'Branch deleted successfully');
    }
}

