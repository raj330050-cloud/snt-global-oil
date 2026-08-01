<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'config/functions.php';
require_once 'config/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $redirect = $_SESSION['user_role'] == 'admin' ? 'admin/dashboard.php' : 'user/billing.php';
    header('Location: ' . $redirect);
    exit();
}

$error = '';
$success = '';

// 1. Handle Standard Username Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username_input = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username_input) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        // Query user by Username (or Email as fallback)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username_input, $username_input]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            if ($user['is_active'] == 0) {
                $error = 'Access Denied: Your account is pending admin approval or has been denied access.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];

                
                if ($remember) {
                    $token = generateRandomString(50);
                    setcookie('remember_token', $token, time() + 86400 * 30, '/');
                    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $stmt->execute([$token, $user['id']]);
                }
                
                logActivity($user['id'], 'login', 'User logged in via Username');
                logLogin($user['id'], $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $_SERVER['HTTP_USER_AGENT'] ?? '');
                updateLastLogin($user['id']);
                
                $redirect = $user['role'] == 'admin' ? 'admin/dashboard.php' : 'user/billing.php';
                header('Location: ' . $redirect);
                exit();
            }
        } else {
            $error = 'Invalid username or password';
        }
    }
}

// 2. Handle Continue with Google Email Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['google_email'])) {
    $google_email = sanitize($_POST['google_email']);
    
    if (!empty($google_email)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$google_email]);
        $user = $stmt->fetch();
        
        if ($user) {
            if ($user['is_active'] == 0) {
                $error = 'Access Denied: Your account is pending admin approval or has been denied access.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                
                logActivity($user['id'], 'login', 'User logged in via Google Email');
                logLogin($user['id'], $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $_SERVER['HTTP_USER_AGENT'] ?? '');
                updateLastLogin($user['id']);
                
                $redirect = $user['role'] == 'admin' ? 'admin/dashboard.php' : 'user/billing.php';
                header('Location: ' . $redirect);
                exit();
            }
        } else {
            $error = 'No account found registered with Google Email: ' . htmlspecialchars($google_email);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Food Oil Company</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/theme.js"></script>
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
        .login-container {
            background: var(--card-bg, #ffffff) !important;
            color: var(--text-primary, #111827) !important;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 440px;
            position: relative;
            border: 1px solid var(--border-color, #e2e8f0) !important;
        }
        .login-container .logo {
            text-align: center;
            margin-bottom: 25px;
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
        .btn-login {
            background: linear-gradient(135deg, #00b97c 0%, #059669 100%);
            border: none;
            border-radius: 50px;
            padding: 12px;
            color: #fff;
            font-weight: 700;
            width: 100%;
            box-shadow: 0 4px 14px rgba(0, 185, 124, 0.25);
        }
        .btn-login:hover {
            transform: translateY(-2px);
            color: #fff;
            opacity: 0.96;
        }
        .btn-google {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 50px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s;
        }
        .btn-google:hover {
            background: #f8fafc;
            border-color: #b8860b;
        }
    </style>
</head>
<body>

    <!-- Header Actions (Home & Theme Toggle) -->
    <div class="position-absolute top-0 end-0 p-3 d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="theme-toggle-btn" onclick="toggleTheme()">
            <i class="fas fa-moon me-1" id="theme-icon"></i> <span id="theme-text">Dark Mode</span>
        </button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="fas fa-home me-1"></i> Home
        </a>
    </div>

    <div class="login-container shadow-lg">
        <div class="logo">
            <div style="color: #b8860b; font-size: 32px;" class="mb-1"><i class="fas fa-oil-can"></i></div>
            <h2 class="fw-bold" style="font-family: 'Playfair Display', Georgia, serif; color: #111827;">SNT Global Oil</h2>
            <small style="font-size: 11px; font-weight: 800; letter-spacing: 2px; color: #b8860b; text-transform: uppercase; display: block; margin-top: 2px;">BILLING PORTAL</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-3">
                <i class="fas fa-exclamation-circle me-1"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3">
                <i class="fas fa-check-circle me-1"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Username / Password Login Form -->
        <form method="POST" action="">
            <input type="hidden" name="login" value="1">
            <div class="mb-3">
                <label class="form-label fw-bold small text-uppercase">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Enter username" required autocomplete="username">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold small text-uppercase">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Enter password" required autocomplete="current-password">
                    <span class="input-group-text bg-light toggle-password" style="cursor: pointer;" data-target="loginPassword">
                        <i class="fas fa-eye text-muted"></i>
                    </span>
                </div>
            </div>
            
            <!-- Removed remember me and forgot password -->

            <button type="submit" class="btn btn-login mb-3">
                <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </button>
        </form>

        <div class="text-center my-3 position-relative">
            <hr>
            <span class="position-absolute top-50 start-50 translate-middle px-3 bg-white text-muted small">OR</span>
        </div>

        <!-- Google Email Quick Login -->
        <form method="POST" action="" id="googleForm">
            <input type="hidden" name="google_email" id="googleEmailInput">
            <button type="button" class="btn btn-google" onclick="promptGoogleEmail()">
                <i class="fab fa-google text-danger fs-5"></i> Continue with Google
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="small text-muted mb-0">Don't have an account? <a href="register.php" class="text-primary fw-bold text-decoration-none">Create Account</a></p>
        </div>
    </div>

<script>
function promptGoogleEmail() {
    Swal.fire({
        title: 'Continue with Google',
        text: 'Enter your registered Google Email address to login:',
        input: 'email',
        inputPlaceholder: 'user@gmail.com',
        showCancelButton: true,
        confirmButtonText: 'Sign In',
        confirmButtonColor: '#2c3e50',
        inputValidator: (value) => {
            if (!value) {
                return 'Please enter a valid email address!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            document.getElementById('googleEmailInput').value = result.value;
            document.getElementById('googleForm').submit();
        }
    });
}
</script>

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
