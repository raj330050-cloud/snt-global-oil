<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

// Require admin role
function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ../user/billing.php');
        exit();
    }
}

// Get current user
function getCurrentUser() {
    global $pdo;
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    return null;
}

// Log activity
function logActivity($user_id, $action, $description = '') {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $action, $description, $ip]);
}

// Log login attempt
function logLogin($user_id, $ip, $user_agent) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO login_history (user_id, ip_address, user_agent, login_time) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$user_id, $ip, $user_agent]);
}

// Update last login
function updateLastLogin($user_id) {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), last_ip = ? WHERE id = ?");
    $stmt->execute([$ip, $user_id]);
}

// Generate OTP
function generateOTP() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Send OTP email
function sendOTPEmail($email, $otp) {
    $subject = "OTP Verification - Food Oil Company";
    $message = "Your OTP for verification is: <strong>$otp</strong><br>
                This OTP is valid for 10 minutes.<br>
                If you didn't request this, please ignore this email.";
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . (defined('COMPANY_EMAIL') ? COMPANY_EMAIL : 'noreply@foodoil.com') . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

// Verify OTP
function verifyOTP($email, $otp) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND otp_code = ? AND otp_expiry > NOW()");
    $stmt->execute([$email, $otp]);
    return $stmt->fetch();
}
?>