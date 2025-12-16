<?php
/**
 * Migration: Create Recipes Table
 * 
 * Creates the recipes table with foreign keys to users and categories.
 */

namespace Migrations;

class CreateRecipesTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS recipes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                category_id INT,
                title VARCHAR(255) NOT NULL,
                description TEXT,
                prep_time INT COMMENT 'Preparation time in minutes',
                cook_time INT COMMENT 'Cooking time in minutes',
                servings INT,
                difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
                image_url VARCHAR(500),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
                INDEX idx_user_id (user_id),
                INDEX idx_category_id (category_id),
                INDEX idx_title (title),
                INDEX idx_difficulty (difficulty),
                FULLTEXT idx_search (title, description)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS recipes");
    }
}
