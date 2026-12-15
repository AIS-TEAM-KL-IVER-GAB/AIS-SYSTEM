
@echo off
title KIG Technologies - Academic Information System
setlocal EnableExtensions

REM Always use the presentation database
set "AIS_DB_MODE=presentation"

set "AIS_DIR=%~dp0"
set "PHP_EXE="
set "XAMPP_DIR=C:\xampp"
set "MYSQL_START=%XAMPP_DIR%\mysql_start.bat"

echo ==========================================
echo             KIG KOLOKOYS
echo       ACADEMIC INFORMATION SYSTEM
echo ==========================================
echo.
echo Database Mode: PRESENTATION
echo Database: ais_db_presentation
echo.

REM 1. Locate PHP
if defined AIS_PHP_EXE (
    if exist "%AIS_PHP_EXE%" set "PHP_EXE=%AIS_PHP_EXE%"
)

if not defined PHP_EXE (
    if exist "C:\php-8.5.11\php.exe" (
        set "PHP_EXE=C:\php-8.5.11\php.exe"
    )
)

if not defined PHP_EXE (
    if exist "%XAMPP_DIR%\php\php.exe" (
        set "PHP_EXE=%XAMPP_DIR%\php\php.exe"
    )
)

if not defined PHP_EXE (
    for /f "delims=" %%P in ('where.exe php 2^>nul') do (
        if not defined PHP_EXE set "PHP_EXE=%%P"
    )
)

if not defined PHP_EXE (
    echo ERROR: PHP was not found.
    goto ERROR_EXIT
)

echo PHP found: %PHP_EXE%
"%PHP_EXE%" -v
if errorlevel 1 goto PHP_ERROR

REM 2. Validate required files
if not exist "%XAMPP_DIR%\xampp-control.exe" (
    echo ERROR: XAMPP Control Panel not found.
    goto ERROR_EXIT
)

if not exist "%MYSQL_START%" (
    echo ERROR: MySQL startup script not found.
    goto ERROR_EXIT
)

if not exist "%AIS_DIR%config\config.php" (
    echo ERROR: Database configuration not found.
    goto ERROR_EXIT
)

if not exist "%AIS_DIR%server.php" (
    echo ERROR: server.php not found.
    goto ERROR_EXIT
)

if not exist "%AIS_DIR%public\index.php" (
    echo ERROR: public\index.php not found.
    goto ERROR_EXIT
)

REM 3. Check whether port 3000 is already occupied
echo.
echo Checking PHP server port 3000...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3000 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto PORT_IN_USE

REM 4. Open XAMPP Control Panel if not already open
echo.
echo Checking XAMPP Control Panel...

powershell -NoProfile -Command "if (Get-Process -Name 'xampp-control' -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"

if errorlevel 1 (
    echo Opening XAMPP Control Panel...
    start "" "%XAMPP_DIR%\xampp-control.exe"
) else (
    echo XAMPP Control Panel is already running.
)

REM 5. Check MariaDB
echo.
echo Checking MariaDB on port 3306...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto MYSQL_READY

echo MySQL is not running. Starting XAMPP MySQL...
start "XAMPP MySQL" /min cmd /c ""%MYSQL_START%""

REM 6. Wait for database availability
echo.
echo Waiting for MariaDB...

set /a DB_WAIT=0

:WAIT_MYSQL
powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto MYSQL_READY

if %DB_WAIT% GEQ 30 goto MYSQL_ERROR

timeout /t 2 /nobreak >nul
set /a DB_WAIT+=1
goto WAIT_MYSQL

:MYSQL_READY
echo MariaDB port is available.

REM 7. Verify actual presentation database connection
echo.
echo Verifying presentation database connection...

pushd "%AIS_DIR%"

"%PHP_EXE%" -r "require 'config/config.php'; if (DB_NAME !== 'ais_db_presentation') { fwrite(STDERR, 'ERROR: Wrong database configured: '.DB_NAME.PHP_EOL); exit(1); } try { new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); echo 'DATABASE CONNECTION SUCCESSFUL: '.DB_NAME.PHP_EOL; } catch (Throwable $e) { fwrite(STDERR, 'DATABASE CONNECTION FAILED: '.$e->getMessage().PHP_EOL); exit(1); }"

if errorlevel 1 (
    popd
    goto DATABASE_ERROR
)

popd

REM 8. Start PHP development server
echo.
echo Starting KIG Technologies AIS Server...

start "KIG Technologies AIS Server" /D "%AIS_DIR%" cmd /k "set AIS_DB_MODE=presentation&& "%PHP_EXE%" -S 127.0.0.1:3000 -t "%AIS_DIR%public" "%AIS_DIR%server.php""

echo Waiting for PHP server...
timeout /t 5 /nobreak >nul

REM 9. Open browser
echo.
echo Opening KIG Technologies AIS...
start "" "http://127.0.0.1:3000/"

echo.
echo ==========================================
echo KIG Technologies - AIS
echo Database: ais_db_presentation
echo Address: http://127.0.0.1:3000/
echo Keep XAMPP and PHP server windows open.
echo ==========================================
echo.
pause
endlocal
exit /b 0

:PHP_ERROR
echo ERROR: PHP could not run.
goto ERROR_EXIT

:MYSQL_ERROR
echo.
echo ERROR: MariaDB did not become available.
echo Please check XAMPP Control Panel and MySQL logs.
goto ERROR_EXIT

:DATABASE_ERROR
echo.
echo ERROR: Could not connect to ais_db_presentation.
echo Check config\config.php and phpMyAdmin.
goto ERROR_EXIT

:PORT_IN_USE
echo.
echo ERROR: Port 3000 is already occupied.
echo Close the existing AIS PHP server window first.
echo Then run this startup file again.
goto ERROR_EXIT

:ERROR_EXIT
echo.
echo Startup stopped because of an error.
pause
endlocal
exit /b 1
