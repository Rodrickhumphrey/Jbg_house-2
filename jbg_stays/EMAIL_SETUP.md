# JBG Stays - Email System Setup Guide

## Overview
The email system is now integrated into JBG Stays to send booking confirmations automatically to guests when they make a booking or complete payment.

## Email Functionality

### 1. Automatic Booking Confirmation (When Booking is Created)
- **Trigger**: When a user submits a booking form
- **Recipient**: Guest email address
- **Content**: Booking details including reference number, room type, dates, and total amount

### 2. Payment Confirmation Email (When Payment is Completed)  
- **Trigger**: When payment is successfully processed
- **Recipient**: Guest email address
- **Content**: Confirmation of payment and booking details

### 3. Admin Features
- **Resend Confirmation Email**: Admins can resend the booking confirmation email from the dashboard
- **Send Custom Messages**: Admins can send custom messages to guests

## Email Configuration

### Option 1: Using PHP's Built-in Mail Function (Default)

The system uses PHP's built-in `mail()` function by default. This works with most hosting providers.

#### Configuration File: `config/email_config.php`

```php
define('SENDER_EMAIL', 'noreply@jbgstays.com');
define('SENDER_NAME', 'JBG Stays Bookings');
```

**Note**: Some hosting providers require you to configure mail settings in `php.ini` or have a mail transfer agent (MTA) like Sendmail installed.

### Option 2: Using SMTP (Gmail, SendGrid, etc.)

To use SMTP (recommended for better deliverability), uncomment and configure the SMTP settings in `config/email_config.php`:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

Then, install PHPMailer via Composer:

```bash
composer require phpmailer/phpmailer
```

#### Example Implementation with PHPMailer

```php
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmailWithSMTP($to, $subject, $html_message) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SENDER_EMAIL, SENDER_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: " . $e->getMessage());
        return false;
    }
}
?>
```

### Option 3: Using SendGrid, Mailgun, or Other Services

Instead of the above, you can use third-party email services with their APIs. Update the `sendEmail()` function in `config/email_config.php` to use their API endpoints.

## Testing the Email System

### 1. Test Booking Email
- Go to the booking form on the website
- Fill in the form with test details
- Submit the booking
- Check the guest email for the confirmation email

### 2. Admin Resend Email Test
- Go to Admin Dashboard
- Click "View" on any booking
- Click "Resend Email" button
- Verify email is received

### 3. Check Error Logs
If emails are not being sent:
- Check PHP error logs: `php_errors.log`
- Check PHP configuration: `php.ini` (sendmail_path for sendmail)
- Verify firewall isn't blocking SMTP ports (if using SMTP)

## Email Templates

All email templates are defined in `config/email_config.php` with both HTML and plain text versions. You can customize:
- Colors and branding
- Header and footer
- Email content and messaging
- Add your actual phone number and support email

## Common Issues

### Emails Not Sending

1. **Using Default Mail Function**:
   - Ensure mail server is configured on your hosting
   - Contact your hosting provider if emails aren't sending
   - Check `php.ini` sendmail configuration

2. **Using SMTP**:
   - Verify SMTP credentials are correct
   - Check firewall isn't blocking SMTP port (587 or 465)
   - Enable "Less secure app access" if using Gmail
   - Generate an App Password if using Gmail 2FA

3. **General Issues**:
   - Check spam/junk folder
   - Verify email address is correct
   - Check application logs for errors
   - Ensure sender email domain is valid

## Email Files Modified/Created

- `config/email_config.php` - Email configuration and templates
- `api/process_payment.php` - Updated to send booking email
- `api/send_email.php` - API endpoint for admin email functions
- `payment_success.php` - Updated to send payment confirmation email
- `admin/dashboard.php` - Added "Resend Email" button

## Future Enhancements

- Email templates database table for admin customization
- Scheduled email reminders (check-in reminders, checkout follow-ups)
- Bulk email sending to guests
- Email bounce handling
- Email delivery tracking

## Support

For issues with the email system, check:
1. Error logs in the web server directory
2. Application logs
3. PHP configuration settings
4. Email provider settings (if using SMTP)
