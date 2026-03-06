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

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get booking ID from POST
$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

try {
    // Initialize payment processor
    $processor = new PaymentProcessor(
        $pdo,
        PESAPAL_CONSUMER_KEY,
        PESAPAL_CONSUMER_SECRET,
        PESAPAL_CHECKOUT_URL
    );
    
    // Initiate payment
    $result = $processor->initiatePayment($booking_id);
    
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
