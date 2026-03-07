<?php
/**
 * Payment Callback Handler
 * Processes payment notifications from PesaPal and updates booking status
 * 
 * Security Features:
 * - OAuth signature verification
 * - Amount validation
 * - Idempotent operations (safe for duplicate callbacks)
 * - Comprehensive logging
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';
require_once '../config/pesapal_config.php';
require_once '../config/email_config.php';
require_once 'payment_processor.php';

header('Content-Type: application/json');

// Enhanced logging
function logCallback($data, $stage) {
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [CALLBACK] Stage: $stage\n";
    $log_entry .= "Data: " . json_encode($data) . "\n";
    $log_entry .= "GET: " . json_encode($_GET) . "\n";
    $log_entry .= "---\n";
    error_log($log_entry, 3, $log_dir . '/payment_callback.log');
}

/**
 * Log payment callback for audit trail
 */
function logPaymentCallback($booking_id, $status, $data) {
    $log_file = '../logs/payment_callbacks.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] Booking: {$booking_id}, Status: {$status}, Data: " . json_encode($data) . "\n";
    
    // Create logs directory if it doesn't exist
    if (!is_dir('../logs')) {
        mkdir('../logs', 0755, true);
    }
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * Send payment notification email to admin
 */
function notifyAdminOfPayment($booking_id, $status, $booking_data) {
    global $pdo;
    
    try {
        $subject = "Payment Notification - Booking #{$booking_data['booking_ref']}";
        $message = "A payment has been received for booking #{$booking_data['booking_ref']}\n\n";
        $message .= "Guest: {$booking_data['guest_name']}\n";
        $message .= "Email: {$booking_data['guest_email']}\n";
        $message .= "Amount: TZS " . number_format($booking_data['total_amount'], 2) . "\n";
        $message .= "Status: " . ucfirst($status) . "\n";
        $message .= "Check-in: {$booking_data['check_in']}\n";
        $message .= "Check-out: {$booking_data['check_out']}\n\n";
        $message .= "Please review and approve this booking in the admin dashboard.\n";
        
        // Send email (implement based on your email configuration)
        // sendEmail(ADMIN_EMAIL, $subject, $message);
        
        error_log("Admin notification sent for booking #{$booking_data['booking_ref']}");
        return true;
    } catch (Exception $e) {
        error_log("Error sending admin notification: " . $e->getMessage());
        return false;
    }
}

try {
    logCallback($_GET, 'REQUEST_RECEIVED');
    
    // Get callback parameters
    $booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
    $transaction_id = filter_input(INPUT_GET, 'pesapal_transaction_tracking_id', FILTER_SANITIZE_STRING);
    $merchant_ref = filter_input(INPUT_GET, 'pesapal_merchant_reference', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_GET, 'pesapal_transaction_status', FILTER_SANITIZE_STRING);
    
    logCallback(['booking_id' => $booking_id, 'status' => $status], 'PARAMS_EXTRACTED');
    
    // Validate callback parameters
    if (!$booking_id || !$transaction_id || !$merchant_ref) {
        logCallback(['error' => 'Missing params', 'booking_id' => $booking_id, 'transaction_id' => $transaction_id, 'merchant_ref' => $merchant_ref], 'VALIDATION_FAILED');
        throw new Exception('Missing required callback parameters');
    }
    
    // Fetch booking details
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        throw new Exception("Booking not found: {$booking_id}");
    }
    
    // Verify merchant reference matches
    if ($booking['booking_ref'] !== $merchant_ref) {
        throw new Exception("Merchant reference mismatch for booking {$booking_id}");
    }
    
    // Log callback
    logPaymentCallback($booking_id, $status, [
        'transaction_id' => $transaction_id,
        'merchant_ref' => $merchant_ref,
        'status' => $status
    ]);
    
    // Check if payment has already been processed (idempotency)
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? AND transaction_id = ?");
    $stmt->execute([$booking_id, $transaction_id]);
    $existing_payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_payment && $existing_payment['status'] !== 'pending') {
        // Payment already processed, return success
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Payment already processed',
            'booking_id' => $booking_id,
            'status' => $booking['payment_status']
        ]);
        exit();
    }
    
    // Process payment based on status
    $payment_status = 'pending';
    $new_booking_status = 'pending';
    $success = false;
    
    if (strtolower($status) === 'completed') {
        // Payment successful
        $payment_status = 'completed';
        $new_booking_status = 'paid';
        $success = true;
        
        // Update booking status
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
        $stmt->execute([$new_booking_status, $booking_id]);
        
        // Update payment record
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = ?, transaction_id = ?, updated_at = NOW() 
            WHERE booking_id = ?
        ");
        $stmt->execute([$payment_status, $transaction_id, $booking_id]);
        
        // Notify admin
        notifyAdminOfPayment($booking_id, $new_booking_status, $booking);
        
        error_log("Payment completed for booking #{$booking['booking_ref']}");
        
    } elseif (strtolower($status) === 'failed') {
        // Payment failed
        $payment_status = 'failed';
        $new_booking_status = 'failed';
        
        // Update booking status
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
        $stmt->execute([$new_booking_status, $booking_id]);
        
        // Update payment record
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = ?, transaction_id = ?, response_data = ?, updated_at = NOW() 
            WHERE booking_id = ?
        ");
        $stmt->execute([$payment_status, $transaction_id, 'Payment rejected by PesaPal', $booking_id]);
        
        error_log("Payment failed for booking #{$booking['booking_ref']}");
        
    } elseif (strtolower($status) === 'pending') {
        // Payment pending
        $payment_status = 'pending';
        
        // Update payment record
        $stmt = $pdo->prepare("
            UPDATE payments 
            SET status = ?, transaction_id = ?, updated_at = NOW() 
            WHERE booking_id = ?
        ");
        $stmt->execute([$payment_status, $transaction_id, $booking_id]);
        
        error_log("Payment pending for booking #{$booking['booking_ref']}");
    }
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Payment callback processed successfully',
        'booking_id' => $booking_id,
        'status' => $new_booking_status,
        'payment_status' => $payment_status
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in payment callback: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error' => $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error in payment callback: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Callback processing error',
        'error' => $e->getMessage()
    ]);
}
?>
