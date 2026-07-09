<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$cid = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT c.*, o.oid as order_number
    FROM complaints c
    JOIN Orders o ON c.order_id = o.oid
    WHERE c.customer_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$cid]);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Complaints</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2>My Complaints</h2>
        <p>View the status of your submitted complaints.</p>
    </div>

    <?php if (empty($complaints)): ?>
        <div class="card" style="text-align:center; padding:40px;">
            <h3>You haven't submitted any complaints yet.</h3>
            <p><a href="submit-complaint.php" class="btn btn-primary">Submit a Complaint</a></p>
        </div>
    <?php else: ?>
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order #</th>
                        <th>Products</th>
                        <th>Issue</th>
                        <th>Image</th>
                        <th>Status</th>
                        <th>Admin Notes</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($complaints as $c): 
                    $productNames = [];
                    if ($c['product_ids']) {
                        $ids = explode(',', $c['product_ids']);
                        $placeholders = implode(',', array_fill(0, count($ids), '?'));
                        $stmt2 = $pdo->prepare("SELECT fname FROM Furnitures WHERE fid IN ($placeholders)");
                        $stmt2->execute($ids);
                        $names = $stmt2->fetchAll(PDO::FETCH_COLUMN);
                        $productNames = $names;
                    }
                ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td><?= $c['order_number'] ?></td>
                        <td><?= !empty($productNames) ? implode(', ', array_map('htmlspecialchars', $productNames)) : 'N/A' ?></td>
                        <td><?= htmlspecialchars(substr($c['issue'], 0, 60)) ?>...</td>
                        <td>
                            <?php if ($c['image_path']): ?>
                                <a href="../<?= $c['image_path'] ?>" target="_blank">View</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= getComplaintStatusText($c['status']) ?></td>
                        <td><?= htmlspecialchars($c['admin_notes'] ?? '') ?></td>
                        <td><?= $c['created_at'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>