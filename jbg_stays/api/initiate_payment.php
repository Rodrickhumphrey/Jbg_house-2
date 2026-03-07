<?php
/**
 * Initiate Payment
 * Handles payment initiation requests using the PaymentProcessor class
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';
require_once '../config/pesapal_config.php';
require_once '../config/payment_config.php';
require_once 'payment_processor.php';

// Enhanced logging
function logInitiation($data, $stage) {
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [INITIATE] Stage: $stage\n";
    $log_entry .= "Data: " . json_encode($data) . "\n";
    $log_entry .= "---\n";
    error_log($log_entry, 3, $log_dir . '/payment_initiate.log');
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

logInitiation($_POST, 'REQUEST_RECEIVED');

// Get booking ID from POST
$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

try {
    logInitiation(['booking_id' => $booking_id], 'VALIDATION_PASSED');
    
    // Initialize payment processor
    $processor = new PaymentProcessor(
        $pdo,
        PESAPAL_CONSUMER_KEY,
        PESAPAL_CONSUMER_SECRET,
        PESAPAL_CHECKOUT_URL
    );
    
    // Initiate payment
    $result = $processor->initiatePayment($booking_id);
    logInitiation($result, 'PROCESSOR_RESPONSE');
    
    // Log the initiation
    logPaymentTransaction($booking_id, 'initiate', $result);
    
    // Return result
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode($result);
    
} catch (PDOException $e) {
    error_log("Payment initiation error: " . $e->getMessage());
    logPaymentError($booking_id, 'Database error', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Payment initiation failed: ' . $e->getMessage(),
        'code' => 'DB_ERROR',
        'debug' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    logPaymentError($booking_id, 'Unexpected error', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage(),
        'code' => 'UNKNOWN_ERROR',
        'debug' => $e->getMessage()
    ]);
}
?>
