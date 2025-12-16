<?php
/**
 * Base Controller Class
 * 
 * Provides common functionality for all controllers.
 */

namespace App\Core;

abstract class Controller
{
    protected Request $request;
    protected Response $response;
    protected Database $db;
    protected ?array $user = null;
    
    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;
        $this->db = Database::getInstance();
    }
    
    /**
     * Set the authenticated user
     */
    public function setUser(array $user): void
    {
        $this->user = $user;
    }
    
    /**
     * Get the authenticated user
     */
    protected function user(): ?array
    {
        return $this->user;
    }
    
    /**
     * Get the authenticated user's ID
     */
    protected function userId(): ?int
    {
        return $this->user['id'] ?? null;
    }
    
    /**
     * Check if user has a specific role
     */
    protected function hasRole(string $role): bool
    {
        return ($this->user['role'] ?? null) === $role;
    }
    
    /**
     * Check if user is admin
     */
    protected function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }
    
    /**
     * Validate required fields and return error response if missing
     */
    protected function validateRequired(array $required): bool
    {
        $missing = $this->request->validate($required);
        
        if (!empty($missing)) {
            $this->response->validationError(
                ['missing_fields' => $missing],
                'Missing required fields: ' . implode(', ', $missing)
            );
            return false;
        }
        
        return true;
    }
    
    /**
     * Get pagination parameters from request
     */
    protected function getPagination(int $defaultPerPage = 10, int $maxPerPage = 100): array
    {
        $page = max(1, (int) $this->request->query('page', 1));
        $perPage = min($maxPerPage, max(1, (int) $this->request->query('per_page', $defaultPerPage)));
        $offset = ($page - 1) * $perPage;
        
        return [
            'page' => $page,
            'per_page' => $perPage,
            'offset' => $offset,
        ];
    }
}
