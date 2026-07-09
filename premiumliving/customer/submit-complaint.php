<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$cid = $_SESSION['user_id'];
$error = $success = '';
$orders = getCustomerOrders($cid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)$_POST['order_id'];
    $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : [];
    $issue = trim($_POST['issue']);
    $image_path = '';

    if (empty($issue)) {
        $error = 'Please describe the issue.';
    } elseif (empty($product_ids)) {
        $error = 'Please select at least one product.';
    } else {
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../images/complaints/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'complaint_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                $image_path = 'images/complaints/' . $filename;
            }
        }

        $product_ids_str = implode(',', $product_ids);
        $stmt = $pdo->prepare("INSERT INTO complaints (order_id, customer_id, product_ids, issue, image_path, status) VALUES (?, ?, ?, ?, ?, 'Open')");
        $stmt->execute([$order_id, $cid, $product_ids_str, $issue, $image_path]);
        $success = 'Your complaint has been submitted. We will review it shortly.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Submit Complaint</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .auto-hide {
            transition: opacity 0.5s ease;
        }
        .auto-hide.hide {
            opacity: 0;
        }
        .product-checkbox-list label {
            display: block;
            padding: 6px 10px;
            margin: 4px 0;
            background: #f8f9fa;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .product-checkbox-list label:hover {
            background: #e9ecef;
        }
        .product-checkbox-list input[type="checkbox"] {
            margin-right: 10px;
            transform: scale(1.2);
        }
        .product-checkbox-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 10px;
        }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2>Submit a Complaint / Request</h2>
        <p>If you have any issue with your order, let us know.</p>
    </div>

    <?php if ($error): ?>
        <div id="errorMessage" class="alert alert-danger auto-hide"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div id="successMessage" class="alert alert-success auto-hide"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="order_id">Order *</label>
                <select name="order_id" id="order_id" required onchange="loadProducts(this.value)">
                    <option value="">-- Select Order --</option>
                    <?php foreach ($orders as $o): ?>
                        <option value="<?= $o['oid'] ?>">#<?= $o['oid'] ?> – <?= $o['odate'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Product(s) *</label>
                <div id="productCheckboxes" class="product-checkbox-list">
                    <p style="color:#999;">Please select an order first.</p>
                </div>
            </div>

            <div class="form-group">
                <label for="issue">Issue Description *</label>
                <textarea name="issue" id="issue" rows="4" required placeholder="Describe the problem or request in detail."></textarea>
            </div>

            <div class="form-group">
                <label for="image">Attach Image (optional)</label>
                <input type="file" name="image" accept="image/*">
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary">Submit Complaint</button>
                <a href="make-orders.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function loadProducts(orderId) {
    const container = document.getElementById('productCheckboxes');
    if (!orderId) {
        container.innerHTML = '<p style="color:#999;">Please select an order first.</p>';
        return;
    }
    fetch('../ajax/get-order-products.php?oid=' + orderId)
        .then(response => response.json())
        .then(data => {
            if (data.length === 0) {
                container.innerHTML = '<p style="color:#999;">No products found for this order.</p>';
                return;
            }
            let html = '';
            data.forEach(p => {
                html += `<label>
                            <input type="checkbox" name="product_ids[]" value="${p.fid}">
                            ${p.fname}
                        </label>`;
            });
            container.innerHTML = html;
        })
        .catch(error => {
            console.error(error);
            container.innerHTML = '<p style="color:red;">Error loading products.</p>';
        });
}

// Auto-hide messages after 3 seconds
document.addEventListener('DOMContentLoaded', function() {
    ['successMessage', 'errorMessage'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            setTimeout(function() {
                el.classList.add('hide');
                setTimeout(function() {
                    el.style.display = 'none';
                }, 500);
            }, 3000);
        }
    });
});
</script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>