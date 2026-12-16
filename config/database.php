<?php
/**
 * Cấu hình lõi của LIPRO: kết nối DB, phiên đăng nhập, phân quyền, CSRF.
 *
 * File này KHÔNG chứa mật khẩu. Mọi thông tin bí mật nằm trong file .env
 * (xem env.example). Vì vậy file này có thể đưa lên GitHub an toàn.
 */

require_once __DIR__ . '/env.php';

// ─────────────────────────────────────────
// CẤU HÌNH DATABASE (lấy từ .env)
// ─────────────────────────────────────────
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_USER', env('DB_USER', ''));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', ''));

// ─────────────────────────────────────────
// HIỂN THỊ LỖI: tắt trên production, chỉ ghi log.
// Muốn bật khi sửa lỗi: đặt APP_DEBUG=1 trong .env
// ─────────────────────────────────────────
if (env('APP_DEBUG', '0') === '1') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// ─────────────────────────────────────────
// ĐƯỜNG DẪN GỐC CỦA APP (ví dụ /lipro, /app hoặc rỗng nếu đặt ở gốc tên miền)
// Tự dò theo thư mục đang chạy; muốn ép cố định thì đặt APP_BASE trong .env
// ─────────────────────────────────────────
function lipro_detect_base(): string {
    $forced = env('APP_BASE', null);
    if ($forced !== null) return '/' . trim($forced, '/') === '/' ? '' : '/' . trim($forced, '/');
    $root = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($doc !== '' && strpos($root, $doc) === 0) {
        $base = substr($root, strlen($doc));
        return $base === '' ? '' : '/' . trim($base, '/');
    }
    return '/lipro';
}
if (!defined('APP_BASE')) define('APP_BASE', lipro_detect_base());

// Tạo kết nối
function getDBConnection() {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        // Không hiển thị chi tiết lỗi (tên user, host) ra ngoài
        error_log('LIPRO DB connect error: ' . $conn->connect_error);
        http_response_code(500);
        die("Không kết nối được cơ sở dữ liệu. Vui lòng thử lại sau hoặc liên hệ quản trị viên.");
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// ─────────────────────────────────────────
// PHIÊN ĐĂNG NHẬP (cookie bảo mật)
// ─────────────────────────────────────────
function lipro_is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => lipro_is_https(),
        'httponly' => true,      // JavaScript không đọc được cookie phiên
        'samesite' => 'Lax',     // chặn gửi cookie từ form của trang web khác
    ]);
    session_start();
} elseif (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ─────────────────────────────────────────
// HÀM XÁC THỰC & PHÂN QUYỀN
// ─────────────────────────────────────────

// Kiểm tra đăng nhập, nếu chưa → redirect login
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . APP_BASE . "/login.php");
        exit();
    }
}

// Dùng cho API trả JSON: chưa đăng nhập → 401 JSON thay vì redirect
function requireLoginJson() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập hoặc phiên đã hết hạn']);
        exit();
    }
}

// Kiểm tra quyền admin, nếu không → dừng hẳn
function checkAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        die("Bạn không có quyền truy cập!");
    }
}

// Chỉ cho phép phương thức POST (dùng cho các thao tác xóa / khóa / mở khóa)
function requirePost() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        die("Thao tác này chỉ được thực hiện qua nút bấm trên hệ thống. Vui lòng quay lại và thử lại.");
    }
}

// Có phải admin không? (true/false)
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Có phải supplier (nhà cung cấp) không? (true/false)
function isSupplier() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'supplier';
}

// Có phải admin hoặc staff (user) không? (true/false)
function isAdminOrStaff() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'user']);
}

// Lấy role hiện tại
function getCurrentRole() {
    return $_SESSION['role'] ?? '';
}

// Lấy user_id hiện tại
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Lấy tên hiện tại
function getCurrentUserName() {
    return $_SESSION['full_name'] ?? '';
}

// ─────────────────────────────────────────
// LÔ HÀNG ĐÃ KHÓA
// ─────────────────────────────────────────

/**
 * Lô đã khóa thì chỉ admin được thêm / sửa / xóa chi phí, doanh thu.
 * Trả về true nếu được phép sửa.
 */
