@echo off
setlocal
cd /d "%~dp0"
set "AGRI_PHP="
for %%P in ("D:\xammp\php\php.exe" "C:\xampp\php\php.exe" "D:\xampp\php\php.exe" "php.exe") do (
    if not defined AGRI_PHP (
        "%%~P" -r "exit(PHP_VERSION_ID >= 80100 && extension_loaded('pdo_mysql') ? 0 : 1);" >nul 2>&1
        if not errorlevel 1 set "AGRI_PHP=%%~P"
    )
)
if not defined AGRI_PHP (
    echo Installez PHP 8.1 ou plus avec pdo_mysql ou activez cette extension dans php.ini.
    pause
    exit /b 1
)
if not exist "%~dp0..\.agrigreen-local\sessions" mkdir "%~dp0..\.agrigreen-local\sessions"
if /i "%~1"=="test" (
    for %%X in ("%AGRI_PHP%") do set "AGRIGREEN_PHP_DIR=%%~dpX"
    goto tests
)
if /i "%~1"=="admin" (
    "%AGRI_PHP%" tools\setup.php admin
    pause
    exit /b
)
"%AGRI_PHP%" tools\setup.php install
if errorlevel 1 (
    pause
    exit /b 1
)
if /i "%~1"=="install" exit /b 0
echo Ouvrez http://127.0.0.1:8012/ dans votre navigateur.
echo Gardez cette fenetre ouverte. Pour arreter le serveur, appuyez sur Ctrl+C.
"%AGRI_PHP%" -d "session.save_path=%~dp0..\.agrigreen-local\sessions" -S 127.0.0.1:8012 router.php
pause

exit /b
:tests
python -X utf8 tests\validation.py "%AGRIGREEN_PHP_DIR%php-cgi.exe" > "%~dp0..\.agrigreen-local\tests-mysql.log" 2>&1
set "TEST_STATUS=%errorlevel%"
type "%~dp0..\.agrigreen-local\tests-mysql.log"
pause
exit /b %TEST_STATUS%
