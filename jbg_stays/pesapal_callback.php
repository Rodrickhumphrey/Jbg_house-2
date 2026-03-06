<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db_connect.php';
require_once 'config/pesapal_config.php';
require_once 'config/email_config.php';

/**
 * IMPORTANT SECURITY NOTE:
 * In PRODUCTION, you MUST verify the payment with PesaPal's API to ensure the payment was actually made.
 * This implementation assumes the callback parameters are trusted. 
 * 
 * For proper implementation:
 * 1. Generate OAuth signature using PESAPAL_CONSUMER_SECRET
 * 2. Make an API call to PesaPal to verify the transaction_tracking_id
 * 3. Compare the returned amount and status before updating the database
 * 4. Implement webhook handlers for asynchronous payment confirmations
 * 
 * See: https://developer.pesapal.com/ for API documentation
 */

// Get callback parameters from PesaPal
$booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
$reference = filter_input(INPUT_GET, 'pesapal_merchant_reference', FILTER_SANITIZE_STRING);
$tracking_id = filter_input(INPUT_GET, 'pesapal_transaction_tracking_id', FILTER_SANITIZE_STRING);
$status = filter_input(INPUT_GET, 'pesapal_transaction_status', FILTER_SANITIZE_STRING);

// If no parameters, show error
if (!$booking_id) {
    $error = "Invalid payment callback - no booking ID found";
    $payment_status = 'failed';
} else {
    try {
        // Fetch booking details
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            $error = "Booking not found";
            $payment_status = 'failed';
        } else {
            // Query PesaPal to verify payment status
            // In development/sandbox, we'll simulate this
            // In production, you need to make an API call to verify
            
            $payment_status = 'failed'; // default
            error_log("PesaPal Callback - Booking: $booking_id, Status: $status, Reference: $reference");

            // Check payment status from PesaPal parameters
            if ($status && strtolower($status) === 'completed') {
                $payment_status = 'success';
                
                // Update booking to paid
                $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid' WHERE id = ?");
                $stmt->execute([$booking_id]);

                // Update payment record
                $stmt = $pdo->prepare("UPDATE payments SET status = 'completed', response_data = ? WHERE booking_id = ?");
                $stmt->execute([$tracking_id, $booking_id]);

                // Send payment received notification to admin
                error_log("Payment successful for booking #" . $booking['booking_ref']);

            } elseif ($status && strtolower($status) === 'failed') {
                $payment_status = 'failed';
                
                // Update booking to failed
                $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'failed' WHERE id = ?");
                $stmt->execute([$booking_id]);

                // Update payment record
                $stmt = $pdo->prepare("UPDATE payments SET status = 'failed', response_data = ? WHERE booking_id = ?");
                $stmt->execute(['Payment rejected by PesaPal', $booking_id]);

                error_log("Payment failed for booking #" . $booking['booking_ref']);

            } elseif ($status && strtolower($status) === 'pending') {
                $payment_status = 'pending';
                
                // Update payment record to pending
                $stmt = $pdo->prepare("UPDATE payments SET status = 'pending', response_data = ? WHERE booking_id = ?");
                $stmt->execute([$tracking_id, $booking_id]);

                error_log("Payment pending for booking #" . $booking['booking_ref']);
            } else {
                $payment_status = 'failed';
                error_log("Unknown payment status for booking #" . $booking['booking_ref'] . ": " . $status);
            }

            $error = null;
        }

    } catch (PDOException $e) {
        error_log("Database error in PesaPal callback: " . $e->getMessage());
        $error = "Database error occurred";
        $payment_status = 'failed';
    } catch (Exception $e) {
        error_log("Error in PesaPal callback: " . $e->getMessage());
        $error = "An error occurred processing your payment";
        $payment_status = 'failed';
    }
}

