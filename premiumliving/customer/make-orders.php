<?php
require_once '../includes/auth_check.php';
require_role('customer');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$sort = $_GET['sort'] ?? 'fname';
$order = $_GET['order'] ?? 'asc';
$allowed = ['fname', 'fprice'];
if (!in_array($sort, $allowed)) $sort = 'fname';
$order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

$stmt = $pdo->query("SELECT fid, fname, fdesc, fprice, fimage FROM Furnitures ORDER BY $sort $order");
$furnitures = $stmt->fetchAll();

// Handle non-AJAX fallback (if JS disabled)
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $fid = (int)$_POST['fid'];
    $qty = (int)$_POST['qty'];
    if ($qty > 0) {
        addToCart($fid, $qty);
        // Set a flag to show toast via JavaScript on load
        $success = 'Added to cart!';
    } else {
        $error = 'Invalid quantity.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Make Orders - Premium Living</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .toast-container {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: auto;
            min-width: 250px;
            max-width: 500px;
            padding: 12px 20px;
            border-radius: 8px;
            background: #28a745;
            color: white;
            font-size: 1rem;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            text-align: center;
            transition: opacity 0.5s ease;
            opacity: 1;
        }
        .toast-container.error {
            background: #dc3545;
        }
        .toast-container.hide {
            opacity: 0;
        }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2>Make an Order</h2>
        <p>Browse our furniture collection and add items to your cart</p>
    </div>

    <div id="toast" class="toast-container hide" style="display:none;"></div>

    <div class="card">
        <div class="card-title">Our Furniture Collection</div>
        
        <div class="sort-controls">
            <label>Sort by: </label>
            <select onchange="window.location.href='?sort='+this.value+'&order=<?= ($order==='ASC'?'desc':'asc') ?>'">
                <option value="fname" <?= $sort==='fname'?'selected':'' ?>>Name</option>
                <option value="fprice" <?= $sort==='fprice'?'selected':'' ?>>Price</option>
            </select>
            <a href="?sort=<?= $sort ?>&order=<?= ($order==='ASC'?'desc':'asc') ?>">Toggle Order</a>
        </div>

        <div class="furniture-grid">
            <?php foreach ($furnitures as $f): ?>
                <?php $stock = getFurnitureStock($f['fid']); ?>
                <?php $imgSrc = !empty($f['fimage']) ? '../' . $f['fimage'] : '../images/furniture/placeholder.jpg'; ?>
                <div class="furniture-card">
                    <div class="furniture-image" onclick="openProductModal(<?= $f['fid'] ?>)">
                        <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($f['fname']) ?>" style="cursor:pointer;">
                    </div>
                    <div class="furniture-info">
                        <h3 onclick="openProductModal(<?= $f['fid'] ?>)" style="cursor:pointer;"><?= htmlspecialchars($f['fname']) ?></h3>
                        <p class="furniture-desc"><?= htmlspecialchars($f['fdesc']) ?></p>
                        <div class="furniture-price">$<?= number_format($f['fprice'], 2) ?></div>
                        <span class="furniture-stock <?= $stock > 0 ? 'stock-available' : 'stock-out' ?>">
                            <?= $stock > 0 ? "In Stock: $stock" : 'Sold Out' ?>
                        </span>
                        <?php if ($stock > 0): ?>
                        <form method="post" class="add-to-cart-form" style="display:flex; gap:10px; align-items:center; margin-top:10px;">
                            <input type="hidden" name="fid" value="<?= $f['fid'] ?>">
                            <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" style="width:60px; padding:5px;">
                            <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="productModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center; overflow-y:auto; padding:20px;">
    <div style="background:white; border-radius:12px; max-width:900px; width:100%; margin:auto; padding:30px; position:relative;">
        <button onclick="closeModal()" style="position:absolute; top:15px; right:20px; background:none; border:none; font-size:2rem; cursor:pointer;">&times;</button>
        <div id="modalContent" style="overflow:visible;"></div>
    </div>
</div>

<script>
// Toast function
function showToast(message, isError = false) {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.className = 'toast-container' + (isError ? ' error' : '');
    toast.style.display = 'block';
    toast.style.opacity = '1';
    setTimeout(function() {
        toast.classList.add('hide');
        setTimeout(function() { toast.style.display = 'none'; toast.classList.remove('hide'); }, 500);
    }, 2500);
}

// Update cart count in header (by finding the cart link)
function updateCartCount(count) {
    const cartLink = document.querySelector('a[href="cart.php"]');
    if (cartLink) {
        cartLink.innerHTML = '🛍️ Cart (' + count + ')';
    }
}

