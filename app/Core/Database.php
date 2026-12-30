<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Quản lý kết nối PDO (hỗ trợ MySQL utf8mb4 chuẩn XAMPP/WampServer và SQLite cho kiểm thử).
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $root = dirname(__DIR__, 2);
        $localCfg = $root . '/config/database.php';
        $exampleCfg = $root . '/config/database.example.php';

        $configPath = is_file($localCfg) ? $localCfg : $exampleCfg;
        if (!is_file($configPath)) {
            throw new RuntimeException('Không tìm thấy file cấu hình CSDL trong thư mục config/.');
        }

        $config = require $configPath;
        if (!is_array($config)) {
            throw new RuntimeException('File cấu hình CSDL không hợp lệ.');
        }

        self::$instance = self::connect($config);
        return self::$instance;
    }

    public static function connect(array $config): PDO
    {
        $driver = (string) ($config['driver'] ?? 'mysql');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            if ($driver === 'sqlite') {
                $path = (string) ($config['sqlite_path'] ?? ':memory:');
                $pdo = new PDO('sqlite:' . $path, null, null, $options);
                $pdo->exec('PRAGMA foreign_keys = ON');
                return $pdo;
            }

            $host = (string) ($config['host'] ?? '127.0.0.1');
            $port = (int) ($config['port'] ?? 3306);
            $dbname = (string) ($config['dbname'] ?? 'mini_library');
            $charset = (string) ($config['charset'] ?? 'utf8mb4');
            $username = (string) ($config['username'] ?? 'root');
            $password = (string) ($config['password'] ?? '');

            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);
            $pdo = new PDO($dsn, $username, $password, $options);
            // Bật Strict Mode để từ chối dữ liệu cắt xén ngầm hoặc ngày/giá trị không hợp lệ
            $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
            return $pdo;
        } catch (PDOException $e) {
            $message = $driver === 'sqlite'
                ? 'Không thể kết nối CSDL SQLite. Hãy kiểm tra đường dẫn và quyền truy cập file trong config/database.php.'
                : 'Không thể kết nối CSDL. Hãy kiểm tra MySQL đang chạy, đã tạo database và cấu hình config/database.php.';
            throw new RuntimeException($message, 0, $e);
        }
    }

    /**
     * Khởi tạo lược đồ & dữ liệu mẫu cho SQLite (dùng trong bộ kiểm thử tự động).
     */
    public static function initSqliteSchema(PDO $pdo): void
    {
        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'librarian',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (role IN ('admin', 'librarian'))
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    slug TEXT NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    isbn TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    author TEXT NOT NULL,
    publisher TEXT NULL,
    publish_year INTEGER NULL,
    total_copies INTEGER NOT NULL DEFAULT 1,
    available_copies INTEGER NOT NULL DEFAULT 1,
    shelf_location TEXT NULL,
    cover_image TEXT NULL,
    description TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CHECK (total_copies >= 1 AND available_copies <= total_copies AND available_copies >= 0),
    CHECK (publish_year IS NULL OR publish_year >= 1900)
);

CREATE INDEX IF NOT EXISTS idx_books_cat_available ON books (category_id, available_copies);
CREATE INDEX IF NOT EXISTS idx_books_available_title ON books (available_copies, title);
CREATE INDEX IF NOT EXISTS idx_books_publish_year ON books (publish_year);

CREATE TABLE IF NOT EXISTS members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_code TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (status IN ('active', 'locked'))
);

CREATE INDEX IF NOT EXISTS idx_members_status_name ON members (status, full_name);

CREATE TABLE IF NOT EXISTS loans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    loan_code TEXT NOT NULL UNIQUE,
    book_id INTEGER NOT NULL,
    member_id INTEGER NOT NULL,
    loan_date TEXT NOT NULL,
    due_date TEXT NOT NULL,
    return_date TEXT NULL,
    status TEXT NOT NULL DEFAULT 'borrowed',
    fine_amount INTEGER NOT NULL DEFAULT 0,
    note TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CHECK (due_date >= loan_date),
    CHECK ((status = 'borrowed' AND return_date IS NULL) OR (status = 'returned' AND return_date IS NOT NULL))
);

