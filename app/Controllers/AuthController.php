<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use RuntimeException;

final class AuthController extends BaseController
{
    public function login(): void
    {
        if (Auth::check()) {
            Helpers::redirect(Helpers::url('dashboard'));
        }

        $errors = [];
        $username = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPostCsrfOrRedirect('login');
            $username = Helpers::inputStr($_POST, 'username');
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

            if ($username === '' || $password === '') {
                $errors['login'] = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
            } elseif (Auth::attempt($this->pdo, $username, $password)) {
                Helpers::setFlash('success', 'Đăng nhập thành công.');
                Helpers::redirect(Helpers::url('dashboard'));
            } else {
                $errors['login'] = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            }
        }

        $this->render('auth/login', [
            'activeRoute' => 'login',
            'errors' => $errors,
            'username' => $username,
        ], 'Đăng nhập thủ thư — Thư viện mini');
    }

    public function logout(): void
    {
        $this->verifyPostCsrfOrRedirect('dashboard');
        Auth::logout();
        Helpers::setFlash('info', 'Bạn đã đăng xuất khỏi hệ thống.');
        Helpers::redirect(Helpers::url('dashboard'));
    }

    public function changePassword(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPostCsrfOrRedirect('change-password');
            $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
            $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $errors['form'] = 'Vui lòng nhập đầy đủ các trường mật khẩu.';
            } elseif ($newPassword !== $confirmPassword) {
                $errors['confirm_password'] = 'Xác nhận mật khẩu mới không khớp.';
            } else {
                try {
                    Auth::changePassword($this->pdo, (int) $user['id'], $currentPassword, $newPassword);
                    Helpers::setFlash('success', 'Đã đổi mật khẩu thành công.');
                    Helpers::redirect(Helpers::url('dashboard'));
                } catch (RuntimeException $e) {
                    $errors['form'] = $e->getMessage();
                }
            }
        }

        $this->render('auth/change_password', [
            'activeRoute' => 'change-password',
            'errors' => $errors,
        ], 'Đổi mật khẩu — Thư viện mini');
    }
}
