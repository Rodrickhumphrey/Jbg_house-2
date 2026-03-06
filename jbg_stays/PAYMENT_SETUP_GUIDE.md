# Payment System Setup Guide

## Quick Start

This guide will help you set up and configure the payment system for JBG Stays.

---

## Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- cURL extension enabled
- OpenSSL extension enabled
- PesaPal merchant account

---

## Installation Steps

### 1. Database Setup

Run the schema to create required tables:

```bash
mysql -u root -p jbg_stays_db < database/schema.sql
```

Or manually execute in MySQL:

```sql
CREATE DATABASE IF NOT EXISTS jbg_stays_db;
USE jbg_stays_db;

-- Run the schema.sql file content
```

### 2. Configuration

#### A. PesaPal Credentials

Edit `config/pesapal_config.php`:

```php
// Set your PesaPal credentials
define('PESAPAL_CONSUMER_KEY', 'your_consumer_key');
define('PESAPAL_CONSUMER_SECRET', 'your_consumer_secret');

// Set environment
define('PESAPAL_ENVIRONMENT', 'sandbox'); // or 'production'
```

Or use environment variables:

```bash
export PESAPAL_CONSUMER_KEY="your_consumer_key"
export PESAPAL_CONSUMER_SECRET="your_consumer_secret"
```

#### B. Payment Configuration

Edit `config/payment_config.php`:

```php
// Currency and amounts
define('PAYMENT_CURRENCY', 'TZS');
define('PAYMENT_MIN_AMOUNT', 10000);
define('PAYMENT_MAX_AMOUNT', 10000000);

// Notifications
define('SEND_PAYMENT_NOTIFICATIONS', true);
define('SEND_ADMIN_NOTIFICATIONS', true);

// Logging
define('LOG_PAYMENT_TRANSACTIONS', true);
define('LOG_PAYMENT_ERRORS', true);
```

#### C. Email Configuration

Edit `config/email_config.php`:

```php
define('SMTP_HOST', 'your_smtp_host');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@example.com');
define('SMTP_PASSWORD', 'your_password');
define('ADMIN_EMAIL', 'admin@jbgstays.com');
define('FROM_EMAIL', 'noreply@jbgstays.com');
```

### 3. Directory Permissions

Create logs directory with proper permissions:

```bash
mkdir -p logs
chmod 755 logs
```

### 4. Verify Installation

Check that all payment files are in place:

```bash
ls -la api/payment_processor.php
ls -la api/payment_callback.php
ls -la api/initiate_payment.php
ls -la config/payment_config.php
ls -la config/pesapal_config.php
```

---

## File Structure

```
jbg_stays/
├── api/
│   ├── payment_processor.php      # Main payment processing engine
│   ├── payment_callback.php       # Callback handler
│   ├── initiate_payment.php       # Payment initiation endpoint
│   ├── approve_booking.php        # Admin approval endpoint
│   └── ...
├── config/
│   ├── payment_config.php         # Payment settings
│   ├── pesapal_config.php         # PesaPal credentials
│   ├── email_config.php           # Email settings
│   └── db_connect.php             # Database connection
├── logs/
│   ├── payment_transactions.log   # Transaction logs
│   ├── payment_errors.log         # Error logs
│   └── payment_callbacks.log      # Callback logs
├── database/
│   └── schema.sql                 # Database schema
├── PAYMENT_SYSTEM_IMPLEMENTATION.md
└── PAYMENT_SETUP_GUIDE.md
```

---

## Testing the System

### 1. Sandbox Testing

Set environment to sandbox:

```php
define('PESAPAL_ENVIRONMENT', 'sandbox');
```

Use sandbox credentials:
- Consumer Key: `2QOltSFYYvx5CMoncFB18l+Cr2wcO3So`
- Consumer Secret: `Oi9YiGBPhzoH1WM95yqeGx5KQdU=`

### 2. Test Payment Flow

1. **Create a booking:**
   - Go to home page
   - Fill booking form
   - Submit

2. **Initiate payment:**
   - Click "Pay Now"
   - Select payment method
   - Redirect to PesaPal

3. **Complete payment:**
   - Use PesaPal sandbox
   - Complete payment process
   - Return to callback page

4. **Verify booking:**
   - Check admin dashboard
   - Verify booking status is "paid"
   - Approve booking

