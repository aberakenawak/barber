<?php
require __DIR__ . '/../includes/auth.php';
require_role('owner');

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$errors = [];
$form = ['barber_id' => 0, 'full_name' => '', 'phone' => '', 'display_name' => '', 'day_off' => 1, 'bio' => ''];

function find_barber(int $id)
{
    $q = db()->prepare('SELECT b.*, u.full_name, u.phone FROM barbers b JOIN users u ON u.user_id = b.user_id WHERE b.barber_id = ?');
    $q->execute([$id]);
    return $q->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['barber_id'] ?? 0);
    $barber = $id ? find_barber($id) : false;
    if ($id && !$barber) {
        flash('danger', 'That barber was not found.');
        redirect('barbers.php');
    }

    if (($action === 'remove' || $action === 'restore') && $barber) {
        $active = $action === 'restore' ? 1 : 0;
        db()->beginTransaction();
        db()->prepare('UPDATE barbers SET is_active = ? WHERE barber_id = ?')->execute([$active, $id]);
        db()->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$active ? 'active' : 'disabled', $barber['user_id']]);
        db()->commit();
        flash('success', $active ? 'Barber restored.' : 'Barber removed.');
        if (!$active) {
            $q = db()->prepare("SELECT COUNT(*) FROM appointments WHERE barber_id = ? AND status = 'booked' AND appointment_date >= CURDATE()");
            $q->execute([$id]);
            if ($n = $q->fetchColumn()) flash('warning', "This barber still has $n upcoming booking(s). Move or cancel them.");
        }
        redirect('barbers.php');
    }

    if ($action === 'save') {
        foreach (['full_name', 'phone', 'display_name', 'day_off', 'bio'] as $key) {
            $form[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        $form['barber_id'] = $id;
        $password = (string) ($_POST['password'] ?? '');

        if (mb_strlen($form['full_name']) < 3 || mb_strlen($form['full_name']) > 100) $errors[] = 'Enter the full name (3 to 100 characters).';
        if (!preg_match('/^0[79]\d{8}$/', $form['phone'])) $errors[] = 'Enter a 10-digit phone number starting with 09 or 07.';
        if ($form['display_name'] === '' || mb_strlen($form['display_name']) > 60) $errors[] = 'Enter a display name (up to 60 characters).';
        if (!isset($days[$form['day_off']]))  $errors[] = 'Choose a day off.';
        if (mb_strlen($form['bio']) > 255)    $errors[] = 'The bio can be up to 255 characters.';
        // A new barber needs a password; when editing, blank keeps the old one.
        if ((!$id || $password !== '') && (strlen($password) < 8 || strlen($password) > 72)) $errors[] = 'Password must be 8 to 72 characters.';

        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                if ($id) {
                    $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?')
                        ->execute([$form['full_name'], $form['phone'], $barber['user_id']]);
                    if ($password !== '') {
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), $barber['user_id']]);
                    }
                    $pdo->prepare('UPDATE barbers SET display_name = ?, day_off = ?, bio = ? WHERE barber_id = ?')
                        ->execute([$form['display_name'], $form['day_off'], $form['bio'] ?: null, $id]);
                } else {
                    $pdo->prepare('INSERT INTO users (role_id, full_name, phone, password_hash) VALUES (2, ?, ?, ?)')
                        ->execute([$form['full_name'], $form['phone'], password_hash($password, PASSWORD_DEFAULT)]);
                    $pdo->prepare('INSERT INTO barbers (user_id, display_name, day_off, bio) VALUES (?, ?, ?, ?)')
                        ->execute([$pdo->lastInsertId(), $form['display_name'], $form['day_off'], $form['bio'] ?: null]);
                }
                $pdo->commit();
                flash('success', $id ? 'Barber updated.' : 'Barber added.');
                if ($id && $form['day_off'] != $barber['day_off']) {
                    flash('warning', 'The day off changed. Check for bookings already made on the new day.');
                }
                redirect('barbers.php');
            } catch (PDOException $ex) {
                $pdo->rollBack();
                if ($ex->getCode() !== '23000') throw $ex;
                $errors[] = 'That phone number is already registered.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $form = find_barber((int) $_GET['edit']) ?: $form;
}

$q = db()->prepare('SELECT b.*, u.phone FROM barbers b JOIN users u ON u.user_id = b.user_id ORDER BY b.is_active DESC, b.display_name');
$q->execute();
$barbers = $q->fetchAll();

$base = '../'; $title = 'Barbers';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Barbers</h1>
<p><a href="dashboard.php">Back to dashboard</a></p>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>

<h2 class="h5"><?= $form['barber_id'] ? 'Edit barber' : 'Add a barber' ?></h2>
<form method="post" action="barbers.php" class="row g-3 mb-4">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="barber_id" value="<?= e($form['barber_id']) ?>">
  <div class="col-md-6"><label class="form-label" for="full_name">Full name</label>
    <input class="form-control" id="full_name" name="full_name" minlength="3" maxlength="100" required value="<?= e($form['full_name']) ?>"></div>
  <div class="col-md-6"><label class="form-label" for="display_name">Display name</label>
    <input class="form-control" id="display_name" name="display_name" maxlength="60" required value="<?= e($form['display_name']) ?>"></div>
  <div class="col-md-4"><label class="form-label" for="phone">Phone number</label>
    <input class="form-control" id="phone" name="phone" pattern="0[79][0-9]{8}" inputmode="numeric" required value="<?= e($form['phone']) ?>"></div>
  <div class="col-md-4"><label class="form-label" for="password"><?= $form['barber_id'] ? 'New password (optional)' : 'Password' ?></label>
    <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $form['barber_id'] ? '' : 'required' ?>></div>
  <div class="col-md-4"><label class="form-label" for="day_off">Day off</label>
    <select class="form-select" id="day_off" name="day_off">
      <?php foreach ($days as $number => $day): ?>
        <option value="<?= $number ?>" <?= $form['day_off'] == $number ? 'selected' : '' ?>><?= $day ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="col-12"><label class="form-label" for="bio">Bio</label>
    <input class="form-control" id="bio" name="bio" maxlength="255" value="<?= e($form['bio']) ?>"></div>
  <div class="col-12">
    <button class="btn btn-dark"><?= $form['barber_id'] ? 'Save changes' : 'Add barber' ?></button>
    <?php if ($form['barber_id']): ?><a class="btn btn-link" href="barbers.php">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Barber</th><th>Phone</th><th>Day off</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($barbers as $b): ?>
    <tr>
      <td><?= e($b['display_name']) ?></td>
      <td><?= e($b['phone']) ?></td>
      <td><?= e($days[$b['day_off']]) ?></td>
      <td><?= $b['is_active'] ? 'Active' : 'Removed' ?></td>
      <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-dark" href="barbers.php?edit=<?= e($b['barber_id']) ?>">Edit</a>
        <form method="post" class="d-inline" <?php if ($b['is_active']): ?>onsubmit="return confirm('Are you sure you want to remove this barber?')"<?php endif; ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="barber_id" value="<?= e($b['barber_id']) ?>">
          <?php if ($b['is_active']): ?>
            <button class="btn btn-sm btn-outline-danger" name="action" value="remove">Remove</button>
          <?php else: ?>
            <button class="btn btn-sm btn-outline-success" name="action" value="restore">Restore</button>
          <?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
