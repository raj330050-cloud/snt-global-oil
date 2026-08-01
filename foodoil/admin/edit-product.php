<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';
requireAdmin();

$page_title = 'Edit Product';
$error  = '';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: stock.php'); exit(); }

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { header('Location: stock.php'); exit(); }

// Sold qty from invoice items
$s2 = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) AS sold FROM invoice_items WHERE product_id = ?");
$s2->execute([$id]);
$sold_qty = (float)$s2->fetch()['sold'];

$stock_qty     = (float)$product['stock_quantity'];
$remaining_qty = $stock_qty; // current stock IS remaining

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name   = sanitize($_POST['product_name']);
    $selling_price  = floatval($_POST['selling_price']);
    $new_stock      = floatval($_POST['stock_quantity']);
    $purchase_price = $selling_price * 0.8;

    if (empty($product_name) || $selling_price <= 0) {
        $error = 'Product name and price are required.';
    } else {
        try {
            $img_error = '';
            if (!empty($_FILES['product_image']['name'])) {
                $upload_dir = '../assets/images/products/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                    $img_error = 'Only JPG, PNG, WEBP or GIF images are allowed.';
                } elseif ($_FILES['product_image']['size'] > 5 * 1024 * 1024) {
                    $img_error = 'Image must be under 5 MB.';
                }
            }

            if ($img_error) {
                $error = $img_error;
            } else {
                $pdo->prepare("UPDATE products SET product_name=?, selling_price=?, purchase_price=?, stock_quantity=? WHERE id=?")
                    ->execute([$product_name, $selling_price, $purchase_price, $new_stock, $id]);

                if (!empty($_FILES['product_image']['name'])) {
                    $target_dir = '../assets/images/products/';
                    if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

                    // Delete old images for this product ID to prevent stale files
                    $old_files = glob($target_dir . $id . '.*');
                    if ($old_files) {
                        foreach ($old_files as $old_file) {
                            if (is_file($old_file)) @unlink($old_file);
                        }
                    }

                    $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                    move_uploaded_file($_FILES['product_image']['tmp_name'], $target_dir . $id . '.' . $ext);
                }

                logActivity($_SESSION['user_id'], 'edit_product', "Edited product: $product_name");
                $_SESSION['message'] = 'Product updated successfully!';
                header('Location: stock.php'); exit();
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Find current image
$current_img = getProductImagePath($id);

include '../includes/header.php';
?>

<style>
/* ── Edit Product Page ─────────────────────── */

/* Dark blue-grey top header bar — matches sidebar */
.ep-topbar {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 28px;
    margin: -20px -20px 28px -20px;
    border-radius: 0;
}
.ep-topbar-title {
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}
.ep-topbar-title i { font-size: 16px; }
.ep-back-btn {
    background: #fff;
    color: #2c3e50;
    border: none;
    border-radius: 8px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 0.18s;
}
.ep-back-btn:hover { opacity: 0.85; color: #2c3e50; }

/* White form card */
.ep-card {
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 4px 28px rgba(0,0,0,0.09);
    padding: 36px 40px 32px;
    max-width: 600px;
    width: 100%;
    margin: 0 auto 40px auto;
}

/* Labels */
.ep-label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #555;
    text-transform: uppercase;
    margin-bottom: 6px;
}

/* Inputs */
.ep-input {
    width: 100%;
    padding: 13px 16px;
    border: 1.5px solid #d1d5db;
    border-radius: 10px;
    font-size: 15px;
    color: #1a1a2e;
    background: #fff;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    margin-bottom: 20px;
    box-sizing: border-box;
}
.ep-input:focus {
    border-color: #1e4d1e;
    box-shadow: 0 0 0 3px rgba(30,77,30,0.10);
}
.ep-input[readonly] {
    background: #f5f5f5;
    color: #666;
    cursor: default;
}
.ep-input[type="file"] {
    padding: 10px 16px;
    cursor: pointer;
}

/* Current image preview */
.ep-img-preview {
    width: 180px;
    height: 150px;
    object-fit: cover;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 1.5px solid #e5e7eb;
    display: block;
}

/* Update button */
.ep-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    background: #1e4d1e;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 15px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s, transform 0.18s;
    margin-top: 8px;
}
.ep-btn:hover {
    background: #163b16;
    transform: translateY(-2px);
}
</style>

<?php include '../includes/sidebar.php'; ?>

    <!-- Dark green top bar -->
    <div class="ep-topbar">
        <div class="ep-topbar-title">
            <i class="fas fa-edit"></i>
            Edit Product: <?php echo htmlspecialchars($product['product_name']); ?>
        </div>
        <a href="stock.php" class="ep-back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger" style="border-radius:10px;max-width:600px;margin:0 auto 16px;">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="ep-card">
        <form method="POST" action="" enctype="multipart/form-data">

            <!-- Product Name -->
            <label class="ep-label" for="product_name">Product Name</label>
            <input  class="ep-input"
                    type="text"
                    id="product_name"
                    name="product_name"
                    value="<?php echo htmlspecialchars($product['product_name']); ?>"
                    required>

            <!-- Price Per Litre -->
            <label class="ep-label" for="selling_price">Price Per Litre (₹)</label>
            <input  class="ep-input"
                    type="number"
                    id="selling_price"
                    name="selling_price"
                    step="0.01"
                    min="0"
                    value="<?php echo number_format($product['selling_price'], 2, '.', ''); ?>"
                    required>

            <!-- Total Stock -->
            <label class="ep-label" for="stock_quantity">Total Stock (Litre)</label>
            <input  class="ep-input"
                    type="number"
                    id="stock_quantity"
                    name="stock_quantity"
                    step="0.01"
                    min="0"
                    value="<?php echo number_format($stock_qty + $sold_qty, 2, '.', ''); ?>">

            <!-- Sold Stock (read-only) -->
            <label class="ep-label">Sold Stock (Litre)</label>
            <input  class="ep-input"
                    type="text"
                    value="<?php echo number_format($sold_qty, 2, '.', ''); ?>"
                    readonly>

            <!-- Remaining Stock (read-only) -->
            <label class="ep-label">Remaining Stock (Litre)</label>
            <input  class="ep-input"
                    type="text"
                    value="<?php echo number_format($remaining_qty, 2, '.', ''); ?>"
                    readonly>

            <!-- Product Image -->
            <label class="ep-label" for="product_image">Update Product Image (Leave blank to keep current)</label>
            <input  class="ep-input"
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept="image/*">

            <!-- Current image preview -->
            <?php if ($current_img): ?>
            <img src="<?php echo $current_img; ?>"
                 alt="Current product image"
                 class="ep-img-preview">
            <?php endif; ?>

            <!-- Update Button -->
            <button type="submit" class="ep-btn">
                <i class="fas fa-save"></i> Update Product
            </button>

        </form>
    </div>

<?php include '../includes/footer.php'; ?>
