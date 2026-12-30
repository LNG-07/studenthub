<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BorrowBasket;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\BookModel;
use App\Models\BookReviewModel;
use App\Models\CategoryModel;
use App\Models\LoanModel;
use App\Models\MemberModel;
use App\Models\ReservationModel;
use App\Models\SearchHistoryModel;
use RuntimeException;
use Throwable;

final class BookController extends BaseController
{
    public function index(): void
    {
        $bookModel = new BookModel($this->pdo);
        $catModel = new CategoryModel($this->pdo);
        $historyModel = new SearchHistoryModel($this->pdo);

        $keyword = Helpers::inputStr($_GET, 'q');
        $categoryId = max(0, Helpers::inputInt($_GET, 'category_id'));
        $availability = Helpers::inputStr($_GET, 'availability');
        $publishYear = max(0, Helpers::inputInt($_GET, 'publish_year'));
        $sort = Helpers::inputStr($_GET, 'sort');
        $page = Helpers::inputInt($_GET, 'page', 1);
        $allowedPerPage = [5, 8, 10, 20];
        $perPage = Helpers::inputInt($_GET, 'per_page', 8);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 8;
        }
        $shouldTrack = Helpers::inputStr($_GET, 'track') === '1' && Helpers::inputStr($_GET, 'paged') !== '1';

        $norm = SearchHistoryModel::normalize($keyword, $categoryId, $availability, $publishYear, $sort);
        $currentUser = Auth::user();
        if ($currentUser !== null && $shouldTrack && !SearchHistoryModel::isEmptyFilter($norm)) {
            $historyModel->record(
                (int) $currentUser['id'],
                $norm['keyword'],
                $norm['category_id'],
                $norm['availability'],
                $norm['publish_year'],
                $norm['sort_by']
            );
        }

        $result = $bookModel->paginate(
            $norm['keyword'],
            $norm['category_id'],
            $norm['availability'],
            $page,
            $perPage,
            $norm['publish_year'],
            $norm['sort_by']
        );

        $savedFilters = $currentUser !== null ? $historyModel->topForUser((int) $currentUser['id'], 6) : [];
        $frequentKeywords = $currentUser !== null ? $historyModel->topKeywordsForUser((int) $currentUser['id'], 8) : [];
        $basketIds = $currentUser !== null ? BorrowBasket::all() : [];
        $basketBooks = !empty($basketIds) ? $bookModel->findMany($basketIds) : [];
        $reviewSummaries = (new BookReviewModel($this->pdo))->getSummariesByBookIds(array_column($result['items'], 'id'));

