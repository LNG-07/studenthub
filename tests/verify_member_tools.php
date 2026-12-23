<?php
declare(strict_types=1);

/**
 * Kiểm thử cho 3 chức năng: Thẻ thư viện, Báo cáo thống kê, Nhập độc giả từ CSV.
 * Chạy: php tests/verify_member_tools.php
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\MemberToolsController;
use App\Controllers\ReportController;
use App\Core\Database;
use App\Core\LibraryRules;
use App\Core\MemberCardRules;
use App\Core\MemberCsvImport;
use App\Core\MemberImportSession;
use App\Core\ReportCsv;
use App\Core\SvgBarChart;
use App\Models\MemberImportModel;
use App\Models\MemberModel;
use App\Models\ReportModel;

$failures = [];
$assertions = 0;

function expect(bool $cond, string $message): void
{
    global $failures, $assertions;
    $assertions++;
    if (!$cond) {
        $failures[] = $message;
    }
}

/** Render một view như BaseController (không kèm layout) để bắt lỗi runtime. */
function renderView(string $view, array $data): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require BASE_PATH . '/app/Views/' . $view . '.php';
    return (string) ob_get_clean();
}

$_SESSION = [];

// ---------- 1. SvgBarChart ----------
expect(SvgBarChart::niceMax(0) === 4, 'niceMax(0) = 4');
expect(SvgBarChart::niceMax(7) === 8, 'niceMax(7) = 8');
expect(SvgBarChart::niceMax(37) === 40, 'niceMax(37) = 40');
expect(SvgBarChart::niceMax(130) === 200, 'niceMax(130) = 200');
expect(SvgBarChart::render([], 'x') === '', 'Empty chart renders nothing');
$svg = SvgBarChart::render([['label' => '<b>12/2026', 'value' => 3]], 'Biểu đồ "test"');
expect(str_contains($svg, '<svg class="report-chart"'), 'Chart has svg root');
expect(!str_contains($svg, '<b>') && str_contains($svg, '&lt;b&gt;'), 'Chart labels are HTML-escaped');
expect(!str_contains($svg, 'style='), 'Chart must not use inline style (CSP)');

// ---------- 2. ReportModel thuần ----------
$buckets = ReportModel::monthBuckets('2026-01-15', '2026-12-21');
expect(count($buckets) === 12 && array_key_first($buckets) === '2026-01' && array_key_last($buckets) === '2026-12', 'monthBuckets covers 12 months');
expect(count(ReportModel::monthBuckets('2020-01-01', '2026-12-01')) === ReportModel::MAX_CHART_MONTHS, 'monthBuckets capped');
expect(ReportModel::monthBuckets('2026-12-01', '2026-01-01') === [], 'Reversed range gives no buckets');

$fake = [
    ['loan_date' => '2026-11-01', 'due_date' => '2026-11-10', 'return_date' => '2026-11-09', 'status' => 'returned', 'book_id' => 1, 'book_title' => 'A', 'book_author' => 'x', 'category_name' => 'CNTT', 'member_id' => 1, 'member_code' => 'M1', 'member_name' => 'An'],
    ['loan_date' => '2026-11-05', 'due_date' => '2026-11-10', 'return_date' => '2026-11-15', 'status' => 'returned', 'book_id' => 1, 'book_title' => 'A', 'book_author' => 'x', 'category_name' => 'CNTT', 'member_id' => 2, 'member_code' => 'M2', 'member_name' => 'Bình'],
    ['loan_date' => '2026-12-01', 'due_date' => '2026-12-10', 'return_date' => null, 'status' => 'borrowed', 'book_id' => 2, 'book_title' => 'B', 'book_author' => 'y', 'category_name' => 'AI', 'member_id' => 1, 'member_code' => 'M1', 'member_name' => 'An'],
];
$agg = ReportModel::aggregate($fake, '2026-11-01', '2026-12-31');
expect($agg['total_loans'] === 3 && $agg['returned'] === 2 && $agg['returned_late'] === 1 && $agg['still_borrowed'] === 1, 'aggregate counts');
expect($agg['on_time_rate'] === 50.0, 'on_time_rate = 50%');
expect($agg['top_books'][0]['id'] === 1 && $agg['top_books'][0]['count'] === 2, 'top book');
expect($agg['top_members'][0]['id'] === 1 && $agg['top_members'][0]['count'] === 2, 'top member');
expect($agg['monthly'][0]['count'] === 2 && $agg['monthly'][1]['count'] === 1, 'monthly counts');
expect(ReportModel::aggregate([], '2026-11-01', '2026-11-30')['on_time_rate'] === null, 'No returns → rate null');

