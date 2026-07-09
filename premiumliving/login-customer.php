<?php
session_start();
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer') {
    header('Location: customer/make-orders.php');
    exit;
}
require_once 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['customerId'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Please enter both fields.';
    } else {
        $stmt = $pdo->prepare("SELECT cid, cname, cpassword FROM Customers WHERE cname = ? OR ctel = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        if ($user) {
            $stored = $user['cpassword'];
            $valid = password_verify($password, $stored) || ($password === $stored);
            if ($valid) {
                $_SESSION['user_id'] = $user['cid'];
                $_SESSION['user_name'] = $user['cname'];
                $_SESSION['role'] = 'customer';
                header('Location: customer/make-orders.php');
                exit;
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Customer not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Premium Living Furniture</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Premium Living Furniture</h1>
            <p>Customer Login</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label for="customerId">Customer ID or Email</label>
                <input type="text" id="customerId" name="customerId" placeholder="Enter Customer ID or Email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </div>
            <div class="auth-links">
                <a href="register.php">Don't have an account? Register here</a>
                <a href="forgot-password.php">Forgot Password?</a>
            </div>
        </form>
        <div class="demo-info">
            <p><strong>Demo Credentials:</strong></p>
            <p>Customer ID: C1001 | Password: customer123</p>
            <p>Email: john.doe@example.com | Password: customer123</p>
        </div>
        <div class="back-link">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</div>
<script src="js/main.js"></script>
</body>
</html>