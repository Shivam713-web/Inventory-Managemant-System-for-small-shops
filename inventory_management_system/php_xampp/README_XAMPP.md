# IMS PHP API for XAMPP

This folder contains a PHP/MySQL implementation of the IMS backend that runs on XAMPP (Apache + PHP + MySQL/MariaDB).

## What you get

- PHP REST-style endpoints with JSON responses
- Session-based authentication (login/register/logout)
- Products CRUD
- Inventory listing and updates (low/overstock helpers)
- Sales creation/listing and stats
- Analytics endpoints (dashboard, trends, categories, profitability)
- Alerts endpoints (list, unread count, mark read)

## Files

- `config.php` – DB connection, CORS, helpers
- `db.sql` – MySQL schema + seed admin
- `api/` – PHP endpoints
- `.htaccess` – Basic CORS headers

## Setup (Windows + XAMPP)

1. Start XAMPP (Apache and MySQL).
2. Open phpMyAdmin (`http://localhost/phpmyadmin`).
3. Import the schema:
   - Create database `inventory_management_system` or import directly using `php_xampp/db.sql`.
   - In phpMyAdmin, select `Import` and choose the `db.sql` file.
4. Copy files to htdocs:
   - Copy the entire `php_xampp` folder to `C:\xampp\htdocs\ims` (so you get `C:\xampp\htdocs\ims\api\...`).
5. Configure DB (optional):
   - Edit `C:\xampp\htdocs\ims\config.php` if your MySQL user/password differ.
6. Test endpoints (use a REST client like Postman):
   - Register: `POST http://localhost:8080/inventory_management_system/php_xampp/api/auth.php?action=register`
     - JSON Body: `{ "username": "user1", "email": "u1@example.com", "password": "secret123" }`
   - Login: `POST http://localhost:8080/inventory_management_system/php_xampp/api/auth.php?action=login`
     - JSON Body: `{ "username": "admin", "password": "admin123" }` (from seed)
   - Me: `GET http://localhost:8080/inventory_management_system/php_xampp/api/auth.php?action=me`
   - Products list: `GET http://localhost:8080/inventory_management_system/php_xampp/api/products.php`
   - Create product: `POST http://localhost:8080/inventory_management_system/php_xampp/api/products.php`
   - Update product: `PUT http://localhost:8080/inventory_management_system/php_xampp/api/products.php?id=1`
   - Delete product: `DELETE http://localhost:8080/inventory_management_system/php_xampp/api/products.php?id=1`
   - Inventory (all/low/over):
     - `GET http://localhost:8080/inventory_management_system/php_xampp/api/inventory.php`
     - `GET http://localhost:8080/inventory_management_system/php_xampp/api/inventory.php?view=low`
     - `GET http://localhost:8080/inventory_management_system/php_xampp/api/inventory.php?view=over`
   - Sales list: `GET http://localhost:8080/inventory_management_system/php_xampp/api/sales.php`
   - Sales stats: `GET http://localhost:8080/inventory_management_system/php_xampp/api/sales.php?action=stats`
   - Create sale: `POST http://localhost:8080/inventory_management_system/php_xampp/api/sales.php`
   - Analytics dashboard: `GET http://localhost:8080/inventory_management_system/php_xampp/api/analytics.php?action=dashboard`
   - Alerts list: `GET http://localhost:8080/inventory_management_system/php_xampp/api/alerts.php`
   - Unread count: `GET http://localhost:8080/inventory_management_system/php_xampp/api/alerts.php?action=unread-count`
   - Mark read: `PUT http://localhost:8080/inventory_management_system/php_xampp/api/alerts.php?id=1&action=read`
   - Mark all read: `PUT http://localhost:8080/inventory_management_system/php_xampp/api/alerts.php?action=read-all`

## Notes

- Endpoints rely on PHP sessions, so they are stateful. Use the same client session (send cookies) for authenticated routes.
- CORS headers are included to allow browser-based clients. You can restrict origins in `config.php`.
- You can build a PHP UI on top or call these endpoints from any web frontend served by Apache.

## Default admin

- Username: `admin`
- Password: `admin123`

Change or remove the seed in `db.sql` for production.
