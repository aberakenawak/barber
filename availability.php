<?php
// Called by the booking page's JavaScript. Sends back only the FREE times, as JSON.
define('LOGIN_PAGE', 'login.php');
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/booking.php';
require_role('customer');
header('Content-Type: application/json');

$barberId = (int) ($_GET['barber'] ?? 0);          // 0 = any barber
$changeId = (int) ($_GET['change'] ?? 0);          // 0 = new booking
$date     = (string) ($_GET['date'] ?? '');
$times    = [];

try {
    $minutes = visit_minutes(db(), (array) ($_GET['services'] ?? []), $changeId, (int) $_SESSION['user_id']);
    $barbers = $barberId ? [$barberId]
        : db()->query('SELECT barber_id FROM barbers WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $start = make_start($date, setting('opening_time', '08:30'));
    $close = make_start($date, setting('closing_time', '21:30'));
    $step  = (int) setting('slot_minutes', '15');

    // Try every time of the day; keep it if at least one barber is free.
    for (; $minutes && $start < $close; $start = $start->modify("+$step minutes")) {
        foreach ($barbers as $b) {
            if (slot_problem(db(), (int) $b, $start, $minutes, $changeId) === null) {
                $times[] = $start->format('H:i');
                break;
            }
        }
    }
} catch (BookingError $ex) {
    // Nothing chosen yet: just send an empty list.
}
echo json_encode($times);
