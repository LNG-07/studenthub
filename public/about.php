<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Helpers;

Helpers::sendSecurityHeaders();

$pageTitle = 'Giới thiệu đề tài — Thư viện mini';
$activeRoute = 'about';
$flash = Helpers::pullFlash();

ob_start();
?>
<section class="page-header">
    <div>
        <h1>Giới thiệu đề tài</h1>
        <p class="muted">Hệ thống quản lý thư viện mini — Xây dựng bằng PHP 8.x thuần theo mô hình MVC.</p>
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
            <div><dt>Tên đề tài</dt><dd>Hệ thống quản lý thư viện mini</dd></div>
            <div><dt>Công nghệ</dt><dd>PHP 8.x, MySQL (utf8mb4), PDO, mô hình MVC, HTML5, CSS3, JavaScript</dd></div>
            <div><dt>Bảo mật</dt><dd>Prepared Statements chống SQLi, escape đầu ra chống XSS, CSRF token cho mọi yêu cầu ghi, kiểm tra MIME thực tế khi upload ảnh bìa</dd></div>
        </dl>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Chức năng chính</h2>
        </div>
        <dl class="info-list">
            <div><dt>Tổng quan (Dashboard)</dt><dd>Thống kê đầu sách, bản in, độc giả, phiếu đang mượn/quá hạn và tra cứu nhanh.</dd></div>
            <div><dt>Quản lý sách &amp; Thể loại</dt><dd>Tìm kiếm, lọc theo thể loại/tình trạng/năm xuất bản, phân trang, quét mã ISBN và tải ảnh bìa.</dd></div>
            <div><dt>Quản lý độc giả</dt><dd>Đăng ký, khóa/mở thẻ 1-click, in thẻ thư viện (QR &amp; Code 128) và nhập hàng loạt từ CSV.</dd></div>
            <div><dt>Mượn / Trả &amp; Báo cáo</dt><dd>Lập phiếu mượn nguyên tử (tối đa 5 cuốn), gia hạn, tự động tính phí trễ hạn, xuất CSV và báo cáo thống kê theo thời gian.</dd></div>
        </dl>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
require BASE_PATH . '/app/Views/layouts/main.php';
