<?php
// ============================================================
// Application Configuration
// ============================================================

// App Settings
define('APP_NAME', 'SNT Global Oil');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/foodoil');

// Company Details
define('COMPANY_NAME', 'SNT Global Oil');
define('SITE_NAME', 'SNT Global Oil');
define('COMPANY_EMAIL', 'info@sntglobaloil.com');
define('COMPANY_PHONE', '8220381729');
define('COMPANY_ADDRESS', '2/34B-62A, Boominathan Nagar, Near Thaluk Offc, Poonamapalayam, Manachanallur(tk), Trichy(dt), 621009');
define('COMPANY_GST', '33DTSPS4883M1ZK');

// Currency & Locale
define('CURRENCY_SYMBOL', '₹');
define('DATE_FORMAT', 'd-m-Y');
define('TIMEZONE', 'Asia/Kolkata');

// Set timezone
date_default_timezone_set(TIMEZONE);

// GST Settings
define('DEFAULT_GST_RATE', 5);

// Pagination
define('RECORDS_PER_PAGE', 10);

// File Upload Settings
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Session Settings
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// Google Console & SEO Settings
define('GOOGLE_SITE_VERIFICATION', ''); // <-- Insert your Google Search Console Meta Verification Code here
define('GOOGLE_ANALYTICS_ID', '');     // <-- Insert your Google Analytics ID (e.g., G-XXXXXXXXXX) here

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
