<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\MemberCsvImport;
use App\Core\MemberImportSession;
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
        if ($id < 0) {
            Helpers::setFlash('error', 'Mã độc giả không hợp lệ.');
            Helpers::redirect(Helpers::url('members'));
        }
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

        $content = file_get_contents((string) $file['tmp_name']);
        if ($content === false) {
            Helpers::setFlash('error', 'Không thể đọc nội dung file CSV tải lên.');
            Helpers::redirect(Helpers::url('member-import'));
        }
        $parsed = MemberCsvImport::parse($content);
        if ($parsed['fatal'] !== null) {
            Helpers::setFlash('error', $parsed['fatal']);
            Helpers::redirect(Helpers::url('member-import'));
        }

        $importModel = new MemberImportModel($this->pdo);
        $rows = $importModel->markExisting($parsed['rows']);
        $fileName = (string) ($file['name'] ?? '');
        // Mặc định: xem trước rồi xác nhận. "Nhập ngay" (mode=import) bỏ qua bước xem trước.
        $preview = Helpers::inputStr($_POST, 'mode', 'preview') !== 'import' || Helpers::inputStr($_POST, 'dry_run') === '1';

        if ($preview) {
            MemberImportSession::clear($_SESSION);
            $token = self::countValid($rows) > 0 ? MemberImportSession::save($_SESSION, $rows, $fileName, time()) : null;
            $this->renderResult($fileName, $rows, 0, true, null, $token);
            return;
        }

        $this->importAndRender($importModel, $fileName, $rows);
    }

    /** Bước 2: thủ thư bấm "Xác nhận nhập" sau khi xem trước. */
    public function importConfirm(): void
    {
        Auth::requireLogin();
        $this->verifyPostCsrfOrRedirect('member-import');

        $pending = MemberImportSession::take($_SESSION, Helpers::inputStr($_POST, 'import_token'), time());
        if ($pending === null) {
            Helpers::setFlash('error', 'Bản xem trước đã hết hạn hoặc đã được nhập. Vui lòng tải file lên lại.');
            Helpers::redirect(Helpers::url('member-import'));
        }

        $importModel = new MemberImportModel($this->pdo);
        // Kiểm tra trùng lại: trong lúc xem trước có thể đã có người thêm độc giả trùng mã / email.
        $rows = $importModel->markExisting($pending['rows']);
        $this->importAndRender($importModel, $pending['file_name'], $rows);
    }

    /**
     * @param array<int, array{line: int, data: array<string, string>, errors: array<string, string>}> $rows
     */
    private function importAndRender(MemberImportModel $importModel, string $fileName, array $rows): void
    {
        $inserted = 0;
        $fatal = null;
        if (self::countValid($rows) > 0) {
            try {
                $inserted = $importModel->importValid($rows);
            } catch (RuntimeException $e) {
                $fatal = $e->getMessage();
            }
        }
        $this->renderResult($fileName, $rows, $inserted, false, $fatal, null);
    }

    /**
     * @param array<int, array{line: int, data: array<string, string>, errors: array<string, string>}> $rows
     */
    private function renderResult(string $fileName, array $rows, int $inserted, bool $preview, ?string $fatal, ?string $token): void
    {
        $validCount = self::countValid($rows);
        $this->render('members/import', [
            'activeRoute' => 'members',
            'result' => [
                'file_name' => $fileName,
                'rows' => $rows,
                'total' => count($rows),
                'valid' => $validCount,
                'invalid' => count($rows) - $validCount,
                'inserted' => $inserted,
                'dry_run' => $preview,
                'fatal' => $fatal,
                'confirm_token' => $token,
            ],
        ], 'Nhập độc giả từ CSV — Thư viện mini');
    }

    /**
     * @param array<int, array{errors: array<string, string>}> $rows
     */
    public static function countValid(array $rows): int
    {
        return count(array_filter($rows, static fn (array $r): bool => empty($r['errors'])));
    }

    /** Xuất danh sách độc giả (theo từ khóa đang lọc) ra CSV cùng định dạng file nhập. */
    public function exportCsv(): void
    {
        Auth::requireLogin();
        $keyword = Helpers::inputStr($_GET, 'q');
        $members = (new MemberModel($this->pdo))->all($keyword);

        $out = $this->openCsvOutput('danh-sach-doc-gia-' . date('Y-m-d') . '.csv');
        if ($out === false) {
            exit;
        }
        foreach (MemberCsvImport::exportRows($members) as $row) {
            fputcsv($out, $row, ',', '"', '');
        }
        fclose($out);
        exit;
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
