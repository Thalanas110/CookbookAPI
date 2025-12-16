<?php
/**
 * Base Model Class
 * 
 * Provides common database operations for all models.
 */

namespace App\Core;

abstract class Model
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = [];
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find a record by primary key
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $result = $this->db->queryOne($sql, [$id]);
        return $result ? $this->hideFields($result) : null;
    }
    
    /**
     * Find a record by a specific column
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        $result = $this->db->queryOne($sql, [$value]);
        return $result ? $this->hideFields($result) : null;
    }
    
    /**
     * Get all records
     */
    public function all(int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC LIMIT ? OFFSET ?";
        $results = $this->db->query($sql, [$limit, $offset]);
        return array_map(fn($row) => $this->hideFields($row), $results);
    }
    
    /**
     * Count all records
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $result = $this->db->queryOne($sql);
        return (int) ($result['count'] ?? 0);
    }
    
    /**
     * Count records with condition
     */
    public function countWhere(string $column, mixed $value): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE {$column} = ?";
        $result = $this->db->queryOne($sql, [$value]);
        return (int) ($result['count'] ?? 0);
    }
    
    /**
     * Create a new record
     */
    public function create(array $data): ?array
    {
        // Filter to only fillable fields
        $data = array_intersect_key($data, array_flip($this->fillable));
        
        if (empty($data)) {
            return null;
        }
        
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $this->db->execute($sql, array_values($data));
        
        $id = $this->db->lastInsertId();
        return $this->find((int) $id);
    }
    
    /**
     * Update a record by primary key
     */
    public function update(int $id, array $data): ?array
    {
        // Filter to only fillable fields
        $data = array_intersect_key($data, array_flip($this->fillable));
        
        if (empty($data)) {
            return $this->find($id);
        }
        
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        
        $sql = "UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = ?";
        $this->db->execute($sql, [...array_values($data), $id]);
        
        return $this->find($id);
    }
    
    /**
     * Delete a record by primary key
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $affected = $this->db->execute($sql, [$id]);
        return $affected > 0;
    }
    
    /**
     * Delete records by a specific column
     */
    public function deleteWhere(string $column, mixed $value): int
    {
        $sql = "DELETE FROM {$this->table} WHERE {$column} = ?";
        return $this->db->execute($sql, [$value]);
    }
    
    /**
     * Check if a record exists
     */
    public function exists(int $id): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->queryOne($sql, [$id]) !== null;
    }
    
    /**
     * Check if a record exists by column
     */
    public function existsBy(string $column, mixed $value): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$column} = ?";
        return $this->db->queryOne($sql, [$value]) !== null;
    }
    
    /**
     * Get records where column matches value
     */
    public function where(string $column, mixed $value, int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ? ORDER BY {$this->primaryKey} DESC LIMIT ? OFFSET ?";
        $results = $this->db->query($sql, [$value, $limit, $offset]);
        return array_map(fn($row) => $this->hideFields($row), $results);
    }
    
    /**
     * Hide sensitive fields from output
     */
    protected function hideFields(array $data): array
    {
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        return $data;
    }
    
    /**
     * Get raw record (including hidden fields) for internal use
     */
    public function findRaw(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * Find raw by column
     */
    public function findByRaw(string $column, mixed $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        return $this->db->queryOne($sql, [$value]);
    }
}
