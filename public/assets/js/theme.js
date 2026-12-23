// [Thành viên: Nguyễn Hữu Lâm] Chạy sớm trong <head> trước khi vẽ trang để tránh nháy trắng (FOUC); đọc localStorage hoặc giao diện tối của hệ điều hành
(function () {
    try {
        var saved = localStorage.getItem('studenthub_theme');
        if (saved === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch (e) {}
})();
// Tự động lọc danh mục sách khi đổi dropdown (tuân thủ CSP)
document.addEventListener('DOMContentLoaded', function () {
    const filterForm = document.getElementById('books-filter-form');
    if (!filterForm) return;

    const autoSubmitIds = ['category_id', 'availability', 'publish_year', 'sort', 'per_page'];
    autoSubmitIds.forEach(function (id) {
        const select = document.getElementById(id);
        if (select) {
            select.addEventListener('change', function () {
                filterForm.submit();
            });
        }
    });
});
