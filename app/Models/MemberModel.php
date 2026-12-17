<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Helpers;
use PDO;
use PDOException;
use RuntimeException;

final class MemberModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(string $keyword = ''): array
    {
        $where = '1=1';
        $params = [];
        if (strlen($keyword) < 3) {
            $keyword = '';
        }
        if ($keyword !== '') {
            $where = "(m.member_code LIKE :kw_code ESCAPE '!' OR m.full_name LIKE :kw_name ESCAPE '!' OR m.email LIKE :kw_email ESCAPE '!' OR m.phone LIKE :kw_phone ESCAPE '!')";
            $like = '%' . Helpers::escapeLike($keyword) . '%';
            $params = [
                ':kw_code' => $like,
                ':kw_name' => $like,
                ':kw_email' => $like,
                ':kw_phone' => $like,
            ];
        }

        $sql = "SELECT m.id, m.member_code, m.full_name, m.email, m.phone, m.status, m.created_at,
                       SUM(CASE WHEN l.status = 'borrowed' THEN 1 ELSE 0 END) AS active_loans
                FROM members m
                LEFT JOIN loans l ON l.member_id = m.id
                WHERE {$where}
                GROUP BY m.id, m.member_code, m.full_name, m.email, m.phone, m.status, m.created_at
                ORDER BY m.id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeMembers(): array
    {
        $sql = "SELECT id, member_code, full_name
                FROM members
                WHERE status = 'active'
                ORDER BY full_name ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, member_code, full_name, email, phone, status, created_at FROM members WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(array $data): int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO members (member_code, full_name, email, phone, status) VALUES (:member_code, :full_name, :email, :phone, :status)'
            );
            $stmt->execute([
                ':member_code' => $data['member_code'],
                ':full_name' => $data['full_name'],
                ':email' => $data['email'],
                ':phone' => $data['phone'],
                ':status' => $data['status'],
            ]);
            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Mã thẻ / MSSV hoặc email độc giả đã tồn tại.', 0, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE members SET member_code = :member_code, full_name = :full_name, email = :email, phone = :phone, status = :status WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $id,
                ':member_code' => $data['member_code'],
                ':full_name' => $data['full_name'],
                ':email' => $data['email'],
                ':phone' => $data['phone'],
                ':status' => $data['status'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Mã thẻ / MSSV hoặc email trùng với độc giả khác.', 0, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        if ($id <= 0 || $this->find($id) === null) {
            throw new RuntimeException('Không tìm thấy độc giả cần xóa.');
        }

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM loans WHERE member_id = :id');
        $stmt->execute([':id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Không thể xóa độc giả đã phát sinh phiếu mượn. Hãy khóa thẻ thay vì xóa.');
        }

        try {
            $del = $this->pdo->prepare('DELETE FROM members WHERE id = :id');
            $del->execute([':id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Không thể xóa độc giả đã phát sinh phiếu mượn. Hãy khóa thẻ thay vì xóa.', 0, $e);
            }
            throw $e;
        }

        if ($del->rowCount() === 0) {
            throw new RuntimeException('Không tìm thấy độc giả cần xóa.');
        }
    }

    public function toggleStatus(int $id): string
    {
        $member = $this->find($id);
        if ($member === null) {
            throw new RuntimeException('Không tìm thấy độc giả.');
        }
        $nextStatus = $member['status'] === 'active' ? 'locked' : 'active';
        $stmt = $this->pdo->prepare('UPDATE members SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $nextStatus, ':id' => $id]);
        return $nextStatus;
    }
}
