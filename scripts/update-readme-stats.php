<?php
declare(strict_types=1);

/**
 * Tự động tổng hợp số commit, số dòng đóng góp và ngôn ngữ sử dụng của từng thành viên từ lịch sử Git,
 * sau đó cập nhật vào vùng <!-- CONTRIBUTORS:START --> ... <!-- CONTRIBUTORS:END --> trong README.md.
 *
 * Dùng trực tiếp trên local hoặc trong GitHub Actions (fetch-depth: 0).
 */

$rootDir = dirname(__DIR__);
$readmePath = $rootDir . '/README.md';
$dryRun = in_array('--dry-run', $argv ?? [], true);

$roster = [
    [
        'name' => 'Trần Tấn Sang',
        'mssv' => '225002032',
        'github' => 'sagntran',
        'aliases' => ['sagntran', 'imjusttrangg@gmail.com', 'tran tan sang', '225002032'],
    ],
    [
        'name' => 'Nguyễn Hữu Lâm',
        'mssv' => '225002007',
        'github' => 'LNG-07',
        'aliases' => ['lng-07', 'lamnguyen.netsec@gmail.com', 'nguyen huu lam', '225002007'],
    ],
    [
        'name' => 'Nguyễn Trung Kiên',
        'mssv' => '225002005',
        'github' => 'nguyentrungkienatt-coder',
        'aliases' => ['nguyentrungkienatt-coder', 'nguyentrungkienatt@gmail.com', 'nguyen trung kien', '225002005'],
    ],
    [
        'name' => 'Nguyễn Quốc Vượng',
        'mssv' => '225002059',
        'github' => 'Nguyen Quoc Vuong',
        'aliases' => ['nguyen quoc vuong', 'vuong152k7@gmail.com', '225002059'],
    ],
    [
        'name' => 'Nguyễn Minh Hải',
        'mssv' => '225001989',
        'github' => 'Nguyen Minh Hai',
        'aliases' => ['nguyen minh hai', 'khahannguyenvu@gmail.com', '225001989'],
    ],
    [
        'name' => 'Nguyễn Huyền Diệu',
        'mssv' => '225001980',
        'github' => 'NguyenHuyenDieu31',
        'aliases' => ['nguyenhuyendieu31', 'nguyen huyen dieu', '225001980@daihocthudo.edu.vn', '225001980'],
    ],
];

function detectLanguage(string $filePath): string
{
    if (str_contains($filePath, ' => ')) {
        $filePath = trim(substr($filePath, (int) strrpos($filePath, ' => ') + 4), " }\t\r\n");
    }
    $base = strtolower(basename($filePath));
    if ($base === '.htaccess') {
        return 'Apache';
    }
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    return match ($ext) {
        'php' => 'PHP',
        'css' => 'CSS',
        'js' => 'JavaScript',
        'sql' => 'SQL',
        'md' => 'Markdown',
        'yml', 'yaml' => 'YAML',
        'html', 'htm' => 'HTML',
        default => 'Khác',
    };
}

function matchRosterIndex(string $authorName, string $authorEmail, array $roster): ?int
{
    $nameLow = strtolower(trim($authorName));
    $emailLow = strtolower(trim($authorEmail));
    foreach ($roster as $idx => $member) {
        foreach ($member['aliases'] as $alias) {
            if ($nameLow === $alias || $emailLow === $alias || str_contains($emailLow, $alias)) {
                return $idx;
            }
        }
    }
    return null;
}

function progressBar(float $percent, int $width = 10): string
{
    $filled = (int) round(max(0.0, min(100.0, $percent)) / 100 * $width);
    return str_repeat('█', $filled) . str_repeat('░', $width - $filled);
}

// Khởi tạo bộ đếm cho 6 thành viên
$stats = [];
foreach ($roster as $idx => $member) {
    $stats[$idx] = [
        'name' => $member['name'],
        'mssv' => $member['mssv'],
        'github' => $member['github'],
        'commits' => 0,
        'added' => 0,
        'deleted' => 0,
        'langs' => [],
    ];
}

// Thu thập git log --no-merges
$cmd = 'git -C ' . escapeshellarg($rootDir) . ' log --no-merges --format="COMMIT:%aN|%aE|%s" --numstat HEAD 2>&1';
$lines = [];
$exitCode = 0;
exec($cmd, $lines, $exitCode);
if ($exitCode !== 0) {
    fwrite(STDERR, "Không thể đọc git log: " . implode("\n", $lines) . "\n");
    exit(1);
}

