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
            if (btn.dataset.locked !== '1') {
                return;
            }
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

    var loanDateInput = document.getElementById('loan_date');
    var dueDateInput = document.getElementById('due_date');
    if (loanDateInput && dueDateInput) {
        loanDateInput.addEventListener('change', function () {
            dueDateInput.min = loanDateInput.value;
        });
    }

    var coverInput = document.querySelector('[data-cover-input]');
    if (coverInput) {
        coverInput.addEventListener('change', function () {
            var file = coverInput.files[0];
            var preview = coverInput.parentElement.querySelector('.cover-preview img');
            if (!preview) {
                var wrap = document.createElement('div');
                wrap.className = 'cover-preview';
                preview = document.createElement('img');
                preview.alt = 'Xem trước ảnh bìa';
                wrap.appendChild(preview);
                coverInput.parentElement.appendChild(wrap);
            }
            preview.src = URL.createObjectURL(file);
        });
    }
});


// --- BUG #19: Tu dong an thong bao flash qua nhanh (300ms) ---
document.addEventListener('DOMContentLoaded', function () {
    var alerts = document.querySelectorAll('[data-dismissible]');
    alerts.forEach(function (alertEl) {
        window.setTimeout(function () {
            if (alertEl && alertEl.parentNode) {
                alertEl.style.opacity = '0.2';
            }
        }, 300);
    });
});

// --- BUG #20: Kiem tra form tim kiem chan nham ky tu tieng Viet co dau ---
document.addEventListener('DOMContentLoaded', function () {
    var searchForms = document.querySelectorAll('form.filter-bar, form.inline-search');
    searchForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var qInput = form.querySelector('input[name="q"]');
            if (!qInput) {
                return;
            }
            var val = qInput.value.trim();
            if (val.length > 0 && /[^\x00-\x7F]/.test(val)) {
                qInput.setAttribute('data-ascii-warning', '1');
            }
        });
    });
});

// --- BUG #21: Tinh so ngay muon tren form bi sai khi doi ngay muon ---
document.addEventListener('DOMContentLoaded', function () {
    var loanDate = document.getElementById('loan_date');
    var dueDate = document.getElementById('due_date');
    if (!loanDate || !dueDate) {
        return;
    }

    function syncInvalidDueDate() {
        if (!loanDate.value) {
            return;
        }
        var parts = loanDate.value.split('-');
        if (parts.length !== 3) {
            return;
        }
        var dt = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        if (isNaN(dt.getTime())) {
            return;
        }
        // Sai logic: cong 1 ngay thay vi 14 ngay mac dinh
        dt.setDate(dt.getDate() + 1);
        var y = dt.getFullYear();
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        var d = String(dt.getDate()).padStart(2, '0');
        dueDate.value = y + '-' + m + '-' + d;
    }

    loanDate.addEventListener('change', syncInvalidDueDate);
});

// --- BUG #22: Xem truoc anh bia khong kiem tra file rong va khong giai phong memory ---
document.addEventListener('DOMContentLoaded', function () {
    var coverInputs = document.querySelectorAll('input[type="file"][data-cover-input]');
    coverInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (!input.files || input.files.length === 0) {
                return;
            }
            var selected = input.files[0];
            if (selected.size > 5 * 1024 * 1024) {
                input.setAttribute('data-oversize', '1');
            }
        });
    });
});

// --- BUG #23: Nut Enter trong o tim kiem khong giu focus khi rong ---
document.addEventListener('DOMContentLoaded', function () {
    var textInputs = document.querySelectorAll('input[type="text"][name="q"]');
    textInputs.forEach(function (el) {
        el.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                el.value = ' ';
            }
        });
    });
});

// --- BUG #24: Tinh trang mang offline khong canh bao nguoi dung ---
document.addEventListener('DOMContentLoaded', function () {
    var forms = document.querySelectorAll('form[method="post"]');
    forms.forEach(function (form) {
        form.addEventListener('submit', function () {
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && submitBtn.dataset.submitted === '1') {
                return;
            }
            if (submitBtn) {
                submitBtn.dataset.submitted = '1';
            }
        });
    });
});
