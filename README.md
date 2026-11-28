# Gold price alerts

A user picks a target gold price. When the market crosses it, the app sends one email and deletes the alert.

## API

`POST /api/alerts` takes `email` and `target_price`. The direction comes from the current price: a higher target is `above`, anything else is `below`. There is no login. The user is found or created from the email, lowercased.

- `target_price` must be positive, have at most 8 decimals and be below 10,000,000,000, which is what `decimal(18,8)` holds. Scientific notation such as `1e30` is rejected.
- A new alert returns `201`. The same email and price again returns the existing alert with `200`. A unique index on `(user_id, target_price)` enforces this, and `createOrFirst` handles two requests racing.
- The endpoint is throttled to 10 requests a minute per IP and 20 an hour per email.

## Flow

`watcher` runs `php artisan alerts:watch`, a long-running loop. Each tick fetches the price and caches it in Redis. If the price did not change, the tick ends. If it did, the tick checks the lowest `above` target and the highest `below` target, and dispatches `ProcessPriceChange` to the `alerts` queue only when the new price has crossed one of them. The tick does not claim alerts or send mail.

`ProcessPriceChange` dispatches `ALERTS_CLAIM_WORKERS` (default 4) `DeliverAlertChunk` jobs. Each claims up to `ALERTS_CLAIM_BATCH` (default 500) crossed alerts, deletes them, queues one `AlertTriggeredMail` on the `mail` queue, and dispatches another `DeliverAlertChunk` if its batch came back full. Horizon runs `alerts` and `mail` on separate supervisors, with more workers and a higher priority for `alerts`, so a backlog of email cannot hold up the next claim.

The watcher stops after the current tick on SIGTERM or SIGINT. It also exits by itself after `ALERTS_WATCH_MAX_TICKS` ticks or `ALERTS_WATCH_MEMORY_MB` of memory, and `restart: unless-stopped` in Compose (supervisor in production) starts it again. Run one watcher. A second one would not send duplicates, because claims are atomic, but it would process every price change twice.

`php artisan alerts:check` runs a single tick and exits.

## Matching

`ALERTS_INDEX` chooses how crossed alerts are found. Both options implement `AlertIndex` and pass the same contract tests.

`database`, the default, runs two range queries on the `(direction, target_price, id)` index:

- `direction = above`, `target_price <= current`
- `direction = below`, `target_price >= current`

One query with `OR` does not range-scan that index cleanly. Matching rows are selected with `FOR UPDATE SKIP LOCKED` and deleted in the same transaction.

`redis` also keeps every alert in two sorted sets, `alerts:above` and `alerts:below`, scored by `target_price`. One Lua script runs `ZRANGEBYSCORE ... LIMIT` and `ZREM` on both sets, so a claim is atomic and does not scan MySQL. The claimed ids are then deleted from MySQL under `lockForUpdate()`. MySQL stays the source of truth: a new alert is added to Redis after its insert commits, and `php artisan alerts:rebuild-index` rebuilds both sets from MySQL.

Either way, the MySQL delete is the claim. Only the worker that deleted a row emails it, so a second tick, a retried job or a repeated id from Redis cannot send the same alert twice.

## Trade-offs

### Emails are at-most-once

An alert is deleted when it is claimed, before its email is sent. If the email still fails after 3 tries (10, 60 and 180 seconds apart), the alert is gone. `AlertTriggeredMail::failed()` logs the alert id, recipient and prices at `error` level so it can be followed up. The same holds if a `DeliverAlertChunk` job dies between claiming and queueing its emails.

At-least-once would mean setting a `claimed_at` column instead of deleting, deleting only after the email is sent, and re-queueing stale claims. That swaps a lost email for a possible duplicate and adds a state column and a sweeper. For a price alert, one missed email during a mail outage is the smaller cost.

### Watcher loop instead of `schedule:work`

`schedule:work` with `everySecond()` starts a new `artisan` process every second, and each one boots Laravel from scratch. That boot is paid on every tick, and one second is the shortest interval. `alerts:watch` boots once and sleeps for whatever is left of `ALERTS_WATCH_INTERVAL_MS`, so the interval can go below a second. The cost is a long-running PHP process: it has to be restarted after a deploy or config change (`docker compose restart watcher`), and it exits on its tick and memory caps so leaks cannot build up.

### Redis scores are doubles

A sorted set score is a 64-bit float, good for about 15 significant digits. `decimal(18,8)` holds up to 18. Two targets that differ only beyond the 15th digit get the same score. A gold price has 4 integer digits and at most 8 decimals, 12 digits in total, so this does not come up, and the price and the targets go through the same conversion, so `<=` and `>=` stay consistent. MySQL keeps the exact value, and that is what the email shows.

If the process dies after the Lua script and before the MySQL delete, the alert stays in MySQL but leaves Redis. `alerts:rebuild-index` puts it back, so run it on deploy before the watcher starts. Do not run it under live traffic: an alert created after the last chunk is read is dropped from Redis by the final `RENAME`.

## Price source

The local price is a mock random walk around a configured base. `GOLD_PRICE_PROVIDER=api` uses `ApiGoldPriceProvider`, which calls the configured URL with `Http::timeout()` and `Http::retry()`.

## Why this shape

The `alerts` table is the outbox. Deleting the row is the claim, and Laravel's queue already retries with backoff. A separate outbox table, with its own statuses and hand-rolled delays, would repeat that.

Mail uses a normal `Mailable` that implements `ShouldQueue`. `Mail::fake()` covers the tests. A custom email provider would duplicate the mailer Laravel already has.

Each module under `app/Modules` registers its own routes, commands, config and migrations from its service provider.

## Run

Docker and PHP 8.2+ with Composer, for the first install.

```bash
composer install
cp .env.example .env
php artisan key:generate
./vendor/bin/sail up -d --build
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan alerts:rebuild-index   # only with ALERTS_INDEX=redis
```

`QUEUE_CONNECTION` and `CACHE_STORE` must stay `redis`: Horizon only works Redis queues, and the tick reads the last price from the cache.

`compose.yaml` starts:

- `laravel.test`, the app
- `mysql`
- `redis`, cache, queues and the optional alert index
- `horizon`, `php artisan horizon`
- `watcher`, `php artisan alerts:watch`

Create an alert:

```bash
curl -X POST http://localhost/api/alerts \
  -H 'Content-Type: application/json' \
  -d '{"email":"ada@example.com","target_price":"2700"}'
```

Horizon is at http://localhost/horizon.

To run the workers in the foreground instead of the Compose services:

```bash
./vendor/bin/sail artisan alerts:watch
./vendor/bin/sail artisan horizon
```

## Tests

Tests use SQLite in memory, the array cache and the sync queue. `RedisAlertIndexTest` runs against a real Redis and is skipped when it cannot connect. GitHub Actions runs the full suite, including Redis, on every push and pull request.

```bash
php artisan test                  # Redis tests skipped unless Redis is reachable
./vendor/bin/sail artisan test    # everything, including Redis
```
