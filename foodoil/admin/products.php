<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';
requireAdmin();

$page_title = 'Products';

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = 'Product deleted successfully!';
        header('Location: products.php');
        exit();
    } catch (Exception $e) {
        $_SESSION['error'] = 'Cannot delete product with existing transactions.';
        header('Location: products.php');
        exit();
    }
}

// Get all active products
$stmt = $pdo->query("SELECT p.*, c.category_name, b.brand_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     LEFT JOIN brands b ON p.brand_id = b.id 
                     WHERE p.status = 'active' 
                     ORDER BY p.created_at DESC");
$products = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
/* ── Page header ─────────────────────────────── */
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 26px;
}
.page-header h3 {
    font-size: 22px;
    font-weight: 800;
    color: #1a1a2e;
    margin: 0;
}
.btn-add-product {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff !important;
    border: none;
    border-radius: 12px;
    padding: 10px 22px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: transform 0.18s, opacity 0.18s;
    box-shadow: 0 4px 14px rgba(102,126,234,0.35);
}
.btn-add-product:hover { transform: translateY(-2px); opacity: 0.92; }

/* ── Product card ────────────────────────────── */
.product-card {
    background: #fff;
    border-radius: 22px;
    box-shadow: 0 3px 18px rgba(0,0,0,0.07);
    overflow: hidden;
    border: 1px solid #eeebf8;
    transition: transform 0.22s, box-shadow 0.22s;
    height: 100%;
    display: flex;
    flex-direction: column;
}
.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 14px 36px rgba(102,126,234,0.16);
}

/* image area */
.pc-img {
    background: linear-gradient(145deg, #f4f1ff, #e9e3fa);
    height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}
.pc-img img {
    height: 155px;
    width: auto;
    object-fit: contain;
    transition: transform 0.3s;
    filter: drop-shadow(0 6px 10px rgba(0,0,0,0.12));
}
.product-card:hover .pc-img img { transform: scale(1.07); }

/* stock badge */
.pc-stock-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 11px;
    border-radius: 30px;
    letter-spacing: 0.3px;
    color: #fff;
}
.pc-stock-badge.in  { background: #16a34a; }
.pc-stock-badge.low { background: #dc2626; }

/* info area */
.pc-body {
    padding: 18px 20px 12px;
    flex: 1;
}
.pc-name {
    font-size: 15px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 6px;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.pc-price {
    font-size: 22px;
    font-weight: 800;
    color: #667eea;
    margin: 0 0 5px;
    letter-spacing: -0.5px;
}
.pc-qty {
    font-size: 12px;
    color: #999;
}
.pc-qty strong { color: #555; font-weight: 600; }

/* action buttons */
.pc-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 10px 16px 16px;
}
/* icon-only pill buttons */
.pc-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    text-decoration: none;
    transition: transform 0.18s, box-shadow 0.18s;
    cursor: pointer;
}
.pc-btn:hover { transform: scale(1.15); box-shadow: 0 4px 12px rgba(0,0,0,0.18); }
.pc-btn-edit {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff !important;
}
.pc-btn-del {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #fff !important;
}

/* empty state */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #ccc;
}
.empty-state i { font-size: 56px; display: block; margin-bottom: 14px; }
.empty-state p { font-size: 15px; margin-bottom: 18px; }
</style>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <div class="col-md-10 col-lg-10 main-content">

            <!-- Header -->
            <div class="page-header">
                <h3>
                    <i class="fas fa-oil-can me-2" style="color:#667eea;"></i>Products
                </h3>
                <a href="add-product.php" class="btn-add-product">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>

            <!-- Flash messages -->
            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" style="border-radius:12px;margin-bottom:20px;">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="border-radius:12px;margin-bottom:20px;">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Cards: exactly 4 per row -->
            <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>No products found. Add your first product!</p>
                <a href="add-product.php" class="btn-add-product" style="display:inline-flex;">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>
            <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
                <?php foreach ($products as $p):
                    $isLow = $p['stock_quantity'] <= $p['reorder_level'];
                    $imgUrl = getProductImagePath($p['id']);
                ?>
                <div class="col">
                    <div class="product-card">

                        <!-- Image -->
                        <div class="pc-img">
                            <img src="<?php echo $imgUrl; ?>"
                                 alt="<?php echo htmlspecialchars($p['product_name']); ?>">
                            <span class="pc-stock-badge <?php echo $isLow ? 'low' : 'in'; ?>">
                                <?php echo $isLow ? '⚠ Low Stock' : '✓ In Stock'; ?>
                            </span>
                        </div>

                        <!-- Info -->
                        <div class="pc-body">
                            <p class="pc-name" title="<?php echo htmlspecialchars($p['product_name']); ?>">
                                <?php echo htmlspecialchars(trim(preg_replace('/\s+\d+\s*(l|litre|litres|ml|kg)\b/i', '', $p['product_name']))); ?>
                            </p>
                            <p class="pc-price"><?php echo formatCurrency($p['selling_price']); ?></p>
                            <p class="pc-qty">
                                Stock: <strong><?php echo number_format($p['stock_quantity'], 2); ?> <?php echo htmlspecialchars($p['unit']); ?></strong>
                            </p>
                        </div>

                        <!-- Actions: compact icon-only circle buttons -->
                        <div class="pc-actions">
                            <a href="edit-product.php?id=<?php echo $p['id']; ?>"
                               class="pc-btn pc-btn-edit"
                               title="Edit Product">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="javascript:void(0)"
                               onclick="confirmDelete('products.php?delete=<?php echo $p['id']; ?>')"
                               class="pc-btn pc-btn-del"
                               title="Delete Product">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>