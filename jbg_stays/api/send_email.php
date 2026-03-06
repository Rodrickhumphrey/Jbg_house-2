<?php
require_once '../includes/auth_session.php';
require_once '../config/db_connect.php';
require_once '../config/email_config.php';

checkAdminLogin();

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
        $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

        if (!$action || !$booking_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit();
        }

        // Fetch booking details
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
            exit();
        }

        if ($action === 'resend_confirmation') {
            // Resend booking confirmation email
            $result = sendBookingConfirmationEmail($booking);
            
            if ($result) {
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Confirmation email sent to ' . $booking['guest_email']]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to send email']);
            }
        } else if ($action === 'send_custom_message') {
            // Send custom message to guest
            $custom_message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
            
            if (!$custom_message) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Message is required']);
                exit();
            }

            $to = $booking['guest_email'];
            $subject = "Message from JBG Stays - Booking #" . $booking['booking_ref'];
            
            $html_message = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    body { font-family: 'Arial', sans-serif; background-color: #f9f7f5; margin: 0; padding: 0; }
                    .email-container { background-color: #ffffff; max-width: 600px; margin: 0 auto; border-radius: 8px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); overflow: hidden; }
                    .header { background: linear-gradient(135deg, #c6a45c 0%, #b8913f 100%); color: #0f0a07; padding: 30px; text-align: center; }
                    .header h1 { margin: 0; font-size: 28px; letter-spacing: 2px; }
                    .content { padding: 30px; color: #333; }
                    .message { background-color: #f5f1e8; padding: 15px; border-radius: 4px; margin: 20px 0; line-height: 1.6; }
                    .footer { background-color: #1C1510; color: #cfc6b8; padding: 20px; text-align: center; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='email-container'>
                    <div class='header'>
                        <h1>JBG STAYS</h1>
                        <p style='margin: 5px 0 0 0; font-size: 12px; letter-spacing: 1px;'>LUXURY ACCOMMODATION</p>
                    </div>
                    <div class='content'>
                        <p>Dear <strong>" . htmlspecialchars($booking['guest_name']) . "</strong>,</p>
                        <p>Booking Reference: <strong>" . htmlspecialchars($booking['booking_ref']) . "</strong></p>
                        <div class='message'>
                            " . nl2br(htmlspecialchars($custom_message)) . "
                        </div>
                        <p>Thank you for choosing JBG Stays!</p>
                    </div>
                    <div class='footer'>
                        <p style='margin: 0;'>&copy; 2026 JBG Stays. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $result = sendEmail($to, $subject, $html_message);
            
            if ($result) {
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Message sent to ' . $booking['guest_email']]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to send message']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
