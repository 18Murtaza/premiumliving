<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$cid = $_SESSION['user_id'];
$error = $success = '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Total rows
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM Orders WHERE cid = ?");
$totalStmt->execute([$cid]);
$totalRows = $totalStmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Sort
$sort = $_GET['sort'] ?? 'oid';
$order = $_GET['order'] ?? 'desc';
$allowed = ['oid', 'odate', 'ostatus'];
if (!in_array($sort, $allowed)) $sort = 'oid';
$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// Fetch orders
$stmt = $pdo->prepare("
    SELECT o.oid, o.odate, f.fname, of.oqty, o.ototalamount, o.odeliverydate, o.ostatus
    FROM Orders o
    JOIN OrderFurnitures of ON o.oid = of.oid
    JOIN Furnitures f ON of.fid = f.fid
    WHERE o.cid = ?
    ORDER BY $sort $order
    LIMIT ? OFFSET ?
");
$stmt->execute([$cid, $limit, $offset]);
$orders = $stmt->fetchAll();

// Handle Cancel Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $oid = (int)$_POST['cancel_oid'];
    if (cancelOrder($oid)) {
        $success = 'Order cancelled successfully.';
        // Refresh list
        $stmt = $pdo->prepare("
            SELECT o.oid, o.odate, f.fname, of.oqty, o.ototalamount, o.odeliverydate, o.ostatus
            FROM Orders o
            JOIN OrderFurnitures of ON o.oid = of.oid
            JOIN Furnitures f ON of.fid = f.fid
            WHERE o.cid = ?
            ORDER BY $sort $order
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$cid, $limit, $offset]);
        $orders = $stmt->fetchAll();
    } else {
        $error = 'Could not cancel order.';
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>View Orders</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2>My Order Records</h2>
        <p>View and manage your order history</p>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

    <div class="card">
        <div class="sort-controls">
            <label>Sort by: </label>
            <select onchange="window.location.href='?sort='+this.value+'&order=<?= ($order==='ASC'?'desc':'asc') ?>&page=<?= $page ?>'">
                <option value="oid" <?= $sort=='oid'?'selected':'' ?>>Order ID</option>
                <option value="odate" <?= $sort=='odate'?'selected':'' ?>>Order Date</option>
                <option value="ostatus" <?= $sort=='ostatus'?'selected':'' ?>>Status</option>
            </select>
            <a href="?sort=<?= $sort ?>&order=<?= ($order==='ASC'?'desc':'asc') ?>&page=<?= $page ?>">Toggle Order</a>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Order Date</th>
                    <th>Furniture</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Delivery Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <?php $canCancel = ($o['ostatus'] == 1 && canDeleteOrder($o['odeliverydate'])); ?>
                <tr>
                    <td><?= $o['oid'] ?></td>
                    <td><?= $o['odate'] ?></td>
                    <td><?= htmlspecialchars($o['fname']) ?></td>
                    <td><?= $o['oqty'] ?></td>
                    <td>$<?= number_format($o['ototalamount'], 2) ?></td>
                    <td><?= $o['odeliverydate'] ?></td>
                    <td><?= getOrderStatusText($o['ostatus']) ?></td>
                    <td>
                        <a href="order-details.php?oid=<?= $o['oid'] ?>" class="btn btn-secondary btn-sm">Details</a>
                        <?php if ($canCancel): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Cancel this order?');">
                                <input type="hidden" name="cancel_oid" value="<?= $o['oid'] ?>">
                                <button type="submit" name="cancel_order" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div style="margin-top:20px; text-align:center;">
            <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&sort=<?= $sort ?>&order=<?= strtolower($order) ?>" class="btn btn-secondary btn-sm">Previous</a><?php endif; ?>
            <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&sort=<?= $sort ?>&order=<?= strtolower($order) ?>" <?= $i==$page?'style="font-weight:bold; text-decoration:underline;"':'' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&sort=<?= $sort ?>&order=<?= strtolower($order) ?>" class="btn btn-secondary btn-sm">Next</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>