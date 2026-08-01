<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';
requireAdmin();
$page_title = 'Stock Management';

// Fetch all active products with sold qty from invoice_items
$stmt = $pdo->query("
    SELECT p.*,
           COALESCE(SUM(ii.quantity), 0) AS sold_qty
    FROM products p
    LEFT JOIN invoice_items ii ON ii.product_id = p.id
    WHERE p.status = 'active'
    GROUP BY p.id
    ORDER BY p.product_name
");
$products = $stmt->fetchAll();

// Handle delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        $pdo->prepare("UPDATE products SET status='inactive' WHERE id=?")->execute([$del_id]);
        $_SESSION['message'] = 'Product removed from stock view.';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Cannot delete product with existing transactions.';
    }
    header('Location: stock.php'); exit();
}

include '../includes/header.php';
?>

<style>
/* ── Page ───────────────────────────────────── */
.stock-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
}
.stock-page-header h3 {
    font-size: 22px;
    font-weight: 800;
    color: var(--text-primary, #1a1a2e);
    margin: 0;
}

/* ── Stock Card ─────────────────────────────── */
.stock-card {
    background: var(--card-bg, #fff);
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    border: 1px solid var(--border-color, #eee);
    transition: transform 0.22s, box-shadow 0.22s;
    height: 100%;
    display: flex;
    flex-direction: column;
}
.stock-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 14px 38px rgba(102,126,234,0.18);
}

/* Image */
.sc-img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    display: block;
    padding: 0;
}
.sc-img-placeholder {
    width: 100%;
    height: 180px;
    background: var(--input-bg, linear-gradient(145deg, #f4f1ff, #e9e3fa));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    color: #c5b8f0;
}

/* Body */
.sc-body {
    padding: 10px 14px 6px;
    flex: 1;
}
.sc-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--text-primary, #1a1a2e);
    margin: 0 0 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.sc-price {
    font-size: 15px;
    font-weight: 800;
    color: #16a34a;
    margin: 0 0 8px;
}

/* Stock info rows */
.sc-info {
    list-style: none;
    padding: 0;
    margin: 0 0 8px;
}
.sc-info li {
    font-size: 12px;
    color: var(--text-primary, #444);
    font-weight: 600;
    line-height: 1.6;
    white-space: nowrap;
}
.sc-info li span {
    color: #888;
    font-weight: 400;
}

/* Progress bar */
.sc-progress-wrap {
    height: 8px;
    background: #e5e7eb;
    border-radius: 99px;
    overflow: hidden;
    margin-bottom: 4px;
}
.sc-progress-bar {
    height: 100%;
    border-radius: 99px;
    background: linear-gradient(90deg, #16a34a, #4ade80);
    transition: width 0.5s ease;
}
.sc-progress-bar.low {
    background: linear-gradient(90deg, #dc2626, #f87171);
}

/* Actions */
.sc-actions {
    display: flex;
    gap: 8px;
    padding: 8px 14px 12px;
}
.sc-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 0;
    border-radius: 10px;
    border: none;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: opacity 0.18s, transform 0.18s;
}
.sc-btn:hover { opacity: 0.88; transform: translateY(-1px); }
.sc-btn-edit {
    background: #1a1a2e;
    color: #fff !important;
}
.sc-btn-del {
    background: #dc2626;
    color: #fff !important;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #bbb;
}
.empty-state i { font-size: 56px; display: block; margin-bottom: 14px; }
</style>

<?php include '../includes/sidebar.php'; ?>

            <!-- Header -->
            <div class="stock-page-header">
                <h3>
                    <i class="fas fa-warehouse me-2" style="color:#667eea;"></i>Stock Management
                </h3>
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

            <!-- Stock Cards Grid -->
            <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>No products found in stock.</p>
            </div>
            <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
                <?php foreach ($products as $p):
                    $stock    = (float)$p['stock_quantity'];
                    $sold     = (float)$p['sold_qty'];
                    $initial  = $stock + $sold;          // original stock = current + sold
                    $pct      = $initial > 0 ? round(($stock / $initial) * 100) : 0;
                    $isLow    = $stock <= (float)$p['reorder_level'];
                    $unit     = htmlspecialchars($p['unit']);
                    $imgUrl   = getProductImagePath($p['id']);
                ?>
                <div class="col">
                    <div class="stock-card">

                        <!-- Product Image -->
                        <?php if ($imgUrl): ?>
                        <img class="sc-img"
                             src="<?php echo $imgUrl; ?>"
                             alt="<?php echo htmlspecialchars($p['product_name']); ?>">
                        <?php else: ?>
                        <div class="sc-img-placeholder">🛢️</div>
                        <?php endif; ?>

                        <!-- Info -->
                        <div class="sc-body">
                            <p class="sc-name"><?php echo htmlspecialchars(trim(preg_replace('/\s+\d+\s*(l|litre|litres|ml|kg)\b/i', '', $p['product_name']))); ?></p>
                            <p class="sc-price">
                                ₹<?php echo number_format($p['selling_price'], 2); ?>/<?php echo $unit; ?>
                            </p>

                            <ul class="sc-info">
                                <li>Stock: <strong><?php echo number_format($stock, 2); ?> <?php echo $unit; ?></strong></li>
                                <li>Sold: <strong><?php echo number_format($sold, 2); ?> <?php echo $unit; ?></strong></li>
                                <li>Remaining: <strong><?php echo number_format($stock, 2); ?> <?php echo $unit; ?></strong></li>
                            </ul>

                            <!-- Progress bar: remaining vs initial -->
                            <div class="sc-progress-wrap">
                                <div class="sc-progress-bar <?php echo $isLow ? 'low' : ''; ?>"
                                     style="width:<?php echo $pct; ?>%"></div>
                            </div>
                            <small style="color:#aaa;font-size:11px;">
                                <?php echo $pct; ?>% remaining
                                <?php if ($isLow): ?>
                                &nbsp;<span style="color:#dc2626;font-weight:700;">⚠ Low Stock</span>
                                <?php endif; ?>
                            </small>
                        </div>

                        <!-- Action Buttons -->
                        <div class="sc-actions">
                            <a href="edit-product.php?id=<?php echo $p['id']; ?>"
                               class="sc-btn sc-btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="javascript:void(0)"
                               onclick="confirmDelete('stock.php?delete=<?php echo $p['id']; ?>')"
                               class="sc-btn sc-btn-del">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

<?php include '../includes/footer.php'; ?>
