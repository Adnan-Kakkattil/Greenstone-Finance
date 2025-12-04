<?php
/**
 * User Management Controller
 */

namespace Greenstone\Controllers;

use Greenstone\Core\Request;
use Greenstone\Core\Response;
use Greenstone\Services\UserService;
use Greenstone\Middleware\AuthMiddleware;

class UserController
{
    private UserService $service;

    public function __construct()
    {
        $this->service = new UserService();
    }

    /**
     * List users
     * GET /api/users
     */
    public function index(): void
    {
        $page = (int) Request::query('page', 1);
        $perPage = (int) Request::query('per_page', 20);
        
        $filters = [
            'application_id' => Request::query('application_id'),
            'tenant_id' => Request::query('tenant_id'),
            'company_id' => Request::query('company_id'),
            'branch_id' => Request::query('branch_id'),
            'is_active' => Request::query('is_active'),
            'search' => Request::query('search')
        ];

        $result = $this->service->list(array_filter($filters, fn($v) => $v !== null), $page, $perPage);
        Response::success($result);
    }

    /**
     * Create new user
     * POST /api/users
     */
    public function store(): void
    {
        $errors = Request::validate([
            'email' => 'required|email',
            'password' => 'required|min:8'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $user = $this->service->create(Request::all());
            Response::success($user, 'User created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            Response::validationError(['password' => $e->getMessage()]);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Create superuser
     * POST /api/users/superuser
     */
    public function createSuperuser(): void
    {
        $currentUser = AuthMiddleware::user();
        
        if (!$currentUser || !$currentUser['is_superuser']) {
            Response::forbidden('Only superusers can create other superusers');
        }

        $errors = Request::validate([
            'email' => 'required|email',
            'password' => 'required|min:8'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $user = $this->service->createSuperuser(Request::all());
            Response::success($user, 'Superuser created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            Response::validationError(['password' => $e->getMessage()]);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * Get single user
     * GET /api/users/{id}
     */
    public function show(string $id): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        Response::success($user);
    }

    /**
     * Update user
     * PUT /api/users/{id}
     */
    public function update(string $id): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        $this->service->update($id, Request::all());
        Response::success($this->service->getById($id), 'User updated successfully');
    }

    /**
     * Update user password
     * PUT /api/users/{id}/password
     */
    public function updatePassword(string $id): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        $errors = Request::validate([
            'password' => 'required|min:8'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        try {
            $this->service->updatePassword($id, Request::input('password'));
            Response::success(null, 'Password updated successfully');
        } catch (\InvalidArgumentException $e) {
            Response::validationError(['password' => $e->getMessage()]);
        }
    }

    /**
     * Delete user
     * DELETE /api/users/{id}
     */
    public function destroy(string $id): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        // Prevent self-deletion
        $currentUser = AuthMiddleware::user();
        if ($currentUser && $currentUser['id'] === $id) {
            Response::error('Cannot delete your own account', 400);
        }

        $this->service->delete($id);
        Response::success(null, 'User deleted successfully');
    }

    /**
     * Assign role to user
     * POST /api/users/{id}/roles
     */
    public function assignRole(string $id): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        $errors = Request::validate([
            'role_id' => 'required'
        ]);

        if ($errors) {
            Response::validationError($errors);
        }

        $this->service->assignRole(
            $id,
            Request::input('role_id'),
            Request::input('scope_type', 'global'),
            Request::input('scope_id')
        );

        Response::success($this->service->getById($id), 'Role assigned successfully');
    }

    /**
     * Remove role from user
     * DELETE /api/users/{id}/roles/{roleId}
     */
    public function removeRole(string $id, string $roleId): void
    {
        $user = $this->service->getById($id);
        
        if (!$user) {
            Response::notFound('User not found');
        }

        $this->service->removeRole($id, $roleId);
        Response::success(null, 'Role removed successfully');
    }
}

