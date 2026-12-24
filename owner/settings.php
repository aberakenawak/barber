<?php
require __DIR__ . '/../includes/auth.php';
require_role('owner');

$current = db()->query('SELECT setting_key, setting_value FROM shop_settings ORDER BY setting_key')->fetchAll(PDO::FETCH_KEY_PAIR);
$values = $current;
$errors = [];

// Allowed range for a numeric setting, or null if it is not a number.
function limits(string $key): ?array {
    if ($key === 'slot_minutes') return [5, 60];
    if ($key === 'session_timeout_minutes') return [1, 1440];
    if ($key === 'advance_booking_days') return [1, 365];
    return preg_match('/_(minutes|hours|days)$/', $key) ? [0, 1440] : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($current as $key => $old) {
        $v = is_string($_POST['s'][$key] ?? null) ? trim($_POST['s'][$key]) : '';
        $values[$key] = $v;
        $label = ucfirst(str_replace('_', ' ', $key));
        if (str_ends_with($key, '_time')) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) $errors[] = "$label: enter a time such as 08:30.";
        } elseif ($range = limits($key)) {
            if (!ctype_digit($v) || $v < $range[0] || $v > $range[1]) $errors[] = "$label: enter a whole number from {$range[0]} to {$range[1]}.";
            elseif ($key === 'slot_minutes' && 60 % (int) $v !== 0) $errors[] = "$label: choose 5, 10, 15, 20, 30 or 60.";
        } elseif ($v === '' || mb_strlen($v) > 100) {
            $errors[] = "$label: enter 1 to 100 characters.";
        }
    }
    if (isset($values['opening_time'], $values['closing_time']) && $values['closing_time'] <= $values['opening_time']) {
        $errors[] = 'Closing time must be after opening time.';
    }
    if (!$errors) {
        $q = db()->prepare('UPDATE shop_settings SET setting_value = ? WHERE setting_key = ?');
        db()->beginTransaction();
        foreach ($values as $key => $v) $q->execute([$v, $key]);
        db()->commit();
        flash('success', 'Settings saved.');
        redirect('settings.php');
    }
}

$base = '../'; $title = 'Shop settings'; $width = '640px';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Shop settings</h1>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post">
  <?= csrf_field() ?>
  <?php foreach ($values as $key => $v): $range = limits($key); ?>
  <label class="form-label" for="<?= e($key) ?>"><?= e(ucfirst(str_replace('_', ' ', $key))) ?></label>
  <input class="form-control mb-3" id="<?= e($key) ?>" name="s[<?= e($key) ?>]" required
    <?php if (str_ends_with($key, '_time')): ?>type="time" value="<?= e(substr($v, 0, 5)) ?>"
    <?php elseif ($range): ?>type="number" min="<?= $range[0] ?>" max="<?= $range[1] ?>" value="<?= e($v) ?>"
    <?php else: ?>maxlength="100" value="<?= e($v) ?>"<?php endif; ?>>
  <?php endforeach; ?>
  <button class="btn btn-dark">Save settings</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
