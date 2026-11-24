<?php

namespace App\Modules\Alerts\Database\Factories;

use App\Models\User;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
final class AlertFactory extends Factory
{
    protected $model = Alert::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'target_price' => '4500.00000000',
            'direction' => 'above',
            'status' => 'active',
            'triggered_at' => null,
            'sent_at' => null,
        ];
    }
}
