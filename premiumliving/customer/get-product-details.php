<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$fid = (int)($_GET['fid'] ?? 0);
if ($fid <= 0) {
    echo json_encode(['error' => 'Invalid product ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM Furnitures WHERE fid = ?");
    $stmt->execute([$fid]);
    $product = $stmt->fetch();
    if (!$product) {
        echo json_encode(['error' => 'Product not found']);
        exit;
    }

    $stock = getFurnitureStock($fid);
    $imgSrc = !empty($product['fimage']) ? '../' . $product['fimage'] : '../images/furniture/placeholder.jpg';

    $stmt = $pdo->prepare("
        SELECT m.mname, fm.pmqty, m.munit 
        FROM FurnitureMaterials fm
        JOIN Materials m ON fm.mid = m.mid
        WHERE fm.fid = ?
    ");
    $stmt->execute([$fid]);
    $materials = $stmt->fetchAll();

    echo json_encode([
        'fid' => $product['fid'],
        'fname' => $product['fname'],
        'fdesc' => $product['fdesc'],
        'fprice' => $product['fprice'],
        'fimage' => $imgSrc,
        'stock' => $stock,
        'materials' => $materials
    ]);
    exit;
} catch (Exception $e) {
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    exit;
}
?>