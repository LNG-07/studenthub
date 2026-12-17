<?php
declare(strict_types=1);

use App\Core\Helpers;
?>
<section class="page-header">
    <div>
        <h1>Quét mã sách (ISBN / Barcode)</h1>
        <p class="muted">Dùng máy quét mã vạch USB, camera trình duyệt hoặc nhập trực tiếp mã ISBN để mở nhanh thông tin sách.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('books')) ?>">Quay lại danh mục</a>
    </div>
</section>

<?php if ($notFound): ?>
    <div class="alert alert-warning" role="alert" data-dismissible>
        <span>Không tìm thấy đầu sách nào có mã ISBN <strong class="mono"><?= Helpers::e($code) ?></strong>.</span>
        <button type="button" class="alert-close" aria-label="Đóng thông báo">&times;</button>
    </div>
<?php endif; ?>

<section class="panel-grid">
    <div class="card">
        <div class="card-head">
            <h2>Tra cứu bằng máy quét USB / Nhập mã</h2>
        </div>
        <form method="get" action="index.php" class="stack-form" id="scan-form">
            <input type="hidden" name="route" value="book-scan">
            <div class="field">
                <label for="scan-code-input">Mã vạch / ISBN của sách</label>
                <input id="scan-code-input"
                       type="text"
                       name="code"
                       value="<?= Helpers::e($code) ?>"
                       placeholder="Ví dụ: 978-604-1-00001-1"
                       autocomplete="off"
                       autofocus
                       required>
                <span class="muted small">Hỗ trợ bỏ qua dấu gạch ngang khi quét. Máy quét USB sẽ tự động gửi sau khi quét.</span>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Xem thông tin sách</button>
            </div>
        </form>

        <?php if (!empty($sampleBooks)): ?>
            <div class="scan-samples">
                <p class="muted small">Thử nhanh với một số mã ISBN có sẵn trong thư viện:</p>
                <div class="sample-chips">
                    <?php foreach ($sampleBooks as $item): ?>
                        <a class="badge badge-neutral mono" href="<?= Helpers::e(Helpers::url('book-scan', ['code' => $item['isbn']])) ?>">
                            <?= Helpers::e($item['isbn']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Quét trực tiếp bằng Camera</h2>
        </div>
        <p class="muted small">Sử dụng BarcodeDetector API tích hợp sẵn trên Chrome/Edge để đọc mã vạch Code 128 / EAN-13 trên bìa sách.</p>
        <div class="camera-box">
            <video id="scan-video" class="scan-video" playsinline muted hidden></video>
            <p id="scan-status" class="muted small">Bấm nút bên dưới để bật camera và đưa mã vạch vào khung hình.</p>
        </div>
        <div class="form-actions">
            <button type="button" class="btn btn-primary" id="btn-start-scan">Bật camera quét</button>
            <button type="button" class="btn btn-secondary" id="btn-stop-scan" hidden>Tắt camera</button>
        </div>
    </div>
</section>
