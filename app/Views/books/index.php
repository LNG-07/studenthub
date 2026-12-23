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
$basketIds = $basketIds ?? [];
$basketBooks = $basketBooks ?? [];
$sortOptions = SearchHistoryModel::SORT_LABELS;
?>
<section class="page-header">
    <div>
        <h1>Danh mục sách thư viện</h1>
        <p class="muted tabular">Tìm thấy <?= Helpers::e($result['total']) ?> đầu sách phù hợp.</p>
    </div>
    <div class="actions">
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
        <div class="field">
            <label for="per_page">Hiển thị</label>
            <select id="per_page" name="per_page">
                <?php foreach ([5, 8, 10, 20] as $size): ?>
                    <option value="<?= $size ?>" <?= ((int) ($perPage ?? 8) === $size) ? 'selected' : '' ?>>
                        <?= $size ?> cuốn/trang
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

<?php if ($isLoggedIn && !empty($basketBooks)): ?>
<section class="card basket-bar" aria-label="Danh sách sách đang chọn mượn">
    <div class="basket-head">
        <div>
            <strong>Danh sách chọn mượn (<span class="tabular"><?= Helpers::e(count($basketBooks)) ?></span> cuốn)</strong>
            <span class="muted small"> — Có thể chọn tối đa 5 cuốn để lập phiếu mượn cùng lúc.</span>
        </div>
        <div class="actions">
            <a class="btn btn-sm btn-primary" href="<?= Helpers::e(Helpers::url('loan-create')) ?>">Lập phiếu mượn (<?= Helpers::e(count($basketBooks)) ?>)</a>
            <form method="post" action="<?= Helpers::e(Helpers::url('basket-clear')) ?>" class="inline-form">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <input type="hidden" name="return_route" value="books">
                <button type="submit" class="btn btn-sm btn-secondary">Bỏ tất cả</button>
            </form>
        </div>
    </div>
    <div class="saved-filters-chips mt-8">
        <?php foreach ($basketBooks as $bItem): ?>
            <span class="saved-filter-chip">
                <a class="chip-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $bItem['id']])) ?>">
                    <span><?= Helpers::e($bItem['title']) ?></span>
                </a>
                <form method="post" action="<?= Helpers::e(Helpers::url('basket-remove')) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                    <input type="hidden" name="book_id" value="<?= Helpers::e($bItem['id']) ?>">
                    <input type="hidden" name="return_route" value="books">
                    <button type="submit" class="chip-remove" title="Bỏ sách này khỏi danh sách" aria-label="Bỏ sách <?= Helpers::e($bItem['title']) ?>">&times;</button>
                </form>
            </span>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section>
    <?php if (empty($items)): ?>
        <div class="card empty-state-content">
            <h3>Không tìm thấy đầu sách phù hợp</h3>
            <p class="muted">
                Thử đổi từ khóa tìm kiếm, chọn thể loại khác hoặc đặt lại bộ lọc.
            </p>
            <div class="empty-state-actions">
                <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Xem toàn bộ sách</a>
                <?php if (!empty($isLoggedIn)): ?>
                    <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('book-form', ['category_id' => (int) ($filters['category_id'] ?? 0)])) ?>">+ Thêm sách mới</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="reader-book-grid">
            <?php foreach ($items as $book): ?>
                <?php
                $tone = (((int) $book['category_id'] - 1) % 6) + 1;
                $availCount = (int) $book['available_copies'];
                $totalCount = (int) $book['total_copies'];
                $inBasket = $isLoggedIn && in_array((int) $book['id'], $basketIds, true);
                ?>
                <article class="reader-book-card">
                    <a class="book-jacket-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $book['id']])) ?>">
                        <?php if (!empty($book['cover_image'])): ?>
                            <img class="book-jacket-img" src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Bìa <?= Helpers::e($book['title']) ?>">
                        <?php else: ?>
                            <div class="book-jacket cover-tone-<?= $tone ?>">
                                <span class="book-jacket-cat"><?= Helpers::e($book['category_name']) ?></span>
                                <strong class="book-jacket-title"><?= Helpers::e($book['title']) ?></strong>
                                <span class="book-jacket-author"><?= Helpers::e($book['author']) ?></span>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="book-card-meta">
                        <span class="badge <?= $availCount > 0 ? 'badge-ok' : 'badge-danger' ?> tabular">
                            <?= $availCount > 0 ? "Còn sách ({$availCount}/{$totalCount})" : "Đã mượn hết (0/{$totalCount})" ?>
                        </span>
                        <span class="muted small"><?= Helpers::e($book['shelf_location'] ?? '—') ?></span>
                    </div>

                    <h3 class="book-card-title">
                        <a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $book['id']])) ?>"><?= Helpers::e($book['title']) ?></a>
                    </h3>
                    <div class="muted small"><?= Helpers::e($book['author']) ?><?= !empty($book['publish_year']) ? ' · ' . Helpers::e($book['publish_year']) : '' ?></div>
                    <div class="muted small mono">ISBN: <?= Helpers::e($book['isbn']) ?></div>

                    <div class="book-card-footer">
                        <a class="btn btn-sm btn-secondary" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $book['id']])) ?>">Chi tiết</a>
                        <?php if ($isLoggedIn): ?>
                            <?php if ($availCount > 0): ?>
                                <?php if ($inBasket): ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('basket-remove')) ?>" class="inline-form">
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $book): ?>
                        <tr>
                            <td class="cover-cell">
                                <figure class="book-cover-figure">
                                    <?php if (!empty($book['cover_image'])): ?>
                                        <img class="book-thumb" src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Bìa <?= Helpers::e($book['title']) ?>">
                                    <?php else: ?>
                                        <div class="book-thumb-placeholder" aria-hidden="true">SÁCH</div>
                                    <?php endif; ?>
                                    <figcaption class="book-cover-caption" title="<?= Helpers::e($book['category_name']) ?>"><?= Helpers::e($book['category_name']) ?></figcaption>
                                </figure>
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
                                <?php $inBasket = in_array((int) $book['id'], $basketIds, true); ?>
                                <td class="num row-actions">
                                    <?php if ((int) $book['available_copies'] > 0): ?>
                                        <?php if ($inBasket): ?>
                                            <form method="post" action="<?= Helpers::e(Helpers::url('basket-remove')) ?>" class="inline-form">
                                                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                                <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                                <input type="hidden" name="return_route" value="books">
                                                <button type="submit" class="btn btn-sm btn-warn-ghost">Bỏ sách</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= Helpers::e(Helpers::url('basket-add')) ?>" class="inline-form">
                                                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                                <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                                <input type="hidden" name="return_route" value="books">
                                                <button type="submit" class="btn btn-sm btn-secondary">+ Thêm sách</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-secondary" href="<?= Helpers::e(Helpers::url('reservations', ['book_id' => $book['id']])) ?>">Đặt trước</a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('book-form', ['id' => $book['id']])) ?>">Sửa</a>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('book-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa đầu sách này khỏi kho? (Sách không có người đang mượn sẽ được xóa.)">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                        <input type="hidden" name="return_route" value="books">
                                        <button type="submit" class="btn btn-sm btn-warn-ghost">Bỏ sách</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('basket-add')) ?>" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                        <input type="hidden" name="return_route" value="books">
                                        <button type="submit" class="btn btn-sm btn-primary">+ Thêm sách</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('book-form', ['id' => $book['id']])) ?>">Sửa</a>
                            <form method="post" action="<?= Helpers::e(Helpers::url('book-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa đầu sách này khỏi kho? (Sách không có người đang mượn sẽ được xóa.)">
                                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= Helpers::e($book['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger-ghost">Xóa</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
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
                           'per_page' => (int) ($perPage ?? 8),
                       ], static fn (mixed $v): bool => $v !== null && $v !== ''))) ?>">
                        <?= Helpers::e($p) ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
