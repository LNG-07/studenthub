# Hệ thống quản lý thư viện mini (Nhóm 6)

Bài tập lớn học phần Lập trình web — **Chủ đề 2: Hệ thống quản lý thư viện mini**, xây dựng bằng PHP 8.x thuần theo mô hình MVC kết hợp PDO (MySQL `utf8mb4`), HTML5, CSS3 và JavaScript.

## 1. Thành viên Nhóm 6 và đóng góp thực tế
*(Tổng hợp từ lịch sử commit trên nhánh `main` tính đến 23/12/2026 — loại trừ 22 commit tự động của `github-actions[bot]`. Phần số dòng còn lại trong mã nguồn hiện tại được đối chiếu bằng `git blame -w`, tổng `13.340` dòng không tính `README.md`.)*

- **Trần Tấn Sang** (`@sagntran`) — MSSV: `225002032` — **11 commit · 5.145 dòng hiện còn (`38.6%`)**
  - Khởi tạo toàn bộ nền tảng MVC (PHP 8.x, PDO, MySQL `utf8mb4`), CSDL `database/schema.sql`, giao diện HTML/CSS/JS và bộ kiểm thử `tests/verify.php`.
  - Xây dựng trang chi tiết đầu sách, gia hạn phiếu mượn (+7 ngày), xuất báo cáo CSV (chống CSV Formula Injection), khóa/mở thẻ độc giả nhanh.
  - Sửa lỗi vòng đời ảnh bìa, cập nhật tồn kho tương đối nguyên tử (`BookModel::update`), tách xử lý lỗi 500/503, tự động hóa thống kê đóng góp (`scripts/update-readme-stats.php`, `update-contributors.yml`), dọn rác và đại tu hệ thống.
- **Nguyễn Hữu Lâm** (`@LNG-07`) — MSSV: `225002007` — **14 commit · 1.604 dòng hiện còn (`12.0%`)**
  - Thiết lập bảo mật `.htaccess` (`app/`, `config/`, `database/`, `storage/`, `tests/`), múi giờ `Asia/Ho_Chi_Minh`, cập nhật CSDL và `PHP_BINARY` trong `tests/verify.php`.
  - Phát triển đổi mật khẩu thủ thư (`change_password.php`), đăng ký tài khoản (`register.php`), sinh mã QR (`QrCodeSvg.php`), mã vạch (`BarcodeSvg.php`) và trang quét mã (`scan.php`).
  - Cải tiến giao diện thanh điều hướng (inline SVG, sticky header), chế độ giao diện tối (`theme.js`), CSS responsive và sửa lỗi.
- **Nguyễn Trung Kiên** (`@nguyentrungkienatt-coder`) — MSSV: `225002005` — **8 commit · 4.920 dòng hiện còn (`36.9%`)**
  - Thiết lập GitHub Actions CI (`ci.yml`), sửa các lỗi biên/bảo mật (`escapeLike`, `fputcsv`, xoay vòng CSRF, mật khẩu UTF-8, dọn output buffer, chặn xóa ID không tồn tại) và mở rộng `tests/verify.php`.
  - Phát triển lịch sử tìm kiếm & bộ lọc đã lưu (`SearchHistoryModel.php`, `saved_filters.php`), giỏ mượn sách (`BorrowBasket.php`) và giao diện prototype (`prototype.php`, `prototype.css`, `prototype.js`).
- **Nguyễn Quốc Vượng** — MSSV: `225002059` — **4 commit · 1.619 dòng hiện còn (`12.1%`)**
  - Xây dựng trang báo cáo thống kê (`ReportController.php`, `ReportModel.php`, `SvgBarChart.php`, `reports/index.php`).
  - Phát triển chức năng in thẻ thư viện (`card.php`), nhập độc giả từ CSV (`MemberCsvImport.php`, `MemberImportModel.php`, `import.php`), CSS công cụ thành viên (`member-tools.css`) và bộ test riêng (`tests/verify_member_tools.php`).
- **Nguyễn Minh Hải** — MSSV: `225001989` — **1 commit · 43 dòng hiện còn (`0.3%`)**
  - Phát triển tự động lọc sách, cải thiện trạng thái trống (empty state) và chọn số sách hiển thị trên mỗi trang (`BookController.php`, `books/index.php`, `theme.js`).
- **Nguyễn Huyền Diệu** (`@NguyenHuyenDieu31`) — MSSV: `225001980` — **2 commit · 9 dòng hiện còn (`0.1%`)**
  - Sửa lỗi logic ở `MemberController.php`, `LibraryRules.php` và `LoanModel.php`.

