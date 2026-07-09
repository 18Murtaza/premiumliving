<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$error = $success = '';
$statusFilter = $_GET['status'] ?? 'All';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query – count total
$countSql = "SELECT COUNT(*) FROM complaints c JOIN Orders o ON c.order_id = o.oid JOIN Customers cust ON c.customer_id = cust.cid WHERE 1=1";
$params = [];
if ($statusFilter !== 'All') {
    $countSql .= " AND c.status = ?";
    $params[] = $statusFilter;
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = $countStmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Main query
$sql = "SELECT c.*, o.oid as order_number, cust.cname as customer_name
        FROM complaints c
        JOIN Orders o ON c.order_id = o.oid
        JOIN Customers cust ON c.customer_id = cust.cid
        WHERE 1=1";
if ($statusFilter !== 'All') {
    $sql .= " AND c.status = ?";
}
$sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge($params, [$limit, $offset]));
$complaints = $stmt->fetchAll();

// Handle inline status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->execute([$status, $admin_notes, $id]);
    $success = 'Complaint status updated successfully.';
    // Refresh list
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $complaints = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Complaints</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .status-select { padding:4px 6px; border-radius:4px; border:1px solid #ddd; font-size:0.9rem; }
        .status-select:focus { border-color:#e67e22; outline:none; }
        .btn-sm { padding:4px 10px; font-size:0.85rem; }
        .admin-notes-input { width:150px; padding:4px 6px; border:1px solid #ddd; border-radius:4px; font-size:0.85rem; }
        .admin-notes-input:focus { border-color:#e67e22; outline:none; }
        .complaint-row td { vertical-align:middle; }
        .auto-hide { transition:opacity 0.5s ease; }
        .auto-hide.hide { opacity:0; }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2>Manage Complaints</h2><p>Review and update customer complaints.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div id="successMessage" class="alert alert-success auto-hide"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="card">
        <div class="sort-controls" style="margin-bottom:20px;">
            <label>Filter by status:</label>
            <select onchange="window.location.href='?status='+this.value">
                <option value="All" <?= $statusFilter==='All'?'selected':'' ?>>All</option>
                <option value="Open" <?= $statusFilter==='Open'?'selected':'' ?>>Open</option>
                <option value="In Progress" <?= $statusFilter==='In Progress'?'selected':'' ?>>In Progress</option>
                <option value="Resolved" <?= $statusFilter==='Resolved'?'selected':'' ?>>Resolved</option>
                <option value="Closed" <?= $statusFilter==='Closed'?'selected':'' ?>>Closed</option>
            </select>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Order #</th><th>Customer</th><th>Product IDs</th>
                    <th>Issue</th><th>Image</th><th>Status</th><th>Admin Notes</th><th>Date</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($complaints as $c): ?>
                <tr class="complaint-row">
                    <td><?= $c['id'] ?></td>
                    <td><?= $c['order_number'] ?></td>
                    <td><?= htmlspecialchars($c['customer_name']) ?></td>
                    <td><?= htmlspecialchars($c['product_ids'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars(substr($c['issue'], 0, 50)) ?>...</td>
                    <td><?php if ($c['image_path']): ?><a href="../<?= $c['image_path'] ?>" target="_blank">View</a><?php else: ?>-<?php endif; ?></td>
                    <td>
                        <form method="post" style="display:flex; align-items:center; gap:5px;">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <select name="status" class="status-select">
                                <option value="Open" <?= $c['status']==='Open'?'selected':'' ?>>Open</option>
                                <option value="In Progress" <?= $c['status']==='In Progress'?'selected':'' ?>>In Progress</option>
                                <option value="Resolved" <?= $c['status']==='Resolved'?'selected':'' ?>>Resolved</option>
                                <option value="Closed" <?= $c['status']==='Closed'?'selected':'' ?>>Closed</option>
                            </select>
                    </td>
                    <td><input type="text" name="admin_notes" value="<?= htmlspecialchars($c['admin_notes'] ?? '') ?>" class="admin-notes-input" placeholder="Add note..."></td>
                    <td><?= $c['created_at'] ?></td>
                    <td><button type="submit" name="update_status" class="btn btn-primary btn-sm">Update</button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div style="margin-top:20px; text-align:center;">
            <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&status=<?= $statusFilter ?>" class="btn btn-secondary btn-sm">Previous</a><?php endif; ?>
            <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&status=<?= $statusFilter ?>" <?= $i==$page?'style="font-weight:bold; text-decoration:underline;"':'' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&status=<?= $statusFilter ?>" class="btn btn-secondary btn-sm">Next</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const msg = document.getElementById('successMessage');
        if (msg) {
            setTimeout(function() { msg.classList.add('hide'); setTimeout(function(){msg.style.display='none';},500); }, 3000);
        }
    });
</script>
</body>
</html>