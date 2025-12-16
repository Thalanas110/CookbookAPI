<?php
/**
 * Cookbook REST API - Entry Point
 * 
 * All requests are routed through this file via .htaccess rewrite rules.
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set timezone
date_default_timezone_set('Asia/Manila');

// Define base path
define('BASE_PATH', __DIR__);

/**
 * PSR-4 Autoloader
 */
spl_autoload_register(function (string $class): void {
    // Namespace to directory mapping
    $prefixes = [
        'App\\' => BASE_PATH . '/src/',
        'Migrations\\' => BASE_PATH . '/migrations/',
    ];
    
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\CorsMiddleware;

// Initialize request and response
$request = new Request();
$response = new Response();

// Handle CORS
$cors = new CorsMiddleware();
$cors->handle($request, $response);

// Initialize router
$router = new Router($request, $response);

// Load routes
$registerRoutes = require BASE_PATH . '/routes.php';
$registerRoutes($router);

// Handle errors gracefully
set_exception_handler(function (Throwable $e) use ($response) {
    error_log("API Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    
    // Don't expose internal errors in production
    $message = (ini_get('display_errors') === '1') 
        ? $e->getMessage() 
        : 'Internal server error';
    
    $response->error($message, 500);
});

// Dispatch request
try {
    $router->dispatch();
} catch (Exception $e) {
    error_log("Router Error: " . $e->getMessage());
    $response->error('Internal server error', 500);
}
