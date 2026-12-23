# Hệ thống quản lý thư viện mini (Nhóm 6)

Bài tập lớn học phần Lập trình web — **Chủ đề 2: Hệ thống quản lý thư viện mini**, xây dựng bằng PHP 8.x thuần theo mô hình MVC kết hợp PDO (MySQL `utf8mb4`), HTML5, CSS3 và JavaScript.

## 1. Thành viên Nhóm 6 và đóng góp thực tế
*(Tổng hợp từ lịch sử commit trên nhánh `main` tính đến 23/12/2026 — loại trừ 22 commit tự động của `github-actions[bot]`. Số liệu tự động chi tiết nằm ở bảng phía dưới.)*

- **Nguyễn Hữu Lâm** (`@LNG-07`) — MSSV: `225002007` — **14 commit mã nguồn**
  - Thiết lập bảo mật `.htaccess` (`app/`, `config/`, `database/`, `storage/`, `tests/`), cấu hình múi giờ `Asia/Ho_Chi_Minh`, cập nhật CSDL và `PHP_BINARY` trong `tests/verify.php`.
  - Phát triển đổi mật khẩu thủ thư (`change_password.php`), đăng ký tài khoản (`register.php`), sinh mã QR (`QrCodeSvg.php`), mã vạch (`BarcodeSvg.php`) và trang quét mã (`scan.php`).
  - Cải tiến giao diện thanh điều hướng (inline SVG, sticky header), chế độ giao diện tối (`theme.js`), CSS responsive và sửa lỗi.
- **Nguyễn Trung Kiên** (`@nguyentrungkienatt-coder`) — MSSV: `225002005` — **7 commit mã nguồn**
  - Thiết lập GitHub Actions CI (`ci.yml`), sửa các lỗi biên/bảo mật (`escapeLike`, `fputcsv`, xoay vòng CSRF, mật khẩu UTF-8, dọn output buffer, chặn xóa ID không tồn tại) và mở rộng `tests/verify.php`.
  - Phát triển lịch sử tìm kiếm & bộ lọc đã lưu (`SearchHistoryModel.php`, `saved_filters.php`), giỏ mượn sách (`BorrowBasket.php`) và giao diện prototype (`prototype.php`, `prototype.css`, `prototype.js`).
- **Nguyễn Quốc Vượng** — MSSV: `225002059` — **3 commit mã nguồn**
  - Xây dựng trang báo cáo thống kê (`ReportController.php`, `ReportModel.php`, `SvgBarChart.php`, `reports/index.php`).
  - Phát triển chức năng in thẻ thư viện (`card.php`), nhập độc giả từ CSV (`MemberCsvImport.php`, `MemberImportModel.php`, `import.php`), CSS công cụ thành viên (`member-tools.css`) và bộ test riêng (`tests/verify_member_tools.php`).
- **Nguyễn Huyền Diệu** (`@NguyenHuyenDieu31`) — MSSV: `225001980` — **1 commit mã nguồn**
  - Rà soát và sửa lỗi logic ở `MemberController.php`, `LibraryRules.php` và `LoanModel.php`.
- **Nguyễn Minh Hải** — MSSV: `225001989` — **1 commit mã nguồn**
  - Phát triển tự động lọc sách, cải thiện trạng thái trống (empty state) và chọn số sách hiển thị trên mỗi trang (`BookController.php`, `books/index.php`, `theme.js`).
- **Trần Tấn Sang** (`@sagntran`) — MSSV: `225002032` — **7 commit mã nguồn**
  - Hỗ trợ dựng khung MVC ban đầu, bảo trì mã nguồn, dọn dẹp và thiết lập tự động cập nhật thống kê đóng góp trong `README.md`.

<!-- CONTRIBUTORS:START -->
### Bảng & biểu đồ đóng góp thực trong project (không tính theo số dòng)
*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **2026-12-23 17:30 (UTC+7)** · Tổng: **46 commit mã nguồn** (non-merge, bỏ qua commit chỉ sửa `docs:`/`chore:`/`README.md`/script thống kê) · Tỷ lệ đóng góp = **40% commit + 35% số file + 25% độ phủ module** (module chỉ tính khi còn giữ ≥10% mã nguồn hiện tại trong module đó) · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*

