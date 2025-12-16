<?php
/**
 * Request Handler
 * 
 * Handles incoming HTTP requests, parsing JSON body, headers, and query params.
 */

namespace App\Core;

class Request
{
    private string $method;
    private string $uri;
    private array $params = [];
    private array $query = [];
    private array $body = [];
    private array $headers = [];
    
    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->uri = $this->parseUri();
        $this->query = $_GET;
        $this->headers = $this->parseHeaders();
        $this->body = $this->parseBody();
    }
    
    /**
     * Parse and clean the URI
     */
    private function parseUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
        
        // Remove base path (cookbook)
        $basePath = '/cookbook';
        if (strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }
        
        // Ensure leading slash and remove trailing slash
        $uri = '/' . trim($uri, '/');
        
        return $uri === '/' ? '/' : $uri;
    }
    
    /**
     * Parse request headers
     */
    private function parseHeaders(): array
    {
        $headers = [];
        
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$header] = $value;
            }
        }
        
        // Add Content-Type if present
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
        }
        
        return $headers;
    }
    
    /**
     * Parse JSON request body
     */
    private function parseBody(): array
    {
        $contentType = $this->headers['Content-Type'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            return is_array($data) ? $data : [];
        }
        
        return $_POST;
    }
    
    /**
     * Get HTTP method
     */
    public function getMethod(): string
    {
        return $this->method;
    }
    
    /**
     * Get request URI
     */
    public function getUri(): string
    {
        return $this->uri;
    }
    
    /**
     * Set route parameters (called by Router)
     */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }
    
    /**
     * Get route parameter
     */
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }
    
    /**
     * Get all route parameters
     */
    public function params(): array
    {
        return $this->params;
    }
    
    /**
     * Get query parameter
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }
    
    /**
     * Get all query parameters
     */
    public function queryAll(): array
    {
        return $this->query;
    }
    
    /**
     * Get body parameter
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }
    
    /**
     * Get all body parameters
     */
    public function all(): array
    {
        return $this->body;
    }
    
    /**
     * Get only specified keys from body
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->body, array_flip($keys));
    }
    
    /**
     * Get header value
     */
    public function header(string $key, mixed $default = null): mixed
    {
        return $this->headers[$key] ?? $default;
    }
    
    /**
     * Get Authorization header (Bearer token)
     */
    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization', '');
        
        if (preg_match('/Bearer\s+(.+)$/i', $auth, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Validate required fields
     * Returns array of missing fields, or empty array if all present
     */
    public function validate(array $required): array
    {
        $missing = [];
        
        foreach ($required as $field) {
            $value = $this->input($field);
            if ($value === null || $value === '') {
                $missing[] = $field;
            }
        }
        
        return $missing;
    }
    
    /**
     * Sanitize string input
     */
    public function sanitize(string $key): string
    {
        $value = $this->input($key, '');
        return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
    }
}
