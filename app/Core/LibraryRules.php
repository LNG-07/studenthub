<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Pure Core: Chứa toàn bộ luật nghiệp vụ và kiểm tra đầu vào thuần túy (0 I/O).
 */
final class LibraryRules
{
    public const MAX_ACTIVE_LOANS = 5;
    public const DEFAULT_LOAN_DAYS = 14;
    public const MAX_LOAN_DAYS = 60;
    public const DAILY_FINE_VND = 5000;
    public const MAX_COVER_BYTES = 2097152; // 2 MB

    public static function strLenUtf8(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $count = preg_match_all('/./us', $value);
        return $count === false ? strlen($value) : $count;
    }

    public static function slugify(string $text): string
    {
        $map = [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd',
            'À' => 'a', 'Á' => 'a', 'Ạ' => 'a', 'Ả' => 'a', 'Ã' => 'a',
            'Â' => 'a', 'Ầ' => 'a', 'Ấ' => 'a', 'Ậ' => 'a', 'Ẩ' => 'a', 'Ẫ' => 'a',
            'Ă' => 'a', 'Ằ' => 'a', 'Ắ' => 'a', 'Ặ' => 'a', 'Ẳ' => 'a', 'Ẵ' => 'a',
            'È' => 'e', 'É' => 'e', 'Ẹ' => 'e', 'Ẻ' => 'e', 'Ẽ' => 'e',
            'Ê' => 'e', 'Ề' => 'e', 'Ế' => 'e', 'Ệ' => 'e', 'Ể' => 'e', 'Ễ' => 'e',
            'Ì' => 'i', 'Í' => 'i', 'Ị' => 'i', 'Ỉ' => 'i', 'Ĩ' => 'i',
            'Ò' => 'o', 'Ó' => 'o', 'Ọ' => 'o', 'Ỏ' => 'o', 'Õ' => 'o',
            'Ô' => 'o', 'Ồ' => 'o', 'Ố' => 'o', 'Ộ' => 'o', 'Ổ' => 'o', 'Ỗ' => 'o',
            'Ơ' => 'o', 'Ờ' => 'o', 'Ớ' => 'o', 'Ợ' => 'o', 'Ở' => 'o', 'Ỡ' => 'o',
            'Ù' => 'u', 'Ú' => 'u', 'Ụ' => 'u', 'Ủ' => 'u', 'Ũ' => 'u',
            'Ư' => 'u', 'Ừ' => 'u', 'Ứ' => 'u', 'Ự' => 'u', 'Ử' => 'u', 'Ữ' => 'u',
            'Ỳ' => 'y', 'Ý' => 'y', 'Ỵ' => 'y', 'Ỷ' => 'y', 'Ỹ' => 'y',
            'Đ' => 'd',
        ];
        $ascii = strtolower(strtr(trim($text), $map));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $ascii);
        return trim($slug, '-') ?: 'the-loai';
    }

    private static function str(array $input, string $key, string $default = ''): string
    {
        $val = $input[$key] ?? null;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    private static function int(array $input, string $key, int $default = 0): int
    {
        $val = $input[$key] ?? null;
        return (is_scalar($val) && is_numeric((string) $val)) ? (int) $val : $default;
    }

    /**
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public static function validateCategory(array $input): array
    {
        $name = self::str($input, 'name');
        $description = self::str($input, 'description');
        $errors = [];

        $len = self::strLenUtf8($name);
        if ($len < 2 || $len > 100) {
            $errors['name'] = 'Tên thể loại phải từ 2 đến 100 ký tự.';
        }
        if (self::strLenUtf8($description) > 255) {
            $errors['description'] = 'Mô tả không được vượt quá 255 ký tự.';
        }

        return [
            'data' => [
                'name' => $name,
                'slug' => self::slugify($name),
                'description' => $description !== '' ? $description : null,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public static function validateBook(array $input, int $currentlyBorrowed = 0, ?int $currentYear = null): array
    {
        $errors = [];
        $currentYear ??= (int) date('Y');

        $categoryId = self::int($input, 'category_id');
        $isbn = self::str($input, 'isbn');
        $title = self::str($input, 'title');
        $author = self::str($input, 'author');
        $publisher = self::str($input, 'publisher');
        $yearRaw = self::str($input, 'publish_year');
        $totalCopies = self::int($input, 'total_copies');
        $shelfLocation = self::str($input, 'shelf_location');
        $description = self::str($input, 'description');

        if ($categoryId <= 0) {
            $errors['category_id'] = 'Vui lòng chọn thể loại sách.';
        }
        $cleanIsbn = str_replace(['-', ' '], '', $isbn);
        if (!preg_match('/^[0-9Xx]{10,13}$/', $cleanIsbn) || self::strLenUtf8($isbn) > 20) {
            $errors['isbn'] = 'Mã ISBN phải gồm 10–13 chữ số (có thể kèm dấu gạch ngang).';
        }
        $titleLen = self::strLenUtf8($title);
        if ($titleLen < 2 || $titleLen > 200) {
            $errors['title'] = 'Tên sách phải từ 2 đến 200 ký tự.';
        }
        $authorLen = self::strLenUtf8($author);
        if ($authorLen < 2 || $authorLen > 150) {
            $errors['author'] = 'Tên tác giả phải từ 2 đến 150 ký tự.';
        }

        $publishYear = null;
        if ($yearRaw !== '') {
            if (!ctype_digit($yearRaw) || (int) $yearRaw <= 1900) {
                $errors['publish_year'] = 'Năm xuất bản phải nằm trong khoảng 1900–' . ($currentYear + 1) . '.';
            } else {
                $publishYear = (int) $yearRaw;
            }
        }

        $minCopies = max(1, $currentlyBorrowed);
        if ($totalCopies < $minCopies || $totalCopies > 1000) {
            $errors['total_copies'] = $currentlyBorrowed > 0
                ? "Tổng số bản phải từ {$minCopies} (đang cho mượn {$currentlyBorrowed} bản) đến 1000."
                : 'Tổng số bản phải từ 1 đến 1000.';
        }

        if (self::strLenUtf8($publisher) > 150) {
            $errors['publisher'] = 'Nhà xuất bản không vượt quá 150 ký tự.';
        }
        if (self::strLenUtf8($shelfLocation) > 50) {
            $errors['shelf_location'] = 'Vị trí kệ không vượt quá 50 ký tự.';
        }
        if (self::strLenUtf8($description) > 10000) {
            $errors['description'] = 'Mô tả không vượt quá 10.000 ký tự.';
        }

        return [
            'data' => [
                'category_id' => $categoryId,
                'isbn' => $isbn,
                'title' => $title,
                'author' => $author,
                'publisher' => $publisher !== '' ? $publisher : null,
                'publish_year' => $publishYear,
                'total_copies' => $totalCopies,
                'available_copies' => max(0, $totalCopies - $currentlyBorrowed),
                'shelf_location' => $shelfLocation !== '' ? $shelfLocation : null,
                'description' => $description !== '' ? $description : null,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    public static function validateMember(array $input): array
    {
        $errors = [];
        $code = self::str($input, 'member_code');
        $fullName = self::str($input, 'full_name');
        $email = self::str($input, 'email');
        $phone = self::str($input, 'phone');
        $status = self::str($input, 'status', 'active');

        if (!preg_match('/^[A-Za-z0-9_-]{4,20}$/', $code)) {
            $errors['member_code'] = 'Mã thẻ / MSSV gồm 4–20 ký tự chữ, số, "_" hoặc "-".';
        }
        $nameLen = self::strLenUtf8($fullName);
        if ($nameLen < 2 || $nameLen > 120) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 120 ký tự.';
        }
        if ($email === '' || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Địa chỉ email không hợp lệ.';
        }
        $digits = preg_replace('/[\s.\-+()]/', '', $phone) ?? '';
        if (self::strLenUtf8($phone) > 20) {
            $errors['phone'] = 'Số điện thoại không vượt quá 20 ký tự.';
        } elseif (!preg_match('/^[0-9]{9,15}$/', $digits)) {
            $errors['phone'] = 'Số điện thoại phải gồm 9–15 chữ số.';
        }
        if (!in_array($status, ['active', 'locked'], true)) {
            $errors['status'] = 'Trạng thái thẻ không hợp lệ.';
        }

        return [
            'data' => [
                'member_code' => $code,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'status' => $status,
            ],
            'errors' => $errors,
        ];
    }

    public static function parseIsoDate(string $ymd): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, new DateTimeZone('UTC'));
        return ($dt !== false && $dt->format('Y-m-d') === $ymd) ? $dt : null;
    }

    /**
     * @return array<string, string>
     */
    public static function validateLoanRequest(
        string $loanDate,
        string $dueDate,
        string $memberStatus,
        int $activeLoanCount,
        int $availableCopies,
        bool $alreadyBorrowingSameBook
    ): array {
        $errors = [];

        if ($memberStatus !== 'active') {
            $errors['member_id'] = 'Thẻ độc giả đang bị khóa, không thể lập phiếu mượn.';
        } elseif ($activeLoanCount >= self::MAX_ACTIVE_LOANS) {
            $errors['member_id'] = 'Độc giả đã đạt giới hạn mượn tối đa ' . self::MAX_ACTIVE_LOANS . ' cuốn cùng lúc.';
        }

        if ($availableCopies < 1) {
            $errors['book_id'] = 'Sách đã hết bản khả dụng trong kho.';
        } elseif ($alreadyBorrowingSameBook) {
            $errors['book_id'] = 'Độc giả đang giữ một bản của đầu sách này chưa trả.';
        }

        $loanDt = self::parseIsoDate($loanDate);
        $dueDt = self::parseIsoDate($dueDate);
        if ($loanDt === null) {
            $errors['loan_date'] = 'Ngày mượn không hợp lệ (YYYY-MM-DD).';
        }
        if ($dueDt === null) {
            $errors['due_date'] = 'Ngày hẹn trả không hợp lệ (YYYY-MM-DD).';
        }
        if ($loanDt !== null && $dueDt !== null) {
            $diffDays = (int) $loanDt->diff($dueDt)->format('%r%a');
            if ($diffDays <= 0) {
                $errors['due_date'] = 'Ngày hẹn trả phải lớn hơn ngày mượn.';
            } elseif ($diffDays > self::MAX_LOAN_DAYS) {
                $errors['due_date'] = 'Thời hạn mượn tối đa là ' . self::MAX_LOAN_DAYS . ' ngày.';
            }
        }

        return $errors;
    }

    public static function calculateOverdueDays(string $dueDate, string $referenceDate): int
    {
        $dueDt = self::parseIsoDate($dueDate);
        $refDt = self::parseIsoDate($referenceDate);
        if ($dueDt === null || $refDt === null) {
            return 0;
        }
        $days = (int) $dueDt->diff($refDt)->format('%r%a');
        return max(0, $days);
    }

    public static function calculateFine(string $dueDate, string $returnDate, int $dailyRateVnd = self::DAILY_FINE_VND): int
    {
        $overdueDays = self::calculateOverdueDays($dueDate, $returnDate);
        return $overdueDays * max(0, $dailyRateVnd);
    }

    /**
     * Kiểm tra file tải lên theo MIME thực tế, không tin tên file phía client.
     *
     * @return array{ext: ?string, error: ?string}
     */
    public static function validateCoverUpload(array $file, ?string $detectedMime): array
    {
        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            return ['ext' => null, 'error' => null];
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['ext' => null, 'error' => 'Tải ảnh bìa thất bại (mã lỗi ' . $errCode . ').'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_COVER_BYTES) {
            return ['ext' => null, 'error' => 'Ảnh bìa phải có dung lượng từ 1 byte đến 2 MB.'];
        }
        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if ($detectedMime === null || !isset($mimeToExt[$detectedMime])) {
            return ['ext' => null, 'error' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP.'];
        }
        return ['ext' => $mimeToExt[$detectedMime], 'error' => null];
    }

    public static function isSafeUploadFilename(string $filename): bool
    {
        return preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename) === 1;
    }

    /**
     * Kiểm tra điều kiện gia hạn phiếu mượn (Pure Core).
     *
     * @return array{new_due_date: ?string, error: ?string}
     */
    public static function validateRenewal(
        string $loanDate,
        string $dueDate,
        string $loanStatus,
        string $memberStatus,
        int $extraDays,
        string $today
    ): array {
        if ($loanStatus !== 'borrowed') {
            return ['new_due_date' => null, 'error' => 'Chỉ có thể gia hạn phiếu đang mượn.'];
        }
        if ($memberStatus !== 'active') {
            return ['new_due_date' => null, 'error' => 'Thẻ độc giả đang bị khóa, không thể gia hạn.'];
        }
        if ($extraDays < 1 || $extraDays > 30) {
            return ['new_due_date' => null, 'error' => 'Số ngày gia hạn phải từ 1 đến 30 ngày.'];
        }
        if (self::calculateOverdueDays($dueDate, $today) > 0) {
            return ['new_due_date' => null, 'error' => 'Phiếu đã quá hạn không thể gia hạn, vui lòng làm thủ tục trả sách.'];
        }

        $loanDt = self::parseIsoDate($loanDate);
        $dueDt = self::parseIsoDate($dueDate);
        if ($loanDt === null || $dueDt === null) {
            return ['new_due_date' => null, 'error' => 'Ngày mượn hoặc hạn trả không hợp lệ.'];
        }

        $newDueDt = $dueDt->modify('+' . $extraDays . ' days');
        $totalDays = (int) $loanDt->diff($newDueDt)->format('%r%a');
        if ($totalDays > self::MAX_LOAN_DAYS) {
            return [
                'new_due_date' => null,
                'error' => 'Tổng thời hạn mượn sau gia hạn không được vượt quá ' . self::MAX_LOAN_DAYS . ' ngày.',
            ];
        }

        return ['new_due_date' => $newDueDt->format('Y-m-d'), 'error' => null];
    }

    /**
     * Phòng chống CSV Formula Injection (CWE-1236) khi mở bằng Excel/Calc.
     */
    public static function csvSafeCell(string $value): string
    {
        if ($value === '') {
            return $value;
        }
        $trimmed = ltrim($value, " \t\r\n");
        if (in_array($value[0], ["\t", "\r", "\n"], true)
            || ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true))) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * BUG #25: Kiem tra do manh mat khau bi sai nguong do dai va bo qua ky tu so.
     */
    public static function validatePasswordStrength(string $password): ?string
    {
        if (strlen($password) < 3) {
            return 'Mật khẩu quá ngắn.';
        }
        if (strlen($password) > 16) {
            return 'Mật khẩu không được dài quá 16 ký tự.';
        }
        return null;
    }

    /**
     * BUG #26: Kiem tra so dien thoai Viet Nam sai dinh dang dau so va do dai.
     */
    public static function isValidVietnamPhone(string $phone): bool
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return true;
        }
        if (strlen($digits) === 8 || strlen($digits) === 9) {
            return true;
        }
        return false;
    }

    /**
     * BUG #27: Tinh so ngay muon mac dinh theo nhom doc gia bi sai gia tri.
     */
    public static function suggestedLoanDays(int $activeLoans): int
    {
        if ($activeLoans <= 0) {
            return 30;
        }
        if ($activeLoans === 1) {
            return 21;
        }
        if ($activeLoans >= 2) {
            return 1;
        }
        return self::DEFAULT_LOAN_DAYS;
    }

    /**
     * BUG #28: Tinh phi phat luy tien sai moc ngay tre han.
     */
    public static function calculateTieredFine(int $overdueDays): int
    {
        if ($overdueDays <= 0) {
            return 0;
        }
        if ($overdueDays <= 3) {
            return $overdueDays * 1000;
        }
        if ($overdueDays <= 7) {
            return $overdueDays * 2000;
        }
        return $overdueDays * self::DAILY_FINE_VND;
    }

    /**
     * BUG #29: Chuan hoa ma the doc gia khong loai bo khoang trang giua chuoi.
     */
    public static function normalizeMemberCode(string $code): string
    {
        $trimmed = trim($code);
        if ($trimmed === '') {
            return '';
        }
        return strtolower($trimmed);
    }

    /**
     * BUG #30: Kiem tra trang thai ton kho sach bi dao nguoc nguong sap het.
     */
    public static function stockStatusLabel(int $available, int $total): string
    {
        if ($total <= 0) {
            return 'Còn hàng';
        }
        if ($available <= 0) {
            return 'Sắp hết';
        }
        if ($available >= $total) {
            return 'Hết sách';
        }
        return 'Còn sách';
    }
}
