# Multi Network Domains

Small Laravel system for managing domain data across two separate domain networks.

The project contains:

- `apps/api-1`: backend API for `network_1`
- `apps/api-2`: backend API for `network_2`
- `apps/main-web`: authenticated UI that reads from both APIs and performs bulk content updates
- MySQL databases for the UI app and both networks

## Stack

- PHP 8.3+
- Laravel 13.x
- MySQL 8.4
- Docker Compose
- Pest / PHPUnit
- Alpine.js, Vite, Tailwind CSS

## Services

| Service | URL | Database |
| --- | --- | --- |
| Main UI | `http://localhost:8080` | `main_web` |
| API 1 | `http://localhost:8001` | `network_1` |
| API 2 | `http://localhost:8002` | `network_2` |
| Mailcatcher | `http://localhost:1080` | n/a |

MySQL is exposed on host port `3307` by default. Network databases are exposed on `3308` and `3309`.

## Setup

Run the setup script:

```bash
./setup.sh
```

The script copies missing `.env` files, starts Docker, installs Composer dependencies inside the CLI containers, builds the Main Web frontend assets, and runs migrations for all apps.

Manual setup steps are listed below if you prefer to run them one by one.

Copy the root environment file:

```bash
cp .env.example .env
```

Copy each application environment file:

```bash
cp apps/api-1/.env.example apps/api-1/.env
cp apps/api-2/.env.example apps/api-2/.env
cp apps/main-web/.env.example apps/main-web/.env
```

Start the full stack:

```bash
docker compose up -d --build
```

Install Composer dependencies inside the CLI containers:

```bash
docker compose exec -T api-1-cli composer install
docker compose exec -T api-2-cli composer install
docker compose exec -T main-web-cli composer install
```

Install and build the Main Web frontend assets:

```bash
docker compose exec -T main-web-cli npm install
docker compose exec -T main-web-cli npm run build
```

Run migrations:

```bash
docker compose exec -T main-web php artisan migrate:fresh --force
docker compose exec -T api-1 php artisan migrate:fresh --force
docker compose exec -T api-2 php artisan migrate:fresh --force
```

Rebuild UI assets later if needed:

```bash
docker compose exec -T main-web-cli npm run build
```

Open the UI at:

```text
http://localhost:8080
```

## Authentication

The UI supports registration, login, and logout. After login, users are redirected to the domains dashboard.

## Main Workflow

The dashboard shows domains from both APIs:

- `network_1` through API 1
- `network_2` through API 2

Users can select domains from either network and create content for all selected domains with one request from the UI. The UI splits the request by network and sends the relevant items to each API.

Content is stored in each API database in the `domain_contents` table. If a domain has no content, content is created. If the same user already wrote the current content for that domain, the API reports a failure for that domain.

## Tests

Run all app test suites:

```bash
docker compose exec -T api-1-cli composer test --colors=never
docker compose exec -T api-2-cli composer test --colors=never
docker compose exec -T main-web-cli composer test --colors=never
```

Expected current result:

- API 1: 40 tests passing
- API 2: 40 tests passing
- Main Web: 112 tests passing

## Useful Commands

Check running containers:

```bash
docker compose ps
```

Stop the stack:

```bash
docker compose down
```

Rebuild from scratch:

```bash
docker compose up -d --build
```
