<?php
// Form dùng chung cho Đăng tin và Sửa tin.
// Cần có: $data, $errors, $submitLabel, $photoRequired; tuỳ chọn: $currentPhoto, $cancelUrl.
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label>Tiêu đề
    <input name="title" value="<?= e($data['title']) ?>" maxlength="120" placeholder="Ví dụ: Ví da màu nâu">
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>

  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category">
          <option value="">— Chọn danh mục —</option>
          <?php foreach (CATEGORIES as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $data['category'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt được
        <input name="found_date" type="date" value="<?= e($data['found_date']) ?>" max="<?= e(date('Y-m-d')) ?>">
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>

  <label>Nơi nhặt được
    <input name="location" value="<?= e($data['location']) ?>" maxlength="100" placeholder="Ví dụ: Thư viện tầng 2">
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>

  <label>Mô tả
    <textarea name="description" rows="5" maxlength="1000" placeholder="Đặc điểm nhận dạng, nơi đang giữ đồ..."><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>

  <label>Ảnh món đồ <?= $photoRequired ? '(bắt buộc' : '(không bắt buộc — chọn để thay ảnh' ?>; JPG/PNG/WEBP, tối đa 2 MB)
    <input type="file" name="photo" accept="image/*">
  </label>
  <?php if (isset($errors['photo'])): ?><p class="err"><?= e($errors['photo']) ?></p><?php endif; ?>

  <?php if (!empty($currentPhoto)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('items', $currentPhoto)) ?>" alt="Ảnh hiện tại">
      <span class="muted small">Ảnh hiện tại</span>
    </div>
  <?php endif; ?>

  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="<?= e($cancelUrl ?? 'index.php') ?>">Huỷ</a>
  </div>
</form>
