<?php
// $page_title nên được đặt trước khi include (app_start.php sẽ đặt mặc định)
$page_title = $page_title ?? 'LIPRO';
?>
<div id="topbar">
    <div class="d-flex align-items-center gap-2" style="min-width:0;">
        <!-- Nút ẩn/hiện menu -->
        <button type="button" class="btn btn-sm btn-light border" id="sidebarToggle" title="Ẩn/hiện menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="fw-semibold text-truncate" style="color: var(--lipro-primary);font-size:1.05rem;">
            <?php echo htmlspecialchars($page_title); ?>
        </span>
    </div>

    <div class="d-flex align-items-center gap-3">
        <?php if (!isSupplier()): ?>
        <!-- Tìm kiếm nhanh -->
        <div class="position-relative d-none d-md-block">
            <div class="input-group input-group-sm" style="width:260px;">
                <input type="text" class="form-control" id="globalSearchInput" autocomplete="off"
                       placeholder="Tìm lô hàng, khách hàng, NCC..." aria-label="Tìm kiếm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            </div>
            <div class="position-absolute bg-white border rounded shadow-sm mt-1" id="searchResults"
                 style="display:none;z-index:9999;min-width:320px;max-width:440px;right:0;"></div>
        </div>

        <?php $_topbar_unread = lipro_db_count($conn ?? null, "SELECT COUNT(*) FROM notifications WHERE user_id=" . (int)($_SESSION['user_id'] ?? 0) . " AND is_read=0"); ?>
        <a href="/lipro/notifications/index.php" class="position-relative text-muted text-decoration-none" title="Thông báo">
            <i class="bi bi-bell fs-5"></i>
            <?php if ($_topbar_unread > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem;">
                <?php echo $_topbar_unread; ?>
            </span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <a href="/lipro/accounts/profile.php" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white"
                 style="width:32px;height:32px;font-size:.85rem;">
                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'U', 0, 1))); ?>
            </div>
            <span class="d-none d-xl-inline fw-semibold small" style="color:var(--lipro-primary);">
                <?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>
            </span>
        </a>
    </div>
</div>

<?php if (!isSupplier()): ?>
<script>
(function () {
    var input = document.getElementById('globalSearchInput');
    var results = document.getElementById('searchResults');
    if (!input || !results) return;
    var timer;
    var icons = { shipment: 'bi-box', customer: 'bi-people', supplier: 'bi-truck' };
    var names = { shipment: 'Lô hàng', customer: 'Khách hàng', supplier: 'Nhà cung cấp' };

    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = this.value.trim();
        if (q.length < 2) { results.style.display = 'none'; return; }
        timer = setTimeout(function () {
            fetch('/lipro/api/search.php?q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    results.textContent = '';
                    if (!data.length) {
                        var empty = document.createElement('div');
                        empty.className = 'p-3 text-muted small';
                        empty.textContent = 'Không tìm thấy kết quả';
                        results.appendChild(empty);
                    } else {
                        data.forEach(function (item) {
                            var a = document.createElement('a');
                            a.href = item.url;
                            a.className = 'd-flex align-items-center gap-2 px-3 py-2 text-decoration-none text-dark border-bottom';
                            var i = document.createElement('i');
                            i.className = 'bi ' + (icons[item.type] || 'bi-search') + ' text-primary';
                            var box = document.createElement('div');
                            var t = document.createElement('div');
                            t.className = 'fw-semibold small'; t.textContent = item.label;
                            var s = document.createElement('div');
                            s.className = 'text-muted'; s.style.fontSize = '.75rem';
                            s.textContent = names[item.type] || item.type;
                            box.appendChild(t); box.appendChild(s);
                            a.appendChild(i); a.appendChild(box);
                            results.appendChild(a);
                        });
                    }
                    results.style.display = 'block';
                })
                .catch(function () { results.style.display = 'none'; });
        }, 300);
    });
    document.addEventListener('click', function (e) {
        if (!input.contains(e.target) && !results.contains(e.target)) results.style.display = 'none';
    });
})();
</script>
<?php endif; ?>
