-- ============================================================
-- MK Engineering Product and Service Management System
-- FRESH INSTALL: creates the database, all 11 tables and sample data.
-- Run in phpMyAdmin: Import tab (or paste into the SQL tab).
--
-- Already have an older database? Use the migrate_to_v2 ... v5 files instead (they keep your data).
-- ============================================================

CREATE DATABASE IF NOT EXISTS mk_engineering_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE mk_engineering_db;

DROP TABLE IF EXISTS OrderServices;
DROP TABLE IF EXISTS OrderProducts;
DROP TABLE IF EXISTS Orders;
DROP TABLE IF EXISTS QuotationItems;
DROP TABLE IF EXISTS Quotations;
DROP TABLE IF EXISTS InquiryItems;
DROP TABLE IF EXISTS Inquiries;
DROP TABLE IF EXISTS Services;
DROP TABLE IF EXISTS Products;
DROP TABLE IF EXISTS Clients;
DROP TABLE IF EXISTS Users;

-- 1. Users: everyone who logs in: admin, staff, and customers who chose to register
CREATE TABLE Users (
    user_id  INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100) NOT NULL,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,              -- always a password_hash() value, never plain text
    role     ENUM('admin', 'staff', 'customer') NOT NULL,   -- customers register themselves; staff accounts are created by the admin
    email    VARCHAR(100)
);

-- 2. Clients: customer records. Customers never log in; staff or the inquiry form create these.
CREATE TABLE Clients (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    email     VARCHAR(100) UNIQUE,
    phone     VARCHAR(20),
    whatsapp  VARCHAR(20) NULL,                  -- where quotations/invoices are sent when there is no email
    address   VARCHAR(150)
);

-- 3. Products
CREATE TABLE Products (
    product_id        INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100)  NOT NULL,
    category          VARCHAR(50),
    unit_price        DECIMAL(10,2) NOT NULL,
    quantity_in_stock INT           NOT NULL DEFAULT 0,
    reorder_level     INT           NOT NULL DEFAULT 5,
    image             VARCHAR(150)  NULL            -- file name in assets/pictures/ (no path)
);

-- 4. Services
CREATE TABLE Services (
    service_id  INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    description VARCHAR(255),
    rate        DECIMAL(10,2) NOT NULL,       -- price per job, or per unit when 'unit' is set
    unit        VARCHAR(10)   NULL,           -- NULL = fixed price per job; 'kW' or 'm²' = rate per unit, customer enters the size
    image       VARCHAR(150)  NULL            -- file name in assets/pictures/services/ (no path)
);

-- 5. Orders (header)
CREATE TABLE Orders (
    order_id     INT AUTO_INCREMENT PRIMARY KEY,
    client_id    INT           NOT NULL,
    order_date   DATE          NOT NULL,
    total_amount DECIMAL(10,2) DEFAULT 0,
    quotation_id INT           NULL UNIQUE,      -- set when the order came from an accepted quotation (FK added below)
    FOREIGN KEY (client_id) REFERENCES Clients(client_id)
);

-- 6. OrderProducts (junction: orders <-> products)
CREATE TABLE OrderProducts (
    order_product_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id         INT           NOT NULL,
    product_id       INT           NOT NULL,
    quantity         INT           NOT NULL,
    unit_price       DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES Orders(order_id),
    FOREIGN KEY (product_id) REFERENCES Products(product_id)
);

-- 7. OrderServices (junction: orders <-> services)
CREATE TABLE OrderServices (
    order_service_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id         INT           NOT NULL,
    service_id       INT           NOT NULL,
    quantity         DECIMAL(10,2) NOT NULL DEFAULT 1,   -- kW or m² for per-unit services
    rate             DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES Orders(order_id),
    FOREIGN KEY (service_id) REFERENCES Services(service_id)
);

-- 8. Inquiries: one row per inquiry from the public form (no login). The items live in InquiryItems.
CREATE TABLE Inquiries (
    inquiry_id     INT AUTO_INCREMENT PRIMARY KEY,
    client_id      INT  NOT NULL,
    user_id        INT  NULL,                    -- the customer account that made it (NULL for a guest)
    message        VARCHAR(500) NULL,
    date_requested DATE NOT NULL,
    status         ENUM('pending', 'contacted', 'closed') NOT NULL DEFAULT 'pending',
    CONSTRAINT fk_inquiries_client FOREIGN KEY (client_id) REFERENCES Clients(client_id),
    CONSTRAINT fk_inquiries_user   FOREIGN KEY (user_id)   REFERENCES Users(user_id) ON DELETE SET NULL
);

-- 9. InquiryItems: the products and services a customer asked about (one row per item, with a quantity).
--    Exactly one of product_id / service_id is set on each row.
CREATE TABLE InquiryItems (
    inquiry_item_id INT AUTO_INCREMENT PRIMARY KEY,
    inquiry_id      INT NOT NULL,
    product_id      INT NULL,
    service_id      INT NULL,
    quantity        DECIMAL(10,2) NOT NULL DEFAULT 1,   -- whole numbers for products; kW or m² can have decimals
    CONSTRAINT fk_inqitems_inquiry FOREIGN KEY (inquiry_id) REFERENCES Inquiries(inquiry_id) ON DELETE CASCADE,
    CONSTRAINT fk_inqitems_product FOREIGN KEY (product_id) REFERENCES Products(product_id),
    CONSTRAINT fk_inqitems_service FOREIGN KEY (service_id) REFERENCES Services(service_id),
    CONSTRAINT chk_inqitems_one CHECK ((product_id IS NOT NULL AND service_id IS NULL)
                                    OR (product_id IS NULL AND service_id IS NOT NULL)),
    CONSTRAINT chk_inqitems_qty CHECK (quantity > 0)
);

