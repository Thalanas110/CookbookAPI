<?php
/**
 * Migration: Create Favorites Table
 * 
 * Creates the favorites table for users to save their favorite recipes.
 */

namespace Migrations;

class CreateFavoritesTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS favorites (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                recipe_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_recipe_id (recipe_id),
                UNIQUE KEY unique_user_recipe (user_id, recipe_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS favorites");
    }
}
