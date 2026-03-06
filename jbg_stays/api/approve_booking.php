<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';
require_once '../config/email_config.php';

// Check admin authentication
require_once '../includes/auth_session.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Please login first']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$reason = filter_input(INPUT_POST, 'reason', FILTER_SANITIZE_STRING) ?? '';

if (!$booking_id || !$action) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID or action']);
    exit();
}

try {
    // Fetch booking details
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit();
    }

    if ($action === 'approve') {
        // IMPORTANT: Only allow approval if payment was received
        if ($booking['payment_status'] !== 'paid') {
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'message' => 'Cannot approve booking. Payment status: ' . $booking['payment_status'] . '. Payment must be received first.'
            ]);
            exit();
        }

        // Update booking status to confirmed
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'Confirmed' WHERE id = ?");
        $stmt->execute([$booking_id]);

        // Prepare booking data for email
        $booking_data = [
            'booking_ref' => $booking['booking_ref'],
            'guest_name' => $booking['guest_name'],
            'guest_email' => $booking['guest_email'],
            'guest_phone' => $booking['guest_phone'],
            'room_type' => $booking['room_type'],
            'check_in' => $booking['check_in'],
            'check_out' => $booking['check_out'],
            'total_amount' => $booking['total_amount'],
            'facility' => $booking['facility'],
            'payment_method' => $booking['payment_method'] ?? 'mobile',
            'mobile_number' => !empty($booking['mobile_number']) ? $booking['mobile_number'] : null
        ];

        // Send approval email
        $email_sent = sendBookingApprovalEmail($booking_data);

        echo json_encode([
            'success' => true,
            'message' => 'Booking confirmed and confirmation email sent to guest!'
        ]);

    } elseif ($action === 'reject') {
        // Update booking status to failed
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'Failed' WHERE id = ?");
        $stmt->execute([$booking_id]);

        // Prepare booking data for email
        $booking_data = [
            'booking_ref' => $booking['booking_ref'],
            'guest_name' => $booking['guest_name'],
            'guest_email' => $booking['guest_email'],
            'room_type' => $booking['room_type'],
            'check_in' => $booking['check_in'],
            'check_out' => $booking['check_out'],
            'facility' => $booking['facility']
        ];

        // Send rejection email
        $email_sent = sendBookingRejectionEmail($booking_data, $reason);

        echo json_encode([
            'success' => true,
            'message' => 'Booking rejected and notification email sent to guest!'
        ]);

    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
