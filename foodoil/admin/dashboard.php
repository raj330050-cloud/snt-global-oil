<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';

requireAdmin();

$page_title = 'Dashboard';

$success_msg = '';
$error_msg = '';

// Handle Delete Invoice Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_invoice_id'])) {
    $del_id = intval($_POST['delete_invoice_id']);
    try {
        $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$del_id]);
        $pdo->prepare("DELETE FROM invoices WHERE id = ?")->execute([$del_id]);
        logActivity($_SESSION['user_id'], 'delete_invoice', "Deleted invoice ID {$del_id}");
        $success_msg = "Invoice deleted successfully.";
    } catch (PDOException $e) {
        $error_msg = "Failed to delete invoice.";
    }
}

// Get statistics
$stats = [];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
$stats['products'] = $stmt->fetch()['count'];

// Total categories
$stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
$stats['categories'] = $stmt->fetch()['count'];

// Total customers
$stmt = $pdo->query("SELECT COUNT(*) as count FROM customers WHERE status = 'active'");
$stats['customers'] = $stmt->fetch()['count'];

// Total invoices (today)
$stmt = $pdo->query("SELECT COUNT(*) as count, SUM(total_amount) as total FROM invoices WHERE DATE(created_at) = CURDATE()");
$result = $stmt->fetch();
$stats['today_invoices'] = $result['count'] ?? 0;
$stats['today_sales'] = $result['total'] ?? 0;

// Low stock products
$stats['low_stock'] = count(getLowStockProducts());

// Monthly sales
$stats['monthly_sales'] = getMonthSales();

// Yearly sales
$stats['yearly_sales'] = getYearSales();

// New inquiries count
try {
    $stats['new_inquiries'] = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
} catch (Exception $e) {
    $stats['new_inquiries'] = 0;
}

