<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end = $_GET['end'] ?? date('Y-m-d');

// Sales by furniture with date filter
$stmt = $pdo->prepare("
    SELECT f.fid, f.fname, f.fimage, SUM(of.oqty) AS total_sold, SUM(f.fprice * of.oqty) AS total_sales
    FROM OrderFurnitures of
    JOIN Furnitures f ON of.fid = f.fid
    JOIN Orders o ON of.oid = o.oid
    WHERE o.odate BETWEEN ? AND ?
    GROUP BY f.fid
    ORDER BY total_sold DESC
");
$stmt->execute([$start, $end]);
$sales = $stmt->fetchAll();

// Material usage (optional)
$materials = $pdo->query("
    SELECT m.mname, m.mqty AS current_stock
    FROM Materials m
")->fetchAll();

$totalSold = array_sum(array_column($sales, 'total_sold'));
$totalSales = array_sum(array_column($sales, 'total_sales'));
?>
<!DOCTYPE html>
<html>
<head><title>Reports</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <h2>Sales Report</h2>
    <form method="get" style="display:flex; gap:15px; align-items:center; margin-bottom:20px; flex-wrap:wrap;">
        <label>From: <input type="date" name="start" value="<?= $start ?>"></label>
        <label>To: <input type="date" name="end" value="<?= $end ?>"></label>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>Furniture ID</th>
                <th>Name</th>
                <th>Image</th>
                <th>Total Sold</th>
                <th>Total Sales ($)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sales as $s): ?>
            <tr>
                <td><?= $s['fid'] ?></td>
                <td><?= htmlspecialchars($s['fname']) ?></td>
                <td><img src="../<?= htmlspecialchars($s['fimage'] ?? 'images/placeholder.jpg') ?>" width="50"></td>
                <td><?= $s['total_sold'] ?></td>
                <td>$<?= number_format($s['total_sales'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" style="text-align:right;"><strong>Total</strong></td>
                <td><strong><?= $totalSold ?></strong></td>
                <td><strong>$<?= number_format($totalSales, 2) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <div class="card" style="margin-top:30px;">
        <div class="card-title">Material Stock Status</div>
        <table class="data-table">
            <thead><tr><th>Material Name</th><th>Current Stock</th></tr></thead>
            <tbody>
            <?php foreach ($materials as $m): ?>
                <tr><td><?= htmlspecialchars($m['mname']) ?></td><td><?= $m['current_stock'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>