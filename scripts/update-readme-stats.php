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
        'files' => [],
        'modules' => [],
        'langs' => [],
    ];
}

function normalizeGitPath(string $filePath): string
{
    if (str_contains($filePath, ' => ')) {
        $filePath = trim(substr($filePath, (int) strrpos($filePath, ' => ') + 4), " }\t\r\n");
    }
    return str_replace('\\', '/', trim($filePath));
}

function isSourceCodeFile(string $filePath): bool
{
    $path = normalizeGitPath($filePath);
    if ($path === '' || $path === 'README.md' || $path === 'Commit' || $path === 'Commit.txt') {
        return false;
    }
    if (str_starts_with($path, 'scripts/update-readme-stats.php')
        || str_starts_with($path, '.github/workflows/update-contributors.yml')) {
        return false;
    }
    $base = strtolower(basename($path));
    if ($base === '.htaccess' || $base === '.gitkeep') {
        return $base === '.htaccess';
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['php', 'css', 'js', 'sql', 'yml', 'yaml', 'html', 'htm'], true);
}

function detectModule(string $filePath): string
{
    $path = normalizeGitPath($filePath);
    return match (true) {
        str_starts_with($path, 'app/Core/') => 'Core',
        str_starts_with($path, 'app/Controllers/') => 'Controllers',
        str_starts_with($path, 'app/Models/') => 'Models',
        str_starts_with($path, 'app/Views/') => 'Views',
        str_starts_with($path, 'public/assets/') => 'UI/Assets',
        str_starts_with($path, 'public/') => 'Public',
        str_starts_with($path, 'database/') => 'Database',
        str_starts_with($path, 'tests/') => 'Tests',
        str_starts_with($path, '.github/') => 'CI/CD',
        default => 'Config',
    };
}

// Thu thập số commit, danh sách file mã nguồn (loại bỏ commit chỉ sửa docs/chore/script thống kê)
$cmd = 'git -C ' . escapeshellarg($rootDir) . ' log --no-merges --format="COMMIT:%aN|%aE|%s" --name-only HEAD 2>&1';
$logLines = [];
$exitCode = 0;
exec($cmd, $logLines, $exitCode);
if ($exitCode !== 0) {
    fwrite(STDERR, "Không thể đọc git log: " . implode("\n", $logLines) . "\n");
    exit(1);
}

$currentIdx = null;
$ignoreCurrent = false;
$commitCodeFiles = [];
$flushCommit = static function (?int $idx, array $codeFiles) use (&$stats): void {
    if ($idx === null || empty($codeFiles)) {
        return;
    }
    $stats[$idx]['commits']++;
    foreach ($codeFiles as $file) {
        $stats[$idx]['files'][$file] = true;
        $lang = detectLanguage($file);
        $stats[$idx]['langs'][$lang] = ($stats[$idx]['langs'][$lang] ?? 0) + 1;
    }
};

foreach ($logLines as $rawLine) {
    $line = trim($rawLine);
    if ($line === '') {
        continue;
    }
    if (str_starts_with($line, 'COMMIT:')) {
        if (!$ignoreCurrent) {
            $flushCommit($currentIdx, $commitCodeFiles);
        }
        $commitCodeFiles = [];

        $parts = explode('|', substr($line, 7), 3);
        $aName = $parts[0] ?? '';
        $aEmail = $parts[1] ?? '';
        $subject = $parts[2] ?? '';

        if (str_contains(strtolower($aName), 'github-actions')
            || preg_match('/^(docs|chore)\b/i', $subject) === 1) {
            $ignoreCurrent = true;
            $currentIdx = null;
            continue;
        }

        $ignoreCurrent = false;
        $currentIdx = matchRosterIndex($aName, $aEmail, $roster);
        continue;
    }

    if ($ignoreCurrent || $currentIdx === null) {
        continue;
    }

    if (isSourceCodeFile($line)) {
        $commitCodeFiles[] = normalizeGitPath($line);
    }
}
if (!$ignoreCurrent) {
    $flushCommit($currentIdx, $commitCodeFiles);
}

// Lọc module đóng góp hợp lệ: chỉ tính module nếu phần mã hiện còn của thành viên >= 10% module đó
const MODULE_MIN_OWNERSHIP = 0.10;
$moduleTotals = [];
$moduleByMember = [];

