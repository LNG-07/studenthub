<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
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
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $loanDate = Helpers::inputStr($_POST, 'loan_date', date('Y-m-d'));
        $dueDate = Helpers::inputStr($_POST, 'due_date');
        $note = Helpers::inputStr($_POST, 'note');

        $loanModel = new LoanModel($this->pdo);
        try {
            $loanModel->borrow($bookId, $memberId, $loanDate, $dueDate, $note);
            Helpers::setFlash('success', 'Đã lập phiếu mượn và trừ tồn kho thành công.');
            Helpers::redirect(Helpers::url('loans'));
        } catch (RuntimeException $e) {
            $bookModel = new BookModel($this->pdo);
            $memberModel = new MemberModel($this->pdo);
            $this->render('loans/create', [
                'activeRoute' => 'loans',
                'books' => $bookModel->availableBooks(),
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

    public function returnBook(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('loans');

        $id = Helpers::inputInt($_POST, 'id');
        $today = date('Y-m-d');
        $loanModel = new LoanModel($this->pdo);

        try {
            $result = $loanModel->returnBook($id, $today);
            if ($result['fine_amount'] > 0) {
                Helpers::setFlash(
                    'warning',
                    'Đã ghi nhận trả sách. Trễ hạn ' . $result['overdue_days'] . ' ngày — Tiền phạt: ' . Helpers::formatVnd($result['fine_amount']) . '.'
                );
            } else {
                Helpers::setFlash('success', 'Đã ghi nhận trả sách đúng hạn.');
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('loans'));
    }

    public function extend(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('loans');

        $id = Helpers::inputInt($_POST, 'id');
        $today = date('Y-m-d');
        $loanModel = new LoanModel($this->pdo);

        try {
            $newDueDate = $loanModel->extendLoan($id, 7, $today);
            Helpers::setFlash('success', 'Đã gia hạn phiếu mượn thêm 7 ngày (hạn trả mới: ' . Helpers::formatDate($newDueDate) . ').');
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

        $filename = 'phieu-muon-' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }

        // UTF-8 BOM để Excel hiển thị đúng tiếng Việt
        fwrite($out, "\xEF\xBB\xBF");

        $safeCell = static function (string $value): string {
            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $value;
            }
            return $value;
        };

        fputcsv($out, ['Mã phiếu', 'Mã độc giả', 'Độc giả', 'Đầu sách', 'ISBN', 'Ngày mượn', 'Hạn trả', 'Ngày trả', 'Trạng thái', 'Tiền phạt (VND)', 'Ghi chú']);

        foreach ($loans as $loan) {
            $isBorrowed = $loan['status'] === 'borrowed';
            $overdueDays = $isBorrowed ? LibraryRules::calculateOverdueDays((string) $loan['due_date'], $today) : 0;
            $fine = $isBorrowed ? ($overdueDays * LibraryRules::DAILY_FINE_VND) : (int) $loan['fine_amount'];
            $statusLabel = !$isBorrowed
                ? 'Đã trả'
                : ($overdueDays > 0 ? 'Quá hạn ' . $overdueDays . ' ngày' : 'Đang mượn');

            fputcsv($out, [
                $safeCell((string) $loan['loan_code']),
                $safeCell((string) $loan['member_code']),
                $safeCell((string) $loan['member_name']),
                $safeCell((string) $loan['book_title']),
                $safeCell((string) $loan['book_isbn']),
                (string) $loan['loan_date'],
                (string) $loan['due_date'],
                (string) ($loan['return_date'] ?? ''),
                $statusLabel,
                (string) $fine,
                $safeCell((string) ($loan['note'] ?? '')),
            ]);
        }

        fclose($out);
        exit;
    }
}
