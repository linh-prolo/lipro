<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    $conn = getDBConnection();
    logActivity($conn, 'logout', 'auth', 'Đăng xuất');
    $conn->close();
}

// Xóa sạch phiên và cookie phiên
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header("Location: login.php");
exit();
