<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\LibraryRules;

$csrf = Helpers::csrfToken();
$basketBooks = $basketBooks ?? [];
?>
<section class="page-header">
    <div>
        <h1>Lập phiếu mượn sách</h1>
        <p class="muted">Hệ thống tự động kiểm tra thẻ hoạt động, hạn mức tối đa <?= Helpers::e(LibraryRules::MAX_ACTIVE_LOANS) ?> cuốn và số bản khả dụng.</p>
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
        <?php if (!empty($basketBooks)): ?>
            <div class="basket-panel">
                <div class="basket-head">
                    <div>
                        <strong>Danh sách sách đang chọn (<span class="tabular"><?= Helpers::e(count($basketBooks)) ?></span> cuốn)</strong>
                        <p class="muted small">Các đầu sách dưới đây sẽ được lập phiếu mượn cùng lúc cho độc giả được chọn.</p>
                    </div>
                    <div class="actions">
                        <a class="btn btn-sm btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">+ Thêm sách khác</a>
                        <form method="post" action="<?= Helpers::e(Helpers::url('basket-clear')) ?>" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                            <input type="hidden" name="return_route" value="loan-create">
                            <button type="submit" class="btn btn-sm btn-ghost">Bỏ tất cả</button>
                        </form>
                    </div>
                </div>
                <ul class="basket-list">
                    <?php foreach ($basketBooks as $bItem): ?>
                        <li class="basket-item">
                            <div>
                                <strong><?= Helpers::e($bItem['title']) ?></strong>
                                <span class="muted small"> — <?= Helpers::e($bItem['author']) ?> (Còn <?= Helpers::e($bItem['available_copies']) ?>/<?= Helpers::e($bItem['total_copies']) ?>)</span>
                            </div>
                            <form method="post" action="<?= Helpers::e(Helpers::url('basket-remove')) ?>" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                <input type="hidden" name="book_id" value="<?= Helpers::e($bItem['id']) ?>">
                                <input type="hidden" name="return_route" value="loan-create">
                                <button type="submit" class="btn btn-sm btn-warn-ghost">Bỏ sách</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= Helpers::e(Helpers::url('loan-store')) ?>" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <?php foreach ($basketBooks as $bItem): ?>
                <input type="hidden" name="book_ids[]" value="<?= Helpers::e($bItem['id']) ?>">
            <?php endforeach; ?>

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

            <?php if (empty($basketBooks)): ?>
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
            <?php endif; ?>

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
