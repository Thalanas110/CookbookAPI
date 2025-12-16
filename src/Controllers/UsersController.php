<?php
/**
 * Users Controller
 * 
 * Handles user management (CRUD operations).
 * Admin-only for listing and deleting users.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class UsersController extends Controller
{
    private User $userModel;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->userModel = new User();
    }
    
    /**
     * GET /users
     * List all users (admin only)
     */
    public function index(): void
    {
        $pagination = $this->getPagination();
        
        $users = $this->userModel->all($pagination['per_page'], $pagination['offset']);
        $total = $this->userModel->count();
        
        $this->response->paginated(
            $users,
            $pagination['page'],
            $pagination['per_page'],
            $total
        );
    }
    
    /**
     * GET /users/{id}
     * Get a specific user
     */
    public function show(): void
    {
        $id = (int) $this->request->param('id');
        $user = $this->userModel->find($id);
        
        if (!$user) {
            $this->response->notFound('User not found');
            return;
        }
        
        $this->response->success($user);
    }
    
    /**
     * PUT /users/{id}
     * Update a user (self or admin)
     */
    public function update(): void
    {
        $id = (int) $this->request->param('id');
        $currentUser = $GLOBALS['authenticated_user'] ?? null;
        
        // Check authorization: user can only update themselves, admin can update anyone
        if ($currentUser['id'] !== $id && $currentUser['role'] !== 'admin') {
            $this->response->forbidden('You can only update your own profile');
            return;
        }
        
        $user = $this->userModel->find($id);
        
        if (!$user) {
            $this->response->notFound('User not found');
            return;
        }
        
        $data = $this->request->only(['name', 'email']);
        
        // Validate email if provided
        if (isset($data['email'])) {
            $email = filter_var($data['email'], FILTER_VALIDATE_EMAIL);
            if (!$email) {
                $this->response->validationError(['email' => 'Invalid email format']);
                return;
            }
            
            if ($this->userModel->emailExists($email, $id)) {
                $this->response->error('Email already in use', 409);
                return;
            }
            
            $data['email'] = $email;
        }
        
        // Admin can update role
        if ($currentUser['role'] === 'admin' && $this->request->input('role')) {
            $role = $this->request->input('role');
            if (in_array($role, ['user', 'admin'])) {
                $data['role'] = $role;
            }
        }
        
        $updatedUser = $this->userModel->update($id, $data);
        
        $this->response->success($updatedUser, 'User updated successfully');
    }
    
    /**
     * DELETE /users/{id}
     * Delete a user (admin only)
     */
    public function destroy(): void
    {
        $id = (int) $this->request->param('id');
        $currentUser = $GLOBALS['authenticated_user'] ?? null;
        
        // Prevent self-deletion
        if ($currentUser['id'] === $id) {
            $this->response->error('Cannot delete your own account', 400);
            return;
        }
        
        $user = $this->userModel->find($id);
        
        if (!$user) {
            $this->response->notFound('User not found');
            return;
        }
        
        $this->userModel->delete($id);
        
        $this->response->success(null, 'User deleted successfully');
    }
}
