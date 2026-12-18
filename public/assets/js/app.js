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

    var startBtn = document.getElementById('btn-start-scan');
    var stopBtn = document.getElementById('btn-stop-scan');
    var videoEl = document.getElementById('scan-video');
    var statusEl = document.getElementById('scan-status');
    var codeInput = document.getElementById('scan-code-input');
    var scanForm = document.getElementById('scan-form');
    if (!startBtn || !stopBtn || !videoEl || !statusEl || !codeInput || !scanForm) {
        return;
    }

    var mediaStream = null;
    var scanTimer = null;

    function stopCamera() {
        if (scanTimer) {
            window.clearInterval(scanTimer);
            scanTimer = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(function (track) {
                track.stop();
            });
            mediaStream = null;
        }
        videoEl.srcObject = null;
        videoEl.hidden = true;
        stopBtn.hidden = true;
        startBtn.hidden = false;
    }

    startBtn.addEventListener('click', function () {
        if (!('BarcodeDetector' in window)) {
            statusEl.textContent = 'Trình duyệt chưa hỗ trợ BarcodeDetector API. Vui lòng dùng Chrome/Edge mới hoặc máy quét USB.';
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            statusEl.textContent = 'Không thể truy cập camera (cần HTTPS hoặc localhost).';
            return;
        }

        statusEl.textContent = 'Đang khởi động camera...';
        var detector = new window.BarcodeDetector({
            formats: ['code_128', 'ean_13', 'ean_8', 'qr_code']
        });

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function (stream) {
                mediaStream = stream;
                videoEl.srcObject = stream;
                videoEl.hidden = false;
                startBtn.hidden = true;
                stopBtn.hidden = false;
                statusEl.textContent = 'Đang quét... hãy đưa mã vạch ISBN vào giữa khung hình.';
                return videoEl.play();
            })
            .then(function () {
                scanTimer = window.setInterval(function () {
                    if (videoEl.readyState < 2) {
                        return;
                    }
                    detector.detect(videoEl).then(function (barcodes) {
                        if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                            var found = String(barcodes[0].rawValue).trim();
                            stopCamera();
                            codeInput.value = found;
                            statusEl.textContent = 'Đã nhận diện mã: ' + found + '. Đang mở thông tin sách...';
                            scanForm.submit();
                        }
                    }).catch(function () {});
                }, 350);
            })
            .catch(function () {
                stopCamera();
                statusEl.textContent = 'Không thể mở camera. Vui lòng cấp quyền camera hoặc nhập mã thủ công.';
            });
    });

    stopBtn.addEventListener('click', function () {
        stopCamera();
        statusEl.textContent = 'Đã tắt camera.';
    });

    window.addEventListener('beforeunload', stopCamera);
});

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
