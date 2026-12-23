<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;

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
            <figure class="book-cover-figure book-cover-figure-lg">
                <?php if (!empty($book['cover_image'])): ?>
                    <img class="book-cover-lg" src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Bìa <?= Helpers::e($book['title']) ?>">
                <?php else: ?>
                    <div class="book-cover-lg-placeholder" aria-hidden="true">CHƯA CÓ ẢNH BÌA</div>
                <?php endif; ?>
                <figcaption class="book-cover-caption">Loại sách: <?= Helpers::e($book['category_name']) ?></figcaption>
            </figure>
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
        </div>
    </div>
</section>

<?php if ($isLoggedIn): ?>
<?php
$bookReservations = $reservations ?? [];
$activeMembersList = $activeMembers ?? [];
?>
<?php if ($avail === 0 || !empty($bookReservations)): ?>
<section class="card mt-16" id="book-reservations">
    <div class="card-head">
        <div>
            <h2>Hàng đợi đặt trước / Giữ chỗ</h2>
            <p class="muted small">
                <?php if ($avail === 0): ?>
                    Đầu sách hiện đã mượn hết. Khi có bản trả về, hệ thống sẽ tự động giữ sách <?= Helpers::e(LibraryRules::RESERVATION_HOLD_DAYS) ?> ngày cho người đứng đầu hàng đợi.
                <?php else: ?>
                    Các phiếu đặt trước đang hiệu lực cho đầu sách này.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($avail === 0 && !empty($activeMembersList)): ?>
        <form method="post" action="<?= Helpers::e(Helpers::url('reservation-store')) ?>" class="form-grid" style="margin-bottom: 1.25rem;">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
            <input type="hidden" name="return_route" value="book-detail">
            <div class="field">
                <label for="detail_res_member">Độc giả đặt trước <span class="req">*</span></label>
                <select id="detail_res_member" name="member_id" required>
                    <option value="">— Chọn độc giả —</option>
                    <?php foreach ($activeMembersList as $m): ?>
                        <option value="<?= Helpers::e($m['id']) ?>">
                            <?= Helpers::e($m['full_name']) ?> (<?= Helpers::e($m['member_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="detail_res_note">Ghi chú (tùy chọn)</label>
                <input id="detail_res_note" type="text" name="note" maxlength="255" placeholder="Liên hệ khi sách về...">
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">+ Đặt trước đầu sách này</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if (empty($bookReservations)): ?>
        <div class="empty-state"><p>Chưa có độc giả nào trong hàng đợi đặt trước cho đầu sách này.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Độc giả</th>
                        <th>Ngày đặt</th>
                        <th>Trạng thái</th>
                        <th class="num">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookReservations as $res): ?>
                        <?php $isReady = $res['status'] === 'ready'; ?>
                        <tr>
                            <td class="mono"><?= Helpers::e($res['reservation_code']) ?></td>
                            <td><?= Helpers::e($res['member_name']) ?> <span class="muted mono">(<?= Helpers::e($res['member_code']) ?>)</span></td>
                            <td class="tabular"><?= Helpers::e(Helpers::formatDate((string) $res['reserved_date'])) ?></td>
                            <td>
                                <?php if ($isReady): ?>
                                    <span class="badge badge-ok">Sẵn sàng nhận (đến <?= Helpers::e(Helpers::formatDate((string) $res['expires_at'])) ?>)</span>
                                <?php else: ?>
                                    <span class="badge badge-warn tabular">Đang chờ (#<?= Helpers::e($res['queue_position'] ?? '?') ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="num row-actions">
                                <?php if ($isReady || $avail > 0): ?>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('reservation-fulfill')) ?>" class="inline-form"
                                          data-confirm="Chuyển phiếu đặt trước này thành phiếu mượn?">
                                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= Helpers::e($res['id']) ?>">
                                        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                        <input type="hidden" name="return_route" value="book-detail">
                                        <button type="submit" class="btn btn-sm btn-primary">Lập phiếu mượn</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= Helpers::e(Helpers::url('reservation-cancel')) ?>" class="inline-form"
                                      data-confirm="Xác nhận hủy phiếu đặt trước này?">
                                    <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= Helpers::e($res['id']) ?>">
                                    <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                    <input type="hidden" name="return_route" value="book-detail">
                                    <button type="submit" class="btn btn-sm btn-danger-ghost">Hủy</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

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

<?php
$reviews = $reviews ?? [];
$reviewSummary = $reviewSummary ?? ['avg' => 0.0, 'count' => 0];
$reviewErrors = $reviewErrors ?? [];
$reviewOld = $reviewOld ?? ['reviewer_name' => '', 'rating' => 5, 'comment' => ''];
?>
<section class="card mt-16" id="book-reviews">
    <div class="card-head">
        <div>
            <h2>Đánh giá từ độc giả</h2>
            <?php if ((int) $reviewSummary['count'] > 0): ?>
                <p class="muted small tabular">
                    <strong>★ <?= Helpers::e(number_format((float) $reviewSummary['avg'], 1)) ?> / 5.0</strong>
                    · Dựa trên <?= Helpers::e($reviewSummary['count']) ?> lượt đánh giá
                </p>
            <?php else: ?>
                <p class="muted small">Chưa có đánh giá nào cho đầu sách này.</p>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" action="<?= Helpers::e(Helpers::url('book-review-save')) ?>" class="form-grid review-form">
        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
        <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">

        <div class="field">
            <label for="reviewer_name">Tên độc giả <span class="req">*</span></label>
            <input id="reviewer_name" type="text" name="reviewer_name" maxlength="120" required
                   value="<?= Helpers::e($reviewOld['reviewer_name'] ?? '') ?>"
                   placeholder="Nhập tên của bạn...">
            <?php if (isset($reviewErrors['reviewer_name'])): ?>
                <span class="field-error"><?= Helpers::e($reviewErrors['reviewer_name']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="rating">Điểm đánh giá <span class="req">*</span></label>
            <select id="rating" name="rating" required>
                <?php for ($star = 5; $star >= 1; $star--): ?>
                    <option value="<?= $star ?>" <?= ((int) ($reviewOld['rating'] ?? 5) === $star) ? 'selected' : '' ?>>
                        <?= str_repeat('★', $star) . str_repeat('☆', 5 - $star) ?> (<?= $star ?>/5)
                    </option>
                <?php endfor; ?>
            </select>
            <?php if (isset($reviewErrors['rating'])): ?>
                <span class="field-error"><?= Helpers::e($reviewErrors['rating']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field span-2">
            <label for="comment">Nhận xét về cuốn sách <span class="req">*</span></label>
            <textarea id="comment" name="comment" rows="3" maxlength="1000" required
                      placeholder="Chia sẻ cảm nhận ngắn của bạn về nội dung sách..."><?= Helpers::e($reviewOld['comment'] ?? '') ?></textarea>
            <?php if (isset($reviewErrors['comment'])): ?>
                <span class="field-error"><?= Helpers::e($reviewErrors['comment']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions span-2">
            <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
        </div>
    </form>

    <?php if (empty($reviews)): ?>
        <div class="empty-state">
            <p>Hãy là người đầu tiên chia sẻ cảm nhận về đầu sách này.</p>
        </div>
    <?php else: ?>
        <div class="review-list">
            <?php foreach ($reviews as $rev): ?>
                <?php $starCount = max(1, min(5, (int) $rev['rating'])); ?>
                <article class="review-item">
                    <div class="review-item-head">
                        <div>
                            <strong><?= Helpers::e($rev['reviewer_name']) ?></strong>
                            <span class="review-stars" aria-label="<?= $starCount ?> trên 5 sao">
                                <?= str_repeat('★', $starCount) . str_repeat('☆', 5 - $starCount) ?>
                            </span>
                            <span class="muted small tabular review-date">
                                <?= Helpers::e(Helpers::formatDate((string) $rev['created_at'])) ?>
                            </span>
                        </div>
                        <?php if ($isLoggedIn): ?>
                            <form method="post" action="<?= Helpers::e(Helpers::url('book-review-delete')) ?>" class="inline-form"
                                  data-confirm="Xác nhận xóa đánh giá này?">
                                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                <input type="hidden" name="book_id" value="<?= Helpers::e($book['id']) ?>">
                                <input type="hidden" name="review_id" value="<?= Helpers::e($rev['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger-ghost">Xóa</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <p class="muted review-comment"><?= nl2br(Helpers::e($rev['comment'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

