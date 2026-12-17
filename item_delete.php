<?php
require __DIR__ . '/lib/bootstrap.php';
require_login($pdo);
require_post();                              // xoá bằng link GET -> 405
verify_csrf();                               // thiếu / sai token -> 403

// Ẩn nút Xoá trên giao diện chưa đủ: file này tự kiểm tra quyền sở hữu
[$me, $item] = require_item_owner($pdo, $_POST['id'] ?? null);

$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([$item['id']]);

if ($stmt->rowCount() === 1) {
    delete_upload('items', $item['photo']);  // xoá dòng xong mới xoá file
    flash('success', "Đã xoá tin #{$item['id']}.");
} else {
    flash('error', "Không tìm thấy tin #{$item['id']}.");
}
redirect_to(is_admin($me) && (int)$item['user_id'] !== (int)$me['id'] ? 'index.php' : 'my_items.php');
