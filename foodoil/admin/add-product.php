<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';
requireAdmin();

$page_title = 'Add Product';
$error = '';
$success = '';

// Generate product code
$stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(product_code, 4) AS UNSIGNED)) as max_code FROM products");
$result = $stmt->fetch();
$next_code = ($result['max_code'] ?? 0) + 1;
$product_code = 'OIL' . str_pad($next_code, 3, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name   = sanitize($_POST['product_name']);
    $selling_price  = floatval($_POST['selling_price']);
    $stock_quantity = floatval($_POST['stock_quantity'] ?? 0);

    // Default values for required DB fields
    $purchase_price = $selling_price * 0.8; // estimated purchase price
    $unit           = 'Litre';

    if (empty($product_name) || $selling_price <= 0) {
        $error = 'Product name and price are required.';
    } else {
        try {
            // Handle image upload
            $image_name = '';
            if (!empty($_FILES['product_image']['name'])) {
                $upload_dir = '../assets/images/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (!in_array($ext, $allowed)) {
                    $error = 'Only JPG, PNG, WEBP or GIF images are allowed.';
                } elseif ($_FILES['product_image']['size'] > 5 * 1024 * 1024) {
                    $error = 'Image must be under 5 MB.';
                }
            }

            if (!$error) {
                $stmt = $pdo->prepare("INSERT INTO products
                    (product_code, product_name, unit, purchase_price, selling_price, stock_quantity, reorder_level, gst_percentage, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, 5, 5, ?)");
                $stmt->execute([
                    $product_code, $product_name, $unit,
                    $purchase_price, $selling_price, $stock_quantity,
                    $_SESSION['user_id']
                ]);
                $new_id = $pdo->lastInsertId();

                // Save image with product id as filename
                if (!empty($_FILES['product_image']['name']) && !$error) {
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                    // Delete old images for this product ID if any exist
                    $old_files = glob($upload_dir . $new_id . '.*');
                    if ($old_files) {
                        foreach ($old_files as $old_file) {
                            if (is_file($old_file)) @unlink($old_file);
                        }
                    }

                    $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                    move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_dir . $new_id . '.' . $ext);
                }

                logActivity($_SESSION['user_id'], 'add_product', "Added product: $product_name");
                $success = 'Product added successfully!';
                // Increment code for next product
                $next_code++;
                $product_code = 'OIL' . str_pad($next_code, 3, '0', STR_PAD_LEFT);
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<style>
/* ── Add Product Page ───────────────────────── */
.ap-wrapper {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 30px 0;
}

.ap-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 4px 32px rgba(0,0,0,0.10);
    padding: 38px 40px 32px;
    width: 100%;
    max-width: 600px;
}

.ap-card h2 {
    font-size: 22px;
    font-weight: 800;
    color: #1a1a2e;
    margin: 0 0 28px;
}

/* Labels */
.ap-label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #555;
    text-transform: uppercase;
    margin-bottom: 6px;
}

/* Inputs */
.ap-input {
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
.ap-input:focus {
    border-color: #2d6a2d;
    box-shadow: 0 0 0 3px rgba(45,106,45,0.10);
}
.ap-input[type="file"] {
    padding: 10px 16px;
    cursor: pointer;
}

/* Save button */
.ap-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #2d6a2d;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 13px 30px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s, transform 0.18s;
    margin-top: 6px;
}
.ap-btn:hover {
    background: #1f4d1f;
    transform: translateY(-2px);
}
</style>

<?php include '../includes/sidebar.php'; ?>

            <!-- Page content inside sidebar's main-content div -->
            <div class="ap-wrapper">
                <div class="ap-card">

                    <h2>Add New Product</h2>

                    <?php if ($error): ?>
                    <div class="alert alert-danger" style="border-radius:10px;margin-bottom:20px;">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                    <div class="alert alert-success" style="border-radius:10px;margin-bottom:20px;">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data">

                        <!-- Product Name -->
                        <label class="ap-label" for="product_name">Product Name</label>
                        <input  class="ap-input"
                                type="text"
                                id="product_name"
                                name="product_name"
                                placeholder=""
                                required>

                        <!-- Price Per KG -->
                        <label class="ap-label" for="selling_price">Price Per Litre (₹)</label>
                        <input  class="ap-input"
                                type="number"
                                id="selling_price"
                                name="selling_price"
                                step="0.01"
                                min="0"
                                placeholder=""
                                required>

                        <!-- Initial Stock -->
                        <label class="ap-label" for="stock_quantity">Initial Stock (Litre)</label>
                        <input  class="ap-input"
                                type="number"
                                id="stock_quantity"
                                name="stock_quantity"
                                step="0.01"
                                min="0"
                                value="0"
                                placeholder="">

                        <!-- Product Image -->
                        <label class="ap-label" for="product_image">Product Image</label>
                        <input  class="ap-input"
                                type="file"
                                id="product_image"
                                name="product_image"
                                accept="image/*">

                        <!-- Save Button -->
                        <button type="submit" class="ap-btn">
                            <i class="fas fa-save"></i> Save Product
                        </button>

                    </form>

                </div>
            </div>

<?php include '../includes/footer.php'; ?>