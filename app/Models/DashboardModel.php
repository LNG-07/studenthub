<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class DashboardModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array{total_titles: int, total_copies: int, available_copies: int, total_members: int, active_loans: int, overdue_loans: int}
     */
    public function getOverviewStats(string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');

        $bookRow = $this->pdo->query(
            'SELECT COUNT(*) AS total_titles,
                    COALESCE(SUM(total_copies), 0) AS total_copies,
                    COALESCE(SUM(available_copies), 0) AS available_copies
             FROM books'
        )->fetch() ?: [];

        $memberCount = (int) $this->pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();

        $loanStmt = $this->pdo->prepare(
            "SELECT SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) AS active_loans,
                    SUM(CASE WHEN status = 'borrowed' AND due_date < :today THEN 1 ELSE 0 END) AS overdue_loans
             FROM loans"
        );
        $loanStmt->execute([':today' => $today]);
        $loanRow = $loanStmt->fetch() ?: [];

        return [
            'total_titles' => (int) ($bookRow['total_titles'] ?? 0),
            'total_copies' => (int) ($bookRow['total_copies'] ?? 0),
            'available_copies' => (int) ($bookRow['available_copies'] ?? 0),
            'total_members' => $memberCount,
            'active_loans' => (int) ($loanRow['active_loans'] ?? 0),
            'overdue_loans' => (int) ($loanRow['overdue_loans'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getOverdueLoans(string $today = '', int $limit = 6): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $sql = "SELECT l.id, l.loan_code, l.loan_date, l.due_date,
                       b.title AS book_title, m.member_code, m.full_name AS member_name
                FROM loans l
                INNER JOIN books b ON b.id = l.book_id
                INNER JOIN members m ON m.id = l.member_id
                WHERE l.status = 'borrowed' AND l.due_date < :today
                ORDER BY l.due_date ASC
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':today', $today, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentBooks(int $limit = 6): array
    {
        $sql = 'SELECT b.id, b.category_id, b.isbn, b.title, b.author, b.available_copies, b.total_copies,
                       b.shelf_location, b.cover_image, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                ORDER BY b.id DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
