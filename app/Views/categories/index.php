<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Helpers;

$isLoggedIn = Auth::check();
$csrf = Helpers::csrfToken();
$isEdit = !empty($editing['id']);
?>
<section class="page-header">
    <div>
        <h1>Thể loại sách</h1>
        <p class="muted">Phân loại tài liệu theo chuyên ngành để hỗ trợ tra cứu nhanh.</p>
    </div>
</section>

<section class="<?= $isLoggedIn ? 'panel-grid-asymmetric' : '' ?>">
    <div class="card">
        <div class="card-head">
            <h2>Danh sách thể loại</h2>
        </div>
        <?php if (empty($categories)): ?>
            <div class="empty-state"><p>Chưa có thể loại nào.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tên thể loại</th>
                            <th>Mô tả</th>
                            <th class="num">Số đầu sách</th>
                            <?php if ($isLoggedIn): ?>
                                <th class="num">Thao tác</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><strong><?= Helpers::e($cat['name']) ?></strong></td>
                                <td class="muted"><?= Helpers::e($cat['description'] ?? '—') ?></td>
                                <td class="num tabular"><span class="badge badge-neutral"><?= Helpers::e($cat['book_count']) ?></span></td>
                                <?php if ($isLoggedIn): ?>
                                    <td class="num row-actions">
                                        <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('categories', ['edit' => $cat['id']])) ?>">Sửa</a>
                                        <form method="post" action="<?= Helpers::e(Helpers::url('category-delete')) ?>" class="inline-form" data-confirm="Xác nhận xóa thể loại này?">
                                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= Helpers::e($cat['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-danger-ghost">Xóa</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isLoggedIn): ?>
        <div class="card">
            <div class="card-head">
                <h2><?= $isEdit ? 'Chỉnh sửa thể loại' : 'Thêm thể loại mới' ?></h2>
            </div>
            <form method="post" action="<?= Helpers::e(Helpers::url('category-save')) ?>" class="stack-form">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <input type="hidden" name="id" value="<?= Helpers::e($editing['id'] ?? 0) ?>">

                <div class="field">
                    <label for="cat-name">Tên thể loại <span class="req">*</span></label>
                    <input id="cat-name" type="text" name="name" maxlength="100" required value="<?= Helpers::e($editing['name'] ?? '') ?>">
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= Helpers::e($errors['name']) ?></span><?php endif; ?>
                </div>

                <div class="field">
                    <label for="cat-desc">Mô tả</label>
                    <textarea id="cat-desc" name="description" rows="3" maxlength="255"><?= Helpers::e($editing['description'] ?? '') ?></textarea>
                    <?php if (isset($errors['description'])): ?><span class="field-error"><?= Helpers::e($errors['description']) ?></span><?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Cập nhật' : 'Thêm thể loại' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('categories')) ?>">Hủy sửa</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>
</section>
