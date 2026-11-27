<?php

namespace App\Modules\Alerts\Console;

use App\Modules\Alerts\Contracts\AlertIndex;
use Illuminate\Console\Command;

final class RebuildAlertIndex extends Command
{
    protected $signature = 'alerts:rebuild-index';

    protected $description = 'Rebuild the alert index from the database';

    public function handle(AlertIndex $index): int
    {
        $index->rebuild();

        $this->info('Alert index rebuilt.');

        return self::SUCCESS;
    }
}
