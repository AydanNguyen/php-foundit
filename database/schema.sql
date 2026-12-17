-- FoundIt — Campus Lost & Found — PHPLab03
-- Chạy toàn bộ file này trong phpMyAdmin (tab SQL) hoặc:
--   mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

-- Người dùng: không có cột password, chỉ lưu bản băm.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tin nhặt được đồ. photo chỉ lưu tên file ngẫu nhiên trong uploads/items.
CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120)  NOT NULL,
  description VARCHAR(1000) NOT NULL,
  category    VARCHAR(20)   NOT NULL,
  location    VARCHAR(100)  NOT NULL,
  found_date  DATE          NOT NULL,
  status      ENUM('open','returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100)  NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_items_status_date (status, found_date),
  INDEX idx_items_category (category),
  INDEX idx_items_user (user_id)
) ENGINE=InnoDB;

-- Phần làm thêm: ghi lại lần đăng nhập sai để khoá tạm (chống brute force).
CREATE TABLE login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(30) NOT NULL,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts_lookup (username, ip, attempted_at)
) ENGINE=InnoDB;

-- Tài khoản mẫu (chỉ dùng để học):
--   admin     / Admin@123  (role admin — Phòng Công tác Sinh viên)
--   an_nguyen / An@12345   (role user)
--   binh_tran / Binh@1234  (role user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin', 'ctsv@foundit.local', 'Phòng Công tác Sinh viên', '$2y$10$4V.FIKYStAqxYHRpYc0Ze../Mr2yU3JI./.F6VV0sstAlb/s0bxba', 'admin'),
 ('an_nguyen', 'an@foundit.local',   'Nguyễn Văn An',            '$2y$10$fffld9y34EIkicI7DLvO/.E5FnAFLc73kUaKWXwIc0h6vr1cVwE.u', 'user'),
 ('binh_tran', 'binh@foundit.local', 'Trần Thị Bình',            '$2y$10$TNUgv1dDotDHDCC80t3w9e.Abt377G7YfDoixPHUzDzGcFjGkVhWO', 'user');

INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES
 (2, 'Ví da màu nâu',              'Ví da nam màu nâu, bên trong có ít tiền mặt và vài thẻ ngân hàng.',  'wallet',      'Căng tin khu A',          '2026-12-01', 'open',     'seed-01.jpg'),
 (2, 'Thẻ sinh viên K23',          'Thẻ sinh viên khoá 23, họ tên bắt đầu bằng chữ L.',                 'documents',   'Thư viện tầng 2',         '2026-12-03', 'open',     'seed-02.jpg'),
 (3, 'Chùm chìa khoá xe máy',      'Chùm 3 chìa khoá, có móc khoá hình con mèo.',                      'other',       'Bãi giữ xe cổng B',       '2026-12-04', 'open',     'seed-03.jpg'),
 (3, 'Tai nghe Bluetooth trắng',   'Tai nghe không dây màu trắng, còn trong hộp sạc.',                  'electronics', 'Phòng học A3-201',        '2026-12-05', 'open',     'seed-04.jpg'),
 (2, 'Áo khoác đồng phục',         'Áo khoác đồng phục size L, có tên thêu ở cổ áo.',                   'clothing',    'Sân bóng đá',             '2026-12-06', 'returned', 'seed-05.jpg'),
 (3, 'Sạc laptop 65W',             'Củ sạc laptop USB-C 65W màu đen.',                                  'electronics', 'Phòng máy B1-105',        '2026-12-07', 'open',     'seed-06.jpg'),
 (2, 'Bình nước giữ nhiệt',        'Bình giữ nhiệt màu xanh, dung tích 500ml.',                         'other',       'Hội trường lớn',          '2026-12-08', 'open',     'seed-07.jpg'),
 (3, 'Căn cước công dân',          'CCCD gắn chip, đã được niêm phong, liên hệ để xác minh.',           'documents',   'Phòng Công tác Sinh viên','2026-12-09', 'open',     'seed-08.jpg'),
 (2, 'Balo đen có laptop',         'Balo màu đen, bên trong có laptop và sách giáo trình.',             'clothing',    'Thư viện tầng 1',         '2026-12-10', 'open',     'seed-09.jpg'),
 (3, 'Chuột không dây',            'Chuột không dây màu xanh lá, kèm đầu thu USB.',                     'electronics', 'Phòng học A2-104',        '2026-12-11', 'returned', 'seed-10.jpg'),
 (2, 'Ví nữ màu hồng',             'Ví cầm tay màu hồng, có ảnh thẻ bên trong.',                        'wallet',      'Nhà xe khu C',            '2026-12-12', 'open',     'seed-11.jpg'),
 (3, 'Bàn phím cơ mini',           'Bàn phím cơ 60% màu cam, đèn RGB.',                                 'electronics', 'Câu lạc bộ Tin học',      '2026-12-13', 'open',     'seed-12.jpg');
