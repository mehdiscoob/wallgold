<?php

namespace App\Modules\Alerts\Queries;

use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Database\Eloquent\Collection;

final readonly class FindMatchingAlerts
{
    /**
     * @return Collection<int, Alert>
     */
    public function execute(string $currentPrice): Collection
    {
        return Alert::query()
            ->where('status', AlertStatus::ACTIVE->value)
            ->where(function ($query) use ($currentPrice): void {
                $query
                    ->where(function ($query) use ($currentPrice): void {
                        $query
                            ->where('direction', 'above')
                            ->where('target_price', '<=', $currentPrice);
                    })
                    ->orWhere(function ($query) use ($currentPrice): void {
                        $query
                            ->where('direction', 'below')
                            ->where('target_price', '>=', $currentPrice);
                    });
            })
            ->get();
    }
}
