(function () {
    try {
        var saved = localStorage.getItem('studenthub_theme');
        if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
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
