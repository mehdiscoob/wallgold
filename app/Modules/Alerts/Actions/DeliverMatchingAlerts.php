<?php

namespace App\Modules\Alerts\Actions;

use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Mail\AlertTriggeredMail;
use App\Modules\Alerts\Models\Alert;
use App\Modules\Alerts\Queries\FindMatchingAlerts;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final readonly class DeliverMatchingAlerts
{
    public function __construct(
        private FindMatchingAlerts $matching,
    ) {}

    public function execute(string $currentPrice): void
    {
        $this->matching->each(
            $currentPrice,
            function (Collection $alerts) use ($currentPrice): void {
                $this->claim($alerts, $currentPrice);
            },
        );
    }

    /**
     * @param Collection<int, Alert> $alerts
     */
    private function claim(Collection $alerts, string $currentPrice): void
    {
        if ($alerts->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($alerts, $currentPrice): void {
            $claimed = Alert::query()
                ->whereKey($alerts->modelKeys())
                ->where('status', AlertStatus::ACTIVE->value)
                ->lockForUpdate()
                ->get();

            if ($claimed->isEmpty()) {
                return;
            }

            $claimed->load('user');

            Alert::query()->whereKey($claimed->modelKeys())->delete();

            DB::afterCommit(function () use ($claimed, $currentPrice): void {
                foreach ($claimed as $alert) {
                    $email = $alert->user?->email;

                    if ($email === null) {
                        continue;
                    }

                    Mail::to($email)->queue(new AlertTriggeredMail(
                        targetPrice: (string) $alert->target_price,
                        currentPrice: $currentPrice,
                    ));
                }
            });
        });
    }
}
