<?php
declare(strict_types=1);

use App\Core\Helpers;

$csrf = Helpers::csrfToken();
?>
<section class="auth-wrap">
    <div class="card auth-card">
        <h1>Đăng ký tài khoản thủ thư</h1>
        <p class="muted">Tạo tài khoản thủ thư mới để sử dụng các chức năng quản lý của thư viện.</p>

        <?php if (!empty($errors['register'])): ?>
            <div class="alert alert-error" role="alert">
                <span><?= Helpers::e($errors['register']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= Helpers::e(Helpers::url('register')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">

            <div class="field">
                <label for="full_name">Họ và tên</label>
                <input id="full_name" type="text" name="full_name" required maxlength="120" autocomplete="name" value="<?= Helpers::e($fullName) ?>">
            </div>

            <div class="field">
                <label for="username">Tên đăng nhập</label>
                <input id="username" type="text" name="username" required minlength="3" maxlength="50" autocomplete="username" value="<?= Helpers::e($username) ?>">
            </div>

            <div class="field">
                <label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" required minlength="4" maxlength="72" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="confirm_password">Nhập lại mật khẩu</label>
                <input id="confirm_password" type="password" name="confirm_password" required minlength="4" maxlength="72" autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Tạo tài khoản</button>
        </form>

        <p class="muted small mt-12">
            Đã có tài khoản? <a href="<?= Helpers::e(Helpers::url('login')) ?>">Đăng nhập ngay</a>
        </p>
    </div>
</section>
