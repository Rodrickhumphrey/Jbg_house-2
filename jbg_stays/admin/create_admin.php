<?php
require_once '../config/db_connect.php';

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $secret_key = trim($_POST['secret_key']);

    // Simple security measure: require a secret key or check if table is empty
    // For this implementation, we'll check if table is empty OR if secret key matches "setup2024"
    // This allows re-creation if needed but prevents random public access

    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    $admin_count = $stmt->fetchColumn();

    if ($admin_count > 0 && $secret_key !== 'setup2024') {
        $error = "Admin users already exist. Authorization required to create new ones.";
    }
    elseif (empty($username) || empty($password)) {
        $error = "Username and Password are required.";
    }
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    else {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
            $stmt->execute([$username, $password_hash]);
            $message = "Admin user '$username' created successfully. <a href='login.php'>Login here</a>";
        }
        catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin - JBG Stays</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: var(--background); color: var(--body-text); font-family: 'Inter', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .setup-card {
            background-color: var(--card-bg);
            border: 1px solid var(--lovable-border);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 3rem;
            width: 100%;
            max-width: 500px;
        }
        .form-control {
            background-color: #0F0A07;
            border: 1px solid #2A1E17;
            color: #fff;
            padding: 0.8rem 1rem;
        }
    </style>
</head>
<body>
    <div class="card setup-card">
        <h3 class="text-center mb-4 text-gold">Create Admin User</h3>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php
endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php
endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label text-white">New Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-white">New Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-white">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-white">Setup Key (Required if admin exists)</label>
                <input type="password" name="secret_key" class="form-control" placeholder="Leave empty for first setup">
                <div class="form-text text-muted">Use 'setup2024' if adding more admins later.</div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Account</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="text-muted small">Go to Login</a>
        </div>
    </div>
</body>
</html>
