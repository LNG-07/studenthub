(function () {
    try {
        var saved = localStorage.getItem('studenthub_theme');
        if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch (e) {}
})();
