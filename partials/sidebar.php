<?php
require_once __DIR__ . '/../config/helpers.php';

// Trang đang mở (để tô sáng menu)
$_sb_current = basename($_SERVER['PHP_SELF']);
$_sb_dir     = basename(dirname($_SERVER['PHP_SELF']));
$_sb_root    = ($_sb_dir === 'lipro' || $_sb_dir === '' || $_sb_dir === '.');

$_sb_pending = 0;
$unread_notif_count = 0;
if (!isSupplier()) {
    $_sb_pending        = lipro_db_count($conn ?? null, "SELECT COUNT(*) FROM shipments WHERE approval_status='pending_approval' AND deleted_at IS NULL");
    $unread_notif_count = lipro_db_count($conn ?? null, "SELECT COUNT(*) FROM notifications WHERE user_id=" . (int)($_SESSION['user_id'] ?? 0) . " AND is_read=0");
}

function _sb_active(bool $cond): string { return $cond ? 'active' : ''; }
?>
<!-- Sidebar overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div id="sidebar">
    <!-- Logo -->
    <div class="px-3 py-4 border-bottom" style="border-color:rgba(255,255,255,0.15)!important;">
        <a href="/lipro/dashboard.php" class="text-decoration-none d-flex align-items-center gap-2">
            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center"
                 style="width:38px;height:38px;min-width:38px;">
                <i class="bi bi-box-seam" style="color:var(--lipro-primary);font-size:1.2rem;"></i>
            </div>
            <div>
                <div class="text-white fw-bold" style="font-size:1rem;line-height:1.1;">LIPRO</div>
                <div style="color:rgba(255,255,255,0.6);font-size:.7rem;">LOGISTICS</div>
            </div>
        </a>
    </div>

    <!-- Menu -->
    <nav class="flex-grow-1 py-2">
        <?php if (!isSupplier()): ?>
        <a href="/lipro/dashboard.php" class="sidebar-link <?php echo _sb_active($_sb_current === 'dashboard.php'); ?>">
            <i class="bi bi-speedometer2"></i> Trang chủ
        </a>
        <a href="/lipro/customers/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'customers'); ?>">
            <i class="bi bi-people"></i> Khách hàng
        </a>
        <a href="/lipro/quotations/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'quotations'); ?>">
            <i class="bi bi-file-earmark-text"></i> Báo giá
        </a>
        <?php endif; ?>

        <a href="/lipro/shipments/index.php" class="sidebar-link <?php echo _sb_active(in_array($_sb_dir, ['shipments','shipment_costs','shipment_sells'], true)); ?>">
            <i class="bi bi-box"></i> Lô hàng
            <?php if ($_sb_pending > 0): ?>
            <span class="badge bg-warning text-dark ms-auto"><?php echo $_sb_pending; ?></span>
            <?php endif; ?>
        </a>

        <?php if (!isSupplier()): ?>
        <a href="/lipro/debt/debt.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'debt'); ?>">
            <i class="bi bi-cash-coin"></i> Công nợ khách hàng
        </a>
        <a href="/lipro/suppliers/supplier_payable.php" class="sidebar-link <?php echo _sb_active($_sb_current === 'supplier_payable.php'); ?>">
            <i class="bi bi-wallet2"></i> Công nợ NCC
        </a>
        <a href="/lipro/suppliers/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'suppliers' && $_sb_current !== 'supplier_payable.php'); ?>">
            <i class="bi bi-truck"></i> Nhà cung cấp
        </a>

        <div class="sidebar-section-title mt-2">Phân tích</div>
        <a href="/lipro/notifications/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'notifications'); ?>">
            <i class="bi bi-bell"></i> Thông báo
            <?php if ($unread_notif_count > 0): ?>
            <span class="badge bg-danger ms-auto"><?php echo $unread_notif_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="/lipro/reports/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'reports'); ?>">
            <i class="bi bi-bar-chart-line"></i> Báo cáo
        </a>
        <a href="/lipro/exchange_rates/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'exchange_rates'); ?>">
            <i class="bi bi-currency-exchange"></i> Tỷ giá
        </a>

        <?php if (isAdmin()): ?>
        <div class="sidebar-section-title mt-2">Quản trị</div>
        <a href="/lipro/accounts/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'accounts' && $_sb_current !== 'profile.php'); ?>">
            <i class="bi bi-person-badge"></i> Tài khoản
        </a>
        <a href="/lipro/cost_codes/index.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'cost_codes'); ?>">
            <i class="bi bi-tag"></i> Mã chi phí
        </a>
        <a href="/lipro/logs/activity.php" class="sidebar-link <?php echo _sb_active($_sb_dir === 'logs'); ?>">
            <i class="bi bi-journal-text"></i> Nhật ký hoạt động
        </a>
        <?php endif; ?>
        <?php endif; /* !isSupplier */ ?>
    </nav>

    <!-- Tài khoản ở dưới cùng -->
    <div class="px-3 py-3 border-top" style="border-color:rgba(255,255,255,0.15)!important;">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="rounded-circle bg-white d-flex align-items-center justify-content-center fw-bold"
                 style="width:34px;height:34px;min-width:34px;font-size:.9rem;color:var(--lipro-primary);">
                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'U', 0, 1))); ?>
            </div>
            <div style="min-width:0;">
                <div class="text-white fw-semibold text-truncate" style="font-size:.85rem;">
                    <?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>
                </div>
                <?php if (isAdmin()): ?>
                    <span class="badge bg-danger" style="font-size:.65rem;">Admin</span>
                <?php elseif (isSupplier()): ?>
                    <span class="badge bg-warning text-dark" style="font-size:.65rem;">NCC</span>
                <?php else: ?>
                    <span class="badge bg-secondary" style="font-size:.65rem;">Nhân viên</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="/lipro/accounts/profile.php" class="btn btn-sm btn-outline-light flex-grow-1" style="font-size:.78rem;">
                <i class="bi bi-person-gear"></i> Hồ sơ
            </a>
            <a href="/lipro/logout.php" class="btn btn-sm btn-outline-light" style="font-size:.78rem;" title="Đăng xuất">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var KEY = 'lipro_sidebar_hidden';

    function isDesktop() { return window.innerWidth >= 992; }
    function setHidden(h) {
        document.body.classList.toggle('sidebar-hidden', h);
        try { localStorage.setItem(KEY, h ? '1' : '0'); } catch (e) {}
    }
    // Khôi phục lựa chọn của người dùng (chỉ áp dụng cho màn hình rộng)
    try { if (isDesktop() && localStorage.getItem(KEY) === '1') document.body.classList.add('sidebar-hidden'); } catch (e) {}

    // Nút ☰ nằm ở thanh trên (topbar) — gắn sự kiện sau khi trang tải xong
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('#sidebarToggle')) {
            if (isDesktop()) { setHidden(!document.body.classList.contains('sidebar-hidden')); }
            else { sidebar.classList.toggle('show'); overlay.classList.toggle('show'); }
        } else if (overlay && e.target === overlay) {
            sidebar.classList.remove('show'); overlay.classList.remove('show');
        }
    });
})();
</script>
