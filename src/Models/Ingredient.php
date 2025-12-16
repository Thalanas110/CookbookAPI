<?php
/**
 * Ingredient Model
 * 
 * Handles ingredient operations.
 */

namespace App\Models;

use App\Core\Model;

class Ingredient extends Model
{
    protected string $table = 'ingredients';
    protected array $fillable = ['name', 'unit'];
    
    /**
     * Find ingredient by name
     */
    public function findByName(string $name): ?array
    {
        return $this->findBy('name', $name);
    }
    
    /**
     * Check if name is already taken
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE name = ?";
        $params = [$name];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->queryOne($sql, $params) !== null;
    }
    
    /**
     * Search ingredients by name
     */
    public function search(string $query, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE name LIKE ? ORDER BY name ASC LIMIT ?";
        return $this->db->query($sql, ["%{$query}%", $limit]);
    }
    
    /**
     * Get or create ingredient by name
     */
    public function findOrCreate(string $name, ?string $unit = null): array
    {
        $existing = $this->findByName($name);
        
        if ($existing) {
            return $existing;
        }
        
        return $this->create(['name' => $name, 'unit' => $unit]);
    }
}