// ---------- 3. ReportController::resolveRange ----------
[$f, $t, $e] = ReportController::resolveRange('', '', '2026-12-21');
expect($f === '2026-01-01' && $t === '2026-12-21' && $e === null, 'Default range = 12 months');
[$f, $t, $e] = ReportController::resolveRange('2026-12-10', '2026-12-01', '2026-12-21');
expect($f === '2026-12-01' && $t === '2026-12-10' && $e !== null, 'Reversed range swapped');
[$f, , $e] = ReportController::resolveRange('2026-02-30', '', '2026-12-21');
expect($f === '2026-01-01' && $e !== null, 'Invalid date falls back');
[$f, $t, $e] = ReportController::resolveRange("2026-01-01' OR 1=1", '', '2026-12-21');
expect($f === '2026-01-01' && $e !== null, 'Injection-like date rejected');

// ---------- 4. MemberCsvImport ----------
$csv = "\xEF\xBB\xBF" . "Họ và tên;MSSV;E-mail;Số điện thoại;Trạng thái\r\n"
    . "Nguyễn Văn A;225009001;a@student.edu.vn;0901009001;Hoạt động\r\n"
    . ";;;;\r\n"
    . "Trần Thị B;225009002;b@student.edu.vn;0901009002;Khóa\r\n"
    . "X;bad code!;not-email;12;\r\n"
    . "Lê Văn C;225009001;A@student.edu.vn;0901009003;\r\n";
$parsed = MemberCsvImport::parse($csv);
expect($parsed['fatal'] === null, 'CSV with header parses');
expect(count($parsed['rows']) === 4, 'Blank line skipped, header excluded (4 rows)');
expect($parsed['rows'][0]['data']['member_code'] === '225009001' && $parsed['rows'][0]['data']['full_name'] === 'Nguyễn Văn A', 'Columns mapped by header (any order)');
expect($parsed['rows'][0]['errors'] === [] && $parsed['rows'][0]['data']['status'] === 'active', 'Row 1 valid, status active');
expect($parsed['rows'][1]['data']['status'] === 'locked' && $parsed['rows'][1]['errors'] === [], '"Khóa" → locked');
expect(isset($parsed['rows'][2]['errors']['member_code'], $parsed['rows'][2]['errors']['email'], $parsed['rows'][2]['errors']['phone'], $parsed['rows'][2]['errors']['full_name']), 'Invalid row reports all errors');
expect(isset($parsed['rows'][3]['errors']['member_code'], $parsed['rows'][3]['errors']['email']), 'Duplicate code/email within file detected (case-insensitive)');
expect($parsed['rows'][3]['line'] === 6, 'Line numbers are real file lines');

$noHeader = MemberCsvImport::parse("225009010,Phạm D,d@student.edu.vn,0901009010\n");
expect($noHeader['fatal'] === null && $noHeader['rows'][0]['errors'] === [] && $noHeader['rows'][0]['data']['email'] === 'd@student.edu.vn', 'CSV without header uses default column order');
expect(MemberCsvImport::parse('')['fatal'] !== null, 'Empty file rejected');
expect(MemberCsvImport::parse("\xFF\xFEabc,def\n")['fatal'] !== null, 'Non-UTF-8 rejected');
expect(MemberCsvImport::parse("MSSV,Email\n1,2\n")['fatal'] !== null, 'Header missing required columns rejected');
expect(MemberCsvImport::parse("MSSV,Họ tên,Email,SĐT\n")['fatal'] !== null, 'Header-only file rejected');
expect(MemberCsvImport::normalizeStatus('') === 'active', 'Empty status → active');
expect(MemberCsvImport::normalizeHeader('Mã thẻ/MSSV') === 'mathemssv', 'Header normalized');
$tpl = MemberCsvImport::parse(MemberCsvImport::templateCsv());
expect($tpl['fatal'] === null && count($tpl['rows']) === 2 && $tpl['rows'][0]['errors'] === [] && $tpl['rows'][1]['errors'] === [], 'Template CSV is itself valid');

