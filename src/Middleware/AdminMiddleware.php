<?php
/**
 * Admin Middleware
 * 
 * Restricts access to admin users only.
 * Must be used after AuthMiddleware.
 */

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

class AdminMiddleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request, Response $response): void
    {
        $user = $GLOBALS['authenticated_user'] ?? null;
        
        if (!$user) {
            $response->unauthorized('Authentication required');
        }
        
        if ($user['role'] !== 'admin') {
            $response->forbidden('Admin access required');
        }
    }
}
