<?php
declare(strict_types=1);

// Điểm vào tạm thời cho khung dự án (chưa làm chức năng)
$name = trim((string) ($_GET['name'] ?? 'bạn'));
$safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hệ thống quản lý thư viện mini</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="container">
        <h1>Xin chào, <?= $safeName ?>!</h1>
        <p>Hệ thống quản lý thư viện mini — Khung dự án khởi tạo ban đầu cho Nhóm 6.</p>
        <nav>
            <a href="about.php">Giới thiệu nhóm và đề tài</a>
        </nav>
    </main>
</body>
</html>
