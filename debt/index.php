<?php
// Trang cũ: chuyển về debt.php, giữ nguyên bộ lọc
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: debt.php' . ($qs !== '' ? '?' . $qs : ''), true, 301);
exit;
