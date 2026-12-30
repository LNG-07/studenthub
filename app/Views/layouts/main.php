<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\BorrowBasket;
use App\Core\Helpers;

$currentUser = Auth::user();
$csrf = Helpers::csrfToken();
$basketCount = $currentUser !== null ? BorrowBasket::count() : 0;
$menuItems = [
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
    $menuItems['members'] = [
        'label' => 'Độc giả',
        'href' => Helpers::url('members'),
        'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ];
    $menuItems['loans'] = [
        'label' => 'Mượn / Trả',
        'href' => Helpers::url('loans'),
        'icon' => '<path d="M16 3h5v5"/><path d="M4 20L21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/>',
    ];
    $menuItems['reservations'] = [
        'label' => 'Đặt trước',
        'href' => Helpers::url('reservations'),
        'icon' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
    ];
    $menuItems['reviews'] = [
        'label' => 'Đánh giá',
        'href' => Helpers::url('reviews'),
        'icon' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    ];
    $menuItems['reports'] = [
        'label' => 'Báo cáo',
        'href' => Helpers::url('reports'),
        'icon' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    ];
}
$isMenuActive = isset($menuItems[$activeRoute ?? '']);
$isAccountActive = in_array($activeRoute ?? '', ['change-password', 'login', 'register'], true);
$loadMemberToolsCss = in_array($activeRoute ?? '', ['members', 'reports'], true);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle ?? 'Hệ thống quản lý thư viện mini') ?></title>
    <script src="assets/js/theme.js?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/theme.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/style.css') ?>">
    <?php if ($loadMemberToolsCss): ?>
        <link rel="stylesheet" href="assets/css/member-tools.css?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/member-tools.css') ?>">
    <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Chuyển đến nội dung chính</a>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= Helpers::e(Helpers::url('dashboard')) ?>">
            <span class="brand-mark">TV</span>
            <span>Thư viện mini</span>
        </a>

        <nav class="nav" aria-label="Điều hướng chính">
            <a class="nav-link <?= ($activeRoute === 'dashboard') ? 'is-active' : '' ?>"<?= ($activeRoute === 'dashboard') ? ' aria-current="page"' : '' ?> href="<?= Helpers::e(Helpers::url('dashboard')) ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                <span>Tổng quan</span>
            </a>

            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="nav-link nav-dropdown-toggle <?= $isMenuActive ? 'is-active' : '' ?>" data-dropdown-toggle aria-expanded="false" aria-controls="nav-features-menu">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    <span>Chức năng</span>
                    <?php if ($basketCount > 0): ?>
                        <span class="nav-count tabular" title="Sách đang chọn mượn"><?= Helpers::e($basketCount) ?></span>
                    <?php endif; ?>
                    <svg class="nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div id="nav-features-menu" class="nav-dropdown-menu" data-dropdown-menu hidden>
                    <?php foreach ($menuItems as $key => $item): ?>
                        <a class="nav-dropdown-item <?= ($activeRoute === $key) ? 'is-active' : '' ?>"<?= ($activeRoute === $key) ? ' aria-current="page"' : '' ?> href="<?= Helpers::e($item['href']) ?>">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $item['icon'] ?></svg>
                            <span><?= Helpers::e($item['label']) ?></span>
                            <?php if ($key === 'loans' && $basketCount > 0): ?>
                                <span class="nav-count tabular" title="Sách đang chọn mượn"><?= Helpers::e($basketCount) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </nav>

        <div class="auth-box">
            <?php if ($currentUser !== null): ?>
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="nav-link nav-dropdown-toggle account-toggle <?= $isAccountActive ? 'is-active' : '' ?>" data-dropdown-toggle aria-expanded="false" aria-controls="nav-account-menu">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span class="account-name"><?= Helpers::e($currentUser['full_name']) ?></span>
                        <svg class="nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div id="nav-account-menu" class="nav-dropdown-menu nav-dropdown-menu-right" data-dropdown-menu hidden>
                        <div class="account-menu-header">
                            <strong><?= Helpers::e($currentUser['full_name']) ?></strong>
                            <span class="muted small">Tài khoản thủ thư</span>
                        </div>
                        <a class="nav-dropdown-item <?= ($activeRoute === 'change-password') ? 'is-active' : '' ?>"<?= ($activeRoute === 'change-password') ? ' aria-current="page"' : '' ?> href="<?= Helpers::e(Helpers::url('change-password')) ?>">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <span>Đổi mật khẩu</span>
                        </a>
                        <form method="post" action="<?= Helpers::e(Helpers::url('logout')) ?>" class="account-logout-form">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                            <button type="submit" class="nav-dropdown-item nav-dropdown-danger">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <span>Đăng xuất</span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::url('register')) ?>">Đăng ký</a>
                <a class="btn btn-primary btn-sm" href="<?= Helpers::e(Helpers::url('login')) ?>">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main-content" class="container page-main" tabindex="-1">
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
        <span>Hệ thống quản lý thư viện mini · <a href="prototype.php">Mẫu UI Độc giả / Admin</a></span>
        <span>PHP 8 · PDO · Mô hình MVC</span>
    </div>
</footer>
<script src="assets/js/app.js?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/app.js') ?>" defer></script>
</body>
</html>
