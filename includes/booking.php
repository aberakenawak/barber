<?php
// All booking rules live in this one file.
// PDO in 3 steps: prepare() the SQL with ? marks, execute() with the values, fetch() the result.
// A "transaction" means: save everything, or save nothing.

// An error whose message is safe to show to the user.
class BookingError extends Exception {}

// Only ONE of these can be in a booking. The names must match the services table.
const HAIRCUTS = ['Haircut with hair dye', 'Normal haircut', 'Skin fade or taper'];

// Small helper so we do not repeat prepare + execute everywhere.
function run(PDO $pdo, string $sql, array $values = []): PDOStatement
{
    $q = $pdo->prepare($sql);
    $q->execute($values);
    return $q;
}

// Turns "2026-12-23" and "10:00" into a date object, or stops if they are not valid.
function make_start(string $date, string $time): DateTimeImmutable
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time");
    if (!$start || $start->format('Y-m-d H:i') !== "$date $time") {
        throw new BookingError('Choose a valid date and time.');
    }
    return $start;
}

// The chosen services with their price and length.
function get_services(PDO $pdo, array $ids): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) throw new BookingError('Choose at least one service.');
    $marks = implode(',', array_fill(0, count($ids), '?'));   // gives "?,?,?"
    $services = run($pdo, "SELECT service_id, name_en, price, duration_min FROM services
                           WHERE is_active = 1 AND service_id IN ($marks)", $ids)->fetchAll();
    if (count($services) !== count($ids)) throw new BookingError('One of the services is not available.');
    if (count(array_intersect(array_column($services, 'name_en'), HAIRCUTS)) > 1) {
        throw new BookingError('Choose only one haircut.');
    }
    return $services;
}

