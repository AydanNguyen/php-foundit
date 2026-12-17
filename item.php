<?php
require __DIR__ . '/lib/bootstrap.php';
$me   = current_user($pdo);
$item = find_item_or_404($pdo, $_GET['id'] ?? null);   // id sai / không tồn tại -> 404
$canManage = can_manage_item($me, $item);

$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<p><a href="index.php">← Về danh sách</a></p>
<article class="detail panel">
  <div class="detail-photo">
    <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
  </div>
  <div class="detail-body">
    <span class="badge badge-<?= e($item['status']) ?> static"><?= e(STATUSES[$item['status']]) ?></span>
    <span class="chip"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?></span>
    <h1><?= e($item['title']) ?></h1>
    <dl class="facts">
      <dt>Nơi nhặt được</dt><dd><?= e($item['location']) ?></dd>
      <dt>Ngày nhặt được</dt><dd><?= e(format_date($item['found_date'])) ?></dd>
      <dt>Người đăng</dt><dd><?= e($item['full_name']) ?> (@<?= e($item['username']) ?>)</dd>
      <dt>Liên hệ</dt>
      <dd>
        <?php if ($me): ?>
          <a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a>
        <?php else: ?>
          <span class="muted"><a href="login.php">Đăng nhập</a> để xem email liên hệ.</span>
        <?php endif; ?>
      </dd>
      <dt>Đăng lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($item['created_at']))) ?></dd>
    </dl>
    <h2>Mô tả</h2>
    <p class="desc"><?= nl2br(e($item['description'])) ?></p>

    <?php if ($canManage): ?>
      <div class="actions">
        <a class="btn ghost" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>
        <form method="post" action="item_status.php" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <?php if ($item['status'] === 'open'): ?>
            <input type="hidden" name="status" value="returned">
            <button class="btn ok">Đánh dấu đã trả</button>
          <?php else: ?>
            <input type="hidden" name="status" value="open">
            <button class="btn ghost">Mở lại tin</button>
          <?php endif; ?>
        </form>
        <form method="post" action="item_delete.php" class="inline"
              onsubmit="return confirm('Xoá tin này? Ảnh cũng sẽ bị xoá.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn danger">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</article>
<?php require __DIR__ . '/partials/footer.php'; ?>