function canEditShipment($conn, int $shipment_id): bool {
    if (isAdmin()) return true;
    $stmt = $conn->prepare("SELECT is_locked FROM shipments WHERE id = ?");
    $stmt->bind_param("i", $shipment_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row && ($row['is_locked'] ?? 'no') !== 'yes';
}

// Dừng lại với thông báo rõ ràng nếu lô đã khóa và người dùng không phải admin
function denyIfShipmentLocked($conn, int $shipment_id) {
    if (canEditShipment($conn, $shipment_id)) return;
    http_response_code(403);
    die('<div style="font-family:sans-serif;max-width:520px;margin:80px auto;text-align:center">'
      . '<h3>🔒 Lô hàng đã khóa</h3>'
      . '<p>Lô hàng này đã được khóa sổ. Chỉ quản trị viên (admin) mới được thay đổi chi phí, doanh thu hoặc xóa lô.</p>'
      . '<p><a href="/lipro/shipments/view.php?id=' . $shipment_id . '">← Quay lại lô hàng</a></p></div>');
}

// ─────────────────────────────────────────
// HÀM CSRF TOKEN
// ─────────────────────────────────────────

// Tạo hoặc lấy CSRF token hiện tại
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Xác thực CSRF token từ form POST hoặc header X-CSRF-Token (fetch/AJAX)
function verifyCsrfToken() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Kiểm tra CSRF tự động cho MỌI request POST của hệ thống.
 * Token được tự gắn vào mọi form và mọi lệnh fetch/AJAX bởi đoạn script bên dưới,
 * nên không cần sửa từng form.
 */
if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('LIPRO_SKIP_CSRF')) {
    if (!verifyCsrfToken()) {
        http_response_code(403);
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
                  || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])
                  || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
                  || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang (F5) rồi thử lại.']);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Phiên đã hết hạn</title></head>'
               . '<body style="font-family:sans-serif;max-width:520px;margin:80px auto;text-align:center">'
               . '<h3>Phiên làm việc đã hết hạn</h3>'
               . '<p>Vì lý do bảo mật, yêu cầu này không được thực hiện. Vui lòng quay lại, tải lại trang (F5) rồi thử lại.</p>'
               . '<p><a href="javascript:history.back()">← Quay lại</a> &nbsp;|&nbsp; <a href="/lipro/login.php">Đăng nhập</a></p>'
               . '</body></html>';
        }
        exit();
    }
}

/**
 * Tự chèn script CSRF vào mọi trang HTML:
 *  - gắn token vào mọi <form method="post"> (kể cả form tạo bằng JS)
 *  - gắn header X-CSRF-Token vào mọi fetch()/XMLHttpRequest gửi lên chính hệ thống
 *  - biến các link có data-method="post" (xóa, khôi phục…) thành request POST
 */
function lipro_csrf_script(): string {
    $token = json_encode(generateCsrfToken());
    return <<<HTML
<script>
(function(){
  var T = {$token};
  window.LIPRO_CSRF = T;
  function sameOrigin(u){ try { return new URL(u, location.href).origin === location.origin; } catch(e){ return true; } }
  function addInput(f){
    if (!f || (f.method||'').toLowerCase() !== 'post') return;
    if (f.action && !sameOrigin(f.action)) return;
    var i = f.querySelector('input[name="csrf_token"]');
    if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = 'csrf_token'; f.appendChild(i); }
    i.value = T;
  }
  document.addEventListener('submit', function(e){ addInput(e.target); }, true);
  var _submit = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function(){ addInput(this); return _submit.apply(this, arguments); };
  document.addEventListener('DOMContentLoaded', function(){ document.querySelectorAll('form').forEach(addInput); });

  if (window.fetch) {
    var _fetch = window.fetch;
    window.fetch = function(input, init){
      init = init || {};
      var url = (typeof input === 'string' || input instanceof URL) ? String(input) : (input && input.url);
      var method = (init.method || (input && input.method) || 'GET').toUpperCase();
      if (method !== 'GET' && method !== 'HEAD' && sameOrigin(url)) {
        var h = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
        h.set('X-CSRF-Token', T);
        init.headers = h;
      }
      return _fetch.call(this, input, init);
    };
  }
  var _open = XMLHttpRequest.prototype.open, _send = XMLHttpRequest.prototype.send;
  XMLHttpRequest.prototype.open = function(m, u){ this.__liproM = String(m).toUpperCase(); this.__liproU = u; return _open.apply(this, arguments); };
  XMLHttpRequest.prototype.send = function(){
    if (this.__liproM && this.__liproM !== 'GET' && sameOrigin(this.__liproU)) { try { this.setRequestHeader('X-CSRF-Token', T); } catch(e){} }
    return _send.apply(this, arguments);
  };

  // <a href="delete.php?id=1" data-method="post" onclick="return confirm(...)">
  document.addEventListener('click', function(e){
    var a = e.target.closest && e.target.closest('a[data-method="post"]');
    if (!a || e.defaultPrevented) return;
    e.preventDefault();
    var f = document.createElement('form');
    f.method = 'post'; f.action = a.getAttribute('href'); f.style.display = 'none';
    document.body.appendChild(f); f.submit();
  });
})();
</script>
HTML;
}

