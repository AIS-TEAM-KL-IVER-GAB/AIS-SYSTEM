@'
@echo off
title Academic Information System
setlocal

set "AIS_DIR=%~dp0"
set "PHP_EXE=php"

if defined AIS_PHP_EXE set "PHP_EXE=%AIS_PHP_EXE%"

echo ==========================================
echo       ACADEMIC INFORMATION SYSTEM
echo ==========================================
echo.

"%PHP_EXE%" -v >nul 2>&1

if errorlevel 1 (
    echo ERROR: PHP was not found.
    echo Install PHP and add it to PATH,
    echo or set the AIS_PHP_EXE environment variable.
    pause
    exit /b 1
)

echo PHP Version:
"%PHP_EXE%" -v
echo.

echo Checking port 3000...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3000 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 (
    echo AIS server is already running!
    goto OPEN_BROWSER
)

echo Starting AIS PHP Server...

start "AIS PHP Server" /D "%AIS_DIR%" cmd /k ""%PHP_EXE%" -S 127.0.0.1:3000 -t "%AIS_DIR%" "%AIS_DIR%server.php""

echo Waiting for server...
timeout /t 5 /nobreak >nul

:OPEN_BROWSER
echo Opening AIS...
start "" "http://127.0.0.1:3000/"

echo.
echo AIS is running at http://127.0.0.1:3000/
echo Keep the AIS PHP Server window open.
echo.
pause
endlocal
'@ | Set-Content .\start.bat