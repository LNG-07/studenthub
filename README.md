# Hệ thống quản lý thư viện mini (Nhóm 6)

Bài tập lớn học phần Lập trình web — **Chủ đề 2: Hệ thống quản lý thư viện mini**, xây dựng bằng PHP 8.x thuần theo mô hình MVC kết hợp PDO (MySQL `utf8mb4`), HTML5, CSS3 và JavaScript.

## 1. Thành viên Nhóm 6 và phạm vi phụ trách
*(Số liệu commit, file, module và tỷ lệ đóng góp mới nhất được cập nhật tự động ở bảng phía dưới.)*

- **Nguyễn Hữu Lâm** (`@LNG-07`) — MSSV: `225002007`
  - Thiết lập bảo mật `.htaccess` (`app/`, `config/`, `database/`, `storage/`, `tests/`), cấu hình múi giờ `Asia/Ho_Chi_Minh`, cập nhật CSDL và `PHP_BINARY` trong `tests/verify.php`.
  - Phát triển đổi mật khẩu thủ thư (`change_password.php`) và đăng ký tài khoản (`register.php`).
- **Nguyễn Trung Kiên** (`@nguyentrungkienatt-coder`) — MSSV: `225002005`
  - Thiết lập GitHub Actions CI (`ci.yml`), sửa các lỗi biên/bảo mật (`escapeLike`, `fputcsv`, xoay vòng CSRF, mật khẩu UTF-8, dọn output buffer, chặn xóa ID không tồn tại) và mở rộng `tests/verify.php`.
  - Phát triển lịch sử tìm kiếm & bộ lọc đã lưu (`SearchHistoryModel.php`, `saved_filters.php`), giỏ mượn sách (`BorrowBasket.php`) và giao diện prototype (`prototype.php`, `prototype.css`, `prototype.js`).
- **Nguyễn Quốc Vượng** — MSSV: `225002059`
  - Xây dựng trang báo cáo thống kê (`ReportController.php`, `ReportModel.php`, `SvgBarChart.php`, `reports/index.php`).
  - Phát triển chức năng in thẻ thư viện (`card.php`), nhập độc giả từ CSV (`MemberCsvImport.php`, `MemberImportModel.php`, `import.php`), CSS công cụ thành viên (`member-tools.css`) và bộ test riêng (`tests/verify_member_tools.php`).
- **Nguyễn Huyền Diệu** (`@NguyenHuyenDieu31`) — MSSV: `225001980`
  - Rà soát và sửa lỗi logic ở `MemberController.php`, `LibraryRules.php` và `LoanModel.php`.
- **Nguyễn Minh Hải** — MSSV: `225001989`
  - Phát triển tự động lọc sách, cải thiện trạng thái trống (empty state) và chọn số sách hiển thị trên mỗi trang (`BookController.php`, `books/index.php`, `theme.js`).
- **Trần Tấn Sang** (`@sagntran`) — MSSV: `225002032`
  - Hỗ trợ dựng khung MVC ban đầu, bảo trì mã nguồn, dọn dẹp và thiết lập tự động cập nhật thống kê đóng góp trong `README.md`.