// ---------- 5. Upload check ----------
expect(MemberToolsController::checkUpload(null) !== null, 'No file rejected');
expect(MemberToolsController::checkUpload(['error' => UPLOAD_ERR_NO_FILE]) !== null, 'UPLOAD_ERR_NO_FILE rejected');
expect(MemberToolsController::checkUpload(['error' => UPLOAD_ERR_OK, 'size' => 10, 'name' => 'x.php', 'tmp_name' => __FILE__]) !== null, 'Non-.csv rejected');
expect(MemberToolsController::checkUpload(['error' => UPLOAD_ERR_OK, 'size' => 10, 'name' => 'x.csv', 'tmp_name' => __FILE__]) !== null, 'Non-uploaded tmp file rejected');
expect(MemberToolsController::checkUpload(['error' => UPLOAD_ERR_OK, 'size' => MemberCsvImport::MAX_BYTES + 1, 'name' => 'x.csv', 'tmp_name' => __FILE__]) !== null, 'Oversize rejected');

// ---------- 6. Tích hợp CSDL (SQLite) ----------
$tmpDb = sys_get_temp_dir() . '/studenthub_tools_' . bin2hex(random_bytes(6)) . '.sqlite';
try {
    $pdo = Database::connect(['driver' => 'sqlite', 'sqlite_path' => $tmpDb]);
    Database::initSqliteSchema($pdo);
    $memberModel = new MemberModel($pdo);
    $importModel = new MemberImportModel($pdo);
    $before = count($memberModel->all());

    // Báo cáo trên dữ liệu mẫu (4 phiếu, 11/2026–12/2026)
    $reportModel = new ReportModel($pdo);
    $report = $reportModel->build('2026-11-01', '2026-12-31', '2026-12-21');
    expect($report['total_loans'] === 4, 'Seed report: 4 loans');
    expect($report['returned'] === 1 && $report['returned_late'] === 0 && $report['on_time_rate'] === 100.0, 'Seed report: 1 returned on time');
    expect($report['outstanding']['count'] === 2, 'Seed: 2 loans overdue on 2026-12-21');
    expect($report['outstanding']['estimated_fine'] === (16 + 11) * 5000, 'Seed: estimated fine 135.000');
    expect($report['fines_collected'] === 0, 'Seed: no fines collected');
    expect(is_int($report['new_members']), 'new_members is int');
    expect(count($report['categories']) >= 1, 'Category breakdown present');

    // Nhập CSV: 1 dòng trùng CSDL, 2 dòng mới hợp lệ, 1 dòng lỗi
    $importCsv = "MSSV,Họ tên,Email,SĐT\n"
        . "225002005,Trùng mã,new1@student.edu.vn,0901000001\n"
        . "225009101,Người Mới Một,new2@student.edu.vn,0901000002\n"
        . "225009102,Người Mới Hai,new3@student.edu.vn,0901000003\n"
        . "225009103,Thiếu email,,0901000004\n";
    $rows = $importModel->markExisting(MemberCsvImport::parse($importCsv)['rows']);
    expect(isset($rows[0]['errors']['member_code']), 'Existing member_code flagged');
    expect($rows[1]['errors'] === [] && $rows[2]['errors'] === [], 'New rows valid');
    expect(isset($rows[3]['errors']['email']), 'Missing email flagged');
    $inserted = $importModel->importValid($rows);
    expect($inserted === 2 && count($memberModel->all()) === $before + 2, 'importValid inserts only valid rows');

    // Giao dịch: nếu 1 dòng lỗi CSDL thì không thêm dòng nào
    $forced = [
        ['line' => 2, 'data' => ['member_code' => '225009201', 'full_name' => 'Rollback A', 'email' => 'rb1@student.edu.vn', 'phone' => '0901000011', 'status' => 'active'], 'errors' => []],
        ['line' => 3, 'data' => ['member_code' => '225009101', 'full_name' => 'Trùng', 'email' => 'rb2@student.edu.vn', 'phone' => '0901000012', 'status' => 'active'], 'errors' => []],
    ];
    $threw = false;
    try {
        $importModel->importValid($forced);
    } catch (RuntimeException $ex) {
        $threw = true;
    }
    expect($threw && count($memberModel->all()) === $before + 2, 'Failed import is rolled back completely');

    // Render 3 view mới
    $html = renderView('reports/index', ['report' => $report, 'from' => '2026-11-01', 'to' => '2026-12-31', 'today' => '2026-12-21', 'rangeError' => null]);
    expect(str_contains($html, 'Báo cáo thống kê') && str_contains($html, 'report-chart') && str_contains($html, '135.000'), 'Report view renders chart & KPIs');
    expect(!preg_match('/\sstyle\s*=/', $html), 'Report view has no inline style (CSP)');

    $cardMembers = [$memberModel->find(4), ['id' => 9, 'member_code' => 'LOCK01', 'full_name' => '<script>x</script>', 'email' => 'l@x.vn', 'phone' => '0900000000', 'status' => 'locked', 'created_at' => '2026-12-01 08:00:00']];
    $html = renderView('members/card', ['members' => $cardMembers, 'single' => false, 'keyword' => '']);
    expect(substr_count($html, 'class="member-card-logo"') === 2 && str_contains($html, 'qr-svg') && str_contains($html, 'barcode-svg'), 'Card view renders QR & barcode');
    expect(str_contains($html, '225002059') && str_contains($html, 'ĐÃ KHÓA'), 'Card shows code & locked stamp');
    expect(!str_contains($html, '<script>x') && !preg_match('/\sstyle\s*=/', $html), 'Card view escapes data, no inline style');

    $html = renderView('members/import', ['result' => ['file_name' => 'a.csv', 'rows' => $rows, 'total' => 4, 'valid' => 2, 'invalid' => 2, 'inserted' => 2, 'dry_run' => false, 'fatal' => null]]);
    expect(str_contains($html, 'Đã thêm 2 độc giả') && str_contains($html, 'enctype="multipart/form-data"') && str_contains($html, 'name="_csrf"'), 'Import view renders result, upload form & CSRF');
    $html = renderView('members/import', ['result' => null]);
    expect(str_contains($html, 'Tải file mẫu'), 'Import view renders empty form');
} finally {
    $pdo = null;
    @unlink($tmpDb);
}

