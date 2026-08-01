<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';
require_once '../config/auth.php';

requireAdmin();
$page_title = "Customer Enquiries";
$current_admin_id = $_SESSION['user_id'] ?? 0;

$success_msg = '';
$error_msg   = '';

// Auto-create inquiries table if missing
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS inquiries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        subject VARCHAR(200) DEFAULT NULL,
        message TEXT NOT NULL,
        status ENUM('new', 'read', 'replied') DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (PDOException $e) {
    $error_msg = "Database setup error: " . $e->getMessage();
}

// 1. Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action     = $_POST['action'];
    $inquiry_id = intval($_POST['inquiry_id'] ?? 0);

    if ($action === 'update_status' && $inquiry_id > 0) {
        $new_status = $_POST['status'] ?? 'new';
        if (in_array($new_status, ['new', 'read', 'replied'])) {
            $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $inquiry_id])) {
                $success_msg = "Inquiry #{$inquiry_id} status updated to <strong>" . strtoupper($new_status) . "</strong>.";
                logActivity($current_admin_id, "update_inquiry", "Updated inquiry #{$inquiry_id} status to {$new_status}");
            }
        }
    }

    if ($action === 'delete_inquiry' && $inquiry_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
        if ($stmt->execute([$inquiry_id])) {
            $success_msg = "Inquiry #{$inquiry_id} deleted successfully.";
            logActivity($current_admin_id, "delete_inquiry", "Deleted inquiry #{$inquiry_id}");
        }
    }
}

// Fetch Stats
$total_inquiries = $pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();

// Fetch All Inquiries (newest first)
$sql  = "SELECT * FROM inquiries ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$inquiries = $stmt->fetchAll();


include "../includes/header.php";
include "../includes/sidebar.php";
?>

