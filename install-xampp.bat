@echo off
setlocal
cd /d "%~dp0"
set "XAMPP_ROOT=C:\xampp"

if exist "%XAMPP_ROOT%\php\php.exe" goto found

echo XAMPP PHP was not found in C:\xampp.
set /p "XAMPP_ROOT=Enter the XAMPP installation directory (without quotes): "

:found
if not exist "%XAMPP_ROOT%\php\php.exe" (
    echo ERROR: XAMPP PHP executable not found.
    pause
    exit /b 1
)

"%XAMPP_ROOT%\php\php.exe" "%~dp0scripts\install-xampp.php"
set "RESULT=%ERRORLEVEL%"
echo.
if not "%RESULT%"=="0" echo Installation did not complete. Review the message above.
pause
exit /b %RESULT%
