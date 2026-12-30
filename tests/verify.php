<?php
declare(strict_types=1);

/**
 * Bộ kiểm thử tự động Zero-Fixture (Pure Core + Integration MVC/PDO/Transaction + 7V Security)
 */

$rootDir = dirname(__DIR__);
$failures = [];
$assertions = 0;

function check(bool $cond, string $message): void
{
    global $failures, $assertions;
    $assertions++;
    if (!$cond) {
        $failures[] = $message;
    }
}

// 1. Pre-flight [Thành viên: Nguyễn Hữu Lâm]: duyệt đệ quy mọi file .php (bỏ qua vendor/.git) và chạy `PHP_BINARY -l`
$phpFiles = [];
$it = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS),
        static fn (SplFileInfo $file): bool => !($file->isDir() && in_array($file->getFilename(), ['.git', 'vendor'], true))
    )
);
foreach ($it as $fileInfo) {
    if ($fileInfo->isFile() && strtolower($fileInfo->getExtension()) === 'php') {
        $phpFiles[] = $fileInfo->getPathname();
    }
}
sort($phpFiles);
foreach ($phpFiles as $path) {
    $out = [];
    $code = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    check($code === 0, 'Syntax error in ' . $path . ': ' . implode(' | ', $out));
}

// 2. Nạp bootstrap và Core
$bootstrap = $rootDir . '/app/bootstrap.php';
check(is_file($bootstrap), 'Missing app/bootstrap.php');
if (!is_file($bootstrap)) {
    fwrite(STDERR, "[RED] Bootstrap missing. Failures:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}

require_once $bootstrap;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\DashboardModel;
use App\Models\LoanModel;
use App\Models\MemberModel;

// 3. Pure Core unit checks (LibraryRules)
check(LibraryRules::strLenUtf8('Nguyễn Trung Kiên') === 17, 'UTF-8 string length mismatch');
check(LibraryRules::calculateOverdueDays('2026-12-01', '2026-12-01') === 0, 'Same day overdue must be 0');
check(LibraryRules::calculateOverdueDays('2026-12-05', '2026-12-01') === 0, 'Before due date must be 0');
check(LibraryRules::calculateOverdueDays('2026-12-01', '2026-12-06') === 5, 'Overdue 5 days expected');
check(LibraryRules::calculateFine('2026-12-01', '2026-12-06') === 25000, 'Fine 5 * 5000 = 25000 expected');

$bookErr = LibraryRules::validateBook([
    'category_id' => '1',
    'isbn' => '123',
    'title' => '',
    'author' => '',
    'publish_year' => '1800',
    'total_copies' => '2',
], 3);
check(isset($bookErr['errors']['title'], $bookErr['errors']['author'], $bookErr['errors']['isbn'], $bookErr['errors']['publish_year'], $bookErr['errors']['total_copies']), 'validateBook must reject invalid fields and copies < borrowed');

$bookFloatCopies = LibraryRules::validateBook([
    'category_id' => '1',
    'isbn' => '978-604-123-456-7',
    'title' => 'Lập trình Web PHP',
    'author' => 'Nhóm 6',
    'publish_year' => '2025',
    'total_copies' => '3.5',
], 0);
check(isset($bookFloatCopies['errors']['total_copies']), 'validateBook must reject non-integer total_copies');

$bookOk = LibraryRules::validateBook([
    'category_id' => '1',
    'isbn' => '978-604-123-456-7',
    'title' => 'Lập trình Web PHP',
    'author' => 'Nhóm 6',
    'publisher' => 'NXB Giáo Dục',
    'publish_year' => '2025',
    'total_copies' => '5',
    'shelf_location' => 'A1-02',
], 2);
check(empty($bookOk['errors']) && $bookOk['data']['available_copies'] === 3, 'validateBook must compute available_copies = new_total - borrowed');

$loanMaxErr = LibraryRules::validateLoanRequest('2026-12-01', '2026-12-15', 'active', 5, 2, false);
check(!empty($loanMaxErr), 'Must reject loan when activeLoanCount >= 5');

$loanLockedErr = LibraryRules::validateLoanRequest('2026-12-01', '2026-12-15', 'locked', 0, 2, false);
check(!empty($loanLockedErr), 'Must reject loan when member is locked');

$loanDupErr = LibraryRules::validateLoanRequest('2026-12-01', '2026-12-15', 'active', 1, 2, true);
check(!empty($loanDupErr), 'Must reject duplicate active loan of same book');

$loanRangeErr = LibraryRules::validateLoanRequest('2026-12-15', '2026-12-10', 'active', 0, 2, false);
check(!empty($loanRangeErr), 'Must reject due_date < loan_date');

check(LibraryRules::isSafeUploadFilename('0123456789abcdef0123456789abcdef.jpg') === true, 'Safe upload filename rejected');
check(LibraryRules::isSafeUploadFilename('../../config/database.example.php') === false, 'Path traversal must be rejected');
check(LibraryRules::isSafeUploadFilename('shell.php') === false, 'Non-image extension must be rejected');

$badUpload = LibraryRules::validateCoverUpload([
    'error' => UPLOAD_ERR_OK,
    'size' => 1024,
    'name' => 'shell.php.jpg',
    'tmp_name' => __FILE__,
], 'application/x-php');
check(!empty($badUpload['error']), 'Fake PHP image mime must be rejected');

// 4. Integration DB (PDO SQLite in-memory/temp file)
$tmpDb = sys_get_temp_dir() . '/studenthub_verify_' . bin2hex(random_bytes(6)) . '.sqlite';
try {
    $pdo = Database::connect([
        'driver' => 'sqlite',
        'sqlite_path' => $tmpDb,
    ]);
    Database::initSqliteSchema($pdo);

    $catModel = new CategoryModel($pdo);
    $bookModel = new BookModel($pdo);
    $memberModel = new MemberModel($pdo);
    $loanModel = new LoanModel($pdo);
    $dashModel = new DashboardModel($pdo);

    $stats = $dashModel->getOverviewStats('2026-12-17');
    check($stats['total_titles'] >= 8, 'Seed must have >= 8 book titles');
    check($stats['total_members'] >= 6, 'Seed must have >= 6 members');
    check($stats['active_loans'] >= 2, 'Seed must have active loans');

    // Check password hash in seed works for admin / 1234
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE username = :u');
    $stmt->execute([':u' => 'admin']);
    $adminRow = $stmt->fetch();
    check($adminRow !== false && password_verify('1234', $adminRow['password_hash']), 'Admin seed password must verify with 1234');

    // Test borrowing last available copy + concurrent exhaustion
    $catId = (int) $catModel->all()[0]['id'];
    $newBookId = $bookModel->create([
        'category_id' => $catId,
        'isbn' => '9786049998887',
        'title' => 'Kiểm thử phần mềm thực hành',
        'author' => 'Trần Kiểm Chứng',
        'publisher' => 'NXB ĐHQG',
        'publish_year' => 2026,
        'total_copies' => 1,
        'available_copies' => 1,
        'shelf_location' => 'C2-09',
        'cover_image' => null,
        'description' => 'Sách test tồn kho biên',
    ]);
    check($newBookId > 0, 'Create book failed');

    $members = $memberModel->all();
    $m1 = (int) $members[0]['id'];
    $m2 = (int) $members[1]['id'];

    $loanId = $loanModel->borrow($newBookId, $m1, '2026-12-01', '2026-12-10', 'Mượn test');
    check($loanId > 0, 'Borrow last copy failed');

    $bAfter = $bookModel->find($newBookId);
    check((int) $bAfter['available_copies'] === 0, 'Available copies must decrement to 0');

    $secondBorrowFailed = false;
    try {
        $loanModel->borrow($newBookId, $m2, '2026-12-02', '2026-12-12', 'Mượn vượt tồn kho');
    } catch (RuntimeException $ex) {
        $secondBorrowFailed = true;
    }
    check($secondBorrowFailed, 'Must block borrow when available_copies = 0');

    // Cannot delete book or member with active loan
    $delBookBlocked = false;
    try {
        $bookModel->delete($newBookId);
    } catch (RuntimeException $ex) {
        $delBookBlocked = true;
    }
    check($delBookBlocked, 'Must block deleting book with active loan');

    // Return book with 5 days overdue -> fine = 25000
    $retResult = $loanModel->returnBook($loanId, '2026-12-15');
    check($retResult['fine_amount'] === 25000, 'Return fine mismatch: ' . var_export($retResult, true));

    $bReturned = $bookModel->find($newBookId);
    check((int) $bReturned['available_copies'] === 1, 'Available copies must restore to 1 on return');

    // Double return must fail atomically without incrementing available_copies to 2
    $doubleReturnFailed = false;
    try {
        $loanModel->returnBook($loanId, '2026-12-15');
    } catch (RuntimeException $ex) {
        $doubleReturnFailed = true;
    }
    check($doubleReturnFailed, 'Double return must be rejected');
    $bAfterDouble = $bookModel->find($newBookId);
    check((int) $bAfterDouble['available_copies'] === 1, 'Available copies must remain 1 after rejected double return');

    // Cleanup test book/loan before counting
    // Note: loan history remains, so deleting category with books must also be blocked
    $delCatBlocked = false;
    try {
        $catModel->delete($catId);
    } catch (RuntimeException $ex) {
        $delCatBlocked = true;
    }
    check($delCatBlocked, 'Must block deleting category that still has books');

    // 5. 7-Vector Adversarial Tests (C')
    // 5a. Array injection / Null / Type safety (must not throw warnings/TypeError)
    check(Helpers::inputStr(['q' => ['nested' => 'x']], 'q', 'fallback') === 'fallback', 'inputStr must ignore array payload');
    check(Helpers::inputInt(['page' => ['bad']], 'page', 1) === 1, 'inputInt must ignore array payload');
    $arrBook = LibraryRules::validateBook(['title' => ['array'], 'isbn' => ['bad']]);
    check(isset($arrBook['errors']['title'], $arrBook['errors']['isbn']), 'validateBook must safely reject array fields');

    // 5b. Pagination boundary & SQLi safety
    $pNeg = $bookModel->paginate("' OR 1=1 --", 0, '', -5, 5);
    check($pNeg['page'] === 1 && $pNeg['total'] === 0, 'SQLi payload must be treated as literal search string and negative page clamped to 1');
    $pHigh = $bookModel->paginate('', 0, '', 999999, 5);
    check($pHigh['page'] === $pHigh['total_pages'], 'Oversized page must clamp to total_pages');

    // 5c. XSS & CSRF invariants
    $escaped = Helpers::e('<script>alert("xss")</script>');
    check(!str_contains($escaped, '<script>'), 'XSS payload must be HTML-escaped');
    $_SESSION = [];
    $tok = Helpers::csrfToken();
    check(Helpers::verifyCsrf($tok) === true && Helpers::verifyCsrf('wrong-token') === false, 'CSRF verification mismatch');

    // 5d. Loan max limit (5 books per member) & duplicate same book rejection
    $mQuota = (int) $members[4]['id']; // member 5 has 0 initial loans
    $availList = $bookModel->availableBooks();
    $borrowedIds = [];
    for ($i = 0; $i < 5; $i++) {
        $borrowedIds[] = $loanModel->borrow((int) $availList[$i]['id'], $mQuota, '2026-12-10', '2026-12-20');
    }
    $sixthBlocked = false;
    try {
        $loanModel->borrow((int) $availList[5]['id'], $mQuota, '2026-12-10', '2026-12-20');
    } catch (RuntimeException $ex) {
        $sixthBlocked = true;
    }
    check($sixthBlocked, 'Must enforce max 5 active loans per member in DB layer');
    foreach ($borrowedIds as $lid) {
        $loanModel->returnBook($lid, '2026-12-12');
    }

    // 6. Bug fixes & Practical Features Tests (Renewal, Book Detail Loans, CSV Formula Defense, Toggle Status, .htaccess)
    $rootHtaccess = is_file($rootDir . '/.htaccess') ? (string) file_get_contents($rootDir . '/.htaccess') : '';
    check(str_contains($rootHtaccess, '<FilesMatch'), 'Root .htaccess must include <FilesMatch> fallback when mod_rewrite is off');
    check(is_file($rootDir . '/storage/.htaccess'), 'storage/.htaccess must exist to protect storage directory');

    // 6a. CSV Formula Injection defense (CWE-1236)
    check(LibraryRules::csvSafeCell('=CMD()') === "'=CMD()", 'CSV cell starting with = must be neutralized');
    check(LibraryRules::csvSafeCell('+1+2') === "'+1+2", 'CSV cell starting with + must be neutralized');
    check(LibraryRules::csvSafeCell('@SUM(A1)') === "'@SUM(A1)", 'CSV cell starting with @ must be neutralized');
    check(LibraryRules::csvSafeCell('Nguyễn Trung Kiên') === 'Nguyễn Trung Kiên', 'Normal UTF-8 CSV cell must remain untouched');

    // 6b. Pure Core renewal rules
    $renOk = LibraryRules::validateRenewal('2026-12-01', '2026-12-15', 'borrowed', 'active', 7, '2026-12-12');
    check($renOk['error'] === null && $renOk['new_due_date'] === '2026-12-22', 'Valid renewal must extend due_date by 7 days');

    $renOverdue = LibraryRules::validateRenewal('2026-12-01', '2026-12-10', 'borrowed', 'active', 7, '2026-12-12');
    check($renOverdue['error'] !== null, 'Overdue loan must not be renewable');

    $renLocked = LibraryRules::validateRenewal('2026-12-01', '2026-12-15', 'borrowed', 'locked', 7, '2026-12-12');
    check($renLocked['error'] !== null, 'Locked member must not renew loan');

    $renExceed = LibraryRules::validateRenewal('2026-12-01', '2027-01-28', 'borrowed', 'active', 7, '2026-12-12');
    check($renExceed['error'] !== null, 'Renewal exceeding 60 total days must be rejected');

    // 6c. DB integration: renew loan + listByBook + member toggleStatus
    $renewLoanId = $loanModel->borrow((int) $availList[0]['id'], $mQuota, '2026-12-10', '2026-12-20', 'Test gia hạn');
    $newDue = $loanModel->renew($renewLoanId, 7, '2026-12-15');
    check($newDue === '2026-12-27', 'DB renew must return new due date 2026-12-27');

    $bookLoans = $loanModel->listByBook((int) $availList[0]['id']);
    check(count($bookLoans) >= 1, 'listByBook must return active/history loans for the book');

    $loanModel->returnBook($renewLoanId, '2026-12-16');

    $toggledTo = $memberModel->toggleStatus($mQuota);
    check($toggledTo === 'locked', 'toggleStatus must switch active -> locked');
    $toggledBack = $memberModel->toggleStatus($mQuota);
    check($toggledBack === 'active', 'toggleStatus must switch locked -> active');

    // 6d. Change password (Auth::changePassword) & 72-byte limit
    $adminRow = $pdo->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1")->fetch();
    $adminId = (int) $adminRow['id'];
    \App\Core\Auth::changePassword($pdo, $adminId, '1234', 'NewPass@456');
    check(\App\Core\Auth::attempt($pdo, 'admin', 'NewPass@456') === true, 'Auth must succeed with updated password');
    check(\App\Core\Auth::attempt($pdo, 'admin', '1234') === false, 'Old password must no longer work');

    $tooLongPass = false;
    try {
        \App\Core\Auth::changePassword($pdo, $adminId, 'NewPass@456', str_repeat('a', 73));
    } catch (RuntimeException $ex) {
        $tooLongPass = true;
    }
    check($tooLongPass, 'changePassword must reject passwords > 72 bytes');

    // 6e. BookModel::update relative available_copies preserves concurrent borrow
    $concBookId = $bookModel->create([
        'category_id' => $catId,
        'isbn' => '9786049997774',
        'title' => 'Sách kiểm tra cập nhật tương đối',
        'author' => 'Tác giả Test',
        'publisher' => null,
        'publish_year' => 2026,
        'total_copies' => 5,
        'available_copies' => 5,
        'shelf_location' => 'A9',
        'cover_image' => null,
        'description' => null,
    ]);
    $concLoanId = $loanModel->borrow($concBookId, $mQuota, '2026-12-10', '2026-12-20');
    // Caller updates total_copies from 5 -> 7 using stale available_copies=5; DB must compute 7 - 1 = 6
    $bookModel->update($concBookId, [
        'category_id' => $catId,
        'isbn' => '9786049997774',
        'title' => 'Sách kiểm tra cập nhật tương đối',
        'author' => 'Tác giả Test',
        'publisher' => null,
        'publish_year' => 2026,
        'total_copies' => 7,
        'available_copies' => 7,
        'shelf_location' => 'A9',
        'cover_image' => null,
        'description' => null,
    ]);
    $concAfter = $bookModel->find($concBookId);
    check((int) $concAfter['available_copies'] === 6, 'BookModel::update must preserve concurrent borrow (expected 6, got ' . ($concAfter['available_copies'] ?? 'null') . ')');

    // Reduce total_copies from 7 -> 3 while 1 is borrowed -> available_copies must become 2
    $bookModel->update($concBookId, [
        'category_id' => $catId,
        'isbn' => '9786049997774',
        'title' => 'Sách kiểm tra cập nhật tương đối',
        'author' => 'Tác giả Test',
        'publisher' => null,
        'publish_year' => 2026,
        'total_copies' => 3,
        'available_copies' => 3,
        'shelf_location' => 'A9',
        'cover_image' => null,
        'description' => null,
    ]);
    $concReduced = $bookModel->find($concBookId);
    check((int) $concReduced['available_copies'] === 2, 'BookModel::update downscale must compute 3 - 1 = 2');

    // Cannot reduce total_copies to 0 when 1 is borrowed
    $reduceBlocked = false;
    try {
        $bookModel->update($concBookId, [
            'category_id' => $catId,
            'isbn' => '9786049997774',
            'title' => 'Sách kiểm tra cập nhật tương đối',
            'author' => 'Tác giả Test',
            'publisher' => null,
            'publish_year' => 2026,
            'total_copies' => 0,
            'available_copies' => 0,
            'shelf_location' => 'A9',
            'cover_image' => null,
            'description' => null,
        ]);
    } catch (RuntimeException $ex) {
        $reduceBlocked = true;
    }
    check($reduceBlocked, 'BookModel::update must reject total_copies < borrowed');
    $loanModel->returnBook($concLoanId, '2026-12-12');

    // 6f. Regression tests for validation lengths, csvSafeCell, inputInt, no-op update, and note length
    $pubTooLong = LibraryRules::validateBook([
        'category_id' => 1,
        'isbn' => '978-604-001-999-9',
        'title' => 'Sách kiểm tra NXB',
        'author' => 'Tác giả',
        'publisher' => str_repeat('N', 151),
        'description' => str_repeat('M', 10001),
        'total_copies' => 1,
    ]);
    check(isset($pubTooLong['errors']['publisher']), 'validateBook must reject publisher > 150 chars');
    check(isset($pubTooLong['errors']['description']), 'validateBook must reject description > 10000 chars');

    $phoneTooLong = LibraryRules::validateMember([
        'member_code' => 'SV999',
        'full_name' => 'Nguyễn Văn Test',
        'email' => 'sv999@student.edu.vn',
        'phone' => '+84 (090) 123-456-789',
    ]);
    check(isset($phoneTooLong['errors']['phone']), 'validateMember must reject phone > 20 chars (VARCHAR(20))');

    $noteTooLong = false;
    try {
        $loanModel->borrow($concBookId, $mQuota, '2026-12-10', '2026-12-20', str_repeat('G', 256));
    } catch (RuntimeException $ex) {
        $noteTooLong = true;
    }
    check($noteTooLong, 'LoanModel::borrow must reject note > 255 chars');

    // No-op BookModel::update must not throw
    $noopOk = true;
    try {
        $bookModel->update($concBookId, [
            'category_id' => $catId,
            'isbn' => '9786049997774',
            'title' => 'Sách kiểm tra cập nhật tương đối',
            'author' => 'Tác giả Test',
            'publisher' => null,
            'publish_year' => 2026,
            'total_copies' => 3,
            'available_copies' => 3,
            'shelf_location' => 'A9',
            'cover_image' => null,
            'description' => null,
        ]);
    } catch (RuntimeException $ex) {
        $noopOk = false;
    }
    check($noopOk, 'BookModel::update no-op must succeed without false positive');

    check(LibraryRules::csvSafeCell("\n=1+1") === "'\n=1+1", 'CSV cell starting with LF + formula must be neutralized');
    check(LibraryRules::csvSafeCell(' =1+1') === "' =1+1", 'CSV cell starting with space + formula must be neutralized');
    check(Helpers::inputInt(['x' => '1e2'], 'x', 7) === 7, 'inputInt must reject scientific notation');
    check(Helpers::inputInt(['x' => '1.9'], 'x', 7) === 7, 'inputInt must reject floats');
    check(Helpers::inputInt(['x' => ' 42 '], 'x', 7) === 42, 'inputInt must trim and parse valid int');

    // Verify LoanController::exportCsv specifies explicit fputcsv $escape (PHP 8.4/8.5 safe)
    $loanCtrlSrc = (string) file_get_contents($rootDir . '/app/Controllers/LoanController.php');
    $totalFputcsv = preg_match_all('/\bfputcsv\s*\(/', $loanCtrlSrc);
    $safeFputcsv = preg_match_all('/\bfputcsv\s*\([^;]+,\s*[\'"]\s*[\'"]\s*\)/', $loanCtrlSrc);
    check($totalFputcsv > 0 && $totalFputcsv === $safeFputcsv, 'All fputcsv calls in LoanController::exportCsv must pass explicit escape parameter');

    // Verify SQLite schema includes loan indexes matching schema.sql
    $idxNames = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = 'loans'")->fetchAll(PDO::FETCH_COLUMN);
    check(in_array('idx_loans_status_due', $idxNames, true) && in_array('idx_loans_member_status', $idxNames, true), 'SQLite schema must include loan indexes');

    // 6g. Regression tests for Helpers::e non-scalar, LIKE wildcard escaping, and delete missing IDs
    check(Helpers::e(['nested']) === '', 'Helpers::e must return empty string for array without warning');
    check(Helpers::e(null) === '' && Helpers::e(0) === '0', 'Helpers::e must keep null and zero semantics');
    check($bookModel->paginate('%')['total'] === 0, 'BookModel::paginate must escape % LIKE wildcard');
    check($bookModel->paginate('_')['total'] === 0, 'BookModel::paginate must escape _ LIKE wildcard');
    check(count($loanModel->listLoans('all', '%', '2026-12-17')) === 0, 'LoanModel::listLoans must escape % LIKE wildcard');
    check(count($memberModel->all('%')) === 0, 'MemberModel::all must escape % LIKE wildcard');

    foreach ([
        'BookModel' => static fn () => $bookModel->delete(999999),
        'CategoryModel' => static fn () => $catModel->delete(999999),
        'MemberModel' => static fn () => $memberModel->delete(999999),
    ] as $label => $fn) {
        $missingThrew = false;
        try {
            $fn();
        } catch (RuntimeException $ex) {
            $missingThrew = true;
        }
        check($missingThrew, "{$label}::delete must throw RuntimeException for non-existent ID");
    }

    // 6h. Regression tests for UTF-8 password min length, CSRF rotation, and BaseController OB cleanup
    $shortUtf8Pass = false;
    try {
        \App\Core\Auth::changePassword($pdo, $adminId, 'NewPass@456', 'ếế');
    } catch (RuntimeException $ex) {
        $shortUtf8Pass = true;
    }
    check($shortUtf8Pass, 'changePassword must count UTF-8 chars, rejecting 2-char 6-byte password');

    $csrfBeforeLogin = Helpers::csrfToken();
    \App\Core\Auth::attempt($pdo, 'admin', $shortUtf8Pass ? 'NewPass@456' : 'ếế');
    $csrfAfterLogin = Helpers::csrfToken();
    check($csrfAfterLogin !== $csrfBeforeLogin, 'Auth::attempt must rotate CSRF token on login');
    \App\Core\Auth::logout();
    $csrfAfterLogout = Helpers::csrfToken();
    check($csrfAfterLogout !== $csrfAfterLogin, 'Auth::logout must rotate CSRF token on logout');

    $obController = new class($pdo) extends \App\Controllers\BaseController {
        public function renderMissing(): void
        {
            $this->render('__does_not_exist__');
        }
    };
    $obBefore = ob_get_level();
    try {
        @$obController->renderMissing();
    } catch (Throwable $ex) {
        // expected
    }
    $obAfter = ob_get_level();
    while (ob_get_level() > $obBefore) {
        ob_end_clean();
    }
    check($obAfter === $obBefore, 'BaseController::render must clean output buffer on exception');

    // 6i. Regression tests for full system overhaul (same-day loan, 1900/future year, formatVnd, overdue count, locked renew)
    check(Helpers::formatVnd(0) === '0 đ', 'formatVnd(0) must include currency suffix');
    check(empty(LibraryRules::validateLoanRequest('2026-12-17', '2026-12-17', 'active', 0, 1, false)), 'Same-day loan/return must be allowed');
    $y1900 = LibraryRules::validateBook([
        'category_id' => '1',
        'isbn' => '978-604-123-456-7',
        'title' => 'Sách cổ 1900',
        'author' => 'Tác giả',
        'publish_year' => '1900',
        'total_copies' => '1',
    ], 0, 2026);
    check(empty($y1900['errors']), 'publish_year 1900 must be valid');
    $yFuture = LibraryRules::validateBook([
        'category_id' => '1',
        'isbn' => '978-604-123-456-7',
        'title' => 'Sách tương lai',
        'author' => 'Tác giả',
        'publish_year' => '2035',
        'total_copies' => '1',
    ], 0, 2026);
    check(isset($yFuture['errors']['publish_year']), 'publish_year beyond currentYear+1 must be rejected');

    // Dashboard overdue_loans must only count status='borrowed' (not returned loans with due_date < today)
    $ovStats = $dashModel->getOverviewStats('2026-12-17');
    $actualBorrowedOverdue = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'borrowed' AND due_date < '2026-12-17'")->fetchColumn();
    check($ovStats['overdue_loans'] === $actualBorrowedOverdue, 'Dashboard overdue_loans must exclude returned loans');

    // Locked member cannot renew an active loan in DB layer
    $lockRenewLoanId = $loanModel->borrow((int) $availList[0]['id'], $mQuota, '2026-12-10', '2026-12-20');
    $memberModel->toggleStatus($mQuota); // active -> locked
    $lockedRenewBlocked = false;
    try {
        $loanModel->renew($lockRenewLoanId, 7, '2026-12-15');
    } catch (RuntimeException $ex) {
        $lockedRenewBlocked = true;
    }
    check($lockedRenewBlocked, 'LoanModel::renew must reject locked member');
    $memberModel->toggleStatus($mQuota); // locked -> active
    $loanModel->returnBook($lockRenewLoanId, '2026-12-15');

    // AuthController::changePassword must still enforce CSRF
    $authCtrlSrc = (string) file_get_contents($rootDir . '/app/Controllers/AuthController.php');
    check(str_contains($authCtrlSrc, "verifyPostCsrfOrRedirect('change-password')"), 'AuthController::changePassword must verify CSRF');

    // 6j. Book publishYear & sort filters + per-user frequent SearchHistoryModel
    $years = $bookModel->distinctPublishYears();
    check(in_array(2024, $years, true), 'distinctPublishYears must list 2024');
    $books2024 = $bookModel->paginate('', 0, '', 1, 20, 2024, 'title_asc');
    check($books2024['total'] >= 1, 'BookModel::paginate must filter by publishYear=2024');
    foreach ($books2024['items'] as $bItem) {
        check((int) $bItem['publish_year'] === 2024, 'Every item returned for publishYear=2024 must have publish_year=2024');
    }
    if (count($books2024['items']) >= 2) {
        check(strcmp((string) $books2024['items'][0]['title'], (string) $books2024['items'][1]['title']) <= 0, 'sort=title_asc must sort ascending');
    }

    $historyModel = new \App\Models\SearchHistoryModel($pdo);
    $historyModel->record($adminId, '   ', 0, '', 0, '');
    check(empty($historyModel->topForUser($adminId)), 'SearchHistoryModel::record must ignore empty filter');

    $historyModel->record($adminId, 'PHP', 1, 'available', 0, '');
    $historyModel->record($adminId, 'php', 1, 'available', 0, '');
    $historyModel->record($adminId, 'AI', 2, '', 2024, 'year_desc');
    $topAdmin = $historyModel->topForUser($adminId, 5);
    check(count($topAdmin) === 2, 'SearchHistoryModel must deduplicate case-insensitively');
    check((int) $topAdmin[0]['search_count'] === 2 && $topAdmin[0]['keyword'] === 'php', 'Most frequent search must rank first with count=2');
    check(in_array('php', $historyModel->topKeywordsForUser($adminId), true), 'topKeywordsForUser must include frequent keyword');

    \App\Core\Auth::register($pdo, 'reader01', 'Độc giả Test', 'Pass@123');
    $readerId = (int) $pdo->query("SELECT id FROM users WHERE username = 'reader01'")->fetchColumn();
    $historyModel->record($readerId, 'Toán', 3, '', 0, '');
    check(count($historyModel->topForUser($readerId)) === 1 && count($historyModel->topForUser($adminId)) === 2, 'Search history must be isolated per user');
    $historyModel->deleteOne($readerId, (int) $topAdmin[0]['id']);
    check(count($historyModel->topForUser($adminId)) === 2, 'deleteOne must not allow deleting another user history');
    $historyModel->deleteOne($adminId, (int) $topAdmin[1]['id']);
    check(count($historyModel->topForUser($adminId)) === 1, 'deleteOne must remove owned history item');
    $historyModel->clearForUser($adminId);
    check(empty($historyModel->topForUser($adminId)) && count($historyModel->topForUser($readerId)) === 1, 'clearForUser must only clear owned history');

    // 6k. BorrowBasket, batch borrowMultiple, and deleting book with only returned loans
    \App\Core\BorrowBasket::clear();
    check(\App\Core\BorrowBasket::add(1) && \App\Core\BorrowBasket::add(2), 'BorrowBasket must add distinct books');
    check(\App\Core\BorrowBasket::add(1) && \App\Core\BorrowBasket::count() === 2, 'BorrowBasket must deduplicate');
    \App\Core\BorrowBasket::add(3);
    \App\Core\BorrowBasket::add(4);
    \App\Core\BorrowBasket::add(5);
    check(\App\Core\BorrowBasket::add(6) === false && \App\Core\BorrowBasket::count() === 5, 'BorrowBasket must cap at MAX_ACTIVE_LOANS (5)');
    \App\Core\BorrowBasket::remove(2);
    check(!\App\Core\BorrowBasket::contains(2) && \App\Core\BorrowBasket::count() === 4, 'BorrowBasket::remove must remove book');
    \App\Core\BorrowBasket::clear();
    check(\App\Core\BorrowBasket::count() === 0, 'BorrowBasket::clear must empty basket');

    $batchBookA = (int) $availList[0]['id'];
    $batchBookB = (int) $availList[1]['id'];
    $availABefore = (int) $bookModel->find($batchBookA)['available_copies'];
    $availBBefore = (int) $bookModel->find($batchBookB)['available_copies'];
    $batchLoanIds = $loanModel->borrowMultiple([$batchBookA, $batchBookB], $mQuota, '2026-12-10', '2026-12-20', 'Mượn theo danh sách');
    check(count($batchLoanIds) === 2, 'borrowMultiple must create 2 loans');
    check((int) $bookModel->find($batchBookA)['available_copies'] === $availABefore - 1, 'borrowMultiple must decrement book A');
    check((int) $bookModel->find($batchBookB)['available_copies'] === $availBBefore - 1, 'borrowMultiple must decrement book B');

    // Batch exceeding quota (2 active + 4 requested = 6 > 5) must roll back completely
    $batchOverflow = false;
    try {
        $loanModel->borrowMultiple(
            [(int) $availList[2]['id'], (int) $availList[3]['id'], (int) $availList[4]['id'], (int) $availList[5]['id']],
            $mQuota,
            '2026-12-10',
            '2026-12-20'
        );
    } catch (RuntimeException $ex) {
        $batchOverflow = true;
    }
    check($batchOverflow, 'borrowMultiple exceeding quota must fail atomically');
    foreach ($batchLoanIds as $blid) {
        $loanModel->returnBook($blid, '2026-12-12');
    }

    // Book with only returned loans ($concBookId from 6e) can now be deleted cleanly
    $delReturnedOk = true;
    try {
        $bookModel->delete($concBookId);
    } catch (RuntimeException $ex) {
        $delReturnedOk = false;
    }
    check($delReturnedOk && $bookModel->find($concBookId) === null, 'BookModel::delete must allow deleting book whose loans are all returned');

    // 6l. BookReviewModel (ensureTable, create, summary, keyword search with ATTR_EMULATE_PREPARES=false, delete)
    $reviewModel = new \App\Models\BookReviewModel($pdo);
    $revId = $reviewModel->create((int) $availList[0]['id'], $mQuota, 'Độc giả Đánh Giá', 5, 'Sách rất dễ hiểu!');
    check($revId > 0, 'BookReviewModel::create must insert review');
    $revList = $reviewModel->getByBookId((int) $availList[0]['id']);
    check(count($revList) === 1 && (int) $revList[0]['rating'] === 5, 'getByBookId must return created review');
    $revSum = $reviewModel->getSummaryByBookId((int) $availList[0]['id']);
    check($revSum['count'] === 1 && $revSum['avg'] === 5.0, 'getSummaryByBookId must compute avg=5.0, count=1');
    check(count($reviewModel->listAll(5, 'dễ hiểu')) === 1, 'BookReviewModel::listAll must support keyword search with ATTR_EMULATE_PREPARES=false');
    check(count($reviewModel->listAll(0, '%')) === 0, 'BookReviewModel::listAll must escape LIKE % wildcard');
    $ratingCounts = $reviewModel->countByRating();
    check(($ratingCounts[5] ?? 0) >= 1, 'countByRating must reflect 5-star review');
    check($reviewModel->deleteById($revId) === true, 'deleteById must delete review');
    // 6m. Reservation / Hold Module (Pure Core + FIFO Queue + Auto-promote on Return + Fulfill + Cancel + Expire)
    check(empty(LibraryRules::validateReservationRequest('active', 0, 0, false, false)), 'Valid reservation request must pass');
    check(isset(LibraryRules::validateReservationRequest('locked', 0, 0, false, false)['member_id']), 'Locked member cannot reserve');
    check(isset(LibraryRules::validateReservationRequest('active', LibraryRules::MAX_ACTIVE_RESERVATIONS, 0, false, false)['member_id']), 'Reservation quota must be enforced');
    check(isset(LibraryRules::validateReservationRequest('active', 0, 1, false, false)['book_id']), 'Cannot reserve when copies are still available');
    check(isset(LibraryRules::validateReservationRequest('active', 0, 0, true, false)['book_id']), 'Active borrower cannot reserve same book');
    check(isset(LibraryRules::validateReservationRequest('active', 0, 0, false, true)['book_id']), 'Cannot create duplicate active reservation');

    $resModel = new \App\Models\ReservationModel($pdo);
    $resBookId = $bookModel->create([
        'category_id' => $catId,
        'isbn' => '9786049996661',
        'title' => 'Sách kiểm thử đặt trước giữ chỗ',
        'author' => 'Tác giả Hold',
        'publisher' => 'NXB Test',
        'publish_year' => 2026,
        'total_copies' => 1,
        'available_copies' => 1,
        'shelf_location' => 'R1-01',
        'cover_image' => null,
        'description' => null,
    ]);
    $mRes1 = (int) $members[0]['id'];
    $mRes2 = (int) $members[1]['id'];
    $mRes3 = (int) $members[2]['id'];
    $mRes4 = (int) $members[3]['id'];

    // Reject reservation while book is still available
    $resAvailBlocked = false;
    try {
        $resModel->create($resBookId, $mRes2, '2026-12-10');
    } catch (RuntimeException $ex) {
        $resAvailBlocked = true;
    }
    check($resAvailBlocked, 'ReservationModel::create must reject when available_copies > 0');

    // Borrow the only copy -> now available_copies = 0
    $resLoanId = $loanModel->borrow($resBookId, $mRes1, '2026-12-10', '2026-12-20');

    // Current borrower cannot reserve same book
    $resSelfBlocked = false;
    try {
        $resModel->create($resBookId, $mRes1, '2026-12-11');
    } catch (RuntimeException $ex) {
        $resSelfBlocked = true;
    }
    check($resSelfBlocked, 'Borrower must not be able to reserve same book');

    // Create 3 FIFO reservations
    $r1 = $resModel->create($resBookId, $mRes2, '2026-12-11', 'Cần gấp');
    $r2 = $resModel->create($resBookId, $mRes3, '2026-12-12', 'Hàng đợi 2');
    $r3 = $resModel->create($resBookId, $mRes4, '2026-12-13', 'Hàng đợi 3');
    check($r1 > 0 && $r2 > $r1 && $r3 > $r2, 'FIFO reservations must be created in order');

    // Duplicate reservation blocked
    $dupResBlocked = false;
    try {
        $resModel->create($resBookId, $mRes2, '2026-12-14');
    } catch (RuntimeException $ex) {
        $dupResBlocked = true;
    }
    check($dupResBlocked, 'Duplicate active reservation must be rejected');

    // Verify FIFO queue positions
    $bookQueue = $resModel->listActiveByBook($resBookId);
    check(count($bookQueue) === 3 && (int) $bookQueue[0]['queue_position'] === 1 && (int) $bookQueue[2]['queue_position'] === 3, 'FIFO queue positions must be 1, 2, 3');

    // Return book -> must auto-promote r1 to 'ready' with expires_at = 2026-12-18 (2026-12-15 + 3 days)
    $retWithHold = $loanModel->returnBook($resLoanId, '2026-12-15');
    check(is_array($retWithHold['ready_reservation']) && (int) $retWithHold['ready_reservation']['id'] === $r1, 'Returning book must promote oldest pending reservation');
    $r1Row = $resModel->find($r1);
    check($r1Row !== null && $r1Row['status'] === 'ready' && $r1Row['expires_at'] === '2026-12-18', 'Promoted reservation must be ready with 3-day hold expiry');

    // Cancel ready r1 -> must auto-promote r2 to 'ready'
    $cancelRes = $resModel->cancel($r1, '2026-12-16');
    check($cancelRes['promoted'] !== null && (int) $cancelRes['promoted']['id'] === $r2, 'Cancelling ready reservation must promote next pending');

    // Expire overdue r2 (expires_at = 2026-12-19, run expire on 2026-12-20) -> must expire r2 and promote r3
    $expRes = $resModel->expireOverdue('2026-12-20');
    check($expRes['expired_count'] === 1 && $expRes['promoted_count'] === 1, 'expireOverdue must expire r2 and promote r3');
    check($resModel->find($r2)['status'] === 'expired' && $resModel->find($r3)['status'] === 'ready', 'Statuses after expireOverdue must match');

    // Fulfill ready r3 into a loan -> decrements available_copies to 0 and marks r3 fulfilled
    $fulfilledLoanId = $resModel->fulfill($r3, '2026-12-20', '2027-01-03');
    check($fulfilledLoanId > 0, 'ReservationModel::fulfill must return created loan ID');
    check($resModel->find($r3)['status'] === 'fulfilled', 'Fulfilled reservation status must be fulfilled');
    check((int) $bookModel->find($resBookId)['available_copies'] === 0, 'Fulfilling reservation must decrement available_copies');

    // LIKE wildcard escaping in ReservationModel::listReservations
    check(count($resModel->listReservations('all', '%', '2026-12-20')) === 0, 'listReservations must escape % LIKE wildcard');

    // Clean up test loan & book
    $loanModel->returnBook($fulfilledLoanId, '2026-12-21');
    $bookModel->delete($resBookId);

    // 7. Contributor stats updater script (--dry-run)
    $statsScript = $rootDir . '/scripts/update-readme-stats.php';
    check(is_file($statsScript), 'Missing scripts/update-readme-stats.php');
    if (is_file($statsScript)) {
        $dryOut = [];
        $dryCode = 0;
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($statsScript) . ' --dry-run 2>&1', $dryOut, $dryCode);
        $dryText = implode("\n", $dryOut);
        check($dryCode === 0, 'update-readme-stats.php --dry-run failed: ' . $dryText);
        check(str_contains($dryText, 'Trần Tấn Sang') && str_contains($dryText, 'PHP'), 'Dry-run output must include contributor name and detected languages');
    }
} finally {
    if (isset($pdo)) {
        $pdo = null;
    }
    @unlink($tmpDb);
}

if (!empty($failures)) {
    fwrite(STDERR, "[RED] Failed {$assertions} assertions, " . count($failures) . " errors:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}

echo "[GREEN] All {$assertions} assertions passed.\n";
exit(0);
