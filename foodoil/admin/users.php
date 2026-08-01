<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";

requireAdmin();

$page_title = "Manage Users";

// Handle Actions (POST)
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $current_admin_id = $_SESSION['user_id'] ?? 0;

    // 1. Toggle Allow / Deny status
    if ($action === 'toggle_status') {
        $target_id = intval($_POST['user_id'] ?? 0);
        $new_status = intval($_POST['status'] ?? 0);

        if ($target_id === $current_admin_id) {
            $error_msg = "You cannot deny access to your own active admin account!";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $target_id])) {
                $status_label = ($new_status == 1) ? "Allowed" : "Denied";
                logActivity($current_admin_id, "user_status_change", "Changed user ID {$target_id} status to {$status_label}");
                $success_msg = "User access status updated to <strong>{$status_label}</strong> successfully.";
            } else {
                $error_msg = "Failed to update user status.";
            }
        }
    }

    // 2. Change Role (Make Admin / Make User)
    if ($action === 'change_role') {
        $target_id = intval($_POST['user_id'] ?? 0);
        $new_role = ($_POST['new_role'] === 'admin') ? 'admin' : 'user';

        if ($target_id === $current_admin_id) {
            $error_msg = "You cannot change your own admin role!";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            if ($stmt->execute([$new_role, $target_id])) {
                logActivity($current_admin_id, "user_role_change", "Changed user ID {$target_id} role to {$new_role}");
                $success_msg = "User role changed to <strong>" . ucfirst($new_role) . "</strong> successfully.";
            } else {
                $error_msg = "Failed to change user role.";
            }
        }
    }

    // 3. Delete User
    if ($action === 'delete_user') {
        $target_id = intval($_POST['user_id'] ?? 0);

        if ($target_id === $current_admin_id) {
            $error_msg = "You cannot delete your own account!";
        } else {
            try {
                // Disconnect or reassign foreign key references before user deletion
                $pdo->prepare("UPDATE customers SET created_by = NULL WHERE created_by = ?")->execute([$target_id]);
                $pdo->prepare("UPDATE products SET created_by = NULL WHERE created_by = ?")->execute([$target_id]);
                $pdo->prepare("UPDATE suppliers SET created_by = NULL WHERE created_by = ?")->execute([$target_id]);
                $pdo->prepare("UPDATE invoices SET created_by = NULL WHERE created_by = ?")->execute([$target_id]);
                $pdo->prepare("DELETE FROM login_history WHERE user_id = ?")->execute([$target_id]);
                $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?")->execute([$target_id]);

                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                if ($stmt->execute([$target_id])) {
                    logActivity($current_admin_id, "delete_user", "Deleted user ID {$target_id}");
                    $success_msg = "User deleted successfully.";
                } else {
                    $error_msg = "Failed to delete user.";
                }
            } catch (PDOException $e) {
                $error_msg = "Could not delete user: " . $e->getMessage();
            }
        }
    }

    // 4. Add User from Modal
    if ($action === 'add_user') {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $username  = sanitize($_POST['username'] ?? '');
        $email     = sanitize($_POST['email'] ?? '');
        $phone     = sanitize($_POST['phone'] ?? '');
        $password  = $_POST['password'] ?? '';
        $role      = ($_POST['role'] === 'admin') ? 'admin' : 'user';
        $is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

        if (empty($username)) {
            $username = strtolower(str_replace(' ', '_', $full_name)) . rand(100, 999);
        }

        if (empty($full_name) || empty($email) || empty($password)) {
            $error_msg = "Please fill in all required fields.";
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            if ($stmt->fetchColumn() > 0) {
                $error_msg = "Email or Username already exists!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role, is_active, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                if ($stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role, $is_active])) {
                    logActivity($current_admin_id, "add_user", "Created new user: {$username}");
                    $success_msg = "New user <strong>{$full_name}</strong> added successfully.";
                } else {
                    $error_msg = "Failed to create user.";
                }
            }
        }
    }
}

// Fetch Stats
$total_users  = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$admin_users  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$normal_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

// Fetch Users List
$search = sanitize($_GET['search'] ?? '');
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username LIKE ? OR full_name LIKE ? OR email LIKE ? ORDER BY id ASC");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
    $users = $stmt->fetchAll();
} else {
    $users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
}

include "../includes/header.php";
include "../includes/sidebar.php";
?>

<style>
/* Fixed Viewport Constraints matching Sidebar Theme */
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

