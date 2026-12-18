<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;
use App\Models\SearchHistoryModel;

$currentUser = Auth::user();
if ($currentUser === null) {
    return;
}
$savedFilters = $savedFilters ?? [];
$frequentKeywords = $frequentKeywords ?? [];
$returnRoute = $returnRoute ?? 'books';
$csrf = $csrf ?? Helpers::csrfToken();
?>
<?php if (!empty($frequentKeywords)): ?>
    <datalist id="frequent-keywords">
        <?php foreach ($frequentKeywords as $kw): ?>
            <option value="<?= Helpers::e($kw) ?>">
        <?php endforeach; ?>
    </datalist>
<?php endif; ?>

<?php if (!empty($savedFilters)): ?>
    <div class="saved-filters-bar" aria-label="Bộ lọc hay tra cứu của tài khoản">
        <span class="saved-filters-label">Hay tra (<?= Helpers::e($currentUser['username']) ?>):</span>
        <div class="saved-filters-chips">
            <?php foreach ($savedFilters as $item): ?>
                <?php $applyUrl = Helpers::url('books', SearchHistoryModel::buildQueryParams($item)); ?>
                <span class="saved-filter-chip">
                    <a class="chip-link" href="<?= Helpers::e($applyUrl) ?>" title="Áp dụng bộ lọc này">
                        <span><?= Helpers::e(SearchHistoryModel::formatLabel($item)) ?></span>
                        <span class="chip-count tabular" title="Số lần tra cứu"><?= Helpers::e($item['search_count']) ?>×</span>
                    </a>
                    <form method="post" action="<?= Helpers::e(Helpers::url('search-history-delete')) ?>" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= Helpers::e($item['id']) ?>">
                        <input type="hidden" name="return_route" value="<?= Helpers::e($returnRoute) ?>">
                        <button type="submit" class="chip-remove" aria-label="Xóa bộ lọc này" title="Xóa khỏi lịch sử">&times;</button>
                    </form>
                </span>
            <?php endforeach; ?>
        </div>
        <form method="post" action="<?= Helpers::e(Helpers::url('search-history-clear')) ?>" class="inline-form" data-confirm="Xóa toàn bộ bộ lọc hay tra đã nhớ của tài khoản?">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="return_route" value="<?= Helpers::e($returnRoute) ?>">
            <button type="submit" class="btn btn-ghost btn-xs">Xóa lịch sử</button>
        </form>
    </div>
<?php endif; ?>
