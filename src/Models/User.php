<?php
/**
 * User Model
 * 
 * Handles user data operations with SHA256+salt password hashing.
 */

namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password', 'salt', 'role'];
    protected array $hidden = ['password', 'salt'];
    
    /**
     * Generate a random salt
     */
    public function generateSalt(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Hash password with SHA256 and salt
     */
    public function hashPassword(string $password, string $salt): string
    {
        return hash('sha256', $password . $salt);
    }
    
    /**
     * Verify password against hash
     */
    public function verifyPassword(string $password, string $hash, string $salt): bool
    {
        return hash_equals($hash, $this->hashPassword($password, $salt));
    }
    
    /**
     * Create a new user with hashed password
     */
    public function createUser(array $data): ?array
    {
        $salt = $this->generateSalt();
        $data['salt'] = $salt;
        $data['password'] = $this->hashPassword($data['password'], $salt);
        
        return $this->create($data);
    }
    
    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }
    
    /**
     * Find user by email with password (for authentication)
     */
    public function findByEmailWithPassword(string $email): ?array
    {
        return $this->findByRaw('email', $email);
    }
    
    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $salt = $this->generateSalt();
        $hash = $this->hashPassword($newPassword, $salt);
        
        $sql = "UPDATE {$this->table} SET password = ?, salt = ? WHERE id = ?";
        return $this->db->execute($sql, [$hash, $salt, $userId]) > 0;
    }
    
    /**
     * Check if email is already taken
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->queryOne($sql, $params) !== null;
    }
}
