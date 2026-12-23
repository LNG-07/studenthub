<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\MemberCsvImport;

$csrf = Helpers::csrfToken();
$cssVersion = (int) @filemtime(BASE_PATH . '/public/assets/css/member-tools.css');
$fieldLabels = [
    'member_code' => 'Mã thẻ',
    'full_name' => 'Họ tên',
    'email' => 'Email',
    'phone' => 'SĐT',
    'status' => 'Trạng thái',
];
?>
<link rel="stylesheet" href="assets/css/member-tools.css?v=<?= $cssVersion ?>">

<section class="page-header">
    <div>
        <h1>Nhập độc giả từ file CSV</h1>
        <p class="muted">Thêm nhiều thẻ độc giả cùng lúc. Mỗi dòng được kiểm tra theo đúng quy tắc của form thêm độc giả.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Quay lại danh sách</a>
        <a class="btn btn-ghost" href="<?= Helpers::e(Helpers::url('member-import-template')) ?>">Tải file mẫu</a>
    </div>
</section>

<section class="card">
    <form method="post" action="<?= Helpers::e(Helpers::url('member-import-store')) ?>" enctype="multipart/form-data" class="import-form">
        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= Helpers::e(MemberCsvImport::MAX_BYTES) ?>">
        <div class="field">
            <label for="csv_file">File CSV (UTF-8, tối đa 1 MB / <?= Helpers::e(MemberCsvImport::MAX_ROWS) ?> dòng) <span class="req">*</span></label>
            <input id="csv_file" type="file" name="csv_file" accept=".csv,text/csv" required>
        </div>
        <div class="actions">
            <button type="submit" name="mode" value="preview" class="btn btn-primary">Kiểm tra &amp; xem trước</button>
            <button type="submit" name="mode" value="import" class="btn btn-secondary">Nhập ngay</button>
        </div>
        <p class="muted small">Khuyên dùng "Kiểm tra &amp; xem trước": hệ thống kiểm tra từng dòng, bạn xem kết quả rồi bấm "Xác nhận nhập" (không cần tải file lại, hiệu lực 15 phút).</p>
    </form>

    <div class="import-help">
        <h2>Định dạng file</h2>
        <ul class="muted">
            <li>Các cột theo thứ tự: <strong>Mã thẻ/MSSV, Họ tên, Email, SĐT, Trạng thái</strong>. Cột Trạng thái có thể bỏ trống (mặc định là hoạt động).</li>
            <li>Dòng tiêu đề không bắt buộc. Nếu có, hệ thống tự nhận cột theo tên (ví dụ "MSSV", "Họ và tên", "Số điện thoại"), nên cột có thể đặt theo thứ tự bất kỳ.</li>
            <li>Trạng thái nhận <code>active</code> / <code>locked</code> hoặc "Hoạt động" / "Khóa".</li>
            <li>Dấu phân cách là dấu phẩy hoặc chấm phẩy. Excel: "Lưu dưới dạng" → <strong>CSV UTF-8</strong>.</li>
            <li>Dòng lỗi hoặc trùng với độc giả đã có sẽ được bỏ qua; các dòng hợp lệ vẫn được thêm.</li>
        </ul>
    </div>
</section>

<?php if (is_array($result)): ?>
    <section class="card mt-16">
        <div class="card-head">
            <h2>Kết quả<?= $result['file_name'] !== '' ? ': ' . Helpers::e($result['file_name']) : '' ?></h2>
        </div>

        <?php if ($result['fatal'] !== null): ?>
            <div class="alert alert-error" role="alert"><span><?= Helpers::e($result['fatal']) ?></span></div>
        <?php elseif ($result['dry_run']): ?>
            <div class="alert alert-info" role="status"><span>Xem trước: chưa lưu dữ liệu. <?= Helpers::e($result['valid']) ?> dòng hợp lệ sẵn sàng nhập<?= $result['invalid'] > 0 ? ', các dòng lỗi sẽ được bỏ qua' : '' ?>.</span></div>
        <?php elseif ($result['inserted'] > 0): ?>
            <div class="alert alert-success" role="status"><span>Đã thêm <?= Helpers::e($result['inserted']) ?> độc giả mới.</span></div>
        <?php else: ?>
            <div class="alert alert-error" role="status"><span>Không có dòng hợp lệ nào để nhập.</span></div>
        <?php endif; ?>

        <div class="import-summary tabular">
            <span>Tổng: <strong><?= Helpers::e($result['total']) ?></strong> dòng</span>
            <span class="badge badge-ok">Hợp lệ: <?= Helpers::e($result['valid']) ?></span>
            <span class="badge <?= $result['invalid'] > 0 ? 'badge-danger' : 'badge-ok' ?>">Lỗi / bỏ qua: <?= Helpers::e($result['invalid']) ?></span>
        </div>

        <?php if (!empty($result['confirm_token'])): ?>
            <form method="post" action="<?= Helpers::e(Helpers::url('member-import-confirm')) ?>" class="import-confirm">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <input type="hidden" name="import_token" value="<?= Helpers::e($result['confirm_token']) ?>">
                <button type="submit" class="btn btn-primary">Xác nhận nhập <?= Helpers::e($result['valid']) ?> độc giả</button>
                <a class="btn btn-ghost" href="<?= Helpers::e(Helpers::url('member-import')) ?>">Hủy</a>
            </form>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">Dòng</th>
                        <th>Mã thẻ</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>SĐT</th>
                        <th>Kết quả</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <tr>
                            <td class="num tabular"><?= Helpers::e($row['line']) ?></td>
                            <td class="mono"><?= Helpers::e($row['data']['member_code']) ?></td>
                            <td><?= Helpers::e($row['data']['full_name']) ?></td>
                            <td><?= Helpers::e($row['data']['email']) ?></td>
                            <td class="tabular"><?= Helpers::e($row['data']['phone']) ?></td>
                            <td>
                                <?php if (empty($row['errors'])): ?>
                                    <span class="badge badge-ok"><?= ($result['dry_run'] || $result['fatal'] !== null) ? 'Hợp lệ' : 'Đã thêm' ?></span>
                                <?php else: ?>
                                    <ul class="import-errors">
                                        <?php foreach ($row['errors'] as $field => $msg): ?>
                                            <li><strong><?= Helpers::e($fieldLabels[$field] ?? $field) ?>:</strong> <?= Helpers::e($msg) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
