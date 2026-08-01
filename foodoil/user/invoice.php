<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';
requireLogin();

$page_title = 'Print Invoice';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : 'a4'; // Default is a4

if (!$id) {
    // Get latest invoice
    $st = $pdo->query("SELECT id FROM invoices ORDER BY id DESC LIMIT 1");
    $row = $st->fetch();
    if ($row) {
        $id = $row['id'];
    } else {
        header('Location: billing.php');
        exit();
    }
}

// Fetch invoice details with customer
$stmt = $pdo->prepare("
    SELECT i.*, c.customer_name, c.phone as customer_phone
    FROM invoices i
    LEFT JOIN customers c ON i.customer_id = c.id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    header('Location: billing.php');
    exit();
}

// Fetch invoice items
$stmtItems = $pdo->prepare("
    SELECT ii.*, p.product_name, p.unit
    FROM invoice_items ii
    LEFT JOIN products p ON ii.product_id = p.id
    WHERE ii.invoice_id = ?
");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

// Fetch company settings
$company = [
    'company_name' => 'SNT GLOBAL OIL',
    'owner'        => 'HARSHATH',
    'phone'        => '8220381729',
    'address'      => '2/34B-62A, Boominathan Nagar, Near Thaluk Offc, Poonamapalayam, Manachanallur(tk), Trichy(dt), 621009',
    'email'        => '',
    'gst_no'       => '33DTSPS4883M1ZK'
];

try {
    $cStmt = $pdo->query("SELECT * FROM company_settings LIMIT 1");
    $cRow = $cStmt->fetch();
    if ($cRow) {
        if (!empty($cRow['company_name'])) $company['company_name'] = $cRow['company_name'];
        if (!empty($cRow['phone']))        $company['phone']        = $cRow['phone'];
        if (!empty($cRow['address']))      $company['address']      = $cRow['address'];
        if (!empty($cRow['email']))        $company['email']        = $cRow['email'];
        if (!empty($cRow['gst_no']))       $company['gst_no']       = $cRow['gst_no'];
    }
} catch (PDOException $e) {}

// Tax calculation breakdown
$subtotal   = (float)$invoice['subtotal'];
$tax_amount = (float)$invoice['tax_amount'];
$gst_pct    = ($subtotal > 0 && $tax_amount > 0) ? round(($tax_amount / $subtotal) * 100, 1) : 5.0;
$half_gst_pct = round($gst_pct / 2, 2);
$cgst_amt   = round($tax_amount / 2, 2);
$sgst_amt   = round($tax_amount / 2, 2);

include '../includes/header.php';
?>

<style>
/* ── Shared Actions Styles ───────────────────────── */
body { background-color: #f1f5f9; }
.invoice-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 20px auto 15px;
    max-width: 800px;
}
.btn-action-print {
    background-color: #3b82f6; color: #fff !important; border: none; padding: 9px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; box-shadow: 0 2px 6px rgba(59,130,246,0.3); transition: opacity 0.2s;
}
.btn-action-billing {
    background-color: #22c55e; color: #fff !important; border: none; padding: 9px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; box-shadow: 0 2px 6px rgba(34,197,94,0.3); transition: opacity 0.2s;
}
.btn-action-dash {
    background-color: #475569; color: #fff !important; border: none; padding: 9px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; box-shadow: 0 2px 6px rgba(71,85,105,0.3); transition: opacity 0.2s;
}
.btn-action-print:hover, .btn-action-billing:hover, .btn-action-dash:hover { opacity: 0.88; }
.btn-action-active { background-color: #1e293b; box-shadow: 0 2px 6px rgba(30,41,59,0.3); }

<?php if ($format === 'thermal'): ?>
/* ── Thermal Receipt Styles ───────────────────────── */
.invoice-card { background: #ffffff; max-width: 320px; margin: 0 auto 40px; padding: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); color: #000; font-family: 'Courier New', Courier, monospace; font-size: 12px; }
.receipt-header { text-align: center; margin-bottom: 10px; }
.company-name { font-size: 20px; font-weight: bold; margin-bottom: 5px; }
.company-details { line-height: 1.4; }
.company-details p { margin: 0; }
.divider { border: none; border-top: 1px dashed #000; margin: 10px 0; }
.bill-meta { margin-bottom: 10px; line-height: 1.4; }
.bill-meta-row { display: flex; justify-content: space-between; }
.invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
.invoice-table th { text-align: right; padding: 4px 0; border-bottom: 1px dashed #000; border-top: 1px dashed #000; }
.invoice-table th.text-left { text-align: left; }
.invoice-table td { padding: 6px 0; vertical-align: top; text-align: right; }
.invoice-table td.text-left { text-align: left; }
.item-name { font-weight: bold; display: block; margin-bottom: 2px; }
.summary-container { width: 100%; margin-top: 10px; }
.summary-row { display: flex; justify-content: space-between; padding: 2px 0; }
.grand-total-row { display: flex; justify-content: space-between; font-size: 16px; font-weight: bold; padding: 6px 0; margin: 4px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }
.receipt-footer { text-align: center; margin-top: 20px; font-weight: bold; }

@media print {
    body { background: #ffffff !important; }
    .invoice-actions, .sidebar, header, nav, .pos-topbar { display: none !important; }
    .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .invoice-card { box-shadow: none !important; margin: 0 auto !important; padding: 0 !important; width: 80mm !important; }
}
<?php else: ?>
/* ── A4 Invoice Styles ───────────────────────── */
.invoice-card { background: #ffffff; max-width: 800px; margin: 0 auto 40px; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); color: #1e293b; font-family: 'Inter', system-ui, -apple-system, sans-serif; position: relative; }
.tax-invoice-tag { position: absolute; top: 40px; right: 40px; color: #dc2626; font-weight: 800; font-size: 14px; letter-spacing: 0.5px; text-transform: uppercase; }
.company-name { color: #15803d; font-size: 24px; font-weight: 900; letter-spacing: 0.5px; margin-bottom: 15px; }
.company-details { font-size: 13px; color: #334155; line-height: 1.6; }
.company-details p { margin: 0 0 3px 0; }
.company-details strong { color: #0f172a; }
.invoice-divider { border: none; border-top: 2px solid #16a34a; margin: 18px 0; }
.buyer-bill-grid { display: flex; justify-content: space-between; margin-bottom: 22px; font-size: 14px; color: #1e293b; }
.buyer-info p, .bill-meta p { margin: 0 0 4px 0; }
.bill-meta { text-align: right; }
.invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
.invoice-table th { background-color: #f8fafc; color: #0f172a; font-weight: 700; font-size: 13px; padding: 10px 12px; border: 1px solid #cbd5e1; text-align: center; }
.invoice-table td { padding: 10px 12px; border: 1px solid #cbd5e1; font-size: 13px; color: #334155; text-align: center; }
.invoice-table td.text-left { text-align: left; }
.summary-container { display: flex; justify-content: flex-end; margin-bottom: 40px; }
.summary-box { width: 280px; text-align: right; font-size: 13px; color: #334155; }
.summary-row { display: flex; justify-content: space-between; padding: 3px 0; }
.grand-total-row { display: flex; justify-content: space-between; font-size: 18px; font-weight: 900; color: #0f172a; margin-top: 10px; padding-top: 8px; }
.grand-total-row span:last-child { color: #15803d; }
.signatures-grid { display: flex; justify-content: space-between; margin-top: 80px; padding-top: 10px; font-size: 14px; font-weight: 700; color: #0f172a; }

@media print {
    body { background: #ffffff !important; }
    .invoice-actions, .sidebar, header, nav, .pos-topbar { display: none !important; }
    .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .invoice-card { box-shadow: none !important; border: none !important; padding: 20px 0 !important; max-width: 100% !important; width: 100% !important; }
}
<?php endif; ?>
</style>

<?php include '../includes/sidebar.php'; ?>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" style="max-width:800px;margin:20px auto 0;border-radius:10px;">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="invoice-actions">
        <div style="display:flex; gap: 8px;">
            <a href="?id=<?php echo $id; ?>&format=a4" class="btn-action-dash <?php echo $format==='a4' ? 'btn-action-active' : ''; ?>">
                <i class="fas fa-file-alt"></i> A4 Bill
            </a>
            <a href="?id=<?php echo $id; ?>&format=thermal" class="btn-action-dash <?php echo $format==='thermal' ? 'btn-action-active' : ''; ?>">
                <i class="fas fa-receipt"></i> Thermal Bill
            </a>
        </div>
        <div style="display:flex; gap: 8px;">
            <button onclick="window.print()" class="btn-action-print">
                <i class="fas fa-print"></i> Print
            </button>
            <a href="billing.php" class="btn-action-billing">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <?php if ($format === 'thermal'): ?>
    <!-- Thermal Paper Invoice -->
    <div class="invoice-card">
        <div class="receipt-header">
            <div class="company-name"><?php echo htmlspecialchars($company['company_name']); ?></div>
            <div class="company-details">
                <p><?php echo htmlspecialchars($company['address']); ?></p>
                <p>Ph: <?php echo htmlspecialchars($company['phone']); ?></p>
                <p>GSTIN: <?php echo htmlspecialchars($company['gst_no']); ?></p>
            </div>
            <div style="margin-top: 8px; font-weight: bold;">TAX INVOICE</div>
        </div>
        <hr class="divider">
        <div class="bill-meta">
            <div class="bill-meta-row"><span>Bill No: <?php echo htmlspecialchars($invoice['invoice_number']); ?></span><span>Date: <?php echo date('d/m/Y', strtotime($invoice['invoice_date'])); ?></span></div>
            <div class="bill-meta-row"><span>Customer: <?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in'); ?></span><?php if (!empty($invoice['customer_phone'])): ?><span>Ph: <?php echo htmlspecialchars($invoice['customer_phone']); ?></span><?php endif; ?></div>
        </div>
        <table class="invoice-table">
            <thead><tr><th class="text-left">Item</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="text-left"><span class="item-name"><?php echo htmlspecialchars($item['product_name'] ?? 'Oil'); ?></span></td>
                    <td><?php echo number_format((float)$item['quantity'], 2); ?></td>
                    <td><?php echo number_format((float)$item['unit_price'], 2); ?></td>
                    <td><?php echo number_format((float)$item['total_price'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="summary-container">
            <div class="summary-row"><span>Subtotal:</span><span><?php echo number_format($subtotal, 2); ?></span></div>
            <div class="summary-row"><span>CGST (<?php echo $half_gst_pct; ?>%):</span><span><?php echo number_format($cgst_amt, 2); ?></span></div>
            <div class="summary-row"><span>SGST (<?php echo $half_gst_pct; ?>%):</span><span><?php echo number_format($sgst_amt, 2); ?></span></div>
            <div class="grand-total-row"><span>TOTAL (Rs):</span><span><?php echo number_format($invoice['total_amount'], 2); ?></span></div>
            <div class="summary-row" style="font-weight: bold; margin-top: 5px;"><span>Paid:</span><span><?php echo number_format($invoice['paid_amount'], 2); ?></span></div>
            <div class="summary-row" style="font-weight: bold;"><span>Balance:</span><span><?php echo number_format($invoice['due_amount'], 2); ?></span></div>
        </div>
        <hr class="divider">
        <div class="receipt-footer">Thank you! Visit Again.<br>* * * * *</div>
    </div>
    
    <?php else: ?>
    <!-- A4 Paper Invoice -->
    <div class="invoice-card">
        <div class="tax-invoice-tag">TAX INVOICE</div>
        <div class="company-name"><?php echo htmlspecialchars($company['company_name']); ?></div>
        <div class="company-details">
            <?php if (!empty($company['owner'])): ?><p><strong>Owner:</strong> <?php echo htmlspecialchars($company['owner']); ?></p><?php endif; ?>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($company['phone']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($company['address']); ?></p>
            <?php if (!empty($company['email'])): ?><p><strong>Email:</strong> <?php echo htmlspecialchars($company['email']); ?></p><?php endif; ?>
            <p><strong>GST No:</strong> <?php echo htmlspecialchars($company['gst_no']); ?></p>
        </div>
        <hr class="invoice-divider">
        <div class="buyer-bill-grid">
            <div class="buyer-info">
                <p><strong>Buyer Name:</strong> <?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in Customer'); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($invoice['customer_phone'] ?? '—'); ?></p>
            </div>
            <div class="bill-meta">
                <p><strong>Bill No:</strong> <?php echo htmlspecialchars($invoice['invoice_number']); ?></p>
                <p><strong>Date:</strong> <?php echo date('Y-m-d', strtotime($invoice['invoice_date'])); ?></p>
            </div>
        </div>
        <table class="invoice-table">
            <thead><tr><th style="width: 60px;">S.No</th><th>Oil Name</th><th style="width: 100px;">Litre</th><th style="width: 140px;">Price / Litre (₹)</th><th style="width: 140px;">Amount (₹)</th></tr></thead>
            <tbody>
                <?php $sno = 1; foreach ($items as $item): ?>
                <tr>
                    <td><?php echo $sno++; ?></td>
                    <td class="text-left"><?php echo htmlspecialchars($item['product_name'] ?? 'Oil Product'); ?></td>
                    <td><?php echo number_format((float)$item['quantity'], 2); ?></td>
                    <td><?php echo number_format((float)$item['unit_price'], 2); ?></td>
                    <td><?php echo number_format((float)$item['total_price'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="summary-container">
            <div class="summary-box">
                <div class="summary-row"><span>Subtotal:</span><span>₹ <?php echo number_format($subtotal, 2); ?></span></div>
                <div class="summary-row"><span>CGST (<?php echo $half_gst_pct; ?>%):</span><span>₹ <?php echo number_format($cgst_amt, 2); ?></span></div>
                <div class="summary-row"><span>SGST (<?php echo $half_gst_pct; ?>%):</span><span>₹ <?php echo number_format($sgst_amt, 2); ?></span></div>
                <hr style="border: none; border-top: 1px solid #cbd5e1; margin: 8px 0 4px;">
                <div class="grand-total-row"><span>Grand Total:</span><span>₹ <?php echo number_format($invoice['total_amount'], 2); ?></span></div>
                <div class="summary-row" style="margin-top: 8px; font-weight: 600;"><span>Paid Amount:</span><span>₹ <?php echo number_format($invoice['paid_amount'], 2); ?></span></div>
                <div class="summary-row" style="font-weight: 600;"><span>Balance Amount:</span><span>₹ <?php echo number_format($invoice['due_amount'], 2); ?></span></div>
            </div>
        </div>
        <div class="signatures-grid"><div>Buyer Signature</div><div>Authorized Signature</div></div>
    </div>
    <?php endif; ?>

<?php include '../includes/footer.php'; ?>
