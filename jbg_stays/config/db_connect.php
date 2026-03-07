<?php
// Database Configuration - Auto-detect MySQL or fallback to SQLite
define('DB_HOST', 'localhost');
define('DB_NAME', 'jbg_stays_db');
define('DB_USER', 'root');
define('DB_PASS', '');

$pdo = null;
$db_type = 'unknown';

// Try MySQL first
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db_type = 'mysql';
} catch (PDOException $mysql_error) {
    // MySQL failed, try SQLite
    try {
        $sqlite_file = __DIR__ . '/../jbg_stays.sqlite';
        $pdo = new PDO("sqlite:" . $sqlite_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db_type = 'sqlite';
        
        // Initialize SQLite schema if tables don't exist
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='bookings'")->fetch();
        if (!$tables) {
            $pdo->exec("CREATE TABLE bookings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                booking_ref TEXT UNIQUE NOT NULL,
                guest_name TEXT NOT NULL,
                guest_email TEXT NOT NULL,
                guest_phone TEXT NOT NULL,
                facility TEXT NOT NULL,
                room_type TEXT NOT NULL,
                check_in DATE NOT NULL,
                check_out DATE NOT NULL,
                total_amount REAL NOT NULL,
                payment_status TEXT DEFAULT 'pending',
                payment_method TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            
            $pdo->exec("CREATE TABLE payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                booking_id INTEGER NOT NULL,
                transaction_id TEXT,
                amount REAL NOT NULL,
                currency TEXT DEFAULT 'TZS',
                status TEXT NOT NULL,
                response_data TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (booking_id) REFERENCES bookings(id),
                UNIQUE(booking_id)
            )");
            
            $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        }
    } catch (PDOException $sqlite_error) {
        $error = "Database Connection Failed\n";
        $error .= "MySQL Error: " . $mysql_error->getMessage() . "\n";
        $error .= "SQLite Error: " . $sqlite_error->getMessage() . "\n";
        die($error);
    }
}

define('DB_TYPE', $db_type);
?>

