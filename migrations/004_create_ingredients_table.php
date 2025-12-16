<?php
/**
 * Migration: Create Ingredients Table
 * 
 * Creates the ingredients table for storing individual ingredients.
 */

namespace Migrations;

class CreateIngredientsTable extends Migration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE IF NOT EXISTS ingredients (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                unit VARCHAR(50) COMMENT 'Default unit of measurement (g, ml, pcs, etc.)',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS ingredients");
    }
}
