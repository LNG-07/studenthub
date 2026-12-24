<?php use App\Core\Helpers as H; ?>

<section class="auth-wrap">
    <div class="card auth-card">
        <h1>Đổi mật khẩu thủ thư</h1>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><?= H::e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= H::e(H::url('change-password')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= H::e(H::csrfToken()) ?>">

            <div class="field">
                <label>Mật khẩu hiện tại *</label>
                <input type="password" name="current_password" required>
            </div>

            <div class="field">
                <label>Mật khẩu mới *</label>
                <input type="password" name="new_password" required minlength="6">
            </div>

            <div class="field">
                <label>Xác nhận mật khẩu mới *</label>
                <input type="password" name="confirm_password" required minlength="6">
                <?php if (!empty($errors['confirm_password'])): ?>
                    <span class="field-error"><?= H::e($errors['confirm_password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a class="btn btn-secondary" href="<?= H::e(H::url('dashboard')) ?>">Hủy</a>
            </div>

        </form>
    </div>
</section>
