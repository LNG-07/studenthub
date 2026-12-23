<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class BookReviewModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance();
    }

    /** @return array<int, array<string, mixed>> */
    public function getByBookId(int $bookId): array
    {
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

    public function create(int $bookId, ?int $memberId, string $reviewerName, int $rating, string $comment): int
    {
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
        $sql = 'SELECT r.*, b.title AS book_title, b.isbn
                FROM book_reviews r
                INNER JOIN books b ON b.id = r.book_id
                WHERE 1=1';
        $params = [];

        if ($rating >= 1 && $rating <= 5) {
            $sql .= ' AND r.rating = :rating';
            $params['rating'] = $rating;
        }

        if ($keyword !== '') {
            $sql .= ' AND (r.reviewer_name LIKE :kw OR r.comment LIKE :kw OR b.title LIKE :kw OR b.isbn LIKE :kw)';
            $params['kw'] = '%' . $keyword . '%';
        }

        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<int, int> */
    public function countByRating(): array
    {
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
        $stmt = $this->pdo->prepare('DELETE FROM book_reviews WHERE id = :id');
        $stmt->execute(['id' => $reviewId]);
        return $stmt->rowCount() > 0;
    }
}