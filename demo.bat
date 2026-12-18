@echo off
echo ======================================================
echo   OpsDock — Interactive Demo / Simulation Launcher
echo ======================================================

if not exist vendor (
    echo [1/5] Installing Composer dependencies...
    composer install --no-interaction
)

if not exist .env (
    echo [2/5] Creating .env from .env.example (DEMO_MODE=true)...
    copy .env.example .env >nul
    php artisan key:generate
)

if not exist database\database.sqlite (
    echo [3/5] Creating local SQLite simulation database...
    type nul > database\database.sqlite
)

echo [4/5] Resetting and seeding rich simulation data...
php artisan migrate:fresh --seed --force
php artisan storage:link 2>nul

echo [5/5] Starting OpsDock Demo at http://127.0.0.1:8000
echo       Use the 1-Click Role Buttons on the Login Page!
echo ======================================================
start http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