### 3. Manual API Testing

Test payment initiation:

```bash
curl -X POST http://localhost/jbg_stays/api/initiate_payment.php \
  -d "booking_id=1"
```

Test callback:

```bash
curl "http://localhost/jbg_stays/api/payment_callback.php?booking_id=1&pesapal_transaction_tracking_id=TRX-1-123456&pesapal_merchant_reference=JBG-ABC123&pesapal_transaction_status=completed"
```

---

## Security Checklist

- [ ] HTTPS enabled in production
- [ ] PesaPal credentials stored securely
- [ ] Database credentials not in version control
- [ ] Logs directory not web-accessible
- [ ] Input validation enabled
- [ ] SQL injection prevention (prepared statements)
- [ ] XSS prevention (output encoding)
- [ ] CSRF tokens implemented
- [ ] Rate limiting enabled
- [ ] Error messages don't expose sensitive data

---

## Troubleshooting

### Issue: "Payment already processed"
**Solution:** Check if payment record exists in database
```sql
SELECT * FROM payments WHERE booking_id = 1;
```

### Issue: "Callback not received"
**Solution:** Verify callback URL is publicly accessible
```bash
curl -I https://yourdomain.com/jbg_stays/api/payment_callback.php
```

### Issue: "OAuth signature mismatch"
**Solution:** Verify consumer secret is correct
```php
echo PESAPAL_CONSUMER_SECRET;
```

### Issue: "Database connection failed"
**Solution:** Check database credentials
```bash
mysql -u root -p -h localhost jbg_stays_db
```

### Issue: "Logs not being created"
**Solution:** Check directory permissions
```bash
chmod 755 logs
chmod 644 logs/*.log
```

---

## Production Deployment

### Pre-deployment Checklist

- [ ] Switch to production environment
- [ ] Update PesaPal credentials
- [ ] Enable HTTPS
- [ ] Configure email notifications
- [ ] Set up database backups
- [ ] Configure error monitoring
- [ ] Test complete payment flow
- [ ] Review security settings
- [ ] Set up SSL certificate
- [ ] Configure firewall rules

### Deployment Steps

1. **Update configuration:**
   ```php
   define('PESAPAL_ENVIRONMENT', 'production');
   define('SEND_PAYMENT_NOTIFICATIONS', true);
   define('LOG_PAYMENT_TRANSACTIONS', true);
   ```

2. **Enable HTTPS:**
   ```apache
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

3. **Set up logging:**
   ```bash
   mkdir -p /var/log/jbg_stays
   chmod 755 /var/log/jbg_stays
   ```

4. **Configure backups:**
   ```bash
   mysqldump -u root -p jbg_stays_db > backup.sql
   ```

5. **Test payment flow:**
   - Create test booking
   - Complete payment
   - Verify all notifications sent
   - Check logs

---

## Monitoring

### Check Transaction Logs

```bash
tail -f logs/payment_transactions.log
```

### Check Error Logs

```bash
tail -f logs/payment_errors.log
```

### Check Callback Logs

```bash
tail -f logs/payment_callbacks.log
```

### Database Queries

```sql
-- View recent payments
SELECT * FROM payments ORDER BY created_at DESC LIMIT 10;

-- View pending bookings
SELECT * FROM bookings WHERE payment_status = 'pending';

-- View paid bookings
SELECT * FROM bookings WHERE payment_status = 'paid';

-- View payment statistics
SELECT 
    payment_status,
    COUNT(*) as count,
    SUM(total_amount) as total
FROM bookings
GROUP BY payment_status;
```

---

## Support

For issues or questions:

1. Check logs in `logs/` directory
2. Review `PAYMENT_SYSTEM_IMPLEMENTATION.md`
3. Contact PesaPal support: https://developer.pesapal.com/
4. Contact development team

---

## Version Information

- **Payment System Version:** 2.0
- **Last Updated:** 2026-03-05
- **PHP Version Required:** 7.4+
- **MySQL Version Required:** 5.7+

---

## Additional Resources

- [PesaPal Developer Documentation](https://developer.pesapal.com/)
- [PesaPal Sandbox](https://demo.pesapal.com/)
- [PesaPal Production](https://www.pesapal.com/)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)

---

**Last Updated:** 2026-03-05  
**Maintained By:** Development Team
