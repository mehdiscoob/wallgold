<?php

namespace App\Modules\Alerts\Indexes;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Models\Alert;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class DatabaseAlertIndex implements AlertIndex
{
    private const PRICE_SCALE = 8;

    public function add(Alert $alert): void
    {
    }

    public function rebuild(): void
    {
    }

    /**
     * @throws Throwable
     */
    public function claim(string $price, CarbonImmutable $fetchedAt, int $limit): Collection
    {
        return DB::transaction(function () use ($price, $fetchedAt, $limit): Collection {
            $claimed = $this->crossed(AlertDirection::ABOVE, $price, $fetchedAt)
                ->limit($limit)
                ->lock('for update skip locked')
                ->get();

            if ($claimed->count() < $limit) {
                $claimed = $claimed->merge(
                    $this->crossed(AlertDirection::BELOW, $price, $fetchedAt)
                        ->limit($limit - $claimed->count())
                        ->lock('for update skip locked')
                        ->get()
                );
            }

            if ($claimed->isEmpty()) {
                return $claimed;
            }

            $claimed->load('user');

            Alert::query()->whereKey($claimed->modelKeys())->delete();

            return $claimed;
        });
    }

    private function crossed(AlertDirection $direction, string $price, CarbonImmutable $fetchedAt): Builder
    {
        return Alert::query()
            ->select(['id', 'user_id', 'target_price', 'direction'])
            ->where('direction', $direction->value)
            ->where('created_at', '<=', $fetchedAt)
            ->where('target_price',
                $direction === AlertDirection::ABOVE ? '<=' : '>=', $price);
    }

    public function crosses(string $price): bool
    {
        $lowestAbove = Alert::query()
            ->where('direction', AlertDirection::ABOVE->value)
            ->min('target_price');
        if ($lowestAbove !== null && bccomp($price, (string) $lowestAbove, self::PRICE_SCALE) >= 0) {
            return true;
        }
        $highestBelow = Alert::query()
            ->where('direction', AlertDirection::BELOW->value)
            ->max('target_price');
        return $highestBelow !== null && bccomp($price, (string) $highestBelow, self::PRICE_SCALE) <= 0;
    }
}
