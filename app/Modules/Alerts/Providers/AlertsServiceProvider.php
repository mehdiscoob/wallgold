<?php

namespace App\Modules\Alerts\Providers;

use App\Modules\Alerts\Console\CheckGoldPriceAlerts;
use App\Modules\Alerts\Console\RebuildAlertIndex;
use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Indexes\DatabaseAlertIndex;
use App\Modules\Alerts\Indexes\RedisAlertIndex;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class AlertsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/alerts.php', 'alerts');

        $this->app->bind(
            AlertIndex::class,
            function (Application $app): AlertIndex {
                return match (config('alerts.index')) {
                    'database' => $app->make(DatabaseAlertIndex::class),

                    'redis' => new RedisAlertIndex(
                        redis: $app->make('redis'),
                        connection: (string) config('alerts.redis.connection'),
                        key: (string) config('alerts.redis.key'),
                    ),

                    default => throw new InvalidArgumentException(
                        'Unsupported alert index.'
                    ),
                };
            }
        );
    }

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
                RebuildAlertIndex::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('alerts:check')
                    ->everySecond()
                    ->withoutOverlapping(1);
            });
        }
    }
}
