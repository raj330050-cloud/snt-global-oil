<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'config/functions.php';
require_once 'config/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username   = sanitize($_POST['username'] ?? '');
    $email      = sanitize($_POST['email'] ?? '');
    $phone      = sanitize($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'user';

    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $error = 'Username must be 3-30 characters and contain only letters, numbers, or underscores';
    } elseif (!validateEmail($email)) {
        $error = 'Invalid email address';
    } elseif (!empty($phone) && !validatePhone($phone)) {
        $error = 'Invalid phone number (10 digits required)';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if username already taken
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username already taken. Please choose another.';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Email already registered';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Store username in both username and full_name columns
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role, is_active, email_verified)
                                       VALUES (?, ?, ?, ?, ?, ?, 0, 1)");
                if ($stmt->execute([$username, $email, $hashed_password, $username, $phone, $role])) {
                    $success = 'Account created successfully! Please wait for Admin approval before logging in.';
                } else {
                    $error = 'Failed to create account. Please try again.';
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Food Oil Company</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: var(--bg-main, #eef7fc) !important;
            color: var(--text-primary, #111827) !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-container {
            background: var(--card-bg, #ffffff) !important;
            color: var(--text-primary, #111827) !important;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 480px;
            border: 1px solid var(--border-color, #e2e8f0) !important;
        }
        .form-control {
            border-radius: 12px;
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
        }
        .form-control:focus {
            border-color: #b8860b;
            box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.2);
        }
        .btn-register {
            background: linear-gradient(135deg, #00b97c 0%, #059669 100%);
            border: none;
            border-radius: 50px;
            padding: 12px;
            color: #fff;
            font-weight: 700;
            width: 100%;
            transition: transform 0.2s;
            box-shadow: 0 4px 14px rgba(0, 185, 124, 0.25);
        }
        .btn-register:hover {
            transform: translateY(-2px);
            color: #fff;
            opacity: 0.96;
        }
        a { color: #b8860b; text-decoration: none; font-weight: 600; }
        a:hover { color: #8c6707; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="text-center mb-4">
            <div style="color: #b8860b; font-size: 32px;" class="mb-1"><i class="fas fa-oil-can"></i></div>
            <h2 class="fw-bold" style="font-family: 'Playfair Display', Georgia, serif; color: #111827;">SNT Global Oil</h2>
            <small style="font-size: 11px; font-weight: 800; letter-spacing: 2px; color: #b8860b; text-transform: uppercase; display: block; margin-top: 2px;">BILLING PORTAL</small>
        </div>
        
        <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-1"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'User Created Successfully!',
                    text: 'Your account has been created. Please wait for Admin approval (Allow) to log in.',
                    icon: 'success',
                    confirmButtonText: 'Go to Login',
                    confirmButtonColor: '#667eea'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'login.php';
                    }
                });
            });
        </script>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="Enter email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-control" placeholder="Enter 10-digit phone number" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" name="password" id="regPassword" class="form-control" placeholder="Min 6 characters" required minlength="6">
                    <span class="input-group-text bg-light toggle-password" style="cursor: pointer;" data-target="regPassword">
                        <i class="fas fa-eye text-muted"></i>
                    </span>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="regConfirmPassword" class="form-control" placeholder="Confirm password" required minlength="6">
                    <span class="input-group-text bg-light toggle-password" style="cursor: pointer;" data-target="regConfirmPassword">
                        <i class="fas fa-eye text-muted"></i>
                    </span>
                </div>
            </div>
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus me-1"></i> Register Account
            </button>
        </form>
        
        <div class="text-center mt-3">
            <p>Already have an account? <a href="login.php">Login Here</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.toggle-password').forEach(function(element) {
                element.addEventListener('click', function() {
                    var targetId = this.getAttribute('data-target');
                    var passwordInput = document.getElementById(targetId);
                    var icon = this.querySelector('i');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });
        });
    </script>
</body>
</html>