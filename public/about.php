<?php
declare(strict_types=1);

// Trang giới thiệu nhóm và đề tài dự kiến (khung ban đầu)
$members = [
    ['mssv' => '225002005', 'name' => 'Nguyễn Trung Kiên'],
    ['mssv' => '225002007', 'name' => 'Nguyễn Hữu Lâm'],
    ['mssv' => '225002032', 'name' => 'Trần Tấn Sang'],
    ['mssv' => '225002059', 'name' => 'Nguyễn Quốc Vượng'],
    ['mssv' => '225001989', 'name' => 'Nguyễn Minh Hải'],
    ['mssv' => '225001980', 'name' => 'Nguyễn Huyền Diệu'],
];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giới thiệu nhóm và đề tài</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="container">
        <h1>Giới thiệu nhóm và đề tài dự kiến</h1>
        <p><strong>Nhóm:</strong> Nhóm 6</p>
        <p><strong>Đề tài dự kiến:</strong> Chủ đề 2 — Hệ thống quản lý thư viện mini</p>

        <h2>Danh sách thành viên</h2>
        <ul>
            <?php foreach ($members as $member): ?>
                <li><?= e($member['name']) ?> — MSSV: <?= e($member['mssv']) ?></li>
            <?php endforeach; ?>
        </ul>

        <nav>
            <a href="index.php">Quay lại trang chủ</a>
        </nav>
    </main>
</body>
</html>
