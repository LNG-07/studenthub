<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Quản lý phiên đăng nhập thủ thư.
 */
final class Auth
{
    public static function user(): ?array
    {
        $user = $_SESSION['auth_user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(PDO $pdo, string $username, string $password): bool
    {
        $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => trim($username)]);
        $user = $stmt->fetch();

        if (!is_array($user) || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'full_name' => (string) $user['full_name'],
            'role' => (string) $user['role'],
        ];
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_user']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }
        Helpers::setFlash('warning', 'Vui lòng đăng nhập tài khoản thủ thư để thực hiện thao tác quản trị.');
        Helpers::redirect(Helpers::url('login'));
    }
}
