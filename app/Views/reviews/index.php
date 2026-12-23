<?php
declare(strict_types=1);

use App\Core\Helpers;

$csrf = Helpers::csrfToken();
$totalReviews = array_sum($counts);
?>
<section class="page-header">
    <div>
        <h1>Quản lý đánh giá độc giả</h1>
        <p class="muted tabular">Tổng cộng <?= Helpers::e($totalReviews) ?> lượt đánh giá trên toàn thư viện.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Xem danh mục sách</a>
    </div>
</section>

<section class="card filter-card">
    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="reviews">
        <div class="field grow">
            <label for="q">Từ khóa</label>
            <input id="q" type="text" name="q" value="<?= Helpers::e($filterKeyword) ?>" placeholder="Tên độc giả, nội dung, tên sách hoặc ISBN...">
        </div>
        <div class="field">
            <label for="rating">Số sao</label>
            <select id="rating" name="rating">
                <option value="0">Tất cả mức sao</option>
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <option value="<?= $s ?>" <?= $filterRating === $s ? 'selected' : '' ?>>
                        <?= str_repeat('★', $s) ?> (<?= Helpers::e($counts[$s] ?? 0) ?>)
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Lọc</button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('reviews')) ?>">Đặt lại</a>
        </div>
    </form>
</section>

<section class="card">
    <?php if (empty($reviews)): ?>
        <div class="empty-state">
            <p>Không tìm thấy đánh giá nào phù hợp bộ lọc.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Đầu sách</th>
                        <th>Độc giả</th>
                        <th>Điểm</th>
                        <th>Nhận xét</th>
                        <th>Ngày gửi</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rev): ?>
                        <?php $starCount = max(1, min(5, (int) $rev['rating'])); ?>
                        <tr>
                            <td>
                                <strong><a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $rev['book_id']])) ?>#book-reviews"><?= Helpers::e($rev['book_title']) ?></a></strong>
                                <div class="muted small mono">ISBN: <?= Helpers::e($rev['isbn']) ?></div>
                            </td>
                            <td><?= Helpers::e($rev['reviewer_name']) ?></td>
                            <td style="color: #f59e0b; white-space: nowrap;">
                                <?= str_repeat('★', $starCount) . str_repeat('☆', 5 - $starCount) ?>
                            </td>
                            <td><?= nl2br(Helpers::e($rev['comment'])) ?></td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $rev['created_at'])) ?></td>
                            <td class="num row-actions">
                                <form method="post" action="<?= Helpers::e(Helpers::url('review-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa đánh giá này?">
                                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= Helpers::e($rev['id']) ?>">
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
