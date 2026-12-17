<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;
use RuntimeException;

final class CategoryModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allWithBookCount(): array
    {
        $sql = 'SELECT c.id, c.name, c.slug, c.description, COUNT(b.id) AS book_count
                FROM categories c
                LEFT JOIN books b ON b.category_id = c.id
                GROUP BY c.id, c.name, c.slug, c.description
                ORDER BY c.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, slug, description FROM categories ORDER BY name ASC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug, description FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (:name, :slug, :description)');
            $stmt->execute([
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':description' => $data['description'],
            ]);
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Tên thể loại hoặc đường dẫn đã tồn tại.', 0, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        try {
            $stmt = $this->pdo->prepare('UPDATE categories SET name = :name, slug = :slug, description = :description WHERE id = :id');
            $stmt->execute([
                ':id' => $id,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':description' => $data['description'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Tên thể loại đã trùng với thể loại khác.', 0, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        if ($id <= 0 || $this->find($id) === null) {
            throw new RuntimeException('Không tìm thấy thể loại cần xóa.');
        }

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id');
        $stmt->execute([':id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Không thể xóa thể loại đang có sách thuộc danh mục.');
        }

        try {
            $del = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
            $del->execute([':id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Không thể xóa thể loại đang có sách thuộc danh mục.', 0, $e);
            }
            throw $e;
        }

        if ($del->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy thể loại cần xóa.');
        }
    }
}
