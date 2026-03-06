# Payment System Implementation Guide

## Overview

The JBG Stays payment system has been completely configured with enterprise-grade payment processing capabilities. This system integrates with PesaPal payment gateway and includes comprehensive security, logging, and error handling.

---

## Architecture

### Core Components

#### 1. **Payment Processor** (`api/payment_processor.php`)
The main payment processing engine that handles:
- OAuth signature generation for secure PesaPal API calls
- Payment initiation and verification
- Transaction tracking and logging
- Amount validation
- Payment history retrieval

#### 2. **Payment Callback Handler** (`api/payment_callback.php`)
Processes payment notifications from PesaPal:
- Validates callback parameters
- Updates booking and payment statuses
- Implements idempotent operations (safe for duplicate callbacks)
- Sends admin notifications
- Maintains audit trail

#### 3. **Payment Configuration** (`config/payment_config.php`)
Centralized configuration with:
- Payment gateway settings
- Status constants
- Helper functions
- Logging utilities
- Pricing calculations

#### 4. **PesaPal Configuration** (`config/pesapal_config.php`)
PesaPal-specific settings:
- Consumer key and secret
- Environment (sandbox/production)
- API endpoints
- OAuth credentials

---

## Payment Flow

### User Journey

```
1. User creates booking (index.php)
   ↓
2. Booking created with 'pending' status
   ↓
3. User redirected to booking_received.php
   ↓
4. User selects payment method (Mobile Money/Bank)
   ↓
5. User clicks "Pay Now"
   ↓
6. initiate_payment.php called
   ↓
7. PaymentProcessor generates OAuth signature
   ↓
8. User redirected to PesaPal checkout
   ↓
9. User completes payment on PesaPal
   ↓
10. PesaPal redirects to payment_callback.php
    ↓
11. Callback handler updates booking status
    ↓
12. Admin sees 'paid' booking in dashboard
    ↓
13. Admin approves booking
    ↓
14. Booking status becomes 'Confirmed'
    ↓
15. Confirmation email sent to guest
```

### Admin Approval Flow

```
Payment Status → Approval Action → Booking Status → Email Sent
─────────────────────────────────────────────────────────────
pending        → Hidden          → pending       → No
paid           → Approve/Reject  → Confirmed/Failed → Yes
Confirmed      → Hidden          → Confirmed     → Already sent
failed         → Reject/Retry    → failed        → Rejection email
```

---

## API Endpoints

### 1. **Initiate Payment**
**Endpoint:** `POST /api/initiate_payment.php`

**Parameters:**
```json
{
  "booking_id": 123
}
```

**Response (Success):**
```json
{
  "success": true,
  "payment_url": "https://www.pesapal.com/API/PostPesapalDirectOrderV4?...",
  "transaction_ref": "TRX-123-1234567890-abc123",
  "message": "Payment initiated successfully"
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Error description",
  "code": "ERROR_CODE"
}
```

### 2. **Payment Callback**
**Endpoint:** `GET /api/payment_callback.php`

**Parameters:**
```
booking_id=123
pesapal_transaction_tracking_id=TRX-123-1234567890-abc123
pesapal_merchant_reference=JBG-ABC123DE
pesapal_transaction_status=completed
```

**Response:**
```json
{
  "success": true,
  "message": "Payment callback processed successfully",
  "booking_id": 123,
  "status": "paid",
  "payment_status": "completed"
}
```

### 3. **Payment Processor API**
**Endpoint:** `POST /api/payment_processor.php`

**Actions:**

#### Initiate Payment
```json
{
  "action": "initiate",
  "booking_id": 123
}
```

#### Verify Payment
```json
{
  "action": "verify",
  "booking_id": 123,
  "transaction_id": "TRX-123-1234567890-abc123",
  "merchant_ref": "JBG-ABC123DE"
}
```

#### Get Payment Status
```json
{
  "action": "status",
  "booking_id": 123
}
```

---

## Security Features

### 1. **OAuth Signature Generation**
- HMAC-SHA1 signature for all PesaPal API requests
- Timestamp and nonce to prevent replay attacks
- Consumer key and secret validation

### 2. **Callback Validation**
- Merchant reference verification
- Transaction ID validation
- Idempotent operations (duplicate callbacks handled safely)

### 3. **Amount Validation**
- Minimum and maximum amount checks
- Tolerance-based validation (±1% by default)
- Type validation

### 4. **Input Sanitization**
- All inputs filtered and validated
- SQL injection prevention via prepared statements
- XSS prevention via output encoding

### 5. **Error Handling**
- Comprehensive try-catch blocks
- Detailed error logging
- User-friendly error messages
- No sensitive data exposure

---

## Database Schema

### Bookings Table
```sql
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_ref VARCHAR(20) UNIQUE NOT NULL,
    guest_name VARCHAR(100) NOT NULL,
    guest_email VARCHAR(100) NOT NULL,
    guest_phone VARCHAR(20) NOT NULL,
    facility VARCHAR(50) NOT NULL,
    room_type VARCHAR(50) NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_status VARCHAR(20) DEFAULT 'pending',
    payment_method VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payment_status (payment_status),
    INDEX idx_created_at (created_at)
);
```

### Payments Table
```sql
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    transaction_id VARCHAR(100),
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'TZS',
    status VARCHAR(20) NOT NULL,
    response_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    UNIQUE KEY unique_booking (booking_id)
);
```

---

## Configuration

### Environment Variables

Set these in your `.env` file or server environment:

