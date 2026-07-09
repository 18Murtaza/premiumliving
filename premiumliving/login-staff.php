<?php
session_start();
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'staff') {
    header('Location: staff/dashboard.php');
    exit;
}
require_once 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['staffId'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Please enter both fields.';
    } else {
        $stmt = $pdo->prepare("SELECT sid, sname, spassword FROM Staffs WHERE sname = ? OR stel = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        if ($user) {
            $stored = $user['spassword'];
            $valid = password_verify($password, $stored) || ($password === $stored);
            if ($valid) {
                $_SESSION['user_id'] = $user['sid'];
                $_SESSION['user_name'] = $user['sname'];
                $_SESSION['role'] = 'staff';
                header('Location: staff/dashboard.php');
                exit;
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Staff not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - Premium Living Furniture</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Premium Living Furniture</h1>
            <p>Staff Portal Login</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label for="staffId">Staff ID or Email</label>
                <input type="text" id="staffId" name="staffId" placeholder="Enter Staff ID or Email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-secondary btn-block">Login</button>
            </div>
            <div class="auth-links">
                <a href="forgot-password.php">Forgot Password?</a>
            </div>
        </form>
        <div class="demo-info">
            <p><strong>Demo Credentials:</strong></p>
            <p>Staff ID: S1001 | Password: admin123</p>
            <p>Email: admin@premiumliving.com | Password: admin123</p>
        </div>
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</div>
<script src="js/main.js"></script>
</body>
</html>