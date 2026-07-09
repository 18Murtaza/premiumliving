<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';

$oid = (int)($_GET['oid'] ?? 0);
if ($oid <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT f.fid, f.fname 
    FROM OrderFurnitures of
    JOIN Furnitures f ON of.fid = f.fid
    WHERE of.oid = ?
");
$stmt->execute([$oid]);
$products = $stmt->fetchAll();
echo json_encode($products);
exit;
?>