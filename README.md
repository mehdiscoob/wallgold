# Gold price alerts

A user picks a target gold price. When the market crosses it, the app sends one email and deletes the alert.

`POST /api/alerts` accepts only `email` and `target_price`. The direction is chosen from the current price: a higher target is `above`, anything else is `below`. There is no login. The user row is found or created from the email.

## Flow

`scheduler` runs `php artisan schedule:work`. That fires `alerts:check` every second. A normal cron cannot do that.

Each tick reads a new price and stores it in Redis. If the price did not change, the command stops and does not query alerts.

When it did change, matching alerts are read in chunks of 500. Two queries hit the `(status, direction, target_price, id)` index:

- `status = active`, `direction = above`, `target_price <= current`
- `status = active`, `direction = below`, `target_price >= current`

One query with `OR` does not range-scan that index cleanly. `chunkById` keeps a large price jump from loading every matching row into memory.

Each chunk is claimed inside a transaction with `lockForUpdate()`, then deleted. The email is queued with `afterCommit()` only for rows this worker deleted. A second tick, or a second worker, finds nothing left to claim, so the mail is not sent again. The queued mailable is `AlertTriggeredMail` on the `alerts` queue, with `$tries` and `backoff()`. Horizon gives that queue more workers than `default`.

The local price is a mock random walk around a configured base. `GOLD_PRICE_PROVIDER=api` uses `ApiGoldPriceProvider`, which calls the configured URL with `Http::timeout()` and `Http::retry()`.

## Why this shape

The `alerts` table is the outbox. Deleting the row is the claim, and Laravel's queue already retries with backoff. A separate outbox table, with its own statuses and hand-rolled delays, would repeat that.

Mail uses a normal `Mailable` that implements `ShouldQueue`. `Mail::fake()` covers the tests. A custom email provider would duplicate the mailer Laravel already has.

## How this scales

The indexed queries are enough while the active set fits a chunked database read. Past that, keep active alerts in two Redis sorted sets, `alerts:above` and `alerts:below`, scored by `target_price`. On each tick one Lua script runs `ZRANGEBYSCORE` and `ZREMRANGEBYSCORE` for both sets. That is atomic, O(log N), and does not touch the database on the hot path. MySQL stays the source of truth: create and rebuild the sets from it, and only the claimed ids are deleted and emailed. That path is not built yet.

## Run

Docker and PHP 8.2+ with Composer, for the first install.

```bash
composer install
cp .env.example .env
php artisan key:generate
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan migrate
```

`./vendor/bin/sail` is Docker Compose. `docker compose up -d --build` does the same thing. `compose.yaml` starts:

- `laravel.test`, the app
- `mysql`
- `redis`, cache and queues
- `horizon`, `php artisan horizon`
- `scheduler`, `php artisan schedule:work`

Create an alert:

```bash
curl -X POST http://localhost/api/alerts \
  -H 'Content-Type: application/json' \
  -d '{"email":"ada@example.com","target_price":"2700"}'
```

Horizon is at http://localhost/horizon.

To run the workers in the foreground instead of the Compose services:

```bash
./vendor/bin/sail artisan schedule:work
./vendor/bin/sail artisan horizon
```

## Tests

Tests use SQLite in memory, the array cache, and the sync queue. Redis is not required.

```bash
php artisan test
```
