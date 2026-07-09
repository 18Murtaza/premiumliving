<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';

$materials = $pdo->query("SELECT mid, mname, munit FROM Materials")->fetchAll();
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_furniture'])) {
    $fname = trim($_POST['fname']);
    $fdesc = trim($_POST['fdesc']);
    $fprice = (float)$_POST['fprice'];
    $fimage = '';
    if (isset($_FILES['fimage']) && $_FILES['fimage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../images/';
        $ext = pathinfo($_FILES['fimage']['name'], PATHINFO_EXTENSION);
        $fnameClean = preg_replace('/[^a-zA-Z0-9]/', '_', $fname);
        $filename = $fnameClean . '_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['fimage']['tmp_name'], $uploadDir . $filename);
        $fimage = 'images/' . $filename;
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO Furnitures (fname, fdesc, fprice, fimage) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fname, $fdesc, $fprice, $fimage]);
        $fid = $pdo->lastInsertId();
        $materialsList = $_POST['materials'] ?? [];
        $quantities = $_POST['quantities'] ?? [];
        foreach ($materialsList as $index => $mid) {
            if (!empty($mid) && !empty($quantities[$index])) {
                $stmt = $pdo->prepare("INSERT INTO FurnitureMaterials (fid, mid, pmqty) VALUES (?, ?, ?)");
                $stmt->execute([$fid, $mid, (int)$quantities[$index]]);
            }
        }
        $pdo->commit();
        $success = 'Furniture added successfully.';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Add Furniture</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Add New Furniture</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>Furniture Name *</label>
            <input type="text" name="fname" required>
        </div>
        <div class="form-group">
            <label>Description *</label>
            <textarea name="fdesc" rows="3" required></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Price ($) *</label>
                <input type="number" step="0.01" name="fprice" required>
            </div>
            <div class="form-group">
                <label>Image</label>
                <input type="file" name="fimage" accept="image/*">
            </div>
        </div>
        <div class="card-title">Materials Required</div>
        <div id="materialsContainer">
            <div class="form-row material-row">
                <div class="form-group">
                    <label>Material</label>
                    <select name="materials[]" class="material-select">
                        <option value="">Select</option>
                        <?php foreach ($materials as $m): ?>
                            <option value="<?= $m['mid'] ?>"><?= htmlspecialchars($m['mname']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="quantities[]" class="material-qty" min="1">
                </div>
                <button type="button" onclick="removeRow(this)">Remove</button>
            </div>
        </div>
        <button type="button" onclick="addMaterialRow()">+ Add Material</button>
        <div class="form-group">
            <button type="submit" name="add_furniture" class="btn btn-success">Add Furniture</button>
        </div>
    </form>
</div>
<script>
function addMaterialRow() {
    const container = document.getElementById('materialsContainer');
    const row = container.querySelector('.material-row').cloneNode(true);
    row.querySelectorAll('input, select').forEach(el => el.value = '');
    container.appendChild(row);
}
function removeRow(btn) {
    const rows = document.querySelectorAll('.material-row');
    if (rows.length > 1) btn.closest('.material-row').remove();
}
</script>
</body>
</html>