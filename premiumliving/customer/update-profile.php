<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';

$cid = $_SESSION['user_id'];
$error = $success = '';
$user = [];

$stmt = $pdo->prepare("SELECT cname, ctel, caddr, company FROM Customers WHERE cid = ?");
$stmt->execute([$cid]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $contact = trim($_POST['contactNumber'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $company = trim($_POST['company'] ?? '');
    
    if (empty($contact) || empty($address)) {
        $error = 'Contact and Address are required.';
    } else {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE Customers SET cpassword = ?, ctel = ?, caddr = ?, company = ? WHERE cid = ?");
            $stmt->execute([$hashed, $contact, $address, $company, $cid]);
        } else {
            $stmt = $pdo->prepare("UPDATE Customers SET ctel = ?, caddr = ?, company = ? WHERE cid = ?");
            $stmt->execute([$contact, $address, $company, $cid]);
        }
        $success = 'Profile updated successfully.';
        $stmt = $pdo->prepare("SELECT cname, ctel, caddr, company FROM Customers WHERE cid = ?");
        $stmt->execute([$cid]);
        $user = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Update Profile</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Update Profile</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label>Customer ID</label>
            <input type="text" value="<?= $cid ?>" readonly>
        </div>
        <div class="form-group">
            <label>Name</label>
            <input type="text" value="<?= htmlspecialchars($user['cname']) ?>" readonly>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="password" placeholder="Leave blank to keep current">
            </div>
            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contactNumber" value="<?= htmlspecialchars($user['ctel']) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" value="<?= htmlspecialchars($user['caddr']) ?>" required>
            </div>
            <div class="form-group">
                <label>Company</label>
                <input type="text" name="company" value="<?= htmlspecialchars($user['company']) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-success">Update</button>
    </form>
</div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>