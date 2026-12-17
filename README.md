# FoundIt — Campus Lost & Found (PHPLab03)

Ứng dụng PHP thuần (không framework) cho sinh viên đăng tin nhặt được đồ trong khuôn viên trường.
Chủ đề: PDO, CRUD, prepared statements, authentication, authorization (RBAC + quyền sở hữu), upload ảnh an toàn.

## Yêu cầu

- PHP 8.0 trở lên với các extension `pdo_mysql`, `fileinfo`, `mbstring` (XAMPP có sẵn)
- MySQL 5.7+ hoặc MariaDB 10.3+

## Cách chạy

1. Đặt thư mục vào `htdocs` của XAMPP (ví dụ `/Applications/XAMPP/htdocs/foundit` hoặc `C:\xampp\htdocs\foundit`).
2. Start **Apache** và **MySQL** trong XAMPP Control Panel.
3. Tạo database: mở `http://localhost/phpmyadmin` → tab **SQL** → dán toàn bộ `database/schema.sql` → **Go**
   (hoặc `mysql -u root < database/schema.sql`).
4. Sao chép `config.example.php` thành `config.php`, sửa thông tin DB nếu khác mặc định (`root`, mật khẩu rỗng, cổng 3306).
5. Mở `http://localhost/foundit/`.

Không có XAMPP Apache: `php -S localhost:8000` trong thư mục dự án rồi mở `http://localhost:8000/`.

## Tài khoản mẫu

| Username  | Mật khẩu  | Vai trò |
|-----------|-----------|---------|
| admin     | Admin@123 | admin   |
| an_nguyen | An@12345  | user    |
| binh_tran | Binh@1234 | user    |

## Cấu trúc

```
foundit/
├── config.example.php      mẫu cấu hình (config.php thật nằm trong .gitignore)
├── index.php               danh sách: tìm kiếm, lọc danh mục/trạng thái, phân trang 8 tin/trang
├── item.php                chi tiết tin (email người đăng chỉ hiện khi đã đăng nhập)
├── item_create.php         đăng tin + ảnh bắt buộc
├── item_edit.php           sửa tin, thay ảnh (chủ tin hoặc admin)
├── item_status.php         POST: open ↔ returned (chủ tin hoặc admin)
├── item_delete.php         POST: xoá tin + file ảnh (chủ tin hoặc admin)
├── my_items.php            tin của tôi + thống kê
├── register.php · login.php · logout.php · profile.php
├── admin_users.php         admin: danh sách user, số tin, nâng/hạ vai trò
├── database/schema.sql     tạo DB foundit, bảng users/items/login_attempts + dữ liệu mẫu
├── lib/                    bootstrap, db (PDO), functions (validate_item, CSRF...), auth, upload
├── partials/               header, footer, item_form, item_card
├── uploads/                items/, avatars/ (+ .htaccess cấm chạy script)
├── sample-images/          ảnh để thử upload (shell.jpg giả mạo, big-photo.jpg > 2 MB)
└── assets/style.css
```

## Điểm bảo mật chính

- Mọi câu SQL có dữ liệu người dùng dùng prepared statement; `category`/`status` so với whitelist.
- Mật khẩu chỉ lưu bằng `password_hash()`; đăng nhập dùng `password_verify()` và `session_regenerate_id(true)`.
- Sửa / xoá / đổi trạng thái kiểm tra quyền sở hữu ở server (`require_item_owner()`): 404 nếu không có tin, 403 nếu không phải chủ tin hay admin.
- Xoá và đổi trạng thái chỉ nhận POST + CSRF (GET → 405, sai token → 403).
- Upload qua 5 cửa: lỗi upload, dung lượng ≤ 2 MB, kiểu thật bằng `finfo`, tên ngẫu nhiên `random_bytes`, `move_uploaded_file`.
- Mọi output qua `e()` (`htmlspecialchars`).
- Làm thêm: khoá đăng nhập 15 phút sau 5 lần sai liên tiếp (bảng `login_attempts`).
# PHPLab03
