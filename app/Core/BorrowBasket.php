<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Giỏ chọn sách tạm thời trong phiên để mượn nhiều cuốn cùng lúc.
 */
final class BorrowBasket
{
    private const SESSION_KEY = '_borrow_basket';

    /**
     * @return array<int, int>
     */
    public static function all(): array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $val) {
            $id = (int) $val;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    public static function count(): int
    {
        return count(self::all());
    }

    public static function contains(int $bookId): bool
    {
        return $bookId > 0 && in_array($bookId, self::all(), true);
    }

    public static function add(int $bookId): bool
    {
        if ($bookId <= 0) {
            return false;
        }
        $ids = self::all();
        if (in_array($bookId, $ids, true)) {
            return true;
        }
        if (count($ids) >= LibraryRules::MAX_ACTIVE_LOANS) {
            return false;
        }
        $ids[] = $bookId;
        $_SESSION[self::SESSION_KEY] = $ids;
        return true;
    }

    public static function remove(int $bookId): void
    {
        if ($bookId <= 0) {
            return;
        }
        $ids = array_values(array_filter(
            self::all(),
            static fn (int $id): bool => $id !== $bookId
        ));
        $_SESSION[self::SESSION_KEY] = $ids;
    }

    public static function clear(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }
}
