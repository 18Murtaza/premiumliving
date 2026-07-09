<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$oid = (int)($_GET['oid'] ?? 0);
if ($oid <= 0) {
    header('Location: view-orders.php');
    exit;
}
$cid = $_SESSION['user_id'];

// Fetch order header
$stmt = $pdo->prepare("SELECT * FROM Orders WHERE oid = ? AND cid = ?");
$stmt->execute([$oid, $cid]);
$order = $stmt->fetch();
if (!$order) {
    header('Location: view-orders.php');
    exit;
}

// Fetch items
$stmt = $pdo->prepare("
    SELECT f.fname, f.fimage, of.oqty, f.fprice, (of.oqty * f.fprice) as subtotal
    FROM OrderFurnitures of
    JOIN Furnitures f ON of.fid = f.fid
    WHERE of.oid = ?
");
$stmt->execute([$oid]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Order Details</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2>Order #<?= $oid ?></h2></div>
    <div class="card">
        <p><strong>Date:</strong> <?= $order['odate'] ?></p>
        <p><strong>Status:</strong> <?= getOrderStatusText($order['ostatus']) ?></p>
        <p><strong>Delivery Date:</strong> <?= $order['odeliverydate'] ?></p>
        <p><strong>Address:</strong> <?= htmlspecialchars($order['odeliveraddress']) ?></p>
        <p><strong>Total:</strong> $<?= number_format($order['ototalamount'], 2) ?></p>
    </div>
    <div class="card">
        <div class="card-title">Items</div>
        <table class="data-table">
            <thead><tr><th>Image</th><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><img src="../<?= htmlspecialchars($item['fimage'] ?? 'images/placeholder.jpg') ?>" width="50"></td>
                    <td><?= htmlspecialchars($item['fname']) ?></td>
                    <td><?= $item['oqty'] ?></td>
                    <td>$<?= number_format($item['fprice'], 2) ?></td>
                    <td>$<?= number_format($item['subtotal'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <a href="view-orders.php" class="btn btn-secondary">Back to Orders</a>
</div>
</body>
</html>