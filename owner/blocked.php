<?php
require __DIR__ . '/../includes/auth.php';
require_role('owner');

$in = fn(array $a, string $k): string => is_string($a[$k] ?? null) ? trim($a[$k]) : '';
$error = '';
$barbers = db()->query('SELECT barber_id, display_name FROM barbers WHERE is_active = 1 ORDER BY display_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) $in($_POST, 'id');
    if ($in($_POST, 'action') === 'delete') {
        db()->prepare('DELETE FROM blocked_times WHERE block_id = ?')->execute([$id]);
        flash('success', 'Blocked time deleted.');
        redirect('blocked.php');
    }
    $barber = $in($_POST, 'barber_id') === '' ? null : (int) $in($_POST, 'barber_id');
    $start = DateTime::createFromFormat('!Y-m-d\TH:i', $in($_POST, 'start'));
    $end = DateTime::createFromFormat('!Y-m-d\TH:i', $in($_POST, 'end'));
    $reason = $in($_POST, 'reason');
    if ($reason === '' || mb_strlen($reason) > 100) $error = 'Enter a reason (1 to 100 characters).';
    elseif (!$start || !$end) $error = 'Enter a start and an end.';
    elseif ($end <= $start) $error = 'The end must be after the start.';
    elseif ($barber !== null && !in_array($barber, array_map('intval', array_column($barbers, 'barber_id')), true)) $error = 'Choose a barber from the list.';
    else {
        $values = [$barber, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        if ($id) {
            db()->prepare('UPDATE blocked_times SET barber_id = ?, start_datetime = ?, end_datetime = ?, reason = ? WHERE block_id = ?')
                ->execute([...$values, $reason, $id]);
        } else {
            db()->prepare('INSERT INTO blocked_times (barber_id, start_datetime, end_datetime, reason, created_by) VALUES (?, ?, ?, ?, ?)')
                ->execute([...$values, $reason, $_SESSION['user_id']]);
        }
        $q = db()->prepare("SELECT COUNT(*) FROM appointments WHERE status = 'booked' AND (? IS NULL OR barber_id = ?)
            AND TIMESTAMP(appointment_date, start_time) < ? AND TIMESTAMP(appointment_date, end_time) > ?");
        $q->execute([$barber, $barber, $values[2], $values[1]]);
        $clashes = (int) $q->fetchColumn();
        flash('success', 'Blocked time saved.');
        if ($clashes) flash('warning', "$clashes existing booking(s) fall in this time. Move or cancel them on the Bookings page.");
        redirect('blocked.php');
    }
}

$edit = ['block_id' => 0, 'barber_id' => '', 'start_datetime' => '', 'end_datetime' => '', 'reason' => ''];
$q = db()->prepare('SELECT * FROM blocked_times WHERE block_id = ?');
$q->execute([(int) $in($_GET, 'edit')]);
$edit = $q->fetch() ?: $edit;
$form = fn(string $post, string $column) => $_POST[$post] ?? str_replace(' ', 'T', substr((string) $edit[$column], 0, 16));
$rows = db()->query('SELECT t.*, b.display_name FROM blocked_times t LEFT JOIN barbers b ON b.barber_id = t.barber_id
                     ORDER BY t.start_datetime DESC')->fetchAll();

$base = '../'; $title = 'Blocked times';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Blocked times</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="row g-2 mb-4" id="block">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['block_id']) ?>">
  <div class="col-md-4"><label class="form-label">Who</label><select class="form-select" name="barber_id"><option value="">Whole shop</option>
    <?php foreach ($barbers as $b): ?><option value="<?= e($b['barber_id']) ?>" <?= ($_POST['barber_id'] ?? $edit['barber_id']) == $b['barber_id'] ? 'selected' : '' ?>><?= e($b['display_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Start</label><input type="datetime-local" class="form-control" name="start" value="<?= e($form('start', 'start_datetime')) ?>" required></div>
  <div class="col-md-4"><label class="form-label">End</label><input type="datetime-local" class="form-control" name="end" value="<?= e($form('end', 'end_datetime')) ?>" required></div>
  <div class="col-12"><label class="form-label">Reason</label><input class="form-control" name="reason" maxlength="100" value="<?= e($_POST['reason'] ?? $edit['reason']) ?>" required></div>
  <div class="col-12"><button class="btn btn-dark"><?= $edit['block_id'] ? 'Save changes' : 'Add blocked time' ?></button>
    <?php if ($edit['block_id']): ?><a class="btn btn-link" href="blocked.php">Stop editing</a><?php endif; ?></div>
</form>
<div class="table-responsive"><table class="table align-middle">
  <tr><th>Who</th><th>Start</th><th>End</th><th>Reason</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['display_name'] ?? 'Whole shop') ?></td><td><?= e(substr($r['start_datetime'], 0, 16)) ?></td><td><?= e(substr($r['end_datetime'], 0, 16)) ?></td><td><?= e($r['reason']) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-dark" href="?edit=<?= e($r['block_id']) ?>">Edit</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this blocked time?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($r['block_id']) ?>">
        <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5">No blocked times yet.</td></tr><?php endif; ?>
</table></div>
<script>
const f = document.getElementById('block');
function checkEnd() {
  f.end.setCustomValidity(f.start.value && f.end.value <= f.start.value ? 'The end must be after the start.' : '');
}
f.addEventListener('input', checkEnd);
checkEnd();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
