-- Script khởi tạo CSDL cho Chủ đề 2: Hệ thống quản lý thư viện mini (Nhóm 6)
-- Tương thích MySQL 8.x / MariaDB (XAMPP, WampServer) với bảng mã utf8mb4

CREATE DATABASE IF NOT EXISTS mini_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mini_library;

SET NAMES utf8mb4;

-- 1. [Thành viên: Nguyễn Hữu Lâm] Tài khoản thủ thư / quản trị (InnoDB hỗ trợ khóa ngoại & transaction; utf8mb4 lưu tiếng Việt đầy đủ)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    role ENUM('admin', 'librarian') NOT NULL DEFAULT 'librarian',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Thể loại sách
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Đầu sách
CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    isbn VARCHAR(20) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    publisher VARCHAR(150) NULL,
    publish_year SMALLINT UNSIGNED NULL,
    total_copies INT UNSIGNED NOT NULL DEFAULT 1,
    available_copies INT UNSIGNED NOT NULL DEFAULT 1,
    shelf_location VARCHAR(50) NULL,
    cover_image VARCHAR(255) NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- [Thành viên: Nguyễn Hữu Lâm] Composite INDEX giúp lọc sách theo thể loại + tình trạng còn/hết nhanh hơn
    INDEX idx_books_cat_available (category_id, available_copies),
    INDEX idx_books_available_title (available_copies, title),
    INDEX idx_books_publish_year (publish_year),
    -- [Thành viên: Nguyễn Hữu Lâm] ON DELETE RESTRICT: chặn xóa thể loại nếu vẫn còn sách thuộc thể loại đó
    CONSTRAINT fk_books_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    -- [Thành viên: Nguyễn Hữu Lâm] CHECK constraint đảm bảo nghiệp vụ ở tầng DB: tổng bản >= 1 và số bản khả dụng không vượt tổng bản
    CONSTRAINT chk_books_copies CHECK (total_copies >= 1 AND available_copies <= total_copies),
    CONSTRAINT chk_books_publish_year CHECK (publish_year IS NULL OR publish_year >= 1900)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Độc giả (sinh viên / giảng viên)
CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_code VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    status ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_members_status_name (status, full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Phiếu mượn / trả sách (fine_amount tính bằng VNĐ nguyên)
CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_code VARCHAR(30) NOT NULL UNIQUE,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('borrowed', 'returned') NOT NULL DEFAULT 'borrowed',
    fine_amount INT UNSIGNED NOT NULL DEFAULT 0,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_loans_status_due (status, due_date),
    INDEX idx_loans_member_status (member_id, status, book_id),
    INDEX idx_loans_book_status (book_id, status),
    CONSTRAINT fk_loans_book FOREIGN KEY (book_id)
        REFERENCES books (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id)
        REFERENCES members (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    -- [Thành viên: Nguyễn Hữu Lâm] CHECK đảm bảo ngày hẹn trả >= ngày mượn và trạng thái 'borrowed'/'returned' luôn khớp với return_date
    CONSTRAINT chk_loans_dates CHECK (due_date >= loan_date),
    CONSTRAINT chk_loans_status_return CHECK (
        (status = 'borrowed' AND return_date IS NULL)
        OR (status = 'returned' AND return_date IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Lịch sử tìm kiếm & bộ lọc hay dùng theo tài khoản
CREATE TABLE IF NOT EXISTS user_search_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    filter_hash CHAR(64) NOT NULL,
    keyword VARCHAR(150) NOT NULL DEFAULT '',
    category_id INT UNSIGNED NOT NULL DEFAULT 0,
    availability VARCHAR(20) NOT NULL DEFAULT '',
    publish_year SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    sort_by VARCHAR(30) NOT NULL DEFAULT '',
    search_count INT UNSIGNED NOT NULL DEFAULT 1,
    last_searched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_search (user_id, filter_hash),
    INDEX idx_user_search_freq (user_id, search_count, last_searched_at),
    CONSTRAINT fk_search_history_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DỮ LIỆU MẪU (SEED DATA)
-- ============================================================

-- Tài khoản quản trị mặc định
INSERT INTO users (id, username, password_hash, full_name, role) VALUES
(1, 'admin', '$2y$12$.m5AKdYyKHkZeDWZRjvzo.o7SEsip8W/IZwLR4yr4DHPLGY7sNLnW', 'Thủ thư Quản trị (Nhóm 6)', 'admin')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO categories (id, name, slug, description) VALUES
(1, 'Công nghệ thông tin', 'cong-nghe-thong-tin', 'Giáo trình lập trình web, cấu trúc dữ liệu, mạng máy tính'),
(2, 'Khoa học dữ liệu & AI', 'khoa-hoc-du-lieu-ai', 'Học máy, trí tuệ nhân tạo, phân tích dữ liệu lớn'),
(3, 'Toán - Kỹ thuật', 'toan-ky-thuat', 'Toán rời rạc, đại số tuyến tính, xác suất thống kê'),
(4, 'Kinh tế & Quản trị', 'kinh-te-quan-tri', 'Quản trị dự án, khởi nghiệp, nguyên lý kinh tế'),
(5, 'Kỹ năng & Ngoại ngữ', 'ky-nang-ngoai-ngu', 'Tiếng Anh chuyên ngành, phương pháp nghiên cứu khoa học')
ON DUPLICATE KEY UPDATE name = VALUES(name);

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

INSERT INTO members (id, member_code, full_name, email, phone, status) VALUES
(1, '225002005', 'Nguyễn Trung Kiên', '225002005@student.edu.vn', '0901002005', 'active'),
(2, '225002007', 'Nguyễn Hữu Lâm', '225002007@student.edu.vn', '0901002007', 'active'),
(3, '225002032', 'Trần Tấn Sang', '225002032@student.edu.vn', '0901002032', 'active'),
(4, '225002059', 'Nguyễn Quốc Vượng', '225002059@student.edu.vn', '0901002059', 'active'),
(5, '225001989', 'Nguyễn Minh Hải', '225001989@student.edu.vn', '0901001989', 'active'),
(6, '225001980', 'Nguyễn Huyền Diệu', '225001980@student.edu.vn', '0901001980', 'active')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO loans (id, loan_code, book_id, member_id, loan_date, due_date, return_date, status, fine_amount, note) VALUES
(1, 'PM-20261210-001', 1, 1, '2026-12-10', '2026-12-24', NULL, 'borrowed', 0, 'Mượn tham khảo đồ án môn Lập trình web'),
(2, 'PM-20261125-002', 3, 2, '2026-11-25', '2026-12-05', NULL, 'borrowed', 0, 'Ôn tập thi cuối kỳ CSDL'),
(3, 'PM-20261120-003', 2, 3, '2026-11-20', '2026-12-04', '2026-12-02', 'returned', 0, 'Đã trả nguyên vẹn'),
(4, 'PM-20261128-004', 5, 4, '2026-11-28', '2026-12-10', NULL, 'borrowed', 0, 'Mượn nghiên cứu chuyên đề AI')
ON DUPLICATE KEY UPDATE loan_code = VALUES(loan_code);

CREATE TABLE IF NOT EXISTS book_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_book (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Đặt trước / Giữ chỗ sách khi hết bản in
CREATE TABLE IF NOT EXISTS reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_code VARCHAR(30) NOT NULL UNIQUE,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'ready', 'fulfilled', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
    reserved_date DATE NOT NULL,
    ready_date DATE NULL,
    expires_at DATE NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reservations_book_status (book_id, status, id),
    INDEX idx_reservations_member_status (member_id, status),
    INDEX idx_reservations_status_expires (status, expires_at),
    CONSTRAINT fk_reservations_book FOREIGN KEY (book_id)
        REFERENCES books (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reservations_member FOREIGN KEY (member_id)
        REFERENCES members (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
