<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\BarcodeSvg;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Core\QrCodeSvg;

$isLoggedIn = Auth::check();
$inBasket = $inBasket ?? false;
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
                <?php if ($inBasket): ?>
                    <form method="post" action="<?= Helpers::e(Helpers::url('basket-remove')) ?>" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                        <input type="hidden" name="return_route" value="book-detail">
                        <button type="submit" class="btn btn-warn-ghost">Bỏ khỏi danh sách mượn</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= Helpers::e(Helpers::url('basket-add')) ?>" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                        <input type="hidden" name="return_route" value="book-detail">
                        <button type="submit" class="btn btn-primary">+ Thêm vào danh sách mượn</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('book-form', ['id' => $book['id']])) ?>">Chỉnh sửa</a>
            <form method="post" action="<?= Helpers::e(Helpers::url('book-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa đầu sách này khỏi kho? (Sách không có người đang mượn sẽ được xóa.)">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <input type="hidden" name="id" value="<?= Helpers::e($book['id']) ?>">
                <button type="submit" class="btn btn-danger-ghost">Xóa khỏi kho</button>
            </form>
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

            <?php
            $barcodeMarkup = BarcodeSvg::renderCode128((string) $book['isbn']);
            $qrLines = [
                'Sách: ' . (string) $book['title'],
                'Tác giả: ' . (string) $book['author'],
                'Thể loại: ' . (string) $book['category_name'],
                'ISBN: ' . (string) $book['isbn'],
                'NXB: ' . (string) ($book['publisher'] ?? '—') . ' (' . (string) ($book['publish_year'] ?? '—') . ')',
                'Vị trí: ' . (string) ($book['shelf_location'] ?? '—'),
                'Tình trạng: ' . ($avail > 0 ? "Sẵn sàng {$avail}/{$total} bản" : "Đã mượn hết (0/{$total} bản)"),
            ];
            if (!empty($book['description'])) {
                $desc = trim((string) $book['description']);
                if (strlen($desc) > 160) {
                    $desc = substr($desc, 0, 157) . '...';
                }
                $qrLines[] = 'Mô tả: ' . $desc;
            }
            $qrMarkup = QrCodeSvg::render(implode("\n", $qrLines), 4, 3);
            ?>
            <?php if ($barcodeMarkup !== '' || $qrMarkup !== ''): ?>
                <div class="barcode-box">
                    <div class="barcode-head">
                        <span class="muted small">Nhãn dán bìa sách (Quét QR bằng điện thoại để xem thông tin sách)</span>
                        <button type="button" class="btn btn-sm btn-secondary no-print" data-print-trigger>In nhãn sách</button>
                    </div>
                    <div class="code-grid">
                        <?php if ($qrMarkup !== ''): ?>
                            <div class="qr-card">
                                <div class="barcode-preview"><?= $qrMarkup ?></div>
                                <span class="muted small">QR Code thông tin sách</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($barcodeMarkup !== ''): ?>
                            <div class="barcode-card">
                                <div class="barcode-preview"><?= $barcodeMarkup ?></div>
                                <span class="muted small">Mã vạch ISBN (Code 128)</span>
                            </div>
                        <?php endif; ?>
                    </div>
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
