<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = (int)($_POST['fid'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 0);
    if ($fid > 0 && $qty > 0) {
        addToCart($fid, $qty);
        echo json_encode(['success' => true, 'message' => 'Added to cart!', 'count' => getCartCount()]);
        exit;
    }
}
echo json_encode(['success' => false, 'message' => 'Invalid request.']);