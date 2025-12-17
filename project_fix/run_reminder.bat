@echo off
REM Auto Reminder Task Scheduler Script
REM Letakkan file ini di folder project_fix

setlocal enabledelayedexpansion

REM Tentukan path PHP dan script
set PHP_PATH=C:\laragon\bin\php\php8.2-x64\php.exe
set SCRIPT_PATH=%~dp0auto_reminder.php
set LOG_PATH=%~dp0logs\auto_reminder_scheduler.log

REM Cek apakah PHP ada
if not exist "%PHP_PATH%" (
    echo [%date% %time%] ERROR: PHP not found at %PHP_PATH% >> "%LOG_PATH%"
    exit /b 1
)

REM Cek apakah script ada
if not exist "%SCRIPT_PATH%" (
    echo [%date% %time%] ERROR: Script not found at %SCRIPT_PATH% >> "%LOG_PATH%"
    exit /b 1
)

REM Buat folder logs jika belum ada
if not exist "%~dp0logs" mkdir "%~dp0logs"

REM Jalankan script
echo [%date% %time%] Running auto_reminder... >> "%LOG_PATH%"
"%PHP_PATH%" "%SCRIPT_PATH%" >> "%LOG_PATH%" 2>&1

REM Check result
if %errorlevel% equ 0 (
    echo [%date% %time%] SUCCESS >> "%LOG_PATH%"
) else (
    echo [%date% %time%] FAILED with code %errorlevel% >> "%LOG_PATH%"
)

exit /b %errorlevel%
