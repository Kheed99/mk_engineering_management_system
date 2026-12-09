-- ============================================================
-- MIGRATION v5: optional customer accounts + quotations.
-- Run ONCE in phpMyAdmin (after migrate_to_v3.sql and migrate_to_v4.sql):
-- select mk_engineering_db, open the SQL tab, paste, Go. Your data is kept.
--
-- 1. Users can now have the role 'customer' (customers who choose to register).
-- 2. Clients get a WhatsApp number (where quotations/invoices go when there is no email).
-- 3. Inquiries remember which customer account made them (empty for guests).
-- 4. New tables Quotations and QuotationItems (11 tables in total).
-- 5. Orders remember which quotation they came from.
-- 6. A demo customer account is added: chipo@example.com / Customer@123
-- ============================================================
USE mk_engineering_db;

ALTER TABLE Users MODIFY role ENUM('admin', 'staff', 'customer') NOT NULL;

ALTER TABLE Clients ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(20) NULL AFTER phone;

ALTER TABLE Inquiries ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER client_id;
ALTER TABLE Inquiries ADD CONSTRAINT fk_inquiries_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS Quotations (
    quotation_id INT AUTO_INCREMENT PRIMARY KEY,
    inquiry_id   INT           NOT NULL UNIQUE,
    client_id    INT           NOT NULL,
    created_by   INT           NULL,
    quote_date   DATE          NOT NULL,
    valid_until  DATE          NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    status       ENUM('sent', 'accepted', 'declined') NOT NULL DEFAULT 'sent',
    CONSTRAINT fk_quotes_inquiry FOREIGN KEY (inquiry_id) REFERENCES Inquiries(inquiry_id),
    CONSTRAINT fk_quotes_client  FOREIGN KEY (client_id)  REFERENCES Clients(client_id),
    CONSTRAINT fk_quotes_user    FOREIGN KEY (created_by) REFERENCES Users(user_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS QuotationItems (
    quotation_item_id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id      INT           NOT NULL,
    product_id        INT           NULL,
    service_id        INT           NULL,
    quantity          INT           NOT NULL DEFAULT 1,
    unit_price        DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_quoteitems_quote   FOREIGN KEY (quotation_id) REFERENCES Quotations(quotation_id) ON DELETE CASCADE,
    CONSTRAINT fk_quoteitems_product FOREIGN KEY (product_id)   REFERENCES Products(product_id),
    CONSTRAINT fk_quoteitems_service FOREIGN KEY (service_id)   REFERENCES Services(service_id),
    CONSTRAINT chk_quoteitems_one CHECK ((product_id IS NOT NULL AND service_id IS NULL)
                                      OR (product_id IS NULL AND service_id IS NOT NULL)),
    CONSTRAINT chk_quoteitems_qty CHECK (quantity >= 1)
);

ALTER TABLE Orders ADD COLUMN IF NOT EXISTS quotation_id INT NULL;
ALTER TABLE Orders ADD UNIQUE KEY uq_orders_quotation (quotation_id);
ALTER TABLE Orders ADD CONSTRAINT fk_orders_quotation FOREIGN KEY (quotation_id) REFERENCES Quotations(quotation_id);

-- Demo customer (log in with the email as the username) and link the sample inquiry to it
INSERT INTO Users (name, username, password, role, email)
SELECT 'Chipo Banda', 'chipo@example.com', '$2y$10$H6ZgGfCzAmXxEFCGaWpkHejydR7cZZdDfBUiLhL0ptzhK51BcEhjm', 'customer', 'chipo@example.com' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Users WHERE username = 'chipo@example.com');

UPDATE Inquiries SET user_id = (SELECT user_id FROM Users WHERE username = 'chipo@example.com')
WHERE user_id IS NULL AND client_id IN (SELECT client_id FROM Clients WHERE email = 'chipo@example.com');

-- Check: should list the new tables and the customer account
SELECT user_id, name, username, role FROM Users ORDER BY role;
