<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);                   // khách -> login.php

$data   = ['title' => '', 'description' => '', 'category' => '', 'location' => '', 'found_date' => date('Y-m-d')];
$errors = [];

if (is_post()) {
    verify_csrf();
    // 1) Validate các trường text
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    // 2) Text đúng rồi mới nhận file; ảnh là bắt buộc khi đăng tin
    $photo = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] === null) {
            $errors['photo'] = 'Vui lòng chọn ảnh món đồ.';
        } else {
            $photo = $up['name'];
        }
    }

    // 3) INSERT: user_id lấy từ session (qua $me), KHÔNG lấy từ $_POST
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, description, category, location, found_date, photo)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $me['id'], $data['title'], $data['description'], $data['category'],
                $data['location'], $data['found_date'], $photo,
            ]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', "Đã đăng tin #$newId. Cảm ơn bạn đã giúp tìm lại đồ!");
            redirect_to("item.php?id=$newId");
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            delete_upload('items', $photo);   // DB lỗi -> dọn file vừa lưu, không để file mồ côi
            $errors['form'] = 'Không lưu được tin. Vui lòng thử lại.';
        }
    }
}

$pageTitle     = 'Đăng tin';
$submitLabel   = 'Đăng tin';
$photoRequired = true;
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Đăng tin nhặt được đồ</h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
