<?php
declare(strict_types=1);

use App\Core\Helpers;
use App\Core\SvgBarChart;

$cssVersion = (int) @filemtime(BASE_PATH . '/public/assets/css/member-tools.css');
$chartPoints = array_map(
    static fn (array $m): array => ['label' => $m['label'], 'value' => $m['count']],
    $report['monthly']
);
$chart = SvgBarChart::render($chartPoints, 'Biểu đồ số lượt mượn theo tháng', 'lượt mượn');
$topBookMax = (int) ($report['top_books'][0]['count'] ?? 0);
$topMemberMax = (int) ($report['top_members'][0]['count'] ?? 0);
$catTotal = max(1, (int) $report['total_loans']);
$presets = [
    '30 ngày qua' => [date('Y-m-d', strtotime($today . ' -29 days')), $today],
    'Tháng này' => [date('Y-m-01', strtotime($today)), $today],
    'Năm nay' => [date('Y-01-01', strtotime($today)), $today],
    '12 tháng' => ['', ''],
];
?>
<link rel="stylesheet" href="assets/css/member-tools.css?v=<?= $cssVersion ?>">

<section class="page-header">
    <div>
        <h1>Báo cáo thống kê</h1>
        <p class="muted">Hoạt động mượn trả từ <strong class="tabular"><?= Helpers::e(Helpers::formatDate($from)) ?></strong> đến <strong class="tabular"><?= Helpers::e(Helpers::formatDate($to)) ?></strong>.</p>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="<?= Helpers::e(Helpers::url('reports-export', ['from' => $from, 'to' => $to])) ?>">Xuất CSV</a>
        <button type="button" class="btn btn-secondary" data-print-trigger>In báo cáo</button>
    </div>
</section>

<?php if ($rangeError !== null): ?>
    <div class="alert alert-warning" role="status"><span><?= Helpers::e($rangeError) ?></span></div>
<?php endif; ?>

<section class="card filter-card no-print">
    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="reports">
        <div class="field">
            <label for="rfrom">Từ ngày</label>
            <input id="rfrom" type="date" name="from" value="<?= Helpers::e($from) ?>" max="<?= Helpers::e($today) ?>">
        </div>
        <div class="field">
            <label for="rto">Đến ngày</label>
            <input id="rto" type="date" name="to" value="<?= Helpers::e($to) ?>">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Xem báo cáo</button>
        </div>
    </form>
    <div class="report-presets">
        <span class="muted small">Chọn nhanh:</span>
        <?php foreach ($presets as $label => [$pFrom, $pTo]): ?>
            <a class="btn btn-sm btn-ghost" href="<?= Helpers::e(Helpers::url('reports', $pFrom === '' ? [] : ['from' => $pFrom, 'to' => $pTo])) ?>"><?= Helpers::e($label) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="kpi-grid" aria-label="Chỉ số trong kỳ">
    <article class="kpi-card">
        <span class="kpi-label">Lượt mượn trong kỳ</span>
        <strong class="kpi-value tabular"><?= Helpers::e($report['total_loans']) ?></strong>
        <span class="kpi-sub tabular">Đã trả <?= Helpers::e($report['returned']) ?> · Chưa trả <?= Helpers::e($report['still_borrowed']) ?></span>
    </article>
    <article class="kpi-card">
        <span class="kpi-label">Tỷ lệ trả đúng hạn</span>
        <strong class="kpi-value tabular"><?= $report['on_time_rate'] === null ? '—' : Helpers::e(number_format((float) $report['on_time_rate'], 1, ',', '.')) . '%' ?></strong>
        <span class="kpi-sub tabular"><?= Helpers::e($report['returned_late']) ?> lượt trả trễ hạn</span>
    </article>
    <article class="kpi-card">
        <span class="kpi-label">Tiền phạt đã thu</span>
        <strong class="kpi-value tabular"><?= Helpers::e(Helpers::formatVnd((int) $report['fines_collected'])) ?></strong>
        <span class="kpi-sub">Theo ngày trả sách trong kỳ</span>
    </article>
    <a class="kpi-card <?= $report['outstanding']['count'] > 0 ? 'kpi-warn' : '' ?>" href="<?= Helpers::e(Helpers::url('loans', ['filter' => 'overdue'])) ?>">
        <span class="kpi-label">Đang quá hạn (hôm nay)</span>
        <strong class="kpi-value tabular"><?= Helpers::e($report['outstanding']['count']) ?></strong>
        <span class="kpi-sub tabular">Phạt dự kiến <?= Helpers::e(Helpers::formatVnd((int) $report['outstanding']['estimated_fine'])) ?></span>
    </a>
