@echo off
setlocal
for %%I in ("%~dp0.") do set "PROJECT_DIR=%%~fI"

rem Si le ZIP a cree un dossier CareerPulse_Formations a l'interieur,
rem lancer automatiquement l'application depuis ce dossier.
if not exist "%PROJECT_DIR%\index.php" if exist "%PROJECT_DIR%\CareerPulse_Formations\index.php" set "PROJECT_DIR=%PROJECT_DIR%\CareerPulse_Formations"

cd /d "%PROJECT_DIR%"
if not exist "%PROJECT_DIR%\index.php" (
    echo CareerPulse : le fichier index.php est introuvable a la racine du projet.
    if exist "%PROJECT_DIR%\app\index.php" echo Deplace index.php de app vers la racine, a cote du README et de ce lanceur.
    echo Le dossier du projet doit contenir index.php, app, config et database.
    pause
    exit /b 1
)
if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -S localhost:8000 -t "%PROJECT_DIR%" "%PROJECT_DIR%\index.php"
) else (
    php -S localhost:8000 -t "%PROJECT_DIR%" "%PROJECT_DIR%\index.php"
)
pause
