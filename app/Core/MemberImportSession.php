<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Giữ tạm kết quả "xem trước" của lần nhập CSV trong session để thủ thư bấm "Xác nhận nhập"
 * mà không phải tải file lên lần nữa. Mỗi lần xem trước có token riêng, dùng một lần, hết hạn sau TTL.
 */
final class MemberImportSession
{
    public const KEY = '_member_import_preview';
    public const TTL_SECONDS = 900; // 15 phút

    /**
     * @param array<string, mixed> $session  Thường là $_SESSION (truyền tham chiếu để test được)
     * @param array<int, array{line: int, data: array<string, string>, errors: array<string, string>}> $rows
     */
    public static function save(array &$session, array $rows, string $fileName, int $now): string
    {
        $token = bin2hex(random_bytes(16));
        $session[self::KEY] = [
            'token' => $token,
            'created' => $now,
            'file_name' => $fileName,
            'rows' => $rows,
        ];
        return $token;
    }

    /**
     * Lấy ra và xóa bản xem trước nếu token khớp và chưa hết hạn; ngược lại trả null.
     *
     * @param array<string, mixed> $session
     * @return array{file_name: string, rows: array<int, array{line: int, data: array<string, string>, errors: array<string, string>}>}|null
     */
    public static function take(array &$session, string $token, int $now): ?array
    {
        $stored = $session[self::KEY] ?? null;
        if (!is_array($stored) || !isset($stored['token'], $stored['created'], $stored['rows'])) {
            return null;
        }
        if (!is_string($stored['token']) || $token === '' || !hash_equals($stored['token'], $token)) {
            return null;
        }
        unset($session[self::KEY]); // dùng một lần
        if ($now - (int) $stored['created'] > self::TTL_SECONDS) {
            return null;
        }
        return [
            'file_name' => (string) ($stored['file_name'] ?? ''),
            'rows' => is_array($stored['rows']) ? $stored['rows'] : [],
        ];
    }

    /** @param array<string, mixed> $session */
    public static function clear(array &$session): void
    {
        unset($session[self::KEY]);
    }
}