function lipro_output_filter(string $buffer): string {
    // Chỉ xử lý trang HTML/JSON; file Excel/PDF giữ nguyên
    $isHtml = true;
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Disposition:') === 0) return $buffer;
        if (stripos($h, 'Content-Type:') === 0) {
            if (stripos($h, 'application/json') !== false) $isHtml = false;
            elseif (stripos($h, 'text/html') === false) return $buffer;
        }
    }
    // Đường dẫn trong code ghi sẵn là /lipro/... → đổi theo thư mục thật trên server
    if (APP_BASE !== '/lipro') $buffer = str_replace('/lipro/', APP_BASE . '/', $buffer);
    if (!$isHtml) return $buffer;
    if (empty($_SESSION['csrf_token'])) return $buffer;
    $script = lipro_csrf_script();
    $pos = stripos($buffer, '</head>');
    if ($pos === false) $pos = stripos($buffer, '</body>');
    if ($pos === false) return $buffer;
    return substr($buffer, 0, $pos) . $script . substr($buffer, $pos);
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
    generateCsrfToken();
    ob_start('lipro_output_filter');
}

// ─────────────────────────────────────────
// HÀM GHI NHẬT KÝ HOẠT ĐỘNG
// (bảng activity_logs và notifications đã có sẵn trong database,
//  không cần chạy CREATE TABLE ở mỗi request nữa)
// ─────────────────────────────────────────

function logActivity($conn, $action, $module, $description) {
    if (!isset($_SESSION['user_id'])) return;

    $user_id     = intval($_SESSION['user_id']);
    $username    = $_SESSION['username'] ?? '';
    $ip_address  = $_SERVER['REMOTE_ADDR'] ?? '';

    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isssss", $user_id, $username, $action, $module, $description, $ip_address);
        $stmt->execute();
        $stmt->close();
    }
}

// ─────────────────────────────────────────
// HÀM THÔNG BÁO
// ─────────────────────────────────────────

// Đếm số thông báo chưa đọc của user hiện tại
function getUnreadNotificationCount($conn) {
    if (!isset($_SESSION['user_id'])) return 0;

    $uid  = intval($_SESSION['user_id']);
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND is_read = 0");
    if (!$stmt) return 0;
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $stmt->close();
    if (!$res) return 0;
    return intval($res->fetch_assoc()['c'] ?? 0);
}

// Tạo thông báo mới
function createNotification($conn, $user_id, $type, $title, $message = null, $related_id = null, $related_type = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) return false;
    // Sửa lỗi: kiểu "l" không hợp lệ trong bind_param → dùng "i"
    $stmt->bind_param("isssis", $user_id, $type, $title, $message, $related_id, $related_type);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// ─────────────────────────────────────────
// HÀM TẠO JOB NO
// Tăng bộ đếm trong MỘT câu lệnh để 2 người tạo lô cùng lúc
// không bị trùng số JOB.
// ─────────────────────────────────────────

function generateJobNo($conn) {
    $year  = (int) date('Y');
    $month = (int) date('m');

    $stmt = $conn->prepare(
        "INSERT INTO job_no_counter (year, month, counter) VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE counter = LAST_INSERT_ID(counter + 1)"
    );
    $stmt->bind_param("ii", $year, $month);
    $stmt->execute();
    $affected = $stmt->affected_rows; // 1 = tạo mới tháng này, 2 = đã tăng bộ đếm
    $stmt->close();

    if ($affected === 1) {
        $counter = 1;
    } else {
        $counter = (int) $conn->query("SELECT LAST_INSERT_ID() AS c")->fetch_assoc()['c'];
    }

    // Format: JOB-YYYYMM-0001
    return sprintf("JOB-%04d%02d-%04d", $year, $month, $counter);
}
