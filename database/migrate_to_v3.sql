-- ============================================================
-- MIGRATION v3: an inquiry can now contain MANY products and services.
-- Run this ONCE in phpMyAdmin: select mk_engineering_db, open the SQL tab, paste, Go.
-- Your existing data is kept. Run it AFTER migrate_to_v2.sql (or after the v2 schema.sql import).
--
-- What it changes:
--   Inquiries  keeps only the header (customer, message, date, status).
--   InquiryItems (new table) holds each product/service asked about, with a quantity.
--   Existing single-item inquiries are copied across with quantity 1.
-- ============================================================
USE mk_engineering_db;

RENAME TABLE Inquiries TO Inquiries_old;

CREATE TABLE Inquiries (
    inquiry_id     INT AUTO_INCREMENT PRIMARY KEY,
    client_id      INT  NOT NULL,
    message        VARCHAR(500) NULL,
    date_requested DATE NOT NULL,
    status         ENUM('pending', 'contacted', 'closed') NOT NULL DEFAULT 'pending',
    CONSTRAINT fk_inquiries_client FOREIGN KEY (client_id) REFERENCES Clients(client_id)
);

CREATE TABLE InquiryItems (
    inquiry_item_id INT AUTO_INCREMENT PRIMARY KEY,
    inquiry_id      INT NOT NULL,
    product_id      INT NULL,
    service_id      INT NULL,
    quantity        INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_inqitems_inquiry FOREIGN KEY (inquiry_id) REFERENCES Inquiries(inquiry_id) ON DELETE CASCADE,
    CONSTRAINT fk_inqitems_product FOREIGN KEY (product_id) REFERENCES Products(product_id),
    CONSTRAINT fk_inqitems_service FOREIGN KEY (service_id) REFERENCES Services(service_id),
    CONSTRAINT chk_inqitems_one CHECK ((product_id IS NOT NULL AND service_id IS NULL)
                                    OR (product_id IS NULL AND service_id IS NOT NULL)),
    CONSTRAINT chk_inqitems_qty CHECK (quantity >= 1)
);

INSERT INTO Inquiries (inquiry_id, client_id, message, date_requested, status)
SELECT inquiry_id, client_id, message, date_requested, status FROM Inquiries_old;

INSERT INTO InquiryItems (inquiry_id, product_id, service_id, quantity)
SELECT inquiry_id, product_id, service_id, 1 FROM Inquiries_old;

DROP TABLE Inquiries_old;