-- 10. Quotations: staff price an inquiry before any sale. One quotation per inquiry.
CREATE TABLE Quotations (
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

-- 11. QuotationItems: the priced lines of a quotation. Exactly one of product_id / service_id per row.
CREATE TABLE QuotationItems (
    quotation_item_id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id      INT           NOT NULL,
    product_id        INT           NULL,
    service_id        INT           NULL,
    quantity          DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price        DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_quoteitems_quote   FOREIGN KEY (quotation_id) REFERENCES Quotations(quotation_id) ON DELETE CASCADE,
    CONSTRAINT fk_quoteitems_product FOREIGN KEY (product_id)   REFERENCES Products(product_id),
    CONSTRAINT fk_quoteitems_service FOREIGN KEY (service_id)   REFERENCES Services(service_id),
    CONSTRAINT chk_quoteitems_one CHECK ((product_id IS NOT NULL AND service_id IS NULL)
                                      OR (product_id IS NULL AND service_id IS NOT NULL)),
    CONSTRAINT chk_quoteitems_qty CHECK (quantity > 0)
);

-- Orders can point back to the quotation they came from.
ALTER TABLE Orders ADD CONSTRAINT fk_orders_quotation FOREIGN KEY (quotation_id) REFERENCES Quotations(quotation_id);

-- ============================================================
-- SAMPLE DATA
-- Demo logins (change these before any real use):
--   admin  ->  mkadenda_admin     /  Admin@123
--   staff  ->  cphiri_staff  /  Staff@123
--   customer -> chipo@example.com / Customer@123   (log in with the email as the username)
-- ============================================================
INSERT INTO Users (name, username, password, role, email) VALUES
('Mazuba Kadenda', 'mkadenda_admin',    '$2y$10$WmT6.OptAUwS1wg/0uwFI.ZUh8h8Un1ALYdOINZ7bqrkLxLT2W9.q', 'admin', 'admin@mkengineering.com'),
('Chanda Phiri',      'cphiri_staff', '$2y$10$vEr2H87vDh9fxkPZEuuIuOkOUF4Y1C64OTmX95odMgFedAac/1./m', 'staff', 'chanda@mkengineering.com'),
('Chipo Banda', 'chipo@example.com', '$2y$10$H6ZgGfCzAmXxEFCGaWpkHejydR7cZZdDfBUiLhL0ptzhK51BcEhjm', 'customer', 'chipo@example.com');

INSERT INTO Clients (name, email, phone, address) VALUES
('Mwansa Kunda',    'mwansa@example.com', '0977123456', 'Kitwe, Copperbelt'),
('Zesco Depot Ltd', 'depot@zesco.co.zm',  '0955987654', 'Lusaka'),
('Chipo Banda',     'chipo@example.com',  '0966111222', 'Ndola');

-- The 9 products that have photos in assets/pictures/ (prices and stock are sample values)
INSERT INTO Products (name, category, unit_price, quantity_in_stock, reorder_level, image) VALUES
('MCB',                'Switchgear',   85.00, 40, 10, 'MCB'),
('1P MCB',             'Switchgear',   45.00, 50, 10, '1P MCB'),
('Cable Roll',         'Cabling',     480.00, 15,  5, 'cable roll'),
('8-way DB',           'Switchgear',  620.00, 12,  4, '8-way DB'),
('13A Socket',         'Accessories',  35.00, 60, 15, '13A socket'),
('4P MCB',             'Switchgear',  260.00, 20,  5, '4P MCB'),
('16A Floater Switch', 'Controls',    150.00, 18,  5, '16A floater switch'),
('ATS',                'Switchgear', 1450.00,  6,  2, 'ATS'),
('Contactor',          'Controls',    320.00, 25,  6, 'contactor');

-- The 7 services that have photos in assets/pictures/services/ (rates are sample values)
INSERT INTO Services (name, description, rate, unit, image) VALUES
('Panel Wiring Installation',        'Full wiring installation for a distribution panel',  500.00, NULL, 'panel wiring installation'),
('Fault Diagnosis',                  'On-site electrical fault finding and diagnosis',      250.00, NULL, 'fault diagnosis'),
('Cable Termination',                'Termination and testing of power cables',             180.00, NULL, 'cable termination'),
('Automatic Gate Installation',      'Supply and installation of automatic gate motors',   1500.00, NULL, 'automatic gate installation'),
('CCTV Installation',                'Camera, recorder and cabling installation',          1200.00, NULL, 'cctv installation'),
('Residential & Commercial Wiring',  'Priced by the floor area of the building',             20.00, 'm²', 'residential & commercial wiring'),
('Solar Installation',               'Priced by the inverter size',                        1200.00, 'kW', 'solar installation');

-- One sample order: Mwansa Kunda buys 2 circuit breakers and 1 wiring installation (stock already reflects this)
INSERT INTO Orders (client_id, order_date, total_amount) VALUES (1, CURDATE(), 670.00);
INSERT INTO OrderProducts (order_id, product_id, quantity, unit_price) VALUES (1, 1, 2, 85.00);
INSERT INTO OrderServices (order_id, service_id, quantity, rate)       VALUES (1, 1, 1, 500.00);

-- One sample inquiry with two items: 2 distribution boards (product 4) and 1 wiring installation (service 1)
INSERT INTO Inquiries (client_id, user_id, message, date_requested, status)
VALUES (3, 3, 'Please quote for two boards and the installation.', CURDATE(), 'pending');
INSERT INTO InquiryItems (inquiry_id, product_id, service_id, quantity) VALUES
(1, 4, NULL, 2),
(1, NULL, 1, 1);
