<?php
session_start();
require_once 'includes/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

$error = $success = '';
$role = $_POST['role'] ?? 'customer';
$identifier = $_POST['identifier'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier']);
    $role = $_POST['role'] ?? 'customer';
    if (empty($identifier)) {
        $error = 'Please enter your username or email.';
    } else {
        if ($role === 'staff') {
            $table = 'Staffs';
            $idCol = 'sid';
            $nameCol = 'sname';
            $emailCol = 'email';
        } else {
            $table = 'Customers';
            $idCol = 'cid';
            $nameCol = 'cname';
            $emailCol = 'email';
        }

        $stmt = $pdo->prepare("SELECT $idCol, $nameCol, $emailCol FROM $table WHERE $nameCol = ? OR $emailCol = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user) {
            if (empty($user[$emailCol])) {
                $error = 'This account has no email address. Please contact admin.';
            } else {
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $updateStmt = $pdo->prepare("UPDATE $table SET reset_token = ?, reset_expiry = ? WHERE $idCol = ?");
                $updateStmt->execute([$token, $expiry, $user[$idCol]]);

                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/reset-password.php?token=" . $token . "&role=" . $role;
                $userEmail = $user[$emailCol];
                $userName = $user[$nameCol];

                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'iamharisali29@gmail.com';
                    $mail->Password   = 'wzee euao ahvh ibaf';   // Your app password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    // 🔧 FIX: Disable SSL certificate verification (safe for local testing)
                    $mail->SMTPOptions = array(
                        'ssl' => array(
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true
                        )
                    );

                    $mail->setFrom('iamharisali29@gmail.com', 'Premium Living Furniture');
                    $mail->addAddress($userEmail, $userName);
                    $mail->Subject = 'Password Reset Request';
                    $mail->Body = "Hello $userName,\n\nYou requested a password reset. Click the link below to reset your password (valid for 1 hour):\n$resetLink\n\nIf you did not request this, please ignore this email.\n\nRegards,\nPremium Living Furniture Team";

                    $mail->send();
                    $success = 'A password reset link has been sent to your email address.';
                } catch (Exception $e) {
                    // Fallback: display link on screen
                    $error = "Email could not be sent. Please use this link to reset your password (valid for 1 hour):<br><a href='$resetLink'>$resetLink</a>";
                    error_log("PHPMailer Error: " . $mail->ErrorInfo);
                }
            }
        } else {
            $error = 'No account found with that username/email.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - Premium Living</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Forgot Password</h1>
            <p>Enter your username or email to reset your password.</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if (empty($success) && empty($error)): ?>
        <form method="post">
            <div class="form-group">
                <label for="identifier">Username / Email</label>
                <input type="text" id="identifier" name="identifier" value="<?= htmlspecialchars($identifier) ?>" required>
            </div>
            <div class="form-group">
                <label for="role">I am a:</label>
                <select name="role" id="role" required>
                    <option value="customer" <?= $role==='customer'?'selected':'' ?>>Customer</option>
                    <option value="staff" <?= $role==='staff'?'selected':'' ?>>Staff</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
            </div>
        </form>
        <?php endif; ?>
        <div class="back-link">
            <a href="login-customer.php">← Back to Customer Login</a> | <a href="login-staff.php">Staff Login</a>
        </div>
    </div>
</div>
</body>
</html>