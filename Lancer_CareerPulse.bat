@echo off
setlocal
set "PROJECT_DIR=%~dp0"

rem Si le ZIP a cree un dossier CareerPulse_Formations a l'interieur,
rem lancer automatiquement l'application depuis ce dossier.
if not exist "%PROJECT_DIR%app\index.php" if exist "%PROJECT_DIR%CareerPulse_Formations\app\index.php" set "PROJECT_DIR=%PROJECT_DIR%CareerPulse_Formations\"

cd /d "%PROJECT_DIR%"
if not exist "%PROJECT_DIR%app\index.php" (
    echo CareerPulse : le point d'entree attendu est :
    echo "%PROJECT_DIR%app\index.php"
    if exist "%PROJECT_DIR%index.php" echo Un index.php est a la racine. Pour cette version, il doit etre dans le dossier app.
    echo Le dossier du projet doit contenir app, config et database.
    pause
    exit /b 1
)
if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -S localhost:8000 -t "%PROJECT_DIR%" "%PROJECT_DIR%app\index.php"
) else (
    php -S localhost:8000 -t "%PROJECT_DIR%" "%PROJECT_DIR%app\index.php"
)
pause
