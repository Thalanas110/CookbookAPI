<?php
/**
 * Router Class
 * 
 * Handles URL routing with dynamic parameters and middleware support.
 */

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $middlewares = [];
    private Request $request;
    private Response $response;
    
    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;
    }
    
    /**
     * Register a GET route
     */
    public function get(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }
    
    /**
     * Register a POST route
     */
    public function post(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }
    
    /**
     * Register a PUT route
     */
    public function put(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $path, $handler, $middleware);
    }
    
    /**
     * Register a PATCH route
     */
    public function patch(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('PATCH', $path, $handler, $middleware);
    }
    
    /**
     * Register a DELETE route
     */
    public function delete(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $path, $handler, $middleware);
    }
    
    /**
     * Add a route to the routes array
     */
    private function addRoute(string $method, string $path, array $handler, array $middleware): self
    {
        // Convert path parameters to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
        
        return $this;
    }
    
    /**
     * Register global middleware
     */
    public function middleware(string $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }
    
    /**
     * Dispatch the request to the appropriate handler
     */
    public function dispatch(): void
    {
        $method = $this->request->getMethod();
        $uri = $this->request->getUri();
        
        // Handle preflight OPTIONS requests
        if ($method === 'OPTIONS') {
            $this->response->noContent();
            return;
        }
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            
            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract named parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->request->setParams($params);
                
                // Run global middlewares
                foreach ($this->middlewares as $middleware) {
                    $this->runMiddleware($middleware);
                }
                
                // Run route-specific middlewares
                foreach ($route['middleware'] as $middleware) {
                    $this->runMiddleware($middleware);
                }
                
                // Call the handler
                $this->callHandler($route['handler']);
                return;
            }
        }
        
        // No route found
        $this->response->notFound("Endpoint not found: {$method} {$uri}");
    }
    
    /**
     * Run a middleware
     */
    private function runMiddleware(string $middleware): void
    {
        if (!class_exists($middleware)) {
            throw new \Exception("Middleware not found: {$middleware}");
        }
        
        $instance = new $middleware();
        $instance->handle($this->request, $this->response);
    }
    
    /**
     * Call the route handler
     */
    private function callHandler(array $handler): void
    {
        [$controller, $method] = $handler;
        
        if (!class_exists($controller)) {
            throw new \Exception("Controller not found: {$controller}");
        }
        
        $instance = new $controller($this->request, $this->response);
        
        if (!method_exists($instance, $method)) {
            throw new \Exception("Method not found: {$controller}::{$method}");
        }
        
        $instance->$method();
    }
}
