<?php
declare(strict_types=1);

use App\Core\Helpers;

$csrf = Helpers::csrfToken();
?>
<section class="auth-wrap">
    <div class="card auth-card">
        <h1>Đăng nhập thủ thư</h1>
        <p class="muted">Đăng nhập để thêm/sửa sách, quản lý độc giả và lập phiếu mượn trả.</p>

        <?php if (!empty($errors['login'])): ?>
            <div class="alert alert-error" role="alert">
                <span><?= Helpers::e($errors['login']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= Helpers::e(Helpers::url('login')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">

            <div class="field">
                <label for="username">Tên đăng nhập</label>
                <input id="username" type="text" name="username" required autocomplete="username" value="<?= Helpers::e($username) ?>">
            </div>

            <div class="field">
                <label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
        </form>

        <p class="muted small mt-12">
            Chưa có tài khoản thủ thư? <a href="<?= Helpers::e(Helpers::url('register')) ?>">Đăng ký tài khoản mới</a>
        </p>
    </div>
</section>
