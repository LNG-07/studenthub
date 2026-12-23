<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\LibraryRules;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

/**
 * Báo cáo thống kê hoạt động thư viện theo khoảng thời gian.
 * Truy vấn dữ liệu thô bằng SQL chuẩn (chạy được trên cả MySQL và SQLite),
 * phần tổng hợp được xử lý trong PHP để dễ kiểm thử.
 */
final class ReportModel
{
    public const MAX_CHART_MONTHS = 24;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Toàn bộ số liệu cho trang báo cáo.
     *
     * @return array<string, mixed>
     */
    public function build(string $from, string $to, string $today, int $topLimit = 10): array
    {
        $loans = $this->loansInRange($from, $to);
        $report = self::aggregate($loans, $from, $to, $topLimit);

        $report['fines_collected'] = $this->finesCollected($from, $to);
        $report['outstanding'] = $this->outstandingOverdue($today);
        $report['new_members'] = $this->newMembers($from, $to);
        $report['reservations'] = $this->reservationStats($from, $to, $topLimit);
        $report['reviews'] = $this->reviewStats($from, $to, $topLimit);

        return $report;
    }

    /**
     * Thống kê đặt trước sách (module của Nguyễn Minh Hải) theo ngày đặt trong kỳ.
     * Trả về null nếu CSDL chưa có bảng reservations (bản cài đặt cũ).
     *
     * @return array{total: int, by_status: array<string, int>, fulfill_rate: ?float, waiting_now: int, top_books: array<int, array<string, mixed>>}|null
     */
    public function reservationStats(string $from, string $to, int $topLimit = 5): ?array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT status, COUNT(*) AS cnt FROM reservations
                 WHERE reserved_date >= :from_date AND reserved_date <= :to_date
                 GROUP BY status'
            );
            $stmt->execute([':from_date' => $from, ':to_date' => $to]);
            $byStatus = ['pending' => 0, 'ready' => 0, 'fulfilled' => 0, 'cancelled' => 0, 'expired' => 0];
            foreach ($stmt->fetchAll() as $row) {
                $byStatus[(string) $row['status']] = (int) $row['cnt'];
            }

            $waiting = (int) $this->pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('pending', 'ready')")->fetchColumn();

            $top = $this->pdo->prepare(
                'SELECT b.id, b.title, b.author, COUNT(*) AS cnt
                 FROM reservations r INNER JOIN books b ON b.id = r.book_id
                 WHERE r.reserved_date >= :from_date AND r.reserved_date <= :to_date
                 GROUP BY b.id, b.title, b.author
                 ORDER BY cnt DESC, b.title ASC
                 LIMIT ' . max(1, $topLimit)
            );
            $top->execute([':from_date' => $from, ':to_date' => $to]);
            $topBooks = array_map(
                static fn (array $r): array => ['id' => (int) $r['id'], 'title' => (string) $r['title'], 'author' => (string) $r['author'], 'count' => (int) $r['cnt']],
                $top->fetchAll()
            );
        } catch (PDOException) {
            return null;
        }

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'fulfill_rate' => self::fulfillRate($byStatus),
            'waiting_now' => $waiting,
            'top_books' => $topBooks,
        ];
    }

    /**
     * Tỷ lệ đáp ứng = số phiếu đã giao sách / số phiếu đã kết thúc (giao sách, hủy hoặc hết hạn giữ chỗ).
     *
     * @param array<string, int> $byStatus
     */
    public static function fulfillRate(array $byStatus): ?float
    {
        $closed = ($byStatus['fulfilled'] ?? 0) + ($byStatus['cancelled'] ?? 0) + ($byStatus['expired'] ?? 0);
        return $closed > 0 ? round(($byStatus['fulfilled'] ?? 0) * 100 / $closed, 1) : null;
    }

    /**
     * Thống kê đánh giá sách (module của Nguyễn Minh Hải) theo ngày viết trong kỳ.
     * Trả về null nếu CSDL chưa có bảng book_reviews.
     *
     * @return array{total: int, average: ?float, by_star: array<int, int>, top_rated: array<int, array<string, mixed>>}|null
     */
    public function reviewStats(string $from, string $to, int $topLimit = 5): ?array
    {
        $toNext = (new DateTimeImmutable($to, new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
        $params = [':from_date' => $from, ':to_next' => $toNext];
        try {
            $stmt = $this->pdo->prepare(
                'SELECT rating, COUNT(*) AS cnt FROM book_reviews
                 WHERE created_at >= :from_date AND created_at < :to_next
                 GROUP BY rating'
            );
            $stmt->execute($params);
            $byStar = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
            $sum = 0;
            foreach ($stmt->fetchAll() as $row) {
                $star = (int) $row['rating'];
                if (isset($byStar[$star])) {
                    $byStar[$star] = (int) $row['cnt'];
                    $sum += $star * (int) $row['cnt'];
                }
            }

            $top = $this->pdo->prepare(
                'SELECT b.id, b.title, b.author, AVG(br.rating) AS avg_rating, COUNT(*) AS cnt
                 FROM book_reviews br INNER JOIN books b ON b.id = br.book_id
                 WHERE br.created_at >= :from_date AND br.created_at < :to_next
                 GROUP BY b.id, b.title, b.author
                 ORDER BY avg_rating DESC, cnt DESC, b.title ASC
                 LIMIT ' . max(1, $topLimit)
            );
            $top->execute($params);
            $topRated = array_map(
                static fn (array $r): array => ['id' => (int) $r['id'], 'title' => (string) $r['title'], 'author' => (string) $r['author'], 'average' => round((float) $r['avg_rating'], 1), 'count' => (int) $r['cnt']],
                $top->fetchAll()
            );
        } catch (PDOException) {
            return null;
        }

        $total = array_sum($byStar);
        return [
            'total' => $total,
            'average' => $total > 0 ? round($sum / $total, 1) : null,
            'by_star' => $byStar,
            'top_rated' => $topRated,
        ];
    }

    /**
     * Chỉ số rút gọn của một kỳ, dùng để so sánh với kỳ đang xem.
     *
     * @return array{from: string, to: string, total_loans: int, on_time_rate: ?float, fines_collected: int, new_members: int}
     */
    public function summary(string $from, string $to): array
    {
        $agg = self::aggregate($this->loansInRange($from, $to), $from, $to, 0);
        return [
            'from' => $from,
            'to' => $to,
            'total_loans' => (int) $agg['total_loans'],
            'on_time_rate' => $agg['on_time_rate'],
            'fines_collected' => $this->finesCollected($from, $to),
            'new_members' => $this->newMembers($from, $to),
        ];
    }

    /**
     * Kỳ liền trước có cùng số ngày. VD: 01/12–31/12 → 31/10–30/11.
     *
     * @return array{0: string, 1: string}
     */
    public static function previousRange(string $from, string $to): array
    {
        $tz = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($from, $tz);
        $end = new DateTimeImmutable($to, $tz);
        $days = (int) $start->diff($end)->days;
        $prevEnd = $start->modify('-1 day');
        $prevStart = $prevEnd->modify('-' . $days . ' days');
        return [$prevStart->format('Y-m-d'), $prevEnd->format('Y-m-d')];
    }

    /** Phần trăm thay đổi so với kỳ trước; null khi kỳ trước bằng 0 (không chia được). */
    public static function changePercent(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }
        return round(($current - $previous) * 100 / $previous, 1);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function loansInRange(string $from, string $to): array
    {
        $sql = 'SELECT l.id, l.loan_date, l.due_date, l.return_date, l.status, l.fine_amount,
                       b.id AS book_id, b.title AS book_title, b.author AS book_author,
                       c.name AS category_name,
                       m.id AS member_id, m.member_code, m.full_name AS member_name
                FROM loans l
                INNER JOIN books b ON b.id = l.book_id
                INNER JOIN categories c ON c.id = b.category_id
                INNER JOIN members m ON m.id = l.member_id
                WHERE l.loan_date >= :from_date AND l.loan_date <= :to_date
                ORDER BY l.loan_date ASC, l.id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':from_date' => $from, ':to_date' => $to]);
        return $stmt->fetchAll();
    }

    public function finesCollected(string $from, string $to): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(fine_amount), 0) FROM loans
             WHERE status = 'returned' AND return_date >= :from_date AND return_date <= :to_date"
        );
        $stmt->execute([':from_date' => $from, ':to_date' => $to]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Phiếu đang quá hạn tính đến hôm nay và tiền phạt dự kiến nếu trả ngay hôm nay.
     *
     * @return array{count: int, estimated_fine: int}
     */
    public function outstandingOverdue(string $today): array
    {
        $stmt = $this->pdo->prepare("SELECT due_date FROM loans WHERE status = 'borrowed' AND due_date < :today");
        $stmt->execute([':today' => $today]);
        $count = 0;
        $fine = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $dueDate) {
            $count++;
            $fine += LibraryRules::calculateFine((string) $dueDate, $today);
        }
        return ['count' => $count, 'estimated_fine' => $fine];
    }

    public function newMembers(string $from, string $to): int
    {
        $toNext = (new DateTimeImmutable($to, new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM members WHERE created_at >= :from_date AND created_at < :to_next');
        $stmt->execute([':from_date' => $from, ':to_next' => $toNext]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Tổng hợp danh sách phiếu mượn thành các chỉ số báo cáo (hàm thuần, không truy cập CSDL).
     *
     * @param array<int, array<string, mixed>> $loans
     * @return array<string, mixed>
     */
    public static function aggregate(array $loans, string $from, string $to, int $topLimit = 10): array
    {
        $months = self::monthBuckets($from, $to);
        $books = [];
        $members = [];
        $categories = [];
        $total = 0;
        $returned = 0;
        $returnedLate = 0;
        $stillBorrowed = 0;

        foreach ($loans as $loan) {
            $total++;
            $ym = substr((string) $loan['loan_date'], 0, 7);
            if (isset($months[$ym])) {
                $months[$ym]['count']++;
            }

            if ($loan['status'] === 'returned') {
                $returned++;
                if ((string) ($loan['return_date'] ?? '') > (string) $loan['due_date']) {
                    $returnedLate++;
                }
            } else {
                $stillBorrowed++;
            }

            $bookId = (int) $loan['book_id'];
            $books[$bookId] ??= ['id' => $bookId, 'title' => (string) $loan['book_title'], 'author' => (string) $loan['book_author'], 'count' => 0];
            $books[$bookId]['count']++;

            $memberId = (int) $loan['member_id'];
            $members[$memberId] ??= ['id' => $memberId, 'code' => (string) $loan['member_code'], 'name' => (string) $loan['member_name'], 'count' => 0];
            $members[$memberId]['count']++;

            $catName = (string) $loan['category_name'];
            $categories[$catName] ??= ['name' => $catName, 'count' => 0];
            $categories[$catName]['count']++;
        }

        return [
            'from' => $from,
            'to' => $to,
            'total_loans' => $total,
            'returned' => $returned,
            'returned_late' => $returnedLate,
            'still_borrowed' => $stillBorrowed,
            'on_time_rate' => $returned > 0 ? round(($returned - $returnedLate) * 100 / $returned, 1) : null,
            'monthly' => array_values($months),
            'top_books' => self::topN($books, $topLimit),
            'top_members' => self::topN($members, $topLimit),
            'categories' => self::topN($categories, PHP_INT_MAX),
        ];
    }

    /**
     * Các tháng từ $from đến $to (tối đa MAX_CHART_MONTHS tháng gần nhất), khóa 'Y-m'.
     *
     * @return array<string, array{ym: string, label: string, count: int}>
     */
    public static function monthBuckets(string $from, string $to): array
    {
        $tz = new DateTimeZone('UTC');
        $cursor = new DateTimeImmutable(substr($from, 0, 7) . '-01', $tz);
        $end = new DateTimeImmutable(substr($to, 0, 7) . '-01', $tz);
        if ($cursor > $end) {
            return [];
        }

        $buckets = [];
        while ($cursor <= $end) {
            $ym = $cursor->format('Y-m');
            $buckets[$ym] = ['ym' => $ym, 'label' => $cursor->format('m/Y'), 'count' => 0];
            $cursor = $cursor->modify('+1 month');
        }

        if (count($buckets) > self::MAX_CHART_MONTHS) {
            $buckets = array_slice($buckets, -self::MAX_CHART_MONTHS, null, true);
        }
        return $buckets;
    }

    /**
     * @param array<int|string, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private static function topN(array $items, int $limit): array
    {
        $list = array_values($items);
        usort($list, static function (array $a, array $b): int {
            $byCount = $b['count'] <=> $a['count'];
            if ($byCount !== 0) {
                return $byCount;
            }
            return strcmp((string) ($a['title'] ?? $a['name']), (string) ($b['title'] ?? $b['name']));
        });
        return array_slice($list, 0, max(0, $limit));
    }
}