<!-- CONTRIBUTORS:START -->
### Bảng & biểu đồ mức độ đóng góp (tự động cập nhật từ lịch sử Git)
*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **2026-12-23 15:40 (UTC+7)** · Tổng: **40 commit** (non-merge), **14.598 dòng thêm** · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*

| Thành viên | GitHub | Commit | Dòng thêm / xóa | Đóng góp dòng | Ngôn ngữ sử dụng (số dòng) |
| :--- | :--- | :---: | :---: | :--- | :--- |
| Nguyễn Hữu Lâm | `@LNG-07` | 14 (35.0%) | `+2.433` / `-606` | `16.7%` `██░░░░░░░░` | PHP (1.604), CSS (953), JavaScript (346), Apache (42) |
| Trần Tấn Sang | `@sagntran` | 11 (27.5%) | `+5.460` / `-706` | `37.4%` `████░░░░░░` | PHP (4.530), CSS (1.122), JavaScript (183), Markdown (142) |
| Nguyễn Trung Kiên | `@nguyentrungkienatt-coder` | 8 (20.0%) | `+5.024` / `-182` | `34.4%` `███░░░░░░░` | PHP (2.161), CSS (1.748), JavaScript (1.247), YAML (31) |
| Nguyễn Quốc Vượng | `@Nguyen Quoc Vuong` | 4 (10.0%) | `+1.627` / `-4` | `11.1%` `█░░░░░░░░░` | PHP (1.352), CSS (267), Markdown (12) |
| Nguyễn Huyền Diệu | `@NguyenHuyenDieu31` | 2 (5.0%) | `+9` / `-4` | `0.1%` `░░░░░░░░░░` | PHP (13) |
| Nguyễn Minh Hải | `@Nguyen Minh Hai` | 1 (2.5%) | `+45` / `-5` | `0.3%` `░░░░░░░░░░` | PHP (35), JavaScript (15) |

```mermaid
xychart-beta
    title "Số dòng mã đóng góp (+dòng) theo thành viên"
    x-axis ["Nguyễn Hữu Lâm", "Trần Tấn Sang", "Nguyễn Trung Kiên", "Nguyễn Quốc Vượng", "Nguyễn Huyền Diệu", "Nguyễn Minh Hải"]
    y-axis "Dòng thêm" 0 --> 5460
    bar [2433, 5460, 5024, 1627, 9, 45]
```

```mermaid
xychart-beta
    title "Số lượng commit (non-merge) theo thành viên"
    x-axis ["Nguyễn Hữu Lâm", "Trần Tấn Sang", "Nguyễn Trung Kiên", "Nguyễn Quốc Vượng", "Nguyễn Huyền Diệu", "Nguyễn Minh Hải"]
    y-axis "Commit" 0 --> 14
    bar [14, 11, 8, 4, 2, 1]
```
<!-- CONTRIBUTORS:END -->

## 2. Chức năng đã hoàn thiện
- **Tổng quan (Dashboard):** Thống kê số đầu sách, tổng bản in, số bản sẵn sàng mượn, số độc giả, phiếu đang mượn/quá hạn, thanh tra cứu sách nhanh, thẻ KPI điều hướng nhanh và danh sách phiếu quá hạn cần nhắc trả.
- **Quản lý sách & Thể loại:** Tra cứu theo từ khóa (tên sách, tác giả, ISBN), lọc theo thể loại và tình trạng tồn kho, phân trang, trang chi tiết đầu sách kèm lịch sử mượn; thêm/sửa/xóa sách kèm tải ảnh bìa an toàn (`storage/uploads/`) và bảo toàn số bản đang cho mượn.
- **Quản lý độc giả:** Đăng ký, cập nhật thông tin, khóa/mở thẻ thư viện nhanh 1-click và xem lịch sử mượn trả của từng độc giả.
- **In thẻ thư viện:** In thẻ độc giả khổ 85,6 × 54 mm (cỡ thẻ ATM) có họ tên, mã thẻ, email, SĐT, ngày cấp, mã QR và mã vạch Code 128; in từng thẻ hoặc in hàng loạt các thẻ đang hoạt động (lọc theo từ khóa), thẻ bị khóa có dấu "ĐÃ KHÓA".
- **Nhập độc giả hàng loạt từ CSV:** Tải lên file CSV UTF-8 (tối đa 1 MB / 1.000 dòng, phân cách `,` hoặc `;`), tự nhận cột theo dòng tiêu đề tiếng Việt, kiểm tra từng dòng theo đúng quy tắc của form thêm độc giả, báo dòng lỗi / trùng trong file / trùng với hệ thống, chế độ "Chỉ kiểm tra" và file mẫu tải về; ghi dữ liệu trong một giao dịch (lỗi bất ngờ → hoàn tác toàn bộ).
- **Báo cáo thống kê:** Lọc theo khoảng ngày (chọn nhanh 30 ngày / tháng này / năm nay / 12 tháng), chỉ số lượt mượn, tỷ lệ trả đúng hạn, tiền phạt đã thu, phiếu đang quá hạn kèm phạt dự kiến; biểu đồ cột lượt mượn theo tháng (SVG thuần, không cần JavaScript), top sách được mượn nhiều, top độc giả, tỷ lệ theo thể loại và hỗ trợ in báo cáo.
- **Nghiệp vụ Mượn / Trả sách:** Kiểm tra thẻ hoạt động, hạn mức tối đa 5 cuốn/độc giả, chống mượn trùng cùng 1 đầu sách chưa trả, giao dịch nguyên tử (PDO Transaction), gia hạn phiếu mượn (+7 ngày khi chưa quá hạn), tự động tính phí trễ hạn (`5.000 đ/ngày`) và xuất danh sách phiếu mượn ra file CSV (hỗ trợ UTF-8 Excel, chống CSV Formula Injection).
- **Xác thực & Bảo mật:** Đăng nhập phiên thủ thư (`admin` / `Admin@123`), Prepared Statements chống SQLi, escape đầu ra chống XSS, CSRF token cho mọi yêu cầu ghi, kiểm tra MIME thực tế khi upload ảnh và chống Path Traversal.

