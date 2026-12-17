<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\CategoryModel;
use RuntimeException;

final class CategoryController extends BaseController
{
    public function index(): void
    {
        $model = new CategoryModel($this->pdo);
        $editId = Helpers::inputInt($_GET, 'edit');
        $editing = $editId > 0 ? $model->find($editId) : null;

        $this->render('categories/index', [
            'activeRoute' => 'categories',
            'categories' => $model->allWithBookCount(),
            'editing' => $editing,
            'errors' => [],
        ], 'Thể loại sách — Thư viện mini');
    }

    public function save(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('categories');

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã thể loại không hợp lệ.');
            Helpers::redirect(Helpers::url('categories'));
        }
        $model = new CategoryModel($this->pdo);
        if ($id > 0 && $model->find($id) === null) {
            Helpers::setFlash('error', 'Thể loại không tồn tại.');
            Helpers::redirect(Helpers::url('categories'));
        }
        $validated = LibraryRules::validateCategory($_POST);

        if (!empty($validated['errors'])) {
            $this->render('categories/index', [
                'activeRoute' => 'categories',
                'categories' => $model->allWithBookCount(),
                'editing' => array_merge(['id' => $id], $_POST),
                'errors' => $validated['errors'],
            ], 'Thể loại sách — Thư viện mini');
            return;
        }

        try {
            if ($id > 0) {
                $model->update($id, $validated['data']);
                Helpers::setFlash('success', 'Đã cập nhật thể loại sách.');
            } else {
                $model->create($validated['data']);
                Helpers::setFlash('success', 'Đã thêm thể loại sách mới.');
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('categories'));
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('categories');

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã thể loại không hợp lệ.');
            Helpers::redirect(Helpers::url('categories'));
        }
        $model = new CategoryModel($this->pdo);
        try {
            $model->delete($id);
            Helpers::setFlash('success', 'Đã xóa thể loại sách.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('categories'));
    }
}
