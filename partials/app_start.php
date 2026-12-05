<?php
/**
 * Khung giao diện chung của LIPRO: sidebar bên trái + thanh trên (tìm kiếm, thông báo, tài khoản).
 * Dùng ở MỌI trang trong ứng dụng:
 *
 *   $page_title = 'Tên trang';
 *   include '../partials/app_start.php';
 *   ... nội dung trang ...
 *   </div><!-- /#main-content -->     (đặt trước </body>)
 */
require_once __DIR__ . '/../config/helpers.php';
$page_title = $page_title ?? 'LIPRO';
?>
<link rel="stylesheet" href="/lipro/assets/css/layout.css?v=2">
<?php include __DIR__ . '/sidebar.php'; ?>
<div id="main-content">
<?php include __DIR__ . '/topbar.php'; ?>
