<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Nội quy in ở mặt sau thẻ thư viện.
 * Lấy trực tiếp từ hằng số của LibraryRules nên luôn khớp với luật nghiệp vụ đang chạy.
 */
final class MemberCardRules
{
    /**
     * @return array<int, string>
     */
    public static function lines(): array
    {
        return [
            'Mượn tối đa ' . LibraryRules::MAX_ACTIVE_LOANS . ' cuốn cùng lúc, mỗi cuốn ' . LibraryRules::DEFAULT_LOAN_DAYS . ' ngày (tối đa ' . LibraryRules::MAX_LOAN_DAYS . ' ngày).',
            'Trả trễ hạn bị phạt ' . Helpers::formatVnd(LibraryRules::DAILY_FINE_VND) . '/ngày/cuốn.',
            'Được gia hạn khi phiếu mượn chưa quá hạn.',
            'Đặt trước tối đa ' . LibraryRules::MAX_ACTIVE_RESERVATIONS . ' sách; sách được giữ ' . LibraryRules::RESERVATION_HOLD_DAYS . ' ngày khi đến lượt.',
            'Xuất trình thẻ khi mượn / trả sách. Không cho người khác mượn thẻ.',
        ];
    }

    public static function lostCardNotice(): string
    {
        return 'Nhặt được thẻ xin gửi lại quầy thủ thư. Xin cảm ơn!';
    }
}
