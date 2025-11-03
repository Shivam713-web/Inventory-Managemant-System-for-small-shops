# Complete XAMPP Setup Guide

## Quick Setup Steps

### 1. Copy Files to XAMPP

Copy the entire `php_xampp` folder to your XAMPP htdocs directory:
```
C:\xampp\htdocs\inventory_management_system\php_xampp\
```

Your structure should be:
```
C:\xampp\htdocs\inventory_management_system\php_xampp\
├── api\
│   ├── alerts.php
│   ├── analytics.php
│   ├── auth.php
│   ├── inventory.php
│   ├── products.php
│   └── sales.php
├── views\
│   ├── alerts.php
│   ├── analytics.php
│   ├── dashboard.php
│   ├── header.php
│   ├── inventory.php
│   ├── login.php
│   ├── products.php
│   ├── products_create.php
│   ├── register.php
│   └── sales.php
├── public\
│   └── css\
│       ├── app.css
│       ├── components.css
│       └── login.css
├── config.php
├── db.sql
└── index.php
```

### 2. Start XAMPP Services

1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL**

### 3. Import Database

1. Open phpMyAdmin: `http://localhost:8080/phpmyadmin`
2. Click **Import** tab
3. Choose file: `C:\xampp\htdocs\inventory_management_system\php_xampp\db.sql`
4. Click **Go**
5. Database `inventory_management_system` will be created with tables and default admin user

### 4. Configure Database (if needed)

Edit `C:\xampp\htdocs\inventory_management_system\php_xampp\config.php` if your MySQL credentials differ:
```php
$DB_USER = 'root';  // Change if different
$DB_PASS = '';      // Change if you set a password
```

### 5. Access the Application

1. Open browser: `http://localhost:8080/inventory_management_system/php_xampp/index.php`
2. Or login: `http://localhost:8080/inventory_management_system/php_xampp/views/login.php`

**Default Login:**
- Username: `admin`
- Password: `admin123`

## Features

✅ **Dashboard** - Overview with stats cards, low stock alerts, recent sales
✅ **Products** - CRUD operations for products
✅ **Inventory** - Stock management with low/overstock views
✅ **Sales** - Record and view sales transactions
✅ **Analytics** - Charts and reports for trends and performance
✅ **Alerts** - System notifications and low stock warnings

## Pages

- Dashboard: `http://localhost:8080/inventory_management_system/php_xampp/index.php`
- Products: `http://localhost:8080/inventory_management_system/php_xampp/views/products.php`
- Inventory: `http://localhost:8080/inventory_management_system/php_xampp/views/inventory.php`
- Sales: `http://localhost:8080/inventory_management_system/php_xampp/views/sales.php`
- Analytics: `http://localhost:8080/inventory_management_system/php_xampp/views/analytics.php`
- Alerts: `http://localhost:8080/inventory_management_system/php_xampp/views/alerts.php`
- Login: `http://localhost:8080/inventory_management_system/php_xampp/views/login.php`
- Register: `http://localhost:8080/inventory_management_system/php_xampp/views/register.php`

## API Endpoints

All API endpoints are in `/inventory_management_system/php_xampp/api/` and use JSON format:
- `POST /inventory_management_system/php_xampp/api/auth.php?action=login` - Login
- `POST /inventory_management_system/php_xampp/api/auth.php?action=register` - Register
- `GET /inventory_management_system/php_xampp/api/products.php` - List products
- `POST /inventory_management_system/php_xampp/api/products.php` - Create product
- `PUT /inventory_management_system/php_xampp/api/products.php?id=X` - Update product
- `DELETE /inventory_management_system/php_xampp/api/products.php?id=X` - Delete product
- And more...

## Troubleshooting

### Database Connection Error
- Check MySQL is running in XAMPP
- Verify database credentials in `config.php`
- Make sure `inventory_management_system` database exists

### CSS Not Loading
- Check file paths in views (should be `/inventory_management_system/php_xampp/public/css/...`)
- Verify `.htaccess` file exists (for CORS)

### Session Issues
- Make sure Apache is running
- Check PHP sessions are enabled

### API Calls Failing
- Check browser console for errors
- Verify CORS headers in `.htaccess`
- Make sure you're logged in (sessions)

## Notes

- All styling matches the `mp_ims` design
- Uses the same CSS files from mp_ims
- Session-based authentication
- Works entirely on XAMPP (Apache + MySQL + PHP)