CREATE INDEX IF NOT EXISTS idx_loans_status_due ON loans (status, due_date);
CREATE INDEX IF NOT EXISTS idx_loans_member_status ON loans (member_id, status, book_id);
CREATE INDEX IF NOT EXISTS idx_loans_book_status ON loans (book_id, status);

CREATE TABLE IF NOT EXISTS user_search_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    filter_hash TEXT NOT NULL,
    keyword TEXT NOT NULL DEFAULT '',
    category_id INTEGER NOT NULL DEFAULT 0,
    availability TEXT NOT NULL DEFAULT '',
    publish_year INTEGER NOT NULL DEFAULT 0,
    sort_by TEXT NOT NULL DEFAULT '',
    search_count INTEGER NOT NULL DEFAULT 1,
    last_searched_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE (user_id, filter_hash)
);

CREATE INDEX IF NOT EXISTS idx_user_search_freq ON user_search_history (user_id, search_count, last_searched_at);

CREATE TABLE IF NOT EXISTS book_reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id INTEGER NOT NULL,
    member_id INTEGER NULL,
    reviewer_name TEXT NOT NULL,
    rating INTEGER NOT NULL,
    comment TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
);

CREATE INDEX IF NOT EXISTS idx_reviews_book ON book_reviews (book_id);
CREATE INDEX IF NOT EXISTS idx_reviews_member ON book_reviews (member_id);
CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_code TEXT NOT NULL UNIQUE,
    book_id INTEGER NOT NULL,
    member_id INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending',
    reserved_date TEXT NOT NULL,
    ready_date TEXT NULL,
    expires_at TEXT NULL,
    note TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CHECK (status IN ('pending', 'ready', 'fulfilled', 'cancelled', 'expired'))
);

CREATE INDEX IF NOT EXISTS idx_reservations_book_status ON reservations (book_id, status, id);
CREATE INDEX IF NOT EXISTS idx_reservations_member_status ON reservations (member_id, status);
CREATE INDEX IF NOT EXISTS idx_reservations_status_expires ON reservations (status, expires_at);

INSERT OR IGNORE INTO users (id, username, password_hash, full_name, role) VALUES
(1, 'admin', '$2y$12$.m5AKdYyKHkZeDWZRjvzo.o7SEsip8W/IZwLR4yr4DHPLGY7sNLnW', 'Thủ thư Quản trị (Nhóm 6)', 'admin');

INSERT OR IGNORE INTO categories (id, name, slug, description) VALUES
(1, 'Công nghệ thông tin', 'cong-nghe-thong-tin', 'Giáo trình lập trình web, cấu trúc dữ liệu, mạng máy tính'),
(2, 'Khoa học dữ liệu & AI', 'khoa-hoc-du-lieu-ai', 'Học máy, trí tuệ nhân tạo, phân tích dữ liệu lớn'),
(3, 'Toán - Kỹ thuật', 'toan-ky-thuat', 'Toán rời rạc, đại số tuyến tính, xác suất thống kê'),
(4, 'Kinh tế & Quản trị', 'kinh-te-quan-tri', 'Quản trị dự án, khởi nghiệp, nguyên lý kinh tế'),
(5, 'Kỹ năng & Ngoại ngữ', 'ky-nang-ngoai-ngu', 'Tiếng Anh chuyên ngành, phương pháp nghiên cứu khoa học');