```bash
PESAPAL_CONSUMER_KEY=your_consumer_key
PESAPAL_CONSUMER_SECRET=your_consumer_secret
PESAPAL_ENVIRONMENT=sandbox  # or 'production'
```

### Payment Settings

Edit `config/payment_config.php`:

```php
define('PAYMENT_CURRENCY', 'TZS');
define('PAYMENT_MIN_AMOUNT', 10000);
define('PAYMENT_MAX_AMOUNT', 10000000);
define('PAYMENT_TIMEOUT_MINUTES', 30);
define('SEND_PAYMENT_NOTIFICATIONS', true);
define('LOG_PAYMENT_TRANSACTIONS', true);
```

---

## Helper Functions

### Currency Formatting
```php
formatCurrency(150000);  // Returns: "TZS 150,000.00"
```

### Amount Validation
```php
$validation = validatePaymentAmount(150000);
if ($validation['valid']) {
    // Process payment
}
```

### Payment Status Labels
```php
getPaymentStatusLabel('completed');  // Returns: "Payment Received"
getPaymentStatusColor('completed');  // Returns: "success"
```

### Booking Status Labels
```php
getBookingStatusLabel('paid');  // Returns: "Payment Received"
getBookingStatusColor('paid');  // Returns: "info"
```

### Pricing Calculation
```php
$price = calculateRoomPrice('Deluxe', 3);  // 3 nights of Deluxe room
```

---

## Logging

### Transaction Logs
Location: `logs/payment_transactions.log`
```
[2026-03-05 10:30:45] Booking: 123, Action: initiate, Data: {...}
[2026-03-05 10:31:20] Booking: 123, Action: verify, Data: {...}
```

### Error Logs
Location: `logs/payment_errors.log`
```
[2026-03-05 10:32:10] Booking: 123, Error: Invalid amount, Context: {...}
```

### Callback Logs
Location: `logs/payment_callbacks.log`
```
[2026-03-05 10:33:45] Booking: 123, Status: completed, Data: {...}
```

---

## Testing

### Sandbox Testing

1. **Set environment to sandbox:**
   ```php
   define('PESAPAL_ENVIRONMENT', 'sandbox');
   ```

2. **Use test credentials:**
   - Consumer Key: `2QOltSFYYvx5CMoncFB18l+Cr2wcO3So`
   - Consumer Secret: `Oi9YiGBPhzoH1WM95yqeGx5KQdU=`

3. **Test payment flow:**
   - Create booking
   - Click "Pay Now"
   - Complete payment on PesaPal sandbox
   - Verify callback is received
   - Check booking status updated

### Manual Testing

```bash
# Test payment initiation
curl -X POST http://localhost/jbg_stays/api/initiate_payment.php \
  -d "booking_id=1"

# Test callback
curl "http://localhost/jbg_stays/api/payment_callback.php?booking_id=1&pesapal_transaction_tracking_id=TRX-1-123456&pesapal_merchant_reference=JBG-ABC123&pesapal_transaction_status=completed"
```

---

## Production Deployment

### Pre-deployment Checklist

- [ ] Update PesaPal credentials to production
- [ ] Set `PESAPAL_ENVIRONMENT` to 'production'
- [ ] Enable SSL/HTTPS
- [ ] Configure email notifications
- [ ] Set up payment logging
- [ ] Test complete payment flow
- [ ] Verify callback URLs are accessible
- [ ] Set up database backups
- [ ] Configure error monitoring
- [ ] Review security settings

### Security Hardening

1. **HTTPS Only**
   ```php
   // Enforce HTTPS
   if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
       header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
       exit();
   }
   ```

2. **Rate Limiting**
   ```php
   // Implement rate limiting on payment endpoints
   // Prevent brute force attacks
   ```

3. **IP Whitelisting**
   ```php
   // Whitelist PesaPal IP addresses for callbacks
   ```

4. **Webhook Verification**
   ```php
   // Verify webhook signatures from PesaPal
   ```

---

## Troubleshooting

### Common Issues

#### 1. "Payment already processed"
- **Cause:** Duplicate payment initiation
- **Solution:** Check if payment already exists in database

#### 2. "Callback not received"
- **Cause:** Callback URL not accessible
- **Solution:** Verify URL is publicly accessible and HTTPS

#### 3. "OAuth signature mismatch"
- **Cause:** Incorrect consumer secret
- **Solution:** Verify credentials in `pesapal_config.php`

#### 4. "Booking not found"
- **Cause:** Invalid booking ID
- **Solution:** Verify booking exists in database

### Debug Mode

Enable debug logging:
```php
// In config/payment_config.php
define('LOG_PAYMENT_TRANSACTIONS', true);
define('LOG_PAYMENT_ERRORS', true);
define('LOG_PAYMENT_CALLBACKS', true);
```

Check logs:
```bash
tail -f logs/payment_transactions.log
tail -f logs/payment_errors.log
tail -f logs/payment_callbacks.log
```

---

## Support & Documentation

- **PesaPal API Docs:** https://developer.pesapal.com/
- **PesaPal Sandbox:** https://demo.pesapal.com/
- **PesaPal Production:** https://www.pesapal.com/

---

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 2.0 | 2026-03-05 | Complete payment system refactor with OAuth signatures |
| 1.0 | 2026-02-01 | Initial payment system implementation |

---

## License

This payment system is part of the JBG Stays project and is proprietary.

---

**Last Updated:** 2026-03-05  
**Maintained By:** Development Team
