<?php
declare(strict_types=1);

use App\Core\Helpers;

$csrf = Helpers::csrfToken();
?>
<section class="auth-wrap">
    <div class="card auth-card">
        <h1>Đổi mật khẩu thủ thư</h1>
        <p class="muted">Cập nhật mật khẩu tài khoản quản trị đang đăng nhập.</p>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error" role="alert">
                <span><?= Helpers::e($errors['form']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= Helpers::e(Helpers::url('change-password')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">

            <div class="field">
                <label for="current_password">Mật khẩu hiện tại <span class="req">*</span></label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
            </div>

            <div class="field">
                <label for="new_password">Mật khẩu mới <span class="req">*</span></label>
                <input id="new_password" type="password" name="new_password" required minlength="6" autocomplete="new-password">
                <span class="muted small">Tối thiểu 6 ký tự và khác mật khẩu hiện tại.</span>
            </div>

            <div class="field">
                <label for="confirm_password">Xác nhận mật khẩu mới <span class="req">*</span></label>
                <input id="confirm_password" type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
                <?php if (!empty($errors['confirm_password'])): ?>
                    <span class="field-error"><?= Helpers::e($errors['confirm_password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Lưu mật khẩu mới</button>
                <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('dashboard')) ?>">Hủy</a>
            </div>
        </form>
    </div>
</section>
