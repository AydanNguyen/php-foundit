<?php
declare(strict_types=1);
// Tạo biến $pdo dùng chung cho mọi trang.

$db  = $config['db'];
$dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lỗi SQL -> exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // $row['title']
        PDO::ATTR_EMULATE_PREPARES   => false,                  // prepare thật ở MySQL
    ]);
} catch (PDOException $ex) {
    error_log('DB connection failed: ' . $ex->getMessage()); // chi tiết: cho lập trình viên
    http_response_code(500);
    exit('Không kết nối được cơ sở dữ liệu. Vui lòng thử lại sau.'); // câu chung: cho người dùng
}
