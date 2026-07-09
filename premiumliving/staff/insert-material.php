<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mname = trim($_POST['mname']);
    $mqty = (int)$_POST['mqty'];
    $munit = trim($_POST['munit']);
    if ($mname && $mqty >= 0 && $munit) {
        $stmt = $pdo->prepare("INSERT INTO Materials (mname, mqty, munit) VALUES (?, ?, ?)");
        $stmt->execute([$mname, $mqty, $munit]);
        $success = 'Material added.';
    } else {
        $error = 'Please fill all fields.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Add Material</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Add New Material</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label>Material Name *</label>
            <input type="text" name="mname" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Physical Quantity *</label>
                <input type="number" name="mqty" min="0" required>
            </div>
            <div class="form-group">
                <label>Unit *</label>
                <select name="munit" required>
                    <option value="">Select</option>
                    <option value="pcs">Pieces</option>
                    <option value="meter">Meter</option>
                    <option value="kg">Kilogram</option>
                    <option value="block">Block</option>
                    <option value="sheet">Sheet</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Add Material</button>
    </form>
</div>
</body>
</html>