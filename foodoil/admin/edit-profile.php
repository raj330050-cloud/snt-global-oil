<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";

requireAdmin();

$page_title = "Edit Profile";
$user = getCurrentUser();

// Auto alter table if profile_image column does not exist
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) NULL AFTER phone");
} catch (PDOException $e) {
    // Column already exists
}

$success_msg = "";
$error_msg = "";

// Handle Photo Removal
if (isset($_POST['remove_photo'])) {
    if (!empty($user['profile_image']) && file_exists("../uploads/profiles/" . $user['profile_image'])) {
        @unlink("../uploads/profiles/" . $user['profile_image']);
    }
    $pdo->prepare("UPDATE users SET profile_image = NULL WHERE id = ?")->execute([$user['id']]);
    $user['profile_image'] = null;
    $success_msg = "Profile photo removed successfully.";
}

// Handle Profile Details & Photo Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');

    if (empty($full_name)) {
        $error_msg = "Full name is required.";
    } elseif (empty($email) || !validateEmail($email)) {
        $error_msg = "Please enter a valid email address.";
    } else {
        // Check if email belongs to another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $error_msg = "The email address is already in use by another user.";
        } else {
            $profile_image_name = $user['profile_image'] ?? null;

            // Handle Profile Photo Upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['profile_image'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ext, $allowed)) {
                    $error_msg = "Invalid image type. Allowed formats: JPG, JPEG, PNG, WEBP.";
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $error_msg = "Image file size must be less than 5MB.";
                } else {
                    $target_dir = "../uploads/profiles/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }

                    $new_filename = "profile_" . $user['id'] . "_" . time() . "." . $ext;
                    $target_file = $target_dir . $new_filename;

                    if (move_uploaded_file($file['tmp_name'], $target_file)) {
                        // Delete previous photo if exists
                        if (!empty($user['profile_image']) && file_exists($target_dir . $user['profile_image'])) {
                            @unlink($target_dir . $user['profile_image']);
                        }
                        $profile_image_name = $new_filename;
                    } else {
                        $error_msg = "Failed to save uploaded photo.";
                    }
                }
            }

            if (empty($error_msg)) {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, profile_image = ? WHERE id = ?");
                if ($stmt->execute([$full_name, $email, $phone, $profile_image_name, $user['id']])) {
                    $_SESSION['user_name'] = $full_name;
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;
                    $user['profile_image'] = $profile_image_name;
                    logActivity($user['id'], 'update_profile', 'Updated admin profile details & photo');
                    header("Location: profile.php?msg=updated");
                    exit();
                } else {
                    $error_msg = "Failed to update profile.";
                }
            }
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!password_verify($old_pass, $user['password'])) {
        $error_msg = "Current password is incorrect!";
    } elseif (strlen($new_pass) < 6) {
        $error_msg = "New password must be at least 6 characters.";
    } elseif ($new_pass !== $confirm) {
        $error_msg = "New passwords do not match.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed, $user['id']])) {
            $user['password'] = $hashed;
            logActivity($user['id'], 'change_password', 'Changed admin account password');
            header("Location: profile.php?msg=pass_updated");
            exit();
        } else {
            $error_msg = "Failed to update password.";
        }
    }
}

include "../includes/header.php";
include "../includes/sidebar.php";
?>

<!-- Alert Messages -->
<?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Header Title Bar with Back to Profile Button -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold m-0" style="color: #2c3e50;">
            <i class="fas fa-user-edit me-2" style="color: #2c3e50;"></i>Edit Admin Profile
        </h4>
        <small class="text-muted">Update your account credentials, photo, and personal details</small>
    </div>
    <div>
        <a href="profile.php" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-pill shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Back to Profile
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Profile Photo & Details Form -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold m-0 text-dark"><i class="fas fa-id-card me-2 text-primary"></i>Profile Information & Photo</h6>
                <span class="badge bg-light text-muted border"><i class="fas fa-lock me-1"></i>Administrator</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <!-- Profile Photo Selection Box -->
                    <div class="text-center mb-4 p-3 bg-light rounded-4 border">
                        <div class="position-relative d-inline-block mb-3">
                            <?php if (!empty($user['profile_image']) && file_exists("../uploads/profiles/" . $user['profile_image'])): ?>
                                <img id="avatar-preview" src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_image']); ?>" class="rounded-circle shadow border border-3 border-white" style="width: 110px; height: 110px; object-fit: cover;">
                            <?php else: ?>
                                <div id="avatar-fallback" class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center shadow mx-auto" style="width: 110px; height: 110px; font-size: 45px; font-weight: 800;">
                                    <?php echo strtoupper(substr($user['full_name'] ?? $user['username'] ?? 'A', 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="form-label fw-bold text-dark d-block"><i class="fas fa-camera me-1 text-primary"></i>Upload Profile Photo</label>
                            <input type="file" name="profile_image" id="profile_image_input" class="form-control form-control-sm mx-auto" style="max-width: 340px;" accept="image/png, image/jpeg, image/jpg, image/webp">
                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Supported formats: JPG, JPEG, PNG, WEBP (Max 5MB)</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-secondary">Username <small class="text-muted">(Read-only)</small></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-at text-muted"></i></span>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-secondary">Role</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-shield-alt text-muted"></i></span>
                                <input type="text" class="form-control bg-light text-capitalize" value="<?php echo htmlspecialchars($user['role'] ?? 'admin'); ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-phone text-muted"></i></span>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Enter phone number">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-3">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                        <a href="profile.php" class="btn btn-light border fw-bold px-4 py-2 rounded-3">Cancel</a>
                    </div>
                </form>

                <?php if (!empty($user['profile_image'])): ?>
                    <form method="POST" action="" class="mt-2">
                        <button type="submit" name="remove_photo" value="1" class="btn btn-sm btn-link text-danger text-decoration-none p-0">
                            <i class="fas fa-trash-alt me-1"></i>Remove Current Photo
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Change Password -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold m-0 text-dark"><i class="fas fa-key me-2 text-warning"></i>Change Password</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                            <input type="password" name="old_password" class="form-control" required placeholder="Enter current password">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key text-muted"></i></span>
                            <input type="password" name="new_password" class="form-control" minlength="6" required placeholder="Min 6 characters">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-check-double text-muted"></i></span>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required placeholder="Re-enter new password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning text-dark fw-bold w-100 py-2 rounded-3">
                        <i class="fas fa-shield-alt me-2"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profile_image_input')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(evt) {
            let img = document.getElementById('avatar-preview');
            const fallback = document.getElementById('avatar-fallback');
            if (!img) {
                img = document.createElement('img');
                img.id = 'avatar-preview';
                img.className = 'rounded-circle shadow border border-3 border-white';
                img.style.width = '110px';
                img.style.height = '110px';
                img.style.objectFit = 'cover';
                if (fallback) {
                    fallback.replaceWith(img);
                }
            }
            img.src = evt.target.result;
        }
        reader.readAsDataURL(file);
    }
});
</script>

</div> <!-- End .main-content -->

<?php include "../includes/footer.php"; ?>
