<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\LibraryRules;
use App\Models\LoanModel;
use App\Models\MemberModel;
use RuntimeException;

final class MemberController extends BaseController
{
    public function index(): void
    {
        Auth::requireLogin();
        $model = new MemberModel($this->pdo);
        $keyword = Helpers::inputStr($_GET, 'q');
        if (str_contains($keyword, ' ')) {
            $keyword = trim(explode(' ', $keyword)[0]);
        }

        $this->render('members/index', [
            'activeRoute' => 'members',
            'members' => $model->all($keyword),
            'keyword' => $keyword,
        ], 'Quản lý độc giả — Thư viện mini');
    }

    public function form(): void
    {
        Auth::requireLogin();
        $memberModel = new MemberModel($this->pdo);
        $loanModel = new LoanModel($this->pdo);

        $id = Helpers::inputInt($_GET, 'id');
        $member = null;
        $history = [];
        if ($id > 0) {
            $member = $memberModel->find($id);
            if ($member === null) {
                Helpers::setFlash('error', 'Không tìm thấy độc giả.');
                Helpers::redirect(Helpers::url('members'));
            }
            $history = $loanModel->listByMember($id);
        }

        $this->render('members/form', [
            'activeRoute' => 'members',
            'member' => $member,
            'history' => $history,
            'errors' => [],
        ], ($member !== null ? 'Hồ sơ độc giả' : 'Thêm độc giả') . ' — Thư viện mini');
    }

    public function save(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('members');

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã độc giả không hợp lệ.');
            Helpers::redirect(Helpers::url('members'));
        }
        $memberModel = new MemberModel($this->pdo);
        if ($id > 0 && $memberModel->find($id) === null) {
            Helpers::setFlash('error', 'Độc giả không tồn tại.');
            Helpers::redirect(Helpers::url('members'));
        }
        $validated = LibraryRules::validateMember($_POST);

        if (!empty($validated['errors'])) {
            $loanModel = new LoanModel($this->pdo);
            $this->render('members/form', [
                'activeRoute' => 'members',
                'member' => array_merge($_POST, ['id' => $id]),
                'history' => $id > 0 ? $loanModel->listByMember($id) : [],
                'errors' => $validated['errors'],
            ], ($id > 0 ? 'Hồ sơ độc giả' : 'Thêm độc giả') . ' — Thư viện mini');
            return;
        }

        try {
            if ($id > 0) {
                $memberModel->update($id, $validated['data']);
                Helpers::setFlash('success', 'Đã cập nhật thông tin độc giả.');
            } else {
                $memberModel->create($validated['data']);
                Helpers::setFlash('success', 'Đã đăng ký thẻ độc giả mới.');
            }
            Helpers::redirect(Helpers::url('members'));
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
            Helpers::redirect(Helpers::url('member-form', $id > 0 ? ['id' => $id] : []));
        }
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('members');

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã độc giả không hợp lệ.');
            Helpers::redirect(Helpers::url('members'));
        }
        $memberModel = new MemberModel($this->pdo);
        try {
            $memberModel->delete($id);
            Helpers::setFlash('success', 'Đã xóa hồ sơ độc giả.');
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('members'));
    }

    public function toggleStatus(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('members');

        $id = Helpers::inputInt($_POST, 'id');
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã độc giả không hợp lệ.');
            Helpers::redirect(Helpers::url('members'));
        }
        $memberModel = new MemberModel($this->pdo);
        try {
            $next = $memberModel->toggleStatus($id);
            $msg = $next === 'locked' ? 'Đã khóa thẻ độc giả.' : 'Đã mở khóa thẻ độc giả.';
            Helpers::setFlash('success', $msg);
        } catch (RuntimeException $e) {
            Helpers::setFlash('error', $e->getMessage());
        }

        Helpers::redirect(Helpers::url('members'));
    }
}
