<?php

namespace App\Modules\Alerts\Http\Controllers;

use App\Modules\Alerts\Actions\CreateAlert;
use App\Modules\Alerts\DTOs\CreateAlertData;
use App\Modules\Alerts\Http\Requests\StoreAlertRequest;
use App\Modules\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class StoreAlertController
{
    public function __invoke(StoreAlertRequest $request, CreateAlert $createAlert): JsonResponse
    {
        $email = $request->string('email')->toString();

        $user = User::query()->createOrFirst(
            ['email' => $email],
            [
                'name' => $email,
                'password' => Hash::make(Str::random(40)),
            ],
        );

        $alert = $createAlert->execute(
            $user,
            new CreateAlertData(
                targetPrice: (string) $request->validated('target_price'),
            ),
        );

        return response()->json([
            'id' => $alert->id,
            'email' => $user->email,
            'target_price' => $alert->target_price,
            'direction' => $alert->direction->value,
        ], $alert->wasRecentlyCreated ? 201 : 200);
    }
}
