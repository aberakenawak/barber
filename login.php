<?php
require __DIR__ . '/includes/auth.php';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $q = db()->prepare('SELECT u.user_id, u.full_name, u.password_hash, r.role_name FROM users u
                        JOIN roles r ON r.role_id = u.role_id WHERE u.phone = ? AND u.status = "active"');
    $q->execute([$phone]);
    $user = $q->fetch();

    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        session_regenerate_id(true);   // new session ID, so an old one cannot be reused
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['name']      = $user['full_name'];
        $_SESSION['last_seen'] = time();
        db()->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')->execute([$user['user_id']]);
        flash('success', 'Welcome, ' . $user['full_name'] . '.');
        $_SESSION['role'] = $user['role_name'];   // used only to choose links
        // A customer who came from a "Book" link goes back to it.
        if ($user['role_name'] === 'customer' && isset($_SESSION['after_login'])) {
            $back = $_SESSION['after_login'];
            unset($_SESSION['after_login']);
            redirect($back);
        }
                redirect($user['role_name'] === 'customer' ? 'index.php' : dashboard_page($user['role_name']));
    }
    flash('danger', 'Wrong phone number or password.');
}
$title = 'Log in'; $width = '560px';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3">Log in</h1>
<form method="post">
  <?= csrf_field() ?>
  <label class="form-label" for="phone">Phone number</label>
  <input class="form-control mb-3" id="phone" name="phone" value="<?= e($phone) ?>" inputmode="numeric" required>
  <label class="form-label" for="password">Password</label>
  <input class="form-control mb-3" type="password" id="password" name="password" required>
  <button class="btn btn-dark w-100">Log in</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
