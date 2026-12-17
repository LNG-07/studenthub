<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;

$currentUser = Auth::user();
$csrf = Helpers::csrfToken();
$navItems = [
    'dashboard' => ['label' => 'Tổng quan', 'href' => Helpers::url('dashboard')],
    'books' => ['label' => 'Sách', 'href' => Helpers::url('books')],
    'categories' => ['label' => 'Thể loại', 'href' => Helpers::url('categories')],
];
if ($currentUser !== null) {
    $navItems['members'] = ['label' => 'Độc giả', 'href' => Helpers::url('members')];
    $navItems['loans'] = ['label' => 'Mượn / Trả', 'href' => Helpers::url('loans')];
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle ?? 'Hệ thống quản lý thư viện mini') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= Helpers::e(Helpers::url('dashboard')) ?>">
            <span class="brand-mark">TV</span>
            <span>Thư viện mini <small>Nhóm 6</small></span>
        </a>

        <nav class="nav" aria-label="Điều hướng chính">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="nav-link <?= ($activeRoute === $key) ? 'is-active' : '' ?>" href="<?= Helpers::e($item['href']) ?>">
                    <?= Helpers::e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <a class="nav-link <?= ($activeRoute === 'about') ? 'is-active' : '' ?>" href="about.php">Nhóm thực hiện</a>
        </nav>

        <div class="auth-box">
            <?php if ($currentUser !== null): ?>
                <span class="user-badge"><?= Helpers::e($currentUser['full_name']) ?></span>
                <form method="post" action="<?= Helpers::e(Helpers::url('logout')) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">Đăng xuất</button>
                </form>
            <?php else: ?>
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
        <span>Hệ thống quản lý thư viện mini — Chủ đề 2 (Nhóm 6)</span>
        <span>PHP 8 · PDO · MySQL utf8mb4 · Mô hình MVC</span>
    </div>
</footer>
<script src="assets/js/app.js" defer></script>
</body>
</html>
