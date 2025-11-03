@echo off
echo ========================================
echo IMS XAMPP Installation Script
echo ========================================
echo.

REM Check if XAMPP exists
if not exist "C:\xampp\htdocs" (
    echo ERROR: XAMPP not found at C:\xampp\htdocs
    echo Please install XAMPP first or update the path in this script.
    pause
    exit /b 1
)

echo Step 1: Copying files to XAMPP...
if not exist "C:\xampp\htdocs\inventory_management_system\php_xampp\" mkdir "C:\xampp\htdocs\inventory_management_system\php_xampp\"
xcopy /E /I /Y "%~dp0*" "C:\xampp\htdocs\inventory_management_system\php_xampp\"

if errorlevel 1 (
    echo ERROR: Failed to copy files!
    pause
    exit /b 1
)

echo.
echo Step 2: Files copied successfully!
echo.
echo Step 3: Next steps:
echo   1. Start XAMPP Control Panel
echo   2. Start Apache and MySQL
echo   3. Open: http://localhost:8080/phpmyadmin
echo   4. Import: C:\xampp\htdocs\inventory_management_system\php_xampp\db.sql
echo   5. Open: http://localhost:8080/inventory_management_system/php_xampp/views/login.php
echo.
echo Default login:
echo   Username: admin
echo   Password: admin123
echo.
pause

