-- ============================================================
-- MIGRATION for the database you already built (Day 1 version).
-- Run this ONCE in phpMyAdmin: select mk_engineering_db, open the SQL tab, paste, Go.
-- Your existing products, services, customers and orders are kept.
--
-- What it changes:
--   1. Clients no longer have a password (customers do not log in any more).
--   2. Inquiries get a "message" column for the note a customer can leave.
--   3. The two sample staff/admin passwords become real password_hash() values.
--      admin -> bmk_admin / Admin@123     staff -> cphiri_staff / Staff@123
-- If a statement says a column does not exist or already exists, that step was
-- already done; skip it and run the next one.
-- ============================================================
USE mk_engineering_db;

ALTER TABLE Clients   DROP COLUMN password;
ALTER TABLE Inquiries ADD COLUMN message VARCHAR(500) NULL AFTER service_id;

UPDATE Users SET password = '$2y$10$WmT6.OptAUwS1wg/0uwFI.ZUh8h8Un1ALYdOINZ7bqrkLxLT2W9.q' WHERE username = 'bmk_admin';
UPDATE Users SET password = '$2y$10$vEr2H87vDh9fxkPZEuuIuOkOUF4Y1C64OTmX95odMgFedAac/1./m' WHERE username = 'cphiri_staff';
