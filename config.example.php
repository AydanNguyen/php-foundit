<?php
// Sao chép file này thành config.php rồi sửa phần 'db' cho đúng máy của bạn.
// config.php chứa mật khẩu nên đã nằm trong .gitignore.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'foundit',
        'user' => 'root',
        'pass' => '',
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page'         => 8,                 // số tin mỗi trang
    'login_max_fails'  => 5,                 // số lần sai tối đa trong cửa sổ khoá
    'login_lock_mins'  => 15,
];
