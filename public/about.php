<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Helpers;

Helpers::sendSecurityHeaders();

$members = [
    ['mssv' => '225002005', 'name' => 'Nguyễn Trung Kiên', 'role' => 'Nhóm trưởng · Kiến trúc MVC & Quản lý sách'],
    ['mssv' => '225002007', 'name' => 'Nguyễn Hữu Lâm', 'role' => 'Thiết kế CSDL MySQL, PDO & Bảo mật'],
    ['mssv' => '225002032', 'name' => 'Trần Tấn Sang', 'role' => 'Nghiệp vụ Mượn / Trả & Tính phí trễ hạn'],
    ['mssv' => '225002059', 'name' => 'Nguyễn Quốc Vượng', 'role' => 'Quản lý Độc giả & Thống kê tổng quan'],
    ['mssv' => '225001989', 'name' => 'Nguyễn Minh Hải', 'role' => 'Quản lý Thể loại & Tìm kiếm / Phân trang'],
    ['mssv' => '225001980', 'name' => 'Nguyễn Huyền Diệu', 'role' => 'Giao diện HTML/CSS/JS & Kiểm thử tích hợp'],
];

$pageTitle = 'Giới thiệu Nhóm 6 — Thư viện mini';
$activeRoute = 'about';
$flash = Helpers::pullFlash();

ob_start();
?>
<section class="page-header">
    <div>
        <h1>Giới thiệu nhóm và đề tài</h1>
        <p class="muted">Bài tập lớn học phần Lập trình web — Chủ đề 2: Hệ thống quản lý thư viện mini.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="index.php">Mở hệ thống quản lý</a>
    </div>
</section>

<section class="panel-grid">
    <div class="card">
        <div class="card-head">
            <h2>Thông tin đề tài</h2>
        </div>
        <dl class="info-list">
            <div><dt>Nhóm thực hiện</dt><dd>Nhóm 6</dd></div>
            <div><dt>Đề tài</dt><dd>Chủ đề 2 — Hệ thống quản lý thư viện mini</dd></div>
            <div><dt>Công nghệ</dt><dd>PHP 8.x, MySQL (utf8mb4), PDO, mô hình MVC, HTML5, CSS3, JavaScript</dd></div>
            <div><dt>Chức năng chính</dt><dd>Tổng quan thống kê, quản lý sách &amp; ảnh bìa, danh mục thể loại, quản lý độc giả, lập phiếu mượn/trả tự động tính phạt quá hạn, phân quyền thủ thư.</dd></div>
        </dl>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Danh sách thành viên (6 thành viên)</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>MSSV</th>
                        <th>Họ và tên</th>
                        <th>Phụ trách</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($member['mssv']) ?></td>
                            <td><strong><?= Helpers::e($member['name']) ?></strong></td>
                            <td class="muted"><?= Helpers::e($member['role']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
require BASE_PATH . '/app/Views/layouts/main.php';
