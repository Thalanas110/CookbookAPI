<?php
/**
 * Recipe Model
 * 
 * Handles recipe operations including ingredients and instructions.
 */

namespace App\Models;

use App\Core\Model;

class Recipe extends Model
{
    protected string $table = 'recipes';
    protected array $fillable = [
        'user_id', 'category_id', 'title', 'description',
        'prep_time', 'cook_time', 'servings', 'difficulty', 'image_url'
    ];
    
    /**
     * Get all recipes with pagination
     */
    public function paginate(int $page = 1, int $perPage = 10, ?string $search = null, ?int $categoryId = null): array
    {
        $offset = ($page - 1) * $perPage;
        $params = [];
        $where = [];
        
        if ($search) {
            $where[] = "(title LIKE ? OR description LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        
        if ($categoryId) {
            $where[] = "r.category_id = ?";
            $params[] = $categoryId;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count FROM {$this->table} r {$whereClause}";
        $total = (int) $this->db->queryOne($countSql, $params)['count'];
        
        // Get paginated results
        $sql = "
            SELECT r.*, c.name as category_name, u.name as author_name,
                   COALESCE(AVG(rt.score), 0) as average_rating,
                   COUNT(DISTINCT rt.id) as rating_count
            FROM {$this->table} r
            LEFT JOIN categories c ON r.category_id = c.id
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN ratings rt ON r.id = rt.recipe_id
            {$whereClause}
            GROUP BY r.id
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $results = $this->db->query($sql, $params);
        
        return [
            'data' => $results,
            'total' => $total,
        ];
    }
    
    /**
     * Get recipe with all details (ingredients, instructions, ratings)
     */
    public function findWithDetails(int $id): ?array
    {
        // Get recipe with author and category
        $sql = "
            SELECT r.*, c.name as category_name, u.name as author_name,
                   COALESCE(AVG(rt.score), 0) as average_rating,
                   COUNT(DISTINCT rt.id) as rating_count
            FROM {$this->table} r
            LEFT JOIN categories c ON r.category_id = c.id
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN ratings rt ON r.id = rt.recipe_id
            WHERE r.id = ?
            GROUP BY r.id
        ";
        
        $recipe = $this->db->queryOne($sql, [$id]);
        
        if (!$recipe) {
            return null;
        }
        
        // Get ingredients
        $recipe['ingredients'] = $this->db->query("
            SELECT ri.*, i.name as ingredient_name, i.unit as default_unit
            FROM recipe_ingredients ri
            JOIN ingredients i ON ri.ingredient_id = i.id
            WHERE ri.recipe_id = ?
            ORDER BY ri.id ASC
        ", [$id]);
        
        // Get instructions
        $recipe['instructions'] = $this->db->query("
            SELECT * FROM instructions
            WHERE recipe_id = ?
            ORDER BY step_number ASC
        ", [$id]);
        
        return $recipe;
    }
    
    /**
     * Get recipes by user
     */
    public function getByUser(int $userId, int $limit = 100, int $offset = 0): array
    {
        return $this->where('user_id', $userId, $limit, $offset);
    }
    
    /**
     * Get recipes by category
     */
    public function getByCategory(int $categoryId, int $limit = 100, int $offset = 0): array
    {
        return $this->where('category_id', $categoryId, $limit, $offset);
    }
    
    /**
     * Add ingredient to recipe
     */
    public function addIngredient(int $recipeId, int $ingredientId, float $quantity, ?string $unit = null, ?string $notes = null): bool
    {
        $sql = "INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, notes) VALUES (?, ?, ?, ?, ?)";
        return $this->db->execute($sql, [$recipeId, $ingredientId, $quantity, $unit, $notes]) > 0;
    }
    
    /**
     * Remove ingredient from recipe
     */
    public function removeIngredient(int $recipeId, int $ingredientId): bool
    {
        $sql = "DELETE FROM recipe_ingredients WHERE recipe_id = ? AND ingredient_id = ?";
        return $this->db->execute($sql, [$recipeId, $ingredientId]) > 0;
    }
    
    /**
     * Update recipe ingredients (replace all)
     */
    public function syncIngredients(int $recipeId, array $ingredients): void
    {
        // Remove existing ingredients
        $this->db->execute("DELETE FROM recipe_ingredients WHERE recipe_id = ?", [$recipeId]);
        
        // Add new ingredients
        foreach ($ingredients as $ingredient) {
            $this->addIngredient(
                $recipeId,
                $ingredient['ingredient_id'],
                $ingredient['quantity'],
                $ingredient['unit'] ?? null,
                $ingredient['notes'] ?? null
            );
        }
    }
    
    /**
     * Add instruction to recipe
     */
    public function addInstruction(int $recipeId, int $stepNumber, string $instruction, ?string $imageUrl = null): bool
    {
        $sql = "INSERT INTO instructions (recipe_id, step_number, instruction, image_url) VALUES (?, ?, ?, ?)";
        return $this->db->execute($sql, [$recipeId, $stepNumber, $instruction, $imageUrl]) > 0;
    }
    
    /**
     * Update recipe instructions (replace all)
     */
    public function syncInstructions(int $recipeId, array $instructions): void
    {
        // Remove existing instructions
        $this->db->execute("DELETE FROM instructions WHERE recipe_id = ?", [$recipeId]);
        
        // Add new instructions
        foreach ($instructions as $index => $instruction) {
            $this->addInstruction(
                $recipeId,
                $instruction['step_number'] ?? ($index + 1),
                $instruction['instruction'],
                $instruction['image_url'] ?? null
            );
        }
    }
    
    /**
     * Search recipes by title or description
     */
    public function search(string $query, int $limit = 20): array
    {
        $sql = "
            SELECT r.*, c.name as category_name
            FROM {$this->table} r
            LEFT JOIN categories c ON r.category_id = c.id
            WHERE MATCH(r.title, r.description) AGAINST(? IN NATURAL LANGUAGE MODE)
               OR r.title LIKE ?
               OR r.description LIKE ?
            LIMIT ?
        ";
        
        return $this->db->query($sql, [$query, "%{$query}%", "%{$query}%", $limit]);
    }
}
