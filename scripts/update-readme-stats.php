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
        'surviving' => 0,
        'langs' => [],
    ];
}

// 1. Thu thập số commit (non-merge, bỏ qua commit tự động của bot)
$cmd = 'git -C ' . escapeshellarg($rootDir) . ' log --no-merges --format="%aN|%aE|%s" HEAD 2>&1';
$logLines = [];
$exitCode = 0;
exec($cmd, $logLines, $exitCode);
if ($exitCode !== 0) {
    fwrite(STDERR, "Không thể đọc git log: " . implode("\n", $logLines) . "\n");
    exit(1);
}

foreach ($logLines as $rawLine) {
    $line = trim($rawLine);
    if ($line === '') {
        continue;
    }
    $parts = explode('|', $line, 3);
    $aName = $parts[0] ?? '';
    $aEmail = $parts[1] ?? '';
    $subject = $parts[2] ?? '';

    if (str_contains(strtolower($aName), 'github-actions') || str_starts_with($subject, 'chore: update contributor stats')) {
        continue;
    }

    $idx = matchRosterIndex($aName, $aEmail, $roster);
    if ($idx !== null) {
        $stats[$idx]['commits']++;
    }
}

// 2. Thu thập đóng góp thực còn tồn tại trong mã nguồn hiện tại qua git blame
$fileLines = [];
$lsCode = 0;
exec('git -C ' . escapeshellarg($rootDir) . ' ls-files 2>&1', $fileLines, $lsCode);
if ($lsCode !== 0) {
    fwrite(STDERR, "Không thể liệt kê file git: " . implode("\n", $fileLines) . "\n");
    exit(1);
}

foreach ($fileLines as $rawFile) {
    $relFile = trim($rawFile);
    if ($relFile === '' || $relFile === 'README.md' || str_ends_with($relFile, '.gitkeep')) {
        continue;
    }
    $lang = detectLanguage($relFile);
    $blameLines = [];
    $blameCode = 0;
    exec('git -C ' . escapeshellarg($rootDir) . ' blame --line-porcelain -w ' . escapeshellarg($relFile) . ' 2>&1', $blameLines, $blameCode);
    if ($blameCode !== 0) {
        continue;
    }

    $authorName = '';
    $authorEmail = '';
    foreach ($blameLines as $bl) {
        if (str_starts_with($bl, 'author ')) {
            $authorName = substr($bl, 7);
        } elseif (str_starts_with($bl, 'author-mail ')) {
            $authorEmail = trim(substr($bl, 12), " <>\r\n");
            if (str_contains(strtolower($authorName), 'github-actions') || str_contains(strtolower($authorEmail), 'github-actions')) {
                continue;
            }
            $idx = matchRosterIndex($authorName, $authorEmail, $roster);
            if ($idx !== null) {
                $stats[$idx]['surviving']++;
                $stats[$idx]['langs'][$lang] = ($stats[$idx]['langs'][$lang] ?? 0) + 1;
            }
        }
    }
}

// Sắp xếp theo tỷ lệ đóng góp thực giảm dần, sau đó theo số commit giảm dần
usort($stats, static function (array $a, array $b): int {
    return ($b['surviving'] <=> $a['surviving']) ?: ($b['commits'] <=> $a['commits']);
});

$totalCommits = array_sum(array_column($stats, 'commits'));
$totalSurviving = array_sum(array_column($stats, 'surviving'));

$rows = [];
$chartLabels = [];
$chartPct = [];
$chartCommits = [];

foreach ($stats as $s) {
    $sharePct = $totalSurviving > 0 ? ($s['surviving'] / $totalSurviving * 100.0) : 0.0;
    $commitPct = $totalCommits > 0 ? ($s['commits'] / $totalCommits * 100.0) : 0.0;

    arsort($s['langs']);
    $langParts = [];
    foreach (array_slice($s['langs'], 0, 4, true) as $langName => $langLines) {
        if ($langLines > 0) {
            $langParts[] = $langName;
        }
    }
    $langStr = !empty($langParts) ? implode(', ', $langParts) : '—';
    $ghCell = $s['github'] !== '—' ? '`@' . $s['github'] . '`' : '—';
    $bar = progressBar($sharePct);

    $rows[] = sprintf(
        '| %s | %s | %d (%.1f%%) | `%.1f%%` `%s` | %s |',
        $s['name'],
        $ghCell,
        $s['commits'],
        $commitPct,
        $sharePct,
        $bar,
        $langStr
    );

    $chartLabels[] = '"' . $s['name'] . '"';
    $chartPct[] = round($sharePct, 1);
    $chartCommits[] = $s['commits'];
}

$maxCommits = max(2, ...$chartCommits);
$updatedAt = gmdate('Y-m-d H:i', time() + 7 * 3600) . ' (UTC+7)';

$block = "<!-- CONTRIBUTORS:START -->\n"
    . "### Bảng & biểu đồ đóng góp thực trong project (tự động cập nhật từ lịch sử Git)\n"
    . "*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **{$updatedAt}** · Tổng: **{$totalCommits} commit** (non-merge) · Tỷ lệ đóng góp thực được tính theo mã nguồn hiện còn trong `HEAD` (`git blame -w`, không tính `README.md`) · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*\n\n"
    . "| Thành viên | GitHub | Commit | Đóng góp thực | Ngôn ngữ phụ trách |\n"
    . "| :--- | :--- | :---: | :--- | :--- |\n"
    . implode("\n", $rows) . "\n\n"
    . "```mermaid\n"
    . "xychart-beta\n"
    . "    title \"Tỷ lệ đóng góp thực (%) trong project hiện tại\"\n"
    . "    x-axis [" . implode(', ', $chartLabels) . "]\n"
    . "    y-axis \"Phần trăm (%)\" 0 --> 100\n"
    . "    bar [" . implode(', ', $chartPct) . "]\n"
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
