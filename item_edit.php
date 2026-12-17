<?php
require __DIR__ . '/lib/bootstrap.php';
// Gác cửa: chưa đăng nhập -> login; không có tin -> 404; không phải chủ tin/admin -> 403
[$me, $item] = require_item_owner($pdo, $_GET['id'] ?? null);

$data = [
    'title'       => $item['title'],
    'description' => $item['description'],
    'category'    => $item['category'],
    'location'    => $item['location'],
    'found_date'  => $item['found_date'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    // Ảnh không bắt buộc khi sửa: không chọn -> giữ ảnh cũ
    $photo = $item['photo'];
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $photo = $up['name'];
        }
    }

    if (!$errors) {
        try {
            // WHERE dùng id của tin đã qua gác cửa, không dùng id từ form
            $stmt = $pdo->prepare(
                'UPDATE items SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['title'], $data['description'], $data['category'],
                $data['location'], $data['found_date'], $photo, $item['id'],
            ]);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($photo !== $item['photo']) {
                delete_upload('items', $photo);
            }
            $errors['form'] = 'Không lưu được thay đổi. Vui lòng thử lại.';
        }
        if (!$errors) {
            if ($photo !== $item['photo']) {
                delete_upload('items', $item['photo']);   // DB đã cập nhật xong mới xoá ảnh cũ
            }
            flash('success', "Đã cập nhật tin #{$item['id']}.");
            redirect_to("item.php?id={$item['id']}");
        }
    }
}

$pageTitle     = 'Sửa tin';
$submitLabel   = 'Cập nhật';
$photoRequired = false;
$currentPhoto  = $item['photo'];
$cancelUrl     = "item.php?id={$item['id']}";
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Sửa tin #<?= (int)$item['id'] ?></h1>
    <?php if ((int)$item['user_id'] !== (int)$me['id']): ?>
      <p class="muted">Bạn đang sửa tin của @<?= e($item['username']) ?> với quyền admin.</p>
    <?php endif; ?>
  </div>
</section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
