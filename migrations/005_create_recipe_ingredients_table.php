<?php
/**
 * Migration: Create Recipe Ingredients Table
 * 
 * Creates the pivot table linking recipes to ingredients with quantities.
 */

namespace Migrations;

class CreateRecipeIngredientsTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS recipe_ingredients (
                id INT AUTO_INCREMENT PRIMARY KEY,
                recipe_id INT NOT NULL,
                ingredient_id INT NOT NULL,
                quantity DECIMAL(10, 2) NOT NULL,
                unit VARCHAR(50) COMMENT 'Unit override for this specific usage',
                notes VARCHAR(255) COMMENT 'Special notes (e.g., finely chopped)',
                FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
                FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE,
                INDEX idx_recipe_id (recipe_id),
                INDEX idx_ingredient_id (ingredient_id),
                UNIQUE KEY unique_recipe_ingredient (recipe_id, ingredient_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS recipe_ingredients");
    }
}
