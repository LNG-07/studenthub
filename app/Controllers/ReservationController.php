<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\MemberModel;
use App\Models\ReservationModel;
use RuntimeException;

final class ReservationController extends BaseController
{
    public function index(): void
    {
        Auth::requireLogin();
        $model = new ReservationModel($this->pdo);
        $memberModel = new MemberModel($this->pdo);

        $filter = Helpers::inputStr($_GET, 'filter', 'all');
        $allowedFilters = ['all', 'active', 'pending', 'ready', 'fulfilled', 'cancelled', 'expired'];
        if (!in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }
        $keyword = Helpers::inputStr($_GET, 'q');
        $today = date('Y-m-d');

        $this->render('reservations/index', [
            'activeRoute' => 'reservations',
            'reservations' => $model->listReservations($filter, $keyword, $today),
            'counts' => $model->countByStatus(),
            'overdueHoldCount' => $model->countOverdueHolds($today),
            'outOfStockBooks' => $model->outOfStockBooks(),
            'members' => $memberModel->activeMembers(),
            'filter' => $filter,
            'keyword' => $keyword,
            'today' => $today,
            'preselectBookId' => Helpers::inputInt($_GET, 'book_id'),
        ], 'Đặt trước & Giữ chỗ sách — Thư viện mini');
    }

    public function store(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyReservationCsrf($returnRoute, $bookId);

        $memberId = Helpers::inputInt($_POST, 'member_id');
        $note = Helpers::inputStr($_POST, 'note');
        $model = new ReservationModel($this->pdo);

        try {
            $model->create($bookId, $memberId, date('Y-m-d'), $note);
            Helpers::setFlash('success', 'Đã tạo phiếu đặt trước / giữ chỗ thành công. Hệ thống sẽ tự động giữ sách khi có bản trả về.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        $this->redirectBack($returnRoute, $bookId);
    }

    public function cancel(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyReservationCsrf($returnRoute, $bookId);

        $id = Helpers::inputInt($_POST, 'id');
        $model = new ReservationModel($this->pdo);

        try {
            $result = $model->cancel($id, date('Y-m-d'));
            if ($result['promoted'] !== null) {
                $next = $result['promoted'];
                Helpers::setFlash(
                    'info',
                    'Đã hủy giữ chỗ và tự động chuyển lượt giữ sách cho độc giả '
                    . $next['member_name'] . ' (' . $next['member_code'] . ') đến '
                    . Helpers::formatDate((string) $next['expires_at']) . '.'
                );
            } else {
                Helpers::setFlash('success', 'Đã hủy phiếu đặt trước.');
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        $this->redirectBack($returnRoute, $bookId);
    }

    public function fulfill(): void
    {
        Auth::requireLogin();
        $returnRoute = $this->resolveReturnRoute();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $this->verifyReservationCsrf($returnRoute, $bookId);

        $id = Helpers::inputInt($_POST, 'id');
        $today = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+' . LibraryRules::DEFAULT_LOAN_DAYS . ' days'));
        $model = new ReservationModel($this->pdo);

        try {
            $model->fulfill($id, $today, $dueDate);
            Helpers::setFlash('success', 'Đã chuyển phiếu đặt trước thành phiếu mượn (hạn trả ' . Helpers::formatDate($dueDate) . ') và trừ tồn kho.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        $this->redirectBack($returnRoute, $bookId);
    }

    public function expire(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('reservations');

        $model = new ReservationModel($this->pdo);
        try {
            $result = $model->expireOverdue(date('Y-m-d'));
            if ($result['expired_count'] === 0) {
                Helpers::setFlash('info', 'Hiện không có phiếu giữ chỗ nào quá hạn cần cập nhật.');
            } else {
                $msg = 'Đã đánh dấu hết hạn ' . $result['expired_count'] . ' phiếu giữ chỗ quá hạn.';
                if ($result['promoted_count'] > 0) {
                    $msg .= ' Đã chuyển lượt cho ' . $result['promoted_count'] . ' độc giả kế tiếp trong hàng đợi.';
                }
                Helpers::setFlash('success', $msg);
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('reservations'));
    }

    private function resolveReturnRoute(): string
    {
        $route = Helpers::inputStr($_POST, 'return_route', 'reservations');
        return in_array($route, ['reservations', 'book-detail'], true) ? $route : 'reservations';
    }

    private function verifyReservationCsrf(string $returnRoute, int $bookId): void
    {
        if ($returnRoute === 'book-detail') {
            $this->verifyPostCsrfOrRedirect($bookId > 0 ? 'book-detail' : 'books', $bookId > 0 ? ['id' => $bookId] : []);
            return;
        }
        $this->verifyPostCsrfOrRedirect($returnRoute);
    }

    private function redirectBack(string $returnRoute, int $bookId): never
    {
        if ($returnRoute === 'book-detail' && $bookId > 0) {
            Helpers::redirect(Helpers::url('book-detail', ['id' => $bookId]) . '#book-reservations');
        }
        Helpers::redirect(Helpers::url('reservations'));
    }
}
