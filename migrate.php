<?php
/**
 * Migration Runner
 * 
 * Run this script to execute all pending migrations.
 * Usage: php migrate.php [up|down|fresh|status]
 *   - up: Run all pending migrations (default)
 *   - down: Rollback the last batch of migrations
 *   - fresh: Drop all tables and re-run all migrations
 *   - status: Show migration status
 */

// Load database configuration
$config = require __DIR__ . '/config/database.php';

// Create PDO connection
try {
    $dsn = sprintf(
        '%s:host=%s;port=%s;charset=%s',
        $config['driver'],
        $config['host'],
        $config['port'],
        $config['charset']
    );
    
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` 
                CHARACTER SET {$config['charset']} 
                COLLATE {$config['collation']}");
    $pdo->exec("USE `{$config['database']}`");
    
    echo "✓ Connected to MySQL server\n";
    echo "✓ Using database: {$config['database']}\n\n";
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "\n");
}

// Create migrations tracking table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL,
        batch INT NOT NULL,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Get command argument
$command = $argv[1] ?? 'up';

// Migration files in order
$migrationFiles = [
    '001_create_users_table.php' => 'Migrations\\CreateUsersTable',
    '002_create_categories_table.php' => 'Migrations\\CreateCategoriesTable',
    '003_create_recipes_table.php' => 'Migrations\\CreateRecipesTable',
    '004_create_ingredients_table.php' => 'Migrations\\CreateIngredientsTable',
    '005_create_recipe_ingredients_table.php' => 'Migrations\\CreateRecipeIngredientsTable',
    '006_create_instructions_table.php' => 'Migrations\\CreateInstructionsTable',
    '007_create_ratings_table.php' => 'Migrations\\CreateRatingsTable',
    '008_create_favorites_table.php' => 'Migrations\\CreateFavoritesTable',
];

// Include base migration class
require_once __DIR__ . '/migrations/Migration.php';

// Get executed migrations
function getExecutedMigrations(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT migration FROM migrations");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Get current batch number
function getCurrentBatch(PDO $pdo): int
{
    $stmt = $pdo->query("SELECT MAX(batch) FROM migrations");
    return (int) $stmt->fetchColumn();
}

switch ($command) {
    case 'up':
        $executed = getExecutedMigrations($pdo);
        $batch = getCurrentBatch($pdo) + 1;
        $ran = 0;
        
        foreach ($migrationFiles as $file => $class) {
            if (in_array($file, $executed)) {
                continue;
            }
            
            require_once __DIR__ . '/migrations/' . $file;
            $migration = new $class($pdo);
            
            echo "Migrating: {$file}... ";
            $migration->up();
            
            $stmt = $pdo->prepare("INSERT INTO migrations (migration, batch) VALUES (?, ?)");
            $stmt->execute([$file, $batch]);
            
            echo "✓ Done\n";
            $ran++;
        }
        
        if ($ran === 0) {
            echo "Nothing to migrate.\n";
        } else {
            echo "\n✓ Ran {$ran} migration(s) successfully.\n";
        }
        break;
        
    case 'down':
        $batch = getCurrentBatch($pdo);
        
        if ($batch === 0) {
            echo "Nothing to rollback.\n";
            break;
        }
        
        $stmt = $pdo->prepare("SELECT migration FROM migrations WHERE batch = ? ORDER BY id DESC");
        $stmt->execute([$batch]);
        $toRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($toRollback as $file) {
            if (!isset($migrationFiles[$file])) {
                continue;
            }
            
            require_once __DIR__ . '/migrations/' . $file;
            $class = $migrationFiles[$file];
            $migration = new $class($pdo);
            
            echo "Rolling back: {$file}... ";
            $migration->down();
            
            $stmt = $pdo->prepare("DELETE FROM migrations WHERE migration = ?");
            $stmt->execute([$file]);
            
            echo "✓ Done\n";
        }
        
        echo "\n✓ Rollback complete.\n";
        break;
        
    case 'fresh':
        echo "Dropping all tables...\n";
        
        // Disable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Get all tables
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            echo "  Dropped: {$table}\n";
        }
        
        // Re-enable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        // Re-create migrations table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                batch INT NOT NULL,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        echo "\nRunning fresh migrations...\n\n";
        
        // Run all migrations
        $batch = 1;
        foreach ($migrationFiles as $file => $class) {
            require_once __DIR__ . '/migrations/' . $file;
            $migration = new $class($pdo);
            
            echo "Migrating: {$file}... ";
            $migration->up();
            
            $stmt = $pdo->prepare("INSERT INTO migrations (migration, batch) VALUES (?, ?)");
            $stmt->execute([$file, $batch]);
            
            echo "✓ Done\n";
        }
        
        echo "\n✓ Fresh migration complete.\n";
        break;
        
    case 'status':
        $executed = getExecutedMigrations($pdo);
        
        echo "Migration Status:\n";
        echo str_repeat('-', 60) . "\n";
        
        foreach ($migrationFiles as $file => $class) {
            $status = in_array($file, $executed) ? '✓ Ran' : '○ Pending';
            echo sprintf("  [%s] %s\n", $status, $file);
        }
        break;
        
    default:
        echo "Unknown command: {$command}\n";
        echo "Usage: php migrate.php [up|down|fresh|status]\n";
}
