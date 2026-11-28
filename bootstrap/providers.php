<?php

use App\Modules\Alerts\Providers\AlertsServiceProvider;
use App\Modules\GoldPrice\Providers\GoldPriceServiceProvider;
use App\Modules\Users\Providers\UsersServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    UsersServiceProvider::class,
    GoldPriceServiceProvider::class,
    AlertsServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
];
