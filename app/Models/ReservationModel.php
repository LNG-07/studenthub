<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Helpers;
use App\Core\LibraryRules;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class ReservationModel
{
    public function __construct(private PDO $pdo)
    {
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS reservations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    reservation_code TEXT NOT NULL UNIQUE,
                    book_id INTEGER NOT NULL,
                    member_id INTEGER NOT NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    reserved_date TEXT NOT NULL,
                    ready_date TEXT NULL,
                    expires_at TEXT NULL,
                    note TEXT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE,
                    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE ON UPDATE CASCADE,
                    CHECK (status IN ('pending', 'ready', 'fulfilled', 'cancelled', 'expired'))
                )"
            );
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reservations_book_status ON reservations (book_id, status, id)');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reservations_member_status ON reservations (member_id, status)');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reservations_status_expires ON reservations (status, expires_at)');
        } else {
            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS reservations (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    reservation_code VARCHAR(32) NOT NULL UNIQUE,
                    book_id INT UNSIGNED NOT NULL,
                    member_id INT UNSIGNED NOT NULL,
                    status ENUM('pending', 'ready', 'fulfilled', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
                    reserved_date DATE NOT NULL,
                    ready_date DATE NULL,
                    expires_at DATE NULL,
                    note VARCHAR(255) NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_reservations_book_status (book_id, status, id),
                    INDEX idx_reservations_member_status (member_id, status),
                    INDEX idx_reservations_status_expires (status, expires_at),
                    CONSTRAINT fk_reservations_book FOREIGN KEY (book_id)
                        REFERENCES books (id) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT fk_reservations_member FOREIGN KEY (member_id)
                        REFERENCES members (id) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listReservations(string $filter = 'all', string $keyword = '', string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $where = ['1=1'];
        $params = [];

        if ($filter === 'active') {
            $where[] = "r.status IN ('pending', 'ready')";
        } elseif (in_array($filter, ['pending', 'ready', 'fulfilled', 'cancelled', 'expired'], true)) {
            $where[] = 'r.status = :status_filter';
            $params[':status_filter'] = $filter;
        }

        if ($keyword !== '') {
            $where[] = "(r.reservation_code LIKE :kw_code ESCAPE '!' OR b.title LIKE :kw_title ESCAPE '!' OR b.isbn LIKE :kw_isbn ESCAPE '!' OR m.full_name LIKE :kw_member ESCAPE '!' OR m.member_code LIKE :kw_mcode ESCAPE '!')";
            $like = '%' . Helpers::escapeLike($keyword) . '%';
            $params[':kw_code'] = $like;
            $params[':kw_title'] = $like;
            $params[':kw_isbn'] = $like;
            $params[':kw_member'] = $like;
            $params[':kw_mcode'] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT r.id, r.reservation_code, r.book_id, r.member_id, r.status,
                       r.reserved_date, r.ready_date, r.expires_at, r.note, r.created_at,
                       b.title AS book_title, b.isbn AS book_isbn, b.available_copies, b.total_copies,
                       m.member_code, m.full_name AS member_name, m.status AS member_status,
                       CASE WHEN r.status = 'pending' THEN (
                           SELECT COUNT(*) FROM reservations r2
                           WHERE r2.book_id = r.book_id AND r2.status = 'pending' AND r2.id <= r.id
                       ) ELSE NULL END AS queue_position
                FROM reservations r
                INNER JOIN books b ON b.id = r.book_id
                INNER JOIN members m ON m.id = r.member_id
                WHERE {$whereSql}
                ORDER BY
                    CASE r.status
                        WHEN 'ready' THEN 0
                        WHEN 'pending' THEN 1
                        WHEN 'fulfilled' THEN 2
                        WHEN 'expired' THEN 3
                        ELSE 4
                    END ASC,
                    r.id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['is_overdue_hold'] = ($row['status'] === 'ready'
                && !empty($row['expires_at'])
                && (string) $row['expires_at'] < $today);
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $counts = [
            'all' => 0,
            'pending' => 0,
            'ready' => 0,
            'fulfilled' => 0,
            'cancelled' => 0,
            'expired' => 0,
        ];
        $rows = $this->pdo->query('SELECT status, COUNT(*) AS total FROM reservations GROUP BY status')->fetchAll();
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            $total = (int) $row['total'];
            if (isset($counts[$status])) {
                $counts[$status] = $total;
            }
            $counts['all'] += $total;
        }
        return $counts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveByBook(int $bookId): array
    {
        $sql = "SELECT r.id, r.reservation_code, r.book_id, r.member_id, r.status,
                       r.reserved_date, r.ready_date, r.expires_at, r.note,
                       m.member_code, m.full_name AS member_name, m.status AS member_status,
                       CASE WHEN r.status = 'pending' THEN (
                           SELECT COUNT(*) FROM reservations r2
                           WHERE r2.book_id = r.book_id AND r2.status = 'pending' AND r2.id <= r.id
                       ) ELSE NULL END AS queue_position
                FROM reservations r
                INNER JOIN members m ON m.id = r.member_id
                WHERE r.book_id = :book_id AND r.status IN ('pending', 'ready')
                ORDER BY
                    CASE r.status WHEN 'ready' THEN 0 ELSE 1 END ASC,
                    r.id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':book_id' => $bookId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function outOfStockBooks(): array
    {
        $sql = 'SELECT id, isbn, title, author, available_copies, total_copies
                FROM books
                WHERE available_copies = 0
                ORDER BY title ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function countOverdueHolds(string $today = ''): int
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM reservations WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at < :today"
        );
        $stmt->execute([':today' => $today]);
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Tạo phiếu đặt trước / giữ chỗ mới khi sách đã hết bản in.
     */
    public function create(int $bookId, int $memberId, string $reservedDate = '', string $note = ''): int
    {
        $reservedDate = $reservedDate !== '' ? $reservedDate : date('Y-m-d');
        if (LibraryRules::parseIsoDate($reservedDate) === null) {
            throw new RuntimeException('Ngày đặt trước không hợp lệ.');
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

            $bookStmt = $this->pdo->prepare('SELECT id, title, available_copies FROM books WHERE id = :id LIMIT 1' . $forUpdate);
            $bookStmt->execute([':id' => $bookId]);
            $book = $bookStmt->fetch();
            if (!is_array($book)) {
                throw new RuntimeException('Không tìm thấy đầu sách.');
            }

            $activeResStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM reservations WHERE member_id = :member_id AND status IN ('pending', 'ready')"
            );
            $activeResStmt->execute([':member_id' => $memberId]);
            $activeResCount = (int) $activeResStmt->fetchColumn();

            $dupResStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM reservations WHERE member_id = :member_id AND book_id = :book_id AND status IN ('pending', 'ready')"
            );
            $dupResStmt->execute([':member_id' => $memberId, ':book_id' => $bookId]);
            $alreadyReserving = (int) $dupResStmt->fetchColumn() > 0;

            $dupLoanStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND book_id = :book_id AND status = 'borrowed'"
            );
            $dupLoanStmt->execute([':member_id' => $memberId, ':book_id' => $bookId]);
            $alreadyBorrowing = (int) $dupLoanStmt->fetchColumn() > 0;

            $errors = LibraryRules::validateReservationRequest(
                (string) $member['status'],
                $activeResCount,
                (int) $book['available_copies'],
                $alreadyBorrowing,
                $alreadyReserving
            );
            if (!empty($errors)) {
                throw new RuntimeException(implode(' ', $errors));
            }

            $code = 'DC-' . str_replace('-', '', $reservedDate) . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ins = $this->pdo->prepare(
                "INSERT INTO reservations (reservation_code, book_id, member_id, status, reserved_date, note)
                 VALUES (:code, :book_id, :member_id, 'pending', :reserved_date, :note)"
            );
            $ins->execute([
                ':code' => $code,
                ':book_id' => $bookId,
                ':member_id' => $memberId,
                ':reserved_date' => $reservedDate,
                ':note' => $cleanNote !== '' ? $cleanNote : null,
            ]);

            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('ReservationModel::create error: ' . $e->getMessage());
            throw new RuntimeException('Không thể tạo phiếu đặt trước do lỗi hệ thống.', 0, $e);
        }
    }

    /**
     * Đẩy người đặt trước sớm nhất (FIFO) sang trạng thái 'ready' khi sách có bản trả về.
     * Có thể gọi bên trong một transaction đang mở (ví dụ từ LoanModel::returnBook).
     *
     * @return array{id: int, reservation_code: string, member_name: string, member_code: string, expires_at: string}|null
     */
    public function promoteNextPendingInTransaction(int $bookId, string $readyDate): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id, r.reservation_code, m.full_name AS member_name, m.member_code
             FROM reservations r
             INNER JOIN members m ON m.id = r.member_id
             WHERE r.book_id = :book_id AND r.status = 'pending' AND m.status = 'active'
             ORDER BY r.id ASC
             LIMIT 1"
        );
        $stmt->execute([':book_id' => $bookId]);
        $next = $stmt->fetch();
        if (!is_array($next)) {
            return null;
        }

        $readyDt = LibraryRules::parseIsoDate($readyDate) ?? new DateTimeImmutable('today');
        $expiresAt = $readyDt->modify('+' . LibraryRules::RESERVATION_HOLD_DAYS . ' days')->format('Y-m-d');

        $upd = $this->pdo->prepare(
            "UPDATE reservations
             SET status = 'ready', ready_date = :ready_date, expires_at = :expires_at
             WHERE id = :id AND status = 'pending'"
        );
        $upd->execute([
            ':ready_date' => $readyDt->format('Y-m-d'),
            ':expires_at' => $expiresAt,
            ':id' => (int) $next['id'],
        ]);
        if ($upd->rowCount() !== 1) {
            return null;
        }

        return [
            'id' => (int) $next['id'],
            'reservation_code' => (string) $next['reservation_code'],
            'member_name' => (string) $next['member_name'],
            'member_code' => (string) $next['member_code'],
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Hủy phiếu đặt trước đang chờ hoặc đang giữ chỗ.
     * Nếu hủy phiếu đang 'ready' và sách vẫn còn bản khả dụng, tự động chuyển lượt cho người kế tiếp.
     *
     * @return array{promoted: array<string, mixed>|null}
     */
    public function cancel(int $reservationId, string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $forUpdate = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT id, book_id, status FROM reservations WHERE id = :id LIMIT 1' . $forUpdate);
            $stmt->execute([':id' => $reservationId]);
            $res = $stmt->fetch();
            if (!is_array($res)) {
                throw new RuntimeException('Không tìm thấy phiếu đặt trước.');
            }
            if (!in_array($res['status'], ['pending', 'ready'], true)) {
                throw new RuntimeException('Chỉ có thể hủy phiếu đang chờ hoặc đang giữ chỗ.');
            }

            $upd = $this->pdo->prepare(
                "UPDATE reservations SET status = 'cancelled' WHERE id = :id AND status IN ('pending', 'ready')"
            );
            $upd->execute([':id' => $reservationId]);
            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Phiếu đặt trước đã được cập nhật bởi thao tác khác.');
            }

            $promoted = null;
            if ($res['status'] === 'ready') {
                $availStmt = $this->pdo->prepare('SELECT available_copies FROM books WHERE id = :book_id LIMIT 1');
                $availStmt->execute([':book_id' => (int) $res['book_id']]);
                if ((int) $availStmt->fetchColumn() > 0) {
                    $promoted = $this->promoteNextPendingInTransaction((int) $res['book_id'], $today);
                }
            }

            $this->pdo->commit();
            return ['promoted' => $promoted];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('ReservationModel::cancel error: ' . $e->getMessage());
            throw new RuntimeException('Không thể hủy phiếu đặt trước do lỗi hệ thống.', 0, $e);
        }
    }

    /**
     * Chuyển phiếu đặt trước (ready, hoặc pending nếu sách đã có bản trống) thành phiếu mượn thực tế.
     */
    public function fulfill(int $reservationId, string $loanDate = '', string $dueDate = '', string $note = ''): int
    {
        $loanDate = $loanDate !== '' ? $loanDate : date('Y-m-d');
        if ($dueDate === '') {
            $loanDt = LibraryRules::parseIsoDate($loanDate) ?? new DateTimeImmutable('today');
            $dueDate = $loanDt->modify('+' . LibraryRules::DEFAULT_LOAN_DAYS . ' days')->format('Y-m-d');
        }

        $forUpdate = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $this->pdo->beginTransaction();
        try {
            $resStmt = $this->pdo->prepare(
                'SELECT id, reservation_code, book_id, member_id, status FROM reservations WHERE id = :id LIMIT 1' . $forUpdate
            );
            $resStmt->execute([':id' => $reservationId]);
            $res = $resStmt->fetch();
            if (!is_array($res)) {
                throw new RuntimeException('Không tìm thấy phiếu đặt trước.');
            }
            if (!in_array($res['status'], ['ready', 'pending'], true)) {
                throw new RuntimeException('Phiếu đặt trước này không còn hiệu lực để chuyển thành phiếu mượn.');
            }

            $bookId = (int) $res['book_id'];
            $memberId = (int) $res['member_id'];

            $memberStmt = $this->pdo->prepare('SELECT id, status FROM members WHERE id = :id LIMIT 1' . $forUpdate);
            $memberStmt->execute([':id' => $memberId]);
            $member = $memberStmt->fetch();
            if (!is_array($member)) {
                throw new RuntimeException('Không tìm thấy độc giả.');
            }

            $activeLoansStmt = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND status = 'borrowed'");
            $activeLoansStmt->execute([':member_id' => $memberId]);
            $activeLoanCount = (int) $activeLoansStmt->fetchColumn();

            $dupStmt = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND book_id = :book_id AND status = 'borrowed'");
            $dupStmt->execute([':member_id' => $memberId, ':book_id' => $bookId]);
            $alreadyBorrowing = (int) $dupStmt->fetchColumn() > 0;

            $bookStmt = $this->pdo->prepare('SELECT id, title, available_copies FROM books WHERE id = :id LIMIT 1' . $forUpdate);
            $bookStmt->execute([':id' => $bookId]);
            $book = $bookStmt->fetch();
            if (!is_array($book)) {
                throw new RuntimeException('Không tìm thấy đầu sách.');
            }

            $errors = LibraryRules::validateLoanRequest(
                $loanDate,
                $dueDate,
                (string) $member['status'],
                $activeLoanCount,
                (int) $book['available_copies'],
                $alreadyBorrowing
            );
            if (!empty($errors)) {
                throw new RuntimeException(implode(' ', $errors));
            }

            $decBook = $this->pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = :id AND available_copies > 0');
            $decBook->execute([':id' => $bookId]);
            if ($decBook->rowCount() !== 1) {
                throw new RuntimeException('Sách "' . $book['title'] . '" vừa hết bản khả dụng trong kho.');
            }

            $loanCode = 'PM-' . str_replace('-', '', $loanDate) . '-' . strtoupper(bin2hex(random_bytes(3)));
            $finalNote = trim($note) !== ''
                ? trim($note)
                : ('Chuyển từ phiếu đặt trước ' . $res['reservation_code']);
            if (LibraryRules::strLenUtf8($finalNote) > 255) {
                $finalNote = 'Chuyển từ phiếu đặt trước ' . $res['reservation_code'];
            }

            $insLoan = $this->pdo->prepare(
                "INSERT INTO loans (loan_code, book_id, member_id, loan_date, due_date, status, fine_amount, note)
                 VALUES (:loan_code, :book_id, :member_id, :loan_date, :due_date, 'borrowed', 0, :note)"
            );
            $insLoan->execute([
                ':loan_code' => $loanCode,
                ':book_id' => $bookId,
                ':member_id' => $memberId,
                ':loan_date' => $loanDate,
                ':due_date' => $dueDate,
                ':note' => $finalNote,
            ]);
            $loanId = (int) $this->pdo->lastInsertId();

            $updRes = $this->pdo->prepare(
                "UPDATE reservations SET status = 'fulfilled' WHERE id = :id AND status IN ('ready', 'pending')"
            );
            $updRes->execute([':id' => $reservationId]);
            if ($updRes->rowCount() !== 1) {
                throw new RuntimeException('Phiếu đặt trước đã được cập nhật bởi thao tác khác.');
            }

            $this->pdo->commit();
            return $loanId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            error_log('ReservationModel::fulfill error: ' . $e->getMessage());
            throw new RuntimeException('Không thể chuyển phiếu đặt trước thành phiếu mượn.', 0, $e);
        }
    }

    /**
     * Đánh dấu hết hạn các phiếu 'ready' quá ngày giữ chỗ và chuyển lượt cho người kế tiếp nếu sách còn trống.
     *
     * @return array{expired_count: int, promoted_count: int}
     */
    public function expireOverdue(string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, book_id FROM reservations WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at < :today ORDER BY id ASC"
            );
            $stmt->execute([':today' => $today]);
            $overdue = $stmt->fetchAll();

            $expiredCount = 0;
            $promotedCount = 0;
            $affectedBooks = [];

            $updExp = $this->pdo->prepare("UPDATE reservations SET status = 'expired' WHERE id = :id AND status = 'ready'");
            foreach ($overdue as $row) {
                $updExp->execute([':id' => (int) $row['id']]);
                if ($updExp->rowCount() === 1) {
                    $expiredCount++;
                    $affectedBooks[(int) $row['book_id']] = true;
                }
            }

            $availStmt = $this->pdo->prepare('SELECT available_copies FROM books WHERE id = :book_id LIMIT 1');
            foreach (array_keys($affectedBooks) as $bookId) {
                $availStmt->execute([':book_id' => $bookId]);
                if ((int) $availStmt->fetchColumn() > 0) {
                    if ($this->promoteNextPendingInTransaction($bookId, $today) !== null) {
                        $promotedCount++;
                    }
                }
            }

            $this->pdo->commit();
            return [
                'expired_count' => $expiredCount,
                'promoted_count' => $promotedCount,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('ReservationModel::expireOverdue error: ' . $e->getMessage());
            throw new RuntimeException('Không thể cập nhật các phiếu đặt trước hết hạn.', 0, $e);
        }
    }
}
