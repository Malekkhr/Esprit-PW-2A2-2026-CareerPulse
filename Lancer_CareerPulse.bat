@echo off
setlocal
cd /d "%~dp0"
if not exist "app\index.php" (
    echo CareerPulse: app\index.php est introuvable.
    echo Verifie que les dossiers app, config et database sont presents.
    pause
    exit /b 1
)
if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -S localhost:8000 -t "%~dp0" "%~dp0app\index.php"
) else (
    php -S localhost:8000 -t "%~dp0" "%~dp0app\index.php"
)
pause
