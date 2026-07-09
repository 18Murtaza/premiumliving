<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$fid = (int)($_GET['fid'] ?? 0);
if ($fid <= 0) {
    header('Location: make-orders.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM Furnitures WHERE fid = ?");
$stmt->execute([$fid]);
$product = $stmt->fetch();
if (!$product) {
    header('Location: make-orders.php');
    exit;
}

$stock = getFurnitureStock($fid);

// Get materials
$stmt = $pdo->prepare("
    SELECT m.mname, fm.pmqty, m.munit 
    FROM FurnitureMaterials fm
    JOIN Materials m ON fm.mid = m.mid
    WHERE fm.fid = ?
");
$stmt->execute([$fid]);
$materials = $stmt->fetchAll();

$imgSrc = !empty($product['fimage']) ? '../' . $product['fimage'] : '../images/furniture/placeholder.jpg';

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $qty = (int)$_POST['qty'];
    if ($qty > 0 && $qty <= $stock) {
        addToCart($fid, $qty);
        $success = 'Added to cart!';
    } else {
        $error = 'Invalid quantity or not enough stock.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($product['fname']) ?> - Premium Living</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="card">
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <div style="display:flex; gap:30px; flex-wrap:wrap;">
            <div style="flex:1; min-width:300px;">
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($product['fname']) ?>" style="width:100%; max-height:400px; object-fit:cover; border-radius:8px;">
            </div>
            <div style="flex:2; min-width:300px;">
                <h2><?= htmlspecialchars($product['fname']) ?></h2>
                <p style="font-size:1.1rem; color:#555; margin:15px 0;"><?= htmlspecialchars($product['fdesc']) ?></p>
                <div class="furniture-price" style="font-size:2rem;">$<?= number_format($product['fprice'], 2) ?></div>
                <div class="furniture-stock <?= $stock > 0 ? 'stock-available' : 'stock-out' ?>" style="font-size:1rem; padding:6px 12px;">
                    <?= $stock > 0 ? "In Stock: $stock" : 'Sold Out' ?>
                </div>
                <?php if ($materials): ?>
                    <div style="margin:20px 0;">
                        <h4>Materials Used:</h4>
                        <ul style="padding-left:20px;">
                            <?php foreach ($materials as $m): ?>
                                <li><?= htmlspecialchars($m['mname']) ?> – <?= $m['pmqty'] ?> <?= htmlspecialchars($m['munit']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if ($stock > 0): ?>
                    <form method="post" style="display:flex; align-items:center; gap:15px; margin-top:20px;">
                        <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" style="width:80px; padding:8px;">
                        <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
                    </form>
                <?php endif; ?>
                <div style="margin-top:20px;">
                    <a href="make-orders.php" class="btn btn-secondary">← Back to Catalog</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>