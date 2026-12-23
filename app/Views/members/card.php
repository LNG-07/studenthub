<?php
declare(strict_types=1);

use App\Core\BarcodeSvg;
use App\Core\Helpers;
use App\Core\MemberCardRules;
use App\Core\QrCodeSvg;

$cssVersion = (int) @filemtime(BASE_PATH . '/public/assets/css/member-tools.css');
$withBack = $withBack ?? true;
$memberId = $memberId ?? 0;
$toggleParams = array_filter(['id' => $memberId > 0 ? $memberId : null, 'q' => $keyword !== '' ? $keyword : null], static fn ($v) => $v !== null);
$toggleParams['back'] = $withBack ? '0' : '1';
$ruleLines = MemberCardRules::lines();
?>
<link rel="stylesheet" href="assets/css/member-tools.css?v=<?= $cssVersion ?>">

<section class="page-header">
    <div>
        <h1><?= $single ? 'In thẻ thư viện' : 'In thẻ thư viện hàng loạt' ?></h1>
        <p class="muted tabular">
            <?php if ($single): ?>
                Thẻ khổ 85,6 × 54 mm (cỡ thẻ ATM). Bấm "In thẻ" rồi chọn máy in hoặc "Lưu thành PDF".
            <?php else: ?>
                <?= Helpers::e(count($members)) ?> thẻ đang hoạt động<?= $keyword !== '' ? ' khớp với "' . Helpers::e($keyword) . '"' : '' ?>. Thẻ bị khóa không được in.
            <?php endif; ?>
        </p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('members')) ?>">Quay lại danh sách</a>
        <a class="btn btn-ghost" href="<?= Helpers::e(Helpers::url('member-card', $toggleParams)) ?>"><?= $withBack ? 'Chỉ in mặt trước' : 'In kèm mặt sau' ?></a>
        <?php if (!empty($members)): ?>
            <button type="button" class="btn btn-primary" data-print-trigger>In thẻ</button>
        <?php endif; ?>
    </div>
</section>

<?php if (!$single): ?>
    <section class="card filter-card no-print">
        <form method="get" action="index.php" class="filter-bar">
            <input type="hidden" name="route" value="member-card">
            <div class="field grow">
                <label for="cq">Lọc độc giả cần in thẻ</label>
                <input id="cq" type="text" name="q" value="<?= Helpers::e($keyword) ?>" placeholder="MSSV / mã thẻ, họ tên, email hoặc SĐT...">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('member-card')) ?>">Đặt lại</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if (empty($members)): ?>
    <section class="card">
        <div class="empty-state"><p>Không có thẻ độc giả nào để in.</p></div>
    </section>
<?php else: ?>
    <section class="member-card-sheet" aria-label="Danh sách thẻ thư viện">
        <?php foreach ($members as $m): ?>
            <?php
            $code = (string) $m['member_code'];
            $issued = substr((string) ($m['created_at'] ?? ''), 0, 10);
            $qrMarkup = QrCodeSvg::render(implode("\n", [
                'THẺ THƯ VIỆN MINI - NHÓM 6',
                'Mã thẻ/MSSV: ' . $code,
                'Họ tên: ' . (string) $m['full_name'],
                'Email: ' . (string) $m['email'],
            ]), 3, 2);
            $barcodeMarkup = BarcodeSvg::renderCode128($code, 40, 2);
            $isLocked = $m['status'] !== 'active';
            ?>
            <div class="member-card-pair">
            <article class="member-card<?= $isLocked ? ' is-locked' : '' ?>">
                <header class="member-card-head">
                    <span class="member-card-logo">TV</span>
                    <div>
                        <strong>THƯ VIỆN MINI</strong>
                        <span>Thẻ độc giả · Nhóm 6</span>
                    </div>
                </header>
                <div class="member-card-body">
                    <div class="member-card-info">
                        <span class="member-card-name"><?= Helpers::e($m['full_name']) ?></span>
                        <dl>
                            <div><dt>Mã thẻ</dt><dd class="mono"><?= Helpers::e($code) ?></dd></div>
                            <div><dt>Email</dt><dd><?= Helpers::e($m['email']) ?></dd></div>
                            <div><dt>SĐT</dt><dd class="tabular"><?= Helpers::e($m['phone']) ?></dd></div>
                            <?php if ($issued !== ''): ?>
                                <div><dt>Ngày cấp</dt><dd class="tabular"><?= Helpers::e(Helpers::formatDate($issued)) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                    </div>
                    <?php if ($qrMarkup !== ''): ?>
                        <div class="member-card-qr"><?= $qrMarkup ?></div>
                    <?php endif; ?>
                </div>
                <?php if ($barcodeMarkup !== ''): ?>
                    <div class="member-card-barcode"><?= $barcodeMarkup ?></div>
                <?php endif; ?>
                <?php if ($isLocked): ?>
                    <span class="member-card-stamp">ĐÃ KHÓA</span>
                <?php endif; ?>
            </article>
            <?php if ($withBack): ?>
                <article class="member-card member-card-back" aria-label="Mặt sau thẻ <?= Helpers::e($code) ?>">
                    <strong class="member-card-back-title">NỘI QUY THƯ VIỆN</strong>
                    <ol class="member-card-rules">
                        <?php foreach ($ruleLines as $line): ?>
                            <li><?= Helpers::e($line) ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <div class="member-card-back-foot">
                        <span><?= Helpers::e(MemberCardRules::lostCardNotice()) ?></span>
                        <span class="member-card-sign">Chữ ký chủ thẻ</span>
                    </div>
                </article>
            <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
