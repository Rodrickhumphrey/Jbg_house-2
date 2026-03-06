<?php
// Email Configuration

// Sender email configuration
define('SENDER_EMAIL', 'noreply@jbgstays.com');
define('SENDER_NAME', 'JBG Stays Bookings');

// Template directory
define('TEMPLATE_DIR', __DIR__ . '/../templates/');

/**
 * Send booking approval email
 */
function sendBookingApprovalEmail($booking_data) {
    $to = $booking_data['guest_email'];
    $guest_name = $booking_data['guest_name'];
    $booking_ref = $booking_data['booking_ref'];
    $room_type = $booking_data['room_type'];
    $check_in = $booking_data['check_in'];
    $check_out = $booking_data['check_out'];
    $total_amount = $booking_data['total_amount'];
    $facility = $booking_data['facility'];
    $phone = $booking_data['guest_phone'];
    $payment_method = $booking_data['payment_method'] ?? 'mobile';
    
    // Calculate number of nights
    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $interval = $date1->diff($date2);
    $nights = $interval->days;
    if ($nights < 1) $nights = 1;
    
    // Format dates
    $check_in_formatted = date('F j, Y', strtotime($check_in));
    $check_out_formatted = date('F j, Y', strtotime($check_out));
    $facility_name = ($facility === 'jbg-executive') ? 'JBG Executive' : 'JBG House';
    
    // Prepare payment-specific instructions
    if ($payment_method === 'bank') {
        $payment_section_html = "<div class='note'><strong>Payment Instructions:</strong> Please transfer TZS " . number_format($total_amount) . " to our bank account:<br>Bank: ABC Bank<br>Account: 123456789<br>Account Name: JBG Stays<br>Use Booking Ref: {$booking_ref}</div>";
    } else {
        $payment_section_html = "<div class='note'><strong>Mobile Money Payment:</strong> You will be redirected to our payment partner shortly. Keep this email for your reference.</div>";
    }
    
    // Prepare mobile display
    $mobile_display_html = '';
    if (isset($booking_data['payment_method']) && $booking_data['payment_method'] === 'mobile' && !empty($booking_data['mobile_number'])) {
        $mobile_clean = htmlspecialchars($booking_data['mobile_number']);
        $mobile_display_html = "<div class='detail-row'><span class='detail-label'>Mobile Number:</span><span class='detail-value'>" . $mobile_clean . "</span></div>";
    }
    
    // Load template
    $template = file_get_contents(TEMPLATE_DIR . 'approval-email.html');
    
    // Replace variables
    $replacements = [
        '{{GUEST_NAME}}' => htmlspecialchars($guest_name),
        '{{BOOKING_REF}}' => htmlspecialchars($booking_ref),
        '{{FACILITY_NAME}}' => htmlspecialchars($facility_name),
        '{{ROOM_TYPE}}' => htmlspecialchars($room_type),
        '{{CHECK_IN}}' => htmlspecialchars($check_in_formatted),
        '{{CHECK_OUT}}' => htmlspecialchars($check_out_formatted),
        '{{NIGHTS}}' => htmlspecialchars($nights),
        '{{PHONE}}' => htmlspecialchars($phone),
        '{{TOTAL_AMOUNT}}' => number_format($total_amount),
        '{{PAYMENT_SECTION}}' => $payment_section_html,
        '{{MOBILE_DISPLAY}}' => $mobile_display_html
    ];
    
    $html_message = str_replace(array_keys($replacements), array_values($replacements), $template);
    
    // Plain text version
    $text_message = "JBG STAYS - BOOKING APPROVED\n";
    $text_message .= "=============================\n\n";
    $text_message .= "Dear {$guest_name},\n\n";
    $text_message .= "Great news! Your booking has been approved.\n\n";
    $text_message .= "BOOKING DETAILS\n";
    $text_message .= "===============\n";
    $text_message .= "Booking Reference: {$booking_ref}\n";
    $text_message .= "Facility: {$facility_name}\n";
    $text_message .= "Room Type: {$room_type}\n";
    $text_message .= "Check-in: {$check_in_formatted}\n";
    $text_message .= "Check-out: {$check_out_formatted}\n";
    $text_message .= "Number of Nights: {$nights}\n";
    $text_message .= "Guest Phone: {$phone}\n";
    $text_message .= "TOTAL AMOUNT: TZS " . number_format($total_amount) . "\n\n";
    $text_message .= "IMPORTANT: Please keep this booking reference ({$booking_ref}) for check-in.\n\n";
    $text_message .= "If you have any questions, contact us at +255 xxx xxx xxxx\n\n";
    $text_message .= "Thank you,\nJBG Stays Team";
    
    $subject = "Booking Approved - Reference #" . $booking_ref;
    
    // Send email
    return sendEmail($to, $subject, $html_message, $text_message);
}