</section>

<section class="card mt-16">
    <div class="card-head">
        <h2>Lượt mượn theo tháng</h2>
        <span class="muted small tabular">Độc giả mới trong kỳ: <?= Helpers::e($report['new_members']) ?></span>
    </div>
    <?php if ($report['total_loans'] === 0): ?>
        <div class="empty-state"><p>Không có lượt mượn nào trong khoảng thời gian này.</p></div>
    <?php else: ?>
        <div class="report-chart-wrap"><?= $chart ?></div>
    <?php endif; ?>
</section>

<section class="panel-grid mt-16">
    <div class="card">
        <div class="card-head"><h2>Top sách được mượn nhiều</h2></div>
        <?php if (empty($report['top_books'])): ?>
            <div class="empty-state"><p>Chưa có dữ liệu.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="num">#</th><th>Tên sách</th><th>Lượt mượn</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['top_books'] as $i => $b): ?>
                            <tr>
                                <td class="num tabular"><?= Helpers::e($i + 1) ?></td>
                                <td>
                                    <a class="book-title-link" href="<?= Helpers::e(Helpers::url('book-detail', ['id' => $b['id']])) ?>"><?= Helpers::e($b['title']) ?></a>
                                    <div class="muted small"><?= Helpers::e($b['author']) ?></div>
                                </td>
                                <td class="report-meter-cell tabular">
                                    <meter min="0" max="<?= Helpers::e($topBookMax) ?>" value="<?= Helpers::e($b['count']) ?>"></meter>
                                    <span><?= Helpers::e($b['count']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h2>Độc giả mượn nhiều nhất</h2></div>
        <?php if (empty($report['top_members'])): ?>
            <div class="empty-state"><p>Chưa có dữ liệu.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="num">#</th><th>Độc giả</th><th>Lượt mượn</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['top_members'] as $i => $m): ?>
                            <tr>
                                <td class="num tabular"><?= Helpers::e($i + 1) ?></td>
                                <td>
                                    <a class="book-title-link" href="<?= Helpers::e(Helpers::url('member-form', ['id' => $m['id']])) ?>"><?= Helpers::e($m['name']) ?></a>
                                    <div class="muted small mono"><?= Helpers::e($m['code']) ?></div>
                                </td>
                                <td class="report-meter-cell tabular">
                                    <meter min="0" max="<?= Helpers::e($topMemberMax) ?>" value="<?= Helpers::e($m['count']) ?>"></meter>
                                    <span><?= Helpers::e($m['count']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card mt-16">
    <div class="card-head"><h2>Lượt mượn theo thể loại</h2></div>
    <?php if (empty($report['categories'])): ?>
        <div class="empty-state"><p>Chưa có dữ liệu.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Thể loại</th><th class="num">Lượt mượn</th><th class="num">Tỷ lệ</th></tr></thead>
                <tbody>
                    <?php foreach ($report['categories'] as $c): ?>
                        <tr>
                            <td><?= Helpers::e($c['name']) ?></td>
                            <td class="num tabular"><?= Helpers::e($c['count']) ?></td>
                            <td class="num tabular"><?= Helpers::e(number_format($c['count'] * 100 / $catTotal, 1, ',', '.')) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