$currentIdx = null;
$ignoreCurrent = false;
foreach ($lines as $rawLine) {
    $line = trim($rawLine);
    if ($line === '') {
        continue;
    }
    if (str_starts_with($line, 'COMMIT:')) {
        $parts = explode('|', substr($line, 7), 3);
        $aName = $parts[0] ?? '';
        $aEmail = $parts[1] ?? '';
        $subject = $parts[2] ?? '';

        // Bỏ qua commit tự động của GitHub Actions bot để không làm sai lệch thống kê
        if (str_contains(strtolower($aName), 'github-actions') || str_starts_with($subject, 'chore: update contributor stats')) {
            $ignoreCurrent = true;
            $currentIdx = null;
            continue;
        }

        $ignoreCurrent = false;
        $currentIdx = matchRosterIndex($aName, $aEmail, $roster);
        if ($currentIdx !== null) {
            $stats[$currentIdx]['commits']++;
        }
        continue;
    }

    if ($ignoreCurrent || $currentIdx === null) {
        continue;
    }

    if (preg_match('/^(\d+|-)\t(\d+|-)\t(.+)$/', $line, $m)) {
        $add = $m[1] === '-' ? 0 : (int) $m[1];
        $del = $m[2] === '-' ? 0 : (int) $m[2];
        $filePath = $m[3];
        $lang = detectLanguage($filePath);

        $stats[$currentIdx]['added'] += $add;
        $stats[$currentIdx]['deleted'] += $del;
        $stats[$currentIdx]['langs'][$lang] = ($stats[$currentIdx]['langs'][$lang] ?? 0) + $add + $del;
    }
}

// Sắp xếp theo số commit giảm dần, sau đó theo tổng dòng thêm giảm dần
usort($stats, static function (array $a, array $b): int {
    return ($b['commits'] <=> $a['commits']) ?: ($b['added'] <=> $a['added']);
});

$totalCommits = array_sum(array_column($stats, 'commits'));
$totalAdded = array_sum(array_column($stats, 'added'));

$rows = [];
$chartLabels = [];
$chartLines = [];
$chartCommits = [];

foreach ($stats as $s) {
    $linePct = $totalAdded > 0 ? ($s['added'] / $totalAdded * 100.0) : 0.0;
    $commitPct = $totalCommits > 0 ? ($s['commits'] / $totalCommits * 100.0) : 0.0;

    arsort($s['langs']);
    $langParts = [];
    foreach (array_slice($s['langs'], 0, 4, true) as $langName => $langChanged) {
        if ($langChanged > 0) {
            $langParts[] = $langName . ' (' . number_format($langChanged, 0, ',', '.') . ')';
        }
    }
    $langStr = !empty($langParts) ? implode(', ', $langParts) : '—';
    $ghCell = $s['github'] !== '—' ? '`@' . $s['github'] . '`' : '—';
    $bar = progressBar($linePct);

    $rows[] = sprintf(
        '| %s | %s | %d (%.1f%%) | `+%s` / `-%s` | `%.1f%%` `%s` | %s |',
        $s['name'],
        $ghCell,
        $s['commits'],
        $commitPct,
        number_format($s['added'], 0, ',', '.'),
        number_format($s['deleted'], 0, ',', '.'),
        $linePct,
        $bar,
        $langStr
    );

    $chartLabels[] = '"' . $s['name'] . '"';
    $chartLines[] = $s['added'];
    $chartCommits[] = $s['commits'];
}

$maxLines = max(10, ...$chartLines);
$maxCommits = max(2, ...$chartCommits);
$updatedAt = gmdate('Y-m-d H:i', time() + 7 * 3600) . ' (UTC+7)';

$block = "<!-- CONTRIBUTORS:START -->\n"
    . "### Bảng & biểu đồ mức độ đóng góp (tự động cập nhật từ lịch sử Git)\n"
    . "*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **{$updatedAt}** · Tổng: **{$totalCommits} commit** (non-merge), **" . number_format($totalAdded, 0, ',', '.') . " dòng thêm** · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*\n\n"
    . "| Thành viên | GitHub | Commit | Dòng thêm / xóa | Đóng góp dòng | Ngôn ngữ sử dụng (số dòng) |\n"
    . "| :--- | :--- | :---: | :---: | :--- | :--- |\n"
    . implode("\n", $rows) . "\n\n"
    . "```mermaid\n"
    . "xychart-beta\n"
    . "    title \"Số dòng mã đóng góp (+dòng) theo thành viên\"\n"
    . "    x-axis [" . implode(', ', $chartLabels) . "]\n"
    . "    y-axis \"Dòng thêm\" 0 --> {$maxLines}\n"
    . "    bar [" . implode(', ', $chartLines) . "]\n"
    . "```\n\n"
    . "```mermaid\n"
    . "xychart-beta\n"
    . "    title \"Số lượng commit (non-merge) theo thành viên\"\n"
    . "    x-axis [" . implode(', ', $chartLabels) . "]\n"
    . "    y-axis \"Commit\" 0 --> {$maxCommits}\n"
    . "    bar [" . implode(', ', $chartCommits) . "]\n"
    . "```\n"
    . "<!-- CONTRIBUTORS:END -->";

if ($dryRun) {
    echo $block . "\n";
    exit(0);
}

if (!is_file($readmePath)) {
    fwrite(STDERR, "Không tìm thấy README.md\n");
    exit(1);
}

$readme = (string) file_get_contents($readmePath);
$pattern = '/<!-- CONTRIBUTORS:START -->.*?<!-- CONTRIBUTORS:END -->/s';
if (preg_match($pattern, $readme) !== 1) {
    fwrite(STDERR, "README.md chưa có marker <!-- CONTRIBUTORS:START --> ... <!-- CONTRIBUTORS:END -->\n");
    exit(1);
}

$updatedReadme = (string) preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $block), $readme, 1);
if ($updatedReadme !== $readme) {
    file_put_contents($readmePath, $updatedReadme);
    echo "Updated README.md contributor stats.\n";
} else {
    echo "README.md contributor stats already up to date.\n";
}
exit(0);
