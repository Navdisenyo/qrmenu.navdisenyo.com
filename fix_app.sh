#!/bin/bash
echo "Running migrations..."
php artisan migrate --force

echo "Clearing application cache..."
php artisan cache:clear
php artisan config:clear

echo "Rebuilding frontend assets..."
npm install
npm run build

echo "Done! Please test the application again."
