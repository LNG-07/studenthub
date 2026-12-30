<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BorrowBasket;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\BookModel;
use App\Models\LoanModel;
use App\Models\MemberModel;
use RuntimeException;

final class LoanController extends BaseController
{
    public function index(): void
    {
        Auth::requireLogin();
        $loanModel = new LoanModel($this->pdo);

        $filter = Helpers::inputStr($_GET, 'filter', 'all');
        if (!in_array($filter, ['all', 'borrowed', 'overdue', 'returned'], true)) {
            $filter = 'all';
        }
        $keyword = Helpers::inputStr($_GET, 'q');
        $today = date('Y-m-d');

        $this->render('loans/index', [
            'activeRoute' => 'loans',
            'loans' => $loanModel->listLoans($filter, $keyword, $today),
            'filter' => $filter,
            'keyword' => $keyword,
            'today' => $today,
        ], 'Phiếu mượn trả — Thư viện mini');
    }

    public function create(): void
    {
        Auth::requireLogin();
        $bookModel = new BookModel($this->pdo);
        $memberModel = new MemberModel($this->pdo);

        $today = date('Y-m-d');
        $defaultDue = date('Y-m-d', strtotime('+' . LibraryRules::DEFAULT_LOAN_DAYS . ' days'));

        $this->render('loans/create', [
            'activeRoute' => 'loans',
            'books' => $bookModel->availableBooks(),
            'basketBooks' => $bookModel->findMany(BorrowBasket::all()),
            'members' => $memberModel->activeMembers(),
            'form' => [
                'member_id' => Helpers::inputInt($_GET, 'member_id'),
                'book_id' => Helpers::inputInt($_GET, 'book_id'),
                'loan_date' => $today,
                'due_date' => $defaultDue,
                'note' => '',
            ],
            'error' => null,
        ], 'Lập phiếu mượn — Thư viện mini');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('loans');

        $memberId = Helpers::inputInt($_POST, 'member_id');
        $rawBookIds = $_POST['book_ids'] ?? null;
        $isBatch = is_array($rawBookIds) && !empty($rawBookIds);
        $bookIds = $isBatch
            ? array_values(array_unique(array_filter(
                array_map(static fn (mixed $v): int => is_scalar($v) ? (int) $v : 0, $rawBookIds),
                static fn (int $id): bool => $id > 0
            )))
            : [];
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $loanDate = Helpers::inputStr($_POST, 'loan_date', date('Y-m-d'));
        $dueDate = Helpers::inputStr($_POST, 'due_date');
        $note = Helpers::inputStr($_POST, 'note');

        $loanModel = new LoanModel($this->pdo);
        try {
            if ($isBatch) {
                $created = $loanModel->borrowMultiple($bookIds, $memberId, $loanDate, $dueDate, $note);
                BorrowBasket::clear();
                Helpers::setFlash('success', 'Đã lập ' . count($created) . ' phiếu mượn và trừ tồn kho thành công.');
            } else {
                $loanModel->borrow($bookId, $memberId, $loanDate, $dueDate, $note);
                BorrowBasket::remove($bookId);
                Helpers::setFlash('success', 'Đã lập phiếu mượn và trừ tồn kho thành công.');
            }
            Helpers::redirect(Helpers::url('loans'));
        } catch (RuntimeException $e) {
            $bookModel = new BookModel($this->pdo);
            $memberModel = new MemberModel($this->pdo);
            $this->render('loans/create', [
                'activeRoute' => 'loans',
                'books' => $bookModel->availableBooks(),
                'basketBooks' => $bookModel->findMany(BorrowBasket::all()),
                'members' => $memberModel->activeMembers(),
                'form' => [
                    'member_id' => $memberId,
                    'book_id' => $bookId,
                    'loan_date' => $loanDate,
                    'due_date' => $dueDate,
                    'note' => $note,
                ],
                'error' => $e->getMessage(),
            ], 'Lập phiếu mượn — Thư viện mini');
        }
    }

    public function basketAdd(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveBasketReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyBasketCsrf($returnRoute, $bookId);

        $book = $bookId > 0 ? (new BookModel($this->pdo))->find($bookId) : null;
        if ($book === null) {
            Helpers::setFlash('error', 'Không tìm thấy đầu sách cần thêm.');
            $this->redirectBasketBack($returnRoute, $bookId);
        }
        if ((int) $book['available_copies'] <= 0) {
            Helpers::setFlash('warning', 'Đầu sách "' . $book['title'] . '" hiện đã mượn hết bản khả dụng.');
            $this->redirectBasketBack($returnRoute, $bookId);
        }
        if (BorrowBasket::contains($bookId)) {
            Helpers::setFlash('info', 'Sách "' . $book['title'] . '" đã có trong danh sách chọn mượn.');
            $this->redirectBasketBack($returnRoute, $bookId);
        }
        if (!BorrowBasket::add($bookId)) {
            Helpers::setFlash('warning', 'Danh sách chọn mượn đã đạt tối đa ' . LibraryRules::MAX_ACTIVE_LOANS . ' cuốn.');
            $this->redirectBasketBack($returnRoute, $bookId);
        }

        Helpers::setFlash('success', 'Đã thêm "' . $book['title'] . '" vào danh sách chọn mượn.');
        $this->redirectBasketBack($returnRoute, $bookId);
    }

