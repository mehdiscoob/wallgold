<?php

namespace App\Modules\Alerts\Indexes;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Models\Alert;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Facades\DB;

final readonly class RedisAlertIndex implements AlertIndex
{
    // KEYS[1] = above set, KEYS[2] = below set, ARGV[1] = price, ARGV[2] = limit.
    // unpack() is bounded by the Lua C stack, so keep the limit in the low thousands.
    private const CLAIM_SCRIPT = <<<'LUA'
        local limit = tonumber(ARGV[2])
        local claimed = redis.call('ZRANGEBYSCORE', KEYS[1], '-inf', ARGV[1], 'LIMIT', 0, limit)
        if #claimed > 0 then
            redis.call('ZREM', KEYS[1], unpack(claimed))
        end

        local remaining = limit - #claimed
        if remaining > 0 then
            local below = redis.call('ZRANGEBYSCORE', KEYS[2], ARGV[1], '+inf', 'LIMIT', 0, remaining)
            if #below > 0 then
                redis.call('ZREM', KEYS[2], unpack(below))
                for _, id in ipairs(below) do
                    table.insert(claimed, id)
                end
            end
        end

        return claimed
        LUA;

    private const CROSSES_SCRIPT = <<<'LUA'
    local above = redis.call('ZRANGEBYSCORE', KEYS[1], '-inf', ARGV[1], 'LIMIT', 0, 1)
    if #above > 0 then
        return 1
    end
    local below = redis.call('ZRANGEBYSCORE', KEYS[2], ARGV[1], '+inf', 'LIMIT', 0, 1)
    if #below > 0 then
        return 1
    end
    return 0
    LUA;

    public function __construct(
        private RedisFactory $redis,
        private string $connection,
        private string $key,
    ) {}

    public function add(Alert $alert): void
    {
        $this->redis()->zadd(
            $this->key($alert->direction),
            (float) $alert->target_price,
            (string) $alert->id,
        );
    }

    public function claim(string $price, CarbonImmutable $fetchedAt, int $limit): Collection
    {
        $claimed = new Collection;
        $tooNew = new Collection;
        try {
            while ($claimed->count() < $limit) {
                $ids = $this->redis()->eval(
                    self::CLAIM_SCRIPT, 2,
                    $this->key(AlertDirection::ABOVE),
                    $this->key(AlertDirection::BELOW),
                    $price,
                    $limit - $claimed->count(),
                );
                if ($ids === [] || $ids === false) {
                    break;
                }
                [$eligible, $newer] = $this->deleteFromDatabase(array_map('intval', $ids), $fetchedAt);
                $claimed = $claimed->merge($eligible);
                $tooNew = $tooNew->merge($newer);
            }
        } finally {
            $tooNew->each(fn (Alert $alert) => $this->add($alert));
        }
        return $claimed;
    }


    public function rebuild(): void
    {
        $redis = $this->redis();

        $staging = [];
        foreach (AlertDirection::cases() as $direction) {
            $staging[$direction->value] = $this->key($direction).':staging';
        }

        $redis->del(...array_values($staging));

        Alert::query()
            ->select(['id', 'target_price', 'direction'])
            ->chunkById(1000, function (Collection $alerts) use ($redis, $staging): void {
                $redis->pipeline(function ($pipe) use ($alerts, $staging): void {
                    foreach ($alerts as $alert) {
                        $pipe->zadd(
                            $staging[$alert->direction->value],
                            (float) $alert->target_price,
                            (string) $alert->id,
                        );
                    }
                });
            });

        foreach (AlertDirection::cases() as $direction) {
            $redis->exists($staging[$direction->value])
                ? $redis->rename($staging[$direction->value], $this->key($direction))
                : $redis->del($this->key($direction));
        }
    }

    /**
     * @param list<int> $ids
     * @return array{Collection<int, Alert>, Collection<int, Alert>}
     */
    private function deleteFromDatabase(array $ids, CarbonImmutable $fetchedAt): array
    {
        return DB::transaction(function () use ($ids, $fetchedAt): array {
            [$eligible, $tooNew] = Alert::query()
                ->select(['id', 'user_id', 'target_price', 'direction', 'created_at'])
                ->whereKey($ids)
                ->lockForUpdate()
                ->get()
                ->partition(fn (Alert $alert): bool => $alert->created_at <= $fetchedAt);
            if ($eligible->isNotEmpty()) {
                $eligible->load('user');
                Alert::query()->whereKey($eligible->modelKeys())->delete();
            }
            return [$eligible, $tooNew];
        });
    }

    private function key(AlertDirection $direction): string
    {
        return "{$this->key}:{$direction->value}";
    }

    private function redis(): Connection
    {
        return $this->redis->connection($this->connection);
    }

    public function crosses(string $price): bool
    {
        return (int) $this->redis()->eval(
                self::CROSSES_SCRIPT,
                2,
                $this->key(AlertDirection::ABOVE),
                $this->key(AlertDirection::BELOW),
                $price,
            ) === 1;
    }
}
