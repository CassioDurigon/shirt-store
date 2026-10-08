#!/bin/sh
set -eu
[ -f .env ] || cp .env.example .env
docker compose up -d --build --wait
docker compose exec -T app composer install --no-interaction
docker compose exec -T app php scripts/ensure-key.php
docker compose exec -T app sh scripts/fix-permissions.sh
docker compose exec -T -u www-data app php artisan migrate --seed --force
printf '\nLoja disponível em http://localhost:8089\n'
