<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/storage/uploads');

// [Thành viên: Nguyễn Hữu Lâm] Cố định múi giờ Việt Nam để ngày mượn/trả và tính phạt quá hạn luôn chính xác
date_default_timezone_set('Asia/Ho_Chi_Minh'); // Set up time zone

// [Thành viên: Nguyễn Hữu Lâm] Tự động nạp class theo chuẩn PSR-4: namespace App\... -> thư mục app/...
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// [Thành viên: Nguyễn Hữu Lâm] Khởi tạo Session với cookie bảo mật (httponly chống JS đọc cookie, samesite=Lax giảm CSRF, secure khi dùng HTTPS)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
