<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';
require_once '../config/pesapal_config.php';
require_once '../config/email_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize and Validate Input
    $guest_name = filter_input(INPUT_POST, 'guest_name', FILTER_SANITIZE_STRING);
    $guest_email = filter_input(INPUT_POST, 'guest_email', FILTER_SANITIZE_EMAIL);
    $guest_phone = filter_input(INPUT_POST, 'guest_phone', FILTER_SANITIZE_STRING);
    $room_type = filter_input(INPUT_POST, 'room_type', FILTER_SANITIZE_STRING);
    $check_in = filter_input(INPUT_POST, 'check_in', FILTER_SANITIZE_STRING);
    $check_out = filter_input(INPUT_POST, 'check_out', FILTER_SANITIZE_STRING);
    $facility = filter_input(INPUT_POST, 'facility', FILTER_SANITIZE_STRING) ?? 'jbg-house';
    // payment method selection: mobile or bank
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING) ?? 'mobile';

    // method-specific fields
    $mobile_number = null;
    $card_number = null;
    $card_cvv = null;
    if ($payment_method === 'mobile') {
        $mobile_number = filter_input(INPUT_POST, 'mobile_number', FILTER_SANITIZE_STRING);
    } else {
        $card_number = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        $card_cvv = preg_replace('/\D/', '', $_POST['card_cvv'] ?? '');
    }

    // Generate Unique Booking Reference
    $booking_ref = 'JBG-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

    // basic calculation for demo (in production, fetch price from DB)
    $price_per_night = 100000; // Default fallback
    if (strpos($room_type, 'Deluxe') !== false)
        $price_per_night = 150000;
    if (strpos($room_type, 'Standard') !== false)
        $price_per_night = 80000;
    if (strpos($room_type, 'Family') !== false)
        $price_per_night = 250000;

    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $interval = $date1->diff($date2);
    $nights = $interval->days;
    if ($nights < 1)
        $nights = 1;

    $total_amount = $price_per_night * $nights;

    // 2. Insert Booking into Database
    try {
        $stmt = $pdo->prepare("INSERT INTO bookings (booking_ref, guest_name, guest_email, guest_phone, facility, check_in, check_out, room_type, total_amount, payment_status, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        $stmt->execute([$booking_ref, $guest_name, $guest_email, $guest_phone, $facility, $check_in, $check_out, $room_type, $total_amount, $payment_method]);
        $booking_id = $pdo->lastInsertId();

        // Note: Email confirmation will be sent by admin after approval
        // 3. Initiate payment based on selected method
        if ($payment_method === 'bank') {
            // log bank transfer selection
            $stmt_pay = $pdo->prepare("INSERT INTO payments (booking_id, amount, status, response_data) VALUES (?, ?, 'pending', ?)");
            $stmt_pay->execute([$booking_id, $total_amount, 'Bank transfer selected']);

            header("Location: ../booking_received.php?booking_id=" . $booking_id . "&ref=" . $booking_ref);
            exit();
        }

        // mobile money via PesaPal
        // log mobile number for debugging
        $stmt_pay = $pdo->prepare("INSERT INTO payments (booking_id, amount, status, response_data) VALUES (?, ?, 'pending', ?)");
        $stmt_pay->execute([$booking_id, $total_amount, 'Mobile number: ' . ($mobile_number ?? 'N/A')]);
        
        // Redirect to booking received page - admin will handle payment after approval
        header("Location: ../booking_received.php?booking_id=" . $booking_id . "&ref=" . $booking_ref);
        exit();

    } catch (PDOException $e) {
        die("Error processing booking: " . $e->getMessage());
    }
} else {
    header("Location: ../index.php");
    exit();
}
?>