// Store in session for display
$_SESSION['payment_status'] = $payment_status;
$_SESSION['booking_id'] = $booking_id;
if (isset($booking)) {
    $_SESSION['booking_ref'] = $booking['booking_ref'];
    $_SESSION['guest_name'] = $booking['guest_name'];
    $_SESSION['guest_email'] = $booking['guest_email'];
}
$_SESSION['payment_error'] = $error;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: var(--background);
            color: var(--body-text);
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .payment-card {
            background-color: var(--card-bg);
            border: 1px solid var(--lovable-border);
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 3rem;
            text-align: center;
            max-width: 600px;
            width: 100%;
        }
        .icon {
            font-size: 4rem;
            margin-bottom: 2rem;
            text-shadow: 0 0 20px rgba(198, 164, 92, 0.2);
        }
        .success-icon {
            color: #28a745;
        }
        .failed-icon {
            color: #dc3545;
        }
        .pending-icon {
            color: var(--gold-accent);
        }
        .details-box {
            background-color: rgba(198, 164, 92, 0.1);
            border: 1px solid var(--gold-accent);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: left;
            margin: 2rem 0;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
        }
        .detail-label {
            color: var(--gold-accent);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="payment-card">
        <?php if ($payment_status === 'success'): ?>
            <div class="icon success-icon"><i class="fas fa-check-circle"></i></div>
            <h1 class="mb-3 text-white">Payment Successful!</h1>
            <p class="lead text-light mb-4">Your payment has been received and is being processed.</p>
            
            <div class="details-box">
                <div class="detail-item">
                    <span class="detail-label">Booking Reference:</span>
                    <span class="text-white fw-bold">#<?php echo htmlspecialchars($booking['booking_ref'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Amount:</span>
                    <span class="text-success fw-bold">TZS <?php echo number_format($booking['total_amount'] ?? 0); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="badge bg-success">Payment Confirmed</span>
                </div>
            </div>

            <p class="text-muted mb-4" style="font-size: 0.9rem;">
                <i class="fas fa-info-circle me-2"></i>
                Our team will verify and activate your booking shortly. You'll receive a confirmation email within a few minutes.
            </p>

            <a href="index.php" class="btn btn-primary btn-lg rounded-pill px-5">Return to Home</a>

        <?php elseif ($payment_status === 'failed'): ?>
            <div class="icon failed-icon"><i class="fas fa-times-circle"></i></div>
            <h1 class="mb-3 text-white text-danger">Payment Failed</h1>
            <p class="lead text-light mb-4">Unfortunately, your payment could not be processed.</p>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger border-0 rounded-3 mb-4">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="details-box">
                <div class="detail-item">
                    <span class="detail-label">Booking Reference:</span>
                    <span class="text-white fw-bold">#<?php echo htmlspecialchars($booking['booking_ref'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Attempted Amount:</span>
                    <span class="text-danger fw-bold">TZS <?php echo number_format($booking['total_amount'] ?? 0); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="badge bg-danger">Payment Failed</span>
                </div>
            </div>

            <p class="text-muted mb-4" style="font-size: 0.9rem;">
                <i class="fas fa-question-circle me-2"></i>
                Please check your payment details and try again, or contact our support team for assistance.
            </p>

            <div class="d-grid gap-2">
                <a href="booking_received.php?booking_id=<?php echo $booking_id; ?>" class="btn btn-warning btn-lg rounded-pill mb-2">
                    <i class="fas fa-redo me-2"></i>Try Payment Again
                </a>
                <a href="index.php" class="btn btn-outline-secondary btn-lg rounded-pill">
                    Return to Home
                </a>
            </div>

        <?php else: ?>
            <div class="icon pending-icon"><i class="fas fa-hourglass-start"></i></div>
            <h1 class="mb-3 text-white">Payment Pending</h1>
            <p class="lead text-light mb-4">Your payment is being processed. Please wait...</p>
            
            <div class="details-box">
                <div class="detail-item">
                    <span class="detail-label">Booking Reference:</span>
                    <span class="text-white fw-bold">#<?php echo htmlspecialchars($booking['booking_ref'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="badge bg-warning">Processing...</span>
                </div>
            </div>

            <p class="text-muted mb-4" style="font-size: 0.9rem;">
                <i class="fas fa-info-circle me-2"></i>
                Please do not close this window. You'll be notified once the payment is confirmed.
            </p>

            <script>
                // Auto-refresh every 5 seconds for pending status
                setTimeout(() => {
                    location.reload();
                }, 5000);
            </script>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
