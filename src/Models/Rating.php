<?php
/**
 * Rating Model
 * 
 * Handles recipe ratings and reviews.
 */

namespace App\Models;

use App\Core\Model;

class Rating extends Model
{
    protected string $table = 'ratings';
    protected array $fillable = ['user_id', 'recipe_id', 'score', 'review'];
    
    /**
     * Get ratings for a recipe
     */
    public function getByRecipe(int $recipeId, int $limit = 100, int $offset = 0): array
    {
        $sql = "
            SELECT r.*, u.name as user_name 
            FROM {$this->table} r
            JOIN users u ON r.user_id = u.id
            WHERE r.recipe_id = ?
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ";
        return $this->db->query($sql, [$recipeId, $limit, $offset]);
    }
    
    /**
     * Get rating by user and recipe
     */
    public function findByUserAndRecipe(int $userId, int $recipeId): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = ? AND recipe_id = ?";
        return $this->db->queryOne($sql, [$userId, $recipeId]);
    }
    
    /**
     * Create or update rating
     */
    public function upsert(int $userId, int $recipeId, int $score, ?string $review = null): array
    {
        $existing = $this->findByUserAndRecipe($userId, $recipeId);
        
        if ($existing) {
            return $this->update($existing['id'], ['score' => $score, 'review' => $review]);
        }
        
        return $this->create([
            'user_id' => $userId,
            'recipe_id' => $recipeId,
            'score' => $score,
            'review' => $review,
        ]);
    }
    
    /**
     * Get average rating for a recipe
     */
    public function getAverageForRecipe(int $recipeId): float
    {
        $sql = "SELECT AVG(score) as average FROM {$this->table} WHERE recipe_id = ?";
        $result = $this->db->queryOne($sql, [$recipeId]);
        return round((float) ($result['average'] ?? 0), 1);
    }
    
    /**
     * Get ratings by user
     */
    public function getByUser(int $userId, int $limit = 100, int $offset = 0): array
    {
        $sql = "
            SELECT r.*, rec.title as recipe_title 
            FROM {$this->table} r
            JOIN recipes rec ON r.recipe_id = rec.id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ";
        return $this->db->query($sql, [$userId, $limit, $offset]);
    }
}
