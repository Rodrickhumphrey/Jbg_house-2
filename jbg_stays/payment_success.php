<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db_connect.php';
require_once 'config/email_config.php';

$booking_id = $_GET['booking_id'] ?? 0;

if ($booking_id) {
    try {
        // Fetch booking details
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            // Update booking status to paid
            $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'paid' WHERE id = ?");
            $stmt->execute([$booking_id]);

            $stmt = $pdo->prepare("UPDATE payments SET status = 'completed' WHERE booking_id = ?");
            $stmt->execute([$booking_id]);
            
            // Send booking confirmation email
            sendBookingConfirmationEmail($booking);
        }
    } catch (Exception $e) {
        error_log("Payment Success Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background-color: var(--background); color: var(--body-text); font-family: 'Inter', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .success-card {
            background-color: var(--card-bg);
            border: 1px solid var(--lovable-border);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 4rem;
            text-align: center;
            max-width: 600px;
        }
        .success-icon {
            color: var(--gold-accent);
            font-size: 5rem;
            margin-bottom: 2rem;
            text-shadow: 0 0 20px rgba(198, 164, 92, 0.2);
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon"><i class="fas fa-check-circle"></i></div>
        <h1 class="mb-3 text-white">Payment Successful!</h1>
        <p class="lead text-muted mb-4">Thank you for your booking. Your reservation ID is #<?php echo htmlspecialchars($booking_id); ?></p>
        <a href="index.php" class="btn btn-primary btn-lg rounded-pill">Return to Home</a>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
