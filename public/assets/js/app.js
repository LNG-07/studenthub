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

    document.querySelectorAll('select[data-navigate-select]').forEach(function (selectEl) {
        selectEl.addEventListener('change', function () {
            if (selectEl.value) {
                window.location.assign(selectEl.value);
            }
        });
    });

    var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-dropdown]'));
    var closeDropdown = function (dropdown, returnFocus) {
        var menu = dropdown.querySelector('[data-dropdown-menu]');
        var toggle = dropdown.querySelector('[data-dropdown-toggle]');
        if (!menu || !toggle || menu.hidden) {
            return false;
        }
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        if (returnFocus) {
            toggle.focus();
        }
        return true;
    };

    dropdowns.forEach(function (dropdown) {
        var toggle = dropdown.querySelector('[data-dropdown-toggle]');
        var menu = dropdown.querySelector('[data-dropdown-menu]');
        if (!toggle || !menu) {
            return;
        }
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            var isOpen = !menu.hidden;
            dropdowns.forEach(function (other) {
                if (other !== dropdown) {
                    closeDropdown(other, false);
                }
            });
            menu.hidden = isOpen;
            toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        });
    });

    document.addEventListener('click', function (event) {
        dropdowns.forEach(function (dropdown) {
            if (!dropdown.contains(event.target)) {
                closeDropdown(dropdown, false);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        var closedAny = false;
        dropdowns.forEach(function (dropdown) {
            if (closeDropdown(dropdown, dropdown.contains(document.activeElement))) {
                closedAny = true;
            }
        });
        if (!closedAny) {
            document.querySelectorAll('[data-dismissible]').forEach(function (box) {
                box.remove();
            });
        }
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
    if (coverInput && coverInput.parentElement) {
        var objectUrl = null;
        var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        coverInput.addEventListener('change', function () {
            if (!coverInput.files || coverInput.files.length === 0) {
                return;
            }
            var file = coverInput.files[0];
            if (allowedTypes.indexOf(file.type) === -1) {
                return;
            }
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }
            objectUrl = URL.createObjectURL(file);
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
        window.addEventListener('pagehide', function () {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        });
    }

    document.querySelectorAll('[data-print-trigger]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
});
