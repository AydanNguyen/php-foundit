<?php
// Một thẻ tin trong lưới. Cần có: $it (id, title, category, location, found_date, status, photo).
?>
<article class="card">
  <a class="thumb" href="item.php?id=<?= (int)$it['id'] ?>">
    <img src="<?= e(upload_url('items', $it['photo'])) ?>" alt="<?= e($it['title']) ?>">
    <span class="badge badge-<?= e($it['status']) ?>"><?= e(STATUSES[$it['status']] ?? $it['status']) ?></span>
  </a>
  <div class="card-body">
    <span class="chip"><?= e(CATEGORIES[$it['category']] ?? $it['category']) ?></span>
    <h3><a href="item.php?id=<?= (int)$it['id'] ?>"><?= e($it['title']) ?></a></h3>
    <p class="muted small">📍 <?= e($it['location']) ?></p>
    <p class="muted small">📅 <?= e(format_date($it['found_date'])) ?> · #<?= (int)$it['id'] ?></p>
  </div>
</article>
