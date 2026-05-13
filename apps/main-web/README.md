# Main Web

Laravel UI application for managing domains across API 1 and API 2.

## Purpose

Main Web provides:

- User registration
- Login
- Logout
- Authenticated domains dashboard
- Domain list from both networks
- Bulk content update across both networks

Default URL:

```text
http://localhost:8080
```

Default database:

```text
main_web
```

## Network APIs

The app reads network configuration from `config/services.php`:

- `NETWORKS_API_1_BASE_URL`
- `NETWORKS_API_1_MASTER_TOKEN`
- `NETWORKS_API_2_BASE_URL`
- `NETWORKS_API_2_MASTER_TOKEN`

In Docker, API 1 and API 2 are reached through the compose network.

## Routes

Important UI routes:

- `GET /register`
- `POST /register`
- `GET /login`
- `POST /login`
- `POST /logout`
- `GET /dashboard/domains`

Important AJAX routes:

- `GET /ajax/domains`
- `GET /ajax/domains/overview`
- `POST /ajax/domains/bulk-content/preview`
- `POST /ajax/domains/bulk-content`

## Bulk Content Update

Users can select domains from either network and submit one UI request. The app groups selected composite IDs by network:

- `api_1:{domain_id}`
- `api_2:{domain_id}`

It then sends the relevant items to each backend API. If any API reports that the same user already wrote content for a domain, the UI returns a validation-style failure for those domains.

## Docker

From the repository root, copy the app environment file:

```bash
cp apps/main-web/.env.example apps/main-web/.env
```

Install Composer dependencies inside the Main Web CLI container:

```bash
docker compose exec -T main-web-cli composer install
```

Install and build frontend assets:

```bash
docker compose exec -T main-web-cli npm install
docker compose exec -T main-web-cli npm run build
```

Run migrations:

```bash
docker compose exec -T main-web-cli php artisan migrate --force
```

Rebuild assets later if needed:

```bash
docker compose exec -T main-web-cli npm run build
```

Run tests:

```bash
docker compose exec -T main-web-cli php artisan test --colors=never
```

The main-web suite includes browser tests for the domains dashboard.