// ---------- 8. A1: Xuất báo cáo CSV ----------
$csvReport = ReportModel::aggregate($fake, '2026-11-01', '2026-12-31');
$csvReport['fines_collected'] = 15000;
$csvReport['outstanding'] = ['count' => 1, 'estimated_fine' => 55000];
$csvReport['new_members'] = 2;
$csvReport['top_books'][0]['title'] = '=HYPERLINK("http://evil")';
$csvRows = ReportCsv::rows($csvReport);
$flat = array_merge(...array_map(static fn (array $r): array => $r === [] ? [''] : $r, $csvRows));
expect(in_array('Lượt mượn', $flat, true) && in_array('3', $flat, true), 'CSV has total loans');
expect(in_array('50,0', $flat, true), 'CSV on-time rate uses decimal comma');
expect(in_array('15000', $flat, true) && in_array('55000', $flat, true), 'CSV has fines');
expect(!in_array('=HYPERLINK("http://evil")', $flat, true) && in_array("'=HYPERLINK(\"http://evil\")", $flat, true), 'CSV neutralizes formula injection');
expect(in_array('11/2026', $flat, true) && in_array('12/2026', $flat, true), 'CSV has monthly rows');
expect(ReportCsv::filename('2026-11-01', '2026-12-31') === 'bao-cao-thu-vien-2026-11-01_2026-12-31.csv', 'CSV filename');

