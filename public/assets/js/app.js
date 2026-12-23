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