## 3. Công nghệ sử dụng
- PHP 8.x, MySQL (`utf8mb4`), PDO, mô hình MVC, HTML5, CSS3, JavaScript (không phụ thuộc thư viện bên ngoài).

## 4. Yêu cầu môi trường và cách chạy project ở local
- **Môi trường:** XAMPP (`C:\xampp\htdocs`) hoặc WampServer (`C:\wamp64\www`), Git, trình duyệt web. Chỉ chạy một bộ máy chủ web tại một thời điểm để tránh xung đột cổng.
- **Các bước chạy:**
  1. Clone repository về thư mục web root (ví dụ `C:\xampp\htdocs\laptrinhwebdemo_2026\studenthub`).
  2. Bật Apache và MySQL trong XAMPP Control Panel (hoặc WampServer).
  3. Sao chép `config/database.example.php` thành `config/database.php` và chỉnh thông số kết nối local nếu cần.
  4. Import file `database/schema.sql` vào MySQL (phpMyAdmin hoặc CLI) để tạo CSDL `mini_library` và dữ liệu mẫu.
  5. Mở trình duyệt truy cập:
     - `http://localhost/laptrinhwebdemo_2026/studenthub/public/`
     - `http://localhost/laptrinhwebdemo_2026/studenthub/public/about.php`
  6. Đăng nhập thủ thư với tài khoản mẫu: `admin` / `Admin@123`.

### Kiểm thử tự động (CLI)
```powershell
php tests/verify.php
php tests/verify_member_tools.php   # Thẻ thư viện, Nhập CSV, Báo cáo thống kê
```
*(Nếu PHP CLI trên Windows chưa bật sẵn extension trong `php.ini`, có thể truyền `-d extension_dir=<php_dir>\ext -d extension=pdo_sqlite -d extension=pdo_mysql -d extension=mbstring -d extension=fileinfo`.)*

## 5. Cấu trúc thư mục dự án
- `public/`: Điểm vào Front Controller (`index.php`), trang giới thiệu (`about.php`) và tài nguyên tĩnh (`assets/css/style.css`, `assets/js/app.js`).
- `app/Core/`: Luật nghiệp vụ thuần túy (`LibraryRules.php`), kết nối CSDL (`Database.php`), xác thực (`Auth.php`), bảo mật & tiện ích (`Helpers.php`), đọc & kiểm tra CSV độc giả (`MemberCsvImport.php`), vẽ biểu đồ SVG (`SvgBarChart.php`).
- `app/Controllers/`: Các controller điều phối (`DashboardController`, `BookController`, `CategoryController`, `MemberController`, `MemberToolsController`, `ReportController`, `LoanController`, `AuthController`).
- `app/Models/`: Tầng truy cập dữ liệu PDO (`BookModel`, `CategoryModel`, `MemberModel`, `MemberImportModel`, `LoanModel`, `DashboardModel`, `ReportModel`).
- `app/Views/`: Giao diện tách riêng theo layout và từng module.
- `config/`: Mẫu cấu hình kết nối CSDL (`database.example.php`).
- `database/`: Script khởi tạo CSDL và dữ liệu mẫu (`schema.sql`).
- `storage/uploads/`: Thư mục lưu ảnh bìa tải lên ở local.
- `tests/`: Bộ kiểm thử tự động (`verify.php`, `verify_member_tools.php`).
