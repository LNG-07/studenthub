# Hệ thống quản lý thư viện mini (Nhóm 6)

Khung dự án ban đầu cho bài tập lớn học phần Lập trình web — **Chủ đề 2: Hệ thống quản lý thư viện mini**, phục vụ các thành viên tự phát triển và đóng góp mã nguồn.

## 1. Thành viên Nhóm 6
- Nguyễn Trung Kiên — MSSV: `225002005` — *Chưa phân công*
- Nguyễn Hữu Lâm — MSSV: `225002007` — *Chưa phân công*
- Trần Tấn Sang — MSSV: `225002032` — *Chưa phân công*
- Nguyễn Quốc Vượng — MSSV: `225002059` — *Chưa phân công*
- Nguyễn Minh Hải — MSSV: `225001989` — *Chưa phân công*
- Nguyễn Huyền Diệu — MSSV: `225001980` — *Chưa phân công*

## 2. Mô tả bài toán và phạm vi hiện tại
- **Đề tài dự kiến:** Chủ đề 2 — Hệ thống quản lý thư viện mini.
- **Hiện trạng:** Mới dựng khung cấu trúc thư mục, trang vào tạm thời, trang giới thiệu nhóm và file mẫu cấu hình/CSDL; chưa hoàn thiện chức năng nghiệp vụ.

## 3. Công nghệ định hướng
- PHP 8.x, MySQL (`utf8mb4`), PDO, mô hình MVC, HTML5, CSS3, JavaScript.

## 4. Yêu cầu môi trường và cách chạy project ở local
- **Môi trường:** XAMPP (`C:\xampp\htdocs`) hoặc WampServer (`C:\wamp64\www`), Git (kèm Git GUI), trình duyệt web. Chỉ chạy một bộ máy chủ web tại một thời điểm để tránh xung đột cổng.
- **Các bước chạy:**
  1. Clone repository về thư mục web root (ví dụ `C:\xampp\htdocs\laptrinhwebdemo_2026\studenthub`).
  2. Bật Apache và MySQL trong XAMPP Control Panel (hoặc WampServer).
  3. Sao chép `config/database.example.php` thành `config/database.php` và chỉnh thông số kết nối local nếu cần.
  4. Tạo CSDL và import `database/schema.sql` (khi đã cập nhật đủ cấu trúc bảng).
  5. Mở trình duyệt truy cập:
     - `http://localhost/laptrinhwebdemo_2026/studenthub/public/`
     - `http://localhost/laptrinhwebdemo_2026/studenthub/public/about.php`

## 5. Cấu trúc thư mục khung
- `public/`: Điểm vào (`index.php`), trang giới thiệu (`about.php`) và tài nguyên tĩnh (`assets/css/style.css`).
- `app/`: Các thư mục khung `Controllers`, `Models`, `Views`.
- `config/`: Mẫu cấu hình kết nối CSDL (`database.example.php`).
- `database/`: Script khởi tạo CSDL (`schema.sql`).
- `storage/uploads/`: Thư mục lưu file tải lên ở local.
```[cite: 2, 4, 6, 7, 12, 27, 30, 31, 33, 37, 38]
