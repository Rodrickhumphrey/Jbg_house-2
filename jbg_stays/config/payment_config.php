<?php
/**
 * Payment Configuration
 * Centralized payment system settings and helper functions
 */

// Payment Gateway Settings
define('PAYMENT_GATEWAY', 'pesapal'); // Can be 'pesapal', 'stripe', 'mpesa', etc.
define('PAYMENT_CURRENCY', 'TZS');
define('PAYMENT_MIN_AMOUNT', 10000); // Minimum payment amount in TZS
define('PAYMENT_MAX_AMOUNT', 10000000); // Maximum payment amount in TZS

// Payment Status Constants
define('PAYMENT_STATUS_PENDING', 'pending');
define('PAYMENT_STATUS_INITIATED', 'initiated');
define('PAYMENT_STATUS_PROCESSING', 'processing');
define('PAYMENT_STATUS_COMPLETED', 'completed');
define('PAYMENT_STATUS_FAILED', 'failed');
define('PAYMENT_STATUS_CANCELLED', 'cancelled');
define('PAYMENT_STATUS_REFUNDED', 'refunded');

// Booking Status Constants
define('BOOKING_STATUS_PENDING', 'pending');
define('BOOKING_STATUS_PAID', 'paid');
define('BOOKING_STATUS_CONFIRMED', 'Confirmed');
define('BOOKING_STATUS_FAILED', 'failed');
define('BOOKING_STATUS_CANCELLED', 'cancelled');

// Payment Timeout Settings
define('PAYMENT_TIMEOUT_MINUTES', 30); // Payment must be completed within 30 minutes
define('PAYMENT_RETRY_ATTEMPTS', 3);
define('PAYMENT_RETRY_DELAY_SECONDS', 60);

// Email Notification Settings
define('SEND_PAYMENT_NOTIFICATIONS', true);
define('SEND_ADMIN_NOTIFICATIONS', true);
define('SEND_GUEST_RECEIPTS', true);

// Logging Settings
define('LOG_PAYMENT_TRANSACTIONS', true);
define('LOG_PAYMENT_ERRORS', true);
define('LOG_PAYMENT_CALLBACKS', true);

/**
 * Format currency amount for display
 * @param float $amount Amount in TZS
 * @param string $currency Currency code (default: TZS)
 * @return string Formatted currency string
 */
function formatCurrency($amount, $currency = PAYMENT_CURRENCY) {
    return $currency . ' ' . number_format($amount, 2, '.', ',');
}

/**
 * Validate payment amount
 * @param float $amount Amount to validate
 * @return array Validation result with 'valid' and 'message' keys
 */
function validatePaymentAmount($amount) {
    if (!is_numeric($amount) || $amount <= 0) {
        return [
            'valid' => false,
            'message' => 'Payment amount must be a positive number'
        ];
    }
    
    if ($amount < PAYMENT_MIN_AMOUNT) {
        return [
            'valid' => false,
            'message' => 'Payment amount is below minimum (' . formatCurrency(PAYMENT_MIN_AMOUNT) . ')'
        ];
    }
    
    if ($amount > PAYMENT_MAX_AMOUNT) {
        return [
            'valid' => false,
            'message' => 'Payment amount exceeds maximum (' . formatCurrency(PAYMENT_MAX_AMOUNT) . ')'
        ];
    }
    
    return [
        'valid' => true,
        'message' => 'Payment amount is valid'
    ];
}

/**
 * Check if payment has expired
 * @param DateTime $initiated_time Time when payment was initiated
 * @return bool True if payment has expired
 */
function isPaymentExpired($initiated_time) {
    $now = new DateTime();
    $timeout = new DateInterval('PT' . PAYMENT_TIMEOUT_MINUTES . 'M');
    $expiry_time = (new DateTime($initiated_time))->add($timeout);
    return $now > $expiry_time;
}

/**
 * Generate payment reference number
 * @param int $booking_id Booking ID
 * @return string Unique payment reference
 */
