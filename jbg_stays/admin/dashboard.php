<?php
require_once '../includes/auth_session.php';
require_once '../config/db_connect.php';
checkAdminLogin();

// Fetch booking stats
$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
$total_bookings = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as pending FROM bookings WHERE payment_status = 'pending'");
$pending_bookings = $stmt->fetch()['pending'];

$stmt = $pdo->query("SELECT SUM(total_amount) as revenue FROM bookings WHERE payment_status = 'paid'");
$revenue = $stmt->fetch()['revenue'] ?? 0;

// Fetch recent bookings
$stmt = $pdo->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 10");
$bookings = $stmt->fetchAll();


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block admin-sidebar collapse shadow-sm" style="min-height: 100vh;">
                <div class="position-sticky pt-4 px-3 d-flex flex-column h-100">
                    <div class="text-center mb-5 position-relative">
                        <img src="../image/logo.png" alt="JBG Stays Logo" class="logo-img" style="max-height: 60px; margin-bottom: 1rem;">
                        <small class="text-muted text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 1px;">Admin Console</small>

                        <button id="admin-theme-toggle"
                            class="btn btn-link position-absolute top-0 end-0 p-0 text-muted" title="Toggle Theme">
                            <i class="fas fa-sun"></i>
                        </button>
                    </div>

                    <ul class="nav flex-column flex-grow-1">
                        <li class="nav-item mb-2">
                            <a class="nav-link active d-flex align-items-center p-3 rounded" href="dashboard.php">
                                <i class="fas fa-chart-line me-3"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link d-flex align-items-center p-3 rounded" href="settings.php">
                                <i class="fas fa-cog me-3"></i> Settings
                            </a>
                        </li>
                    </ul>

                    <div class="mt-auto pb-4">
                        <hr class="border-secondary mb-4">
                        <a class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center py-2 rounded-pill shadow-sm"
                            href="logout.php" style="border-width: 1px; font-size: 0.9rem;">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </div>
                </div>
            </nav>

            <script>
                // Theme logic for Admin Section
                const adminThemeToggle = document.getElementById('admin-theme-toggle');
                const adminThemeIcon = adminThemeToggle.querySelector('i');
                const adminStorageKey = 'jbg_admin_theme';

                const getAdminTheme = () => localStorage.getItem(adminStorageKey) || 'dark';

                const applyAdminTheme = (theme) => {
                    if (theme === 'light') {
                        document.body.classList.add('light-theme');
                        adminThemeIcon.classList.replace('fa-sun', 'fa-moon');
                    } else {
                        document.body.classList.remove('light-theme');
                        adminThemeIcon.classList.replace('fa-moon', 'fa-sun');
                    }
                };

                applyAdminTheme(getAdminTheme());

                adminThemeToggle.addEventListener('click', () => {
                    const newTheme = document.body.classList.contains('light-theme') ? 'dark' : 'light';
                    localStorage.setItem(adminStorageKey, newTheme);
                    applyAdminTheme(newTheme);
                });
            </script>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div
                    class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom border-secondary">
                    <h1 class="h2 text-white serif-font">Dashboard Overview</h1>
                    <div class="d-flex align-items-center">
                        <span class="me-3 text-muted small">Welcome, Admin</span>
                        <div class="avatar-circle bg-dark d-flex align-items-center justify-content-center text-white"
                            style="width: 40px; height: 40px; border-radius: 50%;">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card bg-dark border-0 h-100 shadow-sm">
                            <div class="card-body p-4 d-flex align-items-center">
                                <div class="stat-icon p-3 rounded-circle me-3"
                                    style="background: rgba(198, 164, 92, 0.1); color: var(--gold-accent); width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-hotel fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1 small text-uppercase" style="letter-spacing: 1px;">Total
                                        Bookings</h6>
                                    <h3 class="mb-0 fw-bold text-white serif-font"><?php echo $total_bookings; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Pending Card -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card bg-dark border-0 h-100 shadow-sm">
                            <div class="card-body p-4 d-flex align-items-center">
                                <div class="stat-icon p-3 rounded-circle me-3"
                                    style="background: rgba(198, 164, 92, 0.1); color: var(--gold-accent); width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-clock fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1 small text-uppercase" style="letter-spacing: 1px;">
                                        Pending</h6>
                                    <h3 class="mb-0 fw-bold text-white serif-font"><?php echo $pending_bookings; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Revenue Card -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="card bg-dark border-0 h-100 shadow-sm">
                            <div class="card-body p-4 d-flex align-items-center">
                                <div class="stat-icon p-3 rounded-circle me-3"
                                    style="background: rgba(198, 164, 92, 0.1); color: var(--gold-accent); width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-wallet fa-lg"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1 small text-uppercase" style="letter-spacing: 1px;">
                                        Revenue</h6>
                                    <h3 class="mb-0 fw-bold text-white serif-font">TZS
                                        <?php echo number_format($revenue); ?>
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Recent Bookings Table -->
                <h3 class="mb-3 text-white serif-font">Recent Bookings</h3>
                <div class="card bg-dark border-0 shadow-custom rounded-4 overflow-hidden">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr style="background-color: #14100D; border-bottom: 2px solid #1C1510;">
                                        <th class="ps-4 py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Guest</th>
                                        <th class="py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Room</th>
                                        <th class="py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Check In</th>
                                        <th class="py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Status</th>
                                        <th class="py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Method</th>
                                        <th class="pe-4 py-3"
                                            style="color: var(--gold-accent); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px;">
                                            Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-white">
                                                    <?php echo htmlspecialchars($booking['guest_name']); ?>
                                                </div>
                                                <small
                                                    class="text-muted"><?php echo htmlspecialchars($booking['guest_email']); ?></small>
                                            </td>
                                            <td><span
                                                    class="badge bg-secondary rounded-pill"><?php echo htmlspecialchars($booking['room_type']); ?></span>
                                            </td>
                                            <td><span
                                                    class="text-light"><?php echo htmlspecialchars($booking['check_in']); ?></span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge <?php 
                                                        if ($booking['payment_status'] == 'paid') {
                                                            echo 'bg-success';
                                                        } elseif ($booking['payment_status'] == 'Confirmed') {
                                                            echo 'bg-success';
                                                        } elseif ($booking['payment_status'] == 'failed') {
                                                            echo 'bg-danger';
                                                        } else {
                                                            echo 'bg-warning';
                                                        }
                                                    ?>">
                                                    <?php 
                                                        if ($booking['payment_status'] == 'paid') {
                                                            echo 'Payment Received';
                                                        } elseif ($booking['payment_status'] == 'Confirmed') {
                                                            echo 'Confirmed';
                                                        } elseif ($booking['payment_status'] == 'failed') {
                                                            echo 'Payment Failed';
                                                        } else {
                                                            echo 'Awaiting Payment';
                                                        }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-info text-dark">
                                                    <?php echo htmlspecialchars(ucfirst($booking['payment_method'] ?? 'mobile')); ?>
                                                </span>
                                            </td>
                                            <td class="pe-4">
                                                <div class="btn-group" role="group">
                                                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                                        data-bs-toggle="modal" data-bs-target="#viewBookingModal"
                                                        data-id="<?php echo $booking['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($booking['guest_name']); ?>"
                                                        data-email="<?php echo htmlspecialchars($booking['guest_email']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($booking['guest_phone']); ?>"
                                                        data-room="<?php echo htmlspecialchars($booking['room_type']); ?>"
                                                        data-checkin="<?php echo htmlspecialchars($booking['check_in']); ?>"
                                                        data-checkout="<?php echo htmlspecialchars($booking['check_out']); ?>"
                                                        data-total="<?php echo number_format($booking['total_amount']); ?>"
                                                        data-method="<?php echo htmlspecialchars($booking['payment_method'] ?? 'mobile'); ?>"
                                                        data-status="<?php echo htmlspecialchars($booking['payment_status']); ?>">
                                                        View
                                                    </button>
                                                    <?php if ($booking['payment_status'] === 'paid'): ?>
                                                        <button class="btn btn-sm btn-outline-success rounded-pill px-2 approve-booking-btn"
                                                            data-booking-id="<?php echo $booking['id']; ?>"
                                                            title="Approve booking and confirm reservation">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2 reject-booking-btn"
                                                            data-booking-id="<?php echo $booking['id']; ?>"
                                                            data-bs-toggle="modal" data-bs-target="#rejectBookingModal"
                                                            title="Reject booking">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php elseif ($booking['payment_status'] === 'failed'): ?>
                                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2 disabled"
                                                            title="Payment failed - cannot approve" 
                                                            disabled>
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                        <small class="badge bg-danger ms-2">Payment Failed</small>
                                                    <?php elseif ($booking['payment_status'] === 'Confirmed'): ?>
                                                        <button class="btn btn-sm btn-outline-secondary rounded-pill px-2 disabled" disabled>
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <small class="badge bg-success ms-2">Confirmed</small>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-outline-warning rounded-pill px-2 disabled"
                                                            title="Awaiting payment from guest"
                                                            disabled>
                                                            <i class="fas fa-hourglass-end"></i>
                                                        </button>
                                                        <small class="badge bg-warning ms-2">Awaiting Payment</small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    endforeach; ?>
                                    <?php if (empty($bookings)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3 text-muted opacity-50"></i>
                                                <p>No recent bookings found.</p>
                                            </td>
                                        </tr>
                                        <?php
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

        </div>
    </div>

    <!-- View Booking Modal -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 rounded-top-4"
                    style="background-color: #1C1510; border-bottom: 1px solid #2A1E17 !important;">
                    <h5 class="modal-title fw-bold serif-font" style="color: var(--gold-accent);">Booking Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" style="background-color: #14100D;">
                    <div class="text-center mb-4">
                        <div class="avatar-circle mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                            style="width: 60px; height: 60px; font-size: 1.5rem; background: #1C1510; border: 1px solid var(--gold-accent); color: var(--gold-accent);">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4 id="modalGuestName" class="fw-bold mb-1 serif-font" style="color: #F5F1E8;"></h4>
                        <p id="modalGuestEmail" class="mb-0" style="color: #CFC6B8;"></p>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="small text-muted text-uppercase fw-bold">Booking ID</label>
                            <p id="modalBookingId" class="fw-bold text-white mb-0"></p>
                        </div>
                        <div class="col-6">
                            <label class="small text-muted text-uppercase fw-bold">Total Amount</label>
                            <p class="fw-bold text-success mb-0">TZS <span id="modalTotalAmount"></span></p>
                        </div>
                        <div class="col-12">
                            <hr class="my-2 border-secondary">
                        </div>
                        <div class="col-6">
                            <label class="small text-muted text-uppercase fw-bold">Check-in</label>
                            <p id="modalCheckIn" class="text-white mb-0"></p>
                        </div>
                        <div class="col-6">
                            <label class="small text-muted text-uppercase fw-bold">Check-out</label>
                            <p id="modalCheckOut" class="text-white mb-0"></p>
                        </div>
                        <div class="col-12">
                            <label class="small text-muted text-uppercase fw-bold">Room Type</label>
                            <p id="modalRoomType" class="text-white mb-0"></p>
                        </div>
                        <div class="col-12">
                            <label class="small text-muted text-uppercase fw-bold">Phone</label>
                            <p id="modalGuestPhone" class="text-white mb-0"></p>
                        </div>
                        <div class="col-12">
                            <label class="small text-muted text-uppercase fw-bold">Payment Method</label>
                            <p id="modalPaymentMethod" class="text-white mb-0"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 rounded-bottom-4"
                    style="background-color: #1C1510; border-top: 1px solid #2A1E17 !important;">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                        style="border-color: #2A1E17;">Close</button>
                    <button type="button" class="btn btn-success px-4" id="approveBookingBtn" 
                        title="Approve this booking">
                        <i class="fas fa-check me-2"></i>Approve
                    </button>
                    <button type="button" class="btn btn-warning px-4" id="rejectBookingModalBtn" 
                        data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#rejectBookingModal"
                        title="Reject this booking">
                        <i class="fas fa-times me-2"></i>Reject
                    </button>
                    <button type="button" class="btn btn-danger px-4" id="deleteBookingBtnModal">Delete Booking</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Booking Modal -->
    <div class="modal fade" id="rejectBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 rounded-top-4"
                    style="background-color: #1C1510; border-bottom: 1px solid #2A1E17 !important;">
                    <h5 class="modal-title fw-bold serif-font" style="color: #f8d7da;">Reject Booking</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" style="background-color: #14100D;">
                    <p class="text-light mb-3">Are you sure you want to reject this booking? The guest will receive a notification email.</p>
                    <div class="mb-3">
                        <label for="rejectionReason" class="form-label text-light">Reason for Rejection (optional)</label>
                        <textarea class="form-control" id="rejectionReason" rows="3" 
                            placeholder="e.g., Dates not available, or any other reason..." 
                            style="background-color: #1C1510; color: #F5F1E8; border-color: #2A1E17;"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 rounded-bottom-4"
                    style="background-color: #1C1510; border-top: 1px solid #2A1E17 !important;">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal"
                        style="border-color: #2A1E17;">Cancel</button>
                    <button type="button" class="btn btn-danger px-4" id="confirmRejectBtn">
                        <i class="fas fa-times me-2"></i>Reject Booking
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Modal Data Population
        const viewModal = document.getElementById('viewBookingModal');
        const rejectModal = document.getElementById('rejectBookingModal');
        let currentBookingId = null;

        viewModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            currentBookingId = button.getAttribute('data-id');
            const status = button.getAttribute('data-status');

            document.getElementById('modalBookingId').textContent = '#' + currentBookingId;
            document.getElementById('modalPaymentMethod').textContent = button.getAttribute('data-method');
            document.getElementById('modalGuestName').textContent = button.getAttribute('data-name');
            document.getElementById('modalGuestEmail').textContent = button.getAttribute('data-email');
            document.getElementById('modalGuestPhone').textContent = button.getAttribute('data-phone');
            document.getElementById('modalRoomType').textContent = button.getAttribute('data-room');
            document.getElementById('modalCheckIn').textContent = button.getAttribute('data-checkin');
            document.getElementById('modalCheckOut').textContent = button.getAttribute('data-checkout');
            document.getElementById('modalTotalAmount').textContent = button.getAttribute('data-total');

            // Show/hide approve and reject buttons based on payment status
            const approveBtn = document.getElementById('approveBookingBtn');
            const rejectBtn = document.getElementById('rejectBookingModalBtn');
            const deleteBtn = document.getElementById('deleteBookingBtnModal');
            
            // Only show approve for PAID status
            if (status === 'paid') {
                approveBtn.style.display = 'block';
                rejectBtn.style.display = 'block';
                deleteBtn.style.display = 'block';
                approveBtn.className = 'btn btn-success px-4';
                approveBtn.innerHTML = '<i class="fas fa-check me-2"></i>Approve & Confirm';
                // Ensure not disabled
                approveBtn.disabled = false;
            } else if (status === 'failed') {
                approveBtn.style.display = 'none';
                rejectBtn.style.display = 'block';
                deleteBtn.style.display = 'block';
            } else if (status === 'Confirmed') {
                approveBtn.style.display = 'none';
                rejectBtn.style.display = 'none';
                deleteBtn.style.display = 'block';
            } else {
                // pending or other status
                approveBtn.style.display = 'none';
                rejectBtn.style.display = 'none';
                deleteBtn.style.display = 'block';
            }
        });

        // Approve Booking from Modal
        document.getElementById('approveBookingBtn').addEventListener('click', function() {
            if (!currentBookingId) return;
            approveBooking(currentBookingId);
        });

        // Approve Booking from Table Button
        document.querySelectorAll('.approve-booking-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const bookingId = this.getAttribute('data-booking-id');
                approveBooking(bookingId);
            });
        });

        function approveBooking(bookingId) {
            if (confirm('Are you sure you want to approve this booking? A confirmation email will be sent to the guest.')) {
                const formData = new FormData();
                formData.append('action', 'approve');
                formData.append('booking_id', bookingId);

                fetch('../api/approve_booking.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Close modal if open
                        const modal = bootstrap.Modal.getInstance(viewModal);
                        if (modal) modal.hide();

                        showAlert(data.message, 'success');

                        // Reload page after 1.5 seconds
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(data.message || 'Failed to approve booking', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('An error occurred while approving the booking', 'danger');
                });
            }
        }

        // Reject Booking from Table Button
        document.querySelectorAll('.reject-booking-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                currentBookingId = this.getAttribute('data-booking-id');
                document.getElementById('rejectionReason').value = '';
            });
        });

        // Confirm Reject Button
        document.getElementById('confirmRejectBtn').addEventListener('click', function() {
            if (!currentBookingId) return;
            
            const reason = document.getElementById('rejectionReason').value;
            const formData = new FormData();
            formData.append('action', 'reject');
            formData.append('booking_id', currentBookingId);
            formData.append('reason', reason);

            fetch('../api/approve_booking.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(rejectModal);
                    if (modal) modal.hide();

                    showAlert(data.message, 'success');

                    // Reload page after 1.5 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert(data.message || 'Failed to reject booking', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while rejecting the booking', 'danger');
            });
        });

        // Delete Booking Handler
        document.getElementById('deleteBookingBtnModal').addEventListener('click', function() {
            if (!currentBookingId) return;

            const guestName = document.getElementById('modalGuestName').textContent;
            
            if (confirm(`Are you sure you want to delete the booking for ${guestName}? This action cannot be undone.`)) {
                deleteBooking(currentBookingId);
            }
        });

        // Delete booking from table
        document.querySelectorAll('.delete-booking-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const bookingId = this.getAttribute('data-booking-id');
                const guestName = this.getAttribute('data-guest-name');

                if (confirm(`Are you sure you want to delete the booking for ${guestName}? This action cannot be undone.`)) {
                    deleteBooking(bookingId);
                }
            });
        });

        // Perform the actual deletion
        function deleteBooking(bookingId) {
            const formData = new FormData();
            formData.append('booking_id', bookingId);

            fetch('../api/delete_booking.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close modal if open
                    const modal = bootstrap.Modal.getInstance(viewModal);
                    if (modal) modal.hide();

                    // Show success message
                    showAlert('Booking deleted successfully!', 'success');

                    // Reload page after 1.5 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert(data.message || 'Failed to delete booking', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while deleting the booking', 'danger');
            });
        }

        // Alert function
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            alertDiv.style.zIndex = '9999';
            alertDiv.role = 'alert';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.body.appendChild(alertDiv);

            // Auto-remove after 5 seconds
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>
</body>

</html>