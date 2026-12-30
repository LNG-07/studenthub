<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

/**
 * Lưu trữ và truy xuất lịch sử tìm kiếm / bộ lọc hay dùng theo từng tài khoản.
 */
final class SearchHistoryModel
{
    public const SORT_LABELS = [
        'title_asc' => 'Tên sách A–Z',
        'available_desc' => 'Còn nhiều nhất',
        'year_desc' => 'Năm XB mới nhất',
    ];

    public const AVAILABILITY_LABELS = [
        'available' => 'Còn sách',
        'out' => 'Đã mượn hết',
    ];

    private bool $tableEnsured = false;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Chuẩn hóa tập tham số lọc trước khi lưu hoặc truy vấn.
     *
     * @return array{keyword: string, category_id: int, availability: string, publish_year: int, sort_by: string}
     */
    public static function normalize(
        string $keyword,
        int $categoryId,
        string $availability,
        int $publishYear,
        string $sortBy
    ): array {
        $kw = (string) preg_replace('/\s+/u', ' ', trim($keyword));
        if (function_exists('mb_substr')) {
            $kw = mb_substr($kw, 0, 150, 'UTF-8');
        } else {
            $kw = substr($kw, 0, 150);
        }

        return [
            'keyword' => $kw,
            'category_id' => max(0, $categoryId),
            'availability' => isset(self::AVAILABILITY_LABELS[$availability]) ? $availability : '',
            'publish_year' => $publishYear >= 1900 ? $publishYear : 0,
            'sort_by' => isset(self::SORT_LABELS[$sortBy]) ? $sortBy : '',
        ];
    }

    public static function isEmptyFilter(array $normalized): bool
    {
        return $normalized['keyword'] === ''
            && (int) $normalized['category_id'] === 0
            && $normalized['availability'] === ''
            && (int) $normalized['publish_year'] === 0
            && $normalized['sort_by'] === '';
    }

    public function record(
        int $userId,
        string $keyword,
        int $categoryId = 0,
        string $availability = '',
        int $publishYear = 0,
        string $sortBy = ''
    ): void {
        if ($userId <= 0) {
            return;
        }

        $norm = self::normalize($keyword, $categoryId, $availability, $publishYear, $sortBy);
        if (self::isEmptyFilter($norm)) {
            return;
        }

        $this->ensureTable();

        $kwLower = function_exists('mb_strtolower')
            ? mb_strtolower($norm['keyword'], 'UTF-8')
            : strtolower($norm['keyword']);
        $hashPayload = json_encode([
            $kwLower,
            $norm['category_id'],
            $norm['availability'],
            $norm['publish_year'],
            $norm['sort_by'],
        ], JSON_UNESCAPED_UNICODE);
        $filterHash = hash('sha256', (string) $hashPayload);
        $now = date('Y-m-d H:i:s');

        try {
            $find = $this->pdo->prepare(
                'SELECT id FROM user_search_history WHERE user_id = :uid AND filter_hash = :hash LIMIT 1'
            );
            $find->execute([':uid' => $userId, ':hash' => $filterHash]);
            $existingId = $find->fetchColumn();

            if ($existingId !== false) {
                $upd = $this->pdo->prepare(
                    'UPDATE user_search_history
                     SET keyword = :kw, search_count = search_count + 1, last_searched_at = :now
                     WHERE id = :id AND user_id = :uid'
                );
                $upd->execute([
                    ':kw' => $norm['keyword'],
                    ':now' => $now,
                    ':id' => (int) $existingId,
                    ':uid' => $userId,
                ]);
                return;
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO user_search_history
                    (user_id, filter_hash, keyword, category_id, availability, publish_year, sort_by, search_count, last_searched_at)
                 VALUES
                    (:uid, :hash, :kw, :cat_id, :avail, :pub_year, :sort_by, 1, :now)'
            );
            $ins->execute([
                ':uid' => $userId,
                ':hash' => $filterHash,
                ':kw' => $norm['keyword'],
                ':cat_id' => $norm['category_id'],
                ':avail' => $norm['availability'],
                ':pub_year' => $norm['publish_year'],
                ':sort_by' => $norm['sort_by'],
                ':now' => $now,
            ]);
        } catch (Throwable $e) {
            // Không làm gián đoạn thao tác tra cứu nếu ghi lịch sử gặp lỗi
            error_log('SearchHistoryModel::record failed: ' . $e->getMessage());
        }
    }

