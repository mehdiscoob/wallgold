# Gold price alerts

A Laravel app that stores a target gold price and emails the user once the live price crosses it. The alert is deleted when the email is queued, so the same alert is not sent twice.

## Requirements

- Docker
- PHP 8.2+ and Composer on the host, for the first install

## Run

```bash
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --build
docker compose exec laravel.test php artisan migrate
```

`compose.yaml` starts `laravel.test`, `mysql`, `redis`, `horizon`, and `scheduler`.

- `horizon` runs `php artisan horizon` and gives the `alerts` queue more workers than `default`
- `scheduler` runs `php artisan schedule:work`, which fires `alerts:check` every second

Create an alert:

```bash
curl -X POST http://localhost/api/alerts \
  -H 'Content-Type: application/json' \
  -d '{"email":"ada@example.com","target_price":"2700"}'
```

Horizon is at http://localhost/horizon.

The local price provider is the mock random walk. Set `GOLD_PRICE_PROVIDER=api` and `GOLD_PRICE_API_URL` to use the HTTP provider.

## Tests

Tests use SQLite, the array cache, and the sync queue. Redis is not required.

```bash
php artisan test
```
