<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\DashboardModel;

final class DashboardController extends BaseController
{
    public function index(): void
    {
        $model = new DashboardModel($this->pdo);
        $today = date('Y-m-d');

        $this->render('dashboard/index', [
            'activeRoute' => 'dashboard',
            'stats' => $model->getOverviewStats($today),
            'overdueLoans' => Auth::check() ? $model->getOverdueLoans($today, 6) : [],
            'recentBooks' => $model->getRecentBooks(6),
            'today' => $today,
        ], 'Tổng quan — Hệ thống quản lý thư viện mini');
    }
}
