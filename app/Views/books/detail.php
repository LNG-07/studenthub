<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\BarcodeSvg;
use App\Core\Helpers;
use App\Core\LibraryRules;

$isLoggedIn = Auth::check();
$csrf = Helpers::csrfToken();
$avail = (int) $book['available_copies'];
$total = (int) $book['total_copies'];
?>
<section class="page-header">
    <div>
        <h1><?= Helpers::e($book['title']) ?></h1>
        <p class="muted">Tác giả: <?= Helpers::e($book['author']) ?> · Thể loại: <?= Helpers::e($book['category_name']) ?></p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Quay lại danh mục</a>
        <?php if ($isLoggedIn): ?>
            <?php if ($avail > 0): ?>
                <a class="btn btn-primary" href="<?= Helpers::e(Helpers::url('loan-create', ['book_id' => $book['id']])) ?>">+ Cho mượn sách này</a>
            <?php endif; ?>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('book-form', ['id' => $book['id']])) ?>">Chỉnh sửa</a>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <div class="book-detail-grid">
        <div>
            <?php if (!empty($book['cover_image'])): ?>
                <img class="book-cover-lg" src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Bìa <?= Helpers::e($book['title']) ?>">
            <?php else: ?>
                <div class="book-cover-lg-placeholder" aria-hidden="true">CHƯA CÓ ẢNH BÌA</div>
            <?php endif; ?>
        </div>
        <div>
            <span class="badge <?= $avail > 0 ? 'badge-ok' : 'badge-danger' ?> tabular">
                <?= $avail > 0 ? "Sẵn sàng: {$avail} / {$total} bản" : "Đã mượn hết (0 / {$total} bản)" ?>
            </span>

            <dl class="detail-meta">
                <div><dt>Mã ISBN</dt><dd class="mono"><?= Helpers::e($book['isbn']) ?></dd></div>
                <div><dt>Nhà xuất bản</dt><dd><?= Helpers::e($book['publisher'] ?? '—') ?></dd></div>
                <div><dt>Năm xuất bản</dt><dd class="tabular"><?= Helpers::e($book['publish_year'] ?? '—') ?></dd></div>
                <div><dt>Vị trí kệ</dt><dd><?= Helpers::e($book['shelf_location'] ?? '—') ?></dd></div>
            </dl>

            <h2>Mô tả nội dung</h2>
            <p class="muted"><?= !empty($book['description']) ? nl2br(Helpers::e($book['description'])) : 'Chưa có mô tả cho đầu sách này.' ?></p>

            <?php $barcodeMarkup = BarcodeSvg::renderCode128((string) $book['isbn']); ?>
            <?php if ($barcodeMarkup !== ''): ?>
                <div class="barcode-box">
                    <div class="barcode-head">
                        <span class="muted small">Mã vạch dán bìa sách (Code 128)</span>
                        <button type="button" class="btn btn-sm btn-secondary no-print" data-print-trigger>In nhãn sách</button>
                    </div>
                    <div class="barcode-preview"><?= $barcodeMarkup ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($isLoggedIn): ?>
<section class="card mt-16">
    <div class="card-head">
        <h2>Lịch sử mượn / trả đầu sách này</h2>
    </div>
    <?php if (empty($loans)): ?>
        <div class="empty-state"><p>Đầu sách này chưa có lượt mượn nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Độc giả</th>
                        <th>Ngày mượn</th>
                        <th>Hạn trả</th>
                        <th>Trạng thái</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $loan): ?>
                        <?php
                        $isBorrowed = $loan['status'] === 'borrowed';
                        $overdueDays = $isBorrowed ? LibraryRules::calculateOverdueDays((string) $loan['due_date'], $today) : 0;
                        ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($loan['loan_code']) ?></td>
                            <td><?= Helpers::e($loan['member_name']) ?> <span class="muted mono">(<?= Helpers::e($loan['member_code']) ?>)</span></td>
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
                            <td class="num row-actions">
                                <?php if ($isBorrowed): ?>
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
<?php endif; ?>
