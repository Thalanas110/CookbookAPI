<?php
/**
 * Base Migration Class
 * 
 * All migration files must extend this class and implement up() and down() methods.
 */

namespace Migrations;

use PDO;

abstract class Migration
{
    protected PDO $pdo;
    
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    
    /**
     * Run the migration (create tables, add columns, etc.)
     */
    abstract public function up(): void;
    
    /**
     * Reverse the migration (drop tables, remove columns, etc.)
     */
    abstract public function down(): void;
    
    /**
     * Execute a raw SQL statement
     */
    protected function execute(string $sql): void
    {
        $this->pdo->exec($sql);
    }
    
    /**
     * Check if a table exists
     */
    protected function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables 
             WHERE table_schema = DATABASE() AND table_name = ?"
        );
        $stmt->execute([$table]);
        return (bool) $stmt->fetchColumn();
    }
    
    /**
     * Get the migration name from class name
     */
    public function getName(): string
    {
        return static::class;
    }
}
