<?php
require_once 'db.php';

function getFurnitureStock($fid) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT MIN(FLOOR(m.mqty / fm.pmqty)) AS max_qty
        FROM FurnitureMaterials fm
        JOIN Materials m ON fm.mid = m.mid
        WHERE fm.fid = ?
    ");
    $stmt->execute([$fid]);
    $row = $stmt->fetch();
    return $row ? (int)$row['max_qty'] : 0;
}

function getFurniturePrice($fid) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT fprice FROM Furnitures WHERE fid = ?");
    $stmt->execute([$fid]);
    $row = $stmt->fetch();
    return $row ? (float)$row['fprice'] : 0;
}

function updateMaterialStock($fid, $oqty, $operation) {
    global $pdo;
    $sign = ($operation === 'add') ? '+' : '-';
    $stmt = $pdo->prepare("
        UPDATE Materials m
        JOIN FurnitureMaterials fm ON m.mid = fm.mid
        SET m.mqty = m.mqty $sign (fm.pmqty * ?)
        WHERE fm.fid = ?
    ");
    $stmt->execute([$oqty, $fid]);
}

function getOrderStatusText($code) {
    $map = [
        0 => 'Rejected',
        1 => 'Open',
        2 => 'Processing',
        3 => 'Approved',
        4 => 'Pending Delivery',
        5 => 'Completed'
    ];
    return $map[$code] ?? 'Unknown';
}

function canDeleteOrder($deliveryDate) {
    $now = new DateTime();
    $delivery = new DateTime($deliveryDate);
    $diff = $now->diff($delivery)->days;
    return ($delivery > $now && $diff >= 2);
}

// ===================== CART FUNCTIONS =====================

function addToCart($fid, $qty = 1) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$fid])) {
        $_SESSION['cart'][$fid] += $qty;
    } else {
        $_SESSION['cart'][$fid] = $qty;
    }
}

function removeFromCart($fid) {
    if (isset($_SESSION['cart'][$fid])) {
        unset($_SESSION['cart'][$fid]);
    }
}

function updateCartQty($fid, $qty) {
    if ($qty <= 0) {
        removeFromCart($fid);
    } else {
        $_SESSION['cart'][$fid] = $qty;
    }
}

function getCartItems() {
    global $pdo;
    $items = [];
    if (empty($_SESSION['cart'])) return $items;
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT fid, fname, fdesc, fprice, fimage FROM Furnitures WHERE fid IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    foreach ($products as $p) {
        $p['qty'] = $_SESSION['cart'][$p['fid']];
        $p['subtotal'] = $p['qty'] * $p['fprice'];
        $items[] = $p;
    }
    return $items;
}

function getCartTotal() {
    $total = 0;
    foreach (getCartItems() as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

function getCartCount() {
    return array_sum($_SESSION['cart'] ?? []);
}

function clearCart() {
    unset($_SESSION['cart']);
}
// ===================== COMPLAINT FUNCTIONS =====================

function getComplaintStatusText($status) {
    $map = [
        'Open' => 'Open',
        'In Progress' => 'In Progress',
        'Resolved' => 'Resolved',
        'Closed' => 'Closed'
    ];
    return $map[$status] ?? 'Open';
}

function getCustomerOrders($cid) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT oid, odate FROM Orders WHERE cid = ? ORDER BY oid DESC");
    $stmt->execute([$cid]);
    return $stmt->fetchAll();
}

function getOrderProducts($oid) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT f.fid, f.fname 
        FROM OrderFurnitures of
        JOIN Furnitures f ON of.fid = f.fid
        WHERE of.oid = ?
    ");
    $stmt->execute([$oid]);
    return $stmt->fetchAll();
}
// ===================== CANCEL ORDER =====================
function cancelOrder($oid) {
    global $pdo;
    // Get order items
    $stmt = $pdo->prepare("SELECT fid, oqty FROM OrderFurnitures WHERE oid = ?");
    $stmt->execute([$oid]);
    $items = $stmt->fetchAll();
    if (empty($items)) return false;
    $pdo->beginTransaction();
    try {
        // Restore stock
        foreach ($items as $item) {
            updateMaterialStock($item['fid'], $item['oqty'], 'add');
        }
        // Update order status to 0 (Rejected / Cancelled)
        $stmt = $pdo->prepare("UPDATE Orders SET ostatus = 0 WHERE oid = ?");
        $stmt->execute([$oid]);
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}
?>