function generatePaymentReference($booking_id) {
    return 'PAY-' . $booking_id . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

/**
 * Generate transaction tracking ID
 * @param int $booking_id Booking ID
 * @return string Unique transaction tracking ID
 */
function generateTransactionTrackingId($booking_id) {
    return 'TRX-' . $booking_id . '-' . time() . '-' . bin2hex(random_bytes(4));
}

/**
 * Get payment status label
 * @param string $status Payment status code
 * @return string Human-readable status label
 */
function getPaymentStatusLabel($status) {
    $labels = [
        PAYMENT_STATUS_PENDING => 'Awaiting Payment',
        PAYMENT_STATUS_INITIATED => 'Payment Initiated',
        PAYMENT_STATUS_PROCESSING => 'Processing',
        PAYMENT_STATUS_COMPLETED => 'Payment Received',
        PAYMENT_STATUS_FAILED => 'Payment Failed',
        PAYMENT_STATUS_CANCELLED => 'Payment Cancelled',
        PAYMENT_STATUS_REFUNDED => 'Refunded'
    ];
    
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Get payment status badge color
 * @param string $status Payment status code
 * @return string Bootstrap badge color class
 */
function getPaymentStatusColor($status) {
    $colors = [
        PAYMENT_STATUS_PENDING => 'warning',
        PAYMENT_STATUS_INITIATED => 'info',
        PAYMENT_STATUS_PROCESSING => 'info',
        PAYMENT_STATUS_COMPLETED => 'success',
        PAYMENT_STATUS_FAILED => 'danger',
        PAYMENT_STATUS_CANCELLED => 'secondary',
        PAYMENT_STATUS_REFUNDED => 'secondary'
    ];
    
    return $colors[$status] ?? 'secondary';
}

/**
 * Get booking status label
 * @param string $status Booking status code
 * @return string Human-readable status label
 */
function getBookingStatusLabel($status) {
    $labels = [
        BOOKING_STATUS_PENDING => 'Awaiting Payment',
        BOOKING_STATUS_PAID => 'Payment Received',
        BOOKING_STATUS_CONFIRMED => 'Confirmed',
        BOOKING_STATUS_FAILED => 'Payment Failed',
        BOOKING_STATUS_CANCELLED => 'Cancelled'
    ];
    
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Get booking status badge color
 * @param string $status Booking status code
 * @return string Bootstrap badge color class
 */
function getBookingStatusColor($status) {
    $colors = [
        BOOKING_STATUS_PENDING => 'warning',
        BOOKING_STATUS_PAID => 'info',
        BOOKING_STATUS_CONFIRMED => 'success',
        BOOKING_STATUS_FAILED => 'danger',
        BOOKING_STATUS_CANCELLED => 'secondary'
    ];
    
    return $colors[$status] ?? 'secondary';
}

/**
 * Log payment transaction
 * @param int $booking_id Booking ID
 * @param string $action Action performed
 * @param array $data Additional data to log
 */
function logPaymentTransaction($booking_id, $action, $data = []) {
    if (!LOG_PAYMENT_TRANSACTIONS) {
        return;
    }
    
    $log_file = __DIR__ . '/../logs/payment_transactions.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] Booking: {$booking_id}, Action: {$action}, Data: " . json_encode($data) . "\n";
    
    // Create logs directory if it doesn't exist
    if (!is_dir(__DIR__ . '/../logs')) {
        mkdir(__DIR__ . '/../logs', 0755, true);
    }
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * Log payment error
 * @param int $booking_id Booking ID
 * @param string $error Error message
 * @param array $context Additional context
 */
function logPaymentError($booking_id, $error, $context = []) {
    if (!LOG_PAYMENT_ERRORS) {
        return;
    }
    
    $log_file = __DIR__ . '/../logs/payment_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] Booking: {$booking_id}, Error: {$error}, Context: " . json_encode($context) . "\n";
    
    // Create logs directory if it doesn't exist
    if (!is_dir(__DIR__ . '/../logs')) {
        mkdir(__DIR__ . '/../logs', 0755, true);
    }
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    error_log("Payment Error - Booking {$booking_id}: {$error}");
}

/**
 * Calculate room pricing based on room type and number of nights
 * @param string $room_type Room type
 * @param int $nights Number of nights
 * @return float Total price
 */
function calculateRoomPrice($room_type, $nights = 1) {
    $price_per_night = 100000; // Default fallback in TZS
    
    if (stripos($room_type, 'Deluxe') !== false) {
        $price_per_night = 150000;
    } elseif (stripos($room_type, 'Standard') !== false) {
        $price_per_night = 80000;
    } elseif (stripos($room_type, 'Family') !== false) {
        $price_per_night = 250000;
    }
    
    return $price_per_night * max(1, $nights);
}

/**
 * Get payment method label
 * @param string $method Payment method code
 * @return string Human-readable method label
 */
function getPaymentMethodLabel($method) {
    $labels = [
        'mobile' => 'Mobile Money (PesaPal)',
        'bank' => 'Bank Transfer',
        'card' => 'Credit/Debit Card',
        'mpesa' => 'M-Pesa',
        'airtel' => 'Airtel Money'
    ];
    
    return $labels[$method] ?? ucfirst($method);
}

/**
 * Validate payment callback signature
 * @param array $params Callback parameters
 * @param string $signature Provided signature
 * @param string $secret Shared secret
 * @return bool Signature is valid
 */
function validateCallbackSignature($params, $signature, $secret) {
    // Sort parameters
    ksort($params);
    
    // Build signature string
    $signature_string = '';
    foreach ($params as $key => $value) {
        if ($key !== 'signature' && $key !== 'oauth_signature') {
            $signature_string .= $key . '=' . $value;
        }
    }
    
    // Generate signature
    $calculated_signature = hash_hmac('sha256', $signature_string, $secret);
    
    // Compare signatures
    return hash_equals($calculated_signature, $signature);
}
?>
