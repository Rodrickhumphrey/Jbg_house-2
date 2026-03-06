<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db_connect.php';

// If already logged in, show a different view instead of auto-redirecting
$already_logged_in = isset($_SESSION['admin_id']);

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$already_logged_in) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    }
    else {
        $stmt = $pdo->prepare("SELECT id, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_username'] = $username;
                header("Location: dashboard.php");
                exit();
            }
            else {
                $error = "Invalid password.";
            }
        }
        else {
            $error = "Invalid username.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; height: 100vh; background-color: var(--background); color: var(--body-text); font-family: 'Inter', sans-serif; transition: var(--transition); }
        .login-card {
            background-color: var(--card-bg);
            border: 1px solid var(--lovable-border);
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 3rem;
            max-width: 450px;
            margin: auto;
        }
        .form-control {
            background-color: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--body-text);
            padding: 0.8rem 1rem;
        }
        .form-control:focus {
            background-color: var(--input-bg);
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 4px rgba(198, 164, 92, 0.1);
            color: var(--body-text);
        }
        .form-label {
            color: var(--heading-text);
        }
        .login-logo {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--gold-accent);
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card login-card position-relative">
        <button id="admin-theme-toggle" class="btn btn-link position-absolute top-0 end-0 p-3 text-muted" title="Toggle Theme">
            <i class="fas fa-sun"></i>
        </button>
        
        <h3 class="text-center mb-4">Admin Login</h3>
        
        <?php if ($already_logged_in): ?>
            <div class="alert alert-info text-center">
                <p>You are already logged in as <strong><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></strong>.</p>
                <div class="d-grid gap-2">
                    <a href="dashboard.php" class="btn btn-success">Go to Dashboard</a>
                    <a href="logout.php" class="btn btn-outline-danger">Logout</a>
                </div>
            </div>
        <?php
else: ?>
        
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php
    endif; ?>
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
            
        <?php
endif; ?>
        
        <div class="text-center mt-3">
            <a href="../index.php" class="text-muted small">Back to Home</a>
        </div>
    </div>

    <script>
        // Theme logic for Admin Section (Login)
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
</body>
</html>
