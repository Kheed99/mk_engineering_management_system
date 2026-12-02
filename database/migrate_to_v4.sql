-- ============================================================
-- MIGRATION v4: product photos + the final list of 9 products.
-- Run in phpMyAdmin: select mk_engineering_db, open the SQL tab, paste, Go.
-- Safe to run more than once. Your customers, orders and inquiries are kept.
--
-- 1. Adds an "image" column to Products (stores the file name from assets/pictures/).
-- 2. Renames your 4 existing products to their new names (so past orders still point at them).
-- 3. Adds the products that are missing, so the list is exactly the 9 in the pictures folder.
-- 4. Removes any other product, but ONLY if no order or inquiry uses it.
-- 5. Links every product to its picture.
-- Prices and stock of the 5 NEW products are placeholders: change them in Admin > Products > Edit.
-- ============================================================
USE mk_engineering_db;

ALTER TABLE Products ADD COLUMN IF NOT EXISTS image VARCHAR(150) NULL;

-- 2. Rename in place (also fixes the long ATS name if an earlier version of this file was run)
UPDATE Products SET name = 'MCB'        WHERE name = 'Circuit Breaker 20A';
UPDATE Products SET name = 'Cable Roll' WHERE name = '2.5mm Cable (roll)';
UPDATE Products SET name = '8-way DB'   WHERE name = 'Distribution Board 8-way';
UPDATE Products SET name = '13A Socket' WHERE name = 'Socket Outlet 13A';
UPDATE Products SET name = 'ATS'        WHERE name = 'ATS (Automatic Transfer Switch)';

-- 3. Add whatever is still missing
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level)
SELECT '1P MCB', 'Switchgear', 45.00, 50, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Products WHERE name = '1P MCB');
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level)
SELECT '4P MCB', 'Switchgear', 260.00, 20, 5 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Products WHERE name = '4P MCB');
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level)
SELECT '16A Floater Switch', 'Controls', 150.00, 18, 5 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Products WHERE name = '16A Floater Switch');
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level)
SELECT 'ATS', 'Switchgear', 1450.00, 6, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Products WHERE name = 'ATS');
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level)
SELECT 'Contactor', 'Controls', 320.00, 25, 6 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Products WHERE name = 'Contactor');

-- 4. Remove every other product that no order or inquiry uses (e.g. LED Panel Light)
DELETE FROM Products
WHERE name NOT IN ('MCB','1P MCB','4P MCB','8-way DB','13A Socket','16A Floater Switch','ATS','Cable Roll','Contactor')
  AND NOT EXISTS (SELECT 1 FROM OrderProducts  op WHERE op.product_id = Products.product_id)
  AND NOT EXISTS (SELECT 1 FROM InquiryItems   ii WHERE ii.product_id = Products.product_id);

-- 5. Pictures
UPDATE Products SET image = 'MCB'                WHERE name = 'MCB';
UPDATE Products SET image = '1P MCB'             WHERE name = '1P MCB';
UPDATE Products SET image = '4P MCB'             WHERE name = '4P MCB';
UPDATE Products SET image = '8-way DB'           WHERE name = '8-way DB';
UPDATE Products SET image = '13A socket'         WHERE name = '13A Socket';
UPDATE Products SET image = '16A floater switch' WHERE name = '16A Floater Switch';
UPDATE Products SET image = 'ATS'                WHERE name = 'ATS';
UPDATE Products SET image = 'cable roll'         WHERE name = 'Cable Roll';
UPDATE Products SET image = 'contactor'          WHERE name = 'contactor' OR name = 'Contactor';

-- Check: this should list exactly 9 products, each with an image name.
SELECT product_id, name, image FROM Products ORDER BY name;
