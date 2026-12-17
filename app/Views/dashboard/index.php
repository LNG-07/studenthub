<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;

$isLoggedIn = Auth::check();
?>
<section class="page-header">
    <div>
        <h1>Bảng điều khiển thư viện</h1>
        <p class="muted">Theo dõi tình trạng kho sách, độc giả và các phiếu mượn cần xử lý tính đến <?= Helpers::e(Helpers::formatDate($today)) ?>.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Tra cứu sách</a>
        <?php if ($isLoggedIn): ?>
            <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('loan-create')) ?>">+ Lập phiếu mượn</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('login')) ?>">Đăng nhập quản trị</a>
        <?php endif; ?>
    </div>
</section>

<form method="get" action="index.php" class="quick-search" role="search" aria-label="Tra cứu sách nhanh">
    <input type="hidden" name="route" value="books">
    <input type="text" name="q" placeholder="Tra cứu nhanh sách theo tên, tác giả hoặc mã ISBN...">
    <button type="submit" class="btn btn-primary">Tìm sách</button>
</form>

<section class="kpi-grid" aria-label="Chỉ số tổng quan">
    <a class="kpi-card" href="<?= Helpers::e(Helpers::url('books')) ?>">
        <span class="kpi-label">Đầu sách hiện có</span>
        <strong class="kpi-value tabular"><?= Helpers::e($stats['total_titles']) ?></strong>
        <span class="kpi-sub tabular">Tổng <?= Helpers::e($stats['total_copies']) ?> bản in</span>
    </a>
    <a class="kpi-card" href="<?= Helpers::e(Helpers::url('books', ['availability' => 'available'])) ?>">
        <span class="kpi-label">Bản sẵn sàng mượn</span>
        <strong class="kpi-value tabular"><?= Helpers::e($stats['available_copies']) ?></strong>
        <span class="kpi-sub tabular">Đang lưu hành tại kho</span>
    </a>
    <?php if ($isLoggedIn): ?>
        <a class="kpi-card" href="<?= Helpers::e(Helpers::url('members')) ?>">
            <span class="kpi-label">Độc giả đăng ký</span>
            <strong class="kpi-value tabular"><?= Helpers::e($stats['total_members']) ?></strong>
            <span class="kpi-sub">Thẻ thư viện đang quản lý</span>
        </a>
        <a class="kpi-card <?= $stats['overdue_loans'] > 0 ? 'kpi-warn' : '' ?>" href="<?= Helpers::e(Helpers::url('loans', ['filter' => $stats['overdue_loans'] > 0 ? 'overdue' : 'borrowed'])) ?>">
            <span class="kpi-label">Đang mượn / Quá hạn</span>
            <strong class="kpi-value tabular"><?= Helpers::e($stats['active_loans']) ?> / <?= Helpers::e($stats['overdue_loans']) ?></strong>
            <span class="kpi-sub">Phạt trễ hạn: 5.000 đ/ngày</span>
        </a>
    <?php else: ?>
        <article class="kpi-card">
            <span class="kpi-label">Độc giả đăng ký</span>
            <strong class="kpi-value tabular"><?= Helpers::e($stats['total_members']) ?></strong>
            <span class="kpi-sub">Thẻ thư viện đang quản lý</span>
        </article>
        <article class="kpi-card <?= $stats['overdue_loans'] > 0 ? 'kpi-warn' : '' ?>">
            <span class="kpi-label">Đang mượn / Quá hạn</span>
            <strong class="kpi-value tabular"><?= Helpers::e($stats['active_loans']) ?> / <?= Helpers::e($stats['overdue_loans']) ?></strong>
            <span class="kpi-sub">Phạt trễ hạn: 5.000 đ/ngày</span>
        </article>
    <?php endif; ?>
</section>

<section class="panel-grid">
    <div class="card">
        <div class="card-head">
            <h2>Phiếu mượn quá hạn cần nhắc trả</h2>
            <?php if ($isLoggedIn): ?>
                <a class="link-subtle" href="<?= Helpers::e(Helpers::url('loans', ['filter' => 'overdue'])) ?>">Xem tất cả</a>
            <?php endif; ?>
        </div>
        <?php if (!$isLoggedIn): ?>
            <div class="empty-state">
                <p>Đăng nhập tài khoản thủ thư để xem chi tiết độc giả có phiếu mượn quá hạn.</p>
                <a class="btn btn-secondary btn-sm" href="<?= Helpers::e(Helpers::url('login')) ?>">Đăng nhập thủ thư</a>
            </div>
        <?php elseif (empty($overdueLoans)): ?>
            <div class="empty-state">
                <p>Hiện không có phiếu mượn nào bị quá hạn.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Độc giả</th>
                            <th>Sách</th>
                            <th>Hạn trả</th>
                            <th class="num">Quá hạn</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdueLoans as $loan): ?>
                            <?php $days = LibraryRules::calculateOverdueDays((string) $loan['due_date'], $today); ?>
                            <tr>
                                <td class="mono"><?= Helpers::e($loan['loan_code']) ?></td>
                                <td><?= Helpers::e($loan['member_name']) ?> <span class="muted">(<?= Helpers::e($loan['member_code']) ?>)</span></td>
                                <td><?= Helpers::e($loan['book_title']) ?></td>
                                <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $loan['due_date'])) ?></td>
                                <td class="num"><span class="badge badge-danger tabular"><?= Helpers::e($days) ?> ngày</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Sách mới cập nhật</h2>
            <a class="link-subtle" href="<?= Helpers::e(Helpers::url('books')) ?>">Xem kho sách</a>
        </div>
        <?php if (empty($recentBooks)): ?>
            <div class="empty-state">
                <p>Chưa có đầu sách nào trong hệ thống.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tên sách</th>
                            <th>Thể loại</th>
                            <th class="num">Còn / Tổng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBooks as $book): ?>
                            <tr>
                                <td>
                                    <strong><a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $book['id']])) ?>"><?= Helpers::e($book['title']) ?></a></strong>
                                    <div class="muted small"><?= Helpers::e($book['author']) ?></div>
                                </td>
                                <td><?= Helpers::e($book['category_name']) ?></td>
                                <td class="num tabular">
                                    <span class="badge <?= (int) $book['available_copies'] > 0 ? 'badge-ok' : 'badge-danger' ?>">
                                        <?= Helpers::e($book['available_copies']) ?> / <?= Helpers::e($book['total_copies']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
