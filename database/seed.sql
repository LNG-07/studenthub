-- Dữ liệu mẫu (Seed Data) cho Chủ đề 2: Hệ thống quản lý thư viện mini (Nhóm 6)
-- Chạy sau khi đã import database/schema.sql

USE mini_library;

SET NAMES utf8mb4;

-- 1. Tài khoản quản trị mặc định
INSERT INTO users (id, username, password_hash, full_name, role) VALUES
(1, 'admin', '$2y$12$.m5AKdYyKHkZeDWZRjvzo.o7SEsip8W/IZwLR4yr4DHPLGY7sNLnW', 'Thủ thư Quản trị (Nhóm 6)', 'admin')
ON DUPLICATE KEY UPDATE username = VALUES(username);

-- 2. Thể loại sách
INSERT INTO categories (id, name, slug, description) VALUES
(1, 'Công nghệ thông tin', 'cong-nghe-thong-tin', 'Giáo trình lập trình web, cấu trúc dữ liệu, mạng máy tính'),
(2, 'Khoa học dữ liệu & AI', 'khoa-hoc-du-lieu-ai', 'Học máy, trí tuệ nhân tạo, phân tích dữ liệu lớn'),
(3, 'Toán - Kỹ thuật', 'toan-ky-thuat', 'Toán rời rạc, đại số tuyến tính, xác suất thống kê'),
(4, 'Kinh tế & Quản trị', 'kinh-te-quan-tri', 'Quản trị dự án, khởi nghiệp, nguyên lý kinh tế'),
(5, 'Kỹ năng & Ngoại ngữ', 'ky-nang-ngoai-ngu', 'Tiếng Anh chuyên ngành, phương pháp nghiên cứu khoa học')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 3. Đầu sách
INSERT INTO books (id, category_id, isbn, title, author, publisher, publish_year, total_copies, available_copies, shelf_location, description) VALUES
(1, 1, '978-604-001-101-1', 'Lập trình Web với PHP 8 và MySQL', 'Nguyễn Văn An', 'NXB Khoa học & Kỹ thuật', 2024, 5, 4, 'Kệ A1-01', 'Hướng dẫn xây dựng ứng dụng web theo mô hình MVC với PDO và bảo mật cơ bản.'),
(2, 1, '978-604-001-102-8', 'Cấu trúc dữ liệu và Giải thuật', 'Đỗ Xuân Lôi', 'NXB Đại học Quốc gia', 2023, 6, 6, 'Kệ A1-04', 'Danh sách liên kết, cây nhị phân, đồ thị và phân tích độ phức tạp thuật toán.'),
(3, 1, '978-604-001-103-5', 'Hệ quản trị cơ sở dữ liệu quan hệ', 'Lê Tiến Vương', 'NXB Giáo dục', 2023, 4, 3, 'Kệ A1-07', 'Chuẩn hóa lược đồ, đại số quan hệ, giao dịch ACID và tối ưu hóa truy vấn SQL.'),
(4, 1, '978-604-001-104-2', 'Mạng máy tính căn bản', 'Andrew S. Tanenbaum', 'NXB Thông tin & Truyền thông', 2022, 3, 3, 'Kệ A2-02', 'Mô hình OSI, TCP/IP, định tuyến và an toàn mạng nội bộ.'),
(5, 2, '978-604-002-201-8', 'Nhập môn Trí tuệ nhân tạo', 'Từ Minh Phương', 'NXB Bách khoa', 2024, 3, 2, 'Kệ B1-01', 'Tìm kiếm heuristic, biểu diễn tri thức và các mô hình học có giám sát.'),
(6, 2, '978-604-002-202-5', 'Phân tích dữ liệu thực hành với Python', 'Wes McKinney', 'NXB Trẻ', 2024, 4, 4, 'Kệ B1-05', 'Làm sạch, tổng hợp và trực quan hóa dữ liệu thực nghiệm.'),
(7, 3, '978-604-003-301-5', 'Toán rời rạc ứng dụng trong Tin học', 'Nguyễn Đức Nghĩa', 'NXB Giáo dục', 2022, 5, 5, 'Kệ C1-02', 'Logic mệnh đề, tổ hợp, lý thuyết đồ thị và cây khung nhỏ nhất.'),
(8, 5, '978-604-005-501-9', 'Tiếng Anh chuyên ngành Công nghệ thông tin', 'Eric H. Glendinning', 'NXB Oxford', 2023, 4, 4, 'Kệ D2-03', 'Thuật ngữ kỹ thuật phần mềm, đọc hiểu tài liệu đặc tả và báo cáo.')
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- 4. Độc giả
INSERT INTO members (id, member_code, full_name, email, phone, status) VALUES
(1, '225002005', 'Nguyễn Trung Kiên', '225002005@student.edu.vn', '0901002005', 'active'),
(2, '225002007', 'Nguyễn Hữu Lâm', '225002007@student.edu.vn', '0901002007', 'active'),
(3, '225002032', 'Trần Tấn Sang', '225002032@student.edu.vn', '0901002032', 'active'),
(4, '225002059', 'Nguyễn Quốc Vượng', '225002059@student.edu.vn', '0901002059', 'active'),
(5, '225001989', 'Nguyễn Minh Hải', '225001989@student.edu.vn', '0901001989', 'active'),
(6, '225001980', 'Nguyễn Huyền Diệu', '225001980@student.edu.vn', '0901001980', 'active')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- 5. Phiếu mượn / trả sách
INSERT INTO loans (id, loan_code, book_id, member_id, loan_date, due_date, return_date, status, fine_amount, note) VALUES
(1, 'PM-20261210-001', 1, 1, '2026-12-10', '2026-12-24', NULL, 'borrowed', 0, 'Mượn tham khảo đồ án môn Lập trình web'),
(2, 'PM-20261125-002', 3, 2, '2026-11-25', '2026-12-05', NULL, 'borrowed', 0, 'Ôn tập thi cuối kỳ CSDL'),
(3, 'PM-20261120-003', 2, 3, '2026-11-20', '2026-12-04', '2026-12-02', 'returned', 0, 'Đã trả nguyên vẹn'),
(4, 'PM-20261128-004', 5, 4, '2026-11-28', '2026-12-10', NULL, 'borrowed', 0, 'Mượn nghiên cứu chuyên đề AI')
ON DUPLICATE KEY UPDATE loan_code = VALUES(loan_code);
