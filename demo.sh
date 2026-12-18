#!/usr/bin/env bash
set -e

echo "======================================================"
echo "  OpsDock — Interactive Demo / Simulation Launcher"
echo "======================================================"

if [ ! -d "vendor" ]; then
  echo "[1/5] Installing Composer dependencies..."
  composer install --no-interaction
fi

if [ ! -f ".env" ]; then
  echo "[2/5] Creating .env from .env.example (DEMO_MODE=true)..."
  cp .env.example .env
  php artisan key:generate
fi

if [ ! -f "database/database.sqlite" ]; then
  echo "[3/5] Creating local SQLite simulation database..."
  touch database/database.sqlite
fi

echo "[4/5] Resetting and seeding rich simulation data..."
php artisan migrate:fresh --seed --force
php artisan storage:link 2>/dev/null || true

echo "[5/5] Starting OpsDock Demo at http://127.0.0.1:8000"
echo "      Use the 1-Click Role Buttons on the Login Page!"
echo "======================================================"
php artisan serve --host=127.0.0.1 --port=8000