// ---------- 9. A2: So sánh với kỳ trước ----------
expect(ReportModel::previousRange('2026-12-01', '2026-12-31') === ['2026-10-31', '2026-11-30'], 'previousRange: 31-day month');
expect(ReportModel::previousRange('2026-03-01', '2026-03-01') === ['2026-02-28', '2026-02-28'], 'previousRange: single day');
expect(ReportModel::previousRange('2026-01-01', '2026-12-31') === ['2025-01-01', '2025-12-31'], 'previousRange: full year');
expect(ReportModel::changePercent(15, 10) === 50.0 && ReportModel::changePercent(5, 10) === -50.0, 'changePercent up/down');
expect(ReportModel::changePercent(3, 0) === null && ReportModel::changePercent(0, 4) === -100.0, 'changePercent with zero');

$tmpDb2 = sys_get_temp_dir() . '/studenthub_tools2_' . bin2hex(random_bytes(6)) . '.sqlite';
try {
    $pdo2 = Database::connect(['driver' => 'sqlite', 'sqlite_path' => $tmpDb2]);
    Database::initSqliteSchema($pdo2);
    $rm = new ReportModel($pdo2);
    $sumNov = $rm->summary('2026-11-01', '2026-11-30');
    $sumDec = $rm->summary('2026-12-01', '2026-12-31');
    expect($sumNov['total_loans'] === 3 && $sumDec['total_loans'] === 1, 'summary counts loans per period (seed: 3 in Nov, 1 in Dec)');
    expect($sumNov['on_time_rate'] === 100.0 && $sumDec['on_time_rate'] === null, 'summary on-time rate');

    $rep = $rm->build('2026-12-01', '2026-12-31', '2026-12-21');
    $html = renderView('reports/index', ['report' => $rep, 'previous' => $sumNov, 'from' => '2026-12-01', 'to' => '2026-12-31', 'today' => '2026-12-21', 'rangeError' => null]);
    expect(str_contains($html, '▼ -66,7%') && str_contains($html, 'kpi-delta is-bad'), 'Loans down 66.7% shown as bad');
    expect(str_contains($html, 'So sánh với kỳ trước: 01/11/2026'), 'Previous period label shown');
    expect(str_contains($html, 'reports-export') && !preg_match('/\sstyle\s*=/', $html), 'Export button present, no inline style');

    // ---------- 10. A3: Thống kê đặt trước & đánh giá ----------
    $pdo2->exec("INSERT INTO reservations (reservation_code, book_id, member_id, status, reserved_date) VALUES
        ('DT-1', 1, 1, 'fulfilled', '2026-12-02'),
        ('DT-2', 1, 2, 'fulfilled', '2026-12-03'),
        ('DT-3', 3, 3, 'expired',   '2026-12-04'),
        ('DT-4', 1, 4, 'pending',   '2026-12-05'),
        ('DT-5', 2, 5, 'cancelled', '2026-11-05')");
    $pdo2->exec("INSERT INTO book_reviews (book_id, member_id, reviewer_name, rating, comment, created_at) VALUES
        (1, 1, 'An', 5, 'Hay', '2026-12-10 09:00:00'),
        (1, 2, 'Bình', 4, 'Tốt', '2026-12-31 23:59:00'),
        (2, 3, 'Chi', 3, 'Ổn', '2026-12-15 10:00:00'),
        (2, 4, 'Dũng', 1, 'Cũ', '2026-11-20 10:00:00')");
    $resStats = $rm->reservationStats('2026-12-01', '2026-12-31');
    expect($resStats !== null && $resStats['total'] === 4, 'Reservations in range: 4 (November one excluded)');
    expect($resStats['by_status']['fulfilled'] === 2 && $resStats['by_status']['expired'] === 1 && $resStats['by_status']['pending'] === 1, 'Reservations by status');
    expect($resStats['fulfill_rate'] === 66.7, 'Fulfill rate = 2 / (2 fulfilled + 1 expired)');
    expect($resStats['waiting_now'] === 1, 'Currently waiting = 1 pending');
    expect($resStats['top_books'][0]['id'] === 1 && $resStats['top_books'][0]['count'] === 3, 'Most reserved book');
    expect(ReportModel::fulfillRate(['pending' => 3]) === null, 'No closed reservations → rate null');

    $revStats = $rm->reviewStats('2026-12-01', '2026-12-31');
    expect($revStats !== null && $revStats['total'] === 3, 'Reviews in range: 3 (includes 23:59 on last day, excludes November)');
    expect($revStats['average'] === 4.0 && $revStats['by_star'][5] === 1 && $revStats['by_star'][1] === 0, 'Average rating & star breakdown');
    expect($revStats['top_rated'][0]['id'] === 1 && $revStats['top_rated'][0]['average'] === 4.5, 'Top rated book');

    $rep3 = $rm->build('2026-12-01', '2026-12-31', '2026-12-21');
    $html = renderView('reports/index', ['report' => $rep3, 'previous' => $sumNov, 'from' => '2026-12-01', 'to' => '2026-12-31', 'today' => '2026-12-21', 'rangeError' => null]);
    expect(str_contains($html, 'Đặt trước sách') && str_contains($html, '66,7%') && str_contains($html, '4,0 ★') && str_contains($html, '4,5 ★'), 'Report view shows reservation & review stats');
    $flat3 = array_merge(...array_map(static fn (array $r): array => $r === [] ? [''] : $r, ReportCsv::rows($rep3)));
    expect(in_array('ĐẶT TRƯỚC SÁCH', $flat3, true) && in_array('ĐÁNH GIÁ SÁCH', $flat3, true) && in_array('66,7', $flat3, true), 'CSV includes reservation & review sections');
} finally {
    $pdo2 = null;
    @unlink($tmpDb2);
}

// ---------- 11. B1: Mặt sau thẻ ----------
$rules = MemberCardRules::lines();
expect(count($rules) === 5, 'Card back has 5 rules');
expect(str_contains($rules[0], (string) LibraryRules::MAX_ACTIVE_LOANS) && str_contains($rules[0], (string) LibraryRules::DEFAULT_LOAN_DAYS), 'Rule 1 uses live loan limits');
expect(str_contains($rules[1], '5.000 đ'), 'Rule 2 shows daily fine');
expect(str_contains($rules[3], (string) LibraryRules::MAX_ACTIVE_RESERVATIONS) && str_contains($rules[3], (string) LibraryRules::RESERVATION_HOLD_DAYS), 'Rule 4 uses reservation limits');
$backMember = ['id' => 4, 'member_code' => '225002059', 'full_name' => 'Nguyễn Quốc Vượng', 'email' => 'v@x.vn', 'phone' => '0900000000', 'status' => 'active', 'created_at' => '2026-12-01'];
$html = renderView('members/card', ['members' => [$backMember], 'single' => true, 'keyword' => '', 'withBack' => true, 'memberId' => 4]);
expect(str_contains($html, 'member-card-back') && str_contains($html, 'NỘI QUY THƯ VIỆN') && str_contains($html, 'Chữ ký chủ thẻ'), 'Card view renders back side');
expect(str_contains($html, 'back=0') && str_contains($html, 'Chỉ in mặt trước'), 'Toggle link to hide back side');
$html = renderView('members/card', ['members' => [$backMember], 'single' => true, 'keyword' => '', 'withBack' => false, 'memberId' => 4]);
expect(!str_contains($html, 'member-card-back') && str_contains($html, 'back=1'), 'Back side hidden when withBack=false');

// ---------- 12. C1: Xem trước rồi xác nhận ----------
$sess = [];
$previewRows = MemberCsvImport::parse("MSSV,Họ tên,Email,SĐT\n225009301,Xem Trước,p1@student.edu.vn,0901009301\nbad!,X,no,1\n")['rows'];
$tok = MemberImportSession::save($sess, $previewRows, 'p.csv', 1000);
expect(strlen($tok) === 32 && isset($sess[MemberImportSession::KEY]), 'Preview saved in session with token');
expect(MemberImportSession::take($sess, 'wrong-token', 1001) === null && isset($sess[MemberImportSession::KEY]), 'Wrong token rejected, preview kept');
$taken = MemberImportSession::take($sess, $tok, 1001);
expect($taken !== null && $taken['file_name'] === 'p.csv' && count($taken['rows']) === 2, 'Correct token returns preview');
expect(MemberImportSession::take($sess, $tok, 1002) === null, 'Token is single-use');
$tok2 = MemberImportSession::save($sess, $previewRows, 'p.csv', 1000);
expect(MemberImportSession::take($sess, $tok2, 1000 + MemberImportSession::TTL_SECONDS + 1) === null && !isset($sess[MemberImportSession::KEY]), 'Expired preview rejected and cleared');
expect(MemberToolsController::countValid($previewRows) === 1, 'countValid');

$html = renderView('members/import', ['result' => ['file_name' => 'p.csv', 'rows' => $previewRows, 'total' => 2, 'valid' => 1, 'invalid' => 1, 'inserted' => 0, 'dry_run' => true, 'fatal' => null, 'confirm_token' => 'abc123']]);
expect(str_contains($html, 'member-import-confirm') && str_contains($html, 'name="import_token" value="abc123"') && str_contains($html, 'Xác nhận nhập 1 độc giả'), 'Preview renders confirm form with token');
expect(str_contains($html, 'name="mode" value="preview"') && str_contains($html, 'name="mode" value="import"'), 'Upload form has preview & import buttons');

// ---------- 13. C2: Xuất danh sách độc giả ----------
$exportMembers = [
    ['member_code' => '225009401', 'full_name' => '=cmd|calc', 'email' => 'e1@student.edu.vn', 'phone' => '+84 901 009 401', 'status' => 'active'],
    ['member_code' => '225009402', 'full_name' => 'Trần Khóa', 'email' => 'e2@student.edu.vn', 'phone' => '0901009402', 'status' => 'locked'],
];
$expRows = MemberCsvImport::exportRows($exportMembers);
expect($expRows[0] === MemberCsvImport::HEADER && count($expRows) === 3, 'Export has header + 2 rows');
expect($expRows[1][1] === "'=cmd|calc" && $expRows[1][3] === "'+84 901 009 401", 'Export neutralizes formula-like cells');
expect($expRows[2][4] === 'locked', 'Export keeps status');
expect(MemberCsvImport::unescapeCell("'+84 901") === '+84 901' && MemberCsvImport::unescapeCell("O'Brien") === "O'Brien" && MemberCsvImport::unescapeCell("'abc") === "'abc", 'unescapeCell only strips csvSafeCell prefix');

// Xuất ra rồi nhập lại phải ra đúng dữ liệu (round-trip)
$fh = fopen('php://temp', 'r+b');
foreach ($expRows as $r) {
    fputcsv($fh, $r, ',', '"', '');
}
rewind($fh);
$roundTrip = MemberCsvImport::parse((string) stream_get_contents($fh));
fclose($fh);
expect($roundTrip['fatal'] === null && count($roundTrip['rows']) === 2, 'Exported file parses back');
expect($roundTrip['rows'][0]['data']['phone'] === '+84 901 009 401' && $roundTrip['rows'][0]['data']['full_name'] === '=cmd|calc', 'Round-trip restores escaped phone & name');
expect($roundTrip['rows'][1]['errors'] === [] && $roundTrip['rows'][1]['data']['status'] === 'locked' && $roundTrip['rows'][1]['data']['full_name'] === 'Trần Khóa', 'Round-trip normal row is valid and identical');

// Bản cài đặt cũ chưa có bảng reservations / book_reviews → trả null, không lỗi trang
$legacy = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$legacyModel = new ReportModel($legacy);
expect($legacyModel->reservationStats('2026-12-01', '2026-12-31') === null && $legacyModel->reviewStats('2026-12-01', '2026-12-31') === null, 'Missing tables → null instead of crash');

// ---------- 7. Route đã được đăng ký ----------
$index = (string) file_get_contents(BASE_PATH . '/public/index.php');
foreach (['member-card', 'member-import', 'member-import-store', 'member-import-template', 'member-import-confirm', 'member-export', 'reports', 'reports-export'] as $route) {
    expect(str_contains($index, "'{$route}' =>"), "Route {$route} registered");
}

if (!empty($failures)) {
    fwrite(STDERR, "[RED] {$assertions} assertions, " . count($failures) . " failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}
echo "[GREEN] All {$assertions} assertions passed.\n";
exit(0);
