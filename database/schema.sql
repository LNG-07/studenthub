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

-- 7. Đánh giá sách
CREATE TABLE IF NOT EXISTS book_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_book (book_id),
    INDEX idx_reviews_member (member_id),
    CONSTRAINT fk_reviews_book FOREIGN KEY (book_id)
        REFERENCES books (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_member FOREIGN KEY (member_id)
        REFERENCES members (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Đặt trước / Giữ chỗ sách khi hết bản in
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
