<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// Chỉ tin của chính mình: user_id lấy từ người đang đăng nhập
$stmt = $pdo->prepare(
    'SELECT id, title, category, location, found_date, status, photo
     FROM items WHERE user_id = ?
     ORDER BY found_date DESC, id DESC'
);
$stmt->execute([$me['id']]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'open'), 0) AS open_count,
            COALESCE(SUM(status = 'returned'), 0) AS returned_count
     FROM items WHERE user_id = ?"
);
$stmt->execute([$me['id']]);
$stats = $stmt->fetch();

$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Tin của tôi</h1><p class="muted">Các tin do @<?= e($me['username']) ?> đăng</p></div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>

<section class="stats">
  <div class="panel stat"><strong><?= (int)$stats['total'] ?></strong><span>Tổng số tin</span></div>
  <div class="panel stat"><strong><?= (int)$stats['open_count'] ?></strong><span>Chưa có người nhận</span></div>
  <div class="panel stat"><strong><?= (int)$stats['returned_count'] ?></strong><span>Đã trả lại</span></div>
</section>

<?php if (!$items): ?>
  <div class="panel empty">Bạn chưa đăng tin nào.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $it): ?>
      <?php require __DIR__ . '/partials/item_card.php'; ?>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
