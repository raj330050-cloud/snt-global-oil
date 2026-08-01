<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'config/functions.php';
require_once 'config/auth.php';

// Redirect if user is already logged in
if (isLoggedIn()) {
    $redirect = $_SESSION['user_role'] == 'admin' ? 'admin/dashboard.php' : 'user/billing.php';
    header('Location: ' . $redirect);
    exit();
}

$contact_success = false;
$contact_error = '';

// Handle Contact Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $c_name    = sanitize($_POST['name'] ?? '');
    $c_email   = sanitize($_POST['email'] ?? '');
    $c_phone   = sanitize($_POST['phone'] ?? '');
    $c_subject = sanitize($_POST['subject'] ?? '');
    $c_message = sanitize($_POST['message'] ?? '');

    if (empty($c_name) || empty($c_email) || empty($c_message)) {
        $contact_error = 'Please fill in all required contact fields.';
    } else {
        try {
            // Auto-create inquiries table if missing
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

            $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$c_name, $c_email, $c_phone, $c_subject, $c_message])) {
                $contact_success = true;
            } else {
                $contact_error = 'Failed to submit inquiry. Please try again.';
            }
        } catch (PDOException $e) {
            $contact_error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Oil Co. - Premium Quality Cooking & Industrial Oils</title>

    <!-- Google Search Console Verification -->
    <?php if (defined('GOOGLE_SITE_VERIFICATION') && !empty(GOOGLE_SITE_VERIFICATION)): ?>
        <meta name="google-site-verification" content="<?= htmlspecialchars(GOOGLE_SITE_VERIFICATION) ?>">
    <?php endif; ?>

    <!-- Google Analytics / Console Tag (gtag.js) -->
    <?php if (defined('GOOGLE_ANALYTICS_ID') && !empty(GOOGLE_ANALYTICS_ID)): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars(GOOGLE_ANALYTICS_ID) ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?= htmlspecialchars(GOOGLE_ANALYTICS_ID) ?>');
        </script>
    <?php endif; ?>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom Theme CSS & Theme JS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/theme.js"></script>

    <style>
        /* Landing page keeps its own font identity — override Poppins from style.css */
        body { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        h1, h2, h3, h4, .brand-font { font-family: 'Playfair Display', Georgia, serif !important; }

        /* Smooth Scroll */
        html { scroll-behavior: smooth; }

        /* Navbar Styling */
        .landing-navbar {
            background-color: var(--navbar-bg, #ffffff);
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: background-color 0.3s;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #1b2838 0%, #0d1520 100%);
            color: #ffffff;
            padding: 100px 0 80px;
            position: relative;
            overflow: hidden;
        }

        .hero-badge {
            background: rgba(184, 134, 11, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(184, 134, 11, 0.3);
            color: #b8860b;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 0.88rem;
            font-weight: 600;
        }

        /* Section Titles */
        .section-title-badge {
            background: rgba(184, 134, 11, 0.1);
            color: #b8860b;
            font-weight: 700;
            padding: 6px 16px;
            border-radius: 20px;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }

        /* Product Cards */
        .product-card {
            border-radius: 18px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(184,134,11,0.15);
        }

        .product-img-box {
            height: 180px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 64px;
        }

        /* ── Unique "Why Choose Us" Luxury Design System ─────────────────── */
        .unique-why-us-section {
            background: linear-gradient(135deg, #0b1320 0%, #152238 50%, #0d1726 100%) !important;
            position: relative;
            overflow: hidden;
            color: #ffffff;
        }
        .unique-why-us-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -20%;
            width: 140%;
            height: 200%;
            background: radial-gradient(circle at 50% 30%, rgba(184, 134, 11, 0.14) 0%, transparent 65%);
            pointer-events: none;
        }
        .unique-section-badge {
            background: rgba(184, 134, 11, 0.15) !important;
            border: 1px solid rgba(184, 134, 11, 0.35) !important;
            color: #d4af37 !important;
            padding: 6px 18px !important;
            border-radius: 50px !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            letter-spacing: 1.5px !important;
            text-transform: uppercase !important;
            box-shadow: 0 4px 15px rgba(184, 134, 11, 0.1);
        }
        .unique-section-title {
            font-family: 'Playfair Display', Georgia, serif !important;
            font-size: 2.3rem !important;
            font-weight: 800 !important;
            color: #ffffff !important;
            letter-spacing: -0.5px;
        }
        .unique-section-desc {
            color: #94a3b8 !important;
            font-size: 1rem !important;
            max-width: 600px;
            margin: 0 auto;
        }
        .unique-feature-card {
            background: rgba(255, 255, 255, 0.035) !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.09) !important;
            border-radius: 24px !important;
            position: relative;
            overflow: hidden;
            transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
            z-index: 1;
        }
        .unique-feature-card:hover {
            transform: translateY(-10px) scale(1.02) !important;
            border-color: rgba(184, 134, 11, 0.45) !important;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45), 0 0 30px rgba(184, 134, 11, 0.15) !important;
            background: rgba(255, 255, 255, 0.065) !important;
        }
        .unique-icon-box {
            width: 68px;
            height: 68px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #ffffff;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }
        .unique-feature-card:hover .unique-icon-box {
            transform: scale(1.12) rotate(4deg);
        }
        .unique-icon-blue {
            background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%) !important;
            box-shadow: 0 8px 25px rgba(0, 114, 255, 0.35);
        }
        .unique-icon-green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important;
            box-shadow: 0 8px 25px rgba(56, 239, 125, 0.35);
        }
        .unique-icon-gold {
            background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%) !important;
            box-shadow: 0 8px 25px rgba(247, 151, 30, 0.35);
            color: #111827 !important;
        }
        .unique-icon-red {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%) !important;
            box-shadow: 0 8px 25px rgba(255, 65, 108, 0.35);
        }
        .unique-card-title {
            font-size: 1.15rem !important;
            font-weight: 700 !important;
            color: #ffffff !important;
            letter-spacing: 0.2px;
        }
        .unique-card-text {
            color: #94a3b8 !important;
            font-size: 0.9rem !important;
            line-height: 1.6 !important;
            margin: 0;
        }

        /* ── Unique "Our Premium Edible Oils" Luxury Design System ─────────────────── */
        .unique-products-section {
            background: linear-gradient(180deg, #fbf9f4 0%, #f4eee2 100%);
            position: relative;
            overflow: hidden;
            padding: 90px 0;
            transition: background-color 0.3s ease;
        }

        html[data-theme="dark"] .unique-products-section,
        [data-theme="dark"] .unique-products-section {
            background: linear-gradient(180deg, #09101c 0%, #111a2e 100%) !important;
        }

        .unique-products-section::before {
            content: '';
            position: absolute;
            top: -10%;
            left: 50%;
            transform: translateX(-50%);
            width: 120%;
            height: 120%;
            background: radial-gradient(circle at 50% 20%, rgba(184, 134, 11, 0.12) 0%, transparent 65%);
            pointer-events: none;
        }

        .unique-prod-section-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.5rem;
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.5px;
        }

        html[data-theme="dark"] .unique-prod-section-title,
        [data-theme="dark"] .unique-prod-section-title {
            color: #ffffff !important;
        }

        .unique-prod-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(184, 134, 11, 0.22);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        }

        html[data-theme="dark"] .unique-prod-card,
        [data-theme="dark"] .unique-prod-card {
            background: rgba(21, 32, 46, 0.85) !important;
            border-color: rgba(184, 134, 11, 0.25) !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .unique-prod-card:hover {
            transform: translateY(-10px) scale(1.015);
            border-color: rgba(184, 134, 11, 0.65) !important;
            box-shadow: 0 20px 45px rgba(184, 134, 11, 0.2), 0 0 35px rgba(184, 134, 11, 0.12) !important;
        }

        .unique-prod-img-box {
            position: relative;
            height: 220px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(253, 249, 240, 0.95) 0%, rgba(245, 235, 215, 0.5) 100%);
            border-bottom: 1px solid rgba(184, 134, 11, 0.12);
            overflow: hidden;
        }

        html[data-theme="dark"] .unique-prod-img-box,
        [data-theme="dark"] .unique-prod-img-box {
            background: linear-gradient(135deg, rgba(11, 19, 32, 0.85) 0%, rgba(26, 39, 58, 0.6) 100%) !important;
            border-bottom-color: rgba(184, 134, 11, 0.2) !important;
        }

        .unique-full-prod-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .unique-prod-card:hover .unique-full-prod-img {
            transform: scale(1.08);
        }

        .unique-prod-aura {
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            filter: blur(28px);
            opacity: 0.45;
            transition: transform 0.5s ease, opacity 0.5s ease;
        }

        .unique-prod-card:hover .unique-prod-aura {
            transform: scale(1.35);
            opacity: 0.75;
        }

        .unique-prod-icon-circle {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: #ffffff;
            border: 2px solid rgba(184, 134, 11, 0.35);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
            transition: transform 0.4s ease, box-shadow 0.4s ease, border-color 0.4s ease;
        }

        html[data-theme="dark"] .unique-prod-icon-circle,
        [data-theme="dark"] .unique-prod-icon-circle {
            background: #0f172a !important;
            border-color: rgba(184, 134, 11, 0.5) !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
        }

        .unique-prod-card:hover .unique-prod-icon-circle {
            transform: scale(1.12) rotate(6deg);
            border-color: #d4af37 !important;
            box-shadow: 0 15px 35px rgba(184, 134, 11, 0.35);
        }

        .unique-prod-seal {
            position: absolute;
            top: 14px;
            right: 14px;
            background: linear-gradient(135deg, #b8860b 0%, #d4af37 100%);
            color: #111827;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            box-shadow: 0 4px 12px rgba(184, 134, 11, 0.3);
            z-index: 3;
        }

        .unique-prod-badge-gold {
            background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);
            color: #111827 !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .unique-prod-badge-emerald {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: #042f1a !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .unique-prod-badge-ruby {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            color: #ffffff !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .unique-prod-badge-amber {
            background: linear-gradient(135deg, #e65c00 0%, #F9D423 100%);
            color: #111827 !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .unique-prod-badge-copper {
            background: linear-gradient(135deg, #8A2387 0%, #E94057 50%, #F27121 100%);
            color: #ffffff !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .unique-prod-badge-teal {
            background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%);
            color: #ffffff !important;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.78rem;
        }

        .unique-spec-pill {
            display: inline-flex;
            align-items: center;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            background: rgba(184, 134, 11, 0.08);
            border: 1px solid rgba(184, 134, 11, 0.2);
            color: #8c6707;
        }

        html[data-theme="dark"] .unique-spec-pill,
        [data-theme="dark"] .unique-spec-pill {
            background: rgba(212, 175, 55, 0.12) !important;
            border-color: rgba(212, 175, 55, 0.25) !important;
            color: #d4af37 !important;
        }

        .unique-size-tag {
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            background: rgba(0, 0, 0, 0.04);
            padding: 4px 10px;
            border-radius: 8px;
        }

        html[data-theme="dark"] .unique-size-tag,
        [data-theme="dark"] .unique-size-tag {
            background: rgba(255, 255, 255, 0.06) !important;
            color: #94a3b8 !important;
        }

        .unique-prod-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 700;
            font-size: 1.35rem;
            color: #111827;
            transition: color 0.3s ease;
        }

        html[data-theme="dark"] .unique-prod-title,
        [data-theme="dark"] .unique-prod-title {
            color: #ffffff !important;
        }

        .unique-prod-card:hover .unique-prod-title {
            color: #b8860b;
        }

        html[data-theme="dark"] .unique-prod-card:hover .unique-prod-title {
            color: #d4af37 !important;
        }

        .btn-luxury-enquire {
            background: linear-gradient(135deg, #b8860b 0%, #d4af37 100%);
            color: #111827 !important;
            font-weight: 800;
            border: none;
            border-radius: 50px;
            padding: 11px 24px;
            transition: all 0.35s ease;
            box-shadow: 0 4px 15px rgba(184, 134, 11, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            text-decoration: none;
        }

        .btn-luxury-enquire:hover {
            background: linear-gradient(135deg, #d4af37 0%, #fef08a 100%);
            box-shadow: 0 8px 25px rgba(184, 134, 11, 0.45);
            transform: translateY(-2px);
            color: #000000 !important;
        }
    </style>
</head>
<body>

    <!-- Sticky Navigation Bar -->
    <nav class="navbar navbar-expand-lg sticky-top landing-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="fas fa-oil-can fs-3" style="color: #b8860b;"></i>
                <div class="d-flex flex-column">
                    <span class="fw-bold fs-4 m-0 lh-1" style="font-family: 'Playfair Display', Georgia, serif; color: #111827;">SNT Global Oil</span>
                    <small style="font-size: 9px; font-weight: 800; letter-spacing: 2px; color: #b8860b; text-transform: uppercase;">PREMIUM EDIBLE OILS</small>
                </div>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <i class="fas fa-bars"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 fw-bold">
                    <li class="nav-item"><a class="nav-link px-3" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#about">About Us</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#products">Our Products</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#why-us">Why Choose Us</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#contact">Contact Us</a></li>
                </ul>

                <!-- TOP RIGHT CORNER ACTIONS: Theme Toggle & Login Button -->
                <div class="d-flex align-items-center gap-2">
                    <!-- Dark / Light Mode Toggle -->
                    <button id="theme-toggle-btn" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-bold me-1" onclick="toggleTheme()" type="button">
                        <i class="fas fa-moon me-1" id="theme-icon"></i> <span id="theme-text">Dark Mode</span>
                    </button>

                    <!-- Login Button placed at Right Corner -->
                    <a href="login.php" class="btn btn-warning text-dark fw-bold rounded-pill px-4 py-2 shadow-sm">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="hero-badge mb-3 d-inline-block">
                        <i class="fas fa-award me-2"></i>100% Pure & Certified Food Oils
                    </span>
                    <h1 class="display-4 fw-extrabold mb-3" style="line-height: 1.2;">
                        Pure Cooking Oils for Healthy & Flavorful Meals
                    </h1>
                    <p class="lead text-white-50 mb-4 fs-6">
                        SNT Global Oil is a trusted refinery and distributor of high-grade edible oils. We supply refined sunflower oil, cold-pressed groundnut oil, mustard oil, and commercial cooking oils across India.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#products" class="btn btn-warning text-dark fw-bold px-4 py-3 rounded-pill shadow-sm">
                            <i class="fas fa-oil-can me-2"></i>Explore Products
                        </a>
                        <a href="#contact" class="btn btn-outline-light fw-bold px-4 py-3 rounded-pill">
                            <i class="fas fa-envelope me-2"></i>Contact Sales
                        </a>
                    </div>
                </div>

                <div class="col-lg-6 text-center">
                    <div class="position-relative">
                        <div class="p-5 rounded-4 bg-white bg-opacity-10 border border-light border-opacity-25 shadow-lg">
                            <div class="row g-4 text-center">
                                <div class="col-6">
                                    <div class="p-4 bg-dark bg-opacity-50 rounded-3 border border-light border-opacity-10">
                                        <i class="fas fa-check-circle fa-2x text-warning mb-2"></i>
                                        <h3 class="fw-bold m-0 text-white">100%</h3>
                                        <small class="text-white-50">Pure & Refined</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-4 bg-dark bg-opacity-50 rounded-3 border border-light border-opacity-10">
                                        <i class="fas fa-users fa-2x text-warning mb-2"></i>
                                        <h3 class="fw-bold m-0 text-white">50,000+</h3>
                                        <small class="text-white-50">Happy Customers</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-4 bg-dark bg-opacity-50 rounded-3 border border-light border-opacity-10">
                                        <i class="fas fa-certificate fa-2x text-warning mb-2"></i>
                                        <h3 class="fw-bold m-0 text-white">ISO 9001</h3>
                                        <small class="text-white-50">Quality Certified</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-4 bg-dark bg-opacity-50 rounded-3 border border-light border-opacity-10">
                                        <i class="fas fa-truck fa-2x text-warning mb-2"></i>
                                        <h3 class="fw-bold m-0 text-white">24/7</h3>
                                        <small class="text-white-50">Bulk Distribution</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section id="about" class="py-5">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="p-4 rounded-4 bg-light border shadow-sm">
                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-industry me-2"></i>Our Heritage & Mission</h5>
                        <p class="text-muted">
                            Founded with a commitment to health and purity, <strong>Food Oil Co.</strong> has grown into a leading manufacturer and wholesaler of premium edible cooking oils.
                        </p>
                        <p class="text-muted mb-0">
                            We utilize state-of-the-art cold-pressing and modern refining technology in stainless-steel facilities. Every drop of oil undergoes strict quality control to maintain natural nutrients, rich taste, and safety standards.
                        </p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <span class="section-title-badge mb-2 d-inline-block">About Food Oil Co.</span>
                    <h2 class="fw-bold mb-3">Delivering Health & Freshness to Every Kitchen</h2>
                    <p class="text-muted mb-4">
                        Whether you are a household consumer, a restaurant owner, or a large industrial food manufacturer, we provide tailored edible oil solutions in pouches, cans, tins, and commercial bulk barrels.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success fs-4 me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Cold-Pressed Oils</h6>
                                    <small class="text-muted">Retaining natural aromas & nutrient contents.</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success fs-4 me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Advanced Refining</h6>
                                    <small class="text-muted">High heat stability for deep frying.</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success fs-4 me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Hygienic Packaging</h6>
                                    <small class="text-muted">Leak-proof sealed containers & tins.</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success fs-4 me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Wholesale Rates</h6>
                                    <small class="text-muted">Direct factory pricing for bulk buyers.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Catalog Preview Section - Dynamic Dashboard Oils & Luxury Styling -->
    <?php
    // Fetch active products from the database (managed inside Admin Dashboard)
    $db_products = [];
    try {
        $stmt_landing = $pdo->query("SELECT p.*, c.category_name, b.brand_name 
                                     FROM products p 
                                     LEFT JOIN categories c ON p.category_id = c.id 
                                     LEFT JOIN brands b ON p.brand_id = b.id 
                                     WHERE p.status = 'active' 
                                     ORDER BY p.id DESC");
        $db_products = $stmt_landing->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $db_products = [];
    }
    ?>

    <section id="products" class="unique-products-section">
        <div class="container position-relative z-1">
            <div class="text-center max-w-700 mx-auto mb-5">
                <span class="unique-section-badge mb-3 d-inline-flex align-items-center gap-2">
                    <i class="fas fa-crown me-1"></i> EXCLUSIVE PRODUCT RANGE
                </span>
                <h2 class="unique-prod-section-title mb-3">Our Premium Edible Oils</h2>
                <p class="text-muted fs-6">High-grade edible oils refined and cold-pressed with uncompromising purity standards for homes, hotels, and commercial bulk buyers.</p>
            </div>

            <div class="row g-4">
                <?php if (!empty($db_products)): ?>
                    <?php foreach ($db_products as $index => $p): 
                        // Resolve image path if uploaded in admin
                        $img_path = '';
                        if (function_exists('getProductImagePath')) {
                            $raw_img = getProductImagePath($p['id']);
                            if (!empty($raw_img)) {
                                // Strip leading ../ for root level index.php
                                $img_path = preg_replace('/^\.\.\//', '', $raw_img);
                            }
                        }
                        
                        // Palette & Icon variants based on index or category name
                        $badge_classes = ['unique-prod-badge-gold', 'unique-prod-badge-emerald', 'unique-prod-badge-ruby', 'unique-prod-badge-amber', 'unique-prod-badge-copper', 'unique-prod-badge-teal'];
                        $aura_gradients = [
                            'radial-gradient(circle, rgba(255, 215, 0, 0.6), transparent)',
                            'radial-gradient(circle, rgba(56, 239, 125, 0.6), transparent)',
                            'radial-gradient(circle, rgba(255, 65, 108, 0.6), transparent)',
                            'radial-gradient(circle, rgba(247, 151, 30, 0.6), transparent)',
                            'radial-gradient(circle, rgba(233, 64, 87, 0.6), transparent)',
                            'radial-gradient(circle, rgba(0, 198, 255, 0.6), transparent)'
                        ];
                        
                        $variant = $index % 6;
                        $badge_cls = $badge_classes[$variant];
                        $aura_style = $aura_gradients[$variant];
                        
                        $cat_name = !empty($p['category_name']) ? $p['category_name'] : (!empty($p['oil_type']) ? $p['oil_type'] : 'Edible Oil');
                        $brand_name = !empty($p['brand_name']) ? $p['brand_name'] : '';
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="unique-prod-card">
                            <div class="unique-prod-img-box">
                                <div class="unique-prod-aura" style="background: <?= $aura_style ?>;"></div>
                                <?php if (!empty($img_path) && file_exists(explode('?', $img_path)[0])): ?>
                                    <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($p['product_name']) ?>" class="unique-full-prod-img">
                                <?php else: ?>
                                    <div class="unique-prod-icon-circle">
                                        <!-- Category-matched vector emblem fallback -->
                                        <?php if (stripos($cat_name, 'sunflower') !== false): ?>
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="5" fill="#F59E0B"/><path d="M12 2L13.5 5H10.5L12 2Z" fill="#FBBF24"/><path d="M12 22L13.5 19H10.5L12 22Z" fill="#FBBF24"/><path d="M2 12L5 13.5V10.5L2 12Z" fill="#FBBF24"/><path d="M22 12L19 13.5V10.5L22 12Z" fill="#FBBF24"/></svg>
                                        <?php elseif (stripos($cat_name, 'mustard') !== false): ?>
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><path d="M12 2C8.5 2 6 5.5 6 9.5C6 14.5 12 22 12 22C12 22 18 14.5 18 9.5C18 5.5 15.5 2 12 2Z" fill="#EF4444" fill-opacity="0.25" stroke="#EF4444" stroke-width="2"/><circle cx="12" cy="9.5" r="3.5" fill="#EF4444"/></svg>
                                        <?php elseif (stripos($cat_name, 'groundnut') !== false || stripos($cat_name, 'peanut') !== false): ?>
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><path d="M12 21C16.9706 21 21 16.9706 21 12C21 7 12 3 12 3C12 3 3 7 3 12C3 16.9706 7.02944 21 12 21Z" fill="#10B981" fill-opacity="0.25" stroke="#10B981" stroke-width="2"/><path d="M12 17C14.2091 17 16 15.2091 16 13C16 10.8 12 7.5 12 7.5C12 7.5 8 10.8 8 13C8 15.2091 9.79086 17 12 17Z" fill="#10B981"/></svg>
                                        <?php elseif (stripos($cat_name, 'coconut') !== false): ?>
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#0EA5E9" fill-opacity="0.2" stroke="#0EA5E9" stroke-width="2"/><path d="M12 7C9.23858 7 7 9.23858 7 12C7 14.7614 9.23858 17 17 14.7614 17 12" stroke="#0EA5E9" stroke-width="2" stroke-linecap="round"/></svg>
                                        <?php else: ?>
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><path d="M12 21C16.9706 21 21 16.9706 21 12C21 7 12 3 12 3C12 3 3 7 3 12C3 16.9706 7.02944 21 12 21Z" fill="#D4AF37" fill-opacity="0.25" stroke="#D4AF37" stroke-width="2"/><circle cx="12" cy="13" r="3" fill="#D4AF37"/></svg>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="<?= $badge_cls ?>"><i class="fas fa-oil-can me-1"></i><?= htmlspecialchars($cat_name) ?></span>
                                    <span class="unique-size-tag"><i class="fas fa-box-open me-1"></i><?= htmlspecialchars($p['unit'] ?: 'Litre') ?></span>
                                </div>
                                <h4 class="unique-prod-title mb-1"><?= htmlspecialchars($p['product_name']) ?></h4>
                                <?php if (!empty($brand_name)): ?>
                                    <small class="text-muted fw-bold mb-2 d-block"><i class="fas fa-copyright me-1 text-warning"></i><?= htmlspecialchars($brand_name) ?></small>
                                <?php endif; ?>
                                <p class="text-muted small mb-3 flex-grow-1"><?= htmlspecialchars($p['description'] ?: 'High quality edible oil refined and cold-pressed with strict purity standards.') ?></p>
                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="unique-spec-pill"><i class="fas fa-check-circle text-success me-1"></i>100% Pure &amp; Refined</span>
                                    <span class="unique-spec-pill"><i class="fas fa-shield-alt text-primary me-1"></i>Quality Certified</span>
                                </div>
                                <div class="mt-auto pt-3 border-top border-opacity-10">
                                    <a href="#contact" class="btn-luxury-enquire">
                                        <i class="fas fa-paper-plane me-1"></i>Enquire Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback if database is empty -->
                    <!-- Product 1: Sunflower Oil -->
                    <div class="col-lg-4 col-md-6">
                        <div class="unique-prod-card">
                            <div class="unique-prod-img-box">
                                <div class="unique-prod-aura" style="background: radial-gradient(circle, rgba(255, 215, 0, 0.6), transparent);"></div>
                                <div class="unique-prod-icon-circle">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="5" fill="#F59E0B"/><path d="M12 2L13.5 5H10.5L12 2Z" fill="#FBBF24"/><path d="M12 22L13.5 19H10.5L12 22Z" fill="#FBBF24"/><path d="M2 12L5 13.5V10.5L2 12Z" fill="#FBBF24"/><path d="M22 12L19 13.5V10.5L22 12Z" fill="#FBBF24"/><path d="M4.93 4.93L7.76 6.88L5.64 9L4.93 4.93Z" fill="#F59E0B"/><path d="M19.07 19.07L16.24 17.12L18.36 15L19.07 19.07Z" fill="#F59E0B"/><path d="M4.93 19.07L6.88 16.24L9 18.36L4.93 19.07Z" fill="#F59E0B"/><path d="M19.07 4.93L17.12 7.76L15 5.64L19.07 4.93Z" fill="#F59E0B"/></svg>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="unique-prod-badge-gold"><i class="fas fa-filter me-1"></i>Refined Oil</span>
                                    <span class="unique-size-tag"><i class="fas fa-box-open me-1"></i>1L / 5L / 15L Tin</span>
                                </div>
                                <h4 class="unique-prod-title mb-2">Refined Sunflower Oil</h4>
                                <p class="text-muted small mb-3 flex-grow-1">Light, crystal-clear &amp; odorless cooking oil enriched with Vitamin E. Ideal for healthy daily cooking and deep frying.</p>
                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="unique-spec-pill"><i class="fas fa-leaf text-success me-1"></i>Vitamin E Rich</span>
                                    <span class="unique-spec-pill"><i class="fas fa-heart text-danger me-1"></i>Zero Trans Fat</span>
                                    <span class="unique-spec-pill"><i class="fas fa-fire text-warning me-1"></i>High Heat</span>
                                </div>
                                <div class="mt-auto pt-3 border-top border-opacity-10">
                                    <a href="#contact" class="btn-luxury-enquire">
                                        <i class="fas fa-paper-plane me-1"></i>Enquire Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Product 2: Groundnut Oil -->
                    <div class="col-lg-4 col-md-6">
                        <div class="unique-prod-card">
                            <div class="unique-prod-img-box">
                                <div class="unique-prod-aura" style="background: radial-gradient(circle, rgba(56, 239, 125, 0.6), transparent);"></div>
                                <div class="unique-prod-icon-circle">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><path d="M12 21C16.9706 21 21 16.9706 21 12C21 7 12 3 12 3C12 3 3 7 3 12C3 16.9706 7.02944 21 12 21Z" fill="#10B981" fill-opacity="0.25" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 17C14.2091 17 16 15.2091 16 13C16 10.8 12 7.5 12 7.5C12 7.5 8 10.8 8 13C8 15.2091 9.79086 17 12 17Z" fill="#10B981"/></svg>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="unique-prod-badge-emerald"><i class="fas fa-check-circle me-1"></i>100% Pure</span>
                                    <span class="unique-size-tag"><i class="fas fa-box-open me-1"></i>1L / 5L / 15L Tin</span>
                                </div>
                                <h4 class="unique-prod-title mb-2">Pure Groundnut Oil</h4>
                                <p class="text-muted small mb-3 flex-grow-1">Traditional cold-pressed groundnut oil retaining authentic nutty aroma, natural antioxidants, and high smoke point.</p>
                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="unique-spec-pill"><i class="fas fa-mortar-pestle text-success me-1"></i>Ghani Extraction</span>
                                    <span class="unique-spec-pill"><i class="fas fa-fire text-warning me-1"></i>High Smoke Point</span>
                                    <span class="unique-spec-pill"><i class="fas fa-apple-alt text-primary me-1"></i>Unrefined Purity</span>
                                </div>
                                <div class="mt-auto pt-3 border-top border-opacity-10">
                                    <a href="#contact" class="btn-luxury-enquire">
                                        <i class="fas fa-paper-plane me-1"></i>Enquire Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Product 3: Mustard Oil -->
                    <div class="col-lg-4 col-md-6">
                        <div class="unique-prod-card">
                            <div class="unique-prod-img-box">
                                <div class="unique-prod-aura" style="background: radial-gradient(circle, rgba(255, 65, 108, 0.6), transparent);"></div>
                                <div class="unique-prod-icon-circle">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none"><path d="M12 2C8.5 2 6 5.5 6 9.5C6 14.5 12 22 12 22C12 22 18 14.5 18 9.5C18 5.5 15.5 2 12 2Z" fill="#EF4444" fill-opacity="0.25" stroke="#EF4444" stroke-width="2"/><circle cx="12" cy="9.5" r="3.5" fill="#EF4444"/></svg>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="unique-prod-badge-ruby"><i class="fas fa-fire me-1"></i>Pungent Flavor</span>
                                    <span class="unique-size-tag"><i class="fas fa-box-open me-1"></i>1L / 5L Can</span>
                                </div>
                                <h4 class="unique-prod-title mb-2">Mustard Oil (Kachi Ghani)</h4>
                                <p class="text-muted small mb-3 flex-grow-1">Pungent and authentic cold-pressed mustard oil rich in Omega-3 fatty acids, ideal for traditional Indian recipes.</p>
                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="unique-spec-pill"><i class="fas fa-bolt text-warning me-1"></i>Strong Pungency</span>
                                    <span class="unique-spec-pill"><i class="fas fa-heartbeat text-danger me-1"></i>Omega-3 Rich</span>
                                    <span class="unique-spec-pill"><i class="fas fa-shield-alt text-success me-1"></i>Antibacterial</span>
                                </div>
                                <div class="mt-auto pt-3 border-top border-opacity-10">
                                    <a href="#contact" class="btn-luxury-enquire">
                                        <i class="fas fa-paper-plane me-1"></i>Enquire Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section - Unique Luxury Styling -->
    <section id="why-us" class="unique-why-us-section py-5">
        <div class="container py-5">
            <div class="text-center max-w-700 mx-auto mb-5">
                <span class="unique-section-badge mb-3 d-inline-flex align-items-center gap-2">
                    <i class="fas fa-crown me-1"></i> WHY SNT GLOBAL OIL
                </span>
                <h2 class="unique-section-title mb-3">Unmatched Purity &amp; Reliability</h2>
                <p class="unique-section-desc">We build long-term relationships through quality assurance and transparent business operations.</p>
            </div>

            <div class="row g-4">
                <!-- Card 1 -->
                <div class="col-lg-3 col-md-6">
                    <div class="unique-feature-card h-100 p-4 d-flex flex-column text-center">
                        <div class="unique-icon-box unique-icon-blue mx-auto mb-4">
                            <i class="fas fa-flask"></i>
                        </div>
                        <h5 class="unique-card-title mb-2">Lab Tested Quality</h5>
                        <p class="unique-card-text">Every batch is tested for FFA, Iodine Value, and zero chemical additives.</p>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="col-lg-3 col-md-6">
                    <div class="unique-feature-card h-100 p-4 d-flex flex-column text-center">
                        <div class="unique-icon-box unique-icon-green mx-auto mb-4">
                            <i class="fas fa-tags"></i>
                        </div>
                        <h5 class="unique-card-title mb-2">Competitive Pricing</h5>
                        <p class="unique-card-text">Direct factory pricing for retail shops, hotels, and bulk buyers.</p>
                    </div>
                </div>

                <!-- Card 3 -->
                <div class="col-lg-3 col-md-6">
                    <div class="unique-feature-card h-100 p-4 d-flex flex-column text-center">
                        <div class="unique-icon-box unique-icon-gold mx-auto mb-4">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <h5 class="unique-card-title mb-2">On-Time Logistics</h5>
                        <p class="unique-card-text">Dedicated fleet for quick delivery across commercial hubs.</p>
                    </div>
                </div>

                <!-- Card 4 -->
                <div class="col-lg-3 col-md-6">
                    <div class="unique-feature-card h-100 p-4 d-flex flex-column text-center">
                        <div class="unique-icon-box unique-icon-red mx-auto mb-4">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h5 class="unique-card-title mb-2">Digital Billing Portal</h5>
                        <p class="unique-card-text">Instant online GST invoice generation and account tracking.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Information & Inquiry Form Section -->
    <?php
    // Fetch company settings for invoice address & phone number display
    $company_info = [
        'company_name' => 'SNT GLOBAL OIL',
        'phone'        => '8220381729',
        'address'      => '2/34B-62A, Boominathan Nagar, Near Thaluk Offc, Poonamapalayam, Manachanallur(tk), Trichy(dt), 621009',
        'email'        => 'info@sntglobaloil.com',
        'gst_no'       => '33DTSPS4883M1ZK'
    ];

    try {
        $cStmt_landing = $pdo->query("SELECT * FROM company_settings LIMIT 1");
        $cRow_landing = $cStmt_landing->fetch(PDO::FETCH_ASSOC);
        if ($cRow_landing) {
            if (!empty($cRow_landing['company_name'])) $company_info['company_name'] = $cRow_landing['company_name'];
            if (!empty($cRow_landing['phone']))        $company_info['phone']        = $cRow_landing['phone'];
            if (!empty($cRow_landing['address']))      $company_info['address']      = $cRow_landing['address'];
            if (!empty($cRow_landing['email']))        $company_info['email']        = $cRow_landing['email'];
            if (!empty($cRow_landing['gst_no']))       $company_info['gst_no']       = $cRow_landing['gst_no'];
        }
    } catch (PDOException $e) {}
    ?>

    <section id="contact" class="py-5">
        <div class="container py-4">
            <div class="text-center max-w-700 mx-auto mb-5">
                <span class="unique-section-badge mb-2 d-inline-block">Get In Touch</span>
                <h2 class="fw-bold mb-2 display-6" style="font-family: 'Playfair Display', serif;">Contact Information</h2>
                <p class="text-muted fs-6">Have questions or want to place a bulk oil order? Reach out to our team today.</p>
            </div>

            <?php if ($contact_success): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4 shadow-sm p-3">
                    <i class="fas fa-check-circle me-2 fs-5"></i> Thank you! Your message has been sent successfully. Our team will contact you shortly.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($contact_error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 mb-4 shadow-sm p-3">
                    <i class="fas fa-exclamation-triangle me-2 fs-5"></i> <?php echo $contact_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4 align-items-stretch">
                <!-- Left Column: Simple & Elegant Contact Info (Synced with Invoice Details) -->
                <div class="col-lg-5">
                    <div class="p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <span class="unique-section-badge mb-3 d-inline-flex align-items-center gap-2">
                                <i class="fas fa-headset me-1"></i> DIRECT HELPLINE
                            </span>
                            <h3 class="fw-bold mb-4" style="font-family: 'Playfair Display', Georgia, serif; color: var(--text-primary); font-size: 2rem;">Let's Build Great Business Together</h3>

                            <!-- Contact Details List with Dynamic Invoice Address & Phone -->
                            <div class="d-flex flex-column gap-4 my-4">
                                <!-- Invoice Factory & Head Office Address -->
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 42px; height: 42px; background: rgba(184, 134, 11, 0.1); border: 1px solid rgba(184, 134, 11, 0.3); color: #b8860b; font-size: 16px;">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 fs-6" style="color: var(--text-primary);">Factory &amp; Head Office</h6>
                                        <small class="text-muted d-block leading-relaxed" style="font-size: 0.88rem;"><?= htmlspecialchars($company_info['address']) ?></small>
                                    </div>
                                </div>

                                <!-- Invoice Phone Number -->
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 42px; height: 42px; background: rgba(184, 134, 11, 0.1); border: 1px solid rgba(184, 134, 11, 0.3); color: #b8860b; font-size: 16px;">
                                        <i class="fas fa-phone-alt"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 fs-6" style="color: var(--text-primary);">Phone &amp; WhatsApp</h6>
                                        <small class="text-muted d-block" style="font-size: 0.88rem;">+91 <?= htmlspecialchars($company_info['phone']) ?></small>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 42px; height: 42px; background: rgba(184, 134, 11, 0.1); border: 1px solid rgba(184, 134, 11, 0.3); color: #b8860b; font-size: 16px;">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 fs-6" style="color: var(--text-primary);">Email Enquiries</h6>
                                        <small class="text-muted d-block" style="font-size: 0.88rem;"><?= htmlspecialchars($company_info['email'] ?: 'info@sntglobaloil.com') ?></small>
                                    </div>
                                </div>

                                <!-- Operating Hours -->
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 42px; height: 42px; background: rgba(184, 134, 11, 0.1); border: 1px solid rgba(184, 134, 11, 0.3); color: #b8860b; font-size: 16px;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 fs-6" style="color: var(--text-primary);">Operating Hours</h6>
                                        <small class="text-muted d-block" style="font-size: 0.88rem;">Mon - Sat: 8:00 AM - 8:00 PM (Sun Closed)</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top border-opacity-10 text-muted small">
                            <i class="fas fa-shield-alt text-warning me-1"></i> Verified Business Operations &bull; Immediate Response
                        </div>
                    </div>
                </div>

                <!-- Right Column: Spacious Luxury Contact Inquiry Form -->
                <div class="col-lg-7">
                    <div class="card border-0 rounded-4 p-4 p-md-5 h-100" style="background: var(--card-bg, #ffffff); border: 1px solid var(--border-color, #e2e8f0) !important; box-shadow: 0 10px 30px rgba(0,0,0,0.04);">
                        <h4 class="fw-bold mb-4" style="font-family: 'Playfair Display', serif; color: var(--text-primary);"><i class="fas fa-paper-plane me-2 text-warning"></i>Send Us an Inquiry</h4>
                        <form method="POST" action="#contact">
                            <input type="hidden" name="submit_contact" value="1">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-primary);">Your Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control rounded-3 p-3" placeholder="Enter your full name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-primary);">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control rounded-3 p-3" placeholder="name@example.com" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-primary);">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control rounded-3 p-3" placeholder="10-digit mobile number">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small" style="color: var(--text-primary);">Subject</label>
                                    <input type="text" name="subject" class="form-control rounded-3 p-3" placeholder="Bulk enquiry / General question">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold small" style="color: var(--text-primary);">Message / Quantity Required <span class="text-danger">*</span></label>
                                <textarea name="message" rows="4" class="form-control rounded-3 p-3" placeholder="Type your query or bulk oil requirements here..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-dark btn-lg rounded-pill px-5 fw-bold shadow-sm w-100 py-3" style="background: linear-gradient(135deg, #b8860b 0%, #8c6707 100%); border: none; font-size: 15px;">
                                <i class="fas fa-paper-plane me-2"></i> Submit Inquiry Now
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <div class="mb-3">
                <h5 class="fw-bold text-white" style="font-family: 'Playfair Display', Georgia, serif;"><i class="fas fa-oil-can text-warning me-2"></i>SNT Global Oil</h5>
                <small class="text-white-50">Pure Quality Edible Oils & Digital Billing Management</small>
            </div>
            <hr class="border-secondary opacity-50">
            <div class="d-flex justify-content-between align-items-center flex-wrap small text-white-50">
                <span>&copy; <?php echo date('Y'); ?> SNT Global Oil. All Rights Reserved.</span>
                <div>
                    <a href="#home" class="text-white-50 text-decoration-none"><i class="fas fa-arrow-up me-1"></i>Back to Top</a>
                </div>
            </div>
        </div>
    </footer>



    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>