INSERT OR IGNORE INTO books (id, category_id, isbn, title, author, publisher, publish_year, total_copies, available_copies, shelf_location, description) VALUES
(1, 1, '978-604-001-101-1', 'Lập trình Web với PHP 8 và MySQL', 'Nguyễn Văn An', 'NXB Khoa học & Kỹ thuật', 2024, 5, 4, 'Kệ A1-01', 'Hướng dẫn xây dựng ứng dụng web theo mô hình MVC với PDO và bảo mật cơ bản.'),
(2, 1, '978-604-001-102-8', 'Cấu trúc dữ liệu và Giải thuật', 'Đỗ Xuân Lôi', 'NXB Đại học Quốc gia', 2023, 6, 6, 'Kệ A1-04', 'Danh sách liên kết, cây nhị phân, đồ thị và phân tích độ phức tạp thuật toán.'),
(3, 1, '978-604-001-103-5', 'Hệ quản trị cơ sở dữ liệu quan hệ', 'Lê Tiến Vương', 'NXB Giáo dục', 2023, 4, 3, 'Kệ A1-07', 'Chuẩn hóa lược đồ, đại số quan hệ, giao dịch ACID và tối ưu hóa truy vấn SQL.'),
(4, 1, '978-604-001-104-2', 'Mạng máy tính căn bản', 'Andrew S. Tanenbaum', 'NXB Thông tin & Truyền thông', 2022, 3, 3, 'Kệ A2-02', 'Mô hình OSI, TCP/IP, định tuyến và an toàn mạng nội bộ.'),
(5, 2, '978-604-002-201-8', 'Nhập môn Trí tuệ nhân tạo', 'Từ Minh Phương', 'NXB Bách khoa', 2024, 3, 2, 'Kệ B1-01', 'Tìm kiếm heuristic, biểu diễn tri thức và các mô hình học có giám sát.'),
(6, 2, '978-604-002-202-5', 'Phân tích dữ liệu thực hành với Python', 'Wes McKinney', 'NXB Trẻ', 2024, 4, 4, 'Kệ B1-05', 'Làm sạch, tổng hợp và trực quan hóa dữ liệu thực nghiệm.'),
(7, 3, '978-604-003-301-5', 'Toán rời rạc ứng dụng trong Tin học', 'Nguyễn Đức Nghĩa', 'NXB Giáo dục', 2022, 5, 5, 'Kệ C1-02', 'Logic mệnh đề, tổ hợp, lý thuyết đồ thị và cây khung nhỏ nhất.'),
(8, 5, '978-604-005-501-9', 'Tiếng Anh chuyên ngành Công nghệ thông tin', 'Eric H. Glendinning', 'NXB Oxford', 2023, 4, 4, 'Kệ D2-03', 'Thuật ngữ kỹ thuật phần mềm, đọc hiểu tài liệu đặc tả và báo cáo.');

INSERT OR IGNORE INTO members (id, member_code, full_name, email, phone, status) VALUES
(1, '225002005', 'Nguyễn Trung Kiên', '225002005@student.edu.vn', '0901002005', 'active'),
(2, '225002007', 'Nguyễn Hữu Lâm', '225002007@student.edu.vn', '0901002007', 'active'),
(3, '225002032', 'Trần Tấn Sang', '225002032@student.edu.vn', '0901002032', 'active'),
(4, '225002059', 'Nguyễn Quốc Vượng', '225002059@student.edu.vn', '0901002059', 'active'),
(5, '225001989', 'Nguyễn Minh Hải', '225001989@student.edu.vn', '0901001989', 'active'),
(6, '225001980', 'Nguyễn Huyền Diệu', '225001980@student.edu.vn', '0901001980', 'active');

INSERT OR IGNORE INTO loans (id, loan_code, book_id, member_id, loan_date, due_date, return_date, status, fine_amount, note) VALUES
(1, 'PM-20261210-001', 1, 1, '2026-12-10', '2026-12-24', NULL, 'borrowed', 0, 'Mượn tham khảo đồ án môn Lập trình web'),
(2, 'PM-20261125-002', 3, 2, '2026-11-25', '2026-12-05', NULL, 'borrowed', 0, 'Ôn tập thi cuối kỳ CSDL'),
(3, 'PM-20261120-003', 2, 3, '2026-11-20', '2026-12-04', '2026-12-02', 'returned', 0, 'Đã trả nguyên vẹn'),
(4, 'PM-20261128-004', 5, 4, '2026-11-28', '2026-12-10', NULL, 'borrowed', 0, 'Mượn nghiên cứu chuyên đề AI');
SQL;
        $pdo->exec($sql);
    }
}
