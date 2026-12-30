<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\LoanController;
use App\Controllers\MemberController;
use App\Controllers\MemberToolsController;
use App\Controllers\ReportController;
use App\Controllers\ReservationController;
use App\Controllers\ReviewController;
use App\Core\Database;
use App\Core\Helpers;

Helpers::sendSecurityHeaders();

$route = Helpers::inputStr($_GET, 'route', 'dashboard');

try {
    $pdo = Database::getConnection();
} catch (Throwable $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(503);
    $pageTitle = 'Chưa kết nối được cơ sở dữ liệu';
    $activeRoute = 'dashboard';
    $flash = null;
    ob_start();
    ?>
    <section class="card error-panel">
        <h1>Không thể kết nối cơ sở dữ liệu</h1>
        <p class="muted">Hệ thống chưa kết nối được tới máy chủ cơ sở dữ liệu. Vui lòng kiểm tra cấu hình local.</p>
        <ol class="setup-steps">
            <li>Nếu dùng SQLite: kiểm tra PHP đã bật <code>pdo_sqlite</code> và thư mục <code>storage/</code> có quyền ghi.</li>
            <li>Nếu dùng MySQL: khởi động Apache/MySQL, sao chép <code>config/database.example.php</code> thành <code>config/database.php</code> và kiểm tra thông số <code>username</code>, <code>password</code>, <code>dbname</code>.</li>
            <li>Import file <code>database/schema.sql</code> vào MySQL (tạo CSDL <code>mini_library</code> và dữ liệu mẫu) nếu chạy bằng MySQL.</li>
        </ol>
        <div class="actions">
            <a class="btn btn-primary" href="index.php">Thử kết nối lại</a>
        </div>
    </section>
    <?php
    $content = (string) ob_get_clean();
    require BASE_PATH . '/app/Views/layouts/main.php';
    exit;
}

try {
    match ($route) {
        'dashboard' => (new DashboardController($pdo))->index(),
        'books' => (new BookController($pdo))->index(),
        'book-detail' => (new BookController($pdo))->detail(),
        'book-form' => (new BookController($pdo))->form(),
        'book-save' => (new BookController($pdo))->save(),
        'book-delete' => (new BookController($pdo))->delete(),
        'book-review-save' => (new BookController($pdo))->saveReview(),
        'book-review-delete' => (new BookController($pdo))->deleteReview(),
        'reviews' => (new ReviewController($pdo))->index(),
        'review-delete' => (new ReviewController($pdo))->delete(),
        'reservations' => (new ReservationController($pdo))->index(),
        'reservation-store' => (new ReservationController($pdo))->store(),
        'reservation-cancel' => (new ReservationController($pdo))->cancel(),
        'reservation-fulfill' => (new ReservationController($pdo))->fulfill(),
        'reservation-expire' => (new ReservationController($pdo))->expire(),
        'search-history-delete' => (new BookController($pdo))->deleteSearchHistory(),
        'search-history-clear' => (new BookController($pdo))->clearSearchHistory(),
        'cover' => (new BookController($pdo))->serveCover(),
        'categories' => (new CategoryController($pdo))->index(),
        'category-save' => (new CategoryController($pdo))->save(),
        'category-delete' => (new CategoryController($pdo))->delete(),
        'members' => (new MemberController($pdo))->index(),
        'member-form' => (new MemberController($pdo))->form(),
        'member-save' => (new MemberController($pdo))->save(),
        'member-delete' => (new MemberController($pdo))->delete(),
        'member-toggle' => (new MemberController($pdo))->toggleStatus(),
        'member-card' => (new MemberToolsController($pdo))->card(),
        'member-import' => (new MemberToolsController($pdo))->importForm(),
        'member-import-store' => (new MemberToolsController($pdo))->importStore(),
        'member-import-confirm' => (new MemberToolsController($pdo))->importConfirm(),
        'member-import-template' => (new MemberToolsController($pdo))->importTemplate(),
        'member-export' => (new MemberToolsController($pdo))->exportCsv(),
        'reports' => (new ReportController($pdo))->index(),
        'reports-export' => (new ReportController($pdo))->exportCsv(),
        'loans' => (new LoanController($pdo))->index(),
        'loan-create' => (new LoanController($pdo))->create(),
        'loan-store' => (new LoanController($pdo))->store(),
        'basket-add' => (new LoanController($pdo))->basketAdd(),
        'basket-remove' => (new LoanController($pdo))->basketRemove(),
        'basket-clear' => (new LoanController($pdo))->basketClear(),
        'loan-return' => (new LoanController($pdo))->returnBook(),
        'loan-renew' => (new LoanController($pdo))->renew(),
        'loans-export' => (new LoanController($pdo))->exportCsv(),
        'login' => (new AuthController($pdo))->login(),
        'register' => (new AuthController($pdo))->register(),
        'logout' => (new AuthController($pdo))->logout(),
        'change-password' => (new AuthController($pdo))->changePassword(),
        default => (static function (): void {
            Helpers::setFlash('error', 'Không tìm thấy trang yêu cầu.');
            Helpers::redirect(Helpers::url('dashboard'));
        })(),
    };
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    $pageTitle = 'Đã xảy ra lỗi hệ thống';
    $activeRoute = 'dashboard';
    $flash = null;
    ob_start();
    ?>
    <section class="card error-panel">
        <h1>Đã xảy ra lỗi hệ thống</h1>
        <p class="muted">Yêu cầu chưa thể xử lý lúc này. Vui lòng thử lại hoặc quay về trang chủ.</p>
        <div class="actions">
            <a class="btn btn-primary" href="index.php">Về trang chủ</a>
        </div>
    </section>
    <?php
    $content = (string) ob_get_clean();
    require BASE_PATH . '/app/Views/layouts/main.php';
}
