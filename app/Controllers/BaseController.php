<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Helpers;
use PDO;
use Throwable;

abstract class BaseController
{
    public function __construct(protected PDO $pdo)
    {
    }

    protected function render(string $view, array $data = [], string $pageTitle = 'Hệ thống quản lý thư viện mini'): void
    {
        $activeRoute = $data['activeRoute'] ?? '';
        $flash = Helpers::pullFlash();
        extract($data, EXTR_SKIP);

        $viewFile = BASE_PATH . '/app/Views/' . $view . '.php';
        ob_start();
        $level = ob_get_level();
        try {
            require $viewFile;
            $content = (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() >= $level) {
                ob_end_clean();
            }
            throw $e;
        }

        require BASE_PATH . '/app/Views/layouts/main.php';
    }

    /**
     * @param array<string, scalar> $redirectParams
     */
    protected function verifyPostCsrfOrRedirect(string $redirectRoute, array $redirectParams = []): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Helpers::redirect(Helpers::url($redirectRoute, $redirectParams));
        }
        $token = Helpers::inputStr($_POST, '_csrf');
        if (!Helpers::verifyCsrf($token)) {
            Helpers::setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng thử lại.');
            Helpers::redirect(Helpers::url($redirectRoute, $redirectParams));
        }
    }

    /**
     * Mở luồng CSV tải xuống kèm header an toàn và UTF-8 BOM cho Excel.
     *
     * @return resource|false
     */
    protected function openCsvOutput(string $filename)
    {
        $safeFilename = (string) preg_replace('/[^a-zA-Z0-9._-]/', '-', $filename);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
        }
        return $out;
    }
}
