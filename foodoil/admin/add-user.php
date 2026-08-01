<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";

requireAdmin();

$page_title = "Add User";
$error_msg = "";
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            $error_msg = "Email or Username already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role, is_active, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            if ($stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role, $is_active])) {
                logActivity($_SESSION['user_id'], "add_user", "Created user: {$username}");
                header("Location: users.php?msg=added");
                exit();
            } else {
                $error_msg = "Failed to create user.";
            }
        }
    }
}

include "../includes/header.php";
?>

<div class="container-fluid">
    <div class="row">
        <?php include "../includes/sidebar.php"; ?>
        <div class="col-md-10 col-lg-10 main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold"><i class="fas fa-user-plus text-success me-2"></i>Add New User</h3>
                <a href="users.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back to Users</a>
            </div>

            <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" placeholder="e.g. Mukesh Kumar" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="e.g. mukesh (optional)">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" placeholder="e.g. mukesh@email.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" placeholder="e.g. 9876543210">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" placeholder="Min 6 characters" minlength="6" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Role</label>
                                <select name="role" class="form-select">
                                    <option value="user" selected>Normal User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Access Status</label>
                                <select name="is_active" class="form-select">
                                    <option value="1" selected>Allowed</option>
                                    <option value="0">Denied / Pending</option>
                                </select>
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-success px-4 fw-bold"><i class="fas fa-save me-1"></i>Create User</button>
                                <a href="users.php" class="btn btn-light px-4 ms-2">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
