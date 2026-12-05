<?php
// ============================================================
// HELPER FUNCTIONS DÙNG CHUNG TOÀN HỆ THỐNG
// ============================================================

if (!function_exists('splitEmails')) {
    function splitEmails(string $str): array {
        $parts = preg_split('/[;,]/', $str);
        $result = [];
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '' && filter_var($p, FILTER_VALIDATE_EMAIL)) $result[] = $p;
        }
        return $result;
    }
}

if (!function_exists('fmtSize')) {
    function fmtSize(int $bytes): string {
        if ($bytes < 1024)    return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }
}

if (!function_exists('fileIcon')) {
    function fileIcon(string $type): string {
        if (str_contains($type, 'pdf'))   return 'bi-file-earmark-pdf text-danger';
        if (str_contains($type, 'excel') || str_contains($type, 'spreadsheet')) return 'bi-file-earmark-excel text-success';
        if (str_contains($type, 'word')  || str_contains($type, 'document'))    return 'bi-file-earmark-word text-primary';
        if (str_contains($type, 'image')) return 'bi-file-earmark-image text-info';
        if (str_contains($type, 'zip')   || str_contains($type, 'rar')) return 'bi-file-earmark-zip text-warning';
        return 'bi-file-earmark text-secondary';
    }
}


// ============================================================
// ĐỊNH DẠNG HIỂN THỊ THỐNG NHẤT (kiểu Việt Nam)
// Tiền: 1.250.000   |   Ngày: 05/12/2026   |   Ô trống: —
// ============================================================

if (!function_exists('vn_money')) {
    /** Số tiền: dấu chấm ngăn nghìn, mặc định không lẻ. Rỗng/null → "—" */
    function vn_money($n, int $decimals = 0): string {
        if ($n === null || $n === '') return '—';
        return number_format((float)$n, $decimals, ',', '.');
    }
}

if (!function_exists('vn_num')) {
    /** Số thường (kg, số lượng): bỏ phần lẻ thừa. 1360.00 → 1.360 ; 14.5 → 14,5 */
    function vn_num($n, int $maxDecimals = 2): string {
        if ($n === null || $n === '') return '—';
        $s = number_format((float)$n, $maxDecimals, ',', '.');
        if (strpos($s, ',') !== false) $s = rtrim(rtrim($s, '0'), ',');
        return $s;
    }
}

if (!function_exists('vn_date')) {
    /** Ngày dd/mm/yyyy. Rỗng hoặc 0000-00-00 → "—" */
    function vn_date($d): string {
        if (!$d || $d === '0000-00-00' || $d === '0000-00-00 00:00:00') return '—';
        $t = strtotime($d);
        return $t ? date('d/m/Y', $t) : '—';
    }
}

if (!function_exists('vn_datetime')) {
    function vn_datetime($d): string {
        if (!$d || strpos($d, '0000-00-00') === 0) return '—';
        $t = strtotime($d);
        return $t ? date('d/m/Y H:i', $t) : '—';
    }
}

if (!function_exists('lipro_db_count')) {
    /** Đếm an toàn cho sidebar/topbar: lỗi hoặc kết nối đã đóng thì trả về 0, không làm hỏng trang */
    function lipro_db_count($conn, string $sql): int {
        try {
            if (!$conn) return 0;
            $r = $conn->query($sql);
            return $r ? (int)($r->fetch_row()[0] ?? 0) : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

/** Tỷ giá mặc định lấy từ bảng exchange_rates (rate_to_vnd), nếu chưa có thì dùng giá trị dự phòng. */
function lipro_rate($conn, $code, $fallback = null) {
    static $cache = [];
    $code = strtoupper($code);
    if (!isset($cache[$code])) {
        $cache[$code] = 0;
        try {
            $st = $conn->prepare("SELECT rate_to_vnd FROM exchange_rates WHERE currency_code = ? ORDER BY effective_date DESC, id DESC LIMIT 1");
            $st->bind_param('s', $code);
            $st->execute();
            $r = $st->get_result()->fetch_assoc();
            $cache[$code] = $r ? floatval($r['rate_to_vnd']) : 0;
            $st->close();
        } catch (Throwable $e) {}
    }
    if ($cache[$code] > 0) return $cache[$code];
    if ($fallback !== null) return $fallback;
    return ['USD' => 25000, 'EUR' => 27000][$code] ?? 0;
}