        $this->render('books/index', [
            'activeRoute' => 'books',
            'result' => $result,
            'categories' => $catModel->all(),
            'publishYears' => $bookModel->distinctPublishYears(),
            'savedFilters' => $savedFilters,
            'frequentKeywords' => $frequentKeywords,
            'basketIds' => $basketIds,
            'basketBooks' => $basketBooks,
            'reviewSummaries' => $reviewSummaries,
            'perPage' => $perPage,
            'filters' => [
                'q' => $norm['keyword'],
                'category_id' => $norm['category_id'],
                'availability' => $norm['availability'],
                'publish_year' => $norm['publish_year'],
                'sort' => $norm['sort_by'],
            ],
        ], 'Danh mục sách — Thư viện mini');
    }

    public function deleteSearchHistory(): void
    {
        Auth::requireLogin();
        $returnRoute = Helpers::inputStr($_POST, 'return_route', 'books') === 'dashboard' ? 'dashboard' : 'books';
        $this->verifyPostCsrfOrRedirect($returnRoute);

        $historyId = Helpers::inputInt($_POST, 'id');
        (new SearchHistoryModel($this->pdo))->deleteOne((int) Auth::user()['id'], $historyId);
        Helpers::setFlash('info', 'Đã xóa mục bộ lọc đã nhớ.');
        Helpers::redirect(Helpers::url($returnRoute));
    }

    public function clearSearchHistory(): void
    {
        Auth::requireLogin();
        $returnRoute = Helpers::inputStr($_POST, 'return_route', 'books') === 'dashboard' ? 'dashboard' : 'books';
        $this->verifyPostCsrfOrRedirect($returnRoute);

        (new SearchHistoryModel($this->pdo))->clearForUser((int) Auth::user()['id']);
        Helpers::setFlash('info', 'Đã xóa toàn bộ lịch sử bộ lọc đã nhớ của tài khoản.');
        Helpers::redirect(Helpers::url($returnRoute));
    }

    public function detail(): void
    {
        $bookModel = new BookModel($this->pdo);
        $id = Helpers::inputInt($_GET, 'id');
        $book = $id > 0 ? $bookModel->find($id) : null;
        if ($book === null) {
            Helpers::setFlash('error', 'Không tìm thấy đầu sách yêu cầu.');
            Helpers::redirect(Helpers::url('books'));
        }

        $loans = Auth::check() ? (new LoanModel($this->pdo))->listByBook($id) : [];
        $reservations = Auth::check() ? (new ReservationModel($this->pdo))->listActiveByBook($id) : [];
        $activeMembers = Auth::check() ? (new MemberModel($this->pdo))->activeMembers() : [];
        $reviewModel = new BookReviewModel($this->pdo);
        $reviews = $reviewModel->getByBookId($id);
        $reviewSummary = $reviewModel->getSummaryByBookId($id);

        $this->render('books/detail', [
            'activeRoute' => 'books',
            'book' => $book,
            'loans' => $loans,
            'reservations' => $reservations,
            'activeMembers' => $activeMembers,
            'reviews' => $reviews,
            'reviewSummary' => $reviewSummary,
            'inBasket' => Auth::check() && BorrowBasket::contains($id),
            'today' => date('Y-m-d'),
        ], (string) $book['title'] . ' — Thư viện mini');
    }

    public function form(): void
    {
        Auth::requireLogin();
        $bookModel = new BookModel($this->pdo);
        $catModel = new CategoryModel($this->pdo);

        $id = Helpers::inputInt($_GET, 'id');
        $book = null;
        if ($id > 0) {
            $book = $bookModel->find($id);
            if ($book === null) {
                Helpers::setFlash('error', 'Không tìm thấy đầu sách cần chỉnh sửa.');
                Helpers::redirect(Helpers::url('books'));
            }
        }

        $this->render('books/form', [
            'activeRoute' => 'books',
            'book' => $book,
            'categories' => $catModel->all(),
            'errors' => [],
        ], ($book !== null ? 'Cập nhật sách' : 'Thêm sách mới') . ' — Thư viện mini');
    }

    public function save(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('books');

        $bookModel = new BookModel($this->pdo);
        $catModel = new CategoryModel($this->pdo);

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã đầu sách không hợp lệ.');
            Helpers::redirect(Helpers::url('books'));
        }
        $existing = $id > 0 ? $bookModel->find($id) : null;
        if ($id > 0 && $existing === null) {
            Helpers::setFlash('error', 'Đầu sách không tồn tại.');
            Helpers::redirect(Helpers::url('books'));
        }

        $currentlyBorrowed = $existing !== null
            ? max(0, (int) $existing['total_copies'] - (int) $existing['available_copies'])
            : 0;

        $validated = LibraryRules::validateBook($_POST, $currentlyBorrowed);
        $errors = $validated['errors'];
        $data = $validated['data'];

        // Xử lý ảnh bìa (tùy chọn)
        $coverFilename = $existing['cover_image'] ?? null;
        $uploadedTmpExt = null;
        $file = $_FILES['cover'] ?? null;
        if (is_array($file)) {
            $rawErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            $rawTmp = $file['tmp_name'] ?? '';
            if (!is_int($rawErr) || !is_string($rawTmp)) {
                $errors['cover'] = 'Dữ liệu ảnh bìa tải lên không hợp lệ.';
            } elseif ($rawErr !== UPLOAD_ERR_NO_FILE) {
                $mime = ($rawErr === UPLOAD_ERR_OK && !is_uploaded_file($rawTmp))
                    ? null
                    : $this->detectImageMime($rawTmp);
                $check = LibraryRules::validateCoverUpload($file, $mime);
                if ($check['error'] !== null) {
                    $errors['cover'] = $check['error'];
                } elseif ($rawErr === UPLOAD_ERR_OK && !is_uploaded_file($rawTmp)) {
                    $errors['cover'] = 'File ảnh bìa tải lên không hợp lệ.';
                } else {
                    $uploadedTmpExt = $check['ext'];
                }
            }
        }

        if (!empty($errors)) {
            $this->render('books/form', [
                'activeRoute' => 'books',
                'book' => array_merge($existing ?? [], $_POST, [
                    'id' => $id,
                    'cover_image' => $existing['cover_image'] ?? null,
                ]),
                'categories' => $catModel->all(),
                'errors' => $errors,
            ], ($id > 0 ? 'Cập nhật sách' : 'Thêm sách mới') . ' — Thư viện mini');
            return;
        }

        $oldCoverFilename = $existing['cover_image'] ?? null;
        $newCoverFilename = null;
        if ($uploadedTmpExt !== null && is_array($file)) {
            if (!is_dir(UPLOAD_PATH)) {
                mkdir(UPLOAD_PATH, 0755, true);
            }
            $newCoverFilename = bin2hex(random_bytes(16)) . '.' . $uploadedTmpExt;
            $dest = UPLOAD_PATH . '/' . $newCoverFilename;
            if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
                Helpers::setFlash('error', 'Không thể lưu file ảnh bìa lên máy chủ.');
                Helpers::redirect(Helpers::url('book-form', $id > 0 ? ['id' => $id] : []));
            }
            $coverFilename = $newCoverFilename;
        }

        $data['cover_image'] = $coverFilename;

        try {
            if ($id > 0) {
                $bookModel->update($id, $data);
                Helpers::setFlash('success', 'Đã cập nhật thông tin đầu sách.');
            } else {
                $bookModel->create($data);
                Helpers::setFlash('success', 'Đã thêm đầu sách mới vào thư viện.');
            }
            if ($newCoverFilename !== null && is_string($oldCoverFilename) && LibraryRules::isSafeUploadFilename($oldCoverFilename)) {
                @unlink(UPLOAD_PATH . '/' . $oldCoverFilename);
            }
            Helpers::redirect(Helpers::url('books'));
        } catch (Throwable $e) {
            if ($newCoverFilename !== null && LibraryRules::isSafeUploadFilename($newCoverFilename)) {
                @unlink(UPLOAD_PATH . '/' . $newCoverFilename);
            }
            if (!$e instanceof RuntimeException) {
                throw $e;
            }
            Helpers::setFlash('error', $e->getMessage());
            Helpers::redirect(Helpers::url('book-form', $id > 0 ? ['id' => $id] : []));
        }
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('books');

        $id = Helpers::inputInt($_POST, 'id');
        $bookModel = new BookModel($this->pdo);
        try {
            $oldCover = $bookModel->delete($id);
            BorrowBasket::remove($id);
            if (is_string($oldCover) && LibraryRules::isSafeUploadFilename($oldCover)) {
                @unlink(UPLOAD_PATH . '/' . $oldCover);
            }
            Helpers::setFlash('success', 'Đã bỏ đầu sách khỏi danh mục thư viện.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('books'));
    }

    public function serveCover(): void
    {
        $filename = Helpers::inputStr($_GET, 'file');
        if (!LibraryRules::isSafeUploadFilename($filename)) {
            http_response_code(404);
            exit('Not found');
        }

        $path = UPLOAD_PATH . '/' . $filename;
        if (!is_file($path)) {
            http_response_code(404);
            exit('Not found');
        }

        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $mime = match ($ext) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }

    private function detectImageMime(string $tmpPath): ?string
    {
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return null;
        }
        if (class_exists('finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath);
            if (is_string($mime)) {
                return $mime;
            }
        }
        $info = @getimagesize($tmpPath);
        return is_array($info) && isset($info['mime']) ? (string) $info['mime'] : null;
    }
    public function saveReview(): void
    {
        $bookId = Helpers::inputInt($_POST, 'book_id');
        if ($bookId > 0) {
            $this->verifyPostCsrfOrRedirect('book-detail', ['id' => $bookId]);
        } else {
            $this->verifyPostCsrfOrRedirect('books');
        }

        $bookModel = new BookModel($this->pdo);
        $book = $bookId > 0 ? $bookModel->find($bookId) : null;
        if ($book === null) {
            Helpers::setFlash('error', 'Không tìm thấy đầu sách để đánh giá.');
            Helpers::redirect(Helpers::url('books'));
        }

        $reviewerName = Helpers::inputStr($_POST, 'reviewer_name');
        $rating = Helpers::inputInt($_POST, 'rating', 0);
        $comment = Helpers::inputStr($_POST, 'comment');

        $errors = [];
        $nameLen = LibraryRules::strLenUtf8($reviewerName);
        if ($reviewerName === '') {
            $errors['reviewer_name'] = 'Vui lòng nhập tên độc giả.';
        } elseif ($nameLen > 120) {
            $errors['reviewer_name'] = 'Tên độc giả tối đa 120 ký tự.';
        }

        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Điểm đánh giá phải từ 1 đến 5 sao.';
        }

        $commentLen = LibraryRules::strLenUtf8($comment);
        if ($comment === '') {
            $errors['comment'] = 'Vui lòng nhập nhận xét.';
        } elseif ($commentLen < 5 || $commentLen > 1000) {
            $errors['comment'] = 'Nhận xét phải từ 5 đến 1000 ký tự.';
        }

        if (!empty($errors)) {
            $reviewModel = new BookReviewModel($this->pdo);
            $this->render('books/detail', [
                'activeRoute' => 'books',
                'book' => $book,
                'loans' => Auth::check() ? (new LoanModel($this->pdo))->listByBook($bookId) : [],
                'reservations' => Auth::check() ? (new ReservationModel($this->pdo))->listActiveByBook($bookId) : [],
                'activeMembers' => Auth::check() ? (new MemberModel($this->pdo))->activeMembers() : [],
                'reviews' => $reviewModel->getByBookId($bookId),
                'reviewSummary' => $reviewModel->getSummaryByBookId($bookId),
                'reviewErrors' => $errors,
                'reviewOld' => [
                    'reviewer_name' => $reviewerName,
                    'rating' => $rating >= 1 && $rating <= 5 ? $rating : 5,
                    'comment' => $comment,
                ],
                'inBasket' => Auth::check() && BorrowBasket::contains($bookId),
                'today' => date('Y-m-d'),
            ], (string) $book['title'] . ' — Thư viện mini');
            return;
        }

        (new BookReviewModel($this->pdo))->create($bookId, null, $reviewerName, $rating, $comment);
        Helpers::setFlash('success', 'Cảm ơn bạn đã gửi đánh giá cho cuốn sách!');
        Helpers::redirect(Helpers::url('book-detail', ['id' => $bookId]) . '#book-reviews');
    }

    public function deleteReview(): void
    {
        Auth::requireLogin();
        $bookId = Helpers::inputInt($_POST, 'book_id');
        $reviewId = Helpers::inputInt($_POST, 'review_id');
        if ($bookId > 0) {
            $this->verifyPostCsrfOrRedirect('book-detail', ['id' => $bookId]);
        } else {
            $this->verifyPostCsrfOrRedirect('books');
        }

        if ($bookId > 0 && $reviewId > 0) {
            if ((new BookReviewModel($this->pdo))->delete($reviewId, $bookId)) {
                Helpers::setFlash('success', 'Đã xóa đánh giá.');
            } else {
                Helpers::setFlash('error', 'Không tìm thấy đánh giá cần xóa.');
            }
            Helpers::redirect(Helpers::url('book-detail', ['id' => $bookId]) . '#book-reviews');
        }

        Helpers::redirect(Helpers::url('books'));
    }
}
