<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\LibraryRules;

$csrf = Helpers::csrfToken();
?>
<section class="page-header">
    <div>
        <h1>Quản lý độc giả</h1>
        <p class="muted tabular">Tổng cộng <?= Helpers::e(count($members)) ?> thẻ độc giả trong danh sách.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('member-import')) ?>">Nhập từ CSV</a>
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('member-export', $keyword !== '' ? ['q' => $keyword] : [])) ?>">Xuất CSV</a>
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('member-card', $keyword !== '' ? ['q' => $keyword] : [])) ?>">In thẻ hàng loạt</a>
        <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('member-form')) ?>">+ Thêm độc giả</a>
    </div>
</section>

<section class="card filter-card">
    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="members">
        <div class="field grow">
            <label for="mq">Tìm độc giả</label>
            <input id="mq" type="text" name="q" value="<?= Helpers::e($keyword) ?>" placeholder="MSSV / mã thẻ, họ tên, email hoặc SĐT...">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Đặt lại</a>
        </div>
    </form>
</section>

<section class="card">
    <?php if (empty($members)): ?>
        <div class="empty-state">
            <p>Không tìm thấy độc giả phù hợp.</p>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Xem toàn bộ</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã thẻ / MSSV</th>
                        <th>Họ và tên</th>
                        <th>Liên hệ</th>
                        <th class="num">Đang mượn</th>
                        <th>Trạng thái</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($m['member_code']) ?></td>
                            <td><strong><?= Helpers::e($m['full_name']) ?></strong></td>
                            <td>
                                <div><?= Helpers::e($m['email']) ?></div>
                                <div class="muted small tabular"><?= Helpers::e($m['phone']) ?></div>
                            </td>
                            <td class="num tabular"><?= Helpers::e((int) $m['active_loans']) ?> / <?= Helpers::e(LibraryRules::MAX_ACTIVE_LOANS) ?></td>
                            <td>
                                <?php if ($m['status'] === 'active'): ?>
                                    <span class="badge badge-ok">Hoạt động</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Đã khóa</span>
                                <?php endif; ?>
                            </td>
                            <td class="num row-actions">
                                <?php if ($m['status'] === 'active'): ?>
                                    <a class="btn btn-sm btn-secondary" href="<?= Helpers::e(Helpers::url('loan-create', ['member_id' => $m['id']])) ?>">Mượn sách</a>
                                <?php endif; ?>
                                <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('member-form', ['id' => $m['id']])) ?>">Hồ sơ / Sửa</a>
                                <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('member-card', ['id' => $m['id']])) ?>">In thẻ</a>
                                <form method="post" action="<?= Helpers::e(Helpers::url('member-toggle')) ?>" class="inline-form" data-confirm="<?= $m['status'] === 'active' ? 'Khóa thẻ độc giả này?' : 'Mở khóa thẻ độc giả này?' ?>">
                                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= Helpers::e($m['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost"><?= $m['status'] === 'active' ? 'Khóa thẻ' : 'Mở thẻ' ?></button>
                                </form>
                                <form method="post" action="<?= Helpers::e(Helpers::url('member-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa độc giả này?">
                                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= Helpers::e($m['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger-ghost">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