<style>
/* Stat cards styling */
.stat-card-total {
    background: linear-gradient(135deg, #00A8FF 0%, #0072FF 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 22px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}
.stat-card-new {
    background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 22px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}
.stat-card-replied {
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 22px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}
.stat-title {
    font-size: 0.85rem;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin-bottom: 6px;
    color: #ffffff;
}
.stat-value {
    font-size: 2.2rem;
    font-weight: 800;
    line-height: 1;
    color: #ffffff;
}

/* Card & Table Header */
.inquiry-table-card {
    border-radius: 14px;
    border: 1px solid var(--border-color, #cbd5e1);
    background: var(--card-bg, #ffffff);
    overflow: hidden;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
}
.inquiry-table {
    table-layout: fixed;
    width: 100%;
    margin-bottom: 0;
}
.inquiry-table th, .inquiry-table td {
    word-wrap: break-word;
    overflow-wrap: break-word;
    font-size: 0.86rem;
}
.table-navy-header th {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%) !important;
    color: #ffffff !important;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    font-size: 0.76rem;
    padding: 12px 10px;
    border: none;
    box-shadow: none !important;
}
</style>

<div class="container-fluid px-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="font-family: 'Playfair Display', serif; color: var(--text-primary);">
                <i class="fas fa-envelope-open-text text-warning me-2"></i>Customer Enquiries
            </h3>
            <p class="text-muted small mb-0">Manage and respond to customer messages submitted via the website contact form.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Stat Widgets Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card-total">
                <div class="stat-title"><i class="fas fa-inbox me-2"></i>Total Messages</div>
                <div class="stat-value"><?php echo number_format($total_inquiries); ?></div>
            </div>
        </div>
    </div>




    <!-- Enquiries Data Table -->
    <div class="inquiry-table-card shadow-sm">
        <table class="table table-hover align-middle mb-0 inquiry-table">
            <thead class="table-navy-header">
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 15%;">CUSTOMER</th>
                    <th style="width: 20%;">CONTACT DETAILS</th>
                    <th style="width: 15%;">SUBJECT</th>
                    <th style="width: 18%;">MESSAGE PREVIEW</th>
                    <th style="width: 15%;">RECEIVED AT</th>
                    <th class="text-end" style="width: 12%;">ACTIONS</th>
                </tr>
            </thead>
                <tbody>
                    <?php if (empty($inquiries)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fs-1 d-block mb-3 opacity-25"></i>
                                No customer enquiries found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $serial = 1; foreach ($inquiries as $inq): ?>
                            <tr>
                                <td><?php echo $serial++; ?></td>
                                <td>
                                    <span class="fw-bold d-block text-dark text-truncate" style="max-width: 130px;"><?php echo htmlspecialchars($inq['name']); ?></span>
                                </td>
                                <td>
                                    <div class="small">
                                        <a href="mailto:<?php echo htmlspecialchars($inq['email']); ?>" class="text-primary text-decoration-none d-block mb-1 text-truncate" style="max-width: 160px;" title="<?php echo htmlspecialchars($inq['email']); ?>">
                                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($inq['email']); ?>
                                        </a>
                                        <?php if (!empty($inq['phone'])): ?>
                                            <a href="tel:<?php echo htmlspecialchars($inq['phone']); ?>" class="text-success text-decoration-none d-block text-truncate" style="max-width: 160px;">
                                                <i class="fas fa-phone-alt me-1"></i><?php echo htmlspecialchars($inq['phone']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border text-truncate d-inline-block" style="max-width: 140px;" title="<?php echo htmlspecialchars($inq['subject'] ?: 'General Inquiry'); ?>">
                                        <?php echo htmlspecialchars($inq['subject'] ?: 'General Inquiry'); ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted d-inline-block text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($inq['message']); ?>">
                                        <?php echo htmlspecialchars($inq['message']); ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted d-block" style="font-size: 0.8rem; line-height: 1.3;">
                                        <?php echo date('M d, Y', strtotime($inq['created_at'])); ?><br>
                                        <?php echo date('h:i A', strtotime($inq['created_at'])); ?>
                                    </small>
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <!-- View Modal Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center" 
                                                style="width: 30px; height: 30px; padding: 0;"
                                                title="View Details"
                                                onclick="openInquiryModal(<?php echo htmlspecialchars(json_encode($inq)); ?>)">
                                            <i class="fas fa-eye" style="font-size: 11px;"></i>
                                        </button>

                                        <!-- Status Toggle Form -->
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="inquiry_id" value="<?php echo $inq['id']; ?>">
                                            <?php if ($inq['status'] !== 'replied'): ?>
                                                <input type="hidden" name="status" value="replied">
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; padding: 0;" title="Mark as Replied">
                                                    <i class="fas fa-check" style="font-size: 11px;"></i>
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="status" value="read">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; padding: 0;" title="Mark as Read">
                                                    <i class="fas fa-undo" style="font-size: 11px;"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>

                                        <!-- Delete Form -->
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete inquiry #<?php echo $inq['id']; ?>?');">
                                            <input type="hidden" name="action" value="delete_inquiry">
                                            <input type="hidden" name="inquiry_id" value="<?php echo $inq['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; padding: 0;" title="Delete Inquiry">
                                                <i class="fas fa-trash-alt" style="font-size: 11px;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
    </div>
</div>

<!-- Modal: View Inquiry Details -->
<div class="modal fade" id="inquiryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-dark text-white rounded-top-4">
                <h5 class="modal-title fw-bold" id="modalTitle">
                    <i class="fas fa-envelope me-2 text-warning"></i>Inquiry Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Customer Name</label>
                        <h6 class="fw-bold text-dark fs-5 mb-0" id="modalCustomerName"></h6>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Received Date &amp; Time</label>
                        <span class="badge bg-light text-dark border p-2 fw-normal" id="modalDate"></span>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Email Address</label>
                        <a id="modalEmail" href="#" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                            <i class="fas fa-envelope me-1"></i><span></span>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase d-block mb-1">Phone / WhatsApp</label>
                        <a id="modalPhone" href="#" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">
                            <i class="fas fa-phone-alt me-1"></i><span></span>
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="text-muted small fw-bold text-uppercase d-block mb-1">Subject</label>
                    <div class="p-3 bg-light rounded-3 fw-bold text-dark" id="modalSubject"></div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase d-block mb-1">Message Content</label>
                    <div class="p-3 bg-light rounded-3 border text-dark leading-relaxed" id="modalMessage" style="white-space: pre-wrap; font-size: 0.95rem;"></div>
                </div>

                <!-- Modal Footer -->
                <div class="d-flex justify-content-end pt-3 border-top">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function openInquiryModal(inq) {
    document.getElementById('modalTitle').innerText = 'Inquiry #' + inq.id + ' Details';
    document.getElementById('modalCustomerName').innerText = inq.name;
    document.getElementById('modalDate').innerText = inq.created_at;

    var emailLink = document.getElementById('modalEmail');
    emailLink.href = 'mailto:' + inq.email;
    emailLink.querySelector('span').innerText = inq.email;

    var phoneLink = document.getElementById('modalPhone');
    if (inq.phone) {
        phoneLink.href = 'tel:' + inq.phone;
        phoneLink.querySelector('span').innerText = inq.phone;
        phoneLink.style.display = 'inline-block';
    } else {
        phoneLink.style.display = 'none';
    }

    document.getElementById('modalSubject').innerText = inq.subject ? inq.subject : 'General Inquiry';
    document.getElementById('modalMessage').innerText = inq.message;

    var bsModal = new bootstrap.Modal(document.getElementById('inquiryModal'));
    bsModal.show();
}

</script>

<?php include "../includes/footer.php"; ?>
