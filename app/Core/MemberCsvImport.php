<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Đọc & kiểm tra file CSV danh sách độc giả trước khi nhập hàng loạt.
 * Mỗi dòng được kiểm tra bằng đúng quy tắc của form thêm độc giả (LibraryRules::validateMember).
 */
final class MemberCsvImport
{
    public const MAX_BYTES = 1048576; // 1 MB
    public const MAX_ROWS = 1000;

    /** Thứ tự cột mặc định khi file không có dòng tiêu đề */
    public const COLUMNS = ['member_code', 'full_name', 'email', 'phone', 'status'];

    /** Tên cột tiêu đề được chấp nhận (đã chuẩn hóa: chữ thường, bỏ dấu, bỏ khoảng trắng) */
    private const HEADER_ALIASES = [
        'member_code' => ['membercode', 'code', 'mssv', 'mathe', 'mathemssv', 'mssvmathe', 'madocgia'],
        'full_name' => ['fullname', 'name', 'hoten', 'hovaten', 'ten'],
        'email' => ['email', 'mail'],
        'phone' => ['phone', 'sdt', 'sodienthoai', 'dienthoai', 'tel'],
        'status' => ['status', 'trangthai', 'tinhtrang'],
    ];

    /**
     * @return array{fatal: ?string, rows: array<int, array{line: int, data: array<string, string>, errors: array<string, string>}>}
     */
    public static function parse(string $content): array
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }
        if (trim($content) === '') {
            return ['fatal' => 'File CSV trống.', 'rows' => []];
        }
        if (preg_match('//u', $content) !== 1) {
            return ['fatal' => 'File không phải mã hóa UTF-8. Trong Excel hãy chọn "Lưu dưới dạng" → "CSV UTF-8 (Comma delimited)".', 'rows' => []];
        }

        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $firstLine = strtok($content, "\n");
        $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+b');
        if ($handle === false) {
            return ['fatal' => 'Không đọc được nội dung file.', 'rows' => []];
        }
        fwrite($handle, $content);
        rewind($handle);

        $map = null;
        $rows = [];
        $line = 0;
        $seenCodes = [];
        $seenEmails = [];

        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($cells === [null] || implode('', array_map(static fn ($c) => trim((string) $c), $cells)) === '') {
                continue; // bỏ qua dòng trống
            }

            if ($map === null) {
                $headerMap = self::detectHeader($cells);
                $map = $headerMap ?? array_flip(self::COLUMNS);
                if ($headerMap !== null) {
                    if (!isset($headerMap['member_code'], $headerMap['full_name'], $headerMap['email'], $headerMap['phone'])) {
                        fclose($handle);
                        return ['fatal' => 'Dòng tiêu đề thiếu cột bắt buộc. Cần có: Mã thẻ/MSSV, Họ tên, Email, SĐT.', 'rows' => []];
                    }
                    continue; // dòng tiêu đề, không phải dữ liệu
                }
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                return ['fatal' => 'File vượt quá ' . self::MAX_ROWS . ' dòng dữ liệu. Hãy chia nhỏ file.', 'rows' => []];
            }

            $input = [];
            foreach (self::COLUMNS as $col) {
                $input[$col] = isset($map[$col]) ? trim(self::unescapeCell((string) ($cells[$map[$col]] ?? ''))) : '';
            }
            $input['status'] = self::normalizeStatus($input['status']);

            $validated = LibraryRules::validateMember($input);
            $errors = $validated['errors'];

            $codeKey = strtolower($validated['data']['member_code']);
            $emailKey = strtolower($validated['data']['email']);
            if (!isset($errors['member_code']) && isset($seenCodes[$codeKey])) {
                $errors['member_code'] = 'Mã thẻ / MSSV bị lặp với dòng ' . $seenCodes[$codeKey] . ' trong file.';
            }
            if (!isset($errors['email']) && isset($seenEmails[$emailKey])) {
                $errors['email'] = 'Email bị lặp với dòng ' . $seenEmails[$emailKey] . ' trong file.';
            }
            $seenCodes[$codeKey] ??= $line;
            $seenEmails[$emailKey] ??= $line;

            $rows[] = ['line' => $line, 'data' => $validated['data'], 'errors' => $errors];
        }
        fclose($handle);

        if ($rows === []) {
            return ['fatal' => 'File không có dòng dữ liệu nào.', 'rows' => []];
        }
        return ['fatal' => null, 'rows' => $rows];
    }

    /**
     * Nhận diện dòng tiêu đề. Trả về [tên cột => vị trí] hoặc null nếu dòng đầu là dữ liệu.
     *
     * @param array<int, string|null> $cells
     * @return array<string, int>|null
     */
    public static function detectHeader(array $cells): ?array
    {
        $map = [];
        foreach ($cells as $idx => $cell) {
            $key = self::normalizeHeader((string) $cell);
            foreach (self::HEADER_ALIASES as $col => $aliases) {
                if (!isset($map[$col]) && in_array($key, $aliases, true)) {
                    $map[$col] = (int) $idx;
                    break;
                }
            }
        }
        return count($map) >= 2 ? $map : null;
    }

    /** Chuẩn hóa chữ: bỏ dấu tiếng Việt, chữ thường, chỉ giữ a-z0-9 ("Mã thẻ/MSSV" → "mathemssv"). */
    public static function normalizeHeader(string $value): string
    {
        if (trim($value) === '') {
            return ''; // slugify('') trả về giá trị mặc định 'the-loai' nên phải xử lý riêng
        }
        return str_replace('-', '', LibraryRules::slugify($value));
    }

    public static function normalizeStatus(string $value): string
    {
        $key = self::normalizeHeader($value);
        return match ($key) {
            '', 'active', 'hoatdong', 'mo', 'dangmo' => 'active',
            'locked', 'khoa', 'dakhoa', 'lock' => 'locked',
            default => $value,
        };
    }

    /**
     * Gỡ dấu nháy đơn mà LibraryRules::csvSafeCell thêm vào khi xuất (VD "'+84901..." → "+84901..."),
     * để file xuất ra có thể nhập lại nguyên vẹn.
     */
    public static function unescapeCell(string $value): string
    {
        if (strlen($value) >= 2 && $value[0] === "'" && in_array($value[1], ['=', '+', '-', '@', "\t", "\r", "\n", ' '], true)) {
            return substr($value, 1);
        }
        return $value;
    }

    /** Dòng tiêu đề dùng chung cho file mẫu và file xuất (nhập lại được ngay). */
    public const HEADER = ['Mã thẻ/MSSV', 'Họ tên', 'Email', 'SĐT', 'Trạng thái'];

    /**
     * Danh sách độc giả → các dòng CSV đúng định dạng file nhập (chống CSV Formula Injection).
     *
     * @param array<int, array<string, mixed>> $members
     * @return array<int, array<int, string>>
     */
    public static function exportRows(array $members): array
    {
        $rows = [self::HEADER];
        foreach ($members as $m) {
            $rows[] = [
                LibraryRules::csvSafeCell((string) $m['member_code']),
                LibraryRules::csvSafeCell((string) $m['full_name']),
                LibraryRules::csvSafeCell((string) $m['email']),
                LibraryRules::csvSafeCell((string) $m['phone']),
                ($m['status'] ?? 'active') === 'active' ? 'active' : 'locked',
            ];
        }
        return $rows;
    }

    /** Nội dung file CSV mẫu cho người dùng tải về. */
    public static function templateCsv(): string
    {
        return "\xEF\xBB\xBF"
            . "Mã thẻ/MSSV,Họ tên,Email,SĐT,Trạng thái\r\n"
            . "225009001,Nguyễn Văn A,225009001@student.edu.vn,0901009001,active\r\n"
            . "225009002,Trần Thị B,225009002@student.edu.vn,0901009002,locked\r\n";
    }
}
