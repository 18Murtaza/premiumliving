<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';

$error = $success = '';
$furnitures = $pdo->query("
    SELECT f.fid, f.fname, f.fimage, f.fprice,
           (SELECT COUNT(*) FROM OrderFurnitures WHERE fid = f.fid) AS order_count
    FROM Furnitures f
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_fid'])) {
    $fid = (int)$_POST['delete_fid'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM OrderFurnitures WHERE fid = ?");
    $stmt->execute([$fid]);
    $count = $stmt->fetchColumn();
    if ($count == 0) {
        $stmt = $pdo->prepare("DELETE FROM Furnitures WHERE fid = ?");
        $stmt->execute([$fid]);
        $success = 'Furniture deleted.';
        $furnitures = $pdo->query("
            SELECT f.fid, f.fname, f.fimage, f.fprice,
                   (SELECT COUNT(*) FROM OrderFurnitures WHERE fid = f.fid) AS order_count
            FROM Furnitures f
        ")->fetchAll();
    } else {
        $error = 'Cannot delete – has existing orders.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Delete Furniture</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Delete Furniture</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Furniture ID</th>
                <th>Image</th>
                <th>Name</th>
                <th>Price</th>
                <th>Has Orders</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($furnitures as $f): ?>
            <tr>
                <td><?= $f['fid'] ?></td>
                <td><img src="../<?= htmlspecialchars($f['fimage'] ?? 'images/placeholder.jpg') ?>" width="50"></td>
                <td><?= htmlspecialchars($f['fname']) ?></td>
                <td>$<?= number_format($f['fprice'], 2) ?></td>
                <td><?= $f['order_count'] > 0 ? 'Yes' : 'No' ?></td>
                <td>
                    <?php if ($f['order_count'] == 0): ?>
                        <form method="post" onsubmit="return confirm('Delete this furniture?');">
                            <input type="hidden" name="delete_fid" value="<?= $f['fid'] ?>">
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    <?php else: ?>
                        <span class="stock-out">Cannot delete</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>