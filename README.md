# Hệ thống quản lý thư viện mini (Nhóm 6)

Bài tập lớn học phần Lập trình web — **Chủ đề 2: Hệ thống quản lý thư viện mini**, xây dựng bằng PHP 8.x thuần theo mô hình MVC kết hợp PDO (MySQL `utf8mb4`), HTML5, CSS3 và JavaScript.

## 1. Thành viên Nhóm 6 và đóng góp thực tế
- **Trần Tấn Sang** (`@sagntran`) — MSSV: `225002032`
  - Xây dựng toàn bộ kiến trúc MVC (PHP 8.x, PDO, MySQL `utf8mb4`), CSDL `database/schema.sql`, giao diện HTML/CSS/JS và bộ kiểm thử `tests/verify.php`.
  - Phát triển trang chi tiết đầu sách, gia hạn phiếu mượn (+7 ngày), xuất báo cáo CSV (chống CSV Formula Injection) và khóa/mở thẻ độc giả nhanh.
  - Sửa lỗi vòng đời ảnh bìa, cập nhật tồn kho tương đối nguyên tử (`BookModel::update`), tách xử lý lỗi 500/503, tự động hóa thống kê đóng góp (`scripts/update-readme-stats.php`, `update-contributors.yml`), dọn rác và đại tu hệ thống.
- **Nguyễn Hữu Lâm** (`@LNG-07`) — MSSV: `225002007`
  - Thiết lập bảo mật `.htaccess` cho thư mục gốc và các thư mục nội bộ (`app/`, `config/`, `database/`, `storage/`, `tests/`), cấu hình múi giờ `Asia/Ho_Chi_Minh` và sửa `PHP_BINARY` trong `tests/verify.php`.
  - Phát triển chức năng đổi mật khẩu thủ thư (`Auth::changePassword`, `AuthController::changePassword`, `app/Views/auth/change_password.php`).
  - Cải tiến thanh điều hướng (inline SVG, sticky header), cập nhật CSS và tham gia rà soát/sửa lỗi hệ thống.
- **Nguyễn Trung Kiên** (`@nguyentrungkienatt-coder`) — MSSV: `225002005`
  - Thiết lập GitHub Actions CI (`.github/workflows/ci.yml`) và bổ sung tài liệu `README.md`.
  - Sửa các lỗi biên và bảo mật: escape wildcard `LIKE` (`Helpers::escapeLike`) cho sách/độc giả/phiếu mượn, tham số escape cho `fputcsv`, xoay vòng CSRF token khi đăng nhập/đăng xuất, kiểm tra độ dài mật khẩu theo UTF-8, dọn output buffer khi `BaseController::render` lỗi và chặn xóa ID không tồn tại.
  - Mở rộng bộ kiểm thử hồi quy trong `tests/verify.php` và xử lý parse đường dẫn file rename trong `scripts/update-readme-stats.php`.
- **Nguyễn Quốc Vượng** — MSSV: `225002059` — *Chưa ghi nhận commit trên nhánh `main`.*
- **Nguyễn Minh Hải** — MSSV: `225001989` — *Chưa ghi nhận commit trên nhánh `main`.*
- **Nguyễn Huyền Diệu** — MSSV: `225001980` — *Chưa ghi nhận commit trên nhánh `main`.*

<!-- CONTRIBUTORS:START -->
### Bảng & biểu đồ mức độ đóng góp (tự động cập nhật từ lịch sử Git)
*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **2026-12-23 15:39 (UTC+7)** · Tổng: **40 commit** (non-merge), **14.598 dòng thêm** · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*

| Thành viên | GitHub | Commit | Dòng thêm / xóa | Đóng góp dòng | Ngôn ngữ sử dụng (số dòng) |
| :--- | :--- | :---: | :---: | :--- | :--- |
| Nguyễn Hữu Lâm | `@LNG-07` | 14 (35.0%) | `+2.433` / `-606` | `16.7%` `██░░░░░░░░` | PHP (1.604), CSS (953), JavaScript (346), Apache (42) |
| Trần Tấn Sang | `@sagntran` | 11 (27.5%) | `+5.460` / `-706` | `37.4%` `████░░░░░░` | PHP (4.530), CSS (1.122), JavaScript (183), Markdown (142) |
| Nguyễn Trung Kiên | `@nguyentrungkienatt-coder` | 8 (20.0%) | `+5.024` / `-182` | `34.4%` `███░░░░░░░` | PHP (2.161), CSS (1.748), JavaScript (1.247), YAML (31) |
| Nguyễn Quốc Vượng | — | 4 (10.0%) | `+1.627` / `-4` | `11.1%` `█░░░░░░░░░` | PHP (1.352), CSS (267), Markdown (12) |
| Nguyễn Huyền Diệu | — | 2 (5.0%) | `+9` / `-4` | `0.1%` `░░░░░░░░░░` | PHP (13) |
| Nguyễn Minh Hải | — | 1 (2.5%) | `+45` / `-5` | `0.3%` `░░░░░░░░░░` | PHP (35), JavaScript (15) |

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
