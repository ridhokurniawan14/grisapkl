@echo off
title [GRISAPKL] Queue Worker - AKTIF
color 0A
chcp 65001 >nul

set "PHP=C:\Users\Grisa app\.config\herd\bin\php84\php.exe"
set "APP=C:\Project\grisapkl"
set "LOG=%APP%\storage\logs\queue_worker.log"

cd /d "%APP%"

:RESTART
echo ============================================================
echo   QUEUE WORKER - GRISAPKL ^| PHP 8.4
echo   Started : %date% %time%
echo   Log     : %LOG%
echo ============================================================
echo [%date% %time%] Worker START >> "%LOG%"

"%PHP%" -d memory_limit=1024M artisan queue:work ^
    --timeout=1200 ^
    --tries=3 ^
    --memory=768 ^
    --sleep=3 ^
    --max-jobs=10 ^
    --max-time=3600

set "EXITCODE=%ERRORLEVEL%"
echo [%date% %time%] Worker STOP - exit code %EXITCODE% >> "%LOG%"
echo.
echo   [i] Worker berhenti (exit code %EXITCODE%), restart dalam 3 detik...
echo.
timeout /t 3 /nobreak >nul
goto RESTART