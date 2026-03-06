<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db_connect.php';

// Check if redirected from booking
$booking_id = isset($_GET['booking_id']) ? filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT) : null;
$booking_ref = isset($_GET['ref']) ? filter_input(INPUT_GET, 'ref', FILTER_SANITIZE_STRING) : null;

$booking = null;
$error = null;
$statusMessage = null; // additional info when booking exists but no action needed

if ($booking_id) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        $error = "Booking not found";
    } elseif ($booking['payment_status'] !== 'pending') {
        // booking still exists but payment already handled
        $statusMessage = "Payment already processed for this booking. Status: " . ucfirst($booking['payment_status']);
    }
} else {
    $error = "Invalid booking reference";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Received - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="image/logo.png" alt="JBG Stays Logo" class="logo-img"></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fas fa-bars" style="color: var(--gold-accent);"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#top">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#rooms-section">Rooms</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact-section">Contact</a></li>
                    <!-- theme toggle -->
                    <li class="nav-item d-flex align-items-center ms-3">
                        <button id="themeToggle" class="btn btn-sm btn-outline-light">
                            <i id="themeIcon" class="fas fa-moon"></i>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($error): ?>
                    <!-- Error Card -->
                    <div class="card border-0 shadow-lg rounded-4 overflow-hidden mb-4">
                        <div class="card-body p-5 text-center" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                            <div class="mb-4">
                                <i class="fas fa-exclamation-circle" style="font-size: 4rem; color: #fff;"></i>
                            </div>
                            <h1 class="card-title fw-bold mb-2" style="color: #fff;">Error</h1>
                            <p class="mb-0" style="color: #f8d7da;"><?php echo htmlspecialchars($error); ?></p>
                        </div>
                        <div class="card-body p-5 text-center">
                            <a href="index.php" class="btn btn-primary btn-lg rounded-pill">
                                <i class="fas fa-home me-2"></i>Return Home
                            </a>
                        </div>
                    </div>
                    
                <?php elseif ($booking): ?>
                    <?php if ($statusMessage): ?>
                        <div class="alert alert-info border-0 rounded-3 shadow-sm mb-4">
                            <div class="d-flex">
                                <i class="fas fa-info-circle me-3" style="font-size: 1.5rem; color: #0d6efd;"></i>
                                <div><?php echo htmlspecialchars($statusMessage); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Booking Card -->
                    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                        <!-- Header -->
                        <div class="card-body p-5 text-center" style="background: linear-gradient(135deg, #c6a45c 0%, #b8913f 100%);">
                            <div class="mb-4">
                                <i class="fas fa-wallet" style="font-size: 4rem; color: #fff;"></i>
                            </div>
                            <h1 class="card-title fw-bold mb-2" style="color: #0f0a07;"><?php echo $statusMessage ? 'Booking Details' : 'Payment Required'; ?></h1>
                            <p class="mb-0" style="color: #1C1510;">
                                <?php echo $statusMessage ? 'Here is your booking information.' : 'Complete payment to confirm your booking'; ?>
                            </p>
                        </div>

                        <!-- Booking Summary -->
                        <div class="card-body p-5">
                            <div class="booking-summary mb-4 p-4 rounded-3">
                                <h5 class="fw-bold mb-3">Booking Details</h5>
                                
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">BOOKING REFERENCE</label>
                                        <p class="fw-bold text-dark mb-0 text-uppercase"><?php echo htmlspecialchars($booking['booking_ref']); ?></p>
                                        <small class="text-muted">(Save for check-in)</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">TOTAL DUE</label>
                                        <p class="fw-bold text-success mb-0" style="font-size: 1.3rem;">TZS <?php echo number_format($booking['total_amount']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">ROOM TYPE</label>
                                        <p class="text-dark mb-0"><?php echo htmlspecialchars($booking['room_type']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">FACILITY</label>
                                        <p class="text-dark mb-0"><?php echo htmlspecialchars($booking['facility'] === 'jbg-executive' ? 'JBG Executive' : 'JBG House'); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">CHECK-IN</label>
                                        <p class="text-dark mb-0"><?php echo date('F j, Y', strtotime($booking['check_in'])); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">CHECK-OUT</label>
                                        <p class="text-dark mb-0"><?php echo date('F j, Y', strtotime($booking['check_out'])); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">GUEST NAME</label>
                                        <p class="text-dark mb-0"><?php echo htmlspecialchars($booking['guest_name']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="small text-muted fw-bold mb-1">GUEST PHONE</label>
                                        <p class="text-dark mb-0"><?php echo htmlspecialchars($booking['guest_phone']); ?></p>
                                    </div>
                                </div>
                            </div>

                    <?php if (!$statusMessage): ?>
                            <!-- Payment Warning -->
                            <div class="alert alert-warning border-0 rounded-3 shadow-sm mb-4">
                                <div class="d-flex">
                                    <i class="fas fa-exclamation-triangle me-3" style="color: #ff6b6b; font-size: 1.5rem; flex-shrink: 0;"></i>
                                    <div>
                                        <h6 class="fw-bold mb-2">Complete Payment Now</h6>
                                        <p class="mb-0 small">Your booking is <strong>NOT confirmed</strong> until payment is received. Please complete payment to secure your reservation.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Button -->
                            <div class="d-grid">
                                <button class="btn btn-success btn-lg rounded-pill" id="payBtn" onclick="processPayment()">
                                    <i class="fas fa-lock me-2"></i>Proceed to Payment
                                </button>
                                <button class="btn btn-secondary btn-lg rounded-pill" onclick="location.href='index.php'">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Home
                                </button>
                            </div>

                            <!-- Info Section -->
                            <div class="mt-4 p-4 rounded-3 border-0 info-section">
                                <h6 class="fw-bold mb-2">Important Information</h6>
                                <ul class="small mb-0 ps-3">
                                    <li>Your payment must be received before your check-in date</li>
                                    <li>You will receive an email confirmation once payment is verified</li>
                                    <li>Keep your booking reference for check-in</li>
                                    <li>For assistance, contact our support team</li>
                                </ul>
                            </div>
                    <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Default Message -->
                    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="card-body p-5 text-center">
                            <div class="mb-4">
                                <i class="fas fa-inbox" style="font-size: 3rem; color: var(--gold-accent);"></i>
                            </div>
                            <h3 class="mb-2">No Booking Found</h3>
                            <p class="text-muted mb-4">Unable to locate your booking. Please check your booking reference.</p>
                            <a href="index.php" class="btn btn-primary rounded-pill">Create New Booking</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

                        <div class="alert alert-warning border-0 rounded-3 shadow-sm mb-4">
                            <div class="d-flex">
                                <i class="fas fa-lightbulb me-3" style="color: #ff6b6b; font-size: 1.5rem;"></i>
                                <div>
                                    <h6 class="fw-bold mb-2">What Happens Next?</h6>
                                    <ul class="mb-0 ps-3">
                                        <li>Our team will verify room availability</li>
                                        <li>You'll receive an approval email within 24 hours</li>
                                        <li>The email will include payment instructions</li>
                                        <li>Complete payment before your check-in date</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-success border-0 rounded-3 shadow-sm">
                            <div class="d-flex">
                                <i class="fas fa-check-circle me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Check Your Email</h6>
                                    <p class="mb-0">A confirmation email has been sent to your email address. If you don't see it in your inbox, please check your spam folder.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="card-body p-4 text-center footer-actions">
                        <a href="index.php" class="btn btn-primary px-5 rounded-pill me-3">
                            <i class="fas fa-home me-2"></i>Back to Home
                        </a>
                        <a href="index.php#contact-section" class="btn btn-outline-primary px-5 rounded-pill">
                            <i class="fas fa-phone me-2"></i>Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background-color: #1C1510; color: #cfc6b8; margin-top: 5rem;">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="fw-bold serif-font" style="color: var(--gold-accent);">JBG STAYS</h5>
                    <p class="small">Your perfect getaway in the heart of Njiro, Arusha.</p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold" style="color: var(--gold-accent);">Quick Links</h6>
                    <ul class="list-unstyled small">
                        <li><a href="index.php" class="text-decoration-none" style="color: #cfc6b8;">Home</a></li>
                        <li><a href="index.php#contact-section" class="text-decoration-none" style="color: #cfc6b8;">Contact</a></li>
                        <li><a href="admin/login.php" class="text-decoration-none" style="color: #cfc6b8;">Admin</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold" style="color: var(--gold-accent);">Contact</h6>
                    <p class="small mb-0">+255 786 045 145 / +255 682 376 821<br>Email: info@jbgstays.com</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="text-center small mb-0">&copy; 2026 JBG Stays. All rights reserved.</p>
            <div class="social-media-links mt-3">
                <a href="https://www.facebook.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on Facebook">
                    <i class="fab fa-facebook"></i>
                </a>
                <a href="https://www.instagram.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="https://x.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on X">
                    <i class="fab fa-x"></i>
                </a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // payment occurs directly (mobile money assumed)
        function processPayment() {
            // Show loading state
            const payBtn = document.getElementById('payBtn');
            const originalText = payBtn.innerHTML;
            payBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            payBtn.disabled = true;

            // Send payment initiation request
            const formData = new FormData();
            formData.append('booking_id', <?php echo $booking_id; ?>);

            fetch('api/initiate_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Redirect to PesaPal payment page
                    window.location.href = data.payment_url;
                } else {
                    alert('Error: ' + (data.message || 'Failed to initiate payment'));
                    payBtn.innerHTML = originalText;
                    payBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                payBtn.innerHTML = originalText;
                payBtn.disabled = false;
            });
        }


        // theme toggle logic remains unchanged
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        function applyTheme(pref) {
            if (pref === 'light') {
                document.body.classList.add('light-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            } else {
                document.body.classList.remove('light-theme');
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
            }
        }
        themeToggle.addEventListener('click', () => {
            const isLight = document.body.classList.toggle('light-theme');
            localStorage.setItem('preferredTheme', isLight ? 'light' : 'dark');
            applyTheme(isLight ? 'light' : 'dark');
        });

        document.addEventListener('DOMContentLoaded', function() {
            const stored = localStorage.getItem('preferredTheme');
            if (stored) {
                applyTheme(stored);
            }
        });
    </script>
</body>
</html>