<!-- CONTRIBUTORS:START -->
### Bảng & biểu đồ đóng góp thực trong project (không tính theo số dòng)
*Cập nhật tự động qua GitHub Actions khi push lên `main` — Lần cuối: **2026-12-30 22:04 (UTC+7)** · Tổng: **70 commit mã nguồn** (non-merge, bỏ qua commit chỉ sửa `docs:`/`chore:`/`README.md`/script thống kê) · Tỷ lệ đóng góp = **40% commit + 35% số file + 25% độ phủ module** (module chỉ tính khi còn giữ ≥10% mã nguồn hiện tại trong module đó) · Xem thêm tại [GitHub Contributors](https://github.com/LNG-07/studenthub/graphs/contributors).*

| Thành viên | GitHub | Commit | File | Module | Đóng góp thực | Ngôn ngữ phụ trách |
| :--- | :--- | :---: | :---: | :---: | :--- | :--- |
| Nguyễn Hữu Lâm | `@LNG-07` | 26 | 40 | 3 | `25.3%` `███░░░░░░░` | PHP, JavaScript, CSS, Apache |
| Trần Tấn Sang | `@sagntran` | 8 | 50 | 9 | `22.3%` `██░░░░░░░░` | PHP, CSS, JavaScript, Apache |
| Nguyễn Trung Kiên | `@nguyentrungkienatt-coder` | 12 | 42 | 7 | `21.2%` `██░░░░░░░░` | PHP, CSS, JavaScript, SQL |
| Nguyễn Quốc Vượng | `@Nguyen Quoc Vuong` | 9 | 17 | 5 | `12.9%` `█░░░░░░░░░` | PHP, CSS |
| Nguyễn Minh Hải | `@Nguyen Minh Hai` | 5 | 18 | 4 | `9.9%` `█░░░░░░░░░` | PHP, SQL, JavaScript |
| Nguyễn Huyền Diệu | `@NguyenHuyenDieu31` | 10 | 14 | 0 | `8.4%` `█░░░░░░░░░` | PHP, CSS, JavaScript |

```mermaid
pie showData
    title Tỷ lệ đóng góp thực (%) trong project
    "Nguyễn Hữu Lâm" : 25.3
    "Trần Tấn Sang" : 22.3
    "Nguyễn Trung Kiên" : 21.2
    "Nguyễn Quốc Vượng" : 12.9
    "Nguyễn Minh Hải" : 9.9
    "Nguyễn Huyền Diệu" : 8.4
```
<!-- CONTRIBUTORS:END -->

## 2. Chức năng đã hoàn thiện
- **Tổng quan (Dashboard):** Thống kê số đầu sách, tổng bản in, số bản sẵn sàng mượn, số độc giả, phiếu đang mượn/quá hạn, thanh tra cứu sách nhanh, bộ lọc đã lưu/lịch sử tìm kiếm, thẻ KPI điều hướng nhanh và danh sách phiếu quá hạn cần nhắc trả.
- **Quản lý sách & Thể loại:** Tra cứu theo từ khóa (tên sách, tác giả, ISBN), tự động lọc theo thể loại và tình trạng tồn kho, chọn số sách/trang, phân trang, trạng thái trống trực quan, trang chi tiết đầu sách kèm lịch sử mượn; thêm/sửa/xóa sách kèm tải ảnh bìa an toàn (`storage/uploads/`) và bảo toàn số bản đang cho mượn.
- **Quản lý độc giả:** Đăng ký, cập nhật thông tin, khóa/mở thẻ thư viện nhanh 1-click và xem lịch sử mượn trả của từng độc giả.
- **In thẻ thư viện:** In thẻ độc giả khổ 85,6 × 54 mm (cỡ thẻ ATM) có họ tên, mã thẻ, email, SĐT, ngày cấp, mã QR và mã vạch Code 128; in từng thẻ hoặc in hàng loạt các thẻ đang hoạt động (lọc theo từ khóa), thẻ bị khóa có dấu "ĐÃ KHÓA".
- **Nhập độc giả hàng loạt từ CSV:** Tải lên file CSV UTF-8 (tối đa 1 MB / 1.000 dòng, phân cách `,` hoặc `;`), tự nhận cột theo dòng tiêu đề tiếng Việt, kiểm tra từng dòng theo đúng quy tắc của form thêm độc giả, báo dòng lỗi / trùng trong file / trùng với hệ thống, chế độ "Chỉ kiểm tra" và file mẫu tải về; ghi dữ liệu trong một giao dịch (lỗi bất ngờ → hoàn tác toàn bộ).
- **Báo cáo thống kê:** Lọc theo khoảng ngày (chọn nhanh 30 ngày / tháng này / năm nay / 12 tháng), chỉ số lượt mượn, tỷ lệ trả đúng hạn, tiền phạt đã thu, phiếu đang quá hạn kèm phạt dự kiến; biểu đồ cột lượt mượn theo tháng (SVG thuần, không cần JavaScript), top sách được mượn nhiều, top độc giả, tỷ lệ theo thể loại và hỗ trợ in báo cáo.
- **Nghiệp vụ Mượn / Trả sách:** Giỏ mượn sách (`BorrowBasket.php`) hỗ trợ gom nhiều đầu sách khi lập phiếu, kiểm tra thẻ hoạt động, hạn mức tối đa 5 cuốn/độc giả, chống mượn trùng cùng 1 đầu sách chưa trả, giao dịch nguyên tử (PDO Transaction), gia hạn phiếu mượn (+7 ngày khi chưa quá hạn), tự động tính phí trễ hạn (`5.000 đ/ngày`) và xuất danh sách phiếu mượn ra file CSV (hỗ trợ UTF-8 Excel, chống CSV Formula Injection).
- **Đặt trước / Giữ chỗ sách:** Hàng đợi FIFO khi đầu sách hết bản in, tự động chuyển trạng thái `ready` kèm hạn giữ chỗ khi trả sách/hủy/hết hạn và chuyển thành phiếu mượn (`ReservationController.php`, `ReservationModel.php`).
- **Đánh giá sách:** Gửi đánh giá 1–5 sao kèm nhận xét, lọc theo số sao/từ khóa và xóa đánh giá (`ReviewController.php`, `BookReviewModel.php`).
- **Xác thực, Bảo mật & Giao diện:** Đăng nhập / đăng ký tài khoản / đổi mật khẩu thủ thư (mẫu trong `seed.sql`: `admin` / `1234`), trang giao diện thử nghiệm (`prototype.php`), Prepared Statements chống SQLi, escape đầu ra chống XSS, CSRF token (xoay vòng khi đăng nhập/đăng xuất), kiểm tra MIME thực tế khi upload ảnh, chống Path Traversal và chặn truy cập thư mục nội bộ bằng `.htaccess`.
- **Tự động hóa CI/CD:** Kiểm tra cú pháp và chạy cả hai bộ test tự động (`verify.php`, `verify_member_tools.php`) trên GitHub Actions (`ci.yml`), tự động cập nhật bảng và biểu đồ tròn tỷ lệ đóng góp thực trong `README.md` (`update-contributors.yml`).

### Danh sách Route (`public/index.php?route=...`)
| Nhóm chức năng | Route | Method | Quyền truy cập | Mô tả |
| :--- | :--- | :---: | :---: | :--- |
| Tổng quan | `dashboard` | `GET` | Công khai | Trang chủ thống kê KPI, tìm nhanh sách, phiếu quá hạn |
| Sách (CRUD) | `books` | `GET` | Công khai | Danh sách sách, tìm kiếm, lọc thể loại/tồn kho/năm XB, phân trang |
| Sách (CRUD) | `book-detail` | `GET` | Công khai | Chi tiết đầu sách, lịch sử mượn, đặt trước và đánh giá |
| Sách (CRUD) | `book-form` | `GET` | Thủ thư | Form thêm mới hoặc chỉnh sửa đầu sách (`&id=...`) |
| Sách (CRUD) | `book-save` | `POST` | Thủ thư | Lưu thêm mới / cập nhật sách kèm upload ảnh bìa (có CSRF) |
| Sách (CRUD) | `book-delete` | `POST` | Thủ thư | Xóa đầu sách không có người đang mượn (có CSRF) |
| Sách | `cover` | `GET` | Công khai | Phục vụ ảnh bìa an toàn từ `storage/uploads/` |
| Sách | `search-history-delete`, `search-history-clear` | `POST` | Thủ thư | Xóa 1 mục hoặc toàn bộ lịch sử bộ lọc đã lưu |
| Thể loại (CRUD) | `categories` | `GET` | Công khai | Danh sách thể loại sách |
| Thể loại (CRUD) | `category-save`, `category-delete` | `POST` | Thủ thư | Thêm/sửa/xóa thể loại sách (có CSRF) |
| Độc giả (CRUD) | `members` | `GET` | Thủ thư | Danh sách và tra cứu độc giả |
| Độc giả (CRUD) | `member-form` | `GET` | Thủ thư | Form thêm mới / xem & cập nhật hồ sơ độc giả (`&id=...`) |
| Độc giả (CRUD) | `member-save` | `POST` | Thủ thư | Lưu thêm mới / cập nhật độc giả (có CSRF) |
| Độc giả (CRUD) | `member-delete` | `POST` | Thủ thư | Xóa hồ sơ độc giả không còn phiếu mượn (có CSRF) |
| Độc giả (CRUD) | `member-toggle` | `POST` | Thủ thư | Khóa / mở khóa thẻ độc giả 1-click (có CSRF) |
| Công cụ độc giả | `member-card`, `member-export` | `GET` | Thủ thư | In thẻ thư viện (QR + Code 128) và xuất danh sách CSV |
| Công cụ độc giả | `member-import`, `member-import-template` | `GET` | Thủ thư | Form nhập độc giả CSV và tải file CSV mẫu |
| Công cụ độc giả | `member-import-store`, `member-import-confirm` | `POST` | Thủ thư | Kiểm tra / xác nhận nhập độc giả từ CSV (có CSRF) |
| Mượn / Trả sách | `loans`, `loan-create`, `loans-export` | `GET` | Thủ thư | Danh sách phiếu mượn, trang lập phiếu và xuất CSV |
| Mượn / Trả sách | `loan-store`, `loan-return`, `loan-renew` | `POST` | Thủ thư | Lập phiếu mượn, ghi nhận trả sách, gia hạn +7 ngày (có CSRF) |
| Giỏ mượn sách | `basket-add`, `basket-remove`, `basket-clear` | `POST` | Thủ thư | Thêm/xóa/dọn giỏ mượn nhiều sách (có CSRF) |
| Đặt trước sách | `reservations` | `GET` | Thủ thư | Quản lý hàng đợi đặt trước / giữ chỗ sách |
| Đặt trước sách | `reservation-store`, `reservation-cancel`, `reservation-fulfill`, `reservation-expire` | `POST` | Thủ thư | Tạo, hủy, chuyển thành phiếu mượn, xử lý hết hạn giữ chỗ (có CSRF) |
| Đánh giá sách | `reviews` | `GET` | Thủ thư | Quản lý danh sách đánh giá sách |
| Đánh giá sách | `book-review-save` | `POST` | Công khai | Gửi đánh giá 1–5 sao ở trang chi tiết sách (có CSRF) |
| Đánh giá sách | `book-review-delete`, `review-delete` | `POST` | Thủ thư | Xóa đánh giá sách (có CSRF) |
| Báo cáo thống kê | `reports`, `reports-export` | `GET` | Thủ thư | Xem báo cáo thống kê theo khoảng ngày và xuất CSV |
| Xác thực | `login`, `register`, `change-password` | `GET/POST` | Công khai / Thủ thư | Đăng nhập, đăng ký, đổi mật khẩu thủ thư |
| Xác thực | `logout` | `POST` | Thủ thư | Đăng xuất an toàn (có CSRF) |

### Ảnh màn hình giao diện
- **Tổng quan (Dashboard):**
  ![Trang tổng quan Dashboard](docs/screenshots/dashboard.png)
- **Danh mục sách — Tìm kiếm, lọc, phân trang & CRUD:**
  ![Danh mục sách](docs/screenshots/books.png)
- **Thêm / Cập nhật đầu sách:**
  ![Form thêm đầu sách](docs/screenshots/book-form.png)
- **Quản lý độc giả — CRUD & khóa/mở thẻ bằng POST:**
  ![Quản lý độc giả](docs/screenshots/members.png)
- **Quản lý phiếu mượn / trả sách:**
  ![Quản lý phiếu mượn trả](docs/screenshots/loans.png)

## 3. Công nghệ sử dụng
- PHP 8.x, MySQL (`utf8mb4`), PDO, mô hình MVC, HTML5, CSS3, JavaScript (không phụ thuộc thư viện bên ngoài).

## 4. Cơ sở dữ liệu (CSDL) & Sơ đồ ERD
Hệ thống sử dụng CSDL quan hệ MySQL (`mini_library`, `InnoDB`, `utf8mb4_unicode_ci`) gồm 8 bảng; mọi bảng đều có khóa chính (`id`), các bảng liên kết đều có `FOREIGN KEY`, `UNIQUE` và `CHECK` đảm bảo toàn vẹn dữ liệu.

### Ảnh ERD
![Sơ đồ ERD hệ thống quản lý thư viện mini](docs/erd.svg)

### Danh sách bảng và field tối thiểu
| Bảng | Khóa chính (PK) | Khóa ngoại (FK) | Ràng buộc `UNIQUE` | Các field chính |
| :--- | :--- | :--- | :--- | :--- |
| `users` | `id` | — | `username` | `username`, `password_hash`, `full_name`, `role` (`admin`/`librarian`), `created_at` |
| `categories` | `id` | — | `name`, `slug` | `name`, `slug`, `description`, `created_at` |
| `books` | `id` | `category_id` → `categories(id)` (`RESTRICT`) | `isbn` | `category_id`, `isbn`, `title`, `author`, `publisher`, `publish_year`, `total_copies`, `available_copies`, `shelf_location`, `cover_image`, `description` |
| `members` | `id` | — | `member_code`, `email` | `member_code`, `full_name`, `email`, `phone`, `status` (`active`/`locked`), `created_at` |
| `loans` | `id` | `book_id` → `books(id)` (`RESTRICT`), `member_id` → `members(id)` (`RESTRICT`) | `loan_code` | `loan_code`, `book_id`, `member_id`, `loan_date`, `due_date`, `return_date`, `status` (`borrowed`/`returned`), `fine_amount`, `note` |
| `user_search_history` | `id` | `user_id` → `users(id)` (`CASCADE`) | `(user_id, filter_hash)` | `user_id`, `filter_hash`, `keyword`, `category_id`, `availability`, `publish_year`, `sort_by`, `search_count`, `last_searched_at` |
| `book_reviews` | `id` | `book_id` → `books(id)` (`CASCADE`), `member_id` → `members(id)` (`SET NULL`) | — | `book_id`, `member_id`, `reviewer_name`, `rating` (`1..5`), `comment`, `created_at` |
| `reservations` | `id` | `book_id` → `books(id)` (`CASCADE`), `member_id` → `members(id)` (`CASCADE`) | `reservation_code` | `reservation_code`, `book_id`, `member_id`, `status`, `reserved_date`, `ready_date`, `expires_at`, `note` |

### Hướng dẫn chạy script khởi tạo & dữ liệu mẫu
- **Cách 1 — phpMyAdmin:**
  1. Mở `http://localhost/phpmyadmin` → tab **Import**.
  2. Chọn và chạy [database/schema.sql](database/schema.sql) trước để tạo CSDL `mini_library` và 8 bảng.
  3. Chọn và chạy [database/seed.sql](database/seed.sql) để nạp dữ liệu mẫu (tài khoản `admin`, thể loại, đầu sách, độc giả, phiếu mượn).
- **Cách 2 — MySQL CLI (XAMPP trên Windows):**
  ```powershell
  C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
  C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
  ```
  *(Nếu tài khoản `root` có mật khẩu, thêm `-p` vào lệnh trên.)*

## 5. Yêu cầu môi trường và cách chạy project ở local
- **Môi trường:** XAMPP (`C:\xampp\htdocs`) hoặc WampServer (`C:\wamp64\www`), Git, trình duyệt web. Chỉ chạy một bộ máy chủ web tại một thời điểm để tránh xung đột cổng.
- **Các bước chạy:**
  1. Clone repository về thư mục web root (ví dụ `C:\xampp\htdocs\laptrinhwebdemo_2026\studenthub`).
  2. Bật Apache và MySQL trong XAMPP Control Panel (hoặc WampServer).
  3. Sao chép `config/database.example.php` thành `config/database.php` và chỉnh thông số kết nối local nếu cần.
  4. Chạy lần lượt `database/schema.sql` rồi `database/seed.sql` theo hướng dẫn ở Mục 4 để tạo CSDL `mini_library` và nạp dữ liệu mẫu.
  5. Mở trình duyệt truy cập:
     - `http://localhost/laptrinhwebdemo_2026/studenthub/public/`
  6. Đăng nhập thủ thư với tài khoản mẫu: `admin` / `1234` (nên đổi mật khẩu ngay sau lần đăng nhập đầu).
  *(Cũng hỗ trợ chạy nhanh bằng SQLite với file `storage/demo.sqlite` qua `'driver' => 'sqlite'` trong `config/database.php`.)*

### Kiểm thử tự động (CLI)
```powershell
php tests/verify.php
php tests/verify_member_tools.php   # Thẻ thư viện, Nhập CSV, Báo cáo thống kê
```
*(Nếu PHP CLI trên Windows chưa bật sẵn extension trong `php.ini`, có thể truyền `-d extension_dir=<php_dir>\ext -d extension=pdo_sqlite -d extension=pdo_mysql -d extension=mbstring -d extension=fileinfo`.)*

### Test case kiểm thử nhập dữ liệu đúng / sai (CRUD thực thể chính `books`)
| STT | Tình huống kiểm thử | Dữ liệu đầu vào | Kết quả mong đợi | Trạng thái |
| :---: | :--- | :--- | :--- | :---: |
| TC1 | **Đúng** — Thêm đầu sách mới hợp lệ | `category_id=1`, `isbn="978-604-123-456-7"`, `title="Lập trình Web PHP"`, `author="Nhóm 6"`, `publish_year=2025`, `total_copies=5` | Lưu thành công vào bảng `books`, `available_copies=5`, hiện thông báo thành công | Đạt |
| TC2 | **Sai** — Bỏ trống trường bắt buộc & ISBN quá ngắn | `title=""`, `author=""`, `isbn="123"`, `publish_year=1800` | Từ chối lưu, trả về lỗi validation tương ứng ở từng trường (`title`, `author`, `isbn`, `publish_year`) | Đạt |
| TC3 | **Sai** — Tổng số bản không phải số nguyên | `total_copies="3.5"` (hoặc `<= 0`) | Từ chối lưu, báo lỗi `total_copies` phải là số nguyên dương | Đạt |
| TC4 | **Sai** — Cập nhật giảm `total_copies` nhỏ hơn số bản đang cho mượn | Sách đang có `3` bản cho mượn, nhập `total_copies=2` | Từ chối cập nhật, báo lỗi không thể giảm tổng số bản thấp hơn số bản đang được mượn | Đạt |
| TC5 | **Sai** — Trùng mã ISBN khi thêm/sửa sách | Nhập `isbn="978-604-001-101-1"` (đã tồn tại trong `seed.sql`) | Bắt ràng buộc `UNIQUE` ở CSDL, không crash, báo lỗi mã ISBN đã tồn tại | Đạt |

## 6. Cấu trúc thư mục dự án
- `public/`: Front Controller (`index.php`), giao diện thử nghiệm (`prototype.php`), CSS (`style.css`, `member-tools.css`, `prototype.css`) và JS (`app.js`, `theme.js`, `prototype.js`).
- `app/Core/`: Luật nghiệp vụ thuần túy (`LibraryRules.php`, `MemberCardRules.php`), kết nối CSDL (`Database.php`), xác thực (`Auth.php`), bảo mật & tiện ích (`Helpers.php`), giỏ mượn sách (`BorrowBasket.php`), đọc & kiểm tra CSV độc giả (`MemberCsvImport.php`, `MemberImportSession.php`), xuất CSV báo cáo (`ReportCsv.php`), sinh mã QR (`QrCodeSvg.php`), mã vạch Code 128 (`BarcodeSvg.php`), vẽ biểu đồ SVG (`SvgBarChart.php`).
- `app/Controllers/`: Các controller điều phối (`BaseController`, `DashboardController`, `BookController`, `CategoryController`, `MemberController`, `MemberToolsController`, `ReportController`, `LoanController`, `ReservationController`, `ReviewController`, `AuthController`).
- `app/Models/`: Tầng truy cập dữ liệu PDO (`BookModel`, `BookReviewModel`, `CategoryModel`, `MemberModel`, `MemberImportModel`, `LoanModel`, `ReservationModel`, `DashboardModel`, `ReportModel`, `SearchHistoryModel`).
- `app/Views/`: Giao diện tách theo module (`auth/`, `books/`, `categories/`, `dashboard/`, `layouts/`, `loans/`, `members/`, `partials/`, `reports/`, `reservations/`, `reviews/`).
- `config/`: Mẫu cấu hình kết nối CSDL (`database.example.php`).
- `database/`: Script tạo cấu trúc CSDL (`schema.sql`) và script nạp dữ liệu mẫu (`seed.sql`).
- `docs/`: Tài liệu thiết kế và ảnh sơ đồ ERD (`erd.svg`).
- `storage/`: Cơ sở dữ liệu SQLite mẫu (`demo.sqlite`) và thư mục lưu ảnh bìa tải lên ở local (`uploads/`).
- `scripts/`: Script tự động thống kê đóng góp (`update-readme-stats.php`).
- `.github/workflows/`: Quy trình CI (`ci.yml`) và tự động cập nhật thống kê đóng góp (`update-contributors.yml`).
- `tests/`: Bộ kiểm thử tự động (`verify.php`, `verify_member_tools.php`).
