<?php
/**
 * Application Management Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\ApplicationService;

class ApplicationController
{
    private ApplicationService $service;

    public function __construct()
    {
        $this->service = new ApplicationService();
    }

    /**
     * List all applications
     * GET /api/applications
     */
    public function index(): void
    {
        $page = (int) Request::query('page', 1);
        $perPage = (int) Request::query('per_page', 20);

        $result = $this->service->list($page, $perPage);
        Response::success($result);
    }

    /**
     * Create new application
     * POST /api/applications
     */
    public function store(): void
    {
        $errors = Request::validate([
            'name' => 'required|min:2|max:255'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $application = $this->service->create(Request::all());
            Response::success($application, 'Application created successfully', 201);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Get single application
     * GET /api/applications/{id}
     */
    public function show(string $id): void
    {
        $application = $this->service->getById($id);
        
        if (!$application) {
            Response::notFound('Application not found');
        }

        Response::success($application);
    }

    /**
     * Update application
     * PUT /api/applications/{id}
     */
    public function update(string $id): void
    {
        $application = $this->service->getById($id);
        
        if (!$application) {
            Response::notFound('Application not found');
        }

        $this->service->update($id, Request::all());
        Response::success($this->service->getById($id), 'Application updated successfully');
    }

    /**
     * Delete application
     * DELETE /api/applications/{id}
     */
    public function destroy(string $id): void
    {
        $application = $this->service->getById($id);
        
        if (!$application) {
            Response::notFound('Application not found');
        }

        $this->service->delete($id);
        Response::success(null, 'Application deleted successfully');
    }

    /**
     * Regenerate client secret
     * POST /api/applications/{id}/regenerate-secret
     */
    public function regenerateSecret(string $id): void
    {
        $application = $this->service->getById($id);
        
        if (!$application) {
            Response::notFound('Application not found');
        }

        $newSecret = $this->service->regenerateSecret($id);
        
        if (!$newSecret) {
            Response::error('Failed to regenerate secret', 500);
        }

        Response::success([
            'client_secret' => $newSecret
        ], 'Client secret regenerated. Store it safely - it will not be shown again.');
    }
}

