<?php
require __DIR__ . '/../includes/auth.php';
require_role('owner');

$errors = [];
$form = ['service_id' => 0, 'name_en' => '', 'name_am' => '', 'description' => '', 'price' => '', 'duration_min' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['service_id'] ?? 0);

    if ($action === 'remove') {
        try {
            db()->prepare('DELETE FROM services WHERE service_id = ?')->execute([$id]);
            flash('success', 'Service deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            // Already used in a booking or the queue: keep the history, just hide it.
            db()->prepare('UPDATE services SET is_active = 0 WHERE service_id = ?')->execute([$id]);
            flash('success', 'This service has been used before, so it was hidden instead of deleted.');
        }
        redirect('services.php');
    }
    if ($action === 'restore') {
        db()->prepare('UPDATE services SET is_active = 1 WHERE service_id = ?')->execute([$id]);
        flash('success', 'Service restored.');
        redirect('services.php');
    }
    if ($action === 'save') {
        foreach (['name_en', 'name_am', 'description', 'price', 'duration_min'] as $key) {
            $form[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        $form['service_id'] = $id;

        if ($form['name_en'] === '' || mb_strlen($form['name_en']) > 80) $errors[] = 'Enter an English name (up to 80 characters).';
        if (mb_strlen($form['name_am']) > 80)      $errors[] = 'The Amharic name can be up to 80 characters.';
        if (mb_strlen($form['description']) > 255) $errors[] = 'The description can be up to 255 characters.';
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $form['price'])) $errors[] = 'Enter a price of 0 or more.';
        if (filter_var($form['duration_min'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 300]]) === false) {
            $errors[] = 'Duration must be a whole number from 5 to 300 minutes.';
        }

        if (!$errors) {
            $values = [$form['name_en'], $form['name_am'] ?: null, $form['description'] ?: null, $form['price'], $form['duration_min']];
            try {
                if ($id) {
                    $values[] = $id;
                    db()->prepare('UPDATE services SET name_en = ?, name_am = ?, description = ?, price = ?, duration_min = ? WHERE service_id = ?')->execute($values);
                } else {
                    db()->prepare('INSERT INTO services (name_en, name_am, description, price, duration_min) VALUES (?, ?, ?, ?, ?)')->execute($values);
                }
                flash('success', $id ? 'Service updated.' : 'Service added.');
                redirect('services.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                $errors[] = 'A service with that English name already exists.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $q = db()->prepare('SELECT * FROM services WHERE service_id = ?');
    $q->execute([(int) $_GET['edit']]);
    $form = $q->fetch() ?: $form;
}

$q = db()->prepare('SELECT * FROM services ORDER BY is_active DESC, name_en');
$q->execute();
$services = $q->fetchAll();

$base = '../'; $title = 'Services';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Services</h1>
<p><a href="dashboard.php">Back to dashboard</a></p>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>

<h2 class="h5"><?= $form['service_id'] ? 'Edit service' : 'Add a service' ?></h2>
<form method="post" action="services.php" class="row g-3 mb-4">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="service_id" value="<?= e($form['service_id']) ?>">
  <div class="col-md-6"><label class="form-label" for="name_en">English name</label>
    <input class="form-control" id="name_en" name="name_en" maxlength="80" required value="<?= e($form['name_en']) ?>"></div>
  <div class="col-md-6"><label class="form-label" for="name_am">Amharic name</label>
    <input class="form-control" id="name_am" name="name_am" maxlength="80" value="<?= e($form['name_am']) ?>"></div>
  <div class="col-12"><label class="form-label" for="description">Description</label>
    <input class="form-control" id="description" name="description" maxlength="255" value="<?= e($form['description']) ?>"></div>
  <div class="col-6"><label class="form-label" for="price">Price (Birr)</label>
    <input class="form-control" type="number" id="price" name="price" min="0" max="999999" step="0.01" required value="<?= e($form['price']) ?>"></div>
  <div class="col-6"><label class="form-label" for="duration_min">Duration (minutes)</label>
    <input class="form-control" type="number" id="duration_min" name="duration_min" min="5" max="300" required value="<?= e($form['duration_min']) ?>"></div>
  <div class="col-12">
    <button class="btn btn-dark"><?= $form['service_id'] ? 'Save changes' : 'Add service' ?></button>
    <?php if ($form['service_id']): ?><a class="btn btn-link" href="services.php">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="table-responsive">
<table class="table align-middle">
  <thead><tr><th>Service</th><th>Price</th><th>Minutes</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($services as $s): ?>
    <tr>
      <td><?= e($s['name_en']) ?><div class="text-muted small"><?= e($s['name_am']) ?></div></td>
      <td><?= e($s['price']) ?></td>
      <td><?= e($s['duration_min']) ?></td>
      <td><?= $s['is_active'] ? 'Active' : 'Removed' ?></td>
      <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-dark" href="services.php?edit=<?= e($s['service_id']) ?>">Edit</a>
        <form method="post" class="d-inline" <?php if ($s['is_active']): ?>onsubmit="return confirm('Are you sure you want to remove this service?')"<?php endif; ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="service_id" value="<?= e($s['service_id']) ?>">
          <?php if ($s['is_active']): ?>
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
