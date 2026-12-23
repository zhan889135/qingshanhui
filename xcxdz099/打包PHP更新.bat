@echo off
setlocal

rem Run from the project directory, including paths with spaces or Chinese characters.
pushd "%~dp0"
if errorlevel 1 exit /b 1

rem Check that the project entry points and Composer dependencies are present.
if not exist "public\index.php" goto missing
if not exist "public\api.php" goto missing
if not exist "vendor\autoload.php" goto missing
if not exist "composer.json" goto missing
if not exist "composer.lock" goto missing

rem Always create the archive in this project directory.
set "archive=bao.tar.gz"

rem Exclude server data, credentials, development files, and runtime caches.
tar.exe -czf "%archive%.partial" ^
  --exclude=".env" ^
  --exclude="public/upload" ^
  --exclude="public/plugins/oss" ^
  --exclude="data/install.lock" ^
  --exclude="data/runtime" ^
  --exclude="data/runtime_cli" ^
  api app data public vendor think version composer.json composer.lock
if errorlevel 1 goto failed

rem Replace the previous archive only after the new archive was created successfully.
move /y "%archive%.partial" "%archive%" >nul
if errorlevel 1 goto failed
for %%F in ("%archive%") do echo 打包成功：%%~fF
popd
if /i not "%~1"=="--no-pause" pause
exit /b 0

:missing
echo Project entry points or Composer dependencies are missing.
goto finish_error

:failed
if defined archive if exist "%archive%.partial" del /q "%archive%.partial"
echo Packaging failed. Check the error messages above.

:finish_error
popd
if /i not "%~1"=="--no-pause" pause
exit /b 1
