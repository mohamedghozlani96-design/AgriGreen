@echo off
setlocal DisableDelayedExpansion

if /I not "%~1"=="-S" goto native
if /I not "%~3"=="router.php" goto native
if not "%~4"=="" goto native
set "listenAddress=%~2"
if not "%listenAddress:~0,10%"=="127.0.0.1:" goto native

powershell.exe -NoLogo -NoProfile -File "%~dp0tools\start-local-php.ps1" -BindAddress "%listenAddress%"
exit /b %ERRORLEVEL%

:native
php.exe %*
exit /b %ERRORLEVEL%