/**
 * Send booking rejection email
 */
function sendBookingRejectionEmail($booking_data, $reason = '') {
    $to = $booking_data['guest_email'];
    $guest_name = $booking_data['guest_name'];
    $booking_ref = $booking_data['booking_ref'];
    $room_type = $booking_data['room_type'];
    $check_in = $booking_data['check_in'];
    $check_out = $booking_data['check_out'];
    $facility = $booking_data['facility'];
    
    // Format dates
    $check_in_formatted = date('F j, Y', strtotime($check_in));
    $check_out_formatted = date('F j, Y', strtotime($check_out));
    $facility_name = ($facility === 'jbg-executive') ? 'JBG Executive' : 'JBG House';
    
    // Default reason if not provided
    if (empty($reason)) {
        $reason = 'Room not available for the selected dates.';
    }
    
    // Load template
    $template = file_get_contents(TEMPLATE_DIR . 'rejection-email.html');
    
    // Replace variables
    $replacements = [
        '{{GUEST_NAME}}' => htmlspecialchars($guest_name),
        '{{BOOKING_REF}}' => htmlspecialchars($booking_ref),
        '{{FACILITY_NAME}}' => htmlspecialchars($facility_name),
        '{{ROOM_TYPE}}' => htmlspecialchars($room_type),
        '{{CHECK_IN}}' => htmlspecialchars($check_in_formatted),
        '{{CHECK_OUT}}' => htmlspecialchars($check_out_formatted),
        '{{REASON}}' => htmlspecialchars($reason)
    ];
    
    $html_message = str_replace(array_keys($replacements), array_values($replacements), $template);
    
    // Plain text version
    $text_message = "JBG STAYS - Booking Unable to Confirm\n";
    $text_message .= "=====================================\n\n";
    $text_message .= "Dear {$guest_name},\n\n";
    $text_message .= "Thank you for your interest in JBG Stays. Unfortunately, we are unable to confirm your booking request.\n\n";
    $text_message .= "BOOKING DETAILS\n";
    $text_message .= "===============\n";
    $text_message .= "Booking Reference: {$booking_ref}\n";
    $text_message .= "Facility: {$facility_name}\n";
    $text_message .= "Room Type: {$room_type}\n";
    $text_message .= "Check-in: {$check_in_formatted}\n";
    $text_message .= "Check-out: {$check_out_formatted}\n\n";
    $text_message .= "Reason: {$reason}\n\n";
    $text_message .= "Please try booking for different dates, or feel free to contact our support team for alternative options.\n\n";
    $text_message .= "Contact us at +255 xxx xxx xxxx\n\n";
    $text_message .= "Thank you,\nJBG Stays Team";
    
    $subject = "Booking Request Update - Reference #" . $booking_ref;
    
    // Send email
    return sendEmail($to, $subject, $html_message, $text_message);
}

/**
 * Generic email sending function
 */
function sendEmail($to, $subject, $html_message, $text_message = '') {
    // Validate email
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // Set headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SENDER_NAME . " <" . SENDER_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . SENDER_EMAIL . "\r\n";
    
    // Sanitize subject
    $subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    
    // Send email
    $result = mail($to, $subject, $html_message, $headers);
    
    return $result;
}
?>
