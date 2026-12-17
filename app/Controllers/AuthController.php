<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;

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
            $password = (string) ($_POST['password'] ?? '');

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
}
