<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Ghi danh sách độc giả (đã kiểm tra bởi MemberCsvImport) vào CSDL.
 * Dùng lại MemberModel::create để giữ đúng một luồng thêm độc giả duy nhất.
 */
final class MemberImportModel
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Mã thẻ & email đã có trong CSDL (chữ thường) để báo trùng trước khi ghi.
     *
     * @return array{codes: array<string, true>, emails: array<string, true>}
     */
    public function existingKeys(): array
    {
        $codes = [];
        $emails = [];
        foreach ($this->pdo->query('SELECT member_code, email FROM members')->fetchAll() as $row) {
            $codes[strtolower((string) $row['member_code'])] = true;
            $emails[strtolower((string) $row['email'])] = true;
        }
        return ['codes' => $codes, 'emails' => $emails];
    }

    /**
     * Gắn thêm lỗi "đã tồn tại trong hệ thống" cho các dòng trùng với CSDL.
     *
     * @param array<int, array{line: int, data: array<string, string>, errors: array<string, string>}> $rows
     * @return array<int, array{line: int, data: array<string, string>, errors: array<string, string>}>
     */
    public function markExisting(array $rows): array
    {
        $existing = $this->existingKeys();
        foreach ($rows as &$row) {
            if (!isset($row['errors']['member_code']) && isset($existing['codes'][strtolower($row['data']['member_code'])])) {
                $row['errors']['member_code'] = 'Mã thẻ / MSSV đã tồn tại trong hệ thống.';
            }
            if (!isset($row['errors']['email']) && isset($existing['emails'][strtolower($row['data']['email'])])) {
                $row['errors']['email'] = 'Email đã tồn tại trong hệ thống.';
            }
        }
        unset($row);
        return $rows;
    }

    /**
     * Thêm các dòng hợp lệ trong một giao dịch (lỗi bất ngờ → hoàn tác toàn bộ).
     *
     * @param array<int, array{line: int, data: array<string, string>, errors: array<string, string>}> $rows
     * @return int Số độc giả đã thêm
     */
    public function importValid(array $rows): int
    {
        $memberModel = new MemberModel($this->pdo);
        $inserted = 0;

        $this->pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                if (!empty($row['errors'])) {
                    continue;
                }
                $memberModel->create($row['data']);
                $inserted++;
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                throw new RuntimeException('Nhập thất bại, không có độc giả nào được thêm: ' . $e->getMessage(), 0, $e);
            }
            throw $e;
        }
        return $inserted;
    }
}