// AJAX add to cart
document.addEventListener('DOMContentLoaded', function() {
    // Show any PHP success/error messages (for non-JS fallback)
    <?php if ($success): ?>
        showToast('<?= addslashes($success) ?>', false);
    <?php elseif ($error): ?>
        showToast('<?= addslashes($error) ?>', true);
    <?php endif; ?>

    // Intercept form submissions
    const forms = document.querySelectorAll('.add-to-cart-form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const qty = parseInt(formData.get('qty'));
            if (qty <= 0) {
                showToast('Invalid quantity.', true);
                return;
            }
            // Disable button to prevent double click
            const btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = 'Adding...';
            fetch('add-to-cart-ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.textContent = 'Add to Cart';
                if (data.success) {
                    showToast(data.message, false);
                    updateCartCount(data.count);
                } else {
                    showToast(data.message || 'Error adding to cart.', true);
                }
            })
            .catch(error => {
                btn.disabled = false;
                btn.textContent = 'Add to Cart';
                showToast('Network error.', true);
                console.error(error);
            });
        });
    });
});

// ===== Modal functions (unchanged) =====
function openProductModal(fid) {
    const modal = document.getElementById('productModal');
    const content = document.getElementById('modalContent');
    modal.style.display = 'flex';
    content.innerHTML = '<p style="text-align:center; padding:40px;">Loading...</p>';
    fetch('get-product-details.php?fid=' + fid)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                content.innerHTML = '<p style="color:red;">Error: ' + data.error + '</p>';
                return;
            }
            let materialsHtml = '';
            if (data.materials && data.materials.length > 0) {
                materialsHtml = '<div style="margin:15px 0;"><h4>Materials Used:</h4><ul style="padding-left:20px;">';
                data.materials.forEach(function(m) {
                    materialsHtml += '<li>' + m.mname + ' – ' + m.pmqty + ' ' + m.munit + '</li>';
                });
                materialsHtml += '</ul></div>';
            }
            const stockStatus = data.stock > 0 ? '<span class="stock-available">In Stock: ' + data.stock + '</span>' : '<span class="stock-out">Sold Out</span>';
            const addForm = data.stock > 0 ? `
                <form method="post" class="add-to-cart-form" style="display:flex; align-items:center; gap:15px; margin-top:20px;">
                    <input type="hidden" name="fid" value="${data.fid}">
                    <input type="number" name="qty" value="1" min="1" max="${data.stock}" style="width:80px; padding:8px;">
                    <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
                </form>
            ` : '<p style="color:red;">This product is currently out of stock.</p>';
            content.innerHTML = `
                <div style="display:flex; gap:30px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:280px;">
                        <div class="modal-img-container"><img src="${data.fimage}" alt="${data.fname}" class="modal-img" style="width:100%; max-height:400px; object-fit:cover;"></div>
                    </div>
                    <div style="flex:2; min-width:280px;">
                        <h2>${data.fname}</h2>
                        <p style="font-size:1.1rem; color:#555; margin:15px 0;">${data.fdesc}</p>
                        <div style="font-size:2rem; color:#e67e22; font-weight:bold;">$${parseFloat(data.fprice).toFixed(2)}</div>
                        <div style="margin:15px 0;">${stockStatus}</div>
                        ${materialsHtml}
                        ${addForm}
                        <div style="margin-top:20px;"><button onclick="closeModal()" class="btn btn-secondary">Close</button></div>
                    </div>
                </div>
            `;
            // Re-bind AJAX for the modal form
            const modalForm = content.querySelector('.add-to-cart-form');
            if (modalForm) {
                modalForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(modalForm);
                    const qty = parseInt(formData.get('qty'));
                    if (qty <= 0) {
                        showToast('Invalid quantity.', true);
                        return;
                    }
                    const btn = modalForm.querySelector('button[type="submit"]');
                    btn.disabled = true;
                    btn.textContent = 'Adding...';
                    fetch('add-to-cart-ajax.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        btn.disabled = false;
                        btn.textContent = 'Add to Cart';
                        if (data.success) {
                            showToast(data.message, false);
                            updateCartCount(data.count);
                            closeModal();
                        } else {
                            showToast(data.message || 'Error adding to cart.', true);
                        }
                    })
                    .catch(error => {
                        btn.disabled = false;
                        btn.textContent = 'Add to Cart';
                        showToast('Network error.', true);
                    });
                });
            }
        })
        .catch(error => {
            content.innerHTML = '<p style="color:red;">Error loading product details.</p>';
        });
}

function closeModal() {
    document.getElementById('productModal').style.display = 'none';
}
document.getElementById('productModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>