| Thành viên | GitHub | Commit | File | Module | Đóng góp thực | Ngôn ngữ phụ trách |
| :--- | :--- | :---: | :---: | :---: | :--- | :--- |
| Nguyễn Hữu Lâm | `@LNG-07` | 18 | 38 | 3 | `27.6%` `███░░░░░░░` | PHP, CSS, Apache, JavaScript |
| Nguyễn Trung Kiên | `@nguyentrungkienatt-coder` | 10 | 39 | 8 | `25.9%` `███░░░░░░░` | PHP, CSS, JavaScript, SQL |
| Trần Tấn Sang | `@sagntran` | 7 | 37 | 9 | `23.8%` `██░░░░░░░░` | PHP, CSS, JavaScript, Apache |
| Nguyễn Quốc Vượng | `@Nguyen Quoc Vuong` | 3 | 14 | 5 | `10.9%` `█░░░░░░░░░` | PHP, CSS |
| Nguyễn Huyền Diệu | `@NguyenHuyenDieu31` | 4 | 11 | 0 | `6.1%` `█░░░░░░░░░` | PHP, CSS |
| Nguyễn Minh Hải | `@Nguyen Minh Hai` | 4 | 10 | 0 | `5.8%` `█░░░░░░░░░` | PHP, SQL, JavaScript |

```mermaid
pie showData
    title Tỷ lệ đóng góp thực (%) trong project
    "Nguyễn Hữu Lâm" : 27.6
    "Nguyễn Trung Kiên" : 25.9
    "Trần Tấn Sang" : 23.8
    "Nguyễn Quốc Vượng" : 10.9
    "Nguyễn Huyền Diệu" : 6.1
    "Nguyễn Minh Hải" : 5.8
```
<!-- CONTRIBUTORS:END -->

