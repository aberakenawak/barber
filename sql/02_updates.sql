-- Run ONCE, right after importing the main script (expert_barber_shop.sql).
-- Adds the social media source tag and moves the sample data to dates around today.
USE expert_barber_db;

ALTER TABLE appointments ADD COLUMN source_tag VARCHAR(30) NULL AFTER source;

UPDATE appointments SET appointment_date = DATE_ADD(CURDATE(), INTERVAL
  CASE appointment_id WHEN 1 THEN -4 WHEN 4 THEN -2 WHEN 2 THEN 1 ELSE 2 END DAY)
  WHERE appointment_id BETWEEN 1 AND 5;

-- Move any booking that landed on its barber's day off (past ones back, others forward)
UPDATE appointments a JOIN barbers b ON b.barber_id = a.barber_id
  SET a.appointment_date = DATE_ADD(a.appointment_date,
      INTERVAL IF(a.appointment_date < CURDATE(), -1, 1) DAY)
  WHERE WEEKDAY(a.appointment_date) + 1 = b.day_off;

UPDATE queue_entries SET arrival_time = NOW() - INTERVAL IF(queue_id = 1, 10, 25) MINUTE
  WHERE queue_id IN (1, 2);

UPDATE blocked_times SET
  start_datetime = TIMESTAMP(CURDATE() + INTERVAL IF(block_id = 1, 1, 4) DAY, TIME(start_datetime)),
  end_datetime   = TIMESTAMP(CURDATE() + INTERVAL IF(block_id = 1, 1, 4) DAY, TIME(end_datetime))
  WHERE block_id IN (1, 2);
