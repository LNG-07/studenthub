<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\LibraryRules;

$csrf = Helpers::csrfToken();
$tabs = [
    'all' => 'Tất cả',
    'borrowed' => 'Đang mượn',
    'overdue' => 'Quá hạn',
    'returned' => 'Đã trả',
];
?>
<section class="page-header">
    <div>
        <h1>Quản lý mượn / trả sách</h1>
        <p class="muted">Ghi nhận giao dịch mượn trả nguyên tử và tự động tính phí trễ hạn (<?= Helpers::e(Helpers::formatVnd(LibraryRules::DAILY_FINE_VND)) ?>/ngày).</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('loans-export', ['filter' => $filter, 'q' => $keyword])) ?>">Xuất CSV</a>
        <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('loan-create')) ?>">+ Lập phiếu mượn</a>
    </div>
</section>

<section class="card filter-card">
    <div class="tabs-row">
        <nav class="tabs" aria-label="Lọc trạng thái phiếu mượn">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="tab <?= $filter === $key ? 'is-active' : '' ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>
                   href="<?= Helpers::e(Helpers::url('loans', ['filter' => $key, 'q' => $keyword])) ?>">
                    <?= Helpers::e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="get" action="index.php" class="inline-search" role="search" aria-label="Tìm kiếm phiếu mượn">
            <input type="hidden" name="route" value="loans">
            <input type="hidden" name="filter" value="<?= Helpers::e($filter) ?>">
            <input type="text" name="q" value="<?= Helpers::e($keyword) ?>" aria-label="Từ khóa phiếu mượn" placeholder="Mã phiếu, độc giả, tên sách...">
            <button type="submit" class="btn btn-secondary btn-sm">Lọc</button>
        </form>
    </div>
</section>

<section class="card">
    <?php if (empty($loans)): ?>
        <div class="empty-state">
            <p>Không có phiếu mượn nào trong danh sách này.</p>
            <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('loan-create')) ?>">Lập phiếu mượn mới</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Độc giả</th>
                        <th>Đầu sách</th>
                        <th>Ngày mượn</th>
                        <th>Hạn trả</th>
                        <th>Trạng thái</th>
                        <th class="num">Tiền phạt</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $loan): ?>
                        <?php
                        $isBorrowed = $loan['status'] === 'borrowed';
                        $overdueDays = $isBorrowed ? LibraryRules::calculateOverdueDays((string) $loan['due_date'], $today) : 0;
                        $estFine = $isBorrowed ? ($overdueDays * LibraryRules::DAILY_FINE_VND) : (int) $loan['fine_amount'];
                        ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($loan['loan_code']) ?></td>
                            <td>
                                <strong><?= Helpers::e($loan['member_name']) ?></strong>
                                <div class="muted small mono"><?= Helpers::e($loan['member_code']) ?></div>
                            </td>
                            <td>
                                <a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $loan['book_id']])) ?>"><?= Helpers::e($loan['book_title']) ?></a>
                                <?php if (!empty($loan['note'])): ?>
                                    <div class="muted small"><?= Helpers::e($loan['note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $loan['loan_date'])) ?></td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $loan['due_date'])) ?></td>
                            <td>
                                <?php if (!$isBorrowed): ?>
                                    <span class="badge badge-ok">Đã trả (<?= Helpers::e(Helpers::formatDate($loan['return_date'])) ?>)</span>
                                <?php elseif ($overdueDays > 0): ?>
                                    <span class="badge badge-danger tabular">Quá hạn <?= Helpers::e($overdueDays) ?> ngày</span>
                                <?php else: ?>
                                    <span class="badge badge-warn">Đang mượn</span>
                                <?php endif; ?>
                            </td>
                            <td class="num tabular"><?= Helpers::e(Helpers::formatVnd($estFine)) ?></td>
                            <td class="num row-actions">
                                <?php if ($isBorrowed): ?>
                                    <?php if ($overdueDays === 0): ?>
                                        <form method="post" action="<?= Helpers::e(Helpers::url('loan-renew')) ?>" class="inline-form" data-confirm="Gia hạn phiếu mượn này thêm 7 ngày?">
                                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= Helpers::e($loan['id']) ?>">
                                            <input type="hidden" name="days" value="7">
                                            <button type="submit" class="btn btn-sm btn-secondary">Gia hạn +7d</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('loan-return')) ?>" class="inline-form" data-confirm="Xác nhận độc giả đã trả cuốn sách này?">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= Helpers::e($loan['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">Ghi nhận trả</button>
                                    </form>
                                <?php else: ?>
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
