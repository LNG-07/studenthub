<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\ReportModel;

final class ReportController extends BaseController
{
    public function index(): void
    {
        Auth::requireLogin();

        $today = date('Y-m-d');
        [$from, $to, $rangeError] = self::resolveRange(
            Helpers::inputStr($_GET, 'from'),
            Helpers::inputStr($_GET, 'to'),
            $today
        );

        $model = new ReportModel($this->pdo);
        $this->render('reports/index', [
            'activeRoute' => 'reports',
            'report' => $model->build($from, $to, $today),
            'from' => $from,
            'to' => $to,
            'today' => $today,
            'rangeError' => $rangeError,
        ], 'Báo cáo thống kê — Thư viện mini');
    }

    /**
     * Khoảng ngày báo cáo. Mặc định: 12 tháng gần nhất (từ đầu tháng của 11 tháng trước đến hôm nay).
     *
     * @return array{0: string, 1: string, 2: ?string}
     */
    public static function resolveRange(string $fromRaw, string $toRaw, string $today): array
    {
        $defaultFrom = (new \DateTimeImmutable($today))->modify('first day of this month')->modify('-11 months')->format('Y-m-d');
        $error = null;

        $from = $fromRaw === '' ? $defaultFrom : $fromRaw;
        $to = $toRaw === '' ? $today : $toRaw;

        if (LibraryRules::parseIsoDate($from) === null || LibraryRules::parseIsoDate($to) === null) {
            return [$defaultFrom, $today, 'Ngày không hợp lệ, đang hiển thị 12 tháng gần nhất.'];
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
            $error = 'Ngày bắt đầu sau ngày kết thúc nên đã được hoán đổi.';
        }
        return [$from, $to, $error];
    }
}
