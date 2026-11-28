<?php

namespace App\Modules\Alerts\Actions;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\DTOs\CreateAlertData;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Models\Alert;
use App\Modules\GoldPrice\Services\GoldPriceService;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateAlert
{
    public function __construct(
        private GoldPriceService $prices,
        private AlertIndex $index,
    ) {}

    public function execute(User $user, CreateAlertData $data): Alert
    {
        $current = (float) $this->prices->latest()->price;
        $target = (float) $data->targetPrice;

        $alert = Alert::query()->createOrFirst(
            [
                'user_id' => $user->id,
                'target_price' => $data->targetPrice,
            ],
            [
                'direction' => $target > $current
                    ? AlertDirection::ABOVE
                    : AlertDirection::BELOW,
            ],
        );

        if ($alert->wasRecentlyCreated) {
            DB::afterCommit(fn () => $this->index->add($alert));
        }

        return $alert;
    }
}
