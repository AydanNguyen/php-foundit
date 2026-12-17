<?php
require __DIR__ . '/lib/bootstrap.php';

// 1) Đọc tham số GET; category/status chỉ nhận giá trị trong whitelist, giá trị lạ bị bỏ qua
$q        = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? '');
$status   = (string)($_GET['status'] ?? 'open');
$page     = max(1, (int)($_GET['page'] ?? 1));

if (!isset(CATEGORIES[$category])) {
    $category = '';                          // '' = mọi danh mục
}
if ($status !== 'all' && !isset(STATUSES[$status])) {
    $status = 'open';                        // mặc định chỉ hiện tin chưa trả
}

// 2) Ghép WHERE: câu SQL chỉ chứa placeholder, giá trị nằm trong $params
$conds  = [];
$params = [];
if ($q !== '') {
    // Prepare thật (EMULATE_PREPARES=false) không cho dùng lại một tên placeholder hai lần
    $conds[] = '(i.title LIKE :q_title OR i.location LIKE :q_location)';
    $params[':q_title']    = '%' . $q . '%';
    $params[':q_location'] = '%' . $q . '%';
}
if ($category !== '') {
    $conds[] = 'i.category = :category';
    $params[':category'] = $category;
}
if ($status !== 'all') {
    $conds[] = 'i.status = :status';
    $params[':status'] = $status;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

// 3) Đếm tổng để tính số trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$perPage = (int)$config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;

// 4) Lấy một trang: LIMIT/OFFSET là số nguyên -> PARAM_INT
$sql = "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo
        FROM items i
        $where
        ORDER BY i.found_date DESC, i.id DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$pageTitle = 'Tin nhặt được';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ nhặt được trong khuôn viên</h1>
    <p class="muted"><?= $total ?> tin<?= $q !== '' ? ' khớp với “' . e($q) . '”' : '' ?></p>
  </div>
  <?php if ($me): ?>
    <a class="btn" href="item_create.php">+ Đăng tin</a>
  <?php endif; ?>
</section>

<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tiêu đề hoặc nơi nhặt...">
  <select name="category">
    <option value="">Mọi danh mục</option>
    <?php foreach (CATEGORIES as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $category === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <?php foreach (['open' => 'Chưa có người nhận', 'returned' => 'Đã trả lại', 'all' => 'Mọi trạng thái'] as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
  <?php if ($q !== '' || $category !== '' || $status !== 'open'): ?>
    <a class="btn ghost" href="index.php">Xoá lọc</a>
  <?php endif; ?>
</form>

<?php if (!$items): ?>
  <div class="panel empty">Không tìm thấy tin nào.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $it): ?>
      <?php require __DIR__ . '/partials/item_card.php'; ?>
    <?php endforeach; ?>
  </section>

  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php $url = 'index.php?' . http_build_query(['q' => $q, 'category' => $category, 'status' => $status, 'page' => $i]); ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
