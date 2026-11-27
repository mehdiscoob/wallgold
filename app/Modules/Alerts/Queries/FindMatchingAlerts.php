<?php

namespace App\Modules\Alerts\Queries;

use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Database\Eloquent\Builder;

final readonly class FindMatchingAlerts
{
    public function each(string $currentPrice, callable $callback, int $chunkSize = 500): void
    {
        $this->above($currentPrice)->chunkById($chunkSize, $callback);
        $this->below($currentPrice)->chunkById($chunkSize, $callback);
    }

    private function above(string $currentPrice): Builder
    {
        return $this->active()
            ->where('direction', AlertDirection::ABOVE->value)
            ->where('target_price', '<=', $currentPrice);
    }

    private function below(string $currentPrice): Builder
    {
        return $this->active()
            ->where('direction', AlertDirection::BELOW->value)
            ->where('target_price', '>=', $currentPrice);
    }

    private function active(): Builder
    {
        return Alert::query()
            ->select(['id', 'user_id', 'target_price', 'direction', 'status'])
            ->where('status', AlertStatus::ACTIVE->value);
    }
}
