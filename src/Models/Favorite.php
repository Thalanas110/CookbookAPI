<?php
/**
 * Favorite Model
 * 
 * Handles user favorite recipes.
 */

namespace App\Models;

use App\Core\Model;

class Favorite extends Model
{
    protected string $table = 'favorites';
    protected array $fillable = ['user_id', 'recipe_id'];
    
    /**
     * Get favorites for a user
     */
    public function getByUser(int $userId, int $limit = 100, int $offset = 0): array
    {
        $sql = "
            SELECT f.*, r.title as recipe_title, r.image_url as recipe_image,
                   c.name as category_name
            FROM {$this->table} f
            JOIN recipes r ON f.recipe_id = r.id
            LEFT JOIN categories c ON r.category_id = c.id
            WHERE f.user_id = ?
            ORDER BY f.created_at DESC
            LIMIT ? OFFSET ?
        ";
        return $this->db->query($sql, [$userId, $limit, $offset]);
    }
    
    /**
     * Check if recipe is favorited by user
     */
    public function isFavorited(int $userId, int $recipeId): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE user_id = ? AND recipe_id = ?";
        return $this->db->queryOne($sql, [$userId, $recipeId]) !== null;
    }
    
    /**
     * Toggle favorite status
     */
    public function toggle(int $userId, int $recipeId): array
    {
        if ($this->isFavorited($userId, $recipeId)) {
            $this->db->execute(
                "DELETE FROM {$this->table} WHERE user_id = ? AND recipe_id = ?",
                [$userId, $recipeId]
            );
            return ['favorited' => false];
        }
        
        $this->create(['user_id' => $userId, 'recipe_id' => $recipeId]);
        return ['favorited' => true];
    }
    
    /**
     * Add to favorites
     */
    public function addFavorite(int $userId, int $recipeId): bool
    {
        if ($this->isFavorited($userId, $recipeId)) {
            return false;
        }
        
        return $this->create(['user_id' => $userId, 'recipe_id' => $recipeId]) !== null;
    }
    
    /**
     * Remove from favorites
     */
    public function removeFavorite(int $userId, int $recipeId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE user_id = ? AND recipe_id = ?";
        return $this->db->execute($sql, [$userId, $recipeId]) > 0;
    }
    
    /**
     * Get favorite count for a recipe
     */
    public function countForRecipe(int $recipeId): int
    {
        return $this->countWhere('recipe_id', $recipeId);
    }
}
