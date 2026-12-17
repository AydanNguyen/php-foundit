<?php
require __DIR__ . '/lib/bootstrap.php';
require_post();                              // đăng xuất qua nút POST, không qua link GET
verify_csrf();

logout_user();
session_start();                             // mở phiên MỚI chỉ để mang flash message
session_regenerate_id(true);
flash('success', 'Bạn đã đăng xuất.');
redirect_to('login.php');
