<?php
declare(strict_types=1);

use App\Core\Helpers;

$csrf = Helpers::csrfToken();
?>
<section class="page-header">
    <div>
        <h1>Lập phiếu mượn sách</h1>
        <p class="muted">Hệ thống tự động kiểm tra thẻ hoạt động, hạn mức tối đa 5 cuốn và số bản khả dụng.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('loans')) ?>">Quay lại danh sách</a>
    </div>
</section>

<section class="card form-card">
    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert">
            <span><?= Helpers::e($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($books) || empty($members)): ?>
        <div class="empty-state">
            <p>Cần có ít nhất 1 độc giả đang hoạt động và 1 đầu sách còn bản khả dụng để lập phiếu mượn.</p>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('loans')) ?>">Quay lại</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= Helpers::e(Helpers::url('loan-store')) ?>" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">

            <div class="field span-2">
                <label for="member_id">Độc giả mượn <span class="req">*</span></label>
                <select id="member_id" name="member_id" required>
                    <option value="">-- Chọn độc giả --</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= Helpers::e($m['id']) ?>" <?= ((int) $form['member_id'] === (int) $m['id']) ? 'selected' : '' ?>>
                            <?= Helpers::e($m['member_code']) ?> — <?= Helpers::e($m['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field span-2">
                <label for="book_id">Đầu sách <span class="req">*</span></label>
                <select id="book_id" name="book_id" required>
                    <option value="">-- Chọn đầu sách còn bản --</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= Helpers::e($b['id']) ?>" <?= ((int) $form['book_id'] === (int) $b['id']) ? 'selected' : '' ?>>
                            <?= Helpers::e($b['title']) ?> — <?= Helpers::e($b['author']) ?> (Còn <?= Helpers::e($b['available_copies']) ?>/<?= Helpers::e($b['total_copies']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="loan_date">Ngày mượn <span class="req">*</span></label>
                <input id="loan_date" type="date" name="loan_date" required value="<?= Helpers::e($form['loan_date']) ?>">
            </div>

            <div class="field">
                <label for="due_date">Ngày hẹn trả <span class="req">*</span></label>
                <input id="due_date" type="date" name="due_date" min="<?= Helpers::e($form['loan_date']) ?>" required value="<?= Helpers::e($form['due_date']) ?>">
            </div>

            <div class="field span-2">
                <label for="note">Ghi chú</label>
                <input id="note" type="text" name="note" maxlength="255" value="<?= Helpers::e($form['note']) ?>" placeholder="Ví dụ: Mượn tham khảo đồ án môn học">
            </div>

            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">Xác nhận cho mượn</button>
                <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('loans')) ?>">Hủy</a>
            </div>
        </form>
    <?php endif; ?>
</section>
