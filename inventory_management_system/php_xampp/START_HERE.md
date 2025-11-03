# 🚀 QUICK START GUIDE - IMS on XAMPP

## Step-by-Step Setup

### 1️⃣ Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** for:
   - ✅ **Apache** (must be green)
   - ✅ **MySQL** (must be green)

### 2️⃣ Copy Files to XAMPP

**Option A: Manual Copy**
1. Copy the entire `php_xampp` folder
2. Paste it into `C:\xampp\htdocs\inventory_management_system\`
3. Final path should be `C:\xampp\htdocs\inventory_management_system\php_xampp\`

**Option B: Use Command (Run in this folder)**
```powershell
xcopy php_xampp C:\xampp\htdocs\inventory_management_system\php_xampp\ /E /I
```

### 3️⃣ Create Database

1. Open browser: `http://localhost/phpmyadmin`
2. Click **Import** tab (top menu)
3. Click **Choose File**
4. Select: `C:\xampp\htdocs\inventory_management_system\php_xampp\db.sql`
5. Click **Go** at bottom
6. Wait for "Import has been successfully finished"

### 4️⃣ Test Database Connection

1. Open: `http://localhost:8080/inventory_management_system/php_xampp/config.php`
2. Should see: `{"status":"ok"}` or blank page (not an error)

### 5️⃣ Access Application

**Login Page:**
```
http://localhost:8080/inventory_management_system/php_xampp/views/login.php
```

**Default Credentials:**
- Username: `admin`
- Password: `admin123`

### 6️⃣ If You See Errors

**"Database connection failed"**
- Check MySQL is running (green in XAMPP)
- Check credentials in `C:\xampp\htdocs\inventory_management_system\php_xampp\config.php`
- Default: user=`root`, password=`""` (empty)

**"404 Not Found" or "File not found"**
- Check folder is at `C:\xampp\htdocs\inventory_management_system\php_xampp\`
- Check Apache is running
- Try: `http://localhost:8080/inventory_management_system/php_xampp/`

**"CSS not loading"**
- Check path in browser: `http://localhost:8080/inventory_management_system/php_xampp/public/css/app.css`
- Should show CSS code (not 404)

**"Session errors"**
- Check Apache is running
- Check PHP is enabled in XAMPP

### 7️⃣ Folder Structure (Should Be)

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
├── index.php
└── .htaccess
```

### 8️⃣ Quick Test URLs

Test these in your browser:
1. `http://localhost:8080` → Should show XAMPP dashboard
2. `http://localhost:8080/inventory_management_system/php_xampp/index.php` → Dashboard (or redirects to login)
3. `http://localhost:8080/inventory_management_system/php_xampp/views/login.php` → Login page
4. `http://localhost/phpmyadmin` → Should show phpMyAdmin

### 9️⃣ Common Issues & Fixes

**Issue: White screen / Blank page**
- Enable PHP errors: Edit `C:\xampp\php\php.ini`
- Find `display_errors = Off` → Change to `On`
- Restart Apache

**Issue: "Call to undefined function"**
- Check PHP version (need 7.4+)
- PDO extension should be enabled

**Issue: Can't login**
- Check database imported correctly
- Verify admin user exists: Run in phpMyAdmin:
  ```sql
  SELECT * FROM inventory_management_system.users WHERE username='admin';
  ```

**Issue: API calls not working**
- Open browser DevTools (F12) → Console tab
- Look for CORS errors
- Check `.htaccess` file exists in `ims\` folder

### 🔟 Still Not Working?

1. **Check XAMPP Logs:**
   - Apache: Click "Logs" → "Apache" in XAMPP
   - MySQL: Click "Logs" → "MySQL" in XAMPP

2. **Check PHP Version:**
   - Open: `http://localhost/dashboard/phpinfo.php`
   - Should show PHP version (7.4+ recommended)

3. **Verify Ports:**
   - Apache: Port 80 (or 8080 if 80 is busy)
   - MySQL: Port 3306
   - If ports are busy, change in XAMPP Config

## ✅ Success Indicators

When working correctly, you should see:
- ✅ Login page with blue header "MP IMS"
- ✅ Beautiful gradient background
- ✅ Form inputs styled properly
- ✅ After login: Dashboard with stat cards
- ✅ Navigation menu working

## 📞 Need Help?

Check these files for more info:
- `SETUP_XAMPP.md` - Detailed setup
- `README_XAMPP.md` - API documentation

