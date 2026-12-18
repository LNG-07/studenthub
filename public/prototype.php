<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Helpers;

Helpers::sendSecurityHeaders();
$cssVer = (int) @filemtime(__DIR__ . '/assets/css/prototype.css');
$jsVer = (int) @filemtime(__DIR__ . '/assets/js/prototype.js');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thư viện Mini — Trải nghiệm Độc giả &amp; Quản trị viên</title>
    <link rel="stylesheet" href="assets/css/prototype.css?v=<?= $cssVer ?>">
</head>
<body class="role-reader">
    <!-- Thanh thương hiệu & chuyển đổi nhanh [Độc giả | Admin] -->
    <header class="proto-bar" id="proto-bar">
        <div class="proto-bar-inner">
            <div class="brand-lockup">
                <button type="button" class="icon-btn mobile-sidebar-btn" id="btn-mobile-sidebar" aria-label="Mở menu quản trị" hidden>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <a href="#explore" class="brand-link" id="brand-home">
                    <span class="brand-emblem" aria-hidden="true">TV</span>
                    <span class="brand-text">
                        <strong>Thư viện Mini</strong>
                        <small>Nhóm 6 · Heritage &amp; Precision</small>
                    </span>
                </a>
            </div>

            <div class="proto-controls">
                <div class="role-switcher" role="group" aria-label="Chuyển đổi nhanh vai trò">
                    <button type="button" class="role-pill is-active" data-switch-role="reader" aria-pressed="true">Độc giả</button>
                    <button type="button" class="role-pill" data-switch-role="admin" aria-pressed="false">Admin</button>
                </div>
                <button type="button" class="btn-outline-subtle" id="btn-open-login">Đăng nhập</button>
                <a href="index.php" class="btn-link-muted" title="Quay lại hệ thống PHP MVC">Bản PHP MVC</a>
            </div>
        </div>
    </header>

    <!-- =========================================================
         1. GIAO DIỆN ĐỘC GIẢ (Warm Editorial · #FAF8F5 / #C86D51)
         ========================================================= -->
    <div id="reader-shell" class="reader-shell">
        <div class="reader-subnav-wrap">
            <div class="reader-container reader-subnav">
                <nav class="reader-tabs" aria-label="Điều hướng độc giả">
                    <button type="button" class="reader-tab is-active" data-reader-tab="explore">Khám phá</button>
                    <button type="button" class="reader-tab" data-reader-tab="shelf">Kệ sách của tôi <span class="tab-badge tabular" id="badge-shelf">2</span></button>
                    <button type="button" class="reader-tab" data-reader-tab="loans">Đang mượn <span class="tab-badge tabular" id="badge-reader-loans">2</span></button>
                    <button type="button" class="reader-tab" data-reader-tab="account">Tài khoản</button>
                </nav>
                <div class="reader-user-pill">
                    <span class="reader-avatar" aria-hidden="true">MH</span>
                    <span id="reader-user-label">Nguyễn Minh Hải</span>
                </div>
            </div>
        </div>

        <main class="reader-container reader-main">
            <!-- Thanh tìm kiếm nhanh + bộ lọc (Thể loại, Trạng thái, Ngôn ngữ) -->
            <section class="reader-search-panel" id="reader-search-panel" aria-label="Tìm kiếm và lọc sách">
                <div class="reader-search-row">
                    <div class="search-input-wrap">
                        <svg class="search-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search" id="reader-q" placeholder="Tìm theo tên sách, tác giả hoặc chủ đề..." autocomplete="off">
                    </div>
                    <select id="reader-filter-cat" aria-label="Lọc theo thể loại">
                        <option value="all">Tất cả thể loại</option>
                    </select>
                    <select id="reader-filter-status" aria-label="Lọc theo trạng thái còn sách">
                        <option value="all">Mọi trạng thái</option>
                        <option value="available">Còn sách</option>
                        <option value="borrowed">Đang mượn</option>
                        <option value="reserved">Đặt trước</option>
                    </select>
                    <select id="reader-filter-lang" aria-label="Lọc theo ngôn ngữ">
                        <option value="all">Mọi ngôn ngữ</option>
                        <option value="Tiếng Việt">Tiếng Việt</option>
                        <option value="Tiếng Anh">Tiếng Anh</option>
                    </select>
                    <button type="button" class="btn-warm-ghost" id="reader-reset-filters">Đặt lại</button>
                </div>
            </section>

            <!-- Tab: Khám phá -->
            <section class="reader-view" id="reader-view-explore">
                <div class="reader-section-head">
                    <div>
                        <h1 class="serif-title">Khám phá tủ sách hôm nay</h1>
                        <p class="warm-muted">Tuyển chọn đầu sách học thuật và kỹ năng tại Thư viện Mini Nhóm 6.</p>
                    </div>
                    <span class="warm-count tabular" id="reader-explore-count">8 đầu sách</span>
                </div>
                <div class="book-grid" id="reader-book-grid"></div>
                <div class="empty-box warm-empty" id="reader-explore-empty" hidden>
                    <h3>Không tìm thấy cuốn sách phù hợp</h3>
                    <p>Thử đổi từ khóa hoặc xóa bớt bộ lọc để xem toàn bộ đầu sách hiện có.</p>
                    <button type="button" class="btn-warm-primary" id="btn-empty-reset">Xem tất cả sách</button>
                </div>
            </section>

            <!-- Tab: Kệ sách của tôi -->
            <section class="reader-view" id="reader-view-shelf" hidden>
                <div class="reader-section-head">
                    <div>
                        <h1 class="serif-title">Kệ sách của tôi</h1>
                        <p class="warm-muted">Những cuốn bạn đã đánh dấu yêu thích hoặc đăng ký chờ mượn.</p>
                    </div>
                </div>
                <div class="book-grid" id="reader-shelf-grid"></div>
                <div class="empty-box warm-empty" id="reader-shelf-empty" hidden>
                    <h3>Kệ sách cá nhân đang trống</h3>
                    <p>Mở chi tiết bất kỳ cuốn sách nào ở mục Khám phá để lưu vào kệ đọc sau.</p>
                    <button type="button" class="btn-warm-primary" data-jump-reader="explore">Khám phá sách ngay</button>
                </div>
            </section>

            <!-- Tab: Đang mượn & Lịch sử -->
            <section class="reader-view" id="reader-view-loans" hidden>
                <div class="reader-section-head">
                    <div>
                        <h1 class="serif-title">Sách đang mượn</h1>
                        <p class="warm-muted">Hiển thị ảnh bìa sách đang giữ, đếm ngược hạn trả và gia hạn nhanh 1 chạm.</p>
                    </div>
                    <span class="warm-count tabular" id="reader-ontime-count">0 cuốn đang giữ</span>
                </div>
                <div id="reader-active-loans" class="loan-cards-stack"></div>
                <div class="empty-box warm-empty" id="reader-loans-empty" hidden>
                    <h3>Bạn chưa mượn cuốn sách nào</h3>
                    <p>Chọn sách còn sẵn ở mục Khám phá và bấm "Mượn sách" để bắt đầu đọc.</p>
                    <button type="button" class="btn-warm-primary" data-jump-reader="explore">Tìm sách muốn đọc</button>
                </div>

                <!-- Ghi riêng ở dưới: Sách quá hạn & Phí phạt -->
                <div class="reader-separate-block" id="reader-overdue-block">
                    <div class="separate-head">
                        <div>
                            <h2 class="serif-subtitle">Ghi riêng: Sách quá hạn &amp; Phí phạt</h2>
                            <p class="warm-muted">Các đầu sách đã quá hạn trả cần mang tới quầy thư viện để hoàn tất (5.000 đ/ngày).</p>
                        </div>
                        <span class="status-pill is-danger tabular" id="reader-overdue-fine-badge">Tổng phạt: 0 đ</span>
                    </div>
                    <div id="reader-overdue-loans" class="loan-cards-stack"></div>
                </div>

                <!-- Ghi riêng ở dưới: Lịch sử đã trả -->
                <div class="reader-separate-block">
                    <div class="separate-head">
                        <div>
                            <h2 class="serif-subtitle">Ghi riêng: Lịch sử đã trả gần đây</h2>
                            <p class="warm-muted">Đối chiếu các đầu sách bạn đã hoàn tất trả lại thư viện.</p>
                        </div>
                    </div>
                    <div id="reader-loan-history" class="history-list"></div>
                </div>
            </section>

            <!-- Tab: Tài khoản -->
            <section class="reader-view" id="reader-view-account" hidden>
                <div class="reader-section-head">
                    <div>
                        <h1 class="serif-title">Tài khoản độc giả</h1>
                        <p class="warm-muted">Thông tin thẻ thư viện và hạn mức mượn hiện tại của bạn.</p>
                    </div>
                </div>
                <div class="reader-account-grid">
                    <article class="warm-card account-card">
                        <div class="account-head">
                            <span class="reader-avatar-lg">MH</span>
                            <div>
                                <h2 class="serif-subtitle" id="acc-name">Nguyễn Minh Hải</h2>
                                <p class="warm-muted">Mã thẻ: <span class="mono">225001989</span> · <span class="status-pill is-ok">Thẻ đang hoạt động</span></p>
                            </div>
                        </div>
                        <dl class="warm-dl">
                            <div><dt>Email sinh viên</dt><dd>225001989@student.edu.vn</dd></div>
                            <div><dt>Hạn mức mượn tối đa</dt><dd class="tabular">5 cuốn cùng lúc</dd></div>
                            <div><dt>Số sách đang giữ</dt><dd class="tabular" id="acc-active-count">2 / 5 cuốn</dd></div>
                            <div><dt>Tổng phí phạt hiện tại</dt><dd class="tabular" id="acc-fine-total">15.000 đ</dd></div>
                        </dl>
                    </article>
                    <article class="warm-card account-card">
                        <h3 class="serif-subtitle">Thao tác phiên</h3>
                        <p class="warm-muted">Bạn có thể chuyển sang màn hình đăng nhập phân luồng để thử đăng nhập với tư cách Quản trị viên hoặc Độc giả khác.</p>
                        <div class="account-actions">
                            <button type="button" class="btn-warm-primary" id="btn-acc-relogin">Mở màn hình Đăng nhập</button>
                            <button type="button" class="btn-warm-ghost" data-switch-role="admin">Xem thử giao diện Admin</button>
                        </div>
                    </article>
                </div>
            </section>
        </main>
    </div>

    <!-- =========================================================
         2. GIAO DIỆN QUẢN TRỊ VIÊN (Crisp Workspace · #F4F6F8 / #111827 / #4F46E5)
         ========================================================= -->
    <div id="admin-shell" class="admin-shell" hidden>
        <div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu quản trị viên">
            <div class="sidebar-section-label">Vận hành thư viện</div>
            <nav class="admin-nav">
                <button type="button" class="admin-nav-item is-active" data-admin-tab="overview">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Tổng quan</span>
                </button>
                <button type="button" class="admin-nav-item" data-admin-tab="inventory">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Quản lý kho sách</span>
                </button>
                <button type="button" class="admin-nav-item" data-admin-tab="desk">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="8" x2="7" y2="16"/><line x1="11" y1="8" x2="11" y2="16"/><line x1="15" y1="8" x2="15" y2="16"/><line x1="18" y1="8" x2="18" y2="16"/></svg>
                    <span>Quầy mượn - trả nhanh</span>
                </button>
                <button type="button" class="admin-nav-item" data-admin-tab="members">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Quản lý độc giả</span>
                </button>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <span class="sidebar-dot" aria-hidden="true"></span>
                    <div>
                        <strong id="admin-user-label">Thủ thư Quản trị</strong>
                        <small>Ca trực hôm nay</small>
                    </div>
                </div>
            </div>
        </aside>

        <main class="admin-main">
            <!-- Admin View 1: Tổng quan -->
            <section class="admin-view" id="admin-view-overview">
                <div class="admin-head">
                    <div>
                        <h1>Tổng quan vận hành</h1>
                        <p class="cool-muted">Chỉ số kho sách và lưu hành thời gian thực.</p>
                    </div>
                    <div class="admin-head-actions">
                        <button type="button" class="btn-indigo-outline" data-jump-admin="desk">Mở quầy quét mã</button>
                        <button type="button" class="btn-indigo" id="btn-overview-add">+ Thêm sách</button>
                    </div>
                </div>

                <div class="admin-kpi-grid">
                    <article class="admin-kpi">
                        <span class="kpi-title">Tổng số đầu sách</span>
                        <strong class="kpi-num tabular" id="kpi-total-books">0</strong>
                        <span class="kpi-meta tabular" id="kpi-total-copies">0 bản in trong kho</span>
                    </article>
                    <article class="admin-kpi">
                        <span class="kpi-title">Sách đang cho mượn</span>
                        <strong class="kpi-num tabular" id="kpi-borrowed">0</strong>
                        <span class="kpi-meta is-ok">Đang lưu hành bình thường</span>
                    </article>
                    <article class="admin-kpi is-alert">
                        <span class="kpi-title">Sách quá hạn</span>
                        <strong class="kpi-num tabular" id="kpi-overdue">0</strong>
                        <span class="kpi-meta">Phạt 5.000 đ/ngày trễ</span>
                    </article>
                    <article class="admin-kpi">
                        <span class="kpi-title">Thành viên mới</span>
                        <strong class="kpi-num tabular" id="kpi-new-members">0</strong>
                        <span class="kpi-meta tabular" id="kpi-total-members">Tổng 0 thẻ độc giả</span>
                    </article>
                </div>

                <div class="admin-two-col">
                    <section class="admin-card">
                        <div class="admin-card-head">
                            <h2>Cảnh báo quá hạn cần xử lý</h2>
                            <button type="button" class="link-indigo" data-jump-admin="desk">Đi tới quầy trả &rarr;</button>
                        </div>
                        <div id="admin-overview-overdue"></div>
                    </section>
                    <section class="admin-card">
                        <div class="admin-card-head">
                            <h2>Đầu sách sắp hết bản khả dụng</h2>
                            <button type="button" class="link-indigo" data-jump-admin="inventory">Xem kho sách &rarr;</button>
                        </div>
                        <div id="admin-overview-lowstock"></div>
                    </section>
                </div>
            </section>

            <!-- Admin View 2: Quản lý kho sách -->
            <section class="admin-view" id="admin-view-inventory" hidden>
                <div class="admin-head">
                    <div>
                        <h1>Quản lý kho sách</h1>
                        <p class="cool-muted">Tìm kiếm, sửa nhanh tồn kho tại chỗ, thêm đầu sách mới và xuất dữ liệu CSV.</p>
                    </div>
                    <div class="admin-head-actions">
                        <button type="button" class="btn-cool-outline" id="btn-export-csv">Xuất CSV</button>
                        <button type="button" class="btn-indigo" id="btn-open-add-drawer">+ Thêm sách</button>
                    </div>
                </div>

                <section class="admin-card">
                    <div class="admin-toolbar">
                        <input type="search" id="admin-inv-q" placeholder="Tìm theo tên sách, tác giả hoặc mã ISBN...">
                        <select id="admin-inv-cat" aria-label="Lọc thể loại kho">
                            <option value="all">Tất cả thể loại</option>
                        </select>
                        <span class="cool-muted tabular" id="admin-inv-count">0 đầu sách</span>
                    </div>

                    <div class="table-scroll">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Mã ISBN</th>
                                    <th>Đầu sách &amp; Tác giả</th>
                                    <th>Thể loại</th>
                                    <th class="num">Còn / Tổng</th>
                                    <th>Trạng thái</th>
                                    <th class="num">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="admin-inv-tbody"></tbody>
                        </table>
                    </div>
                    <div class="empty-box cool-empty" id="admin-inv-empty" hidden>
                        <h3>Không có đầu sách khớp bộ lọc</h3>
                        <p>Thử xóa từ khóa tìm kiếm hoặc bấm "+ Thêm sách" để bổ sung đầu sách mới.</p>
                    </div>
                </section>
            </section>

            <!-- Admin View 3: Quầy mượn - trả nhanh -->
            <section class="admin-view" id="admin-view-desk" hidden>
                <div class="admin-head">
                    <div>
                        <h1>Quầy mượn - trả nhanh</h1>
                        <p class="cool-muted">Quét hoặc nhập mã ISBN sách và mã thẻ độc giả để xác nhận giao dịch tức thì.</p>
                    </div>
                </div>

                <section class="admin-card desk-card">
                    <form id="admin-desk-form" class="desk-grid">
                        <div class="field-group">
                            <label for="desk-isbn">Mã sách / ISBN (quét mã vạch)</label>
                            <input type="text" id="desk-isbn" class="mono" placeholder="VD: 978-604-001-101-1" required>
                        </div>
                        <div class="field-group">
                            <label for="desk-member">Mã thành viên / MSSV</label>
                            <input type="text" id="desk-member" class="mono" placeholder="VD: 225002005" required>
                        </div>
                        <div class="desk-actions">
                            <button type="submit" class="btn-indigo" data-desk-mode="borrow">Xác nhận mượn ngay</button>
                            <button type="button" class="btn-emerald" id="btn-desk-return">Xác nhận trả ngay</button>
                        </div>
                    </form>
                    <div class="desk-hints">
                        <span class="cool-muted">Mã thử nhanh:</span>
                        <button type="button" class="hint-chip mono" data-fill-isbn="978-604-001-101-1">ISBN: 978-604-001-101-1</button>
                        <button type="button" class="hint-chip mono" data-fill-isbn="978-604-002-201-8">ISBN: 978-604-002-201-8</button>
                        <button type="button" class="hint-chip mono" data-fill-member="225002005">MSSV: 225002005</button>
                        <button type="button" class="hint-chip mono" data-fill-member="225001989">MSSV: 225001989</button>
                    </div>
                </section>

                <section class="admin-card">
                    <div class="admin-card-head">
                        <h2>Danh sách cảnh báo quá hạn &amp; đang mượn</h2>
                        <span class="cool-muted tabular" id="admin-desk-count">0 phiếu</span>
                    </div>
                    <div class="table-scroll">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Mã phiếu</th>
                                    <th>Độc giả</th>
                                    <th>Sách (ISBN)</th>
                                    <th>Hạn trả</th>
                                    <th>Tình trạng</th>
                                    <th class="num">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="admin-desk-tbody"></tbody>
                        </table>
                    </div>
                    <div class="empty-box cool-empty" id="admin-desk-empty" hidden>
                        <h3>Không có phiếu mượn nào đang mở</h3>
                        <p>Quét mã sách và mã thành viên ở trên để tạo giao dịch mượn sách mới.</p>
                    </div>
                </section>
            </section>

            <!-- Admin View 4: Quản lý độc giả -->
            <section class="admin-view" id="admin-view-members" hidden>
                <div class="admin-head">
                    <div>
                        <h1>Quản lý độc giả</h1>
                        <p class="cool-muted">Theo dõi hạn mức mượn, số sách đang giữ và khóa/mở tài khoản tức thì.</p>
                    </div>
                </div>

                <section class="admin-card">
                    <div class="admin-toolbar">
                        <input type="search" id="admin-member-q" placeholder="Tìm theo mã thẻ, họ tên hoặc email...">
                        <select id="admin-member-status" aria-label="Lọc trạng thái thẻ">
                            <option value="all">Tất cả trạng thái</option>
                            <option value="active">Đang hoạt động</option>
                            <option value="locked">Đã khóa</option>
                        </select>
                        <span class="cool-muted tabular" id="admin-member-count">0 thành viên</span>
                    </div>

                    <div class="table-scroll">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Mã thẻ</th>
                                    <th>Họ tên &amp; Email</th>
                                    <th class="num">Hạn mức</th>
                                    <th class="num">Đang giữ</th>
                                    <th>Trạng thái</th>
                                    <th class="num">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="admin-members-tbody"></tbody>
                        </table>
                    </div>
                    <div class="empty-box cool-empty" id="admin-members-empty" hidden>
                        <h3>Không tìm thấy thành viên phù hợp</h3>
                        <p>Thử điều chỉnh từ khóa tìm kiếm hoặc trạng thái lọc.</p>
                    </div>
                </section>
            </section>
        </main>
    </div>

    <!-- =========================================================
         3. MODAL / NGĂN KÉO CHI TIẾT SÁCH (ĐỘC GIẢ)
         ========================================================= -->
    <div class="drawer-overlay" id="book-detail-overlay" hidden>
        <div class="drawer-panel reader-drawer" role="dialog" aria-modal="true" aria-labelledby="detail-title">
            <button type="button" class="drawer-close" id="btn-close-detail" aria-label="Đóng chi tiết">&times;</button>
            <div id="book-detail-body"></div>
        </div>
    </div>

    <!-- =========================================================
         4. FORM TRƯỢT TỪ BÊN PHẢI: + THÊM SÁCH (ADMIN)
         ========================================================= -->
    <div class="drawer-overlay" id="admin-add-overlay" hidden>
        <div class="drawer-panel admin-drawer" role="dialog" aria-modal="true" aria-labelledby="add-book-title">
            <div class="drawer-header">
                <h2 id="add-book-title">Thêm đầu sách vào kho</h2>
                <button type="button" class="drawer-close-inline" id="btn-close-add" aria-label="Đóng form">&times;</button>
            </div>
            <form id="admin-add-form" class="drawer-form">
                <div class="field-group">
                    <label for="add-title">Tên đầu sách *</label>
                    <input type="text" id="add-title" required placeholder="VD: Thiết kế hệ thống dữ liệu lớn">
                </div>
                <div class="field-group">
                    <label for="add-author">Tác giả *</label>
                    <input type="text" id="add-author" required placeholder="VD: Martin Kleppmann">
                </div>
                <div class="two-fields">
                    <div class="field-group">
                        <label for="add-isbn">Mã ISBN *</label>
                        <input type="text" id="add-isbn" class="mono" required placeholder="978-604-...">
                    </div>
                    <div class="field-group">
                        <label for="add-pages">Số trang *</label>
                        <input type="number" id="add-pages" min="10" max="3000" value="280" required>
                    </div>
                </div>
                <div class="two-fields">
                    <div class="field-group">
                        <label for="add-cat">Thể loại *</label>
                        <select id="add-cat" required></select>
                    </div>
                    <div class="field-group">
                        <label for="add-lang">Ngôn ngữ *</label>
                        <select id="add-lang" required>
                            <option value="Tiếng Việt">Tiếng Việt</option>
                            <option value="Tiếng Anh">Tiếng Anh</option>
                        </select>
                    </div>
                </div>
                <div class="field-group">
                    <label for="add-copies">Tổng số bản nhập kho *</label>
                    <input type="number" id="add-copies" min="1" max="500" value="4" required>
                </div>
                <div class="field-group">
                    <label for="add-summary">Tóm tắt nội dung</label>
                    <textarea id="add-summary" rows="3" placeholder="Mô tả ngắn gọn nội dung phục vụ độc giả tra cứu..."></textarea>
                </div>
                <div class="drawer-footer">
                    <button type="button" class="btn-cool-outline" id="btn-cancel-add">Hủy</button>
                    <button type="submit" class="btn-indigo">Lưu đầu sách</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =========================================================
         5. MÀN HÌNH ĐĂNG NHẬP PHÂN LUỒNG THEO VAI TRÒ
         ========================================================= -->
    <div class="modal-overlay" id="login-overlay" hidden>
        <div class="login-modal" role="dialog" aria-modal="true" aria-labelledby="login-heading">
            <button type="button" class="drawer-close" id="btn-close-login" aria-label="Đóng đăng nhập">&times;</button>
            <div class="login-brand">
                <span class="brand-emblem">TV</span>
                <div>
                    <h2 id="login-heading">Đăng nhập Thư viện Mini</h2>
                    <p>Chọn vai trò để mở không gian trải nghiệm tương ứng.</p>
                </div>
            </div>

            <div class="login-role-tabs" role="tablist" aria-label="Chọn luồng đăng nhập">
                <button type="button" class="login-role-tab is-active" data-login-role="reader">Độc giả (Sinh viên)</button>
                <button type="button" class="login-role-tab" data-login-role="admin">Quản trị viên / Thủ thư</button>
            </div>

            <form id="login-form" class="login-form">
                <div class="field-group">
                    <label for="login-identifier" id="login-id-label">Email hoặc Mã thẻ độc giả</label>
                    <input type="text" id="login-identifier" value="225001989@student.edu.vn" required>
                </div>
                <div class="field-group">
                    <label for="login-password">Mật khẩu</label>
                    <input type="password" id="login-password" value="••••••••" required>
                </div>
                <p class="login-hint" id="login-hint">Tài khoản mẫu Độc giả: <span class="mono">225001989@student.edu.vn</span></p>
                <button type="submit" class="btn-login-submit" id="btn-login-submit">Vào không gian Độc giả</button>
            </form>
        </div>
    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-stack" id="toast-stack" aria-live="polite" aria-atomic="true"></div>

    <script src="assets/js/prototype.js?v=<?= $jsVer ?>" defer></script>
</body>
</html>
