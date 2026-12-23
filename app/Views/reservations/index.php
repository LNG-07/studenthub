<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\LibraryRules;

$csrf = Helpers::csrfToken();
$activeTotal = (int) ($counts['pending'] ?? 0) + (int) ($counts['ready'] ?? 0);
$preselectBookId = (int) ($preselectBookId ?? 0);
$statusTabs = [
    'all' => ['label' => 'Tất cả', 'count' => (int) ($counts['all'] ?? 0)],
    'active' => ['label' => 'Đang hiệu lực', 'count' => $activeTotal],
    'pending' => ['label' => 'Đang chờ', 'count' => (int) ($counts['pending'] ?? 0)],
    'ready' => ['label' => 'Sẵn sàng nhận', 'count' => (int) ($counts['ready'] ?? 0)],
    'fulfilled' => ['label' => 'Đã chuyển mượn', 'count' => (int) ($counts['fulfilled'] ?? 0)],
    'expired' => ['label' => 'Hết hạn', 'count' => (int) ($counts['expired'] ?? 0)],
    'cancelled' => ['label' => 'Đã hủy', 'count' => (int) ($counts['cancelled'] ?? 0)],
];
?>
<section class="page-header">
    <div>
        <h1>Đặt trước &amp; Giữ chỗ sách</h1>
        <p class="muted tabular">
            Quản lý hàng đợi FIFO khi đầu sách hết bản in. Thời gian giữ sách khi có bản trả về: <?= Helpers::e(LibraryRules::RESERVATION_HOLD_DAYS) ?> ngày · Tối đa <?= Helpers::e(LibraryRules::MAX_ACTIVE_RESERVATIONS) ?> phiếu/độc giả.
        </p>
    </div>
    <div class="actions">
        <?php if ($overdueHoldCount > 0): ?>
            <form method="post" action="<?= Helpers::e(Helpers::url('reservation-expire')) ?>" class="inline-form"
                  data-confirm="Đánh dấu hết hạn <?= Helpers::e($overdueHoldCount) ?> phiếu giữ chỗ quá hạn và chuyển lượt cho người kế tiếp?">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <button type="submit" class="btn btn-warn-ghost">Cập nhật hết hạn (<?= Helpers::e($overdueHoldCount) ?>)</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books', ['availability' => 'out'])) ?>">Xem sách hết bản</a>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h2>Tạo phiếu đặt trước mới</h2>
    </div>
    <?php if (empty($outOfStockBooks)): ?>
        <p class="muted">Hiện tất cả các đầu sách trong kho đều còn bản khả dụng. Khi có đầu sách được mượn hết (0 bản khả dụng), bạn có thể lập phiếu đặt trước tại đây hoặc ngay trên trang chi tiết sách.</p>
    <?php elseif (empty($members)): ?>
        <p class="muted">Chưa có độc giả nào đang hoạt động để lập phiếu đặt trước.</p>
    <?php else: ?>
        <form method="post" action="<?= Helpers::e(Helpers::url('reservation-store')) ?>" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="return_route" value="reservations">

            <div class="field">
                <label for="res_book_id">Đầu sách đã hết bản <span class="req">*</span></label>
                <select id="res_book_id" name="book_id" required>
                    <option value="">— Chọn đầu sách hết bản in —</option>
                    <?php foreach ($outOfStockBooks as $b): ?>
                        <option value="<?= Helpers::e($b['id']) ?>" <?= ($preselectBookId === (int) $b['id']) ? 'selected' : '' ?>>
                            <?= Helpers::e($b['title']) ?> (ISBN: <?= Helpers::e($b['isbn']) ?> · 0/<?= Helpers::e($b['total_copies']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="res_member_id">Độc giả đặt trước <span class="req">*</span></label>
                <select id="res_member_id" name="member_id" required>
                    <option value="">— Chọn độc giả —</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= Helpers::e($m['id']) ?>">
                            <?= Helpers::e($m['full_name']) ?> (<?= Helpers::e($m['member_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field span-2">
                <label for="res_note">Ghi chú (tùy chọn)</label>
                <input id="res_note" type="text" name="note" maxlength="255" placeholder="Ví dụ: Cần cho đồ án môn học, gọi điện khi có sách...">
            </div>

            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">+ Đặt trước giữ chỗ</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card filter-card mt-16">
    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="reservations">
        <div class="field grow">
            <label for="q">Từ khóa</label>
            <input id="q" type="text" name="q" value="<?= Helpers::e($keyword) ?>" placeholder="Mã phiếu DC, tên sách, ISBN, tên hoặc MSSV độc giả...">
        </div>
        <div class="field">
            <label for="filter">Trạng thái</label>
            <select id="filter" name="filter">
                <?php foreach ($statusTabs as $tabKey => $tab): ?>
                    <option value="<?= Helpers::e($tabKey) ?>" <?= $filter === $tabKey ? 'selected' : '' ?>>
                        <?= Helpers::e($tab['label']) ?> (<?= Helpers::e($tab['count']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Lọc</button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('reservations')) ?>">Đặt lại</a>
        </div>
    </form>
</section>

<section class="card">
    <?php if (empty($reservations)): ?>
        <div class="empty-state">
            <p>Chưa có phiếu đặt trước nào phù hợp với bộ lọc hiện tại.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Đầu sách</th>
                        <th>Độc giả</th>
                        <th>Ngày đặt / Hạn giữ</th>
                        <th>Trạng thái</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $res): ?>
                        <?php
                        $status = (string) $res['status'];
                        $isOverdueHold = !empty($res['is_overdue_hold']);
                        $canFulfill = ($status === 'ready' || ($status === 'pending' && (int) $res['available_copies'] > 0));
                        $canCancel = in_array($status, ['pending', 'ready'], true);
                        ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($res['reservation_code']) ?></td>
                            <td>
                                <strong><a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $res['book_id']])) ?>#book-reservations"><?= Helpers::e($res['book_title']) ?></a></strong>
                                <div class="muted small mono">ISBN: <?= Helpers::e($res['book_isbn']) ?> · Còn: <?= Helpers::e($res['available_copies']) ?>/<?= Helpers::e($res['total_copies']) ?></div>
                                <?php if (!empty($res['note'])): ?>
                                    <div class="muted small">Ghi chú: <?= Helpers::e($res['note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= Helpers::e($res['member_name']) ?>
                                <div class="muted small mono"><?= Helpers::e($res['member_code']) ?></div>
                            </td>
                            <td class="tabular">
                                <div>Đặt: <?= Helpers::e(Helpers::formatDate((string) $res['reserved_date'])) ?></div>
                                <?php if (!empty($res['expires_at'])): ?>
                                    <div class="small <?= $isOverdueHold ? 'field-error' : 'muted' ?>">
                                        Giữ đến: <?= Helpers::e(Helpers::formatDate((string) $res['expires_at'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($status === 'ready'): ?>
                                    <?php if ($isOverdueHold): ?>
                                        <span class="badge badge-danger">Quá hạn giữ chỗ</span>
                                    <?php else: ?>
                                        <span class="badge badge-ok">Sẵn sàng nhận</span>
                                    <?php endif; ?>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="badge badge-warn tabular">Đang chờ (#<?= Helpers::e($res['queue_position'] ?? '?') ?>)</span>
                                <?php elseif ($status === 'fulfilled'): ?>
                                    <span class="badge badge-ok">Đã chuyển mượn</span>
                                <?php elseif ($status === 'expired'): ?>
                                    <span class="badge badge-danger">Hết hạn</span>
                                <?php else: ?>
                                    <span class="badge">Đã hủy</span>
                                <?php endif; ?>
                            </td>
                            <td class="num row-actions">
                                <?php if ($canFulfill): ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('reservation-fulfill')) ?>" class="inline-form"
                                          data-confirm="Chuyển phiếu đặt trước này thành phiếu mượn (<?= Helpers::e(LibraryRules::DEFAULT_LOAN_DAYS) ?> ngày) và trừ tồn kho?">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= Helpers::e($res['id']) ?>">
                                        <input type="hidden" name="return_route" value="reservations">
                                        <button type="submit" class="btn btn-sm btn-primary">Lập phiếu mượn</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canCancel): ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('reservation-cancel')) ?>" class="inline-form"
                                          data-confirm="Xác nhận hủy phiếu đặt trước này?">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= Helpers::e($res['id']) ?>">
                                        <input type="hidden" name="return_route" value="reservations">
                                        <button type="submit" class="btn btn-sm btn-danger-ghost">Hủy</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$canFulfill && !$canCancel): ?>
                                    <span class="muted small">Hoàn tất</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