// Recent invoices
$stmt = $pdo->query("SELECT i.*, c.customer_name FROM invoices i 
                     LEFT JOIN customers c ON i.customer_id = c.id 
                     ORDER BY i.created_at DESC LIMIT 10");
$recent_invoices = $stmt->fetchAll();

// Fetch ONLY the #1 top selling product compared across all products
$stmt = $pdo->query("SELECT p.product_name, COALESCE(SUM(ii.quantity), 0) as total_qty, COALESCE(SUM(ii.total_price), 0) as total_sales 
                     FROM products p 
                     LEFT JOIN invoice_items ii ON ii.product_id = p.id 
                     WHERE p.status = 'active'
                     GROUP BY p.id, p.product_name 
                     ORDER BY total_sales DESC, total_qty DESC LIMIT 1");
$top_product = $stmt->fetch();

$has_top_seller = (!empty($top_product) && (floatval($top_product['total_sales']) > 0 || floatval($top_product['total_qty']) > 0));
$display_name = $has_top_seller ? $top_product['product_name'] : 'None';
$display_sales = $has_top_seller ? floatval($top_product['total_sales']) : 0;
$display_qty = $has_top_seller ? floatval($top_product['total_qty']) : 0;

// Total count of products compared in catalog
$total_catalog_count = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();



include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
/* Fixed Viewport Constraints & Perfect Alignment */
html, body {
    height: 100vh;
    overflow: hidden;
}

.main-content {
    height: 100vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    padding: 20px 24px;
}

/* Page Title & Header */
.dash-header-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: #b8860b;
}

/* Vibrant Stat Cards */
.dash-card {
    border-radius: 18px;
    color: #ffffff;
    padding: 24px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
    transition: transform 0.2s ease-in-out;
    position: relative;
    overflow: hidden;
    height: 100%;
    min-height: 125px;
    border: none;
}
.dash-card:hover {
    transform: translateY(-3px);
}

/* Stat Cards Gradients */
.dash-card-products { background: linear-gradient(135deg, #b8860b 0%, #8c6707 100%); }
.dash-card-sales { background: linear-gradient(135deg, #00b97c 0%, #059669 100%); }
.dash-card-monthly { background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); }
.dash-card-lowstock { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }

/* Top Seller Card Gradient */
.dash-card-seller-1 { background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); }

.dash-card-title {
    font-size: 0.88rem;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin-bottom: 6px;
    color: #ffffff;
}
.dash-card-value {
    font-size: 2.2rem;
    font-weight: 800;
    line-height: 1.1;
    color: #ffffff;
}

/* Section Cards */
.unique-card {
    background: var(--card-bg, #ffffff);
    border-radius: 18px;
    border: 1px solid var(--border-color, #e2e8f0);
    box-shadow: 0 6px 24px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
.unique-card-header {
    background: var(--table-header-bg, #eef6fc);
    color: #b8860b;
    font-family: 'Playfair Display', Georgia, serif;
    padding: 16px 20px;
    font-weight: 700;
    font-size: 1.1rem;
    border-bottom: 1px solid var(--border-color, #e2e8f0);
}

/* Table Styling */
.table-dash thead th {
    background: var(--table-header-bg, #f8fafc);
    color: var(--text-primary, #334155);
    font-weight: 700;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--border-color, #e2e8f0);
    padding: 14px 18px;
}
.table-dash td {
    padding: 14px 18px;
    vertical-align: middle;
    font-size: 0.9rem;
    color: var(--text-primary, #111827);
    border-color: var(--border-color, #e2e8f0);
}

/* Action Buttons */
.btn-action-view {
    background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
    color: #ffffff !important;
    border: none;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 8px;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.15s, opacity 0.15s;
    box-shadow: 0 2px 6px rgba(44, 62, 80, 0.2);
    text-decoration: none;
}
.btn-action-view:hover {
    transform: translateY(-1px);
    opacity: 0.92;
}

.btn-action-delete {
    background: linear-gradient(135deg, #ff4b1f 0%, #ff9068 100%);
    color: #ffffff !important;
    border: none;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 8px;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.15s, opacity 0.15s;
    box-shadow: 0 2px 6px rgba(255, 75, 31, 0.2);
}
.btn-action-delete:hover {
    transform: translateY(-1px);
    opacity: 0.92;
}
</style>

<!-- Alerts -->
<?php if (!empty($success_msg)): ?>
<div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
    <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
<div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error_msg; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($stats['new_inquiries']) && $stats['new_inquiries'] > 0): ?>
<div class="alert alert-warning alert-dismissible fade show mb-4 border-0 shadow-sm d-flex justify-content-between align-items-center" role="alert" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 4px solid #f59e0b !important;">
    <div class="d-flex align-items-center">
        <i class="fas fa-bell text-warning fs-4 me-3"></i>
        <div>
            <strong class="text-dark">You have <?php echo $stats['new_inquiries']; ?> new customer enquiry<?php echo $stats['new_inquiries'] > 1 ? 's' : ''; ?>!</strong>
            <div class="small text-muted">Customers submitted contact inquiries via the website.</div>
        </div>
    </div>
    <a href="enquiries.php" class="btn btn-warning text-dark fw-bold rounded-pill px-3 btn-sm">
        <i class="fas fa-eye me-1"></i> View Enquiries
    </a>
</div>
<?php endif; ?>

<!-- Dashboard Title & Date Badge Bar -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="dash-header-title">
        <i class="fas fa-chart-line me-2" style="color: #2c3e50;"></i>Dashboard Overview
    </div>
    <div>
        <span class="badge bg-dark px-3 py-2 rounded-pill me-1"><i class="far fa-calendar-alt me-1"></i> <?php echo date('d M Y'); ?></span>
        <span class="badge bg-primary px-3 py-2 rounded-pill"><i class="far fa-clock me-1"></i> <?php echo date('h:i A'); ?></span>
    </div>
</div>

<!-- Stat Cards Row (Perfectly Aligned & Uniform Height) -->
<div class="row g-4 mb-4 align-items-stretch">
    <!-- Total Products -->
    <div class="col-md-3 d-flex">
        <div class="dash-card dash-card-products d-flex justify-content-between align-items-center w-100">
            <div>
                <div class="dash-card-title">TOTAL PRODUCTS</div>
                <div class="dash-card-value"><?php echo $stats['products']; ?></div>
            </div>
            <i class="fas fa-box fa-3x opacity-75"></i>
        </div>
    </div>

    <!-- Today's Sales -->
    <div class="col-md-3 d-flex">
        <div class="dash-card dash-card-sales d-flex justify-content-between align-items-center w-100">
            <div>
                <div class="dash-card-title">TODAY'S SALES</div>
                <div class="dash-card-value"><?php echo formatCurrency($stats['today_sales']); ?></div>
            </div>
            <i class="fas fa-indian-rupee-sign fa-3x opacity-75"></i>
        </div>
    </div>

    <!-- Monthly Sales -->
    <div class="col-md-3 d-flex">
        <div class="dash-card dash-card-monthly d-flex justify-content-between align-items-center w-100">
            <div>
                <div class="dash-card-title">MONTHLY SALES</div>
                <div class="dash-card-value"><?php echo formatCurrency($stats['monthly_sales']); ?></div>
            </div>
            <i class="fas fa-calendar-alt fa-3x opacity-75"></i>
        </div>
    </div>

    <!-- Low Stock Items -->
    <div class="col-md-3 d-flex">
        <div class="dash-card dash-card-lowstock d-flex justify-content-between align-items-center w-100">
            <div>
                <div class="dash-card-title">LOW STOCK ITEMS</div>
                <div class="dash-card-value"><?php echo $stats['low_stock']; ?></div>
            </div>
            <i class="fas fa-exclamation-triangle fa-3x opacity-75"></i>
        </div>
    </div>
</div>

<!-- Single #1 Top Seller Card -->
<div class="row g-4 mb-4">
    <div class="col-md-5 col-lg-4">
        <div class="dash-card dash-card-seller-1 p-3 d-flex flex-column justify-content-between w-100" style="border-radius: 18px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="dash-card-title m-0">TOP SELLING PRODUCT</span>
                <?php if ($has_top_seller): ?>
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 10px;">#1 SELLER</span>
                <?php else: ?>
                    <span class="badge bg-white bg-opacity-25 text-white fw-bold px-2 py-1 rounded-pill" style="font-size: 10px;">NONE</span>
                <?php endif; ?>
            </div>
            <div>
                <h4 class="fw-bold text-white mb-1 text-truncate" style="font-size: 1.1rem;" title="<?php echo htmlspecialchars($display_name); ?>">
                    <?php echo htmlspecialchars($display_name); ?>
                </h4>
                <div class="dash-card-value" style="font-size: 1.8rem;"><?php echo formatCurrency($display_sales); ?></div>
                <small class="text-white-50 fw-bold d-block mt-1" style="font-size: 11px;">
                    <?php echo number_format($display_qty, 2); ?> Units Sold &bull; Across <?php echo $total_catalog_count; ?> Products
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Recent Invoices (Full Width Dashboard Table) -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card unique-card">
            <div class="unique-card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-clock me-2"></i>Recent Invoices</span>
                <a href="billing.php" class="btn btn-sm btn-outline-light rounded-pill px-3"><i class="fas fa-list me-1"></i> View All Bills</a>
            </div>
            <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-dash table-hover m-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>INVOICE NO</th>
                        <th>CUSTOMER NAME</th>
                        <th>INVOICE DATE</th>
                        <th>TOTAL AMOUNT</th>
                        <th>PAYMENT STATUS</th>
                        <th style="text-align: right; width: 180px;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_invoices) > 0): ?>
                        <?php $sn = 1; foreach ($recent_invoices as $invoice): ?>
                        <tr>
                            <td class="text-muted fw-bold"><?php echo $sn++; ?></td>
                            <td><strong class="text-primary"><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in Customer'); ?></strong></td>
                            <td class="text-muted"><?php echo formatDate($invoice['invoice_date']); ?></td>
                            <td><strong class="text-dark"><?php echo formatCurrency($invoice['total_amount']); ?></strong></td>
                            <td>
                                <span class="badge bg-<?php echo $invoice['payment_status'] == 'paid' ? 'success' : ($invoice['payment_status'] == 'partial' ? 'warning text-dark' : 'danger'); ?> px-3 py-1 rounded-pill">
                                    <?php echo ucfirst($invoice['payment_status']); ?>
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="d-inline-flex gap-2">
                                    <a href="invoice.php?id=<?php echo $invoice['id']; ?>" class="btn-action-view" title="Print or View Invoice">
                                        <i class="fas fa-print"></i> View / Print
                                    </a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to DELETE Invoice #<?php echo htmlspecialchars($invoice['invoice_number']); ?>?');">
                                        <input type="hidden" name="delete_invoice_id" value="<?php echo $invoice['id']; ?>">
                                        <button type="submit" class="btn-action-delete" title="Delete Invoice">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No recent invoices found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
</div>

</div> <!-- End .main-content -->

<?php include '../includes/footer.php'; ?>