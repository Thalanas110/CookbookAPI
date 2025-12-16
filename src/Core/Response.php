<?php
/**
 * Response Handler
 * 
 * Builds and sends JSON responses with proper HTTP status codes.
 */

namespace App\Core;

class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private mixed $data = null;
    
    /**
     * HTTP status code messages
     */
    private const STATUS_MESSAGES = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
    ];
    
    public function __construct()
    {
        $this->headers = [
            'Content-Type' => 'application/json; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
    
    /**
     * Set HTTP status code
     */
    public function status(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }
    
    /**
     * Set response header
     */
    public function header(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }
    
    /**
     * Send success response
     */
    public function success(mixed $data = null, string $message = 'Success', int $code = 200): void
    {
        $this->statusCode = $code;
        $this->data = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
        $this->send();
    }
    
    /**
     * Send created response (201)
     */
    public function created(mixed $data = null, string $message = 'Resource created successfully'): void
    {
        $this->success($data, $message, 201);
    }
    
    /**
     * Send no content response (204)
     */
    public function noContent(): void
    {
        $this->statusCode = 204;
        $this->sendHeaders();
        exit;
    }
    
    /**
     * Send error response
     */
    public function error(string $message, int $code = 400, array $errors = []): void
    {
        $this->statusCode = $code;
        $this->data = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
        
        if (!empty($errors)) {
            $this->data['error']['details'] = $errors;
        }
        
        $this->send();
    }
    
    /**
     * Send validation error response (422)
     */
    public function validationError(array $errors, string $message = 'Validation failed'): void
    {
        $this->error($message, 422, $errors);
    }
    
    /**
     * Send unauthorized response (401)
     */
    public function unauthorized(string $message = 'Unauthorized'): void
    {
        $this->error($message, 401);
    }
    
    /**
     * Send forbidden response (403)
     */
    public function forbidden(string $message = 'Forbidden'): void
    {
        $this->error($message, 403);
    }
    
    /**
     * Send not found response (404)
     */
    public function notFound(string $message = 'Resource not found'): void
    {
        $this->error($message, 404);
    }
    
    /**
     * Send paginated response
     */
    public function paginated(array $data, int $page, int $perPage, int $total): void
    {
        $this->statusCode = 200;
        $this->data = [
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil($total / $perPage),
                'has_more' => ($page * $perPage) < $total,
            ],
        ];
        $this->send();
    }
    
    /**
     * Send raw JSON data
     */
    public function json(mixed $data, int $code = 200): void
    {
        $this->statusCode = $code;
        $this->data = $data;
        $this->send();
    }
    
    /**
     * Send headers
     */
    private function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        
        // Set status code
        http_response_code($this->statusCode);
        
        // Set headers
        foreach ($this->headers as $key => $value) {
            header("{$key}: {$value}");
        }
    }
    
    /**
     * Send the response
     */
    private function send(): void
    {
        $this->sendHeaders();
        
        if ($this->data !== null) {
            echo json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        exit;
    }
}
