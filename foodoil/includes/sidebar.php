<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['user_role'] ?? '';
$is_admin = ($user_role === 'admin');
$in_user_dir = (strpos($_SERVER['PHP_SELF'], '/user/') !== false);

// Link prefixes
$user_path  = $in_user_dir ? '' : '../user/';
$admin_path = $in_user_dir ? '../admin/' : '';
?>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<nav class="sidebar" id="sidebar">
    <button class="sidebar-close-btn" onclick="toggleSidebar()" aria-label="Close sidebar">&times;</button>
    <div class="sidebar-brand text-center py-3">
        <div style="color: #b8860b; font-size: 24px;" class="mb-1"><i class="fas fa-oil-can"></i></div>
        <h5 style="font-family: 'Playfair Display', Georgia, serif; color: #ffffff; font-weight: 700; margin: 0; font-size: 19px;">SNT Global Oil</h5>
        <small style="font-size: 9px; font-weight: 800; letter-spacing: 2px; color: #b8860b; text-transform: uppercase; display: block; margin-top: 2px;">BILLING PORTAL</small>
    </div>
    
    <ul class="nav flex-column">
        <?php if ($is_admin): ?>
            <!-- Admin Navigation -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>dashboard.php">
                    <i class="fas fa-home"></i> Overview
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center justify-content-between <?php echo $current_page == 'enquiries.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>enquiries.php">
                    <span><i class="fas fa-envelope-open-text me-2"></i> Enquiries</span>
                    <?php
                    $unread_inquiries_count = 0;
                    try {
                        $unread_inquiries_count = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
                    } catch (Exception $e) {}
                    if ($unread_inquiries_count > 0):
                    ?>
                        <span class="badge bg-warning text-dark rounded-pill fw-bold ms-2" style="font-size: 10px;"><?php echo $unread_inquiries_count; ?> NEW</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'stock.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>stock.php">
                    <i class="fas fa-warehouse"></i> Stock Management
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'add-product.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>add-product.php">
                    <i class="fas fa-plus-circle"></i> Add Product
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'billing.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>billing.php">
                    <i class="fas fa-file-invoice"></i> Billing
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>users.php">
                    <i class="fas fa-users-cog"></i> Manage Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['profile.php', 'edit-profile.php']) ? 'active' : ''; ?>" href="<?php echo $admin_path; ?>profile.php">
                    <i class="fas fa-user-circle"></i> Profile
                </a>
            </li>
        <?php else: ?>
            <!-- User Navigation -->
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'billing.php' ? 'active' : ''; ?>" href="<?php echo $user_path; ?>billing.php">
                    <i class="fas fa-file-invoice"></i> My Billing
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'new-bill.php' ? 'active' : ''; ?>" href="<?php echo $user_path; ?>new-bill.php">
                    <i class="fas fa-plus-circle"></i> Create New Bill
                </a>
            </li>
        <?php endif; ?>
        
    </ul>
</nav>


<div class="main-content">
    <!-- Top Navbar Matching Screenshot -->
    <div class="top-navbar d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <button class="sidebar-toggle me-3" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="d-none d-md-flex flex-column">
                <span class="fw-bold fs-5" style="font-family: 'Playfair Display', Georgia, serif; color: #b8860b;"><?php echo $page_title ?? 'SNT Global Oil'; ?></span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Theme Toggle Moon Pill -->
            <button id="theme-toggle-btn" class="btn btn-sm btn-light border rounded-circle d-flex align-items-center justify-content-center shadow-sm" onclick="toggleTheme()" type="button" title="Toggle Theme" style="width: 38px; height: 38px; flex-shrink: 0;">
                <i class="fas fa-moon" id="theme-icon" style="color: #4b5563;"></i>
            </button>

            <!-- User Badge Pill -->
            <div class="user-badge-pill d-flex align-items-center gap-2">
                <i class="fas fa-user user-badge-icon" style="font-size: 13px;"></i>
                <span class="user-badge-name fw-bold" style="font-weight: 800; font-size: 12px; letter-spacing: 0.5px; text-transform: uppercase;">
                    <?php echo $is_admin ? 'ADMIN ACCESS' : 'STAFF ACCESS'; ?>
                </span>
            </div>

            <!-- Premium Logout Pill -->
            <a href="../logout.php"
               onclick="return confirm('Are you sure you want to logout?')"
               class="navbar-logout-pill d-flex align-items-center gap-2"
               title="Logout">
                <i class="fas fa-power-off" style="font-size: 12px;"></i>
                <span class="navbar-logout-text">Logout</span>
            </a>
        </div>
    </div>

    <style>
        .navbar-logout-pill {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff !important;
            border-radius: 50px;
            padding: 8px 18px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-decoration: none !important;
            text-transform: uppercase;
            border: none;
            box-shadow: 0 4px 14px rgba(239,68,68,0.35);
            transition: all 0.25s ease;
            flex-shrink: 0;
        }
        .navbar-logout-pill:hover {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            box-shadow: 0 6px 20px rgba(239,68,68,0.50);
            transform: translateY(-2px);
            color: #ffffff !important;
        }
        @media (max-width: 575.98px) {
            .navbar-logout-text { display: none; }
            .navbar-logout-pill { padding: 8px 11px; border-radius: 50%; width: 36px; height: 36px; justify-content: center; }
        }
    </style>