<?php
declare(strict_types=1);

use App\Core\Helpers;

$isEdit = !empty($book['id']);
$csrf = Helpers::csrfToken();
?>
<section class="page-header">
    <div>
        <h1><?= $isEdit ? 'Cập nhật đầu sách' : 'Thêm đầu sách mới' ?></h1>
        <p class="muted">Điền đầy đủ thông tin thư mục và số lượng bản in trong kho.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Quay lại danh sách</a>
    </div>
</section>

<section class="card form-card">
    <form method="post" action="<?= Helpers::e(Helpers::url('book-save')) ?>" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
        <input type="hidden" name="id" value="<?= Helpers::e($book['id'] ?? 0) ?>">

        <div class="field span-2">
            <label for="title">Tên sách <span class="req">*</span></label>
            <input id="title" type="text" name="title" maxlength="200" required value="<?= Helpers::e($book['title'] ?? '') ?>">
            <?php if (isset($errors['title'])): ?><span class="field-error"><?= Helpers::e($errors['title']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="isbn">Mã ISBN <span class="req">*</span></label>
            <input id="isbn" type="text" name="isbn" maxlength="20" required value="<?= Helpers::e($book['isbn'] ?? '') ?>" placeholder="978-604-...">
            <?php if (isset($errors['isbn'])): ?><span class="field-error"><?= Helpers::e($errors['isbn']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="category_id">Thể loại <span class="req">*</span></label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Chọn thể loại --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= Helpers::e($cat['id']) ?>" <?= ((int) ($book['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= Helpers::e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><span class="field-error"><?= Helpers::e($errors['category_id']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="author">Tác giả <span class="req">*</span></label>
            <input id="author" type="text" name="author" maxlength="150" required value="<?= Helpers::e($book['author'] ?? '') ?>">
            <?php if (isset($errors['author'])): ?><span class="field-error"><?= Helpers::e($errors['author']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="publisher">Nhà xuất bản</label>
            <input id="publisher" type="text" name="publisher" maxlength="150" value="<?= Helpers::e($book['publisher'] ?? '') ?>">
            <?php if (isset($errors['publisher'])): ?><span class="field-error"><?= Helpers::e($errors['publisher']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="publish_year">Năm xuất bản</label>
            <input id="publish_year" type="number" name="publish_year" min="1900" max="<?= Helpers::e((int) date('Y') + 1) ?>" value="<?= Helpers::e($book['publish_year'] ?? '') ?>">
            <?php if (isset($errors['publish_year'])): ?><span class="field-error"><?= Helpers::e($errors['publish_year']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="total_copies">Tổng số bản <span class="req">*</span></label>
            <input id="total_copies" type="number" name="total_copies" min="1" max="1000" required value="<?= Helpers::e($book['total_copies'] ?? 1) ?>">
            <?php if (isset($errors['total_copies'])): ?><span class="field-error"><?= Helpers::e($errors['total_copies']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="shelf_location">Vị trí kệ</label>
            <input id="shelf_location" type="text" name="shelf_location" maxlength="50" value="<?= Helpers::e($book['shelf_location'] ?? '') ?>" placeholder="Kệ A1-01">
            <?php if (isset($errors['shelf_location'])): ?><span class="field-error"><?= Helpers::e($errors['shelf_location']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="cover">Ảnh bìa (JPG/PNG/WebP, tối đa 2MB)</label>
            <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-cover-input>
            <?php if (isset($errors['cover'])): ?><span class="field-error"><?= Helpers::e($errors['cover']) ?></span><?php endif; ?>
            <?php if (!empty($book['cover_image'])): ?>
                <div class="cover-preview">
                    <img src="<?= Helpers::e(Helpers::url('cover', ['file' => $book['cover_image']])) ?>" alt="Ảnh bìa hiện tại">
                </div>
            <?php endif; ?>
        </div>

        <div class="field span-2">
            <label for="description">Mô tả tóm tắt</label>
            <textarea id="description" name="description" rows="3" maxlength="10000"><?= Helpers::e($book['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?><span class="field-error"><?= Helpers::e($errors['description']) ?></span><?php endif; ?>
        </div>

        <div class="form-actions span-2">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Thêm đầu sách' ?></button>
            <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Hủy</a>
        </div>
    </form>
</section>
