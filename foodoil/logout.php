<?php
session_start();

// Log logout activity
if (isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    $stmt = $pdo->prepare("UPDATE login_history SET logout_time = NOW() WHERE user_id = ? AND logout_time IS NULL ORDER BY login_time DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, 'logout', 'User logged out')");
    $stmt->execute([$_SESSION['user_id']]);
}

// Clear all session data
$_SESSION = array();

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Delete remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 86400 * 30, '/');
}

header('Location: login.php');
exit();
?>