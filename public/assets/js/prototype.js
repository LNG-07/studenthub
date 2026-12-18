'use strict';

(function () {
    var DAILY_FINE = 5000;
    var MAX_QUOTA = 5;
    var TODAY_MS = new Date('2026-12-18T00:00:00').getTime();

    var CATEGORIES = [
        'Công nghệ thông tin',
        'Khoa học dữ liệu & AI',
        'Toán - Kỹ thuật',
        'Kinh tế & Quản trị',
        'Kỹ năng & Ngoại ngữ',
        'Văn học & Triết học'
    ];

    var COVER_TONES = {
        'Công nghệ thông tin': 'cover-tone-1',
        'Khoa học dữ liệu & AI': 'cover-tone-2',
        'Toán - Kỹ thuật': 'cover-tone-3',
        'Kinh tế & Quản trị': 'cover-tone-4',
        'Kỹ năng & Ngoại ngữ': 'cover-tone-5',
        'Văn học & Triết học': 'cover-tone-6'
    };

    var state = {
        role: 'reader',
        readerTab: 'explore',
        adminTab: 'overview',
        currentReaderId: '225001989',
        editingBookId: null,
        books: [
            {
                id: 1,
                isbn: '978-604-001-101-1',
                title: 'Lập trình Web với PHP 8 và MySQL',
                author: 'Nguyễn Văn An',
                category: 'Công nghệ thông tin',
                language: 'Tiếng Việt',
                pages: 364,
                rating: 4.8,
                reviews: 42,
                total: 5,
                available: 3,
                reserved: false,
                saved: true,
                summary: 'Hướng dẫn thực hành kiến trúc MVC, PDO Prepared Statements, phòng chống XSS/CSRF và tối ưu truy vấn MySQL trên PHP 8.'
            },
            {
                id: 2,
                isbn: '978-604-001-102-8',
                title: 'Cấu trúc dữ liệu và Giải thuật',
                author: 'Đỗ Xuân Lôi',
                category: 'Công nghệ thông tin',
                language: 'Tiếng Việt',
                pages: 412,
                rating: 4.9,
                reviews: 68,
                total: 6,
                available: 4,
                reserved: false,
                saved: false,
                summary: 'Hệ thống hóa danh sách liên kết, cây cân bằng, đồ thị và phân tích độ phức tạp thuật toán qua bài tập minh họa.'
            },
            {
                id: 3,
                isbn: '978-604-002-201-8',
                title: 'Nhập môn Trí tuệ nhân tạo',
                author: 'Từ Minh Phương',
                category: 'Khoa học dữ liệu & AI',
                language: 'Tiếng Việt',
                pages: 328,
                rating: 4.7,
                reviews: 31,
                total: 3,
                available: 0,
                reserved: false,
                saved: true,
                summary: 'Trình bày thuật toán tìm kiếm heuristic, biểu diễn tri thức, suy diễn logic và nền tảng học máy có giám sát.'
            },
            {
                id: 4,
                isbn: '978-604-002-202-5',
                title: 'Python for Data Analysis',
                author: 'Wes McKinney',
                category: 'Khoa học dữ liệu & AI',
                language: 'Tiếng Anh',
                pages: 544,
                rating: 4.9,
                reviews: 57,
                total: 4,
                available: 2,
                reserved: false,
                saved: false,
                summary: 'Tài liệu kinh điển về xử lý dữ liệu bảng, chuỗi thời gian và trực quan hóa với NumPy, pandas và Matplotlib.'
            },
            {
                id: 5,
                isbn: '978-604-003-301-5',
                title: 'Toán rời rạc ứng dụng trong Tin học',
                author: 'Nguyễn Đức Nghĩa',
                category: 'Toán - Kỹ thuật',
                language: 'Tiếng Việt',
                pages: 390,
                rating: 4.6,
                reviews: 29,
                total: 5,
                available: 5,
                reserved: false,
                saved: false,
                summary: 'Logic mệnh đề, tổ hợp đếm, lý thuyết đồ thị, cây khung nhỏ nhất và các bài toán tối ưu rời rạc.'
            },
            {
                id: 6,
                isbn: '978-604-004-401-2',
                title: 'Quản trị dự án phần mềm tinh gọn',
                author: 'Trần Hữu Nghĩa',
                category: 'Kinh tế & Quản trị',
                language: 'Tiếng Việt',
                pages: 276,
                rating: 4.5,
                reviews: 19,
                total: 3,
                available: 0,
                reserved: true,
                saved: false,
                summary: 'Lập kế hoạch sprint, quản trị rủi ro phạm vi và phối hợp nhóm phát triển phần mềm theo chuẩn Agile.'
            },
            {
                id: 7,
                isbn: '978-604-005-501-9',
                title: 'Oxford English for Information Technology',
                author: 'Eric H. Glendinning',
                category: 'Kỹ năng & Ngoại ngữ',
                language: 'Tiếng Anh',
                pages: 224,
                rating: 4.7,
                reviews: 25,
                total: 4,
                available: 4,
                reserved: false,
                saved: false,
                summary: 'Luyện đọc hiểu tài liệu đặc tả kỹ thuật, thuật ngữ chuyên ngành phần mềm và kỹ năng viết báo cáo tiếng Anh.'
            },
            {
                id: 8,
                isbn: '978-604-006-601-6',
                title: 'Những tâm hồn đồng điệu bên trang sách',
                author: 'Nguyễn Nhật Ánh',
                category: 'Văn học & Triết học',
                language: 'Tiếng Việt',
                pages: 248,
                rating: 4.8,
                reviews: 47,
                total: 4,
                available: 3,
                reserved: false,
                saved: false,
                summary: 'Tập tản văn nhẹ nhàng về thói quen đọc sách, ký ức thư viện trường học và giá trị của việc suy ngẫm chậm.'
            }
        ],
        members: [
            { code: '225001989', name: 'Nguyễn Minh Hải', email: '225001989@student.edu.vn', quota: 5, status: 'active', isNew: true },
            { code: '225002005', name: 'Nguyễn Trung Kiên', email: '225002005@student.edu.vn', quota: 5, status: 'active', isNew: true },
            { code: '225002007', name: 'Nguyễn Hữu Lâm', email: '225002007@student.edu.vn', quota: 5, status: 'active', isNew: false },
            { code: '225002032', name: 'Trần Tấn Sang', email: '225002032@student.edu.vn', quota: 5, status: 'active', isNew: false },
            { code: '225002059', name: 'Nguyễn Quốc Vượng', email: '225002059@student.edu.vn', quota: 5, status: 'locked', isNew: false },
            { code: '225001980', name: 'Nguyễn Huyền Diệu', email: '225001980@student.edu.vn', quota: 5, status: 'active', isNew: true }
        ],
        loans: [
            { id: 'PM-20261209-01', bookId: 1, memberCode: '225001989', loanDate: '2026-12-09', dueDate: '2026-12-23', returnDate: null, status: 'borrowed' },
            { id: 'PM-20261201-02', bookId: 3, memberCode: '225001989', loanDate: '2026-12-01', dueDate: '2026-12-15', returnDate: null, status: 'borrowed' },
            { id: 'PM-20261128-03', bookId: 6, memberCode: '225002007', loanDate: '2026-11-28', dueDate: '2026-12-12', returnDate: null, status: 'borrowed' },
            { id: 'PM-20261212-04', bookId: 4, memberCode: '225002005', loanDate: '2026-12-12', dueDate: '2026-12-26', returnDate: null, status: 'borrowed' },
            { id: 'PM-20261120-05', bookId: 2, memberCode: '225001989', loanDate: '2026-11-20', dueDate: '2026-12-04', returnDate: '2026-12-02', status: 'returned' }
        ]
    };

    function escapeHtml(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDateVi(ymd) {
        if (!ymd) return '—';
        var p = ymd.split('-');
        return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : ymd;
    }

    function formatVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' đ';
    }

    function diffDaysFromToday(dueYmd) {
        var dueMs = new Date(dueYmd + 'T00:00:00').getTime();
        return Math.round((dueMs - TODAY_MS) / 86400000);
    }

    function addDays(ymd, days) {
        var dt = new Date(ymd + 'T00:00:00');
        dt.setDate(dt.getDate() + days);
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        var d = String(dt.getDate()).padStart(2, '0');
        return dt.getFullYear() + '-' + m + '-' + d;
    }

    function findBook(id) {
        return state.books.find(function (b) { return b.id === id; }) || null;
    }

    function findMember(code) {
        var clean = String(code || '').trim();
        return state.members.find(function (m) { return m.code === clean; }) || null;
    }

    function bookStatusForReader(book) {
        var myLoan = state.loans.find(function (l) {
            return l.status === 'borrowed' && l.memberCode === state.currentReaderId && l.bookId === book.id;
        });
        if (myLoan) {
            return { key: 'borrowed', label: 'Đang mượn', cls: 'is-warn' };
        }
        if (book.reserved) {
            return { key: 'reserved', label: 'Đặt trước', cls: 'is-reserved' };
        }
        if (book.available > 0) {
            return { key: 'available', label: 'Còn sách', cls: 'is-ok' };
        }
        return { key: 'borrowed', label: 'Đang mượn', cls: 'is-warn' };
    }

    function showToast(message, type) {
        var stack = document.getElementById('toast-stack');
        var toast = document.createElement('div');
        toast.className = 'toast' + (type === 'warn' ? ' is-warn' : type === 'error' ? ' is-error' : '');
        toast.innerHTML = '<span>' + escapeHtml(message) + '</span>';
        stack.appendChild(toast);
        window.setTimeout(function () {
            toast.remove();
        }, 3200);
    }

    function populateCategorySelects() {
        var readerCat = document.getElementById('reader-filter-cat');
        var adminCat = document.getElementById('admin-inv-cat');
        var addCat = document.getElementById('add-cat');

        var opts = '<option value="all">Tất cả thể loại</option>';
        var addOpts = '';
        CATEGORIES.forEach(function (cat) {
            opts += '<option value="' + escapeHtml(cat) + '">' + escapeHtml(cat) + '</option>';
            addOpts += '<option value="' + escapeHtml(cat) + '">' + escapeHtml(cat) + '</option>';
        });
        readerCat.innerHTML = opts;
        adminCat.innerHTML = opts;
        addCat.innerHTML = addOpts;
    }

    function coverMarkup(book) {
        var tone = COVER_TONES[book.category] || 'cover-tone-1';
        return (
            '<div class="book-jacket ' + tone + '" data-open-book="' + book.id + '">' +
                '<span class="book-jacket-cat">' + escapeHtml(book.category) + '</span>' +
                '<strong class="book-jacket-title">' + escapeHtml(book.title) + '</strong>' +
                '<span class="book-jacket-author">' + escapeHtml(book.author) + '</span>' +
            '</div>'
        );
    }

    /* =========================================================
       ROLE SWITCHING & NAVIGATION
       ========================================================= */
    function switchRole(role, silent) {
        state.role = role === 'admin' ? 'admin' : 'reader';
        document.body.classList.toggle('role-reader', state.role === 'reader');
        document.body.classList.toggle('role-admin', state.role === 'admin');

        document.getElementById('reader-shell').hidden = state.role !== 'reader';
        document.getElementById('admin-shell').hidden = state.role !== 'admin';
        document.getElementById('btn-mobile-sidebar').hidden = state.role !== 'admin';

        document.querySelectorAll('[data-switch-role]').forEach(function (btn) {
            var active = btn.getAttribute('data-switch-role') === state.role;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        closeSidebar();
        renderAll();
        if (!silent) {
            showToast(state.role === 'admin'
                ? 'Đã chuyển sang Không gian Quản trị viên (Admin).'
                : 'Đã chuyển sang Không gian Độc giả.');
        }
    }

    function setReaderTab(tab) {
        state.readerTab = tab;
        document.querySelectorAll('[data-reader-tab]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-reader-tab') === tab);
        });
        document.getElementById('reader-search-panel').hidden = tab !== 'explore';
        ['explore', 'shelf', 'loans', 'account'].forEach(function (name) {
            document.getElementById('reader-view-' + name).hidden = name !== tab;
        });
        renderReader();
    }

    function setAdminTab(tab) {
        state.adminTab = tab;
        document.querySelectorAll('[data-admin-tab]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-admin-tab') === tab);
        });
        ['overview', 'inventory', 'desk', 'members'].forEach(function (name) {
            document.getElementById('admin-view-' + name).hidden = name !== tab;
        });
        closeSidebar();
        renderAdmin();
    }

    function closeSidebar() {
        document.getElementById('admin-sidebar').classList.remove('is-open');
        document.getElementById('sidebar-backdrop').hidden = true;
    }

    /* =========================================================
       READER RENDERING & ACTIONS
       ========================================================= */
    function renderBookCardHtml(book) {
        var st = bookStatusForReader(book);
        var primaryLabel = book.available > 0 ? 'Mượn sách' : (book.reserved ? 'Đã đặt trước' : 'Đăng ký chờ');
        var primaryDisabled = (st.key === 'borrowed' && book.available === 0) || book.reserved ? '' : '';
        return (
            '<article class="book-card">' +
                coverMarkup(book) +
                '<div class="book-card-body">' +
                    '<div class="book-card-top">' +
                        '<span class="status-pill ' + st.cls + '">' + escapeHtml(st.label) + '</span>' +
                        '<span class="book-rating tabular">★ ' + book.rating.toFixed(1) + '</span>' +
                    '</div>' +
                    '<h3 class="book-card-title">' + escapeHtml(book.title) + '</h3>' +
                    '<p class="book-card-author">' + escapeHtml(book.author) + ' · ' + escapeHtml(book.language) + '</p>' +
                    '<div class="book-card-actions">' +
                        '<button type="button" class="btn-warm-ghost" data-open-book="' + book.id + '">Chi tiết</button>' +
                        '<button type="button" class="btn-warm-primary" data-quick-borrow="' + book.id + '"' + primaryDisabled + '>' + escapeHtml(primaryLabel) + '</button>' +
                    '</div>' +
                '</div>' +
            '</article>'
        );
    }

    function renderReader() {
        var q = document.getElementById('reader-q').value.trim().toLowerCase();
        var cat = document.getElementById('reader-filter-cat').value;
        var stFilter = document.getElementById('reader-filter-status').value;
        var lang = document.getElementById('reader-filter-lang').value;

        var filtered = state.books.filter(function (book) {
            if (q && !(book.title.toLowerCase().includes(q) || book.author.toLowerCase().includes(q) || book.category.toLowerCase().includes(q))) {
                return false;
            }
            if (cat !== 'all' && book.category !== cat) return false;
            if (lang !== 'all' && book.language !== lang) return false;
            if (stFilter !== 'all' && bookStatusForReader(book).key !== stFilter) return false;
            return true;
        });

        document.getElementById('reader-explore-count').textContent = filtered.length + ' đầu sách';
        var grid = document.getElementById('reader-book-grid');
        var emptyExplore = document.getElementById('reader-explore-empty');
        grid.innerHTML = filtered.map(renderBookCardHtml).join('');
        grid.hidden = filtered.length === 0;
        emptyExplore.hidden = filtered.length > 0;

        // Shelf tab
        var shelfBooks = state.books.filter(function (b) { return b.saved || b.reserved; });
        document.getElementById('badge-shelf').textContent = String(shelfBooks.length);
        var shelfGrid = document.getElementById('reader-shelf-grid');
        shelfGrid.innerHTML = shelfBooks.map(renderBookCardHtml).join('');
        shelfGrid.hidden = shelfBooks.length === 0;
        document.getElementById('reader-shelf-empty').hidden = shelfBooks.length > 0;

        // Active Loans & History
        var myActive = state.loans.filter(function (l) {
            return l.memberCode === state.currentReaderId && l.status === 'borrowed';
        });
        var myHistory = state.loans.filter(function (l) {
            return l.memberCode === state.currentReaderId && l.status === 'returned';
        });

        document.getElementById('badge-reader-loans').textContent = String(myActive.length);

        var myOnTime = [];
        var myOverdue = [];
        var totalFine = 0;

        myActive.forEach(function (loan) {
            var diff = diffDaysFromToday(loan.dueDate);
            if (diff < 0) {
                var overdueDays = Math.abs(diff);
                totalFine += overdueDays * DAILY_FINE;
                myOverdue.push({ loan: loan, overdueDays: overdueDays, fine: overdueDays * DAILY_FINE });
            } else {
                myOnTime.push({ loan: loan, diff: diff });
            }
        });

        function renderLoanCoverThumb(book) {
            if (!book) {
                return '<div class="loan-cover-thumb cover-tone-1"></div>';
            }
            var tone = COVER_TONES[book.category] || 'cover-tone-1';
            return (
                '<div class="loan-cover-thumb ' + tone + '" data-open-book="' + book.id + '" title="Xem chi tiết ' + escapeHtml(book.title) + '">' +
                    '<span class="loan-cover-cat">' + escapeHtml(book.category) + '</span>' +
                    '<strong class="loan-cover-title">' + escapeHtml(book.title) + '</strong>' +
                '</div>'
            );
        }

        function renderMiniCoverThumb(book) {
            if (!book) {
                return '<div class="loan-cover-mini cover-tone-1"></div>';
            }
            var tone = COVER_TONES[book.category] || 'cover-tone-1';
            return (
                '<div class="loan-cover-mini ' + tone + '" data-open-book="' + book.id + '" title="Xem chi tiết ' + escapeHtml(book.title) + '">' +
                    '<span>' + escapeHtml(book.title) + '</span>' +
                '</div>'
            );
        }

        document.getElementById('reader-ontime-count').textContent = myOnTime.length + ' cuốn đúng hạn';
        var loansWrap = document.getElementById('reader-active-loans');
        loansWrap.innerHTML = myOnTime.map(function (entry) {
            var loan = entry.loan;
            var diff = entry.diff;
            var book = findBook(loan.bookId);
            var badgeHtml = diff === 0
                ? '<span class="status-pill is-warn loan-countdown">Hôm nay hết hạn</span>'
                : '<span class="status-pill is-ok loan-countdown tabular">Còn ' + diff + ' ngày</span>';

            return (
                '<article class="warm-card reader-loan-card">' +
                    '<div class="loan-main-info">' +
                        renderLoanCoverThumb(book) +
                        '<div>' +
                            '<h3 class="book-card-title">' + escapeHtml(book ? book.title : 'Đầu sách') + '</h3>' +
                            '<p class="warm-muted">' + escapeHtml(book ? book.author : '') + '</p>' +
                            '<p class="warm-muted tabular">Mã phiếu: <span class="mono">' + escapeHtml(loan.id) + '</span> · Mượn: ' + formatDateVi(loan.loanDate) + ' · Hạn trả: <strong>' + formatDateVi(loan.dueDate) + '</strong></p>' +
                        '</div>' +
                    '</div>' +
                    '<div class="proto-controls">' +
                        badgeHtml +
                        '<button type="button" class="btn-warm-primary" data-renew-loan="' + escapeHtml(loan.id) + '">Gia hạn nhanh (+7 ngày)</button>' +
                    '</div>' +
                '</article>'
            );
        }).join('');

        loansWrap.hidden = myOnTime.length === 0;
        document.getElementById('reader-loans-empty').hidden = myActive.length > 0;

        // Separate Overdue & Fine Section
        var overdueBlock = document.getElementById('reader-overdue-block');
        var overdueWrap = document.getElementById('reader-overdue-loans');
        document.getElementById('reader-overdue-fine-badge').textContent = 'Tổng phạt: ' + formatVnd(totalFine);
        if (myOverdue.length === 0) {
            overdueBlock.hidden = myActive.length === 0;
            overdueWrap.innerHTML = '<div class="empty-box warm-empty"><p>Tuyệt vời — bạn không có sách nào bị quá hạn.</p></div>';
        } else {
            overdueBlock.hidden = false;
            overdueWrap.innerHTML = myOverdue.map(function (entry) {
                var loan = entry.loan;
                var book = findBook(loan.bookId);
                return (
                    '<article class="warm-card reader-loan-card is-overdue">' +
                        '<div class="loan-main-info">' +
                            renderLoanCoverThumb(book) +
                            '<div>' +
                                '<h3 class="book-card-title">' + escapeHtml(book ? book.title : 'Đầu sách') + '</h3>' +
                                '<p class="warm-muted tabular">Mã phiếu: <span class="mono">' + escapeHtml(loan.id) + '</span> · Mượn: ' + formatDateVi(loan.loanDate) + ' · Hạn trả: <strong>' + formatDateVi(loan.dueDate) + '</strong></p>' +
                                '<div class="fine-warning tabular">Phí phạt tạm tính: ' + formatVnd(entry.fine) + ' (5.000 đ/ngày)</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="proto-controls">' +
                            '<span class="status-pill is-danger loan-countdown tabular">Quá hạn ' + entry.overdueDays + ' ngày</span>' +
                            '<button type="button" class="btn-warm-primary" data-renew-loan="' + escapeHtml(loan.id) + '" disabled title="Phiếu quá hạn cần trả trực tiếp tại quầy">Cần trả tại quầy</button>' +
                        '</div>' +
                    '</article>'
                );
            }).join('');
        }

        // Separate Returned History Section
        var histWrap = document.getElementById('reader-loan-history');
        if (myHistory.length === 0) {
            histWrap.innerHTML = '<div class="empty-box warm-empty"><p>Chưa có lịch sử trả sách.</p></div>';
        } else {
            histWrap.innerHTML = myHistory.map(function (loan) {
                var book = findBook(loan.bookId);
                return (
                    '<div class="history-row">' +
                        '<div class="history-main">' +
                            renderMiniCoverThumb(book) +
                            '<div>' +
                                '<strong>' + escapeHtml(book ? book.title : 'Đầu sách') + '</strong>' +
                                '<div class="warm-muted tabular">' + escapeHtml(book ? book.author : '') + ' · <span class="mono">' + escapeHtml(loan.id) + '</span> · Mượn ' + formatDateVi(loan.loanDate) + '</div>' +
                            '</div>' +
                        '</div>' +
                        '<span class="status-pill is-ok tabular">Đã trả ngày ' + formatDateVi(loan.returnDate) + '</span>' +
                    '</div>'
                );
            }).join('');
        }

        // Account info
        var currentMember = findMember(state.currentReaderId) || state.members[0];
        document.getElementById('reader-user-label').textContent = currentMember.name;
        document.getElementById('acc-name').textContent = currentMember.name;
        document.getElementById('acc-active-count').textContent = myActive.length + ' / ' + currentMember.quota + ' cuốn';
        document.getElementById('acc-fine-total').textContent = formatVnd(totalFine);
    }

    function openBookDetail(bookId) {
        var book = findBook(bookId);
        if (!book) return;
        var st = bookStatusForReader(book);
        var tone = COVER_TONES[book.category] || 'cover-tone-1';
        var actionLabel = book.available > 0 ? 'Mượn sách' : (book.reserved ? 'Hủy đăng ký chờ' : 'Đăng ký chờ');

        document.getElementById('book-detail-body').innerHTML =
            '<div class="detail-hero">' +
                '<div class="book-jacket is-static ' + tone + '">' +
                    '<span class="book-jacket-cat">' + escapeHtml(book.category) + '</span>' +
                    '<strong class="book-jacket-title">' + escapeHtml(book.title) + '</strong>' +
                    '<span class="book-jacket-author">' + escapeHtml(book.author) + '</span>' +
                '</div>' +
                '<div>' +
                    '<span class="status-pill ' + st.cls + '">' + escapeHtml(st.label) + '</span>' +
                    '<h2 class="serif-subtitle detail-status-title" id="detail-title">' + escapeHtml(book.title) + '</h2>' +
                    '<p class="warm-muted">Tác giả: <strong>' + escapeHtml(book.author) + '</strong></p>' +
                    '<p class="warm-muted mono detail-isbn">ISBN: ' + escapeHtml(book.isbn) + '</p>' +
                '</div>' +
            '</div>' +
            '<div class="detail-specs">' +
                '<div><span>Số trang</span><strong class="tabular">' + book.pages + ' trang</strong></div>' +
                '<div><span>Đánh giá</span><strong class="tabular">★ ' + book.rating.toFixed(1) + ' (' + book.reviews + ')</strong></div>' +
                '<div><span>Còn lại</span><strong class="tabular">' + book.available + ' / ' + book.total + ' bản</strong></div>' +
            '</div>' +
            '<h3 class="serif-subtitle">Tóm tắt nội dung</h3>' +
            '<p class="detail-summary">' + escapeHtml(book.summary) + '</p>' +
            '<div class="proto-controls">' +
                '<button type="button" class="btn-warm-primary" data-detail-borrow="' + book.id + '">' + escapeHtml(actionLabel) + '</button>' +
                '<button type="button" class="btn-warm-ghost" data-toggle-save="' + book.id + '">' + (book.saved ? 'Bỏ khỏi Kệ sách' : 'Lưu vào Kệ sách') + '</button>' +
            '</div>';

        document.getElementById('book-detail-overlay').hidden = false;
    }

    function closeBookDetail() {
        document.getElementById('book-detail-overlay').hidden = true;
    }

    function handleReaderBorrowOrReserve(bookId) {
        var book = findBook(bookId);
        if (!book) return;

        if (book.available <= 0) {
            book.reserved = !book.reserved;
            showToast(book.reserved
                ? 'Đã đăng ký chờ cuốn "' + book.title + '". Hệ thống sẽ thông báo khi có bản trả.'
                : 'Đã hủy đăng ký chờ cuốn "' + book.title + '".', 'warn');
            renderAll();
            if (!document.getElementById('book-detail-overlay').hidden) openBookDetail(bookId);
            return;
        }

        var member = findMember(state.currentReaderId);
        if (!member || member.status === 'locked') {
            showToast('Thẻ độc giả hiện đang bị khóa, vui lòng liên hệ thủ thư.', 'error');
            return;
        }

        var activeLoans = state.loans.filter(function (l) {
            return l.memberCode === state.currentReaderId && l.status === 'borrowed';
        });
        if (activeLoans.length >= member.quota) {
            showToast('Bạn đã đạt hạn mức tối đa ' + member.quota + ' cuốn đang mượn.', 'warn');
            return;
        }
        var dup = activeLoans.some(function (l) { return l.bookId === book.id; });
        if (dup) {
            showToast('Bạn đang giữ 1 bản của đầu sách này rồi.', 'warn');
            return;
        }

        book.available -= 1;
        book.reserved = false;
        var loanCode = 'PM-20261218-' + String(state.loans.length + 1).padStart(2, '0');
        state.loans.unshift({
            id: loanCode,
            bookId: book.id,
            memberCode: state.currentReaderId,
            loanDate: '2026-12-18',
            dueDate: addDays('2026-12-18', 14),
            returnDate: null,
            status: 'borrowed'
        });

        showToast('Mượn sách thành công! Hạn trả: ' + formatDateVi(addDays('2026-12-18', 14)) + '.');
        renderAll();
        if (!document.getElementById('book-detail-overlay').hidden) openBookDetail(bookId);
    }

    function handleRenewLoan(loanId) {
        var loan = state.loans.find(function (l) { return l.id === loanId; });
        if (!loan || loan.status !== 'borrowed') return;
        if (diffDaysFromToday(loan.dueDate) < 0) {
            showToast('Phiếu quá hạn không thể gia hạn online, vui lòng trả sách tại quầy.', 'error');
            return;
        }
        loan.dueDate = addDays(loan.dueDate, 7);
        showToast('Gia hạn nhanh thành công! Hạn trả mới: ' + formatDateVi(loan.dueDate) + '.');
        renderAll();
    }

    /* =========================================================
       ADMIN RENDERING & ACTIONS
       ========================================================= */
    function renderAdmin() {
        var totalTitles = state.books.length;
        var totalCopies = state.books.reduce(function (sum, b) { return sum + b.total; }, 0);
        var activeLoans = state.loans.filter(function (l) { return l.status === 'borrowed'; });
        var overdueLoans = activeLoans.filter(function (l) { return diffDaysFromToday(l.dueDate) < 0; });
        var newMembers = state.members.filter(function (m) { return m.isNew; }).length;

        document.getElementById('kpi-total-books').textContent = String(totalTitles);
        document.getElementById('kpi-total-copies').textContent = totalCopies + ' bản in trong kho';
        document.getElementById('kpi-borrowed').textContent = String(activeLoans.length);
        document.getElementById('kpi-overdue').textContent = String(overdueLoans.length);
        document.getElementById('kpi-new-members').textContent = String(newMembers);
        document.getElementById('kpi-total-members').textContent = 'Tổng ' + state.members.length + ' thẻ độc giả';

        // Overview overdue list
        var ovEl = document.getElementById('admin-overview-overdue');
        if (overdueLoans.length === 0) {
            ovEl.innerHTML = '<div class="empty-box cool-empty"><p>Tuyệt vời — không có phiếu quá hạn.</p></div>';
        } else {
            ovEl.innerHTML = '<div class="table-scroll"><table class="admin-table"><thead><tr><th>Độc giả</th><th>Sách</th><th class="num">Trễ</th></tr></thead><tbody>' +
                overdueLoans.map(function (l) {
                    var m = findMember(l.memberCode);
                    var b = findBook(l.bookId);
                    var days = Math.abs(diffDaysFromToday(l.dueDate));
                    return '<tr><td><strong>' + escapeHtml(m ? m.name : l.memberCode) + '</strong><div class="cool-muted mono">' + escapeHtml(l.memberCode) + '</div></td><td>' + escapeHtml(b ? b.title : '') + '</td><td class="num"><span class="status-pill is-danger tabular">' + days + ' ngày</span></td></tr>';
                }).join('') +
                '</tbody></table></div>';
        }

        // Overview low stock
        var lowBooks = state.books.filter(function (b) { return b.available <= 1; });
        var lowEl = document.getElementById('admin-overview-lowstock');
        if (lowBooks.length === 0) {
            lowEl.innerHTML = '<div class="empty-box cool-empty"><p>Tất cả đầu sách đều đủ tồn kho.</p></div>';
        } else {
            lowEl.innerHTML = '<div class="table-scroll"><table class="admin-table"><thead><tr><th>Đầu sách</th><th class="num">Còn / Tổng</th></tr></thead><tbody>' +
                lowBooks.map(function (b) {
                    return '<tr><td><strong>' + escapeHtml(b.title) + '</strong><div class="cool-muted mono">' + escapeHtml(b.isbn) + '</div></td><td class="num tabular"><span class="status-pill ' + (b.available === 0 ? 'is-danger' : 'is-warn') + '">' + b.available + ' / ' + b.total + '</span></td></tr>';
                }).join('') +
                '</tbody></table></div>';
        }

        // Inventory Table
        var invQ = document.getElementById('admin-inv-q').value.trim().toLowerCase();
        var invCat = document.getElementById('admin-inv-cat').value;
        var invBooks = state.books.filter(function (b) {
            if (invQ && !(b.title.toLowerCase().includes(invQ) || b.author.toLowerCase().includes(invQ) || b.isbn.toLowerCase().includes(invQ))) return false;
            if (invCat !== 'all' && b.category !== invCat) return false;
            return true;
        });

        document.getElementById('admin-inv-count').textContent = invBooks.length + ' đầu sách';
        var invBody = document.getElementById('admin-inv-tbody');
        invBody.innerHTML = invBooks.map(function (b) {
            if (state.editingBookId === b.id) {
                return (
                    '<tr>' +
                        '<td class="mono">' + escapeHtml(b.isbn) + '</td>' +
                        '<td><input type="text" class="inline-title-input" id="edit-title-' + b.id + '" value="' + escapeHtml(b.title) + '"></td>' +
                        '<td>' + escapeHtml(b.category) + '</td>' +
                        '<td class="num tabular">' +
                            '<input type="number" class="inline-edit-input" id="edit-avail-' + b.id + '" min="0" max="500" value="' + b.available + '"> / ' +
                            '<input type="number" class="inline-edit-input" id="edit-total-' + b.id + '" min="1" max="500" value="' + b.total + '">' +
                        '</td>' +
                        '<td><span class="status-pill is-warn">Đang sửa</span></td>' +
                        '<td class="num">' +
                            '<button type="button" class="btn-indigo btn-xs" data-save-inline="' + b.id + '">Lưu</button> ' +
                            '<button type="button" class="btn-cool-outline btn-xs" data-cancel-inline>Hủy</button>' +
                        '</td>' +
                    '</tr>'
                );
            }
            var stPill = b.available > 0
                ? '<span class="status-pill is-ok">Sẵn sàng</span>'
                : '<span class="status-pill is-danger">Hết bản</span>';
            return (
                '<tr>' +
                    '<td class="mono">' + escapeHtml(b.isbn) + '</td>' +
                    '<td><strong>' + escapeHtml(b.title) + '</strong><div class="cool-muted">' + escapeHtml(b.author) + '</div></td>' +
                    '<td>' + escapeHtml(b.category) + '</td>' +
                    '<td class="num tabular"><strong>' + b.available + '</strong> / ' + b.total + '</td>' +
                    '<td>' + stPill + '</td>' +
                    '<td class="num"><button type="button" class="btn-cool-outline btn-xs" data-start-inline="' + b.id + '">Sửa nhanh</button></td>' +
                '</tr>'
            );
        }).join('');
        document.getElementById('admin-inv-empty').hidden = invBooks.length > 0;

        // Quick Desk Loans
        document.getElementById('admin-desk-count').textContent = activeLoans.length + ' phiếu đang mở';
        var deskBody = document.getElementById('admin-desk-tbody');
        deskBody.innerHTML = activeLoans.map(function (l) {
            var m = findMember(l.memberCode);
            var b = findBook(l.bookId);
            var diff = diffDaysFromToday(l.dueDate);
            var overdueDays = diff < 0 ? Math.abs(diff) : 0;
            var statusHtml = overdueDays > 0
                ? '<span class="status-pill is-danger tabular">Quá hạn ' + overdueDays + ' ngày (' + formatVnd(overdueDays * DAILY_FINE) + ')</span>'
                : '<span class="status-pill is-ok tabular">Còn ' + diff + ' ngày</span>';
            return (
                '<tr>' +
                    '<td class="mono">' + escapeHtml(l.id) + '</td>' +
                    '<td><strong>' + escapeHtml(m ? m.name : l.memberCode) + '</strong><div class="cool-muted mono">' + escapeHtml(l.memberCode) + '</div></td>' +
                    '<td>' + escapeHtml(b ? b.title : '') + '<div class="cool-muted mono">' + escapeHtml(b ? b.isbn : '') + '</div></td>' +
                    '<td class="tabular">' + formatDateVi(l.dueDate) + '</td>' +
                    '<td>' + statusHtml + '</td>' +
                    '<td class="num"><button type="button" class="btn-emerald btn-xs" data-desk-quick-return="' + escapeHtml(l.id) + '">Trả ngay</button></td>' +
                '</tr>'
            );
        }).join('');
        document.getElementById('admin-desk-empty').hidden = activeLoans.length > 0;

        // Members Table
        var memQ = document.getElementById('admin-member-q').value.trim().toLowerCase();
        var memStatus = document.getElementById('admin-member-status').value;
        var filteredMembers = state.members.filter(function (m) {
            if (memQ && !(m.code.toLowerCase().includes(memQ) || m.name.toLowerCase().includes(memQ) || m.email.toLowerCase().includes(memQ))) return false;
            if (memStatus !== 'all' && m.status !== memStatus) return false;
            return true;
        });

        document.getElementById('admin-member-count').textContent = filteredMembers.length + ' thành viên';
        var memBody = document.getElementById('admin-members-tbody');
        memBody.innerHTML = filteredMembers.map(function (m) {
            var holding = state.loans.filter(function (l) {
                return l.memberCode === m.code && l.status === 'borrowed';
            }).length;
            var isLocked = m.status === 'locked';
            return (
                '<tr>' +
                    '<td class="mono">' + escapeHtml(m.code) + '</td>' +
                    '<td><strong>' + escapeHtml(m.name) + '</strong><div class="cool-muted">' + escapeHtml(m.email) + '</div></td>' +
                    '<td class="num tabular">' + m.quota + ' cuốn</td>' +
                    '<td class="num tabular"><strong>' + holding + '</strong> / ' + m.quota + '</td>' +
                    '<td>' + (isLocked ? '<span class="status-pill is-danger">Đã khóa</span>' : '<span class="status-pill is-ok">Hoạt động</span>') + '</td>' +
                    '<td class="num"><button type="button" class="' + (isLocked ? 'btn-emerald' : 'btn-cool-outline') + ' btn-xs" data-toggle-member="' + escapeHtml(m.code) + '">' + (isLocked ? 'Mở khóa' : 'Khóa thẻ') + '</button></td>' +
                '</tr>'
            );
        }).join('');
        document.getElementById('admin-members-empty').hidden = filteredMembers.length > 0;
    }

    function exportInventoryCsv() {
        var csvSafe = function (val) {
            var s = String(val == null ? '' : val);
            if (s && /^[=+\-@\t\r]/.test(s)) s = "'" + s;
            return '"' + s.replace(/"/g, '""') + '"';
        };
        var rows = [['ISBN', 'Ten sach', 'Tac gia', 'The loai', 'Ngon ngu', 'Con lai', 'Tong so ban']];
        state.books.forEach(function (b) {
            rows.push([b.isbn, b.title, b.author, b.category, b.language, b.available, b.total]);
        });
        var csvText = '\uFEFF' + rows.map(function (r) { return r.map(csvSafe).join(','); }).join('\r\n');
        var blob = new Blob([csvText], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'kho-sach-thu-vien-mini.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        showToast('Đã xuất file CSV danh mục kho sách (' + state.books.length + ' đầu sách).');
    }

    function cleanIsbn(raw) {
        return String(raw || '').replace(/[^0-9Xx]/g, '').toUpperCase();
    }

    function handleDeskTransaction(mode) {
        var isbnInput = document.getElementById('desk-isbn');
        var memInput = document.getElementById('desk-member');
        var isbnClean = cleanIsbn(isbnInput.value);
        var memCode = memInput.value.trim();

        var book = state.books.find(function (b) { return cleanIsbn(b.isbn) === isbnClean; });
        var member = findMember(memCode);

        if (!book) {
            showToast('Không tìm thấy đầu sách với mã ISBN đã nhập.', 'error');
            isbnInput.focus();
            return;
        }
        if (!member) {
            showToast('Không tìm thấy độc giả với mã thẻ "' + memCode + '".', 'error');
            memInput.focus();
            return;
        }

        if (mode === 'return') {
            var activeLoan = state.loans.find(function (l) {
                return l.status === 'borrowed' && l.bookId === book.id && l.memberCode === member.code;
            });
            if (!activeLoan) {
                showToast('Độc giả này không có phiếu đang mượn cuốn "' + book.title + '".', 'warn');
                return;
            }
            returnLoanById(activeLoan.id);
            isbnInput.value = '';
            return;
        }

        if (member.status === 'locked') {
            showToast('Thẻ độc giả "' + member.name + '" đang bị khóa.', 'error');
            return;
        }
        var holdingCount = state.loans.filter(function (l) {
            return l.status === 'borrowed' && l.memberCode === member.code;
        }).length;
        if (holdingCount >= member.quota) {
            showToast('Độc giả đã đạt hạn mức tối đa ' + member.quota + ' cuốn.', 'warn');
            return;
        }
        if (book.available <= 0) {
            showToast('Đầu sách "' + book.title + '" hiện đã hết bản khả dụng.', 'error');
            return;
        }
        var dup = state.loans.some(function (l) {
            return l.status === 'borrowed' && l.bookId === book.id && l.memberCode === member.code;
        });
        if (dup) {
            showToast('Độc giả đang mượn cuốn này và chưa trả.', 'warn');
            return;
        }

        book.available -= 1;
        state.loans.unshift({
            id: 'PM-20261218-' + String(state.loans.length + 1).padStart(2, '0'),
            bookId: book.id,
            memberCode: member.code,
            loanDate: '2026-12-18',
            dueDate: addDays('2026-12-18', 14),
            returnDate: null,
            status: 'borrowed'
        });
        showToast('Quầy nhanh: Đã xuất mượn "' + book.title + '" cho ' + member.name + '.');
        isbnInput.value = '';
        renderAll();
    }

    function returnLoanById(loanId) {
        var loan = state.loans.find(function (l) { return l.id === loanId && l.status === 'borrowed'; });
        if (!loan) return;
        var book = findBook(loan.bookId);
        if (book && book.available < book.total) {
            book.available += 1;
        }
        loan.status = 'returned';
        loan.returnDate = '2026-12-18';
        var diff = diffDaysFromToday(loan.dueDate);
        var fine = diff < 0 ? Math.abs(diff) * DAILY_FINE : 0;
        showToast(fine > 0
            ? 'Đã ghi nhận trả sách. Thu phí trễ hạn: ' + formatVnd(fine) + '.'
            : 'Đã ghi nhận trả sách đúng hạn.', fine > 0 ? 'warn' : 'ok');
        renderAll();
    }

    function renderAll() {
        renderReader();
        renderAdmin();
    }

    /* =========================================================
       EVENT BINDINGS
       ========================================================= */
    document.addEventListener('DOMContentLoaded', function () {
        populateCategorySelects();
        renderAll();

        // Role switcher
        document.querySelectorAll('[data-switch-role]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchRole(btn.getAttribute('data-switch-role'));
            });
        });

        // Reader tabs & filters
        document.querySelectorAll('[data-reader-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setReaderTab(btn.getAttribute('data-reader-tab'));
            });
        });

        ['reader-q', 'reader-filter-cat', 'reader-filter-status', 'reader-filter-lang'].forEach(function (id) {
            document.getElementById(id).addEventListener('input', renderReader);
            document.getElementById(id).addEventListener('change', renderReader);
        });

        function resetReaderFilters() {
            document.getElementById('reader-q').value = '';
            document.getElementById('reader-filter-cat').value = 'all';
            document.getElementById('reader-filter-status').value = 'all';
            document.getElementById('reader-filter-lang').value = 'all';
            renderReader();
        }
        document.getElementById('reader-reset-filters').addEventListener('click', resetReaderFilters);
        document.getElementById('btn-empty-reset').addEventListener('click', resetReaderFilters);

        // Reader clicks (delegated)
        document.getElementById('reader-shell').addEventListener('click', function (e) {
            var openBtn = e.target.closest('[data-open-book]');
            if (openBtn) {
                openBookDetail(Number(openBtn.getAttribute('data-open-book')));
                return;
            }
            var borrowBtn = e.target.closest('[data-quick-borrow]');
            if (borrowBtn) {
                handleReaderBorrowOrReserve(Number(borrowBtn.getAttribute('data-quick-borrow')));
                return;
            }
            var renewBtn = e.target.closest('[data-renew-loan]');
            if (renewBtn) {
                handleRenewLoan(renewBtn.getAttribute('data-renew-loan'));
                return;
            }
            var jumpBtn = e.target.closest('[data-jump-reader]');
            if (jumpBtn) {
                setReaderTab(jumpBtn.getAttribute('data-jump-reader'));
            }
        });

        // Book detail modal/drawer events
        document.getElementById('btn-close-detail').addEventListener('click', closeBookDetail);
        document.getElementById('book-detail-overlay').addEventListener('click', function (e) {
            if (e.target === this) closeBookDetail();
        });
        document.getElementById('book-detail-body').addEventListener('click', function (e) {
            var borrowBtn = e.target.closest('[data-detail-borrow]');
            if (borrowBtn) {
                handleReaderBorrowOrReserve(Number(borrowBtn.getAttribute('data-detail-borrow')));
                return;
            }
            var saveBtn = e.target.closest('[data-toggle-save]');
            if (saveBtn) {
                var id = Number(saveBtn.getAttribute('data-toggle-save'));
                var book = findBook(id);
                if (book) {
                    book.saved = !book.saved;
                    showToast(book.saved ? 'Đã lưu "' + book.title + '" vào Kệ sách của tôi.' : 'Đã bỏ "' + book.title + '" khỏi Kệ sách.');
                    renderAll();
                    openBookDetail(id);
                }
            }
        });

        // Admin navigation & mobile drawer
        document.querySelectorAll('[data-admin-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setAdminTab(btn.getAttribute('data-admin-tab'));
            });
        });

        document.getElementById('btn-mobile-sidebar').addEventListener('click', function () {
            var sb = document.getElementById('admin-sidebar');
            var bd = document.getElementById('sidebar-backdrop');
            var open = !sb.classList.contains('is-open');
            sb.classList.toggle('is-open', open);
            bd.hidden = !open;
        });
        document.getElementById('sidebar-backdrop').addEventListener('click', closeSidebar);

        // Admin filters
        ['admin-inv-q', 'admin-inv-cat', 'admin-member-q', 'admin-member-status'].forEach(function (id) {
            document.getElementById(id).addEventListener('input', renderAdmin);
            document.getElementById(id).addEventListener('change', renderAdmin);
        });

        // Admin delegated actions
        document.getElementById('admin-shell').addEventListener('click', function (e) {
            var jump = e.target.closest('[data-jump-admin]');
            if (jump) {
                setAdminTab(jump.getAttribute('data-jump-admin'));
                return;
            }
            var startEdit = e.target.closest('[data-start-inline]');
            if (startEdit) {
                state.editingBookId = Number(startEdit.getAttribute('data-start-inline'));
                renderAdmin();
                return;
            }
            if (e.target.closest('[data-cancel-inline]')) {
                state.editingBookId = null;
                renderAdmin();
                return;
            }
            var saveInline = e.target.closest('[data-save-inline]');
            if (saveInline) {
                var bid = Number(saveInline.getAttribute('data-save-inline'));
                var book = findBook(bid);
                if (!book) return;
                var newTitle = document.getElementById('edit-title-' + bid).value.trim();
                var newAvail = parseInt(document.getElementById('edit-avail-' + bid).value, 10);
                var newTotal = parseInt(document.getElementById('edit-total-' + bid).value, 10);
                if (!newTitle || isNaN(newAvail) || isNaN(newTotal) || newTotal < 1 || newAvail < 0 || newAvail > newTotal) {
                    showToast('Số lượng còn lại phải từ 0 đến tổng số bản (>= 1).', 'error');
                    return;
                }
                book.title = newTitle;
                book.available = newAvail;
                book.total = newTotal;
                state.editingBookId = null;
                showToast('Đã cập nhật nhanh đầu sách "' + book.title + '".');
                renderAll();
                return;
            }
            var quickRet = e.target.closest('[data-desk-quick-return]');
            if (quickRet) {
                returnLoanById(quickRet.getAttribute('data-desk-quick-return'));
                return;
            }
            var toggleMem = e.target.closest('[data-toggle-member]');
            if (toggleMem) {
                var code = toggleMem.getAttribute('data-toggle-member');
                var mem = findMember(code);
                if (mem) {
                    mem.status = mem.status === 'active' ? 'locked' : 'active';
                    showToast(mem.status === 'locked'
                        ? 'Đã khóa thẻ độc giả ' + mem.name + '.'
                        : 'Đã mở khóa thẻ độc giả ' + mem.name + '.', mem.status === 'locked' ? 'warn' : 'ok');
                    renderAll();
                }
            }
        });

        // Quick Desk borrow/return + hint chips
        document.getElementById('admin-desk-form').addEventListener('submit', function (e) {
            e.preventDefault();
            handleDeskTransaction('borrow');
        });
        document.getElementById('btn-desk-return').addEventListener('click', function () {
            handleDeskTransaction('return');
        });
        document.querySelectorAll('[data-fill-isbn]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                document.getElementById('desk-isbn').value = chip.getAttribute('data-fill-isbn');
            });
        });
        document.querySelectorAll('[data-fill-member]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                document.getElementById('desk-member').value = chip.getAttribute('data-fill-member');
            });
        });

        // Admin "+ Thêm sách" slide-over drawer + CSV export
        function openAddDrawer() {
            document.getElementById('admin-add-overlay').hidden = false;
            document.getElementById('add-title').focus();
        }
        function closeAddDrawer() {
            document.getElementById('admin-add-overlay').hidden = true;
        }
        document.getElementById('btn-open-add-drawer').addEventListener('click', openAddDrawer);
        document.getElementById('btn-overview-add').addEventListener('click', function () {
            setAdminTab('inventory');
            openAddDrawer();
        });
        document.getElementById('btn-close-add').addEventListener('click', closeAddDrawer);
        document.getElementById('btn-cancel-add').addEventListener('click', closeAddDrawer);
        document.getElementById('admin-add-overlay').addEventListener('click', function (e) {
            if (e.target === this) closeAddDrawer();
        });
        document.getElementById('btn-export-csv').addEventListener('click', exportInventoryCsv);

        document.getElementById('admin-add-form').addEventListener('submit', function (e) {
            e.preventDefault();
            var title = document.getElementById('add-title').value.trim();
            var author = document.getElementById('add-author').value.trim();
            var isbn = document.getElementById('add-isbn').value.trim();
            var pages = parseInt(document.getElementById('add-pages').value, 10) || 200;
            var category = document.getElementById('add-cat').value;
            var language = document.getElementById('add-lang').value;
            var copies = parseInt(document.getElementById('add-copies').value, 10) || 1;
            var summary = document.getElementById('add-summary').value.trim() || 'Đầu sách mới bổ sung vào kho Thư viện Mini Nhóm 6.';

            var dupIsbn = state.books.some(function (b) { return cleanIsbn(b.isbn) === cleanIsbn(isbn); });
            if (dupIsbn) {
                showToast('Mã ISBN này đã tồn tại trong kho sách.', 'error');
                return;
            }
            var nextId = state.books.reduce(function (m, b) { return Math.max(m, b.id); }, 0) + 1;
            state.books.unshift({
                id: nextId,
                isbn: isbn,
                title: title,
                author: author,
                category: category,
                language: language,
                pages: pages,
                rating: 5.0,
                reviews: 1,
                total: copies,
                available: copies,
                reserved: false,
                saved: false,
                summary: summary
            });
            this.reset();
            closeAddDrawer();
            showToast('Đã thêm đầu sách "' + title + '" (' + copies + ' bản) vào kho.');
            renderAll();
        });

        // Role-routed Login modal
        var selectedLoginRole = 'reader';
        function setLoginRole(role) {
            selectedLoginRole = role === 'admin' ? 'admin' : 'reader';
            document.querySelectorAll('[data-login-role]').forEach(function (t) {
                t.classList.toggle('is-active', t.getAttribute('data-login-role') === selectedLoginRole);
            });
            var idLabel = document.getElementById('login-id-label');
            var idInput = document.getElementById('login-identifier');
            var hint = document.getElementById('login-hint');
            var btn = document.getElementById('btn-login-submit');
            if (selectedLoginRole === 'admin') {
                idLabel.textContent = 'Tên đăng nhập thủ thư';
                idInput.value = 'admin@library.local';
                hint.innerHTML = 'Tài khoản mẫu Admin: <span class="mono">admin@library.local</span>';
                btn.textContent = 'Vào Không gian Quản trị viên';
            } else {
                idLabel.textContent = 'Email hoặc Mã thẻ độc giả';
                idInput.value = '225001989@student.edu.vn';
                hint.innerHTML = 'Tài khoản mẫu Độc giả: <span class="mono">225001989@student.edu.vn</span>';
                btn.textContent = 'Vào Không gian Độc giả';
            }
        }
        function openLoginModal() {
            setLoginRole(state.role);
            document.getElementById('login-overlay').hidden = false;
        }
        function closeLoginModal() {
            document.getElementById('login-overlay').hidden = true;
        }
        document.getElementById('btn-open-login').addEventListener('click', openLoginModal);
        document.getElementById('btn-acc-relogin').addEventListener('click', openLoginModal);
        document.getElementById('btn-close-login').addEventListener('click', closeLoginModal);
        document.getElementById('login-overlay').addEventListener('click', function (e) {
            if (e.target === this) closeLoginModal();
        });
        document.querySelectorAll('[data-login-role]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                setLoginRole(tab.getAttribute('data-login-role'));
            });
        });
        document.getElementById('login-form').addEventListener('submit', function (e) {
            e.preventDefault();
            closeLoginModal();
            switchRole(selectedLoginRole, true);
            showToast(selectedLoginRole === 'admin'
                ? 'Đăng nhập Quản trị viên thành công.'
                : 'Chào mừng Nguyễn Minh Hải quay lại Thư viện Mini!');
        });

        // Escape key closes active modal/drawer
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeBookDetail();
                closeAddDrawer();
                closeLoginModal();
                closeSidebar();
            }
        });
    });
})();
