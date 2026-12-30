<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Helpers;
use App\Core\LibraryRules;
use PDO;
use RuntimeException;
use Throwable;

final class LoanModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listLoans(string $filter = 'all', string $keyword = '', string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $where = ['1=1'];
        $params = [];

        if ($filter === 'borrowed') {
            $where[] = "l.status = 'borrowed'";
        } elseif ($filter === 'overdue') {
            $where[] = "l.status = 'borrowed' AND l.due_date < :today_filter";
            $params[':today_filter'] = $today;
        } elseif ($filter === 'returned') {
            $where[] = "l.status = 'returned'";
        }

        if ($keyword !== '') {
            $where[] = "(l.loan_code LIKE :kw_code ESCAPE '!' OR b.title LIKE :kw_title ESCAPE '!' OR m.full_name LIKE :kw_member ESCAPE '!' OR m.member_code LIKE :kw_mcode ESCAPE '!')";
            $like = '%' . Helpers::escapeLike($keyword) . '%';
            $params[':kw_code'] = $like;
            $params[':kw_title'] = $like;
            $params[':kw_member'] = $like;
            $params[':kw_mcode'] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT l.id, l.loan_code, l.book_id, l.member_id, l.loan_date, l.due_date,
                       l.return_date, l.status, l.fine_amount, l.note,
                       b.title AS book_title, b.isbn AS book_isbn,
                       m.member_code, m.full_name AS member_name
                FROM loans l
                INNER JOIN books b ON b.id = l.book_id
                INNER JOIN members m ON m.id = l.member_id
                WHERE {$whereSql}
                ORDER BY l.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByMember(int $memberId): array
    {
        $sql = 'SELECT l.id, l.loan_code, l.loan_date, l.due_date, l.return_date, l.status, l.fine_amount,
                       b.id AS book_id, b.title AS book_title, b.isbn AS book_isbn, b.cover_image,
                       c.name AS category_name
                FROM loans l
                INNER JOIN books b ON b.id = l.book_id
                INNER JOIN categories c ON c.id = b.category_id
                WHERE l.member_id = :member_id
                ORDER BY l.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':member_id' => $memberId]);
        return $stmt->fetchAll();
    }

    public function borrow(int $bookId, int $memberId, string $loanDate, string $dueDate, string $note = ''): int
    {
        $ids = $this->borrowMultiple([$bookId], $memberId, $loanDate, $dueDate, $note);
        return $ids[0];
    }

    /**
     * Lập phiếu mượn nguyên tử cho 1 hoặc nhiều đầu sách cùng lúc.
     *
     * @param array<int, int> $bookIds
     * @return array<int, int>
     */
    public function borrowMultiple(array $bookIds, int $memberId, string $loanDate, string $dueDate, string $note = ''): array
    {
        $cleanBookIds = array_values(array_unique(array_filter(array_map('intval', $bookIds), static fn (int $id): bool => $id > 0)));
        if (empty($cleanBookIds)) {
            throw new RuntimeException('Vui lòng chọn ít nhất một đầu sách để mượn.');
        }

        $cleanNote = trim($note);
        if (LibraryRules::strLenUtf8($cleanNote) > 255) {
            throw new RuntimeException('Ghi chú không được vượt quá 255 ký tự.');
        }

        $forUpdate = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $this->pdo->beginTransaction();
        try {
            $memberStmt = $this->pdo->prepare('SELECT id, status FROM members WHERE id = :id LIMIT 1' . $forUpdate);
            $memberStmt->execute([':id' => $memberId]);
            $member = $memberStmt->fetch();
            if (!is_array($member)) {
                throw new RuntimeException('Không tìm thấy độc giả.');
            }

            $activeStmt = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND status = 'borrowed'");
            $activeStmt->execute([':member_id' => $memberId]);
            $activeCount = (int) $activeStmt->fetchColumn();

            if ($activeCount + count($cleanBookIds) > LibraryRules::MAX_ACTIVE_LOANS) {
                throw new RuntimeException(
                    'Độc giả hiện đang mượn ' . $activeCount . ' cuốn, không thể mượn thêm ' . count($cleanBookIds)
                    . ' cuốn (tối đa ' . LibraryRules::MAX_ACTIVE_LOANS . ' cuốn).'
                );
            }

            $dupStmt = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND book_id = :book_id AND status = 'borrowed'");
            $bookStmt = $this->pdo->prepare('SELECT id, title, available_copies FROM books WHERE id = :id LIMIT 1');
            $decStmt = $this->pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = :id AND available_copies > 0');
            $insStmt = $this->pdo->prepare(
                "INSERT INTO loans (loan_code, book_id, member_id, loan_date, due_date, status, fine_amount, note)
                 VALUES (:loan_code, :book_id, :member_id, :loan_date, :due_date, 'borrowed', 0, :note)"
            );

            $createdIds = [];
            foreach ($cleanBookIds as $bookId) {
                $dupStmt->execute([':member_id' => $memberId, ':book_id' => $bookId]);
                $alreadyBorrowing = (int) $dupStmt->fetchColumn() > 0;

                $bookStmt->execute([':id' => $bookId]);
                $book = $bookStmt->fetch();
                if (!is_array($book)) {
                    throw new RuntimeException('Không tìm thấy đầu sách.');
                }

                $errors = LibraryRules::validateLoanRequest(
                    $loanDate,
                    $dueDate,
                    (string) $member['status'],
                    $activeCount,
                    (int) $book['available_copies'],
                    $alreadyBorrowing
                );
                if (!empty($errors)) {
                    $prefix = count($cleanBookIds) > 1 ? ((string) $book['title'] . ': ') : '';
                    throw new RuntimeException($prefix . implode(' ', $errors));
                }

                // Trừ tồn kho có điều kiện để chống tranh chấp đồng thời (race condition)
                $decStmt->execute([':id' => $bookId]);
                if ($decStmt->rowCount() !== 1) {
                    throw new RuntimeException('Sách "' . $book['title'] . '" vừa hết bản khả dụng trong kho.');
                }

                $loanCode = 'PM-' . str_replace('-', '', $loanDate) . '-' . strtoupper(bin2hex(random_bytes(3)));
                $insStmt->execute([
                    ':loan_code' => $loanCode,
                    ':book_id' => $bookId,
                    ':member_id' => $memberId,
                    ':loan_date' => $loanDate,
                    ':due_date' => $dueDate,
                    ':note' => $cleanNote !== '' ? $cleanNote : null,
                ]);

                $createdIds[] = (int) $this->pdo->lastInsertId();
                $activeCount++;
            }

            $this->pdo->commit();
            return $createdIds;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('LoanModel::borrowMultiple error: ' . $e->getMessage());
            throw new RuntimeException('Không thể lập phiếu mượn do lỗi hệ thống.', 0, $e);
        }
    }

    /**
     * @return array{overdue_days: int, fine_amount: int, ready_reservation: ?array<string, mixed>}
     */
    public function returnBook(int $loanId, string $returnDate): array
    {
        if (LibraryRules::parseIsoDate($returnDate) === null) {
            throw new RuntimeException('Ngày trả sách không hợp lệ.');
        }

        $reservationModel = new ReservationModel($this->pdo);
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT id, book_id, loan_date, due_date, status FROM loans WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $loanId]);
            $loan = $stmt->fetch();
            if (!is_array($loan)) {
                throw new RuntimeException('Không tìm thấy phiếu mượn.');
            }
            if ($loan['status'] !== 'borrowed') {
                throw new RuntimeException('Phiếu mượn này đã được trả trước đó.');
            }
            if ($returnDate < (string) $loan['loan_date']) {
                throw new RuntimeException('Ngày trả sách không thể trước ngày mượn.');
            }

            $overdueDays = LibraryRules::calculateOverdueDays((string) $loan['due_date'], $returnDate);
            $fineAmount = LibraryRules::calculateFine((string) $loan['due_date'], $returnDate);

            // Chỉ cập nhật khi trạng thái vẫn đang là 'borrowed' (chống double-return)
            $updLoan = $this->pdo->prepare(
                "UPDATE loans SET status = 'returned', return_date = :return_date, fine_amount = :fine_amount
                 WHERE id = :id AND status = 'borrowed'"
            );
            $updLoan->execute([
                ':return_date' => $returnDate,
                ':fine_amount' => $fineAmount,
                ':id' => $loanId,
            ]);
            if ($updLoan->rowCount() !== 1) {
                throw new RuntimeException('Phiếu mượn đã được cập nhật bởi thao tác khác.');
            }

            $updBook = $this->pdo->prepare(
                'UPDATE books SET available_copies = available_copies + 1 WHERE id = :book_id AND available_copies < total_copies'
            );
            $updBook->execute([':book_id' => (int) $loan['book_id']]);
            if ($updBook->rowCount() !== 1) {
                throw new RuntimeException('Lỗi đồng bộ số lượng bản sách trong kho.');
            }

            $readyReservation = $reservationModel
                ->promoteNextPendingInTransaction((int) $loan['book_id'], $returnDate);

            $this->pdo->commit();
            return [
                'overdue_days' => $overdueDays,
                'fine_amount' => $fineAmount,
                'ready_reservation' => $readyReservation,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('LoanModel::returnBook error: ' . $e->getMessage());
            throw new RuntimeException('Không thể ghi nhận trả sách do lỗi hệ thống.', 0, $e);
        }
    }

    public function renew(int $loanId, int $extraDays = 7, string $today = ''): string
    {
        $today = $today !== '' ? $today : date('Y-m-d');

        $forUpdate = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $this->pdo->beginTransaction();
        try {
            $sql = 'SELECT l.id, l.loan_date, l.due_date, l.status, m.status AS member_status
                    FROM loans l
                    INNER JOIN members m ON m.id = l.member_id
                    WHERE l.id = :id LIMIT 1' . $forUpdate;
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $loanId]);
            $loan = $stmt->fetch();
            if (!is_array($loan)) {
                throw new RuntimeException('Không tìm thấy phiếu mượn.');
            }

            $check = LibraryRules::validateRenewal(
                (string) $loan['loan_date'],
                (string) $loan['due_date'],
                (string) $loan['status'],
                (string) $loan['member_status'],
                $extraDays,
                $today
            );
            if ($check['error'] !== null || $check['new_due_date'] === null) {
                throw new RuntimeException((string) $check['error']);
            }

            $upd = $this->pdo->prepare("UPDATE loans SET due_date = :due_date WHERE id = :id AND status = 'borrowed' AND due_date = :expected_due_date");
            $upd->execute([
                ':due_date' => $check['new_due_date'],
                ':id' => $loanId,
                ':expected_due_date' => (string) $loan['due_date'],
            ]);
            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Không thể cập nhật hạn trả cho phiếu mượn này.');
            }

            $this->pdo->commit();
            return $check['new_due_date'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('LoanModel::renew error: ' . $e->getMessage());
            throw new RuntimeException('Không thể gia hạn phiếu mượn do lỗi hệ thống.', 0, $e);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByBook(int $bookId): array
    {
        $sql = 'SELECT l.id, l.loan_code, l.loan_date, l.due_date, l.return_date, l.status, l.fine_amount,
                       m.member_code, m.full_name AS member_name
                FROM loans l
                INNER JOIN members m ON m.id = l.member_id
                WHERE l.book_id = :book_id
                ORDER BY l.id DESC
                LIMIT 20';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':book_id' => $bookId]);
        return $stmt->fetchAll();
    }
}
