<?php

namespace App\Modules\Alerts\Indexes;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseAlertIndex implements AlertIndex
{
    public function add(Alert $alert): void {}

    public function rebuild(): void {}

    public function claim(string $price, int $limit): Collection
    {
        return DB::transaction(function () use ($price, $limit): Collection {
            $claimed = $this->crossed(AlertDirection::ABOVE, $price)
                ->limit($limit)
                ->lockForUpdate()
                ->get();

            if ($claimed->count() < $limit) {
                $claimed = $claimed->merge(
                    $this->crossed(AlertDirection::BELOW, $price)
                        ->limit($limit - $claimed->count())
                        ->lockForUpdate()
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

    private function crossed(AlertDirection $direction, string $price): Builder
    {
        return Alert::query()
            ->select(['id', 'user_id', 'target_price', 'direction'])
            ->where('status', AlertStatus::ACTIVE->value)
            ->where('direction', $direction->value)
            ->where('target_price', $direction === AlertDirection::ABOVE ? '<=' : '>=', $price);
    }
}
