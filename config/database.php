<?php
/**
 * Database Configuration
 * 
 * Configure your MySQL connection settings here.
 * For production, use environment variables instead of hardcoded values.
 */

return [
    'driver' => 'mysql',
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_DATABASE') ?: 'cookbook',
    'username' => getenv('DB_USERNAME') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    
    // JWT Configuration
    'jwt_secret' => getenv('JWT_SECRET') ?: 'your-super-secret-jwt-key-change-in-production',
    'jwt_expiry' => 86400, // 24 hours in seconds
    
    // Password hashing configuration
    'hash_algo' => 'sha256',
    'salt_length' => 32,
];
