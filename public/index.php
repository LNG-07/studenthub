<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\BookController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\LoanController;
use App\Controllers\MemberController;
use App\Core\Database;
use App\Core\Helpers;

Helpers::sendSecurityHeaders();

$route = Helpers::inputStr($_GET, 'route', 'dashboard');

try {
    $pdo = Database::getConnection();

    match ($route) {
        'dashboard' => (new DashboardController($pdo))->index(),
        'books' => (new BookController($pdo))->index(),
        'book-detail' => (new BookController($pdo))->detail(),
        'book-form' => (new BookController($pdo))->form(),
        'book-save' => (new BookController($pdo))->save(),
        'book-delete' => (new BookController($pdo))->delete(),
        'cover' => (new BookController($pdo))->serveCover(),
        'categories' => (new CategoryController($pdo))->index(),
        'category-save' => (new CategoryController($pdo))->save(),
        'category-delete' => (new CategoryController($pdo))->delete(),
        'members' => (new MemberController($pdo))->index(),
        'member-form' => (new MemberController($pdo))->form(),
        'member-save' => (new MemberController($pdo))->save(),
        'member-delete' => (new MemberController($pdo))->delete(),
        'member-toggle' => (new MemberController($pdo))->toggleStatus(),
        'loans' => (new LoanController($pdo))->index(),
        'loan-create' => (new LoanController($pdo))->create(),
        'loan-store' => (new LoanController($pdo))->store(),
        'loan-return' => (new LoanController($pdo))->returnBook(),
        'loan-renew' => (new LoanController($pdo))->renew(),
        'loans-export' => (new LoanController($pdo))->exportCsv(),
        'login' => (new AuthController($pdo))->login(),
        'logout' => (new AuthController($pdo))->logout(),
        'change-password' => (new AuthController($pdo))->changePassword(),
        default => (static function (): void {
            http_response_code(404);
            Helpers::setFlash('error', 'Không tìm thấy trang yêu cầu.');
            Helpers::redirect(Helpers::url('dashboard'));
        })(),
    };
} catch (Throwable $e) {
    http_response_code(503);
    $pageTitle = 'Chưa kết nối được cơ sở dữ liệu';
    $activeRoute = 'dashboard';
    $flash = null;
    $errorMsg = $e->getMessage();
    ob_start();
    ?>
    <section class="card error-panel">
        <h1>Không thể kết nối cơ sở dữ liệu</h1>
        <p class="muted"><?= Helpers::e($errorMsg) ?></p>
        <ol class="setup-steps">
            <li>Khởi động Apache và MySQL trong XAMPP / WampServer.</li>
            <li>Sao chép <code>config/database.example.php</code> thành <code>config/database.php</code> và kiểm tra thông số <code>username</code>, <code>password</code>, <code>dbname</code>.</li>
            <li>Import file <code>database/schema.sql</code> vào MySQL (tạo CSDL <code>mini_library</code> và dữ liệu mẫu).</li>
        </ol>
        <div class="actions">
            <a class="btn btn-primary" href="index.php">Thử kết nối lại</a>
            <a class="btn btn-secondary" href="about.php">Xem trang giới thiệu nhóm</a>
        </div>
    </section>
    <?php
    $content = (string) ob_get_clean();
    require BASE_PATH . '/app/Views/layouts/main.php';
}
