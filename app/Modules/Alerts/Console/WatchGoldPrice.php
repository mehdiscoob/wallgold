<?php

namespace App\Modules\Alerts\Console;

use App\Modules\Alerts\Actions\CheckGoldPrice;
use Illuminate\Console\Command;
use Throwable;

final class WatchGoldPrice extends Command
{
    protected $signature = 'alerts:watch';

    protected $description = 'Poll the gold price in a long-running loop and dispatch alert processing on change';

    private bool $running = true;

    public function handle(CheckGoldPrice $check): int
    {
        $this->trap([SIGTERM, SIGINT, SIGQUIT], function (): void {
            $this->running = false;
        });

        $intervalUs = (int) config('alerts.watch.interval_ms') * 1000;
        $maxTicks = (int) config('alerts.watch.max_ticks');
        $memoryLimit = (int) config('alerts.watch.memory_mb') * 1024 * 1024;

        for ($tick = 0; $this->running && $tick < $maxTicks; $tick++) {
            $startedAt = hrtime(true);

            try {
                $check->execute();
            } catch (Throwable $e) {
                report($e);
            }

            if (memory_get_usage(true) >= $memoryLimit) {
                $this->warn('Memory limit reached, exiting so the supervisor can restart the watcher.');

                break;
            }

            $this->sleepUntilNextTick($startedAt, $intervalUs);
        }

        return self::SUCCESS;
    }

    private function sleepUntilNextTick(int $startedAt, int $intervalUs): void
    {
        $elapsedUs = intdiv(hrtime(true) - $startedAt, 1000);

        if ($elapsedUs < $intervalUs) {
            usleep($intervalUs - $elapsedUs);
        }
    }
}
