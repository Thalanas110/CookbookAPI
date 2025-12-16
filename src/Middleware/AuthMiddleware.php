<?php
/**
 * Auth Middleware
 * 
 * Validates JWT tokens and sets the authenticated user.
 */

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\JWT;
use App\Core\Database;

class AuthMiddleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request, Response $response): void
    {
        $token = $request->bearerToken();
        
        if (!$token) {
            $response->unauthorized('No authentication token provided');
        }
        
        $jwt = new JWT();
        $payload = $jwt->validate($token);
        
        if (!$payload) {
            $response->unauthorized('Invalid or expired token');
        }
        
        // Verify user still exists
        $db = Database::getInstance();
        $user = $db->queryOne(
            "SELECT id, name, email, role FROM users WHERE id = ?",
            [$payload['user_id']]
        );
        
        if (!$user) {
            $response->unauthorized('User not found');
        }
        
        // Store user in request for controller access
        // We'll use a global for simplicity, but this could be improved
        $GLOBALS['authenticated_user'] = $user;
    }
}
