<?php
/**
 * Payment System Debug & Test Console
 * Tests payment endpoints and callbacks without requiring a full database
 */

session_start();

// Mock database for testing
$mock_db = [
    'bookings' => [
        1 => [
            'id' => 1,
            'booking_ref' => 'JBG-ABC123DE',
            'guest_name' => 'John Doe',
            'guest_email' => 'john@example.com',
            'guest_phone' => '+255700000000',
            'facility' => 'jbg-house',
            'room_type' => 'Deluxe',
            'check_in' => '2026-03-15',
            'check_out' => '2026-03-18',
            'total_amount' => 450000,
            'payment_status' => 'pending',
            'payment_method' => 'mobile'
        ]
    ],
    'payments' => []
];

// Determine action
$action = $_GET['action'] ?? null;
$test_mode = !empty($_GET['test']);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment System Debug Console</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
        .button-group { display: flex; gap: 10px; flex-wrap: wrap; margin: 10px 0; }
        button { padding: 10px 15px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        pre { background: #f4f4f4; padding: 12px; border-radius: 4px; overflow-x: auto; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 4px; }
        .test-input { padding: 8px; margin: 5px; min-width: 200px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        table th { background: #f0f0f0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Payment System Debug Console</h1>
        
        <div class="section">
            <h2>System Status</h2>
            <?php
                // Check database connection
                require_once 'config/db_connect.php';
                
                $db_status = '<span class="error">❌ Database connection failed</span>';
                try {
                    $stmt = $pdo->query("SELECT 1");
                    $db_status = '<span class="success">✅ Database connected</span>';
                    
                    // Check tables
                    $stmt = $pdo->query("SHOW TABLES");
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    $db_status .= '<br>Tables: ' . implode(', ', $tables);
                } catch (Exception $e) {
                    $db_status = '<span class="error">❌ Database error: ' . htmlspecialchars($e->getMessage()) . '</span>';
                }
                echo $db_status;
            ?>
        </div>

        <div class="section">
            <h2>Test Mock Booking</h2>
            <table>
                <tr>
                    <th>Field</th>
                    <th>Value</th>
                </tr>
                <?php foreach ($mock_db['bookings'][1] as $key => $value): ?>
                <tr>
                    <td><?php echo htmlspecialchars($key); ?></td>
                    <td><?php echo htmlspecialchars($value); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="section">
            <h2>Test Payment Flow</h2>
            
            <h3>1. Initiate Payment</h3>
            <form method="post" action="api/payment_processor.php" target="_blank">
                <input type="hidden" name="action" value="initiate">
                <input type="hidden" name="booking_id" value="1">
                <button type="submit">Initiate Payment (booking_id=1)</button>
            </form>

            <h3>2. Simulate Payment Callback</h3>
            <p class="info">Test various payment scenarios:</p>
            <div class="button-group">
                <form method="get" action="api/payment_callback.php" target="_blank" style="display: inline;">
                    <input type="hidden" name="booking_id" value="1">
                    <input type="hidden" name="pesapal_merchant_reference" value="JBG-ABC123DE">
                    <input type="hidden" name="pesapal_transaction_tracking_id" value="TRX-1-12345-abcd">
                    <input type="hidden" name="pesapal_transaction_status" value="completed">
                    <button type="submit" style="background: #28a745;">✅ Completed Payment</button>
                </form>

                <form method="get" action="api/payment_callback.php" target="_blank" style="display: inline;">
                    <input type="hidden" name="booking_id" value="1">
                    <input type="hidden" name="pesapal_merchant_reference" value="JBG-ABC123DE">
                    <input type="hidden" name="pesapal_transaction_tracking_id" value="TRX-1-12345-abcd">
                    <input type="hidden" name="pesapal_transaction_status" value="failed">
                    <button type="submit" style="background: #dc3545;">❌ Failed Payment</button>
                </form>

                <form method="get" action="api/payment_callback.php" target="_blank" style="display: inline;">
                    <input type="hidden" name="booking_id" value="1">
                    <input type="hidden" name="pesapal_merchant_reference" value="JBG-ABC123DE">
                    <input type="hidden" name="pesapal_transaction_tracking_id" value="TRX-1-12345-abcd">
                    <input type="hidden" name="pesapal_transaction_status" value="pending">
                    <button type="submit" style="background: #ffc107;">⏳ Pending Payment</button>
                </form>
            </div>

            <h3>3. Check Payment Status</h3>
            <form method="post" action="api/payment_processor.php" target="_blank">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="booking_id" value="1">
                <button type="submit">Check Payment Status</button>
            </form>
        </div>

        <div class="section">
            <h2>Logs Preview</h2>
            <h3>Payment Callbacks Log:</h3>
            <pre><?php
                $log_file = 'logs/payment_callbacks.log';
                if (file_exists($log_file)) {
                    echo htmlspecialchars(file_get_contents($log_file));
                } else {
                    echo "Log file not found. Make sure logs/ directory exists.";
                }
            ?></pre>

            <h3>Payment Transactions Log:</h3>
            <pre><?php
                $log_file = 'logs/payment_transactions.log';
                if (file_exists($log_file)) {
                    echo htmlspecialchars(file_get_contents($log_file));
                } else {
                    echo "Log file not found.";
                }
            ?></pre>
        </div>

        <div class="section">
            <h2>Setup Database</h2>
            <p>Click below to initialize the database with the schema:</p>
            <a href="setup_database.php" target="_blank"><button>🗄️ Initialize Database</button></a>
        </div>

        <div class="section">
            <h2>Main App Links</h2>
            <p>
                <a href="index.php" target="_blank"><button>📝 Create Booking</button></a>
                <a href="admin/dashboard.php" target="_blank"><button>👨‍💼 Admin Dashboard</button></a>
                <a href="booking_received.php?booking_id=1&ref=JBG-ABC123DE" target="_blank"><button>💳 Review Booking</button></a>
            </p>
        </div>
    </div>
</body>
</html>
