@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

set "catalog=%~dp0Documentation\MODULE4_REQUIREMENTS_CATALOG.txt"

if not exist "%catalog%" (
    echo The requirements catalog was not found:
    echo %catalog%
    pause
    exit /b 1
)

cls
echo ============================================================
echo  Module 4 - AgriSuroy Requirements Catalog
echo ============================================================
echo.
echo Requirement counts:
findstr /R /C:"^FR-" "%catalog%" > "%TEMP%\agrisuroy_fr.txt"
for /f %%A in ('find /v /c "" ^< "%TEMP%\agrisuroy_fr.txt"') do set "FR_COUNT=%%A"
findstr /R /C:"^NFR-" "%catalog%" > "%TEMP%\agrisuroy_nfr.txt"
for /f %%A in ('find /v /c "" ^< "%TEMP%\agrisuroy_nfr.txt"') do set "NFR_COUNT=%%A"
echo   Functional requirements: %FR_COUNT%
echo   Non-functional requirements: %NFR_COUNT%
echo.
echo Opening: %catalog%
start "" notepad.exe "%catalog%"

echo.
echo Press any key to close this window.
pause >nul
endlocal