## 2. Chức năng đã hoàn thiện
- **Tổng quan (Dashboard):** Thống kê số đầu sách, tổng bản in, số bản sẵn sàng mượn, số độc giả, phiếu đang mượn/quá hạn, thanh tra cứu sách nhanh, bộ lọc đã lưu/lịch sử tìm kiếm, thẻ KPI điều hướng nhanh và danh sách phiếu quá hạn cần nhắc trả.
- **Quản lý sách & Thể loại:** Tra cứu theo từ khóa (tên sách, tác giả, ISBN), tự động lọc theo thể loại và tình trạng tồn kho, chọn số sách/trang, phân trang, trạng thái trống trực quan, trang chi tiết đầu sách kèm lịch sử mượn; thêm/sửa/xóa sách kèm tải ảnh bìa an toàn (`storage/uploads/`) và bảo toàn số bản đang cho mượn.
- **Mã QR, Mã vạch & Quét mã:** Sinh mã QR (`QrCodeSvg.php`) và mã vạch Code 128 (`BarcodeSvg.php`) dạng SVG thuần (không phụ thuộc thư viện ngoài), kèm trang quét/tra cứu mã sách (`books/scan.php`).
- **Quản lý độc giả:** Đăng ký, cập nhật thông tin, khóa/mở thẻ thư viện nhanh 1-click và xem lịch sử mượn trả của từng độc giả.
- **In thẻ thư viện:** In thẻ độc giả khổ 85,6 × 54 mm (cỡ thẻ ATM) có họ tên, mã thẻ, email, SĐT, ngày cấp, mã QR và mã vạch Code 128; in từng thẻ hoặc in hàng loạt các thẻ đang hoạt động (lọc theo từ khóa), thẻ bị khóa có dấu "ĐÃ KHÓA".
- **Nhập độc giả hàng loạt từ CSV:** Tải lên file CSV UTF-8 (tối đa 1 MB / 1.000 dòng, phân cách `,` hoặc `;`), tự nhận cột theo dòng tiêu đề tiếng Việt, kiểm tra từng dòng theo đúng quy tắc của form thêm độc giả, báo dòng lỗi / trùng trong file / trùng với hệ thống, chế độ "Chỉ kiểm tra" và file mẫu tải về; ghi dữ liệu trong một giao dịch (lỗi bất ngờ → hoàn tác toàn bộ).
- **Báo cáo thống kê:** Lọc theo khoảng ngày (chọn nhanh 30 ngày / tháng này / năm nay / 12 tháng), chỉ số lượt mượn, tỷ lệ trả đúng hạn, tiền phạt đã thu, phiếu đang quá hạn kèm phạt dự kiến; biểu đồ cột lượt mượn theo tháng (SVG thuần, không cần JavaScript), top sách được mượn nhiều, top độc giả, tỷ lệ theo thể loại và hỗ trợ in báo cáo.
- **Nghiệp vụ Mượn / Trả sách:** Giỏ mượn sách (`BorrowBasket.php`) hỗ trợ gom nhiều đầu sách khi lập phiếu, kiểm tra thẻ hoạt động, hạn mức tối đa 5 cuốn/độc giả, chống mượn trùng cùng 1 đầu sách chưa trả, giao dịch nguyên tử (PDO Transaction), gia hạn phiếu mượn (+7 ngày khi chưa quá hạn), tự động tính phí trễ hạn (`5.000 đ/ngày`) và xuất danh sách phiếu mượn ra file CSV (hỗ trợ UTF-8 Excel, chống CSV Formula Injection).
- **Xác thực, Bảo mật & Giao diện:** Đăng nhập / đăng ký tài khoản / đổi mật khẩu thủ thư (`admin` / `Admin@123`), chế độ giao diện sáng/tối (`theme.js`), trang giao diện thử nghiệm (`prototype.php`), Prepared Statements chống SQLi, escape đầu ra chống XSS, CSRF token (xoay vòng khi đăng nhập/đăng xuất), kiểm tra MIME thực tế khi upload ảnh, chống Path Traversal và chặn truy cập thư mục nội bộ bằng `.htaccess`.
- **Tự động hóa CI/CD:** Kiểm tra cú pháp và chạy bộ test tự động trên GitHub Actions (`ci.yml`), tự động cập nhật bảng và biểu đồ tròn tỷ lệ đóng góp thực trong `README.md` (`update-contributors.yml`).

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
- `public/`: Front Controller (`index.php`), trang giới thiệu (`about.php`), giao diện thử nghiệm (`prototype.php`), CSS (`style.css`, `member-tools.css`, `prototype.css`) và JS (`app.js`, `theme.js`, `prototype.js`).
- `app/Core/`: Luật nghiệp vụ thuần túy (`LibraryRules.php`), kết nối CSDL (`Database.php`), xác thực (`Auth.php`), bảo mật & tiện ích (`Helpers.php`), giỏ mượn sách (`BorrowBasket.php`), đọc & kiểm tra CSV độc giả (`MemberCsvImport.php`), sinh mã QR (`QrCodeSvg.php`), mã vạch Code 128 (`BarcodeSvg.php`), vẽ biểu đồ SVG (`SvgBarChart.php`).
- `app/Controllers/`: Các controller điều phối (`BaseController`, `DashboardController`, `BookController`, `CategoryController`, `MemberController`, `MemberToolsController`, `ReportController`, `LoanController`, `AuthController`).
- `app/Models/`: Tầng truy cập dữ liệu PDO (`BookModel`, `CategoryModel`, `MemberModel`, `MemberImportModel`, `LoanModel`, `DashboardModel`, `ReportModel`, `SearchHistoryModel`).
- `app/Views/`: Giao diện tách theo module (`auth/`, `books/`, `categories/`, `dashboard/`, `layouts/`, `loans/`, `members/`, `partials/`, `reports/`).
- `config/`: Mẫu cấu hình kết nối CSDL (`database.example.php`).
- `database/`: Script khởi tạo CSDL và dữ liệu mẫu (`schema.sql`).
- `storage/uploads/`: Thư mục lưu ảnh bìa tải lên ở local.
- `scripts/`: Script tự động thống kê đóng góp (`update-readme-stats.php`).
- `.github/workflows/`: Quy trình CI (`ci.yml`) và tự động cập nhật thống kê đóng góp (`update-contributors.yml`).
- `tests/`: Bộ kiểm thử tự động (`verify.php`, `verify_member_tools.php`).
