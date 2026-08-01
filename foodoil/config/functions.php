<?php
// Helper functions

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Generate random string
function generateRandomString($length = 10) {
    return substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $length);
}

// Generate invoice number
function generateInvoiceNumber($prefix = 'INV') {
    global $pdo;
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(invoice_number, LENGTH('$prefix') + 1) AS UNSIGNED)) as max_num 
                         FROM invoices WHERE invoice_number LIKE '$prefix%'");
    $result = $stmt->fetch();
    $next_num = ($result['max_num'] ?? 0) + 1;
    return $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);
}

// Generate customer code
function generateCustomerCode() {
    global $pdo;
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(customer_code, 5) AS UNSIGNED)) as max_code FROM customers");
    $result = $stmt->fetch();
    $next_code = ($result['max_code'] ?? 0) + 1;
    return 'CUST' . str_pad($next_code, 3, '0', STR_PAD_LEFT);
}

// Generate supplier code
function generateSupplierCode() {
    global $pdo;
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(supplier_code, 4) AS UNSIGNED)) as max_code FROM suppliers");
    $result = $stmt->fetch();
    $next_code = ($result['max_code'] ?? 0) + 1;
    return 'SUP' . str_pad($next_code, 3, '0', STR_PAD_LEFT);
}

// Format currency
function formatCurrency($amount) {
    return (defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '₹') . ' ' . number_format($amount, 2);
}

// Format date
function formatDate($date) {
    if (empty($date)) return '-';
    return date(defined('DATE_FORMAT') ? DATE_FORMAT : 'd-m-Y', strtotime($date));
}

// Calculate GST
function calculateGST($amount, $gst_percentage) {
    return ($amount * $gst_percentage) / 100;
}

// Get product by ID
function getProduct($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Get customer by ID
function getCustomer($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Get user by ID
function getUser($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Update stock
function updateStock($product_id, $quantity, $type = 'deduct') {
    global $pdo;
    if ($type == 'deduct') {
        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
        return $stmt->execute([$quantity, $product_id, $quantity]);
    } else {
        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
        return $stmt->execute([$quantity, $product_id]);
    }
}

// Get low stock products
function getLowStockProducts() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE stock_quantity <= reorder_level AND status = 'active'");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Get today's sales
function getTodaySales() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM invoices WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Get month sales
function getMonthSales($month = null, $year = null) {
    global $pdo;
    $month = $month ?? date('m');
    $year = $year ?? date('Y');
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM invoices WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $stmt->execute([$month, $year]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Get year sales
function getYearSales($year = null) {
    global $pdo;
    $year = $year ?? date('Y');
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM invoices WHERE YEAR(created_at) = ?");
    $stmt->execute([$year]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Export to CSV
function exportToCSV($data, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array_keys($data[0] ?? []));
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}

// Generate QR Code (using Google Charts API)
function generateQRCode($data) {
    $size = '200x200';
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . '&data=' . urlencode($data);
}

// Validate GST number
function validateGST($gst) {
    // Basic GST validation - 15 characters alphanumeric
    return preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gst);
}

// Validate phone number
function validatePhone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Get product image URL/path with cache buster timestamp
function getProductImagePath($productId) {
    $dir = __DIR__ . '/../assets/images/products/';
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    
    foreach ($allowed_exts as $ext) {
        $filePath = $dir . $productId . '.' . $ext;
        if (file_exists($filePath)) {
            $mtime = filemtime($filePath);
            return '../assets/images/products/' . $productId . '.' . $ext . '?v=' . $mtime;
        }
    }
    
    $defaultPath = __DIR__ . '/../assets/images/oil_default.png';
    if (file_exists($defaultPath)) {
        return '../assets/images/oil_default.png';
    }
    
    return '';
}
?>