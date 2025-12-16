<?php
/**
 * Migration: Create Instructions Table
 * 
 * Creates the instructions table for step-by-step recipe instructions.
 */

namespace Migrations;

class CreateInstructionsTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS instructions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                recipe_id INT NOT NULL,
                step_number INT NOT NULL,
                instruction TEXT NOT NULL,
                image_url VARCHAR(500) COMMENT 'Optional image for this step',
                FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
                INDEX idx_recipe_id (recipe_id),
                UNIQUE KEY unique_recipe_step (recipe_id, step_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS instructions");
    }
}
