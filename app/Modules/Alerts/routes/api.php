<?php

use App\Modules\Alerts\Http\Controllers\StoreAlertController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')
    ->middleware(['api', 'throttle:alerts'])
    ->group(function (): void {
        Route::post('/alerts', StoreAlertController::class);
    });
