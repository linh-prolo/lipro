<?php
/**
 * Cấu hình Bkav eHoaDon
 *
 * Mã đối tác (GUID) và token KHÔNG được viết trong code nữa.
 * Khai báo trong file .env:
 *   EHOADON_PRODUCTION=1
 *   EHOADON_PARTNER_GUID=...
 *   EHOADON_PARTNER_TOKEN=...
 */
require_once __DIR__ . '/env.php';

define('EHOADON_PRODUCTION', env('EHOADON_PRODUCTION', '1') === '1');

// URLs WebService
define('EHOADON_WS_URL',      'https://ws.ehoadon.vn/WSPublicEHoaDon.asmx');
define('EHOADON_WS_URL_TEST', 'https://wsdemo.ehoadon.vn/WSPublicEHoaDon.asmx');

// Thông tin xác thực (bí mật — lấy từ .env)
define('EHOADON_PARTNER_GUID',  env('EHOADON_PARTNER_GUID', ''));
define('EHOADON_PARTNER_TOKEN', env('EHOADON_PARTNER_TOKEN', ''));

// Thông tin công ty (công khai)
define('EHOADON_TAX_CODE',     env('EHOADON_TAX_CODE', '0110453612'));
define('EHOADON_COMPANY_NAME', env('EHOADON_COMPANY_NAME', 'CONG TY TNHH LIPRO LOGISTICS'));

// Mẫu số, ký hiệu HĐ
define('EHOADON_TEMPLATE_CODE', env('EHOADON_TEMPLATE_CODE', '1-1C23TYY'));
define('EHOADON_BILL_CODE',     env('EHOADON_BILL_CODE', '1C26TYY'));
