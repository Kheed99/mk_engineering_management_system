# MK Engineering — Product and Service Management System

A web-based system for a small engineering company that sells electrical products and provides
engineering services. Built with **PHP (PDO)**, **MySQL** and **Bootstrap 5** for a Database Management
Systems course project.

## Who can do what

| Role                   | Login? | Can do                                                                                                                                                          |
| ---------------------- | ------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Visitor / customer** | No     | Browse products and services on the homepage and send one inquiry listing as many products and services as they need, each with a quantity (name + phone/email) |
| **Staff**              | Yes    | Record orders (products and/or services), manage customers, follow up and convert inquiries, view invoices                                                      |
| **Admin**              | Yes    | Everything staff can do, plus manage products, services and **staff accounts**, and view all reports (tables and charts)                                        |

Only the admin can create staff accounts. Customers never log in: their details are stored only when they
submit an inquiry or when staff add them.

## Database (9 tables)

`Users`, `Clients`, `Products`, `Services`, `Orders`, `OrderProducts`, `OrderServices`, `Inquiries`, `InquiryItems`
(normalised to 3NF, foreign keys on every relationship).

## Setup on XAMPP (Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\mk_engineering`.
3. Open `http://localhost/phpmyadmin`, then **Import** `database/schema.sql`.
   (Already built an earlier version? Select `mk_engineering_db`, open the **SQL** tab and run
   `database/migrate_to_v2.sql` if you have the Day-1 database, then `database/migrate_to_v3.sql`
   for multi-item inquiries. Your data is kept.)
4. Open `http://localhost/mk_engineering/`.

If you place the project in a different folder name, change `BASE_URL` in `config/config.php`.
Database settings are in `config/db.php` (defaults: user `root`, no password).

The pages load Bootstrap and Chart.js from a CDN, so they need an internet connection unless you add the
offline copies described in `assets/vendor/README.txt` (recommended for presentations).

## Demo logins (sample data — change before any real use)

| Role  | Username         | Password    |
| ----- | ---------------- | ----------- |
| Admin | `mkadenda_admin` | `Admin@123` |
| Staff | `cphiri_staff`   | `Staff@123` |

## Security features

- Passwords stored with `password_hash()` and checked with `password_verify()`
- All database access through PDO prepared statements (SQL injection protection)
- Output escaped with `htmlspecialchars()` (XSS protection)
- CSRF token on every form that changes data; deletes only work as POST
- Role checks on every protected page; session id regenerated at login
- Order creation runs inside a database transaction, so stock and orders never end up half-saved

## Project structure

```
index.php, browse.php, inquiry.php   public pages
login.php, logout.php                staff / admin login
admin/                               dashboard, products, services, staff accounts, reports
staff/                               dashboard, orders, invoices, inquiries, customers
includes/                            init (helpers), header, footer
config/                              config.php (base URL), db.php (connection)
assets/theme.css                     navy + orange theme
database/                            schema.sql, migrate_to_v2.sql, migrate_to_v3.sql
```
