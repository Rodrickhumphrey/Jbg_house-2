<?php
require_once '../includes/auth_session.php';
require_once '../config/db_connect.php';

checkAdminLogin();

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

        if (!$booking_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
            exit();
        }

        // Check if booking exists
        $stmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
            exit();
        }

        // Delete the booking and associated payment records (cascade is set up in DB)
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);

        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Booking deleted successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
