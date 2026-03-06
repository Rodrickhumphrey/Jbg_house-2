<?php
/**
 * Payment Processor - Handles all payment-related operations
 * Integrates with PesaPal payment gateway
 * 
 * Features:
 * - OAuth signature generation for secure PesaPal API calls
 * - Payment initiation and verification
 * - Transaction tracking and logging
 * - Error handling and retry logic
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';
require_once '../config/pesapal_config.php';

class PaymentProcessor {
    private $pdo;
    private $consumer_key;
    private $consumer_secret;
    private $pesapal_url;
    
    public function __construct($pdo, $consumer_key, $consumer_secret, $pesapal_url) {
        $this->pdo = $pdo;
        $this->consumer_key = $consumer_key;
        $this->consumer_secret = $consumer_secret;
        $this->pesapal_url = $pesapal_url;
    }
    
    /**
     * Generate OAuth signature for PesaPal API requests
     * @param string $url The API endpoint URL
     * @param array $params Request parameters
     * @param string $method HTTP method (GET, POST)
     * @return string OAuth signature
     */
    public function generateOAuthSignature($url, $params = [], $method = 'POST') {
        // Create signature base string
        $base_params = [
            'oauth_consumer_key' => $this->consumer_key,
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => time(),
            'oauth_nonce' => uniqid(),
            'oauth_version' => '1.0'
        ];
        
        // Merge all parameters
        $all_params = array_merge($base_params, $params);
        ksort($all_params);
        
        // Build parameter string
        $param_string = '';
        foreach ($all_params as $key => $value) {
            if ($param_string) $param_string .= '&';
            $param_string .= urlencode($key) . '=' . urlencode($value);
        }
        
        // Create signature base string
        $signature_base_string = strtoupper($method) . '&' . 
                                urlencode($url) . '&' . 
                                urlencode($param_string);
        
        // Create signing key
        $signing_key = urlencode($this->consumer_secret) . '&';
        
        // Generate HMAC-SHA1 signature
        $signature = base64_encode(hash_hmac('sha1', $signature_base_string, $signing_key, true));
        
        return $signature;
    }
    
    /**
     * Initiate a payment transaction
     * @param int $booking_id The booking ID
     * @param array $additional_params Optional additional parameters
     * @return array Result with payment URL or error
     */
    public function initiatePayment($booking_id, $additional_params = []) {
        try {
            // Fetch booking details
            $stmt = $this->pdo->prepare("SELECT * FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                return [
                    'success' => false,
                    'message' => 'Booking not found',
                    'code' => 'BOOKING_NOT_FOUND'
                ];
            }
            
            // Validate booking status
            if ($booking['payment_status'] !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'Payment already processed for this booking',
                    'code' => 'PAYMENT_ALREADY_PROCESSED'
                ];
            }
            
            // Validate amount
            if ($booking['total_amount'] <= 0) {
                return [
                    'success' => false,
                    'message' => 'Invalid booking amount',
                    'code' => 'INVALID_AMOUNT'
                ];
            }
            
            // Generate transaction reference
            $transaction_ref = 'TRX-' . $booking_id . '-' . time() . '-' . bin2hex(random_bytes(4));
            
            // Prepare payment parameters
            $payment_params = [
                'pesapal_merchant_reference' => $booking['booking_ref'],
                'pesapal_amount' => number_format($booking['total_amount'], 2, '.', ''),
                'pesapal_transaction_tracking_id' => $transaction_ref,
                'pesapal_description' => $this->buildPaymentDescription($booking),
                'pesapal_type' => 'MERCHANT',
                'pesapal_first_name' => $booking['guest_name'],
                'pesapal_last_name' => '',
                'pesapal_email' => $booking['guest_email'],
                'pesapal_phone_number' => $booking['guest_phone'],
                'pesapal_currency' => 'TZS'
            ];
            
            // Add callback URL
            $callback_url = $this->buildCallbackUrl($booking_id, $transaction_ref);
            $payment_params['pesapal_callback_url'] = $callback_url;
            
            // Generate OAuth signature
            $signature = $this->generateOAuthSignature($this->pesapal_url, $payment_params);
            $payment_params['oauth_signature'] = $signature;
            
            // Build checkout URL
            $checkout_url = $this->pesapal_url . '?' . http_build_query($payment_params);
            
            // Record payment initiation in database
            $stmt = $this->pdo->prepare("
                INSERT INTO payments (booking_id, amount, status, response_data, transaction_id) 
                VALUES (?, ?, 'initiated', ?, ?)
                ON DUPLICATE KEY UPDATE 
                status = 'initiated', 
                response_data = ?, 
                transaction_id = ?,
                updated_at = NOW()
            ");
            $stmt->execute([
                $booking_id,
                $booking['total_amount'],
                json_encode($payment_params),
                $transaction_ref,
                json_encode($payment_params),
                $transaction_ref
            ]);
            
            // Log payment initiation
            error_log("Payment initiated for booking #{$booking['booking_ref']}, TRX: {$transaction_ref}");
            
            return [
                'success' => true,
                'payment_url' => $checkout_url,
                'transaction_ref' => $transaction_ref,
                'message' => 'Payment initiated successfully'
            ];
            
        } catch (PDOException $e) {
            error_log("Database error in initiatePayment: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Database error occurred: ' . $e->getMessage(),
                'code' => 'DB_ERROR',
                'debug' => $e->getMessage()
            ];
        } catch (Exception $e) {
            error_log("Error in initiatePayment: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
                'code' => 'UNKNOWN_ERROR',
                'debug' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Verify payment status with PesaPal API
     * @param string $transaction_tracking_id PesaPal transaction tracking ID
     * @param string $merchant_reference Merchant reference
     * @return array Payment status information
     */
    public function verifyPaymentWithPesaPal($transaction_tracking_id, $merchant_reference) {
        try {
            // Build verification parameters
            $verify_params = [
                'pesapal_merchant_reference' => $merchant_reference,
                'pesapal_transaction_tracking_id' => $transaction_tracking_id
            ];
            
            // Generate OAuth signature for verification
            $verify_url = str_replace('PostPesapalDirectOrderV4', 'QueryPaymentDetails', $this->pesapal_url);
            $signature = $this->generateOAuthSignature($verify_url, $verify_params, 'GET');
            $verify_params['oauth_signature'] = $signature;
            
            // Make API call to PesaPal
            $verify_url_with_params = $verify_url . '?' . http_build_query($verify_params);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $verify_url_with_params);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200 && $response) {
                // Parse response
                parse_str($response, $result);
                return [
                    'success' => true,
                    'status' => $result['pesapal_transaction_status'] ?? 'unknown',
                    'amount' => $result['pesapal_amount'] ?? 0,
                    'data' => $result
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to verify payment with PesaPal',
                    'http_code' => $http_code
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error verifying payment with PesaPal: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Verification error',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update booking payment status
     * @param int $booking_id Booking ID
     * @param string $status New payment status
     * @param array $payment_data Payment response data
     * @return bool Success status
     */
    public function updatePaymentStatus($booking_id, $status, $payment_data = []) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE bookings 
                SET payment_status = ? 
                WHERE id = ?
            ");
            $stmt->execute([$status, $booking_id]);
            
            // Update payment record
            $stmt = $this->pdo->prepare("
                UPDATE payments 
                SET status = ?, response_data = ?, updated_at = NOW() 
                WHERE booking_id = ?
            ");
            $stmt->execute([
                $status === 'paid' ? 'completed' : $status,
                json_encode($payment_data),
                $booking_id
            ]);
            
            error_log("Payment status updated for booking ID {$booking_id}: {$status}");
            return true;
            
        } catch (PDOException $e) {
            error_log("Error updating payment status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Build payment description from booking details
     * @param array $booking Booking data
     * @return string Payment description
     */
    private function buildPaymentDescription($booking) {
        $facility_name = $booking['facility'] === 'jbg-executive' ? 'JBG Executive' : 'JBG House';
        return "Hotel booking at {$facility_name} - {$booking['room_type']} room for " . 
               $booking['check_in'] . " to " . $booking['check_out'];
    }
    
    /**
     * Build callback URL for PesaPal redirect
     * @param int $booking_id Booking ID
     * @param string $transaction_ref Transaction reference
     * @return string Callback URL
     */
    private function buildCallbackUrl($booking_id, $transaction_ref) {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return "{$protocol}://{$host}/jbg_stays/pesapal_callback.php?booking_id={$booking_id}&trx_id=" . urlencode($transaction_ref);
    }
    
    /**
     * Get payment history for a booking
     * @param int $booking_id Booking ID
     * @return array Payment records
     */
    public function getPaymentHistory($booking_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM payments 
                WHERE booking_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$booking_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching payment history: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Validate payment amount
     * @param float $amount Amount to validate
     * @param float $expected_amount Expected amount
     * @param float $tolerance Tolerance percentage (default 1%)
     * @return bool Validation result
     */
    public function validatePaymentAmount($amount, $expected_amount, $tolerance = 0.01) {
        $min_amount = $expected_amount * (1 - $tolerance);
        $max_amount = $expected_amount * (1 + $tolerance);
        return $amount >= $min_amount && $amount <= $max_amount;
    }
}

// Initialize and export payment processor
$payment_processor = new PaymentProcessor(
    $pdo,
    PESAPAL_CONSUMER_KEY,
    PESAPAL_CONSUMER_SECRET,
    PESAPAL_CHECKOUT_URL
);

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    
    if (!$booking_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        exit();
    }
    
    switch ($action) {
        case 'initiate':
            $result = $payment_processor->initiatePayment($booking_id);
            http_response_code($result['success'] ? 200 : 400);
            echo json_encode($result);
            break;
            
        case 'verify':
            $transaction_id = filter_input(INPUT_POST, 'transaction_id', FILTER_SANITIZE_STRING);
            $merchant_ref = filter_input(INPUT_POST, 'merchant_ref', FILTER_SANITIZE_STRING);
            
            if (!$transaction_id || !$merchant_ref) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Missing verification parameters']);
                exit();
            }
            
            $result = $payment_processor->verifyPaymentWithPesaPal($transaction_id, $merchant_ref);
            http_response_code($result['success'] ? 200 : 400);
            echo json_encode($result);
            break;
            
        case 'status':
            $history = $payment_processor->getPaymentHistory($booking_id);
            echo json_encode(['success' => true, 'history' => $history]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit();
}
?>
