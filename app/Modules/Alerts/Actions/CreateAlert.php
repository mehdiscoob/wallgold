<?php

namespace App\Modules\Alerts\Actions;

use App\Modules\Users\Models\User;
use App\Modules\Alerts\DTOs\CreateAlertData;
use App\Modules\Alerts\Enums\AlertDirection;
use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;
use App\Modules\GoldPrice\Services\GoldPriceService;

final readonly class CreateAlert
{
    public function __construct(
        private GoldPriceService $prices,
    ) {}

    public function execute(User $user, CreateAlertData $data): Alert
    {
        $current = (float) $this->prices->latest()->price;
        $target = (float) $data->targetPrice;

        return Alert::query()->create([
            'user_id' => $user->id,
            'target_price' => $data->targetPrice,
            'direction' => $target > $current
                ? AlertDirection::ABOVE
                : AlertDirection::BELOW,
            'status' => AlertStatus::ACTIVE,
        ]);
    }
}
