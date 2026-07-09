<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$error = $success = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_qty'])) {
        $fid = (int)$_POST['fid'];
        $qty = (int)$_POST['qty'];
        if ($qty <= 0) {
            removeFromCart($fid);
        } else {
            updateCartQty($fid, $qty);
        }
        header('Location: cart.php');
        exit;
    }
    if (isset($_POST['remove_item'])) {
        $fid = (int)$_POST['fid'];
        removeFromCart($fid);
        header('Location: cart.php');
        exit;
    }
    if (isset($_POST['checkout'])) {
        $address = trim($_POST['address']);
        $deliveryDate = $_POST['deliveryDate'];
        $minDate = date('Y-m-d', strtotime('+3 days'));
        if (empty($address) || $deliveryDate < $minDate) {
            $error = 'Please enter a valid address and delivery date (at least 3 days from today).';
        } else {
            $items = getCartItems();
            if (empty($items)) {
                $error = 'Your cart is empty.';
            } else {
                // Check stock for all items
                $stockErrors = [];
                foreach ($items as $item) {
                    $stock = getFurnitureStock($item['fid']);
                    if ($stock < $item['qty']) {
                        $stockErrors[] = $item['fname'] . ' (only ' . $stock . ' available)';
                    }
                }
                if (!empty($stockErrors)) {
                    $error = 'Insufficient stock for: ' . implode(', ', $stockErrors);
                } else {
                    $pdo->beginTransaction();
                    try {
                        $total = getCartTotal();
                        $cid = $_SESSION['user_id'];
                        $stmt = $pdo->prepare("INSERT INTO Orders (odate, ototalamount, cid, odeliverydate, odeliveraddress, ostatus) VALUES (NOW(), ?, ?, ?, ?, 1)");
                        $stmt->execute([$total, $cid, $deliveryDate, $address]);
                        $oid = $pdo->lastInsertId();
                        foreach ($items as $item) {
                            $stmt = $pdo->prepare("INSERT INTO OrderFurnitures (oid, fid, oqty) VALUES (?, ?, ?)");
                            $stmt->execute([$oid, $item['fid'], $item['qty']]);
                            updateMaterialStock($item['fid'], $item['qty'], 'subtract');
                        }
                        $pdo->commit();
                        clearCart();
                        $success = 'Order placed successfully! Order ID: ' . $oid;
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'Checkout failed: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$cartItems = getCartItems();
$total = getCartTotal();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Shopping Cart - Premium Living</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2>Shopping Cart</h2>
        <p>Review your items and proceed to checkout</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" style="margin-bottom:30px; font-size:1.1rem; padding:20px;">
            ✅ <?= htmlspecialchars($success) ?>
        </div>
        <div style="text-align:center; padding:30px; background:#f8f9fa; border-radius:8px; margin-top:10px;">
            <p style="font-size:1.2rem; margin-bottom:20px; color:#2c3e50;">Thank you for your order! 🎉</p>
            <a href="make-orders.php" class="btn btn-primary" style="padding:12px 40px;">Continue Shopping</a>
        </div>
    <?php else: ?>
        <?php if (empty($cartItems)): ?>
            <div class="card" style="text-align:center; padding:60px 40px;">
                <h3 style="font-size:1.5rem; margin-bottom:15px;">🛒 Your cart is empty.</h3>
                <p style="margin-bottom:25px; color:#7f8c8d;">Browse our collection and add items you love.</p>
                <a href="make-orders.php" class="btn btn-primary" style="padding:12px 40px;">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <?php 
                            $imgSrc = !empty($item['fimage']) ? '../' . $item['fimage'] : '../images/furniture/placeholder.jpg';
                        ?>
                        <tr>
                            <td>
                                <a href="product-detail.php?fid=<?= $item['fid'] ?>">
                                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($item['fname']) ?>" style="width:50px; height:50px; object-fit:cover; border-radius:4px;">
                                </a>
                            </td>
                            <td>
                                <a href="product-detail.php?fid=<?= $item['fid'] ?>">
                                    <?= htmlspecialchars($item['fname']) ?>
                                </a>
                            </td>
                            <td>$<?= number_format($item['fprice'], 2) ?></td>
                            <td>
                                <form method="post" style="display:flex; align-items:center; gap:5px;">
                                    <input type="hidden" name="fid" value="<?= $item['fid'] ?>">
                                    <input type="number" name="qty" value="<?= $item['qty'] ?>" min="1" style="width:60px;">
                                    <button type="submit" name="update_qty" class="btn btn-secondary" style="padding:4px 8px;">Update</button>
                                </form>
                            </td>
                            <td>$<?= number_format($item['subtotal'], 2) ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="fid" value="<?= $item['fid'] ?>">
                                    <button type="submit" name="remove_item" class="btn btn-danger" style="padding:4px 10px;">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align:right;"><strong>Total:</strong></td>
                            <td><strong>$<?= number_format($total, 2) ?></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="card">
                <div class="card-title">Checkout</div>
                <form method="post">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="deliveryDate">Delivery Date *</label>
                            <input type="date" name="deliveryDate" id="deliveryDate" min="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="address">Delivery Address *</label>
                            <input type="text" name="address" id="address" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <button type="submit" name="checkout" class="btn btn-success">Place Order</button>
                        <a href="make-orders.php" class="btn btn-secondary">Continue Shopping</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>2
    <?php include '../includes/footer.php'; ?>
</body>
</html>