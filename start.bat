
@echo off
title KIG Technologies - Academic Information System
setlocal EnableExtensions

set "AIS_DIR=%~dp0"
set "PHP_EXE="
set "XAMPP_DIR=C:\xampp"
set "MYSQL_START=%XAMPP_DIR%\mysql_start.bat"
set "SEEDER=%AIS_DIR%database\seeders\run.php"

echo ==========================================
echo             KIG KOLOKOYS
echo       ACADEMIC INFORMATION SYSTEM
echo ==========================================
echo.

REM 1. Locate PHP
if defined AIS_PHP_EXE (
    if exist "%AIS_PHP_EXE%" set "PHP_EXE=%AIS_PHP_EXE%"
)

REM Prefer the known PHP installation
if not defined PHP_EXE (
    if exist "C:\php-8.5.11\php.exe" (
        set "PHP_EXE=C:\php-8.5.11\php.exe"
    )
)

REM Search Windows PATH
if not defined PHP_EXE (
    for /f "delims=" %%P in ('where.exe php 2^>nul') do (
        if not defined PHP_EXE set "PHP_EXE=%%P"
    )
)

REM Search common PHP folders
if not defined PHP_EXE (
    for %%D in (C D E F) do (
        if not defined PHP_EXE if exist "%%D:\xampp\php\php.exe" set "PHP_EXE=%%D:\xampp\php\php.exe"
        if not defined PHP_EXE if exist "%%D:\php\php.exe" set "PHP_EXE=%%D:\php\php.exe"
    )
)

if not defined PHP_EXE (
    echo ERROR: PHP was not found.
    pause
    exit /b 1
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

if not exist "%SEEDER%" (
    echo ERROR: Database seeder not found.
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

REM 3. Open XAMPP Control Panel if not already open
echo.
echo Checking XAMPP Control Panel...

powershell -NoProfile -Command "if (Get-Process -Name 'xampp-control' -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"

if errorlevel 1 (
    echo Opening XAMPP Control Panel...
    start "" "%XAMPP_DIR%\xampp-control.exe"
) else (
    echo XAMPP Control Panel is already running.
)

REM 4. Check MySQL port before starting another process
echo.
echo Checking MariaDB on port 3306...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto MYSQL_READY

REM Start MySQL using XAMPP's existing startup script
echo MySQL is not running. Starting XAMPP MySQL...
start "XAMPP MySQL" /min cmd /c ""%MYSQL_START%""

REM 5. Wait for database availability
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

REM 6. Run database seeders
echo.
echo Running AIS database seeders...

"%PHP_EXE%" "%SEEDER%"

if errorlevel 1 goto SEEDER_ERROR

echo.
echo Database seeding completed.

REM 7. Check PHP server port 3000
echo.
echo Checking port 3000...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3000 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto OPEN_BROWSER

REM Start PHP development server
echo Starting KIG Technologies AIS Server...

start "KIG Technologies AIS Server" /D "%AIS_DIR%" cmd /k ""%PHP_EXE%" -S 127.0.0.1:3000 -t "%AIS_DIR%public" "%AIS_DIR%server.php""

echo Waiting for PHP server...
timeout /t 5 /nobreak >nul

:OPEN_BROWSER
echo.
echo Opening KIG Technologies AIS...
start "" "http://127.0.0.1:3000/"

echo.
echo ==========================================
echo KIG Technologies - AIS
echo Address: http://127.0.0.1:3000/
echo Keep the server windows open.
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
echo Please check the XAMPP Control Panel and MySQL logs.
goto ERROR_EXIT

:SEEDER_ERROR
echo.
echo ERROR: Database seeding failed.
echo AIS PHP server will not be started.
goto ERROR_EXIT

:ERROR_EXIT
echo.
echo Startup stopped because of an error.
pause
endlocal
exit /b 1
