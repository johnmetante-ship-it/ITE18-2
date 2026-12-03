@echo off
cd /d "%~dp0Backend"

if exist "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" (
    "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe" artisan serve
) else if exist "C:\ITE18_WebApp\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe" (
    "C:\ITE18_WebApp\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe" artisan serve
) else (
    php artisan serve
)

pause
