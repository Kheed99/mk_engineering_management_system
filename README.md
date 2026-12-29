# MK Engineering — Product and Service Management System

A web-based system for a small engineering company that sells electrical products and provides
engineering services. Built with **PHP (PDO)**, **MySQL** and **Bootstrap 5** for a Database Management
Systems course project.

## Who can do what

| Role | Login? | Can do |
|------|--------|--------|
| **Guest (no account)** | No | Browse products and services and send one inquiry listing as many products and services as they need, each with a quantity. Must give an email or WhatsApp number, and gets a reference code (INQ-0007) to track the inquiry |
| **Registered customer** | Yes (optional) | Everything a guest can do, plus a My Account page: track inquiries, view and accept quotations, view invoices |
| **Staff** | Yes | Record orders (products and/or services), manage customers, follow up and convert inquiries, view invoices |
| **Admin** | Yes | Everything staff can do, plus manage products, services and **staff accounts**, and view all reports (tables and charts) |

Only the admin can create staff accounts. Customers can register themselves (the role is fixed to `customer`) or
stay guests. A customer sees only their own inquiries, quotations and invoices.

## Per-unit service prices

Solar Installation is priced at K1,200 per kW of inverter size and Residential & Commercial Wiring at K20 per m² of
building area. On the inquiry form the customer enters the size and sees an estimate. The quotation and invoice
multiply the size by the rate. The admin can set any service to "per job", "per kW" or "per m²" under Admin > Services.

## How an inquiry becomes an invoice

1. Customer sends an **inquiry** (guest or registered).
2. Staff open it and create a **quotation** (prices, valid for N days). Registered customers see it in My Account;
   for guests, staff press **Send by WhatsApp** or **Send by email**, which open the message ready to send.
3. The customer accepts (registered customers click Accept; for guests, staff mark it accepted).
4. Staff press **Convert to order & invoice**. Stock is deducted at this point, using the quoted prices.

## Database (11 tables)

`Users`, `Clients`, `Products`, `Services`, `Orders`, `OrderProducts`, `OrderServices`, `Inquiries`, `InquiryItems`, `Quotations`, `QuotationItems`
(normalised to 3NF, foreign keys on every relationship).

## Setup on XAMPP (Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\mk_engineering`.
3. Open `http://localhost/phpmyadmin`, then **Import** `database/schema.sql`.
   (Already built an earlier version? Select `mk_engineering_db`, open the **SQL** tab and run
   `database/migrate_to_v2.sql` if you have the Day-1 database, then `database/migrate_to_v3.sql`
   for multi-item inquiries, then `database/migrate_to_v4.sql` for product photos, then `database/migrate_to_v5.sql` for customer accounts and
   quotations, then `database/migrate_to_v6.sql` for service photos, then `database/migrate_to_v7.sql` for per-unit service prices. Your data is kept.)
4. Open `http://localhost/mk_engineering/`.

If you place the project in a different folder name, change `BASE_URL` in `config/config.php`.
Database settings are in `config/db.php` (defaults: user `root`, no password).

The pages load Bootstrap and Chart.js from a CDN, so they need an internet connection unless you add the
offline copies described in `assets/vendor/README.txt` (recommended for presentations).

## Demo logins (sample data — change before any real use)

| Role | Username | Password |
|------|----------|----------|
| Admin | `mkadenda_admin` | `Admin@123` |
| Staff | `cphiri_staff` | `Staff@123` |
| Customer | `chipo@example.com` | `Customer@123` |

## Security features

- Passwords stored with `password_hash()` and checked with `password_verify()`
- All database access through PDO prepared statements (SQL injection protection)
- Output escaped with `htmlspecialchars()` (XSS protection)
- CSRF token on every form that changes data; deletes only work as POST
- Role checks on every protected page; session id regenerated at login; customers can only open their own quotations and invoices
- Order creation runs inside a database transaction, so stock and orders never end up half-saved

## Project structure

```
index.php, browse.php, inquiry.php   public pages
track.php, register.php              guest tracking, customer sign-up
login.php, logout.php                login for staff, admin and customers
quotation.php                        quotation page (staff and the owning customer)
customer/                            customer dashboard (inquiries, quotations, invoices)
admin/                               dashboard, products, services, staff accounts, reports
staff/                               dashboard, orders, invoices, inquiries, customers
includes/                            init (helpers), header, footer
config/                              config.php (base URL), db.php (connection)
assets/theme.css                     navy + orange theme
assets/pictures/                     product photos; assets/pictures/services/ holds service photos
database/                            schema.sql, migrate_to_v2.sql ... migrate_to_v7.sql
```
