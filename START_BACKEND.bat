@echo off
setlocal enabledelayedexpansion

REM Change to the Backend folder (same location as this script)
cd /d "%~dp0Backend"

REM ---- Locate PHP ----
set "PHP="
for /f "delims=" %%P in ('where php 2^>nul') do (
    if not defined PHP set "PHP=%%P"
)

if not defined PHP if exist "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" set "PHP=C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe"
if not defined PHP if exist "C:\ITE18_WebApp\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe" set "PHP=C:\ITE18_WebApp\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe"

if not defined PHP (
    echo PHP was not found. Install PHP 8.3 or update this script.
    pause
    exit /b 1
)

echo Using PHP: !PHP!

REM ---- Composer setup ----
set "COMPOSER="
for /f "delims=" %%C in ('where composer 2^>nul') do (
    if not defined COMPOSER set "COMPOSER=%%C"
)

if not defined COMPOSER if exist "C:\laragon\bin\composer\composer.bat" set "COMPOSER=C:\laragon\bin\composer\composer.bat"

if not exist "vendor\autoload.php" (
    if not defined COMPOSER (
        echo Composer was not found.
        pause
        exit /b 1
    )
    echo Installing backend Composer dependencies...
    call "!COMPOSER!" install --no-interaction
    if errorlevel 1 (
        echo Composer install failed.
        pause
        exit /b 1
    )
)

REM ---- Create .env and Laravel app key ----
if not exist ".env" (
    echo Creating .env from .env.example...
    copy ".env.example" ".env" >nul
)

REM ---- Ensure MySQL settings ----
for /f "delims=" %%L in ('findstr /b "APP_KEY=" ".env"') do set "APP_KEY_LINE=%%L"
if "!APP_KEY_LINE!"=="APP_KEY=" (
    echo Generating Laravel application key...
    "!PHP!" artisan key:generate --force
)

powershell -NoProfile -ExecutionPolicy Bypass -Command "$p='.env'; $s=Get-Content $p -Raw; $replacements=@{'DB_CONNECTION'=>'mysql';'DB_HOST'=>'127.0.0.1';'DB_PORT'=>'3306';'DB_DATABASE'=>'ite18_webapp2';'DB_USERNAME'=>'root';'DB_PASSWORD'=>''}; foreach($key in $replacements.Keys){ $pattern='(?m)^'+[regex]::Escape($key)+'=.*$'; $value=$replacements[$key]; if($s -match $pattern){ $s=[regex]::Replace($s,$pattern,$key+'='+$value) } else { $s += \"`r`n$key=$value\" } }; Set-Content -Path $p -Value $s -NoNewline" >nul

REM ---- Locate MySQL 8.4.3 ----
set "MYSQL="
for /d %%D in ("C:\laragon\bin\mysql\mysql-*\bin") do (
    if exist "%%D\mysql.exe" if not defined MYSQL set "MYSQL=%%D\mysql.exe"
)
if not defined MYSQL if exist "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" set "MYSQL=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe"
if not defined MYSQL if exist "C:\xampp\mysql\bin\mysql.exe" set "MYSQL=C:\xampp\mysql\bin\mysql.exe"

if not defined MYSQL (
    echo MySQL was not found.
    echo Start Laragon or MySQL, then run this script again.
    pause
    exit /b 1
)

echo Using MySQL: !MYSQL!

REM ---- Start Laragon/MySQL if it is not running ----
tasklist /fi "imagename eq mysqld.exe" | find /i "mysqld.exe" >nul
if errorlevel 1 (
    if exist "C:\laragon\laragon.exe" (
        echo Starting Laragon...
        start "Laragon" "C:\laragon\laragon.exe"
        timeout /t 5 /nobreak >nul
    )
)

REM ---- Create the application database ----
echo Creating database ite18_webapp2 if needed...
"!MYSQL!" -u root -e "CREATE DATABASE IF NOT EXISTS ite18_webapp2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >nul 2>nul
if errorlevel 1 (
    echo Could not create the database.
    echo Start MySQL and verify that root can connect without a password, or update DB credentials in Backend\.env.
    pause
    exit /b 1
)

REM ---- Apply migrations ----
echo Applying database migrations...
"!PHP!" artisan migrate --force
if errorlevel 1 (
    echo Laravel migrations failed.
    pause
    exit /b 1
)

REM ---- Seed once if destination and marketplace tables are empty ----
for /f "delims=" %%N in ('"!MYSQL!" -u root -N -e "SELECT COUNT(*) FROM ite18_webapp2.destinations;" 2^>nul') do set "DESTINATION_COUNT=%%N"
for /f "delims=" %%N in ('"!MYSQL!" -u root -N -e "SELECT COUNT(*) FROM ite18_webapp2.marketplace_items;" 2^>nul') do set "ITEM_COUNT=%%N"

if "!DESTINATION_COUNT!"=="0" (
    echo Seeding missing destination data...
    "!PHP!" artisan db:seed --class=DatabaseSeeder --force
)

if "!ITEM_COUNT!"=="0" (
    echo Seeding missing marketplace data...
    "!PHP!" artisan db:seed --class=DatabaseSeeder --force
)

if not "!DESTINATION_COUNT!"=="0" if not "!ITEM_COUNT!"=="0" (
    echo Destination and marketplace data already exists.
)

REM ---- Start Laravel API server ----
echo.
echo Starting Laravel API at http://localhost:8000
"!PHP!" artisan serve --host=127.0.0.1 --port=8000

pause
endlocal
