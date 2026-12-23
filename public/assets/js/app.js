'use strict';

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertBox = btn.closest('[data-dismissible]');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-dismissible]').forEach(function (box) {
                box.remove();
            });
        }
    });

    document.querySelectorAll('select[data-navigate-select]').forEach(function (selectEl) {
        selectEl.addEventListener('change', function () {
            if (selectEl.value) {
                window.location.assign(selectEl.value);
            }
        });
    });

    var dropdowns = document.querySelectorAll('[data-dropdown]');
    dropdowns.forEach(function (dropdown) {
        var toggle = dropdown.querySelector('[data-dropdown-toggle]');
        var menu = dropdown.querySelector('[data-dropdown-menu]');
        if (!toggle || !menu) {
            return;
        }
        var closeMenu = function () {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            var isOpen = !menu.hidden;
            dropdowns.forEach(function (other) {
                if (other !== dropdown) {
                    var otherMenu = other.querySelector('[data-dropdown-menu]');
                    var otherToggle = other.querySelector('[data-dropdown-toggle]');
                    if (otherMenu && otherToggle) {
                        otherMenu.hidden = true;
                        otherToggle.setAttribute('aria-expanded', 'false');
                    }
                }
            });
            menu.hidden = isOpen;
            toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        });
        document.addEventListener('click', function (event) {
            if (!dropdown.contains(event.target)) {
                closeMenu();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });
    });

    var loanDateInput = document.getElementById('loan_date');
    var dueDateInput = document.getElementById('due_date');
    if (loanDateInput && dueDateInput) {
        var syncDueMin = function () {
            if (loanDateInput.value) {
                dueDateInput.min = loanDateInput.value;
            }
        };
        syncDueMin();
        loanDateInput.addEventListener('change', syncDueMin);
    }

    var coverInput = document.querySelector('[data-cover-input]');
    if (coverInput) {
        var objectUrl = null;
        coverInput.addEventListener('change', function () {
            if (!coverInput.files || coverInput.files.length === 0) {
                return;
            }
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }
            objectUrl = URL.createObjectURL(coverInput.files[0]);
            var preview = coverInput.parentElement.querySelector('.cover-preview img');
            if (!preview) {
                var wrap = document.createElement('div');
                wrap.className = 'cover-preview';
                preview = document.createElement('img');
                preview.alt = 'Xem trước ảnh bìa';
                wrap.appendChild(preview);
                coverInput.parentElement.appendChild(wrap);
            }
            preview.src = objectUrl;
        });
    }
});


document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-print-trigger]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
});

// [Thành viên: Nguyễn Hữu Lâm] Xử lý nút chuyển đổi giao diện Sáng/Tối (#theme-toggle): đổi thuộc tính data-theme trên <html> và lưu vào localStorage
document.addEventListener('DOMContentLoaded', function () {
    var toggleBtn = document.getElementById('theme-toggle');
    if (!toggleBtn) {
        return;
    }

    function syncThemeButton() {
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        toggleBtn.textContent = isDark ? '☀️ Sáng' : '🌙 Tối';
        toggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    }

    syncThemeButton();

    toggleBtn.addEventListener('click', function () {
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        var next = isDark ? 'light' : 'dark';
        if (next === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        try {
            localStorage.setItem('studenthub_theme', next);
        } catch (e) {}
        syncThemeButton();
    });
});
