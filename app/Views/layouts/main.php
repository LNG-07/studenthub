<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\BorrowBasket;
use App\Core\Helpers;

$currentUser = Auth::user();
$csrf = Helpers::csrfToken();
$basketCount = $currentUser !== null ? BorrowBasket::count() : 0;
$navItems = [
    'dashboard' => [
        'label' => 'Tổng quan',
        'href' => Helpers::url('dashboard'),
        'icon' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    ],
    'books' => [
        'label' => 'Sách',
        'href' => Helpers::url('books'),
        'icon' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    ],
    'categories' => [
        'label' => 'Thể loại',
        'href' => Helpers::url('categories'),
        'icon' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
    ],
];
if ($currentUser !== null) {
    $navItems['members'] = [
        'label' => 'Độc giả',
        'href' => Helpers::url('members'),
        'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ];
    $navItems['loans'] = [
        'label' => 'Mượn / Trả',
        'href' => Helpers::url('loans'),
        'icon' => '<path d="M16 3h5v5"/><path d="M4 20L21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/>',
    ];
    $navItems['reports'] = [
        'label' => 'Báo cáo',
        'href' => Helpers::url('reports'),
        'icon' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    ];
        $navItems['reviews'] = [
        'label' => 'Đánh giá',
        'href' => Helpers::url('reviews'),
        'icon' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    ];

}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle ?? 'Hệ thống quản lý thư viện mini') ?></title>
    <script src="assets/js/theme.js?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/theme.js') ?>"></script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= Helpers::e(Helpers::url('dashboard')) ?>">
            <span class="brand-mark">TV</span>
            <span>Thư viện mini</span>
        </a>

        <nav class="nav" aria-label="Điều hướng chính">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="nav-link <?= ($activeRoute === $key) ? 'is-active' : '' ?>" href="<?= Helpers::e($item['href']) ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $item['icon'] ?></svg>
                    <span><?= Helpers::e($item['label']) ?></span>
                    <?php if ($key === 'loans' && $basketCount > 0): ?>
                        <span class="nav-count tabular" title="Sách đang chọn mượn"><?= Helpers::e($basketCount) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a class="nav-link <?= ($activeRoute === 'about') ? 'is-active' : '' ?>" href="about.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>Giới thiệu đề tài</span>
            </a>
            <a class="nav-link" href="prototype.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                <span>Mẫu UI Độc giả / Admin</span>
            </a>
        </nav>

        <div class="auth-box">
            <button type="button" class="btn btn-ghost btn-sm theme-toggle" id="theme-toggle" aria-label="Chuyển chế độ sáng/tối" title="Chuyển chế độ sáng/tối">🌙 Tối</button>
            <?php if ($currentUser !== null): ?>
                <span class="user-badge"><?= Helpers::e($currentUser['full_name']) ?></span>
                <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::url('change-password')) ?>">Đổi mật khẩu</a>
                <form method="post" action="<?= Helpers::e(Helpers::url('logout')) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::url('register')) ?>">Đăng ký</a>
                <a class="btn btn-primary btn-sm" href="<?= Helpers::e(Helpers::url('login')) ?>">Đăng nhập thủ thư</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="container page-main">
    <?php if (!empty($flash) && is_array($flash)): ?>
        <div class="alert alert-<?= Helpers::e($flash['type']) ?>" role="status" data-dismissible>
            <span><?= Helpers::e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Đóng thông báo">&times;</button>
        </div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</main>

<footer class="footer">
    <div class="container footer-inner">
        <span>Hệ thống quản lý thư viện mini</span>
        <span>PHP 8 · PDO · MySQL utf8mb4 · Mô hình MVC</span>
    </div>
</footer>
<script src="assets/js/app.js?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/app.js') ?>" defer></script>
</body>
</html>
