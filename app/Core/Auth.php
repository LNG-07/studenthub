<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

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
        unset($_SESSION['_csrf_token']);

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
        unset($_SESSION['auth_user'], $_SESSION['_csrf_token']);
        BorrowBasket::clear();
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

    public static function changePassword(PDO $pdo, int $userId, string $currentPassword, string $newPassword): void
    {
        if (LibraryRules::strLenUtf8($newPassword) < 6) {
            throw new RuntimeException('Mật khẩu mới phải có ít nhất 6 ký tự.');
        }
        if (strlen($newPassword) > 72) {
            throw new RuntimeException('Mật khẩu mới không được vượt quá 72 byte.');
        }

        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!is_array($user) || !password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new RuntimeException('Mật khẩu hiện tại không chính xác.');
        }

        if (password_verify($newPassword, (string) $user['password_hash'])) {
            throw new RuntimeException('Mật khẩu mới không được trùng mật khẩu hiện tại.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([
            ':hash' => $newHash,
            ':id' => $userId,
        ]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function register(PDO $pdo, string $username, string $fullName, string $password): void
    {
        $username = trim($username);
        $fullName = trim($fullName);

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            throw new RuntimeException('Tên đăng nhập phải từ 3–50 ký tự, chỉ gồm chữ cái, số, dấu chấm, gạch dưới hoặc gạch ngang.');
        }
        if (LibraryRules::strLenUtf8($fullName) < 2 || LibraryRules::strLenUtf8($fullName) > 120) {
            throw new RuntimeException('Họ và tên phải từ 2–120 ký tự.');
        }
        if (LibraryRules::strLenUtf8($password) < 4) {
            throw new RuntimeException('Mật khẩu phải có ít nhất 4 ký tự.');
        }
        if (strlen($password) > 72) {
            throw new RuntimeException('Mật khẩu không được vượt quá 72 byte.');
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $check->execute([':username' => $username]);
        if ($check->fetch() !== false) {
            throw new RuntimeException('Tên đăng nhập đã tồn tại, vui lòng chọn tên khác.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (:username, :hash, :full_name, :role)');
        $stmt->execute([
            ':username' => $username,
            ':hash' => $hash,
            ':full_name' => $fullName,
            ':role' => 'librarian',
        ]);
    }
}
