<?php

namespace App\Modules\Alerts\Providers;

use App\Modules\Alerts\Console\CheckGoldPriceAlerts;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AlertsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');

        RateLimiter::for('alerts', fn (Request $request): array => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perHour(20)->by(strtolower((string) $request->input('email'))),
        ]);

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckGoldPriceAlerts::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('alerts:check')
                    ->everySecond()
                    ->withoutOverlapping(1);
            });
        }
    }
}
