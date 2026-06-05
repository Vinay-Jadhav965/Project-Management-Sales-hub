@echo off
echo WEMakeStudio Database Quick Setup for XAMPP
echo ========================================
echo.

REM Check if XAMPP MySQL is running
echo Checking MySQL service...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I "mysqld.exe" >NUL
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: MySQL is not running!
    echo Please start XAMPP and start the MySQL service.
    pause
    exit /b 1
)

echo MySQL is running. Continuing with setup...
echo.

REM Set MySQL path (adjust if your XAMPP is in different location)
set MYSQL_PATH="C:\xampp\mysql\bin"
cd %MYSQL_PATH%

REM Create database
echo Creating database...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS wemakestudio_exhibitions CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

REM Import schema
echo Importing database schema...
mysql -u root wemakestudio_exhibitions < "D:\xampp\htdocs\Project Management Sales hub\database\schema.sql"

REM Import updates
echo Importing database updates...
mysql -u root wemakestudio_exhibitions < "D:\xampp\htdocs\Project Management Sales hub\database\updates.sql"

echo.
echo ========================================
echo Database setup completed successfully!
echo.
echo Default Login Credentials:
echo Username: admin
echo Password: admin123
echo.
echo You can now access the application at:
echo http://localhost/Project Management Sales hub/frontend/index.html
echo.
echo IMPORTANT: Change the default password after first login!
echo ========================================
pause
