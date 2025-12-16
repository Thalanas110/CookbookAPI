<?php
/**
 * Category Model
 * 
 * Handles recipe category operations.
 */

namespace App\Models;

use App\Core\Model;

class Category extends Model
{
    protected string $table = 'categories';
    protected array $fillable = ['name', 'description', 'image_url'];
    
    /**
     * Find category by name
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
     * Get all categories with recipe count
     */
    public function allWithRecipeCount(): array
    {
        $sql = "
            SELECT c.*, COUNT(r.id) as recipe_count 
            FROM {$this->table} c 
            LEFT JOIN recipes r ON c.id = r.category_id 
            GROUP BY c.id 
            ORDER BY c.name ASC
        ";
        return $this->db->query($sql);
    }
}
