<?php
// Mẫu cấu hình kết nối CSDL local - sao chép thành config/database.php khi chạy trên máy cá nhân
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'mini_library',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```[cite: 7, 27, 30, 31, 37]

2. Tạo file `database\schema.sql` tại `C:\xampp\htdocs\laptrinhwebdemo_2026\studenthub\database\schema.sql` làm khung khởi tạo cơ sở dữ liệu dùng `utf8mb4` cho **Hệ thống quản lý thư viện mini** (chờ nhóm bổ sung đầy đủ bảng, khóa ngoại và dữ liệu mẫu):

```sql
-- Khung script khởi tạo CSDL cho Chủ đề 2: Hệ thống quản lý thư viện mini
-- Nhóm 6 sẽ bổ sung đầy đủ các bảng, khóa chính, khóa ngoại và dữ liệu mẫu trong quá trình làm bài.

CREATE DATABASE IF NOT EXISTS mini_library
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE mini_library;
```[cite: 4, 7, 12, 27, 30, 31, 37]
