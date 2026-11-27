<?php

use App\Modules\Alerts\Http\Controllers\StoreAlertController;
use Illuminate\Support\Facades\Route;

Route::post('/alerts', StoreAlertController::class);
