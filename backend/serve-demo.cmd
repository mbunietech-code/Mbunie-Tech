@echo off
rem Local development server that uses the DEMO database.
set "XDEBUG_MODE=off"
set "DB_DATABASE=%~dp0database\demo.sqlite"
cd /d "%~dp0public"
php -S 127.0.0.1:8010 "%~dp0vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
