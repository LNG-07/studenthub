<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Chuyển số liệu báo cáo (ReportModel::build) thành các dòng CSV.
 * Hàm thuần, không I/O; mọi ô chữ đều qua LibraryRules::csvSafeCell để chống CSV Formula Injection.
 */
final class ReportCsv
{
    /**
     * @param array<string, mixed> $report
     * @return array<int, array<int, string>>
     */
    public static function rows(array $report): array
    {
        $rows = [];
        $rows[] = ['BÁO CÁO THỐNG KÊ THƯ VIỆN MINI'];
        $rows[] = ['Từ ngày', Helpers::formatDate((string) $report['from']), 'Đến ngày', Helpers::formatDate((string) $report['to'])];
        $rows[] = [];

        $rows[] = ['CHỈ SỐ TRONG KỲ', 'Giá trị'];
        $rows[] = ['Lượt mượn', (string) $report['total_loans']];
        $rows[] = ['Đã trả', (string) $report['returned']];
        $rows[] = ['Trả trễ hạn', (string) $report['returned_late']];
        $rows[] = ['Chưa trả', (string) $report['still_borrowed']];
        $rows[] = ['Tỷ lệ trả đúng hạn (%)', $report['on_time_rate'] === null ? '' : self::num((float) $report['on_time_rate'])];
        $rows[] = ['Tiền phạt đã thu (VNĐ)', (string) (int) $report['fines_collected']];
        $rows[] = ['Phiếu đang quá hạn (hôm nay)', (string) (int) $report['outstanding']['count']];
        $rows[] = ['Tiền phạt dự kiến (VNĐ)', (string) (int) $report['outstanding']['estimated_fine']];
        $rows[] = ['Độc giả mới', (string) (int) $report['new_members']];
        $rows[] = [];

        $rows[] = ['LƯỢT MƯỢN THEO THÁNG', 'Lượt mượn'];
        foreach ($report['monthly'] as $m) {
            $rows[] = [(string) $m['label'], (string) $m['count']];
        }
        $rows[] = [];

        $rows[] = ['TOP SÁCH ĐƯỢC MƯỢN', 'Tác giả', 'Lượt mượn'];
        foreach ($report['top_books'] as $b) {
            $rows[] = [LibraryRules::csvSafeCell((string) $b['title']), LibraryRules::csvSafeCell((string) $b['author']), (string) $b['count']];
        }
        $rows[] = [];

        $rows[] = ['TOP ĐỘC GIẢ', 'Mã thẻ', 'Lượt mượn'];
        foreach ($report['top_members'] as $m) {
            $rows[] = [LibraryRules::csvSafeCell((string) $m['name']), LibraryRules::csvSafeCell((string) $m['code']), (string) $m['count']];
        }
        $rows[] = [];

        $total = max(1, (int) $report['total_loans']);
        $rows[] = ['THỂ LOẠI', 'Lượt mượn', 'Tỷ lệ (%)'];
        foreach ($report['categories'] as $c) {
            $rows[] = [LibraryRules::csvSafeCell((string) $c['name']), (string) $c['count'], self::num($c['count'] * 100 / $total)];
        }

        return $rows;
    }

    public static function filename(string $from, string $to): string
    {
        return 'bao-cao-thu-vien-' . $from . '_' . $to . '.csv';
    }

    /** Số thập phân dùng dấu phẩy để Excel tiếng Việt hiểu đúng. */
    private static function num(float $value): string
    {
        return number_format($value, 1, ',', '');
    }
}
