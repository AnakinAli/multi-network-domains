# API 1

Laravel API application for the first domain network.

## Purpose

API 1 owns the `network_1` database and exposes domain data to the main UI application.

Default URL:

```text
http://localhost:8001
```

Default database:

```text
network_1
```

## Endpoints

All API routes require the configured `Master` header.

### List Domains

```http
GET /api/domains
```

Query parameters:

- `search`: optional string
- `per_page`: optional integer, max `100`
- `page`: optional integer

Returns paginated domains with DNS fields and content metadata.

### Show Domain

```http
GET /api/domains/{domain}
```

Returns a single domain with full content data when content exists.

### Bulk Content Update

```http
PUT /api/domains/content
```

Payload:

```json
{
  "updated_by": 1,
  "items": [
    {
      "domain_id": 1,
      "content": "Domain content"
    }
  ]
}
```

Behavior:

- Creates content when the domain has no content.
- Updates content when another user last wrote it.
- Returns a per-domain failure when the same user already wrote the current content.

## Database

Important tables:

- `domains`
- `domain_contents`

The `domain_contents` table stores content separately from the `domains` table.

## Docker

From the repository root, copy the app environment file:

```bash
cp apps/api-1/.env.example apps/api-1/.env
```

Install Composer dependencies inside the API 1 CLI container:

```bash
docker compose exec -T api-1-cli composer install
```

Run migrations:

```bash
docker compose exec -T api-1 php artisan migrate:fresh --force
```

Run tests:

```bash
docker compose exec -T api-1-cli php artisan test --colors=never
```