/* Stat Cards matching reference image */
.stat-card-total {
    background: linear-gradient(135deg, #00A8FF 0%, #0072FF 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 24px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    transition: transform 0.2s ease-in-out;
}
.stat-card-admin {
    background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 24px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    transition: transform 0.2s ease-in-out;
}
.stat-card-normal {
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 24px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    transition: transform 0.2s ease-in-out;
}
.stat-card-total:hover, .stat-card-admin:hover, .stat-card-normal:hover {
    transform: translateY(-4px);
}
.stat-title {
    font-size: 0.88rem;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin-bottom: 8px;
    color: #ffffff;
}
.stat-value {
    font-size: 2.5rem;
    font-weight: 800;
    line-height: 1;
    color: #ffffff;
}

/* Table Card Container & Navy Header matching Sidebar Theme */
.user-table-card {
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color, #cbd5e1);
    background: var(--card-bg, #ffffff);
    overflow: hidden;
    margin-bottom: 20px;
}

.table-responsive-scroll {
    overflow-x: auto;
    overflow-y: auto;
    max-height: calc(100vh - 280px);
    width: 100%;
}

.user-table {
    min-width: 960px;
    width: 100%;
    margin-bottom: 0;
}
.user-table th, .user-table td {
    white-space: nowrap;
}

/* Table Header matching Sidebar Dark Navy Gradient Theme */
.table-navy-header th {
    position: sticky;
    top: 0;
    z-index: 10;
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%) !important;
    color: #ffffff !important;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    font-size: 0.8rem;
    padding: 12px 14px;
    border: none;
    box-shadow: none !important;
}
.user-table tbody tr {
    transition: background-color 0.15s ease;
}
.user-table tbody tr:hover {
    background-color: #f8fafc;
}
.user-table td {
    padding: 12px 16px;
    vertical-align: middle;
}

/* Add User Navy Button */
.btn-add-user-navy {
    background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
    color: #ffffff !important;
    border: none;
    border-radius: 8px;
    padding: 7px 16px;
    font-weight: 700;
    font-size: 13px;
    transition: transform 0.15s, opacity 0.15s;
    box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
}
.btn-add-user-navy:hover {
    transform: translateY(-2px);
    opacity: 0.95;
}

/* Role Badges */
.badge-admin {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%);
    color: #ffffff;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
}
.badge-user {
    background-color: #e0f2fe;
    color: #0369a1;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    border: 1px solid #bae6fd;
}

/* Status Badges */
.badge-allowed {
    background-color: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
    font-weight: 600;
    padding: 5px 12px;
    border-radius: 20px;
}
.badge-denied {
    background-color: #f8d7da;
    color: #842029;
    border: 1px solid #f5c2c7;
    font-weight: 600;
    padding: 5px 12px;
    border-radius: 20px;
}

.protected-pill {
    color: #888;
    font-weight: 500;
    font-size: 0.85rem;
}

.modal-header-navy {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%);
    color: #ffffff;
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

<!-- Stat Cards Row -->
<div class="row g-4 mb-4">
    <!-- Total Users -->
    <div class="col-md-4">
        <div class="stat-card-total d-flex justify-content-between align-items-center">
            <div>
                <div class="stat-title">
                    <i class="fas fa-users me-1"></i> TOTAL USERS
                </div>
                <div class="stat-value"><?php echo $total_users; ?></div>
            </div>
            <div>
                <i class="fas fa-users fa-3x text-white opacity-75"></i>
            </div>
        </div>
    </div>

    <!-- Admin Users -->
    <div class="col-md-4">
        <div class="stat-card-admin d-flex justify-content-between align-items-center">
            <div>
                <div class="stat-title text-white">
                    <i class="fas fa-user-shield me-1"></i> ADMIN USERS
                </div>
                <div class="stat-value text-white"><?php echo $admin_users; ?></div>
            </div>
            <div>
                <i class="fas fa-user-shield fa-3x text-white opacity-75"></i>
            </div>
        </div>
    </div>

    <!-- Normal Users -->
    <div class="col-md-4">
        <div class="stat-card-normal d-flex justify-content-between align-items-center">
            <div>
                <div class="stat-title">
                    <i class="fas fa-user me-1"></i> NORMAL USERS
                </div>
                <div class="stat-value"><?php echo $normal_users; ?></div>
            </div>
            <div>
                <i class="fas fa-user fa-3x text-white opacity-75"></i>
            </div>
        </div>
    </div>
</div>

<!-- Section Title and Action Bar -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold m-0" style="color: #2c3e50;"><i class="fas fa-users me-2"></i>All Users</h4>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex align-items-center me-2">
            <div class="input-group">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search user..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-search"></i></button>
                <?php if (!empty($search)): ?>
                    <a href="users.php" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
        <button class="btn btn-add-user-navy fw-bold" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus me-1"></i> Add New User
        </button>
    </div>
</div>

