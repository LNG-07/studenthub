<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\MemberCsvImport;
use App\Models\MemberImportModel;
use App\Models\MemberModel;
use RuntimeException;

/**
 * Tiện ích cho độc giả: in thẻ thư viện & nhập độc giả hàng loạt từ CSV.
 */
final class MemberToolsController extends BaseController
{
    /** In thẻ: ?id=… cho một độc giả, không có id → tất cả thẻ đang hoạt động (lọc theo q). */
    public function card(): void
    {
        Auth::requireLogin();
        $model = new MemberModel($this->pdo);
        $id = Helpers::inputInt($_GET, 'id');
        $keyword = Helpers::inputStr($_GET, 'q');

        if ($id > 0) {
            $member = $model->find($id);
            if ($member === null) {
                Helpers::setFlash('error', 'Không tìm thấy độc giả.');
                Helpers::redirect(Helpers::url('members'));
            }
            $members = [$member];
        } else {
            $members = array_values(array_filter(
                $model->all($keyword),
                static fn (array $m): bool => $m['status'] === 'active'
            ));
        }

        $this->render('members/card', [
            'activeRoute' => 'members',
            'members' => $members,
            'single' => $id > 0,
            'keyword' => $keyword,
            'withBack' => Helpers::inputStr($_GET, 'back', '1') !== '0',
            'memberId' => $id,
        ], 'In thẻ thư viện — Thư viện mini');
    }

    public function importForm(): void
    {
        Auth::requireLogin();
        $this->render('members/import', [
            'activeRoute' => 'members',
            'result' => null,
        ], 'Nhập độc giả từ CSV — Thư viện mini');
    }

    public function importStore(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('member-import');

        $file = $_FILES['csv_file'] ?? null;
        $uploadError = self::checkUpload(is_array($file) ? $file : null);
        if ($uploadError !== null) {
            Helpers::setFlash('error', $uploadError);
            Helpers::redirect(Helpers::url('member-import'));
        }

        $content = (string) file_get_contents((string) $file['tmp_name']);
        $parsed = MemberCsvImport::parse($content);
        if ($parsed['fatal'] !== null) {
            Helpers::setFlash('error', $parsed['fatal']);
            Helpers::redirect(Helpers::url('member-import'));
        }

        $importModel = new MemberImportModel($this->pdo);
        $rows = $importModel->markExisting($parsed['rows']);
        $dryRun = Helpers::inputStr($_POST, 'dry_run') === '1';
        $validCount = count(array_filter($rows, static fn (array $r): bool => empty($r['errors'])));

        $inserted = 0;
        $fatal = null;
        if (!$dryRun && $validCount > 0) {
            try {
                $inserted = $importModel->importValid($rows);
            } catch (RuntimeException $e) {
                $fatal = $e->getMessage();
            }
        }

        $this->render('members/import', [
            'activeRoute' => 'members',
            'result' => [
                'file_name' => (string) ($file['name'] ?? ''),
                'rows' => $rows,
                'total' => count($rows),
                'valid' => $validCount,
                'invalid' => count($rows) - $validCount,
                'inserted' => $inserted,
                'dry_run' => $dryRun,
                'fatal' => $fatal,
            ],
        ], 'Nhập độc giả từ CSV — Thư viện mini');
    }

    public function importTemplate(): void
    {
        Auth::requireLogin();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mau-nhap-doc-gia.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo MemberCsvImport::templateCsv();
        exit;
    }

    /**
     * @param array<string, mixed>|null $file
     */
    public static function checkUpload(?array $file): ?string
    {
        if ($file === null || !isset($file['error']) || is_array($file['error'])) {
            return 'Vui lòng chọn file CSV cần nhập.';
        }
        $error = (int) $file['error'];
        if ($error === UPLOAD_ERR_NO_FILE) {
            return 'Vui lòng chọn file CSV cần nhập.';
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'File quá lớn (tối đa 1 MB).';
        }
        if ($error !== UPLOAD_ERR_OK) {
            return 'Tải file lên thất bại, vui lòng thử lại.';
        }
        if ((int) ($file['size'] ?? 0) > MemberCsvImport::MAX_BYTES) {
            return 'File quá lớn (tối đa 1 MB).';
        }
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            return 'Chỉ chấp nhận file có đuôi .csv.';
        }
        if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return 'File tải lên không hợp lệ.';
        }
        return null;
    }
}