$trackedFiles = [];
$lsCode = 0;
exec('git -C ' . escapeshellarg($rootDir) . ' ls-files 2>&1', $trackedFiles, $lsCode);
if ($lsCode !== 0) {
    fwrite(STDERR, "Không thể liệt kê file git: " . implode("\n", $trackedFiles) . "\n");
    exit(1);
}

foreach ($trackedFiles as $rawFile) {
    $relFile = trim($rawFile);
    if (!isSourceCodeFile($relFile)) {
        continue;
    }
    $mod = detectModule($relFile);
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
                $moduleTotals[$mod] = ($moduleTotals[$mod] ?? 0) + 1;
                $moduleByMember[$mod][$idx] = ($moduleByMember[$mod][$idx] ?? 0) + 1;
            }
        }
    }
}

foreach ($moduleTotals as $mod => $modTotal) {
    if ($modTotal <= 0) {
        continue;
    }
    foreach ($moduleByMember[$mod] ?? [] as $idx => $owned) {
        if (($owned / $modTotal) >= MODULE_MIN_OWNERSHIP) {
            $stats[$idx]['modules'][$mod] = true;
        }
    }
}

$totalCommits = array_sum(array_column($stats, 'commits'));
$totalFileTouches = 0;
$totalModuleTouches = 0;
foreach ($stats as $s) {
    $totalFileTouches += count($s['files']);
    $totalModuleTouches += count($s['modules']);
}

foreach ($stats as &$s) {
    $commitShare = $totalCommits > 0 ? ($s['commits'] / $totalCommits) : 0.0;
    $fileShare = $totalFileTouches > 0 ? (count($s['files']) / $totalFileTouches) : 0.0;
    $moduleShare = $totalModuleTouches > 0 ? (count($s['modules']) / $totalModuleTouches) : 0.0;
    // Tỷ lệ đóng góp thực KHÔNG dựa vào số dòng: 40% commit + 35% số file + 25% độ phủ module
    $s['score_pct'] = ($commitShare * 0.40 + $fileShare * 0.35 + $moduleShare * 0.25) * 100.0;
}
unset($s);

// Sắp xếp theo tỷ lệ đóng góp thực giảm dần, sau đó theo số commit giảm dần
usort($stats, static function (array $a, array $b): int {
    return ($b['score_pct'] <=> $a['score_pct']) ?: ($b['commits'] <=> $a['commits']);
});

$rows = [];
$chartLabels = [];
$chartPct = [];
$chartCommits = [];

foreach ($stats as $s) {
    $fileCount = count($s['files']);
    $modCount = count($s['modules']);
    $sharePct = $s['score_pct'];

    arsort($s['langs']);
    $langParts = array_slice(array_keys($s['langs']), 0, 4);
    $langStr = !empty($langParts) ? implode(', ', $langParts) : '—';
    $ghCell = $s['github'] !== '—' ? '`@' . $s['github'] . '`' : '—';
    $bar = progressBar($sharePct);

    $rows[] = sprintf(
        '| %s | %s | %d | %d | %d | `%.1f%%` `%s` | %s |',
        $s['name'],
        $ghCell,
        $s['commits'],
        $fileCount,
        $modCount,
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
    . "### Bảng & biểu đồ đóng góp thực trong project (không tính theo số dòng)\n"
    . "*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **{$updatedAt}** · Tổng: **{$totalCommits} commit mã nguồn** (non-merge, bỏ qua commit chỉ sửa `docs:`/`chore:`/`README.md`/script thống kê) · Tỷ lệ đóng góp = **40% commit + 35% số file + 25% độ phủ module** (module chỉ tính khi còn giữ ≥10% mã nguồn hiện tại trong module đó) · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*\n\n"
    . "| Thành viên | GitHub | Commit | File | Module | Đóng góp thực | Ngôn ngữ phụ trách |\n"
    . "| :--- | :--- | :---: | :---: | :---: | :--- | :--- |\n"
    . implode("\n", $rows) . "\n\n"
    . "```mermaid\n"
    . "xychart-beta\n"
    . "    title \"Tỷ lệ đóng góp thực (%) theo commit, file và module\"\n"
    . "    x-axis [" . implode(', ', $chartLabels) . "]\n"
    . "    y-axis \"Phần trăm (%)\" 0 --> 50\n"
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
