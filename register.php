<?php
require __DIR__ . '/includes/auth.php';
// password_hash() scrambles the password; the real one is never saved.
$name = $phone = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name     = trim((string) ($_POST['full_name'] ?? ''));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors[] = 'Enter your full name (3 to 100 characters).';
    if (!preg_match('/^0[79]\d{8}$/', $phone))         $errors[] = 'Enter a 10-digit phone number starting with 09 or 07.';
    if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'Password must be 8 to 72 characters.';
    if ($password !== ($_POST['confirm'] ?? ''))       $errors[] = 'The passwords do not match.';

    if (!$errors) {
        try {
            // Role 1 = customer. Staff accounts are created by the owner only.
            db()->prepare('INSERT INTO users (role_id, full_name, phone, password_hash) VALUES (1, ?, ?, ?)')
                ->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Account created. You can now log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'That phone number is already registered.';
        }
    }
}
$title = 'Register'; $width = '560px';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3">Create an account</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" id="register">
  <?= csrf_field() ?>
  <label class="form-label" for="full_name">Full name</label>
  <input class="form-control mb-3" id="full_name" name="full_name" value="<?= e($name) ?>" minlength="3" maxlength="100" required>
  <label class="form-label" for="phone">Phone number</label>
  <input class="form-control mb-3" id="phone" name="phone" value="<?= e($phone) ?>" pattern="0[79][0-9]{8}" inputmode="numeric" required>
  <label class="form-label" for="password">Password (at least 8 characters)</label>
  <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" maxlength="72" required>
  <label class="form-label" for="confirm">Confirm password</label>
  <input class="form-control mb-3" type="password" id="confirm" name="confirm" required>
  <button class="btn btn-dark w-100">Create account</button>
</form>
<script>
const confirmBox = document.getElementById('confirm');
const passwordBox = document.getElementById('password');
function checkMatch() {
  confirmBox.setCustomValidity(confirmBox.value === passwordBox.value ? '' : 'The passwords do not match.');
}
confirmBox.addEventListener('input', checkMatch);
passwordBox.addEventListener('input', checkMatch);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
