#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

copy_env() {
    local source_file="$1"
    local target_file="$2"

    if [[ -f "$target_file" ]]; then
        echo "Skipping $target_file; file already exists."
        return
    fi

    cp "$source_file" "$target_file"
    echo "Created $target_file from $source_file."
}

echo "Copying environment files..."
copy_env ".env.example" ".env"
copy_env "apps/api-1/.env.example" "apps/api-1/.env"
copy_env "apps/api-2/.env.example" "apps/api-2/.env"
copy_env "apps/main-web/.env.example" "apps/main-web/.env"

echo "Starting Docker services..."
docker compose up -d --build

echo "Installing Composer dependencies..."
docker compose exec -T api-1-cli composer install
docker compose exec -T api-2-cli composer install
docker compose exec -T main-web-cli composer install

echo "Installing and building Main Web frontend assets..."
docker compose exec -T main-web-cli npm ci
docker compose exec -T main-web-cli npm run build

echo "Running migrations..."
docker compose exec -T api-1 php artisan migrate:fresh --force
docker compose exec -T api-2 php artisan migrate:fresh --force
docker compose exec -T main-web php artisan migrate:fresh --force

echo "Setup complete."
echo "Main Web: http://localhost:8080"
echo "API 1: http://localhost:8001"
echo "API 2: http://localhost:8002"