// THE RULES. Returns why a time cannot be booked, or null if it is free.
// $ignoreId is the booking being moved, so it does not clash with itself.
function slot_problem(PDO $pdo, int $barberId, DateTimeImmutable $start, int $minutes, int $ignoreId = 0): ?string
{
    $cfg  = run($pdo, 'SELECT setting_key, setting_value FROM shop_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    $end  = $start->modify("+$minutes minutes");
    $date = $start->format('Y-m-d');
    $lastDay = (new DateTimeImmutable('today'))->modify('+' . (int) $cfg['advance_booking_days'] . ' days');

    $dayOff = run($pdo, 'SELECT day_off FROM barbers WHERE barber_id = ? AND is_active = 1', [$barberId])->fetchColumn();
    if ($dayOff === false)                          return 'That barber is not available.';
    if ($start <= new DateTimeImmutable())          return 'That time has already passed.';
    if ($start->setTime(0, 0) > $lastDay)           return 'That date is too far ahead.';
    if ((int) $start->format('N') === (int) $dayOff) return 'That is the barber\'s day off.';
    if ((int) $start->format('i') % (int) $cfg['slot_minutes'] !== 0) return 'Choose a time from the list.';
    if ($start->format('H:i') < $cfg['opening_time'] || $end->format('Y-m-d H:i') > "$date {$cfg['closing_time']}") {
        return 'The visit must fit within opening hours.';
    }
    // Two periods overlap when each one starts before the other ends.
    $blocked = run($pdo, 'SELECT 1 FROM blocked_times WHERE (barber_id IS NULL OR barber_id = ?)
                          AND start_datetime < ? AND end_datetime > ?',
                   [$barberId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')])->fetch();
    if ($blocked) return 'That time is blocked.';

    $taken = run($pdo, "SELECT 1 FROM appointments WHERE barber_id = ? AND appointment_date = ?
                        AND appointment_id <> ? AND status IN ('booked','arrived','in_progress')
                        AND start_time < ? AND end_time > ?",
                 [$barberId, $date, $ignoreId, $end->format('H:i:s'), $start->format('H:i:s')])->fetch();
    return $taken ? 'That time is already taken.' : null;
}

// Lock the barber's row. A second customer must wait here until we finish,
// so two people can never get the same time.
function lock_barber(PDO $pdo, int $barberId): void
{
    run($pdo, 'SELECT barber_id FROM barbers WHERE barber_id = ? FOR UPDATE', [$barberId])->fetch();
}

// Saves a new booking and returns its booking code.
function create_booking(PDO $pdo, int $customerId, int $barberId, string $date, string $time,
    array $serviceIds, string $source = 'website', ?int $createdBy = null, ?string $tag = null): string
{
    $start = make_start($date, $time);
    $pdo->beginTransaction();
    try {
        lock_barber($pdo, $barberId);
        $services = get_services($pdo, $serviceIds);
        $minutes  = array_sum(array_column($services, 'duration_min'));
        if ($problem = slot_problem($pdo, $barberId, $start, $minutes)) throw new BookingError($problem);

        $code = 'EB' . strtoupper(bin2hex(random_bytes(3)));
        run($pdo, 'INSERT INTO appointments (booking_code, customer_id, barber_id, appointment_date,
                   start_time, end_time, source, source_tag, created_by) VALUES (?,?,?,?,?,?,?,?,?)',
            [$code, $customerId, $barberId, $date, $start->format('H:i:s'),
             $start->modify("+$minutes minutes")->format('H:i:s'), $source, $tag, $createdBy]);
        $id = (int) $pdo->lastInsertId();
        foreach ($services as $s) {
            run($pdo, 'INSERT INTO appointment_services VALUES (?,?,?,?)',
                [$id, $s['service_id'], $s['price'], $s['duration_min']]);
        }
        $pdo->commit();     // save everything
        return $code;
    } catch (Throwable $ex) {
        $pdo->rollBack();   // undo everything
        throw $ex;
    }
}

// May this booking still be changed? $customerId = null means the owner is doing it.
function changeable_booking(PDO $pdo, int $id, ?int $customerId): array
{
    $a = run($pdo, 'SELECT * FROM appointments WHERE appointment_id = ? FOR UPDATE', [$id])->fetch();
    // A customer may only touch his own booking.
    if (!$a || ($customerId !== null && (int) $a['customer_id'] !== $customerId)) {
        throw new BookingError('Booking not found.');
    }
    if ($a['status'] !== 'booked') throw new BookingError('This booking can no longer be changed.');
    if ($customerId !== null) {
        $hours = (int) run($pdo, "SELECT setting_value FROM shop_settings WHERE setting_key = 'cancellation_hours'")->fetchColumn();
        $deadline = (new DateTimeImmutable("{$a['appointment_date']} {$a['start_time']}"))->modify("-$hours hours");
        if (new DateTimeImmutable() > $deadline) {
            throw new BookingError("It is less than $hours hours before the start. Please call the shop.");
        }
    }
    return $a;
}

function cancel_booking(PDO $pdo, int $id, ?int $customerId = null): void
{
    $pdo->beginTransaction();
    try {
        changeable_booking($pdo, $id, $customerId);
        run($pdo, "UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ?", [$id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// Moves a booking to another barber, date or time. The services stay the same.
function move_booking(PDO $pdo, int $id, int $barberId, string $date, string $time, ?int $customerId = null): void
{
    $start = make_start($date, $time);
    $pdo->beginTransaction();
    try {
        lock_barber($pdo, $barberId);
        changeable_booking($pdo, $id, $customerId);
        $minutes = (int) run($pdo, 'SELECT SUM(duration_at_booking) FROM appointment_services WHERE appointment_id = ?', [$id])->fetchColumn();
        if ($problem = slot_problem($pdo, $barberId, $start, $minutes, $id)) throw new BookingError($problem);
        run($pdo, 'UPDATE appointments SET barber_id = ?, appointment_date = ?, start_time = ?, end_time = ?
                   WHERE appointment_id = ?',
            [$barberId, $date, $start->format('H:i:s'), $start->modify("+$minutes minutes")->format('H:i:s'), $id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// Length of a visit: from the saved booking when moving, otherwise from the ticked services.
function visit_minutes(PDO $pdo, array $serviceIds, int $changeId, int $customerId): int
{
    if ($changeId) {
        return (int) run($pdo, 'SELECT SUM(s.duration_at_booking) FROM appointment_services s
            JOIN appointments a ON a.appointment_id = s.appointment_id
            WHERE a.appointment_id = ? AND a.customer_id = ?', [$changeId, $customerId])->fetchColumn();
    }
    return array_sum(array_column(get_services($pdo, $serviceIds), 'duration_min'));
}