<!-- Users Table Container (Fixed Viewport with Sticky Navy Header & Responsive Scrolling) -->
<div class="card user-table-card shadow-sm">
    <div class="table-responsive-scroll">
        <table class="table user-table m-0 align-middle">
            <thead class="table-navy-header">
                <tr>
                    <th style="width: 50px; text-align: center;">#</th>
                    <th><i class="fas fa-user me-1"></i> USERNAME</th>
                    <th><i class="fas fa-user-shield me-1"></i> CURRENT ROLE</th>
                    <th><i class="fas fa-lock me-1"></i> ACCESS</th>
                    <th><i class="fas fa-user-check me-1"></i> ALLOW / DENY</th>
                    <th>CHANGE ROLE</th>
                    <th style="text-align: center;">DELETE</th>
                </tr>
            </thead>
        <tbody>
            <?php if (count($users) > 0): ?>
                <?php $index = 1; foreach ($users as $user): ?>
                    <?php 
                        $is_self = ($user['id'] == $_SESSION['user_id']); 
                        $is_allowed = ($user['is_active'] == 1);
                    ?>
                    <tr>
                        <td class="fw-bold text-muted text-center"><?php echo $index++; ?></td>
                        
                        <!-- Username -->
                        <td>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-user-circle fa-lg me-2 text-navy" style="color: #2c3e50;"></i>
                                <div>
                                    <span class="fw-bold text-dark d-block text-truncate" style="max-width: 180px;"><?php echo htmlspecialchars($user['username']); ?></span>
                                    <?php if (!empty($user['full_name']) && $user['full_name'] !== $user['username']): ?>
                                        <small class="text-muted text-truncate d-block" style="max-width: 180px;"><?php echo htmlspecialchars($user['full_name']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <!-- Current Role -->
                        <td>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge bg-dark text-white px-3 py-2 rounded-pill"><i class="fas fa-shield-alt me-1 text-warning"></i>Admin</span>
                            <?php else: ?>
                                <span class="badge bg-info text-white px-3 py-2 rounded-pill"><i class="fas fa-user me-1"></i>User</span>
                            <?php endif; ?>
                        </td>

                        <!-- Access -->
                        <td>
                            <span class="fw-bold text-secondary small">
                                <?php echo ($user['role'] === 'admin') ? 'All Pages' : 'Billing only'; ?>
                            </span>
                        </td>

                        <!-- Allow / Deny -->
                        <td>
                            <?php if ($is_self): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill fw-bold"><i class="fas fa-check-circle me-1"></i>Allowed</span>
                            <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if ($is_allowed): ?>
                                        <input type="hidden" name="status" value="0">
                                        <button type="submit" class="btn btn-sm btn-outline-success text-success border-success rounded-pill px-3 fw-bold" onclick="return confirm('Deny access for user <?php echo htmlspecialchars($user['username']); ?>?');" title="Click to Deny Access">
                                            <i class="fas fa-check-circle me-1"></i>Allowed
                                        </button>
                                    <?php else: ?>
                                        <input type="hidden" name="status" value="1">
                                        <button type="submit" class="btn btn-sm btn-outline-danger text-danger border-danger rounded-pill px-3 fw-bold" onclick="return confirm('Allow access for user <?php echo htmlspecialchars($user['username']); ?>?');" title="Click to Allow Access">
                                            <i class="fas fa-ban me-1"></i>Denied
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </td>

                        <!-- Change Role -->
                        <td>
                            <?php if ($is_self): ?>
                                <span class="badge bg-light text-muted border px-3 py-2 rounded-pill"><i class="fas fa-lock me-1"></i>Protected</span>
                            <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="change_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if ($user['role'] === 'user'): ?>
                                        <input type="hidden" name="new_role" value="admin">
                                        <button type="submit" class="btn btn-sm btn-warning text-dark px-3 fw-bold rounded-pill shadow-sm" onclick="return confirm('Promote user <?php echo htmlspecialchars($user['username']); ?> to Admin?');">
                                            <i class="fas fa-shield-alt me-1"></i>Make Admin
                                        </button>
                                    <?php else: ?>
                                        <input type="hidden" name="new_role" value="user">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary px-3 fw-bold rounded-pill" onclick="return confirm('Demote admin <?php echo htmlspecialchars($user['username']); ?> to User?');">
                                            <i class="fas fa-user me-1"></i>Make User
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </td>

                        <!-- Delete -->
                        <td class="text-center">
                            <?php if ($is_self): ?>
                                <span class="badge bg-light text-muted border px-3 py-2 rounded-pill"><i class="fas fa-lock me-1"></i>Protected</span>
                            <?php else: ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger px-3 fw-bold rounded-pill shadow-sm" onclick="return confirm('Are you sure you want to DELETE user \'<?php echo htmlspecialchars($user['username']); ?>\'? This action cannot be undone!');">
                                        <i class="fas fa-trash-alt me-1"></i>Delete
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-info-circle fa-2x mb-2 d-block"></i>
                            No users found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add New User -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header-navy">
                <h5 class="modal-title fw-bold" id="addUserModalLabel"><i class="fas fa-user-plus me-2"></i>Add New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_user">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="e.g. Mukesh Kumar" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="e.g. mukesh (Leave blank to auto-generate)">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="e.g. mukesh@gmail.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="e.g. 9876543210">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Enter secure password" required minlength="6">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Role</label>
                            <select name="role" class="form-select">
                                <option value="user" selected>Normal User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Access Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1" selected>Allowed</option>
                                <option value="0">Denied / Pending</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-add-user-navy fw-bold"><i class="fas fa-save me-1"></i>Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
