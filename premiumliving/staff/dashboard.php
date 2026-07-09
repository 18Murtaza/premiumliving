<?php
require_once '../includes/auth_check.php';
require_role('staff');
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Stats
$totalOrders = $pdo->query("SELECT COUNT(*) FROM Orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM Orders WHERE ostatus = 1")->fetchColumn();
$totalComplaints = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$pendingComplaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Open'")->fetchColumn();
$lowStockMaterials = $pdo->query("SELECT COUNT(*) FROM Materials WHERE mqty < 20")->fetchColumn();
$totalFurniture = $pdo->query("SELECT COUNT(*) FROM Furnitures")->fetchColumn();
?>
<!DOCTYPE html>
<html>
<head><title>Staff Dashboard</title><link rel="stylesheet" href="../css/style.css"></head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2>Staff Dashboard</h2></div>
    <div class="stats-grid">
        <div class="stat-card"><h3>Total Orders</h3><div class="stat-value"><?= $totalOrders ?></div></div>
        <div class="stat-card"><h3>Pending Orders</h3><div class="stat-value"><?= $pendingOrders ?></div></div>
        <div class="stat-card"><h3>Total Furniture</h3><div class="stat-value"><?= $totalFurniture ?></div></div>
        <div class="stat-card"><h3>Total Complaints</h3><div class="stat-value"><?= $totalComplaints ?></div></div>
        <div class="stat-card"><h3>Open Complaints</h3><div class="stat-value"><?= $pendingComplaints ?></div></div>
        <div class="stat-card"><h3>Low Stock Materials</h3><div class="stat-value"><?= $lowStockMaterials ?></div></div>
    </div>
</div>
</body>
</html>