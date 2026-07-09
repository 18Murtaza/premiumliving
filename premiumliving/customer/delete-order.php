<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';


$cid = $_SESSION['user_id'];
$error = $success = '';

$stmt = $pdo->prepare("
    SELECT o.oid, o.odate, f.fname, of.oqty, o.ototalamount, o.odeliverydate, o.ostatus
    FROM Orders o
    JOIN OrderFurnitures of ON o.oid = of.oid
    JOIN Furnitures f ON of.fid = f.fid
    WHERE o.cid = ?
");
$stmt->execute([$cid]);
$orders = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_oid'])) {
    $oid = (int)$_POST['delete_oid'];
    $stmt = $pdo->prepare("SELECT oid, odeliverydate, ostatus FROM Orders WHERE oid = ? AND cid = ?");
    $stmt->execute([$oid, $cid]);
    $order = $stmt->fetch();
    if ($order && $order['ostatus'] != 5 && canDeleteOrder($order['odeliverydate'])) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT fid, oqty FROM OrderFurnitures WHERE oid = ?");
            $stmt->execute([$oid]);
            $items = $stmt->fetchAll();
            foreach ($items as $item) {
                updateMaterialStock($item['fid'], $item['oqty'], 'add');
            }
            $stmt = $pdo->prepare("DELETE FROM OrderFurnitures WHERE oid = ?");
            $stmt->execute([$oid]);
            $stmt = $pdo->prepare("DELETE FROM Orders WHERE oid = ?");
            $stmt->execute([$oid]);
            $pdo->commit();
            $success = 'Order deleted successfully.';
            $stmt = $pdo->prepare("SELECT o.oid, o.odate, f.fname, of.oqty, o.ototalamount, o.odeliverydate, o.ostatus FROM Orders o JOIN OrderFurnitures of ON o.oid = of.oid JOIN Furnitures f ON of.fid = f.fid WHERE o.cid = ?");
            $stmt->execute([$cid]);
            $orders = $stmt->fetchAll();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Deletion failed: ' . $e->getMessage();
        }
    } else {
        $error = 'This order cannot be deleted.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Delete Order</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Delete Order</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Date</th>
                <th>Furniture</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Delivery Date</th>
                <th>Status</th>
                <th>Can Delete?</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <?php $canDel = canDeleteOrder($o['odeliverydate']) && $o['ostatus'] != 5; ?>
            <tr>
                <td><?= $o['oid'] ?></td>
                <td><?= $o['odate'] ?></td>
                <td><?= htmlspecialchars($o['fname']) ?></td>
                <td><?= $o['oqty'] ?></td>
                <td>$<?= number_format($o['ototalamount'], 2) ?></td>
                <td><?= $o['odeliverydate'] ?></td>
                <td><?= getOrderStatusText($o['ostatus']) ?></td>
                <td><?= $canDel ? 'Yes' : 'No' ?></td>
                <td>
                    <?php if ($canDel): ?>
                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this order?');">
                            <input type="hidden" name="delete_oid" value="<?= $o['oid'] ?>">
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
    <?php include '../includes/footer.php'; ?>

</body>
</html>