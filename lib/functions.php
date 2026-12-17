<?php
declare(strict_types=1);

/** Danh mục cố định (whitelist): khoá lưu trong DB => nhãn hiển thị. */
const CATEGORIES = [
    'electronics' => 'Đồ điện tử',
    'documents'   => 'Giấy tờ / thẻ',
    'wallet'      => 'Ví / tiền',
    'clothing'    => 'Quần áo / balo',
    'other'       => 'Khác',
];

/** Trạng thái tin, khớp với ENUM('open','returned') trong DB. */
const STATUSES = [
    'open'     => 'Chưa có người nhận',
    'returned' => 'Đã trả lại',
];

/** Escape mọi thứ trước khi in ra HTML (chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). PHP 8.0 chưa có kiểu never. */
function redirect_to(string $path): void
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Endpoint chỉ nhận POST: GET hay method khác -> 405. */
function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 — Method Not Allowed');
    }
}

/** Trang lỗi có header/footer chung (403, 404...), rồi dừng. */
function abort_page(PDO $pdo, int $code, string $title, string $message): void
{
    http_response_code($code);
    $pageTitle = "$code $title";
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel center error-page"><h1>' . $code . ' — ' . e($title) . '</h1>'
       . '<p>' . e($message) . '</p>'
       . '<p><a class="btn" href="index.php">Về danh sách tin</a></p></section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Gọi ở đầu mọi nhánh POST. Sai token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function format_date(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

/** id hợp lệ (số nguyên >= 1) hoặc false. */
function parse_id(mixed $raw): int|false
{
    return filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

/* ---------- Validation tin đăng (dùng chung cho create & edit) ---------- */

function validate_item(array $input): array
{
    $errors = [];
    $data = [
        'title'       => trim((string)($input['title'] ?? '')),
        'description' => trim((string)($input['description'] ?? '')),
        'category'    => (string)($input['category'] ?? ''),
        'location'    => trim((string)($input['location'] ?? '')),
        'found_date'  => trim((string)($input['found_date'] ?? '')),
    ];

    $len = mb_strlen($data['title']);
    if ($len < 3 || $len > 120) {
        $errors['title'] = 'Tiêu đề từ 3 đến 120 ký tự.';
    }
    $len = mb_strlen($data['description']);
    if ($len < 10 || $len > 1000) {
        $errors['description'] = 'Mô tả từ 10 đến 1000 ký tự.';
    }
    if (!isset(CATEGORIES[$data['category']])) {
        $errors['category'] = 'Vui lòng chọn danh mục hợp lệ.';
    }
    $len = mb_strlen($data['location']);
    if ($len < 2 || $len > 100) {
        $errors['location'] = 'Nơi nhặt được từ 2 đến 100 ký tự.';
    }

    // '!' đặt giờ về 0; so lại chuỗi để loại các ngày "tràn" như 2026-02-31.
    $date = DateTime::createFromFormat('!Y-m-d', $data['found_date']);
    if ($date === false || $date->format('Y-m-d') !== $data['found_date']) {
        $errors['found_date'] = 'Ngày nhặt được phải có dạng YYYY-MM-DD.';
    } elseif ($date > new DateTime('today')) {
        $errors['found_date'] = 'Ngày nhặt được không thể ở tương lai.';
    }

    return ['errors' => $errors, 'data' => $data];
}
