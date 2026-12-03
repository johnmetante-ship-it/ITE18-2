@echo off
setlocal

REM Start the frontend and open it in a narrow browser window for mobile testing.
cd /d "%~dp0Frontend"

where npm >nul 2>nul
if errorlevel 1 (
    echo npm was not found. Install Node.js LTS from https://nodejs.org and try again.
    pause
    exit /b 1
)

if not exist "node_modules" (
    echo Installing frontend dependencies...
    call npm install
    if errorlevel 1 (
        echo npm install failed.
        pause
        exit /b 1
    )
)

start "AgriSuroy Vite Server" cmd /k "cd /d "%~dp0Frontend" && npm run dev -- --host 0.0.0.0"

REM Wait briefly for Vite to accept connections before opening the browser.
for /l %%L in (1,1,20) do (
    curl -s -o nul http://localhost:5173 >nul 2>nul
    if not errorlevel 1 goto browser
)

:browser
set "url=http://localhost:5173"

if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
    start "" "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" --window-size=390,844 "%url%"
) else if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" --window-size=390,844 "%url%"
) else if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" (
    start "" "%LocalAppData%\Google\Chrome\Application\chrome.exe" --window-size=390,844 "%url%"
) else (
    start "" "%url%"
)

endlocal
