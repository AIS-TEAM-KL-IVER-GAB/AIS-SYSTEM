@echo off
title KIG Technologies - Academic Information System
setlocal

set "AIS_DIR=%~dp0"
set "PHP_EXE="

echo ==========================================
echo             KIG KOLOKOYS
echo       ACADEMIC INFORMATION SYSTEM
echo ==========================================
echo.

REM Check custom PHP path
if defined AIS_PHP_EXE (
    if exist "%AIS_PHP_EXE%" set "PHP_EXE=%AIS_PHP_EXE%"
)

REM Search PHP in Windows PATH
if not defined PHP_EXE (
    for /f "delims=" %%P in ('where.exe php 2^>nul') do (
        if not defined PHP_EXE set "PHP_EXE=%%P"
    )
)

REM Search common PHP installation folders
if not defined PHP_EXE (
    for %%D in (C D E F) do (
        if not defined PHP_EXE if exist "%%D:\xampp\php\php.exe" set "PHP_EXE=%%D:\xampp\php\php.exe"
        if not defined PHP_EXE if exist "%%D:\php\php.exe" set "PHP_EXE=%%D:\php\php.exe"
    )
)

REM Validate PHP
if not defined PHP_EXE (
    echo ERROR: PHP was not found.
    echo Install PHP or add it to Windows PATH.
    pause
    exit /b 1
)

echo PHP found: %PHP_EXE%
"%PHP_EXE%" -v
if errorlevel 1 (
    echo ERROR: PHP could not run.
    pause
    exit /b 1
)

REM Check project files
if not exist "%AIS_DIR%server.php" (
    echo ERROR: server.php not found.
    pause
    exit /b 1
)

if not exist "%AIS_DIR%public\index.php" (
    echo ERROR: public\index.php not found.
    pause
    exit /b 1
)

REM Check port 3000
echo.
echo Checking port 3000...

powershell -NoProfile -Command "if (Test-NetConnection 127.0.0.1 -Port 3000 -InformationLevel Quiet) { exit 0 } else { exit 1 }"

if not errorlevel 1 goto OPEN_BROWSER

REM Start PHP server
echo Starting KIG Technologies AIS Server...
start "KIG Technologies AIS Server" /D "%AIS_DIR%" cmd /k ""%PHP_EXE%" -S 127.0.0.1:3000 -t "%AIS_DIR%public" "%AIS_DIR%server.php""

echo Waiting for server...
timeout /t 5 /nobreak >nul

:OPEN_BROWSER
echo Opening KIG Technologies AIS...
start "" "http://127.0.0.1:3000/"

echo.
echo KIG Technologies - AIS
echo Address: http://127.0.0.1:3000/
echo Keep the AIS Server window open.
echo.
pause
endlocal
