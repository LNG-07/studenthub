<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Các hàm hỗ trợ tầng trình bày, bảo mật HTTP/CSRF và lấy tham số an toàn.
 */
final class Helpers
{
    public static function e(mixed $value): string
    {
        if ($value === null || (!is_scalar($value) && !$value instanceof \Stringable)) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    public static function inputStr(array $source, string $key, string $default = ''): string
    {
        $val = $source[$key] ?? null;
        if (!is_scalar($val)) {
            return $default;
        }
        return trim((string) $val);
    }

    public static function inputInt(array $source, string $key, int $default = 0): int
    {
        $val = $source[$key] ?? null;
        if (!is_scalar($val)) {
            return $default;
        }
        $filtered = filter_var(trim((string) $val), FILTER_VALIDATE_INT);
        return $filtered !== false ? $filtered : $default;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $submittedToken): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '' || !is_string($submittedToken)) {
            return false;
        }
        return hash_equals($sessionToken, $submittedToken);
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    public static function pullFlash(): ?array
    {
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return [
            'type' => (string) ($flash['type'] ?? 'info'),
            'message' => (string) ($flash['message'] ?? ''),
        ];
    }

    public static function url(string $route, array $params = []): string
    {
        $query = array_merge(['route' => $route], $params);
        return 'index.php?' . http_build_query($query);
    }

    public static function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }

    public static function formatDate(?string $ymd): string
    {
        if ($ymd === null || $ymd === '') {
            return '—';
        }
        $dt = LibraryRules::parseIsoDate($ymd);
        return $dt !== null ? $dt->format('d/m/Y') : $ymd;
    }

    public static function formatVnd(int $amount): string
    {
        if ($amount === 0) {
            return '0';
        }
        return number_format($amount, 0, ',', '.') . ' đ';
    }

    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'");
    }
}
