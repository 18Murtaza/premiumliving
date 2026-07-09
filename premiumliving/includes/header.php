<?php
require_once 'functions.php';
?>
<nav class="navbar">
    <a href="../index.php" class="navbar-brand">🏠 Premium <small>Living</small></a>
    <?php if ($_SESSION['role'] === 'customer'): ?>
    <ul class="navbar-menu">
        <li><a href="make-orders.php">🛒 Orders</a></li>
        <li><a href="view-orders.php">📋 History</a></li>
        <li><a href="update-profile.php">👤 Profile</a></li>
        <li><a href="delete-order.php">🗑️ Delete</a></li>
        <li><a href="cart.php">🛍️ Cart (<?= getCartCount() ?>)</a></li>
        <li><a href="submit-complaint.php">📝 Complaint</a></li>
        <li><a href="view-complaints.php">📋 My Complaints</a></li>
    </ul>
    <?php else: ?>
    <ul class="navbar-menu">
        <li><a href="../staff/dashboard.php">📊 Dashboard</a></li>
        <li><a href="../staff/insert-furniture.php">➕ Furniture</a></li>
        <li><a href="../staff/insert-material.php">📦 Material</a></li>
        <li><a href="../staff/update-orders.php">🔄 Orders</a></li>
        <li><a href="../staff/generate-report.php">📊 Reports</a></li>
        <li><a href="../staff/delete-furniture.php">🗑️ Delete Furniture</a></li>
        <li><a href="../staff/manage-complaints.php">📋 Complaints</a></li>
    </ul>
    <?php endif; ?>
    <div class="user-info">
        <span>👋 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a href="../logout.php" class="logout-btn">🚪 Logout</a>
    </div>
</nav>