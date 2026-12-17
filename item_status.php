<?php
require __DIR__ . '/lib/bootstrap.php';
require_login($pdo);
require_post();                              // GET -> 405
verify_csrf();                               // thiếu / sai token -> 403

[$me, $item] = require_item_owner($pdo, $_POST['id'] ?? null);   // không phải chủ tin/admin -> 403

$status = (string)($_POST['status'] ?? '');
if (!isset(STATUSES[$status])) {
    flash('error', 'Trạng thái không hợp lệ.');
    redirect_to("item.php?id={$item['id']}");
}

$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$status, $item['id']]);

flash('success', $status === 'returned'
    ? "Tin #{$item['id']} đã được đánh dấu là đã trả lại."
    : "Tin #{$item['id']} đã được mở lại.");
redirect_to("item.php?id={$item['id']}");
