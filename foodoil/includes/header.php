<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Google Search Console Verification -->
    <?php if (defined('GOOGLE_SITE_VERIFICATION') && !empty(GOOGLE_SITE_VERIFICATION)): ?>
        <meta name="google-site-verification" content="<?php echo htmlspecialchars(GOOGLE_SITE_VERIFICATION); ?>">
    <?php endif; ?>

    <!-- Google Analytics / Console Tag (gtag.js) -->
    <?php if (defined('GOOGLE_ANALYTICS_ID') && !empty(GOOGLE_ANALYTICS_ID)): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo htmlspecialchars(GOOGLE_ANALYTICS_ID); ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo htmlspecialchars(GOOGLE_ANALYTICS_ID); ?>');
        </script>
    <?php endif; ?>

    <!-- Google Fonts: Poppins for UI text, Playfair Display for luxury Serif headers -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <?php
    $in_sub_dir = (strpos($_SERVER['PHP_SELF'], '/user/') !== false || strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
    $asset_path = $in_sub_dir ? '../assets/' : 'assets/';
    ?>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $asset_path; ?>css/style.css">
    <link rel="stylesheet" href="<?php echo $asset_path; ?>css/responsive.css">
    <link rel="stylesheet" href="<?php echo $asset_path; ?>dashboard.css">
    <!-- Theme JS -->
    <script src="<?php echo $asset_path; ?>js/theme.js"></script>
    
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #b8860b;
            --secondary-color: #00b97c;
            --bg-main: #eef7fc;
            --text-main: #111827;
            --text-muted: #64748b;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --navbar-bg: #ffffff;
            --table-header-bg: #f8fafc;
        }
        html[data-theme="dark"], [data-theme="dark"] {
            --bg-main: #0b1320;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --card-bg: #15202e;
            --card-border: #243447;
            --navbar-bg: #15202e;
            --table-header-bg: #0f172a;
        }
        html, body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-main) !important;
            color: var(--text-main) !important;
            min-height: 100vh;
            transition: background-color 0.25s ease, color 0.25s ease;
        }
        h1, h2, h3, h4, .brand-font, .serif-font {
            font-family: 'Playfair Display', Georgia, serif;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1b2838 0%, #0e1724 100%);
            padding-top: 0;
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            z-index: 1000;
            transition: transform 0.3s;
        }
        .sidebar-brand {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand h5 {
            color: #fff;
            margin: 0;
        }
        .sidebar-brand small {
            color: rgba(255,255,255,0.6);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 10px 20px;
            margin: 2px 10px;
            border-radius: 5px;
            transition: all 0.3s;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        .sidebar .nav-link .badge {
            float: right;
        }
        .sidebar .nav-item .collapse .nav-link {
            padding-left: 50px;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
            background: var(--bg-main) !important;
            color: var(--text-main) !important;
        }
        .top-navbar {
            background: var(--navbar-bg) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--card-border) !important;
            padding: 15px 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            margin-bottom: 20px;
            border-radius: 14px;
        }
        .stats-card {
            padding: 20px;
            border-radius: 10px;
            color: #fff;
            transition: transform 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .bg-primary-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-success-gradient { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .bg-warning-gradient { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .bg-info-gradient { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        /* Sidebar toggle base — visibility controlled by responsive.css */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
        }
        .card {
            background-color: var(--card-bg) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--card-border) !important;
            border-radius: 14px;
            box-shadow: 0 0 20px rgba(0,0,0,0.04);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-3px);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--card-border) !important;
            color: var(--text-main) !important;
            padding: 15px 20px;
        }
        .badge {
            padding: 5px 10px;
            font-weight: 500;
        }
        .datatable_filter {
            margin-bottom: 15px;
        }
        .table {
            color: var(--text-main) !important;
        }
        .table th {
            font-weight: 600;
            background-color: var(--table-header-bg) !important;
            color: var(--text-main) !important;
            border-bottom: 2px solid var(--card-border) !important;
        }
        .table td {
            color: var(--text-main) !important;
            border-color: var(--card-border) !important;
        }
    </style>
</head>
<body>