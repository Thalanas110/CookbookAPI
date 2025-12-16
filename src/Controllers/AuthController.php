<?php
/**
 * Auth Controller
 * 
 * Handles user authentication (register, login, logout, current user).
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\JWT;
use App\Models\User;

class AuthController extends Controller
{
    private User $userModel;
    private JWT $jwt;
    
    public function __construct($request, $response)
    {
        parent::__construct($request, $response);
        $this->userModel = new User();
        $this->jwt = new JWT();
    }
    
    /**
     * POST /auth/register
     * Register a new user
     */
    public function register(): void
    {
        if (!$this->validateRequired(['name', 'email', 'password'])) {
            return;
        }
        
        $name = $this->request->sanitize('name');
        $email = filter_var($this->request->input('email'), FILTER_VALIDATE_EMAIL);
        $password = $this->request->input('password');
        
        // Validate email format
        if (!$email) {
            $this->response->validationError(['email' => 'Invalid email format']);
            return;
        }
        
        // Check if email already exists
        if ($this->userModel->emailExists($email)) {
            $this->response->error('Email already registered', 409);
            return;
        }
        
        // Validate password length
        if (strlen($password) < 6) {
            $this->response->validationError(['password' => 'Password must be at least 6 characters']);
            return;
        }
        
        // Create user
        $user = $this->userModel->createUser([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'user',
        ]);
        
        if (!$user) {
            $this->response->error('Failed to create user', 500);
            return;
        }
        
        // Generate token
        $token = $this->jwt->generate([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);
        
        $this->response->created([
            'user' => $user,
            'token' => $token,
        ], 'User registered successfully');
    }
    
    /**
     * POST /auth/login
     * Login user and return JWT token
     */
    public function login(): void
    {
        if (!$this->validateRequired(['email', 'password'])) {
            return;
        }
        
        $email = $this->request->input('email');
        $password = $this->request->input('password');
        
        // Find user by email (with password for verification)
        $user = $this->userModel->findByEmailWithPassword($email);
        
        if (!$user) {
            $this->response->unauthorized('Invalid email or password');
            return;
        }
        
        // Verify password
        if (!$this->userModel->verifyPassword($password, $user['password'], $user['salt'])) {
            $this->response->unauthorized('Invalid email or password');
            return;
        }
        
        // Generate token
        $token = $this->jwt->generate([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);
        
        // Remove sensitive fields
        unset($user['password'], $user['salt']);
        
        $this->response->success([
            'user' => $user,
            'token' => $token,
        ], 'Login successful');
    }
    
    /**
     * GET /auth/me
     * Get current authenticated user
     */
    public function me(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Not authenticated');
            return;
        }
        
        // Get full user data
        $userData = $this->userModel->find($user['id']);
        
        $this->response->success($userData);
    }
    
    /**
     * POST /auth/logout
     * Logout (client-side token invalidation)
     */
    public function logout(): void
    {
        // JWT is stateless, so logout is handled client-side by removing the token
        // This endpoint exists for API completeness
        $this->response->success(null, 'Logged out successfully');
    }
    
    /**
     * PUT /auth/password
     * Change password
     */
    public function changePassword(): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $this->response->unauthorized('Not authenticated');
            return;
        }
        
        if (!$this->validateRequired(['current_password', 'new_password'])) {
            return;
        }
        
        $currentPassword = $this->request->input('current_password');
        $newPassword = $this->request->input('new_password');
        
        // Validate new password length
        if (strlen($newPassword) < 6) {
            $this->response->validationError(['new_password' => 'Password must be at least 6 characters']);
            return;
        }
        
        // Get user with password
        $userData = $this->userModel->findByEmailWithPassword($user['email']);
        
        // Verify current password
        if (!$this->userModel->verifyPassword($currentPassword, $userData['password'], $userData['salt'])) {
            $this->response->error('Current password is incorrect', 400);
            return;
        }
        
        // Update password
        $this->userModel->updatePassword($user['id'], $newPassword);
        
        $this->response->success(null, 'Password changed successfully');
    }
}
