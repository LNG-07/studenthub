<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;
use PDO;

class BookReviewModel
{
    private PDO $pdo;
    private bool $tableEnsured = false;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    private function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS book_reviews (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    book_id INTEGER NOT NULL,
                    member_id INTEGER NULL,
                    reviewer_name TEXT NOT NULL,
                    rating INTEGER NOT NULL,
                    comment TEXT NOT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE,
                    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL ON UPDATE CASCADE,
                    CHECK (rating BETWEEN 1 AND 5)
                )'
            );
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_book ON book_reviews (book_id)');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_member ON book_reviews (member_id)');
        } else {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS book_reviews (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    book_id INT UNSIGNED NOT NULL,
                    member_id INT UNSIGNED NULL,
                    reviewer_name VARCHAR(120) NOT NULL,
                    rating TINYINT UNSIGNED NOT NULL,
                    comment TEXT NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_reviews_book (book_id),
                    INDEX idx_reviews_member (member_id),
                    CONSTRAINT fk_reviews_book FOREIGN KEY (book_id)
                        REFERENCES books (id) ON DELETE CASCADE ON UPDATE CASCADE,
                    CONSTRAINT fk_reviews_member FOREIGN KEY (member_id)
                        REFERENCES members (id) ON DELETE SET NULL ON UPDATE CASCADE,
                    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        }
        $this->tableEnsured = true;
    }

    /** @return array<int, array<string, mixed>> */
    public function getByBookId(int $bookId): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare(
            'SELECT r.id, r.book_id, r.member_id, r.reviewer_name, r.rating, r.comment, r.created_at,
                    m.member_code
             FROM book_reviews r
             LEFT JOIN members m ON m.id = r.member_id
             WHERE r.book_id = :book_id
             ORDER BY r.created_at DESC, r.id DESC'
        );
        $stmt->execute(['book_id' => $bookId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array{avg: float, count: int} */
    public function getSummaryByBookId(int $bookId): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total
             FROM book_reviews
             WHERE book_id = :book_id'
        );
        $stmt->execute(['book_id' => $bookId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => 0, 'total' => 0];

        return [
            'avg' => round((float) $row['avg_rating'], 1),
            'count' => (int) $row['total'],
        ];
    }

    /**
     * @param array<int, int|string> $bookIds
     * @return array<int, array{avg: float, count: int}>
     */
    public function getSummariesByBookIds(array $bookIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $bookIds), static fn (int $id): bool => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }
        $this->ensureTable();
        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT book_id, COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total
             FROM book_reviews
             WHERE book_id IN ({$placeholders})
             GROUP BY book_id"
        );
        foreach ($cleanIds as $idx => $bookId) {
            $stmt->bindValue($idx + 1, $bookId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $summaries = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $summaries[(int) $row['book_id']] = [
                'avg' => round((float) $row['avg_rating'], 1),
                'count' => (int) $row['total'],
            ];
        }
        return $summaries;
    }

    public function create(int $bookId, ?int $memberId, string $reviewerName, int $rating, string $comment): int
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare(
            'INSERT INTO book_reviews (book_id, member_id, reviewer_name, rating, comment)
             VALUES (:book_id, :member_id, :reviewer_name, :rating, :comment)'
        );
        $stmt->execute([
            'book_id' => $bookId,
            'member_id' => $memberId ?: null,
            'reviewer_name' => $reviewerName,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $reviewId, int $bookId): bool
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare(
            'DELETE FROM book_reviews WHERE id = :id AND book_id = :book_id'
        );
        $stmt->execute([
            'id' => $reviewId,
            'book_id' => $bookId,
        ]);

        return $stmt->rowCount() > 0;
    }
    /** @return array<int, array<string, mixed>> */
    public function listAll(int $rating = 0, string $keyword = ''): array
    {
        $this->ensureTable();
        $sql = 'SELECT r.*, b.title AS book_title, b.isbn
                FROM book_reviews r
                INNER JOIN books b ON b.id = r.book_id
                WHERE 1=1';
        $params = [];

        if ($rating >= 1 && $rating <= 5) {
            $sql .= ' AND r.rating = :rating';
            $params[':rating'] = $rating;
        }

        if ($keyword !== '') {
            $sql .= " AND (r.reviewer_name LIKE :kw_name ESCAPE '!' OR r.comment LIKE :kw_comment ESCAPE '!' OR b.title LIKE :kw_title ESCAPE '!' OR b.isbn LIKE :kw_isbn ESCAPE '!')";
            $like = '%' . Helpers::escapeLike($keyword) . '%';
            $params[':kw_name'] = $like;
            $params[':kw_comment'] = $like;
            $params[':kw_title'] = $like;
            $params[':kw_isbn'] = $like;
        }

        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<int, int> */
    public function countByRating(): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->query('SELECT rating, COUNT(*) AS total FROM book_reviews GROUP BY rating');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $row) {
            $star = (int) $row['rating'];
            if (isset($counts[$star])) {
                $counts[$star] = (int) $row['total'];
            }
        }
        return $counts;
    }

    public function deleteById(int $reviewId): bool
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare('DELETE FROM book_reviews WHERE id = :id');
        $stmt->execute(['id' => $reviewId]);
        return $stmt->rowCount() > 0;
    }
}