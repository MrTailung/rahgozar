@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Rahgozar - Startup Console
cd /d "%~dp0"
set "TRIED="
set "PHP_EXE="
set "PHP_DIR="
set "PHP_VERSION_FILE=%TEMP%\rahgozar_php_check.txt"

call :banner
call :log INFO "Initializing application startup..."
call :log INFO "Application directory: %~dp0"

call :section "PHP environment detection"
if exist "%~dp0php\php.exe" (
    set "PHP_EXE=%~dp0php\php.exe"
    set "PHP_DIR=%~dp0php"
    call :log OK "Bundled PHP runtime detected."
    goto :found
)
if exist "%~dp0php\php\php.exe" (
    set "PHP_EXE=%~dp0php\php\php.exe"
    set "PHP_DIR=%~dp0php\php"
    call :log OK "Bundled PHP runtime detected in nested directory."
    goto :found
)

where php >nul 2>nul
if not errorlevel 1 (
    set "PHP_EXE=php"
    call :log OK "PHP was found in the system PATH."
    goto :found
)

for %%P in (
    "C:\xampp\php\php.exe"
    "C:\laragon\bin\php\php8.2\php.exe"
    "C:\Program Files\PHP\php.exe"
    "%LOCALAPPDATA%\Programs\php\php.exe"
) do (
    if exist %%P (
        set "PHP_EXE=%%~P"
        call :log OK "PHP runtime found in a common installation directory."
        goto :found
    )
)

call :log ERROR "PHP runtime was not found."
call :log INFO "Place PHP in the 'php' folder beside this launcher, or add PHP to PATH."
call :log INFO "Expected bundled path: %~dp0php\php.exe"
goto :fatal

:found
if defined PHP_DIR (
    if not exist "%PHP_DIR%\php.ini" (
        call :log WARN "php.ini was not found. Creating a minimal configuration..."
        >"%PHP_DIR%\php.ini" echo extension_dir="ext"
        >>"%PHP_DIR%\php.ini" echo extension=curl
        >>"%PHP_DIR%\php.ini" echo extension=openssl
        >>"%PHP_DIR%\php.ini" echo extension=mbstring
        call :log OK "A basic php.ini configuration was created."
    )
)

call :section "Runtime validation"
call :log INFO "Validating PHP executable..."
"%PHP_EXE%" -v >"%PHP_VERSION_FILE%" 2>&1
set "PHPERR=%errorlevel%"
findstr /i /c:"VCRUNTIME" "%PHP_VERSION_FILE%" >nul 2>nul
if not errorlevel 1 goto :fixvc
if "%PHPERR%"=="-1073741515" goto :fixvc
if "%PHPERR%"=="-1073741701" goto :fixvc
if not "%PHPERR%"=="0" (
    call :log ERROR "PHP could not be started. Diagnostic output follows:"
    type "%PHP_VERSION_FILE%"
    goto :fatal
)
call :log OK "PHP runtime validation completed."
call :log INFO "Executable: %PHP_EXE%"

call :section "Application server"
call :log INFO "Preparing local web server on http://localhost:8080"
call :log INFO "Press Ctrl+C in this window to stop the server."
start "" "http://localhost:8080"
call :log OK "Launching Rahgozar..."
echo.
"%PHP_EXE%" -S localhost:8080 -t "%~dp0public"
set "SERVER_EXIT=%errorlevel%"
if not "%SERVER_EXIT%"=="0" (
    call :log ERROR "The local web server stopped with exit code %SERVER_EXIT%."
) else (
    call :log INFO "The local web server has stopped."
)
goto :finish

:fixvc
if defined TRIED goto :failvc
set "TRIED=1"
call :log WARN "The required Microsoft Visual C++ runtime appears to be missing or outdated."
call :log INFO "Attempting to download the official Microsoft runtime installer..."
call :log INFO "Windows may display a permission confirmation."
powershell -NoProfile -ExecutionPolicy Bypass -Command "try { [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12; Invoke-WebRequest -UseBasicParsing -Uri 'https://aka.ms/vs/17/release/vc_redist.x64.exe' -OutFile '%TEMP%\vc_redist.x64.exe'; exit 0 } catch { exit 1 }"
if errorlevel 1 goto :failvc
call :log INFO "Starting Microsoft Visual C++ runtime installer..."
"%TEMP%\vc_redist.x64.exe" /install /quiet /norestart
call :log INFO "Rechecking PHP runtime after installation..."
goto :found

:failvc
call :log ERROR "Automatic runtime repair was unsuccessful."
call :log INFO "Install the Microsoft Visual C++ Redistributable manually:"
echo        https://aka.ms/vs/17/release/vc_redist.x64.exe
call :log INFO "Then restart this launcher. If needed, use a compatible PHP build."
goto :fatal

:fatal
call :log ERROR "Startup could not continue. Review the messages above."

:finish
if exist "%PHP_VERSION_FILE%" del "%PHP_VERSION_FILE%" >nul 2>nul
echo.
pause
exit /b

:banner
echo.
echo  ================================================================
echo                         R A H G O Z A R
echo                    Local Application Launcher
echo  ================================================================
echo.
exit /b

:section
echo.
echo  --- %~1 ---
exit /b

:log
set "LOG_LEVEL=%~1"
set "LOG_MESSAGE=%~2"
for /f %%I in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HH:mm:ss"') do set "LOG_TIME=%%I"
if /i "%LOG_LEVEL%"=="ERROR" echo  [%LOG_TIME%] [ERROR] %LOG_MESSAGE%
if /i "%LOG_LEVEL%"=="WARN"  echo  [%LOG_TIME%] [WARN ] %LOG_MESSAGE%
if /i "%LOG_LEVEL%"=="INFO"  echo  [%LOG_TIME%] [INFO ] %LOG_MESSAGE%
if /i "%LOG_LEVEL%"=="OK"    echo  [%LOG_TIME%] [ OK  ] %LOG_MESSAGE%
exit /b
