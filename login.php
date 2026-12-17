<?php
require __DIR__ . '/lib/bootstrap.php';
if (current_user($pdo)) {
    redirect_to('index.php');
}

$username = '';
$error = '';

if (is_post()) {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (login_is_locked($pdo, $username, $config)) {
        $error = 'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau ' . (int)$config['login_lock_mins'] . ' phút.';
    } else {
        // 1) Tìm user theo username
        $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // 2) Có user VÀ mật khẩu khớp hash
        if ($user && password_verify($password, $user['password_hash'])) {
            clear_failed_logins($pdo, $username);
            login_user($user);               // 3) regenerate id + ghi session
            flash('success', 'Xin chào ' . $user['username'] . '!');
            redirect_to('index.php');
        }
        // Sai username hay sai mật khẩu đi chung một nhánh: không lộ username nào có thật
        record_failed_login($pdo, $username);
        $error = 'Sai username hoặc mật khẩu.';
    }
}

$pageTitle = 'Đăng nhập';
require __DIR__ . '/partials/header.php';
?>
<section class="auth-box panel">
  <h1>Đăng nhập</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" autocomplete="username" required></label>
    <label>Mật khẩu <input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn block">Đăng nhập</button>
  </form>
  <p class="muted center">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
