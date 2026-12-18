<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Helpers;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class BookModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function paginate(
        string $keyword = '',
        int $categoryId = 0,
        string $availability = '',
        int $page = 1,
        int $perPage = 10,
        int $publishYear = 0,
        string $sort = ''
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));

        $where = ['1=1'];
        $params = [];

        if ($keyword !== '') {
            $where[] = "(b.title LIKE :kw_title ESCAPE '!' OR b.author LIKE :kw_author ESCAPE '!' OR b.isbn LIKE :kw_isbn ESCAPE '!' OR COALESCE(b.publisher, '') LIKE :kw_pub ESCAPE '!')";
            $like = '%' . Helpers::escapeLike($keyword) . '%';
            $params[':kw_title'] = $like;
            $params[':kw_author'] = $like;
            $params[':kw_isbn'] = $like;
            $params[':kw_pub'] = $like;
        }
        if ($categoryId > 0) {
            $where[] = 'b.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }
        if ($availability === 'available') {
            $where[] = 'b.available_copies > 0';
        } elseif ($availability === 'out') {
            $where[] = 'b.available_copies = 0';
        }
        if ($publishYear >= 1900) {
            $where[] = 'b.publish_year = :pub_year';
            $params[':pub_year'] = $publishYear;
        }

        $orderSql = match ($sort) {
            'title_asc' => 'b.title ASC, b.id DESC',
            'available_desc' => 'b.available_copies DESC, b.id DESC',
            'year_desc' => 'COALESCE(b.publish_year, 0) DESC, b.id DESC',
            default => 'b.id DESC',
        };

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM books b WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT b.id, b.category_id, c.name AS category_name, b.isbn, b.title, b.author,
                       b.publisher, b.publish_year, b.total_copies, b.available_copies,
                       b.shelf_location, b.cover_image, b.description
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                WHERE {$whereSql}
                ORDER BY {$orderSql}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<int, int>
     */
    public function distinctPublishYears(): array
    {
        $sql = 'SELECT DISTINCT publish_year FROM books WHERE publish_year IS NOT NULL ORDER BY publish_year DESC';
        return array_values(array_map('intval', $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availableBooks(): array
    {
        $sql = 'SELECT id, isbn, title, author, available_copies, total_copies
                FROM books
                WHERE available_copies > 0
                ORDER BY title ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT b.*, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                WHERE b.id = :id LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findMany(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT b.id, b.isbn, b.title, b.author, b.available_copies, b.total_copies, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                WHERE b.id IN ({$placeholders})";
        $stmt = $this->pdo->prepare($sql);
        foreach ($cleanIds as $idx => $bookId) {
            $stmt->bindValue($idx + 1, $bookId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rowsById = [];
        foreach ($stmt->fetchAll() as $row) {
            $rowsById[(int) $row['id']] = $row;
        }
        $ordered = [];
        foreach ($cleanIds as $bookId) {
            if (isset($rowsById[$bookId])) {
                $ordered[] = $rowsById[$bookId];
            }
        }
        return $ordered;
    }

    public function findByIsbn(string $rawCode): ?array
    {
        $clean = strtoupper((string) preg_replace('/[^0-9Xx]/', '', trim($rawCode)));
        if ($clean === '') {
            return null;
        }

        $sql = "SELECT b.*, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                WHERE UPPER(REPLACE(REPLACE(b.isbn, '-', ''), ' ', '')) = :clean_isbn
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':clean_isbn' => $clean]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(array $data): int
    {
        try {
            $sql = 'INSERT INTO books (category_id, isbn, title, author, publisher, publish_year, total_copies, available_copies, shelf_location, cover_image, description)
                    VALUES (:category_id, :isbn, :title, :author, :publisher, :publish_year, :total_copies, :available_copies, :shelf_location, :cover_image, :description)';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':category_id' => $data['category_id'],
                ':isbn' => $data['isbn'],
                ':title' => $data['title'],
                ':author' => $data['author'],
                ':publisher' => $data['publisher'],
                ':publish_year' => $data['publish_year'],
                ':total_copies' => $data['total_copies'],
                ':available_copies' => $data['available_copies'],
                ':shelf_location' => $data['shelf_location'],
                ':cover_image' => $data['cover_image'] ?? null,
                ':description' => $data['description'],
            ]);
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Mã ISBN đã tồn tại hoặc thể loại không hợp lệ.', 0, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        try {
            $newTotal = (int) $data['total_copies'];
            $sql = 'UPDATE books
                    SET category_id = :category_id,
                        isbn = :isbn,
                        title = :title,
                        author = :author,
                        publisher = :publisher,
                        publish_year = :publish_year,
                        available_copies = CASE
                            WHEN :new_total_1 >= total_copies THEN available_copies + (:new_total_2 - total_copies)
                            ELSE available_copies - (total_copies - :new_total_3)
                        END,
                        total_copies = :new_total_4,
                        shelf_location = :shelf_location,
                        cover_image = :cover_image,
                        description = :description
                    WHERE id = :id
                      AND (total_copies - available_copies) <= :new_total_5';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':category_id' => $data['category_id'],
                ':isbn' => $data['isbn'],
                ':title' => $data['title'],
                ':author' => $data['author'],
                ':publisher' => $data['publisher'],
                ':publish_year' => $data['publish_year'],
                ':new_total_1' => $newTotal,
                ':new_total_2' => $newTotal,
                ':new_total_3' => $newTotal,
                ':new_total_4' => $newTotal,
                ':new_total_5' => $newTotal,
                ':shelf_location' => $data['shelf_location'],
                ':cover_image' => $data['cover_image'] ?? null,
                ':description' => $data['description'],
            ]);

            if ($stmt->rowCount() === 0) {
                $current = $this->find($id);
                if ($current !== null && ((int) $current['total_copies'] - (int) $current['available_copies']) > $newTotal) {
                    throw new RuntimeException('Không thể giảm tổng số bản xuống thấp hơn số bản đang được mượn.');
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Mã ISBN đã trùng với đầu sách khác hoặc thể loại không hợp lệ.', 0, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): ?string
    {
        $book = $id > 0 ? $this->find($id) : null;
        if ($book === null) {
            throw new RuntimeException('Không tìm thấy đầu sách cần xóa.');
        }

        $this->pdo->beginTransaction();
        try {
            $activeStmt = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE book_id = :id AND status = 'borrowed'");
            $activeStmt->execute([':id' => $id]);
            if ((int) $activeStmt->fetchColumn() > 0) {
                throw new RuntimeException('Không thể bỏ sách đang có người mượn (chưa trả).');
            }

            // Chỉ xóa lịch sử các phiếu đã hoàn tất trả trước khi xóa đầu sách
            $cleanLoans = $this->pdo->prepare("DELETE FROM loans WHERE book_id = :id AND status = 'returned'");
            $cleanLoans->execute([':id' => $id]);

            $del = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
            $del->execute([':id' => $id]);
            if ($del->rowCount() === 0) {
                throw new RuntimeException('Không tìm thấy đầu sách cần xóa.');
            }

            $this->pdo->commit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Không thể bỏ sách đang có người mượn (chưa trả).', 0, $e);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $cover = $book['cover_image'] ?? null;
        return is_string($cover) && $cover !== '' ? $cover : null;
    }
}
