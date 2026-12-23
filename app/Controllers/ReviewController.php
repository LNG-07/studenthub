<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Models\BookReviewModel;

final class ReviewController extends BaseController
{
    public function index(): void
    {
        Auth::requireLogin();
        $model = new BookReviewModel($this->pdo);

        $rating = Helpers::inputInt($_GET, 'rating', 0);
        if ($rating < 1 || $rating > 5) {
            $rating = 0;
        }
        $keyword = trim(Helpers::inputStr($_GET, 'q'));

        $this->render('reviews/index', [
            'activeRoute' => 'reviews',
            'reviews' => $model->listAll($rating, $keyword),
            'counts' => $model->countByRating(),
            'filterRating' => $rating,
            'filterKeyword' => $keyword,
        ], 'Quản lý đánh giá sách — Thư viện mini');
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('reviews');

        $reviewId = Helpers::inputInt($_POST, 'id');
        if ($reviewId > 0 && (new BookReviewModel($this->pdo))->deleteById($reviewId)) {
            Helpers::setFlash('success', 'Đã xóa đánh giá.');
        } else {
            Helpers::setFlash('error', 'Không tìm thấy đánh giá cần xóa.');
        }

        Helpers::redirect(Helpers::url('reviews'));
    }
}
