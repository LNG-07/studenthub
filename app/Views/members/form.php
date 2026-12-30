<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\LibraryRules;

$isEdit = !empty($member['id']);
$csrf = Helpers::csrfToken();
$today = date('Y-m-d');
?>
<section class="page-header">
    <div>
        <h1><?= $isEdit ? 'Hồ sơ độc giả' : 'Đăng ký độc giả mới' ?></h1>
        <p class="muted">Mỗi độc giả được mượn tối đa <?= Helpers::e(LibraryRules::MAX_ACTIVE_LOANS) ?> cuốn sách cùng lúc.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Quay lại danh sách</a>
    </div>
</section>

<section class="card form-card">
    <form method="post" action="<?= Helpers::e(Helpers::url('member-save')) ?>" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
        <input type="hidden" name="id" value="<?= Helpers::e($member['id'] ?? 0) ?>">

        <div class="field">
            <label for="member_code">Mã thẻ / MSSV <span class="req">*</span></label>
            <input id="member_code" type="text" name="member_code" maxlength="20" required value="<?= Helpers::e($member['member_code'] ?? '') ?>" placeholder="225002005">
            <?php if (isset($errors['member_code'])): ?><span class="field-error"><?= Helpers::e($errors['member_code']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="full_name">Họ và tên <span class="req">*</span></label>
            <input id="full_name" type="text" name="full_name" maxlength="120" required value="<?= Helpers::e($member['full_name'] ?? '') ?>">
            <?php if (isset($errors['full_name'])): ?><span class="field-error"><?= Helpers::e($errors['full_name']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email <span class="req">*</span></label>
            <input id="email" type="email" name="email" maxlength="150" required value="<?= Helpers::e($member['email'] ?? '') ?>">
            <?php if (isset($errors['email'])): ?><span class="field-error"><?= Helpers::e($errors['email']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="phone">Số điện thoại <span class="req">*</span></label>
            <input id="phone" type="text" name="phone" maxlength="20" required value="<?= Helpers::e($member['phone'] ?? '') ?>">
            <?php if (isset($errors['phone'])): ?><span class="field-error"><?= Helpers::e($errors['phone']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="status">Trạng thái thẻ</label>
            <select id="status" name="status">
                <option value="active" <?= (($member['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Hoạt động</option>
                <option value="locked" <?= (($member['status'] ?? '') === 'locked') ? 'selected' : '' ?>>Khóa thẻ</option>
            </select>
        </div>

        <div class="form-actions span-2">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu hồ sơ' : 'Đăng ký độc giả' ?></button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Hủy</a>
        </div>
    </form>
</section>

<?php if ($isEdit): ?>
<section class="card mt-16">
    <div class="card-head">
        <h2>Lịch sử mượn / trả sách</h2>
    </div>
    <?php if (empty($history)): ?>
        <div class="empty-state"><p>Độc giả chưa có lượt mượn sách nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ảnh &amp; Loại sách</th>
                        <th>Mã phiếu</th>
                        <th>Sách</th>
                        <th>Ngày mượn</th>
                        <th>Hạn trả</th>
                        <th>Ngày trả</th>
                        <th class="num">Tiền phạt</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <?php
                        $isBorrowed = $item['status'] === 'borrowed';
                        $overdueDays = $isBorrowed ? LibraryRules::calculateOverdueDays((string) $item['due_date'], $today) : 0;
                        $displayFine = $isBorrowed ? ($overdueDays * LibraryRules::DAILY_FINE_VND) : (int) $item['fine_amount'];
                        ?>
                        <tr>
                            <td class="cover-cell">
                                <figure class="book-cover-figure">
                                    <?php if (!empty($item['cover_image'])): ?>
                                        <img class="book-thumb" src="<?= Helpers::e(Helpers::url('cover', ['file' => $item['cover_image']])) ?>" alt="Bìa <?= Helpers::e($item['book_title']) ?>">
                                    <?php else: ?>
                                        <div class="book-thumb-placeholder" aria-hidden="true">SÁCH</div>
                                    <?php endif; ?>
                                    <figcaption class="book-cover-caption" title="<?= Helpers::e($item['category_name'] ?? '') ?>"><?= Helpers::e($item['category_name'] ?? 'Chưa phân loại') ?></figcaption>
                                </figure>
                            </td>
                            <td class="mono"><?= Helpers::e($item['loan_code']) ?></td>
                            <td>
                                <?php if (!empty($item['book_id'])): ?>
                                    <a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $item['book_id']])) ?>"><?= Helpers::e($item['book_title']) ?></a>
                                <?php else: ?>
                                    <?= Helpers::e($item['book_title']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $item['loan_date'])) ?></td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $item['due_date'])) ?></td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate($item['return_date'])) ?></td>
                            <td class="num tabular"><?= Helpers::e(Helpers::formatVnd($displayFine)) ?></td>
                            <td>
                                <?php if (!$isBorrowed): ?>
                                    <span class="badge badge-ok">Đã trả</span>
                                <?php elseif ($overdueDays > 0): ?>
                                    <span class="badge badge-danger tabular">Quá hạn <?= Helpers::e($overdueDays) ?> ngày</span>
                                <?php else: ?>
                                    <span class="badge badge-warn">Đang mượn</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
