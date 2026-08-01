<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";

requireAdmin();

$page_title = "Admin Profile";
$user = getCurrentUser();

include "../includes/header.php";
include "../includes/sidebar.php";
?>

<!-- Alert Messages -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> Profile details updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'pass_updated'): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> Password changed successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Title Header with Edit Profile Button at Top Right Corner -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold m-0" style="color: #2c3e50;">
            <i class="fas fa-user-shield me-2" style="color: #2c3e50;"></i>Admin Profile Management
        </h4>
        <small class="text-muted">Manage your personal information and security settings</small>
    </div>
    <div>
        <a href="edit-profile.php" class="btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm">
            <i class="fas fa-user-edit me-2"></i>Edit Profile
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Admin Profile Card -->
    <div class="col-lg-5 col-md-6">
        <div class="card border-0 shadow-lg rounded-4 text-center p-4 mb-4" style="background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%); color: #ffffff;">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center">
                <?php if (!empty($user['profile_image']) && file_exists("../uploads/profiles/" . $user['profile_image'])): ?>
                    <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" class="rounded-circle shadow border border-3 border-white" style="width: 100px; height: 100px; object-fit: cover;">
                <?php else: ?>
                    <div class="rounded-circle bg-white text-dark shadow d-flex align-items-center justify-content-center" style="width: 95px; height: 95px; font-size: 40px; font-weight: 800;">
                        <?php echo strtoupper(substr($user['full_name'] ?? $user['username'] ?? 'A', 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
            <h4 class="fw-bold mb-1 text-white" style="color: #ffffff !important;"><?php echo htmlspecialchars($user['full_name'] ?? 'Administrator'); ?></h4>
            <p class="text-white-50 small mb-3">@<?php echo htmlspecialchars($user['username'] ?? 'admin'); ?></p>
            <div>
                <span class="badge bg-danger px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.8px; font-size: 11px;">
                    <i class="fas fa-shield-alt me-1"></i> SYSTEM ADMINISTRATOR
                </span>
            </div>
            
            <hr class="my-4 border-light opacity-25">
            
            <div class="px-2 text-start small">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-white-50"><i class="fas fa-envelope me-2"></i>Email:</span>
                    <strong class="text-white fs-6"><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-white-50"><i class="fas fa-phone me-2"></i>Phone:</span>
                    <strong class="text-white fs-6"><?php echo htmlspecialchars(!empty($user['phone']) ? $user['phone'] : 'N/A'); ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-white-50"><i class="fas fa-clock me-2"></i>Last Login:</span>
                    <strong class="text-white fs-6"><?php echo !empty($user['last_login']) ? date('d M Y, h:i A', strtotime($user['last_login'])) : 'N/A'; ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-white-50"><i class="fas fa-calendar-alt me-2"></i>Joined:</span>
                    <strong class="text-white fs-6"><?php echo !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : 'N/A'; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Account Security Status Card -->
    <div class="col-lg-7 col-md-6">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold m-0 text-dark"><i class="fas fa-shield-check me-2 text-success"></i>Account Security & Status</h6>
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill fw-bold">Active Account</span>
            </div>
            <div class="card-body p-4">
                <div class="row text-center g-3">
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-bold mb-1" style="font-size: 11px;">Access Level</small>
                            <span class="fw-bold text-dark fs-6">Full Admin</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-bold mb-1" style="font-size: 11px;">Security Status</small>
                            <span class="fw-bold text-success fs-6"><i class="fas fa-lock me-1"></i>Secured</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-bold mb-1" style="font-size: 11px;">Role</small>
                            <span class="fw-bold text-primary fs-6">Super Admin</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div> <!-- End .main-content -->

<?php include "../includes/footer.php"; ?>
