@echo off
chcp 65001 >nul
cd /d "%~dp0"

where php >nul 2>&1
if errorlevel 1 goto nophp

php check-files.php
if errorlevel 1 goto fail

if exist vendor\autoload.php goto env
call composer install
if errorlevel 1 goto fail

:env
if exist .env goto db
copy .env.example .env >nul
php artisan key:generate
if errorlevel 1 goto fail
echo Укажите доступ к базе данных в .env, сохраните файл и закройте Блокнот.
notepad .env

:db
php artisan optimize:clear
choice /m "Создать таблицы заново? Все данные базы будут удалены"
if errorlevel 2 goto serve
php artisan migrate:fresh --seed
if errorlevel 1 goto fail

:serve
echo Админ-панель: http://localhost:8000/admin
php artisan serve
goto end

:nophp
echo PHP не найден. Запустите скрипт из консоли OSPanel с включённым модулем PHP 8.2 или новее.
:fail
echo Запуск остановлен, смотрите сообщение выше.
:end
pause
