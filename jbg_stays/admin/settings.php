<?php
require_once '../includes/auth_session.php';
require_once '../config/db_connect.php';
checkAdminLogin();

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required.";
    }
    elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    }
    else {
        $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (password_verify($current_password, $admin['password_hash'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
            if ($update->execute([$new_hash, $_SESSION['admin_id']])) {
                $message = "Password updated successfully.";
            }
            else {
                $error = "Failed to update password. Please try again.";
            }
        }
        else {
            $error = "Current password is incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - JBG Stays Admin</title>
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

                        <button id="admin-theme-toggle" class="btn btn-link position-absolute top-0 end-0 p-0 text-muted" title="Toggle Theme">
                            <i class="fas fa-sun"></i>
                        </button>
                    </div>
                    
                    <ul class="nav flex-column flex-grow-1">
                        <li class="nav-item mb-2">
                            <a class="nav-link d-flex align-items-center p-3 rounded" href="dashboard.php">
                                <i class="fas fa-chart-line me-3"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link active d-flex align-items-center p-3 rounded" href="settings.php">
                                <i class="fas fa-cog me-3"></i> Settings
                            </a>
                        </li>
                    </ul>

                    <div class="mt-auto pb-4">
                        <hr class="border-secondary mb-4">
                        <a class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center py-2 rounded-pill shadow-sm" href="logout.php" style="border-width: 1px; font-size: 0.9rem;">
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom border-secondary">
                    <h1 class="h2 text-white serif-font">Account Settings</h1>
                </div>

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card bg-dark border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="text-white serif-font mb-4">Change Password</h5>
                                
                                <?php if ($message): ?>
                                    <div class="alert alert-success border-0 shadow-sm" style="background: rgba(40, 167, 69, 0.1); color: #28a745;"><?php echo $message; ?></div>
                                <?php
endif; ?>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger border-0 shadow-sm" style="background: rgba(220, 53, 69, 0.1); color: #dc3545;"><?php echo $error; ?></div>
                                <?php
endif; ?>

                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label text-muted small text-uppercase" style="letter-spacing: 1px;">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label text-muted small text-uppercase" style="letter-spacing: 1px;">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label text-muted small text-uppercase" style="letter-spacing: 1px;">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold mt-2 shadow-lg">
                                        Update Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