    public function basketRemove(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveBasketReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyBasketCsrf($returnRoute, $bookId);

        BorrowBasket::remove($bookId);
        Helpers::setFlash('info', 'Đã bỏ sách khỏi danh sách chọn mượn.');
        $this->redirectBasketBack($returnRoute, $bookId);
    }

    public function basketClear(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveBasketReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyBasketCsrf($returnRoute, $bookId);

        BorrowBasket::clear();
        Helpers::setFlash('info', 'Đã bỏ toàn bộ sách khỏi danh sách chọn mượn.');
        $this->redirectBasketBack($returnRoute, $bookId);
    }

    private function resolveBasketReturnRoute(): string
    {
        $route = Helpers::inputStr($_POST, 'return_route', 'books');
        return in_array($route, ['books', 'book-detail', 'loan-create'], true) ? $route : 'books';
    }

    private function verifyBasketCsrf(string $returnRoute, int $bookId): void
    {
        if ($returnRoute === 'book-detail') {
            $this->verifyPostCsrfOrRedirect($bookId > 0 ? 'book-detail' : 'books', $bookId > 0 ? ['id' => $bookId] : []);
            return;
        }
        $this->verifyPostCsrfOrRedirect($returnRoute);
    }

    private function redirectBasketBack(string $returnRoute, int $bookId): never
    {
        if ($returnRoute === 'book-detail' && $bookId > 0) {
            Helpers::redirect(Helpers::url('book-detail', ['id' => $bookId]));
        }
        Helpers::redirect(Helpers::url($returnRoute));
    }

    public function returnBook(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('loans');

        $id = Helpers::inputInt($_POST, 'id');
        $today = date('Y-m-d');
        $loanModel = new LoanModel($this->pdo);

        try {
            $result = $loanModel->returnBook($id, $today);
            $holdMsg = '';
            if (!empty($result['ready_reservation']) && is_array($result['ready_reservation'])) {
                $res = $result['ready_reservation'];
                $holdMsg = ' Lưu ý giữ sách cho độc giả đặt trước: ' . $res['member_name']
                    . ' (' . $res['member_code'] . ') đến ' . Helpers::formatDate((string) $res['expires_at']) . '.';
            }
            if ($result['fine_amount'] > 0) {
                Helpers::setFlash(
                    'warning',
                    'Đã ghi nhận trả sách. Trễ hạn ' . $result['overdue_days'] . ' ngày — Tiền phạt: ' . Helpers::formatVnd($result['fine_amount']) . '.' . $holdMsg
                );
            } elseif ($holdMsg !== '') {
                Helpers::setFlash('info', 'Đã ghi nhận trả sách đúng hạn.' . $holdMsg);
            } else {
                Helpers::setFlash('success', 'Đã ghi nhận trả sách đúng hạn.');
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('loans'));
    }

    public function renew(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('loans');

        $id = Helpers::inputInt($_POST, 'id');
        $days = Helpers::inputInt($_POST, 'days', 7);
        $loanModel = new LoanModel($this->pdo);

        try {
            $newDue = $loanModel->renew($id, $days, date('Y-m-d'));
            Helpers::setFlash('success', 'Đã gia hạn phiếu mượn thêm ' . $days . ' ngày. Hạn trả mới: ' . Helpers::formatDate($newDue) . '.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('loans'));
    }

    public function exportCsv(): void
    {
        Auth::requireLogin();
        $loanModel = new LoanModel($this->pdo);

        $filter = Helpers::inputStr($_GET, 'filter', 'all');
        if (!in_array($filter, ['all', 'borrowed', 'overdue', 'returned'], true)) {
            $filter = 'all';
        }
        $keyword = Helpers::inputStr($_GET, 'q');
        $today = date('Y-m-d');
        $loans = $loanModel->listLoans($filter, $keyword, $today);

        $filename = 'phieu-muon-' . $filter . '-' . $today . '.csv';
        $out = $this->openCsvOutput($filename);
        if ($out === false) {
            exit;
        }
        fputcsv($out, ['Mã phiếu', 'MSSV / Mã thẻ', 'Độc giả', 'Tên sách', 'ISBN', 'Ngày mượn', 'Hạn trả', 'Ngày trả', 'Trạng thái', 'Tiền phạt (VNĐ)', 'Ghi chú'], ',', '"', '');

        foreach ($loans as $loan) {
            $isBorrowed = $loan['status'] === 'borrowed';
            $overdueDays = $isBorrowed ? LibraryRules::calculateOverdueDays((string) $loan['due_date'], $today) : 0;
            $fine = $isBorrowed ? ($overdueDays * LibraryRules::DAILY_FINE_VND) : (int) $loan['fine_amount'];
            $statusLabel = !$isBorrowed ? 'Đã trả' : ($overdueDays > 0 ? "Quá hạn {$overdueDays} ngày" : 'Đang mượn');

            fputcsv($out, [
                LibraryRules::csvSafeCell((string) $loan['loan_code']),
                LibraryRules::csvSafeCell((string) $loan['member_code']),
                LibraryRules::csvSafeCell((string) $loan['member_name']),
                LibraryRules::csvSafeCell((string) $loan['book_title']),
                LibraryRules::csvSafeCell((string) $loan['book_isbn']),
                (string) $loan['loan_date'],
                (string) $loan['due_date'],
                (string) ($loan['return_date'] ?? ''),
                $statusLabel,
                (string) $fine,
                LibraryRules::csvSafeCell((string) ($loan['note'] ?? '')),
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
