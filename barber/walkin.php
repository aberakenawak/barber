<?php
require __DIR__ . '/../includes/auth.php';
require_role('barber', 'owner');
date_default_timezone_set('Africa/Addis_Ababa');

$services = db()->prepare("SELECT service_id, name_en FROM services WHERE is_active = 1 ORDER BY name_en");
$services->execute();
$services = $services->fetchAll(PDO::FETCH_ASSOC);

$barbers = db()->prepare("SELECT barber_id, display_name FROM barbers
                          WHERE is_active = 1 AND day_off <> ? ORDER BY display_name");
$barbers->execute([date('N')]);
$barbers = $barbers->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$name = $phone = '';
$serviceId = $barberId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name      = trim($_POST['name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $barberId  = (int) ($_POST['barber_id'] ?? 0);

    // check again in PHP, not only in the browser
    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name (up to 100 characters).';
    } elseif ($phone !== '' && !preg_match('/^(\+251|0)[79][0-9]{8}$/', $phone)) {
        $error = 'Enter a phone number like 0911234567, or leave it empty.';
    } elseif (!in_array($serviceId, array_column($services, 'service_id'))) {
        $error = 'Choose a service.';
    } elseif ($barberId !== 0 && !in_array($barberId, array_column($barbers, 'barber_id'))) {
        $error = 'Choose a barber who is working today.';
    } else {
        $q = db()->prepare("INSERT INTO queue_entries
                (walk_in_name, walk_in_phone, service_id, barber_id, arrival_time, registered_by)
                VALUES (?, ?, ?, ?, ?, ?)");
        $q->execute([$name, $phone === '' ? null : $phone, $serviceId,
                     $barberId ?: null, date('Y-m-d H:i:s'), $_SESSION['user_id']]);
        flash('success', 'Walk-in added to the queue.');
        redirect('dashboard.php');
    }
}

$base = '../'; $title = 'Add walk-in';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Add walk-in</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="col-12 col-md-6">
  <?= csrf_field() ?>
  <label class="form-label" for="name">Name</label>
  <input class="form-control mb-3" id="name" name="name" maxlength="100" required value="<?= e($name) ?>">

  <label class="form-label" for="phone">Phone (optional)</label>
  <input class="form-control mb-3" id="phone" name="phone" type="tel" maxlength="13"
         pattern="(\+251|0)[79][0-9]{8}" placeholder="0911234567" value="<?= e($phone) ?>">

  <label class="form-label" for="service_id">Service</label>
  <select class="form-select mb-3" id="service_id" name="service_id" required>
    <option value="">Choose a service</option>
    <?php foreach ($services as $s): ?>
      <option value="<?= e($s['service_id']) ?>" <?= $s['service_id'] == $serviceId ? 'selected' : '' ?>><?= e($s['name_en']) ?></option>
    <?php endforeach; ?>
  </select>

  <label class="form-label" for="barber_id">Barber (optional)</label>
  <select class="form-select mb-3" id="barber_id" name="barber_id">
    <option value="">Any barber</option>
    <?php foreach ($barbers as $b): ?>
      <option value="<?= e($b['barber_id']) ?>" <?= $b['barber_id'] == $barberId ? 'selected' : '' ?>><?= e($b['display_name']) ?></option>
    <?php endforeach; ?>
  </select>

  <button class="btn btn-primary" type="submit">Add to queue</button>
  <a class="btn btn-link" href="dashboard.php">Back</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
