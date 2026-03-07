<?php
/**
 * Enhanced Setup Script - Auto-detects best DB option
 * Tries MySQL first, falls back to SQLite if needed
 */

$db_type = 'unknown';
$db_status = '';
$success = false;

// Try MySQL first
try {
    $pdo = new PDO("mysql:host=localhost", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS jbg_stays_db");
    $pdo->exec("USE jbg_stays_db");
    
    // Read and execute schema
    $schema_sql = file_get_contents(__DIR__ . '/database/schema.sql');
    $statements = array_filter(array_map('trim', preg_split('/;(?=\s*$)/m', $schema_sql)));
    
    foreach ($statements as $stmt) {
        if (trim($stmt) && !@preg_match('/^\s*(CREATE DATABASE|USE)\s+/i', $stmt)) {
            $pdo->exec($stmt);
        }
    }
    
    $db_type = 'MySQL';
    $db_status = '✅ MySQL database initialized successfully!';
    $success = true;
    
} catch (PDOException $e) {
    $db_status .= "<p style='color: #dc3545;'>MySQL Connection Failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    
    // Fall back to SQLite
    try {
        $db_file = __DIR__ . '/jbg_stays.sqlite';
        $pdo = new PDO("sqlite:$db_file");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create tables with SQLite syntax
        $pdo->exec("DROP TABLE IF EXISTS bookings");
        $pdo->exec("DROP TABLE IF EXISTS payments");
        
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
        
        // Create admin table
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insert test data
        $pdo->exec("INSERT INTO bookings (booking_ref, guest_name, guest_email, guest_phone, facility, room_type, check_in, check_out, total_amount, payment_status, payment_method) 
                   VALUES ('JBG-ABC123DE', 'John Doe', 'john@example.com', '+255700000000', 'jbg-house', 'Deluxe', '2026-03-15', '2026-03-18', 450000, 'pending', 'mobile')");
        
        $db_type = 'SQLite';
        $db_status = "<div style='background: #d4edda; padding: 10px; border-radius: 4px;'><strong>⚠️ Using SQLite (MySQL unavailable)</strong><br/>Database file: <code>jbg_stays.sqlite</code><br/>✅ SQLite database initialized for testing</div>";
        $success = true;
        
    } catch (Exception $e2) {
        $db_status .= "<p style='color: #dc3545;'>SQLite also failed: " . htmlspecialchars($e2->getMessage()) . "</p>";
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>JBG Stays - Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .status { padding: 15px; margin: 20px 0; border-radius: 4px; }
        .success { background: #d4edda; border: 1px solid #28a745; color: #155724; }
        .error { background: #f8d7da; border: 1px solid #dc3545; color: #721c24; }
        .info { background: #d1ecf1; border: 1px solid #0c5460; color: #0c5460; padding: 15px; margin: 15px 0; border-radius: 4px; }
        a { color: #007bff; text-decoration: none; }
        a:hover { text-decoration: underline; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px 5px 10px 0; }
        button:hover { background: #0056b3; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ JBG Stays Database Setup</h1>
        
        <div class="status <?php echo $success ? 'success' : 'error'; ?>">
            <strong><?php echo $db_type ? "Database Type: $db_type" : "Status Unknown"; ?></strong><br>
            <?php echo $db_status; ?>
        </div>

        <?php if ($success): ?>
            <div class="info">
                <strong>✅ Setup Complete!</strong><br>
                Your database is ready. You can now proceed to:
            </div>

            <div style="text-align: center; margin: 20px 0;">
                <a href="index.php"><button>📝 Create a Booking</button></a>
                <a href="debug_console.php"><button>🔧 Payment Debug Console</button></a>
                <a href="admin/dashboard.php"><button>👨‍💼 Admin Dashboard</button></a>
            </div>

            <div class="info">
                <strong>Next Steps:</strong>
                <ol>
                    <li>Create a test booking on the Booking page</li>
                    <li>Click "Pay Now" to test the payment flow</li>
                    <li>Use the Debug Console to test callbacks</li>
                    <li>Check the Admin Dashboard to see payment status</li>
                </ol>
            </div>
        <?php else: ?>
            <div class="info" style="border-color: #dc3545; background: #f8d7da; color: #721c24;">
                <strong>⚠️ Database Setup Failed</strong><br>
                Neither MySQL nor SQLite could be initialized. Please:
                <ol>
                    <li>Make sure XAMPP MySQL service is running</li>
                    <li>Check the <code>logs/</code> directory has write permissions</li>
                    <li>Try restarting MySQL via XAMPP Control Panel</li>
                </ol>
            </div>
        <?php endif; ?>

        <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
        
        <h3>System Information</h3>
        <ul>
            <li><strong>PHP Version:</strong> <?php echo phpversion(); ?></li>
            <li><strong>MySQL Support:</strong> <?php echo extension_loaded('pdo_mysql') ? '✅ Yes' : '❌ No'; ?></li>
            <li><strong>SQLite Support:</strong> <?php echo extension_loaded('pdo_sqlite') ? '✅ Yes' : '❌ No'; ?></li>
            <li><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></li>
        </ul>
    </div>
</body>
</html>
