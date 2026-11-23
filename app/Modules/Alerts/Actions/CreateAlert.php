<?php

namespace App\Modules\Alerts\Actions;

use App\Models\User;
use App\Modules\Alerts\DTOs\CreateAlertData;
use App\Modules\Alerts\Enums\AlertStatus;
use App\Modules\Alerts\Models\Alert;

final class CreateAlert
{
    public function execute(
        User $user,
        CreateAlertData $data,
    ): Alert {
        return Alert::query()->create([
            'user_id' => $user->id,
            'target_price' => $data->targetPrice,
            'direction' => $data->direction,
            'status' => AlertStatus::ACTIVE,
        ]);
    }
}
