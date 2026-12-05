@echo off
setlocal
cd /d "%~dp0"
echo === Joe's Pizza - setup ===

where php >nul 2>nul || (echo PHP not found in PATH. Install PHP 8.3+ or XAMPP and add php to PATH. & pause & exit /b 1)
where composer >nul 2>nul || (echo Composer not found. Install from https://getcomposer.org & pause & exit /b 1)

if not exist .env (
  copy .env.example .env >nul
  set NEWENV=1
)

for /f "tokens=1-3 delims==" %%a in ('findstr /b "DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD" .env') do set "%%a=%%b"

echo Creating MySQL database %DB_DATABASE% (if mysql client is available)...
where mysql >nul 2>nul && (
  if "%DB_PASSWORD%"=="" (
    mysql -h %DB_HOST% -P %DB_PORT% -u %DB_USERNAME% -e "CREATE DATABASE IF NOT EXISTS `%DB_DATABASE%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  ) else (
    mysql -h %DB_HOST% -P %DB_PORT% -u %DB_USERNAME% -p%DB_PASSWORD% -e "CREATE DATABASE IF NOT EXISTS `%DB_DATABASE%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  )
) || echo mysql client not in PATH - create database "%DB_DATABASE%" manually in phpMyAdmin.

call composer install || (pause & exit /b 1)
if defined NEWENV php artisan key:generate --force
php artisan migrate --seed --force || (echo Migration failed. Check MySQL is running and .env DB_ settings. & pause & exit /b 1)

echo.
echo Done. Open http://localhost:8000
php artisan serve
