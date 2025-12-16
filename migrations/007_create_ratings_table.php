<?php
/**
 * Migration: Create Ratings Table
 * 
 * Creates the ratings table for user reviews and scores on recipes.
 */

namespace Migrations;

class CreateRatingsTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS ratings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                recipe_id INT NOT NULL,
                score TINYINT NOT NULL CHECK (score >= 1 AND score <= 5),
                review TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_recipe_id (recipe_id),
                INDEX idx_score (score),
                UNIQUE KEY unique_user_recipe (user_id, recipe_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS ratings");
    }
}