    /**
     * Lấy danh sách bộ lọc người dùng hay tra cứu nhất.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topForUser(int $userId, int $limit = 6): array
    {
        if ($userId <= 0) {
            return [];
        }
        $this->ensureTable();
        $limit = max(1, min(20, $limit));

        $sql = 'SELECT h.id, h.keyword, h.category_id, c.name AS category_name,
                       h.availability, h.publish_year, h.sort_by, h.search_count, h.last_searched_at
                FROM user_search_history h
                LEFT JOIN categories c ON c.id = h.category_id
                WHERE h.user_id = :uid
                ORDER BY h.search_count DESC, h.last_searched_at DESC, h.id DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Lấy danh sách từ khóa hay tra để gợi ý nhanh trong ô tìm kiếm.
     *
     * @return array<int, string>
     */
    public function topKeywordsForUser(int $userId, int $limit = 8): array
    {
        if ($userId <= 0) {
            return [];
        }
        $this->ensureTable();
        $limit = max(1, min(20, $limit));

        $sql = "SELECT keyword
                FROM user_search_history
                WHERE user_id = :uid AND keyword <> ''
                GROUP BY keyword
                ORDER BY SUM(search_count) DESC, MAX(last_searched_at) DESC
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_values(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function deleteOne(int $userId, int $historyId): void
    {
        if ($userId <= 0 || $historyId <= 0) {
            return;
        }
        $this->ensureTable();
        $stmt = $this->pdo->prepare('DELETE FROM user_search_history WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $historyId, ':uid' => $userId]);
    }

    public function clearForUser(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->ensureTable();
        $stmt = $this->pdo->prepare('DELETE FROM user_search_history WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
    }

    public static function formatLabel(array $item): string
    {
        $parts = [];
        $kw = trim((string) ($item['keyword'] ?? ''));
        if ($kw !== '') {
            $parts[] = '"' . $kw . '"';
        }
        if ((int) ($item['category_id'] ?? 0) > 0) {
            $parts[] = !empty($item['category_name'])
                ? (string) $item['category_name']
                : ('Thể loại #' . (int) $item['category_id']);
        }
        $avail = (string) ($item['availability'] ?? '');
        if (isset(self::AVAILABILITY_LABELS[$avail])) {
            $parts[] = self::AVAILABILITY_LABELS[$avail];
        }
        $year = (int) ($item['publish_year'] ?? 0);
        if ($year >= 1900) {
            $parts[] = 'Năm ' . $year;
        }
        $sort = (string) ($item['sort_by'] ?? '');
        if (isset(self::SORT_LABELS[$sort])) {
            $parts[] = self::SORT_LABELS[$sort];
        }
        return !empty($parts) ? implode(' · ', $parts) : 'Bộ lọc tùy chỉnh';
    }

    /**
     * @return array<string, int|string>
     */
    public static function buildQueryParams(array $item): array
    {
        $params = [];
        $kw = trim((string) ($item['keyword'] ?? ''));
        if ($kw !== '') {
            $params['q'] = $kw;
        }
        if ((int) ($item['category_id'] ?? 0) > 0) {
            $params['category_id'] = (int) $item['category_id'];
        }
        if (!empty($item['availability'])) {
            $params['availability'] = (string) $item['availability'];
        }
        if ((int) ($item['publish_year'] ?? 0) >= 1900) {
            $params['publish_year'] = (int) $item['publish_year'];
        }
        if (!empty($item['sort_by'])) {
            $params['sort'] = (string) $item['sort_by'];
        }
        $params['track'] = '1';
        return $params;
    }

    private function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS user_search_history (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    filter_hash TEXT NOT NULL,
                    keyword TEXT NOT NULL DEFAULT \'\',
                    category_id INTEGER NOT NULL DEFAULT 0,
                    availability TEXT NOT NULL DEFAULT \'\',
                    publish_year INTEGER NOT NULL DEFAULT 0,
                    sort_by TEXT NOT NULL DEFAULT \'\',
                    search_count INTEGER NOT NULL DEFAULT 1,
                    last_searched_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
                    UNIQUE (user_id, filter_hash)
                )'
            );
            $this->pdo->exec(
                'CREATE INDEX IF NOT EXISTS idx_user_search_freq ON user_search_history (user_id, search_count, last_searched_at)'
            );
        } else {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS user_search_history (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    filter_hash CHAR(64) NOT NULL,
                    keyword VARCHAR(150) NOT NULL DEFAULT \'\',
                    category_id INT UNSIGNED NOT NULL DEFAULT 0,
                    availability VARCHAR(20) NOT NULL DEFAULT \'\',
                    publish_year SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                    sort_by VARCHAR(30) NOT NULL DEFAULT \'\',
                    search_count INT UNSIGNED NOT NULL DEFAULT 1,
                    last_searched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_user_search (user_id, filter_hash),
                    INDEX idx_user_search_freq (user_id, search_count, last_searched_at),
                    CONSTRAINT fk_search_history_user FOREIGN KEY (user_id)
                        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        }
        $this->tableEnsured = true;
    }
}
