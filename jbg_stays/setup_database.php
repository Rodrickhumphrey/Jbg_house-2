<?php
/**
 * Database Setup Script
 * Run this script once to initialize the database and create all required tables
 */

// Database configuration
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'jbg_stays_db';

try {
    // Connect to MySQL server (without selecting database first)
    $pdo = new PDO("mysql:host=$host", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected to MySQL server<br>";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
    echo "✓ Database created or already exists<br>";
    
    // Select the database
    $pdo->exec("USE `$database`");
    echo "✓ Database selected<br>";
    
    // Read schema SQL file
    $schema_file = __DIR__ . '/database/schema.sql';
    if (!file_exists($schema_file)) {
        die("Error: schema.sql file not found at $schema_file");
    }
    
    $sql = file_get_contents($schema_file);
    
    // Execute schema
    $pdo->exec($sql);
    echo "✓ All tables created successfully<br>";
    
    // Verify tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<br>Database Tables Created:<br>";
    foreach ($tables as $table) {
        echo "  - $table<br>";
    }
    
    echo "<br><strong>✓ Database setup complete!</strong><br>";
    echo "You can now proceed with using the application.";
    
} catch (PDOException $e) {
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage());
}
?>
