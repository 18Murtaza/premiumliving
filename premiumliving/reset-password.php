<?php
session_start();
require_once 'includes/db.php';

$token = $_GET['token'] ?? '';
$role = $_GET['role'] ?? 'customer';
$error = $success = '';
$user = null;

if (empty($token)) {
    header('Location: forgot-password.php');
    exit;
}

$table = ($role === 'staff') ? 'Staffs' : 'Customers';
$idCol = ($role === 'staff') ? 'sid' : 'cid';
$nameCol = ($role === 'staff') ? 'sname' : 'cname';
$passCol = ($role === 'staff') ? 'spassword' : 'cpassword';

// Verify token
$stmt = $pdo->prepare("SELECT $idCol, $nameCol, reset_expiry FROM $table WHERE reset_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    $error = 'Invalid or expired token.';
} else {
    $expiry = strtotime($user['reset_expiry']);
    if ($expiry < time()) {
        $error = 'Token has expired. Please request a new password reset.';
        $user = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE $table SET $passCol = ?, reset_token = NULL, reset_expiry = NULL WHERE $idCol = ?");
        $update->execute([$hashed, $user[$idCol]]);
        $success = 'Password has been reset successfully. You can now <a href="login-' . $role . '.php">login</a>.';
        $user = null; // prevent form re-display
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Premium Living</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Reset Password</h1>
            <p>Enter your new password for <?= htmlspecialchars($user[$nameCol] ?? '') ?></p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if ($user && empty($success)): ?>
        <form method="post">
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </div>
        </form>
        <?php endif; ?>
        <div class="back-link">
            <a href="login-<?= $role ?>.php">← Back to Login</a>
        </div>
    </div>
</div>
</body>
</html>