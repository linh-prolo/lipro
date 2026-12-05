<?php
/**
 * Đọc biến cấu hình từ file .env (không đưa lên GitHub).
 *
 * Thứ tự tìm file .env:
 *   1. Thư mục CHA của thư mục web (an toàn nhất, ví dụ /home/liprolog/.env-lipro)
 *   2. Thư mục gốc của dự án (/lipro/.env) — đã được .htaccess chặn truy cập từ web
 *
 * Biến môi trường của server (getenv) luôn được ưu tiên hơn giá trị trong file.
 */

if (!function_exists('env')) {

    function lipro_load_env(): array {
        static $vars = null;
        if ($vars !== null) return $vars;

        $vars = [];
        $root = dirname(__DIR__);
        $candidates = [
            dirname($root, 2) . '/.env-lipro',
            dirname($root) . '/.env-lipro',
            $root . '/.env',
        ];

        foreach ($candidates as $file) {
            if (!is_readable($file)) continue;
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$key, $value] = array_map('trim', explode('=', $line, 2));
                // Bỏ dấu nháy bao ngoài nếu có
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                $vars[$key] = $value;
            }
            break; // chỉ dùng file đầu tiên tìm thấy
        }
        return $vars;
    }

    /**
     * Lấy giá trị cấu hình. Ví dụ: env('DB_HOST', 'localhost')
     */
    function env(string $key, $default = null) {
        $server = getenv($key);
        if ($server !== false && $server !== '') return $server;
        $vars = lipro_load_env();
        return array_key_exists($key, $vars) ? $vars[$key] : $default;
    }
}
