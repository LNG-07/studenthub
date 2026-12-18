<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;
use App\Models\SearchHistoryModel;

$isLoggedIn = Auth::check();
$csrf = Helpers::csrfToken();
$items = $result['items'];
$publishYears = $publishYears ?? [];
$savedFilters = $savedFilters ?? [];
$frequentKeywords = $frequentKeywords ?? [];
$sortOptions = SearchHistoryModel::SORT_LABELS;
?>
<section class="page-header">
    <div>
        <h1>Danh mục sách thư viện</h1>
        <p class="muted tabular">Tìm thấy <?= Helpers::e($result['total']) ?> đầu sách phù hợp.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('book-scan')) ?>">Quét mã sách</a>
        <?php if ($isLoggedIn): ?>
            <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('book-form')) ?>">+ Thêm sách mới</a>
        <?php endif; ?>
    </div>
</section>

<section class="card filter-card">
    <form method="get" action="index.php" class="filter-bar" id="books-filter-form">
        <input type="hidden" name="route" value="books">
        <input type="hidden" name="track" value="1">
        <div class="field grow">
            <label for="q">Từ khóa</label>
            <input id="q" type="text" name="q" value="<?= Helpers::e($filters['q']) ?>"<?= !empty($frequentKeywords) ? ' list="frequent-keywords"' : '' ?> placeholder="Tên sách, tác giả, NXB hoặc ISBN...">
        </div>
        <div class="field">
            <label for="category_id">Thể loại</label>
            <select id="category_id" name="category_id">
                <option value="0">Tất cả thể loại</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= Helpers::e($cat['id']) ?>" <?= ((int) $filters['category_id'] === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= Helpers::e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="availability">Tình trạng</label>
            <select id="availability" name="availability">
                <option value="">Tất cả</option>
                <option value="available" <?= ($filters['availability'] === 'available') ? 'selected' : '' ?>>Còn sách</option>
                <option value="out" <?= ($filters['availability'] === 'out') ? 'selected' : '' ?>>Đã mượn hết</option>
            </select>
        </div>
        <div class="field">
            <label for="publish_year">Năm XB</label>
            <select id="publish_year" name="publish_year">
                <option value="0">Tất cả năm</option>
                <?php foreach ($publishYears as $year): ?>
                    <option value="<?= Helpers::e($year) ?>" <?= ((int) ($filters['publish_year'] ?? 0) === (int) $year) ? 'selected' : '' ?>>
                        <?= Helpers::e($year) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="sort">Sắp xếp</label>
            <select id="sort" name="sort">
                <option value="">Mới nhất</option>
                <?php foreach ($sortOptions as $sortKey => $sortLabel): ?>
                    <option value="<?= Helpers::e($sortKey) ?>" <?= (($filters['sort'] ?? '') === $sortKey) ? 'selected' : '' ?>>
                        <?= Helpers::e($sortLabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($isLoggedIn && !empty($savedFilters)): ?>
            <div class="field">
                <label for="saved-filter-select">Bộ lọc hay tra</label>
                <select id="saved-filter-select" data-navigate-select>
                    <option value="">— Chọn nhanh (<?= Helpers::e(count($savedFilters)) ?>) —</option>
                    <?php foreach ($savedFilters as $savedItem): ?>
                        <option value="<?= Helpers::e(Helpers::url('books', SearchHistoryModel::buildQueryParams($savedItem))) ?>">
                            <?= Helpers::e(SearchHistoryModel::formatLabel($savedItem)) ?> (<?= Helpers::e($savedItem['search_count']) ?>×)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Đặt lại</a>
        </div>
    </form>
    <?php
    $returnRoute = 'books';
    require BASE_PATH . '/app/Views/partials/saved_filters.php';
    ?>
</section>

<section class="card">
    <?php if (empty($items)): ?>
        <div class="empty-state">
            <p>Không tìm thấy đầu sách nào khớp điều kiện lọc.</p>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Xem toàn bộ sách</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Bìa</th>
                        <th>Thông tin sách</th>
                        <th>Thể loại</th>
                        <th>Kệ</th>
                        <th class="num">Khả dụng</th>
                        <?php if ($isLoggedIn): ?>
                            <th class="num">Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $book): ?>
                        <tr>
                            <td class="cover-cell">
                                <?php if (!empty($book['cover_image'])): ?>
                                    <img class="book-thumb" src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Bìa <?= Helpers::e($book['title']) ?>">
                                <?php else: ?>
                                    <div class="book-thumb-placeholder" aria-hidden="true">SÁCH</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $book['id']])) ?>"><?= Helpers::e($book['title']) ?></a></strong>
                                <div class="muted small">Tác giả: <?= Helpers::e($book['author']) ?> · ISBN: <span class="mono"><?= Helpers::e($book['isbn']) ?></span></div>
                                <?php if (!empty($book['publisher']) || !empty($book['publish_year'])): ?>
                                    <div class="muted small"><?= Helpers::e($book['publisher'] ?? '—') ?><?= !empty($book['publish_year']) ? ' (' . Helpers::e($book['publish_year']) . ')' : '' ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= Helpers::e($book['category_name']) ?></td>
                            <td><?= Helpers::e($book['shelf_location'] ?? '—') ?></td>
                            <td class="num tabular">
                                <span class="badge <?= (int) $book['available_copies'] > 0 ? 'badge-ok' : 'badge-danger' ?>">
                                    <?= Helpers::e($book['available_copies']) ?> / <?= Helpers::e($book['total_copies']) ?>
                                </span>
                            </td>
                            <?php if ($isLoggedIn): ?>
                                <td class="num row-actions">
                                    <?php if ((int) $book['available_copies'] > 0): ?>
                                        <a class="btn btn-sm btn-secondary" href="<?= Helpers::e(Helpers::url('loan-create', ['book_id' => $book['id']])) ?>">Cho mượn</a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('book-form', ['id' => $book['id']])) ?>">Sửa</a>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('book-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa đầu sách này?">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= Helpers::e($book['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger-ghost">Xóa</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($result['total_pages'] > 1): ?>
            <nav class="pagination" aria-label="Phân trang danh mục sách">
                <?php for ($p = 1; $p <= $result['total_pages']; $p++): ?>
                    <a class="page-link <?= $p === $result['page'] ? 'is-active' : '' ?>"
                       href="<?= Helpers::e(Helpers::url('books', array_filter([
                           'q' => $filters['q'],
                           'category_id' => $filters['category_id'] ?: null,
                           'availability' => $filters['availability'],
                           'publish_year' => !empty($filters['publish_year']) ? $filters['publish_year'] : null,
                           'sort' => $filters['sort'] ?? '',
                           'paged' => 1,
                           'page' => $p,
                       ], static fn (mixed $v): bool => $v !== null && $v !== ''))) ?>">
                        <?= Helpers::e($p) ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
