<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";
requireAdmin();

$page_title = "Billing";

// Handle delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM invoices WHERE id = ?")->execute([$del_id]);
        $_SESSION['message'] = 'Bill deleted successfully!';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Cannot delete this bill.';
    }
    header('Location: billing.php'); exit();
}

// Fetch all invoices with customer info
$stmt = $pdo->query("
    SELECT i.*, c.customer_name, c.phone
    FROM invoices i
    LEFT JOIN customers c ON i.customer_id = c.id
    ORDER BY i.id ASC
");
$invoices = $stmt->fetchAll();

include "../includes/header.php";
?>

<style>
/* ── Billing Page ──────────────────────────── */
.bill-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}
.bill-header h3 {
    font-size: 22px;
    font-weight: 800;
    color: var(--text-primary, #1a1a2e);
    margin: 0;
}
.btn-new-bill {
    background: #2c3e50;
    color: #fff !important;
    border: none;
    border-radius: 10px;
    padding: 10px 22px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: background 0.2s, transform 0.18s;
    box-shadow: 0 4px 12px rgba(44,62,80,0.25);
}
.btn-new-bill:hover { background: #1a252f; transform: translateY(-2px); }

.btn-export {
    border: none;
    border-radius: 10px;
    padding: 10px 18px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: background 0.2s, transform 0.18s;
}
.btn-export-pdf {
    background: #ef4444;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25);
}
.btn-export-pdf:hover { background: #dc2626; transform: translateY(-2px); }

.btn-export-excel {
    background: #10b981;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
}
.btn-export-excel:hover { background: #059669; transform: translateY(-2px); }


/* Table card */
.bill-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: 18px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    overflow: hidden;
}

/* Table */
.bill-table {
    width: 100%;
    border-collapse: collapse;
}
.bill-table thead tr {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%);
}
.bill-table thead th {
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    padding: 16px 18px;
    white-space: nowrap;
    border: none;
}
.bill-table tbody tr {
    border-bottom: 1px solid var(--border-color, #f0f0f0);
    transition: background 0.15s;
}
.bill-table tbody tr:last-child { border-bottom: none; }
.bill-table tbody tr:hover { background: rgba(184, 134, 11, 0.05); }
.bill-table tbody td {
    padding: 16px 18px;
    font-size: 14px;
    color: var(--text-primary, #444);
    vertical-align: middle;
}

/* Bill # in green */
.bill-no {
    font-weight: 800;
    color: #2c7a2c;
    font-size: 13px;
}

/* Amount styles */
.amt-total { font-weight: 700; color: var(--text-primary, #1a1a2e); }
.amt-paid   { font-weight: 600; color: #16a34a; }
.amt-balance { font-weight: 600; color: #dc2626; }

/* Status badge */
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}
.status-paid    { background: #dcfce7; color: #16a34a; }
.status-pending { background: #fee2e2; color: #dc2626; }
.status-partial { background: #fef9c3; color: #b45309; }
.status-unpaid  { background: #fee2e2; color: #dc2626; }

/* Action buttons */
.act-wrap {
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: center;
}
.act-btn {
    width: 34px;
    height: 30px;
    border: none;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    cursor: pointer;
    text-decoration: none;
    transition: opacity 0.18s, transform 0.15s;
}
.act-btn:hover { opacity: 0.82; transform: scale(1.1); }
.act-print { background: #dcfce7; color: #16a34a; }
.act-del   { background: #fee2e2; color: #dc2626; }

/* Empty state */
.bill-empty {
    text-align: center;
    padding: 70px 20px;
    color: #bbb;
}
.bill-empty i { font-size: 50px; display: block; margin-bottom: 14px; }

/* ── Print Styles for PDF Export ───────────────────────── */
@media print {
    @page {
        size: landscape;
        margin: 10mm;
    }
    body * {
        visibility: hidden;
    }
    .bill-header, .bill-header * {
        visibility: hidden;
        display: none !important;
    }
    .sidebar, .top-navbar, .sidebar-overlay {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .bill-card, .bill-card * {
        visibility: visible;
    }
    .bill-card {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
    }
    /* Hide the Actions column */
    .bill-table th:last-child,
    .bill-table td:last-child {
        display: none !important;
    }
    /* Add a title for the print */
    .bill-card::before {
        content: "Sales History";
        display: block;
        font-size: 24px;
        font-weight: bold;
        text-align: center;
        margin-bottom: 20px;
        visibility: visible;
    }
    
    /* Ensure the table does not overflow and cut off columns */
    .bill-card > div, div[style*="overflow-x"] {
        overflow: visible !important;
    }
    .bill-table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
    }
    .bill-table th, .bill-table td {
        font-size: 10px !important; /* Scale down slightly to fit all columns */
        padding: 6px 4px !important;
        white-space: normal !important;
        word-wrap: break-word !important;
    }
}
</style>

<?php include "../includes/sidebar.php"; ?>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" style="border-radius:10px;margin-bottom:16px;">
        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" style="border-radius:10px;margin-bottom:16px;">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="bill-header align-items-start">
        <h3 class="mt-2">Sales History</h3>
        <div class="d-flex flex-column gap-2 align-items-end">
            <a href="new-bill.php" class="btn-new-bill">
                <i class="fas fa-plus"></i> Create New Bill
            </a>
            <div class="d-flex gap-2">
                <button onclick="exportPDF()" class="btn-export btn-export-pdf">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
                <button onclick="exportExcel()" class="btn-export btn-export-excel">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bill-card">
        <?php if (empty($invoices)): ?>
        <div class="bill-empty">
            <i class="fas fa-file-invoice"></i>
            <p style="font-size:15px;margin-bottom:18px;">No bills found yet.</p>
            <a href="new-bill.php" class="btn-new-bill" style="display:inline-flex;">
                <i class="fas fa-plus"></i> Create New Bill
            </a>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="bill-table">
                <thead>
                    <tr>
                        <th>Bill #</th>
                        <th>Date</th>
                        <th>Customer Name</th>
                        <th>Phone Number</th>
                        <th>Total Amount</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv):
                        $status = strtolower($inv['payment_status']);
                        $badge  = match($status) {
                            'paid'    => 'status-paid',
                            'partial' => 'status-partial',
                            'unpaid'  => 'status-unpaid',
                            default   => 'status-pending',
                        };
                    ?>
                    <tr>
                        <td><span class="bill-no"><?php echo htmlspecialchars($inv['invoice_number']); ?></span></td>
                        <td><?php echo date('Y-m-d', strtotime($inv['invoice_date'])); ?></td>
                        <td><?php echo htmlspecialchars($inv['customer_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($inv['phone'] ?? '—'); ?></td>
                        <td class="amt-total">₹<?php echo number_format($inv['total_amount'], 2); ?></td>
                        <td class="amt-paid">₹<?php echo number_format($inv['paid_amount'], 2); ?></td>
                        <td class="amt-balance">₹<?php echo number_format($inv['due_amount'], 2); ?></td>
                        <td>
                            <span class="status-badge <?php echo $badge; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                        <td>
                            <div class="act-wrap">
                                <a href="invoice.php?id=<?php echo $inv['id']; ?>"
                                   class="act-btn act-print"
                                   title="Print Invoice">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="javascript:void(0)"
                                   onclick="confirmDelete('billing.php?delete=<?php echo $inv['id']; ?>')"
                                   class="act-btn act-del"
                                   title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function exportExcel() {
        let table = document.querySelector(".bill-table");
        if (!table) {
            Swal.fire('No Data', 'There are no bills to export.', 'info');
            return;
        }

        // Create a clone to remove actions column
        let tableClone = table.cloneNode(true);
        let rows = tableClone.rows;
        for(let i = 0; i < rows.length; i++) {
            if (rows[i].cells.length > 0) {
                rows[i].deleteCell(-1); // Remove Actions column
            }
        }

        let html = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head><meta charset="utf-8"></head>
            <body>${tableClone.outerHTML}</body>
            </html>
        `;

        // Use application/vnd.ms-excel so the browser tries to open it directly
        let blob = new Blob([html], { type: "application/vnd.ms-excel" });
        let url = URL.createObjectURL(blob);
        
        // Open the blob URL directly to trigger the browser's "Open" action instead of forcing a background download
        window.open(url, '_blank');
    }

    function exportPDF() {
        let table = document.querySelector(".bill-table");
        if (!table) {
            Swal.fire('No Data', 'There are no bills to export.', 'info');
            return;
        }
        
        // Use native print dialog which allows saving as PDF
        window.print();
    }
    </script>

<?php include "../includes/footer.php"; ?>
