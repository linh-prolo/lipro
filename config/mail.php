<?php
/**
 * Cấu hình gửi email (SMTP) — giá trị thật nằm trong file .env
 */
require_once __DIR__ . '/env.php';

define('MAIL_HOST',       env('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_PORT',       (int) env('MAIL_PORT', 587));
define('MAIL_USERNAME',   env('MAIL_USERNAME', ''));
define('MAIL_PASSWORD',   env('MAIL_PASSWORD', ''));
define('MAIL_FROM',       env('MAIL_FROM', env('MAIL_USERNAME', '')));
define('MAIL_FROM_NAME',  env('MAIL_FROM_NAME', 'LIPRO LOGISTICS'));
define('BCC_FIXED_EMAIL', env('BCC_FIXED_EMAIL', ''));
define('BCC_FIXED_NAME',  env('BCC_FIXED_NAME', ''));
