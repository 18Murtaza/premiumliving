<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$error = $success = '';
$orders = $pdo->query("
    SELECT o.oid, o.odate, f.fname, f.fimage, of.oqty, o.ototalamount, c.cname, c.ctel, o.odeliveraddress, o.odeliverydate, o.ostatus
    FROM Orders o
    JOIN OrderFurnitures of ON o.oid = of.oid
    JOIN Furnitures f ON of.fid = f.fid
    JOIN Customers c ON o.cid = c.cid
    ORDER BY o.oid DESC
")->fetchAll();

// For each order, fetch materials with available quantity
foreach ($orders as &$order) {
    $stmt = $pdo->prepare("
        SELECT m.mname, fm.pmqty, m.munit, m.mqty AS available_qty
        FROM FurnitureMaterials fm
        JOIN Materials m ON fm.mid = m.mid
        WHERE fm.fid = (SELECT fid FROM OrderFurnitures WHERE oid = ? LIMIT 1)
    ");
    $stmt->execute([$order['oid']]);
    $materials = $stmt->fetchAll();
    $order['materials_detail'] = $materials;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $oid = (int)$_POST['oid'];
    $newQty = (int)$_POST['new_qty'];
    $newStatus = (int)$_POST['new_status'];
    $stmt = $pdo->prepare("SELECT fid, oqty FROM OrderFurnitures WHERE oid = ?");
    $stmt->execute([$oid]);
    $item = $stmt->fetch();
    if ($item) {
        $oldQty = $item['oqty'];
        $fid = $item['fid'];
        $diff = $newQty - $oldQty;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE OrderFurnitures SET oqty = ? WHERE oid = ?");
            $stmt->execute([$newQty, $oid]);
            $price = getFurniturePrice($fid);
            $newTotal = $price * $newQty;
            $stmt = $pdo->prepare("UPDATE Orders SET ototalamount = ?, ostatus = ? WHERE oid = ?");
            $stmt->execute([$newTotal, $newStatus, $oid]);
            if ($diff != 0) {
                if ($diff > 0) updateMaterialStock($fid, $diff, 'subtract');
                else updateMaterialStock($fid, -$diff, 'add');
            }
            $pdo->commit();
            $success = 'Order updated successfully.';
            // Refresh
            $orders = $pdo->query("
                SELECT o.oid, o.odate, f.fname, f.fimage, of.oqty, o.ototalamount, c.cname, c.ctel, o.odeliveraddress, o.odeliverydate, o.ostatus
                FROM Orders o
                JOIN OrderFurnitures of ON o.oid = of.oid
                JOIN Furnitures f ON of.fid = f.fid
                JOIN Customers c ON o.cid = c.cid
                ORDER BY o.oid DESC
            ")->fetchAll();
            foreach ($orders as &$order) {
                $stmt = $pdo->prepare("
                    SELECT m.mname, fm.pmqty, m.munit, m.mqty AS available_qty
                    FROM FurnitureMaterials fm
                    JOIN Materials m ON fm.mid = m.mid
                    WHERE fm.fid = (SELECT fid FROM OrderFurnitures WHERE oid = ? LIMIT 1)
                ");
                $stmt->execute([$order['oid']]);
                $materials = $stmt->fetchAll();
                $order['materials_detail'] = $materials;
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Update failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Update Orders</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Manage Orders</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Date</th>
                <th>Furniture</th>
                <th>Image</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Customer</th>
                <th>Contact</th>
                <th>Address</th>
                <th>Delivery Date</th>
                <th>Status</th>
                <th>Materials (used / available)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= $o['oid'] ?></td>
                <td><?= $o['odate'] ?></td>
                <td><?= htmlspecialchars($o['fname']) ?></td>
                <td><img src="../<?= htmlspecialchars($o['fimage'] ?? 'images/placeholder.jpg') ?>" width="50"></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="oid" value="<?= $o['oid'] ?>">
                        <input type="number" name="new_qty" value="<?= $o['oqty'] ?>" min="1" style="width:60px;">
                </td>
                <td>$<?= number_format($o['ototalamount'], 2) ?></td>
                <td><?= htmlspecialchars($o['cname']) ?></td>
                <td><?= htmlspecialchars($o['ctel']) ?></td>
                <td><?= htmlspecialchars($o['odeliveraddress']) ?></td>
                <td><?= $o['odeliverydate'] ?></td>
                <td>
                    <select name="new_status">
                        <?php for ($i=0; $i<=5; $i++): ?>
                            <option value="<?= $i ?>" <?= $i==$o['ostatus']?'selected':'' ?>><?= getOrderStatusText($i) ?></option>
                        <?php endfor; ?>
                    </select>
                </td>
                <td>
                    <?php if (!empty($o['materials_detail'])): ?>
                        <?php foreach ($o['materials_detail'] as $mat): ?>
                            <?= htmlspecialchars($mat['mname']) ?>: used <?= $mat['pmqty'] ?> (avail: <?= $mat['available_qty'] ?> <?= htmlspecialchars($mat['munit']) ?>)<br>
                        <?php endforeach; ?>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </td>
                <td><button type="submit" name="update_order" class="btn btn-success">Update</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>