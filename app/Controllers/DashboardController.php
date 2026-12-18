<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\BookModel;
use App\Models\CategoryModel;
use App\Models\DashboardModel;
use App\Models\SearchHistoryModel;

final class DashboardController extends BaseController
{
    public function index(): void
    {
        $model = new DashboardModel($this->pdo);
        $bookModel = new BookModel($this->pdo);
        $catModel = new CategoryModel($this->pdo);
        $historyModel = new SearchHistoryModel($this->pdo);
        $today = date('Y-m-d');
        $currentUser = Auth::user();

        $this->render('dashboard/index', [
            'activeRoute' => 'dashboard',
            'stats' => $model->getOverviewStats($today),
            'overdueLoans' => $currentUser !== null ? $model->getOverdueLoans($today, 6) : [],
            'recentBooks' => $model->getRecentBooks(6),
            'categories' => $catModel->all(),
            'publishYears' => $bookModel->distinctPublishYears(),
            'savedFilters' => $currentUser !== null ? $historyModel->topForUser((int) $currentUser['id'], 6) : [],
            'frequentKeywords' => $currentUser !== null ? $historyModel->topKeywordsForUser((int) $currentUser['id'], 8) : [],
            'today' => $today,
        ], 'Tổng quan — Hệ thống quản lý thư viện mini');
    }
}
