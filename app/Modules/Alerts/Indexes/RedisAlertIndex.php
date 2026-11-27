<?php

namespace App\Modules\Alerts\Indexes;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;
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

    public function claim(string $price, int $limit): Collection
    {
        do {
            $ids = $this->redis()->eval(
                self::CLAIM_SCRIPT,
                2,
                $this->key(AlertDirection::ABOVE),
                $this->key(AlertDirection::BELOW),
                $price,
                $limit,
            );

            if ($ids === [] || $ids === false) {
                return new Collection;
            }

            $claimed = $this->deleteFromDatabase(array_map('intval', $ids));
        } while ($claimed->isEmpty());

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
            ->where('status', AlertStatus::ACTIVE->value)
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
     * @return Collection<int, Alert>
     */
    private function deleteFromDatabase(array $ids): Collection
    {
        return DB::transaction(function () use ($ids): Collection {
            $claimed = Alert::query()
                ->select(['id', 'user_id', 'target_price', 'direction'])
                ->whereKey($ids)
                ->lockForUpdate()
                ->get();

            if ($claimed->isEmpty()) {
                return $claimed;
            }

            $claimed->load('user');

            Alert::query()->whereKey($claimed->modelKeys())->delete();

            return $claimed;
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
}
