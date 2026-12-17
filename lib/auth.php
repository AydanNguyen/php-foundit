<?php
declare(strict_types=1);
// Authentication (bạn là ai?) và Authorization (bạn được làm gì?).

/** Ghi người dùng vào session sau khi password_verify thành công. */
function login_user(array $user): void
{
    session_regenerate_id(true);              // mã session mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

/** Xoá ở cả hai đầu: dữ liệu server và cookie ở trình duyệt. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Người dùng đang đăng nhập, đọc lại từ DB mỗi request để role mới nhất có hiệu lực ngay
 * (admin vừa hạ quyền thì request kế tiếp đã là user).
 */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];
    return $cache = $user;
}

/** Canh cửa 1 — Authentication: chưa đăng nhập -> về login.php. */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}

/** Canh cửa 2 — Authorization theo vai trò (RBAC): sai vai trò -> 403. */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        abort_page($pdo, 403, 'Forbidden', 'Bạn đã đăng nhập nhưng không có quyền truy cập trang này.');
    }
    return $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/** Authorization theo quyền sở hữu: chủ tin hoặc admin. */
function can_manage_item(?array $user, array $item): bool
{
    if ($user === null) {
        return false;
    }
    return is_admin($user) || (int)$item['user_id'] === (int)$user['id'];
}

/** Tìm một tin theo id; không có -> 404. */
function find_item_or_404(PDO $pdo, mixed $rawId): array
{
    $id = parse_id($rawId);
    $item = false;
    if ($id !== false) {
        $stmt = $pdo->prepare(
            'SELECT i.*, u.username, u.full_name, u.email
             FROM items i JOIN users u ON u.id = i.user_id
             WHERE i.id = ?'
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
    }
    if (!$item) {
        abort_page($pdo, 404, 'Not Found', 'Tin đăng không tồn tại hoặc đã bị xoá.');
    }
    return $item;
}

/**
 * Hàm gác cửa cho sửa / xoá / đổi trạng thái:
 * chưa đăng nhập -> login.php; không có tin -> 404; không phải chủ tin hay admin -> 403.
 */
function require_item_owner(PDO $pdo, mixed $rawId): array
{
    $user = require_login($pdo);
    $item = find_item_or_404($pdo, $rawId);
    if (!can_manage_item($user, $item)) {
        abort_page($pdo, 403, 'Forbidden', 'Bạn chỉ được quản lý tin do chính mình đăng.');
    }
    return [$user, $item];
}

/* ---------- Phần làm thêm: giới hạn số lần đăng nhập sai ---------- */

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function login_is_locked(PDO $pdo, string $username, array $config): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE username = ? AND ip = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)'
    );
    $stmt->execute([$username, client_ip(), (int)$config['login_lock_mins']]);
    return (int)$stmt->fetchColumn() >= (int)$config['login_max_fails'];
}

function record_failed_login(PDO $pdo, string $username): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (username, ip) VALUES (?, ?)');
    $stmt->execute([mb_substr($username, 0, 30), client_ip()]);
}

function clear_failed_logins(PDO $pdo, string $username): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE username = ? AND ip = ?');
    $stmt->execute([$username, client_ip()]);
}
